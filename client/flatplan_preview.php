<?
$sql = sql_get( 'accounts', 'id="'.$_SESSION['intra_user'].'"', 'publisher');
$user = sql_get( 'accounts', 'id="'.$_SESSION['intra_user'].'"', '*');

if( $user[0][26] == 0 ) {
	$user[0][15] = "trimbox";
	}

if( isMobile() ) {
	$user[0][15] = "trimbox";
	}
	
$pageSeparate = $user[0][14];
$_GET["part"] = $_SESSION["fp_part"];

if( $_GET['id'] == '' ) {
	$userCache = explode( "_", $user[0][11] );
	$gen = sql_get( 'magazines', 'code="'.$userCache[0].'"', 'id, code' );
	$gen2 = sql_get( 'publications', 'magazine_id="'.$gen[0][0].'" AND code="'.$userCache[1].'"', '*' );
	
	if( empty( $gen2[0][0] ) ) {
		$gen2 = sql_get('publications', 'magazine_id="'.$gen[0][0].'" ORDER BY id DESC LIMIT 1', '*');
		sql_update( 'accounts', 'actual="'.$gen[0][1].'_'.$gen2[0][10].'"', 'id="'.$_SESSION['intra_user'].'"' );
		}
	
	$_GET['id'] = $gen2[0][0]; 
	}

if( isset( $_GET['code'] ) ) {
	$pub = sql_get( 'publications', 'id="'.$_GET['id'].'" AND code="'.$_GET['code'].'"', '*' );
	}
else {
	$pub = sql_get( 'publications', 'id="'.$_GET['id'].'" ORDER BY `code` ASC', '*' );
	$_GET['code'] = $pub[0][10];
	}

$magazine = sql_get( 'magazines', 'id="'.$pub[0][2].'"', '*' );

if( !empty( $pub[0][0] ) ) {
	if( !checkOwner( array( 'publications', 'id', $pub[0][0] ), $user ) ) {
		header('Location: ' . $_SERVER['HTTP_REFERER']);
		}
	}
else {
	$pubs = getShortPubs( $user[0] );
	$pub = sql_get( 'publications', 'id="'.$pubs[0][0].'"', '*' );
	$_GET['code'] = $pub[0][10];
	$magazine = sql_get( 'magazines', 'id="'.$pub[0][2].'"', '*' );
	}
 
$time = strtotime( $pub[0][11] );
setlocale(LC_ALL,'hungarian');
$time = iconv('ISO-8859-2', 'UTF-8', strftime( "%Y. %B %e. %A, %H:%M" , $time ) ); 	

// Hybrid workflow has no flatplan stages: its single flatplan IS the FINAL
// one (page_pdf-handler.php coerces every incoming page's stage designation
// to FIN for Hybrid pubs). Force this view onto the FIN stage before the
// alter-defaulting logic below - overriding both an unset alter and an
// explicit non-FIN one in the URL - and remember the fact so both stage-chip
// blocks (mobile + desktop) can skip rendering the PRE/BASIC/FINAL markers.
$wfXml = simplexml_load_file( 'xml/'.PMD.'.xml' );
$wfXpath = $wfXml->xpath('/Publications');
foreach( $wfXpath as $wfTemp ) {
	for( $wfI = 0; $wfI < count( $wfTemp->Item ); $wfI++ ) {
		if( $wfTemp->Item[$wfI]->Code == $magazine[0][3] )
			break;
		}
	}
$hybridFP = ( (string) $wfXml->Item[$wfI]->Workflow == "Hybrid" );
if( $hybridFP ) {
	$_GET['alter'] = "FIN";
	}

// Resize and Auto workflows have no page-approval capability (same gate
// menu.php already uses to hide the Flatplan/Pages nav links for
// them) - build a magazine-code -> Workflow lookup once here so the job
// switcher dropdown below can skip them too.
$workflowByCode = array();
foreach( $wfXpath as $wfTemp ) {
	for( $wfJ = 0; $wfJ < count( $wfTemp->Item ); $wfJ++ ) {
		$workflowByCode[ (string) $wfTemp->Item[$wfJ]->Code ] = (string) $wfTemp->Item[$wfJ]->Workflow;
		}
	}
$noApprovalWorkflows = array( 'Resize', 'Auto' );

// A job with FlatplanStages==1 has only one flatplan - the fin bit some
// of its pages carry (e.g. ads are conventionally submitted FIN while
// editorial pages arrive NOR - see page_pdf-handler.php's $stages1
// handling) isn't a second stage to filter this view by, so the page
// list/strip and the default-page lookup below both need to stop
// splitting by fin for these jobs. This applies to both American and
// Regular numbering, since FlatplanStages is a workflow-stage concept,
// not a Parts-layout one - for any job with 2 or 3 stages (of either
// numbering) this flag is simply false and nothing below changes.
$stages1 = ( (string) $wfXml->Item[$wfI]->FlatplanStages == "1" and !$hybridFP );

if( !isset( $_GET['alter'] ) ) {	
	switch( $user[0][19] ) {
		case "FIN":
			$magazine = sql_get( 'magazines', 'id="'.$pub[0][2].'"', '*' );
			$check = sql_get( 'pageinfo', '( `status`="1" OR `status`="2" ) AND code="'.$magazine[0][3].'" AND issue="'.$pub[0][10].'" AND fin="1" LIMIT 1', '*' );
		
			if( $check[0][0] != "" ) $_GET['alter'] = $user[0][19];
			else $_GET['alter'] = "";
			break;
	
		case "PRE":
			$magazine = sql_get( 'magazines', 'id="'.$pub[0][2].'"', '*' );
			$check = sql_get( 'pageinfo', 'type="PRE" AND code="'.$magazine[0][3].'" AND issue="'.$pub[0][10].'" AND fin="0" LIMIT 1', '*' );
		
			if( $check[0][0] != "" ) $_GET['alter'] = $user[0][19];
			else $_GET['alter'] = "";
			break;
	
		default:
			$_GET['alter'] = "";
			break;
		}
	}

$issue = sql_get( 'publications', 'id="'.$_GET['id'].'"', '*' );
$magazine = sql_get( 'magazines', 'id="'.$issue[0][2].'"', '*' );

$xml = simplexml_load_file( TRKPATH.'/xml/'.PMD.'.xml' );
$xpath = $xml->xpath('/Publications');
foreach($xpath as $temp) {
	for( $i = 0; $i < count( $temp->Item ); $i++ ) {
		if( $temp->Item[$i]->Code == $magazine[0][3] )
			break;
		}
	}
		
$pn = (string) $xml->Item[$i]->PageNumbering;

// Parts only exist for American-numbering publications (see HAVE_PARTS
// in engine/constans.php) - this must key off PageNumbering, not the
// magazine's Regular/Adhoc business-type classification. The Adhoc
// check below already did this correctly; this one didn't, so any
// Regular-type magazine using American numbering (i.e. any Full/Hybrid
// job with Parts, which is the common case) had $_GET["part"] wiped
// unconditionally here. That's the one and only source of truth
// flatplan_preview.php uses for $part on a cold landing (unlike
// flatplan_reloadbg.php, which always gets an explicit part= from the
// client) - so this silently ran every part-scoped query in this file
// unscoped, "by luck" matching whichever part's page happened to sort
// first in a plain LIMIT-1 query (no ORDER BY) and breaking for
// whichever part didn't.
if( $magazine[0][10] == "Regular" ) {
	if( $pn == "European" ) {
		$_GET["part"] = "";
		}
	}

if( $magazine[0][10] == "Adhoc" ) {
	if( $pn == "European" ) {
		$_GET["part"] = "";
		}
	}

$part = "";
if( $_GET["part"] != "" ) {
	$part = 'AND part="'.$_GET["part"].'"';
	}

// Scoped by $part to match flatplan_reloadbg.php's equivalent $packs
// query (the one that actually drives prev/next navigation after the
// first AJAX reload) - this initial load was missing that scoping
// entirely, so it silently mixed every part's pages into one list.
// The resulting cold-landing prev/next neighbors were then whatever
// page from ANY part happened to sort next to the current one, which
// only reliably breaks navigation for small parts (e.g. a 4-page Cover)
// sharing low page numbers with other parts - a large part like Inside
// mostly avoids colliding with itself. Harmless no-op for Regular/
// European pubs, where $part is always "".
if( $_GET['alter'] != '' and $_GET['alter'] != 'FIN' ) {
	$packs = sql_get( 'pageinfo', 'type="'.$_GET['alter'].'"AND issue="'.$issue[0][10].'" AND code="'.$magazine[0][3].'" '.$part.' ORDER BY CAST(`page` AS SIGNED) ASC', '*' );
	}
elseif( $stages1 ) {
	$packs = sql_get( 'pageinfo', 'type!="PRE" AND type!="PSTR" AND issue="'.$issue[0][10].'" AND code="'.$magazine[0][3].'" '.$part.' ORDER BY CAST(`page` AS SIGNED) ASC', '*' );
	}
else {
	$fin = ( $_GET['alter'] == 'FIN' ? "1" : "0" );
	$packs = sql_get( 'pageinfo', 'type!="PRE" AND type!="PSTR" AND issue="'.$issue[0][10].'" AND code="'.$magazine[0][3].'" AND fin="'.$fin.'" '.$part.' ORDER BY CAST(`page` AS SIGNED) ASC', '*' );
	}

	
$ad_pages = array();
for( $i = 0; $i < count( $packs ); $i++ ) {
	$pages[] = str_pad( $packs[$i][5] , 3, '0', STR_PAD_LEFT)."_".$packs[$i][1];
	if( $packs[$i][6] == 'ad' ) {
		$ad_pages[] = $packs[$i][5];
		}
	}

if( $_GET['clk'] == '' or $_GET['p'] == '' ) {
	// Use the already-resolved $_GET['alter'] (validated above against
	// what actually exists for this publication) rather than the raw
	// $user[0][19] lastOpt - lastOpt can point at a stage that has no
	// pages here (e.g. right after switching in from Flatplan view),
	// which used to leave clk/p empty and the main render blank.
	if( $stages1 ) {
		// One flatplan, no fin split - see the $stages1 comment above.
		$condition = '( type="ad" OR type="magazine" ) AND code="'.$magazine[0][3].'" AND issue="'.$_GET['code'].'" '.$part.' ORDER BY `page` ASC';
		}
	else {
		switch( $_GET['alter'] ) {
			case "PRE":
				$condition = 'type="PRE" AND code="'.$magazine[0][3].'" AND issue="'.$_GET['code'].'" AND fin="0" '.$part.' ORDER BY `page` ASC';
				break;

			case "FIN":
				if( $magazine[0][3] == "BAV" ) {
					$condition = '( type="ad" OR type="magazine" ) AND code="'.$magazine[0][3].'" AND issue="'.$_GET['code'].'" AND fin="0" '.$part.' ORDER BY `page` ASC';
					}
				else {
					$condition = '( type="ad" OR type="magazine" ) AND code="'.$magazine[0][3].'" AND issue="'.$_GET['code'].'" AND fin="1" '.$part.' ORDER BY `page` ASC';
					}
				break;

			default:
				$condition = '( type="ad" OR type="magazine" ) AND code="'.$magazine[0][3].'" AND issue="'.$_GET['code'].'" AND fin="0" '.$part.' ORDER BY `page` ASC';
				break;
			}
		}
	//echo $condition;

	$firstPage = sql_get( 'pageinfo', $condition, 'id,page' );

	// Still nothing for the current stage/part - fall back to the
	// Part's first page regardless of stage, so the main render is
	// never left blank.
	if( $firstPage[0][1] == '' ) {
		$firstPage = sql_get( 'pageinfo', 'code="'.$magazine[0][3].'" AND issue="'.$_GET['code'].'" '.$part.' ORDER BY `page` ASC', 'id,page' );
		}
	/*echo "<pre>";
	var_dump( $firstPage );
	echo "</pre>";
	die();*/
	$_GET['clk'] = $_GET['p'] = $firstPage[0][1];
	}
	
$path = "packages/".$magazine[0][3]."/".$issue[0][10];
if( $_GET['alter'] == "FIN" ) $path .= "/FIN";
//var_dump(  $_GET['id'], $_GET["pack_id"], $_GET["p"], $_GET['tag'], $_GET['alter'], null, $issue, $magazine, $_GET['part'], $_GET["pageNumbering"] );
$pages = checkPagePair( $_GET['id'], $_GET["pack_id"], $_GET["p"], $_GET['tag'], $_GET['alter'], null, $issue, $magazine, $_GET['part'], $_GET["pageNumbering"] );

if( $pageSeparate == 'single' ) {
	$key = array_search( $_GET['clk'], $pages );
	if( $key !== false ) {
		$pages = array( $pages[$key] );
		$_GET['p'] = $pages[0];
		}
	}
sort( $pages );
/*	
if( count( $pages ) == 0 ) {
	echo $_GET['id']." ".$_GET["pack_id"]." ".$_GET["p"]." ".$_GET['alter'];
	die();
	//header( "location: ?page=flatplan" );
	}
*/

?>

<link rel="stylesheet" href="https://malihu.github.io/custom-scrollbar/jquery.mCustomScrollbar.min.css" />
<link rel="stylesheet" href="css/jquery-ui.css">
<link rel="stylesheet" href="css/rangeslider.css">
<link href="css/flatplan.css?v=<?= filemtime( __DIR__.'/css/flatplan.css' ) ?>" rel="stylesheet" type="text/css" />
<script src="https://malihu.github.io/custom-scrollbar/jquery.mCustomScrollbar.concat.min.js"></script>
<script type="text/javascript" src="js/preview3.js"></script>
<script type="text/javascript" src="js/jquery.kinetic.js"></script>
<script type="text/javascript" src="js/rangeslider.js"></script>
<script type="text/javascript" src="js/jquery.zclip.min.js"></script>
<script type="text/javascript">

var compareMode = "off";
jQuery(document).ready(function(){
	$("body").css("background", "rgb(178, 178, 178)");
    $( document ).tooltip({
        tooltipClass: "floatMenu"
        });

    $("[title]").each(function(){
    	$(this).tooltip({ tooltipClass: "floatMenu", content: $(this).attr("title")} );
		});

    if(window.addEventListener) {
        document.addEventListener('DOMMouseScroll', moveObject3, false);
		}
    document.onmousewheel = moveObject3;
});	
</script>

<?php if( isMobile() ) { ?>
<div id="headerExtraLine">
	<div style='display: inline-block; margin-left: -1px; font-size: 14px; text-align:left; margin-top: -5px; position: absolute; left: 0px;'>
		<?
			if( !isset( $_GET['opt'] ) ) {
				switch( $user[0][19] ) {
					case "FIN":
						$magazine = sql_get( 'magazines', 'id="'.$pub[0][2].'"', '*' );
						$check = sql_get( 'pageinfo', '( `status`="1" OR `status`="2" ) AND code="'.$magazine[0][3].'" AND issue="'.$pub[0][10].'" '.$part.' LIMIT 1', '*' );
		
						if( $check[0][0] != "" ) $_GET['opt'] = $user[0][19];
						else $_GET['opt'] = "";
						break;
	
					case "PRE":
						
						$magazine = sql_get( 'magazines', 'id="'.$pub[0][2].'"', '*' );
						$check = sql_get( 'pageinfo', 'type="PRE" AND code="'.$magazine[0][3].'" AND issue="'.$pub[0][10].'" '.$part.' LIMIT 1', '*' );
						
						if( $check[0][0] != "" ) $_GET['opt'] = $user[0][19];
						else $_GET['opt'] = "";
						break;
	
					default:
						$_GET['opt'] = "";
						break;
					}
				}
			else {
				sql_update( 'accounts', 'lastOpt="'.$_GET['opt'].'"', 'id="'.$user[0][0].'"' );
				}
			$magazine = sql_get( 'magazines', 'id="'.$pub[0][2].'"', '*' );
			$xml = simplexml_load_file( 'xml/'.PMD.'.xml' );
			$xpath = $xml->xpath('/Publications');
			foreach($xpath as $temp) {
				for( $x = 0; $x < count( $temp->Item ); $x++ ) {
					if( $temp->Item[$x]->Code == $magazine[0][3] ) {
						break;
						}
					}
				}
			
			$pdfstand = (string) $xml->Item[$x]->PDFstandard;
			$process = (string) $xml->Item[$x]->Workflow;
			$fpStages = (string) $xml->Item[$x]->FlatplanStages;
			// Hybrid: single flatplan, no stage markers at all (the view is
			// already forced to FIN near the top of this file). Otherwise the
			// markers shown depend on FlatplanStages: 1 stage means no
			// PRE/BASIC/FIN distinction at all (no markers), 2 stages means
			// BASIC+FIN (no PRE), 3 stages means all three.
			$flatplans = array();
			if( $process != "Softproof" and $process != "Hybrid" ) {
				if( $fpStages == "3" ) {
					$flatplans = array(
						"PRE" => 'pre',
						"" => 'basic',
						"FIN" => 'final'
						);
					}
				else if( $fpStages == "2" ) {
					$flatplans = array(
						"" => 'basic',
						"FIN" => 'final'
						);
					}
				}
			//$_GET['opt'] = $_GET['alter'];

			foreach( $flatplans as $key => $val ) {
				$valid = true;
				if( $key == "FIN" ) {
					$check = sql_get( 'pageinfo', '( `status`="1" OR `status`="2" ) AND code="'.$magazine[0][3].'" AND issue="'.$pub[0][10].'" AND fin="1" '.$part.' LIMIT 1', '*' );
					
					if( $check[0][0] == "" ) $valid = false;
					}				
				else if( $key != "" ) {									
					$check = sql_get( 'pageinfo', 'type="'.$key.'" AND code="'.$magazine[0][3].'" AND issue="'.$pub[0][10].'" '.$part.' LIMIT 1', '*' );
	
					if( $check[0][0] == "" ) $valid = false;
					}

				if( $valid ) {
					echo "<div id='alter_".$key."' class='mobileFPchoser ";
					if( $_GET['opt'] == $key )
						echo "alterSelected";

					echo "' onclick='window.location.href=\"?page=flatplan".( $_GET["manage"] != "" ? "&manage=".$_GET["manage"] : "" )."&opt=".$key."\"'>".$val."</div>";
					}	
				}
			echo "<div style='clear:both;'></div>";
		?>
	</div>
	
	<div style="display: inline-block;">
	<?php
		echo $magazine[0][3]." ".$issue[0][10];
	?>
	</div>
	
	<div id='loading' style='position: absolute; margin-top: 3px; right: 11px; top: 0px;'>
		<div id="floatingBarsG">
		<div class="blockG" id="rotateG_01">
		</div>
		<div class="blockG" id="rotateG_02">
		</div>
		<div class="blockG" id="rotateG_03">
		</div>
		<div class="blockG" id="rotateG_04">
		</div>
		<div class="blockG" id="rotateG_05">
		</div>
		<div class="blockG" id="rotateG_06">
		</div>
		<div class="blockG" id="rotateG_07">
		</div>
		<div class="blockG" id="rotateG_08">
		</div>
		</div>
	</div>	
</div>

<? }  else { ?>
<div id="headerExtraLine"></div>
<? } ?>

<style>
@keyframes fpInitSpin { to { transform: rotate(360deg); } }
.fpSpinner { width: 32px; height: 32px; border: 3px solid rgba(255,255,255,0.25); border-top-color: #fff; border-radius: 50%; animation: fpInitSpin 0.8s linear infinite; }
</style>

<div id="fpInitOverlay" style="position: fixed; top: 0; left: 0; right: 0; bottom: 0; z-index: 99999; background: rgb(89, 89, 89); display: flex; flex-direction: column; align-items: center; justify-content: center;">
	<div class="fpSpinner"></div>
	<div style="margin-top: 14px; color: #fff; font-size: 13px; letter-spacing: 0.03em;"><?= $lang["flatplan"]["loading"] ?? "Loading high-res render" ?></div>
</div>
<script>
// #header (logo+menu) is emitted well before this point and is already
// fully painted by the time this script runs - pull the curtain's top down
// to sit right below it instead of covering it, so the menu bar stays
// visible and interactive through the load. This runs synchronously,
// blocking the parser before it reaches anything below, so there's no frame
// where the curtain is still at top:0 covering the header.
var fpHeaderEl = document.getElementById( 'header' );
if( fpHeaderEl ) {
	document.getElementById( 'fpInitOverlay' ).style.top = fpHeaderEl.getBoundingClientRect().bottom + 'px';
	}

// The raw HTML/CSS for the thumbnail strip, toolbox and render canvas is
// visibly unstyled/misplaced for a moment on a hard reload - default colors,
// icons at wrong positions, #content_box painting white then partial-gray
// then full-gray - before flatplan.css finishes applying and the JS that
// positions everything (centerToolbar(), placeBox(), etc.) has run. That's
// raw browser paint order, not an AJAX timing issue, so it can't be patched
// by hiding/showing pieces of that same content after the fact - the only
// fix is a curtain that paints first and covers all of it.
//
// #fpPages/#fpToolBox/#content_wrapper/#fpFooter are also given
// visibility:hidden in their own markup below (see each element) rather
// than being repositioned: their layout (some via CSS "static position"
// guesses, #loading inside #fpFooter via an explicit but ambiguously-
// relative top:0) isn't reliably correct until flatplan.css and the page's
// own JS have both run, which briefly puts things like a sliver of the
// toolbox, or #loading's spinner, outside the curtain's reach - including,
// for #loading, painting red-tinted on the black header before its real
// state is known. An earlier attempt pinned #fpPages/#fpToolBox/
// #content_wrapper's top to a measured pixel value instead, but
// getBoundingClientRect() is viewport-relative while position:absolute's
// top is relative to the nearest positioned ancestor - those aren't
// guaranteed to be the same coordinate space, and here they weren't,
// leaving a permanent gray gap after load. visibility:hidden sidesteps all
// of this: wrong or not, none of it is painted until reveal, and by reveal
// time it has already settled correctly on its own (confirmed by every
// prior "fully loaded" screenshot - nothing ever had to be repositioned
// after load, so the eventual layout was always correct).
//
// Hidden/revealed together once both the thumbnail strip (loadPages()
// firstRun) and the render canvas (showFooterControls(), which already
// only fires once a real render is visible) have delivered their first
// content, or after a fixed timeout as a safety net if either never fires.
var fpInitOverlayHidden = false;
var fpInitOverlayReady = { pages: false, canvas: false };
function fpHideInitOverlay() {
	if( fpInitOverlayHidden ) return;
	fpInitOverlayHidden = true;
	$("#fpInitOverlay").fadeOut(200, function(){ $(this).remove(); });
	$("#fpPages, #fpToolBox, #content_wrapper, #fpFooter").css( "visibility", "visible" );
	}
function fpInitOverlayCheck() {
	if( fpInitOverlayReady.pages && fpInitOverlayReady.canvas ) fpHideInitOverlay();
	}
setTimeout( fpHideInitOverlay, 35000 );
</script>

<div id='fpPages' style='visibility: hidden;'>
	<div class='inner'>
		<?php if( $user[0][4] != 0 ) { ?>
			<div style='float: left; margin-left: -1px;'>
				<select onchange="Redirect( $(this).val() )">
				<?
					$pubs = getShortPubs( $user[0] );
					
					for( $i = 0; $i < count( $pubs ); $i++ ) {
						$magazine = sql_get( 'magazines', 'id="'.$pubs[$i][2].'"', 'code, type' );

						// This dropdown's whole purpose is jumping to another job's
						// Pages/approval view - Resize and Auto jobs have no such view
						// (menu.php's $noApprovalWorkflow gate), so don't offer them
						// as a switch target here.
						if( in_array( $workflowByCode[ $magazine[0][0] ] ?? '', $noApprovalWorkflows ) ) {
							continue;
							}

						echo "<option value='".$pubs[$i][0]."_".$firstPage[0][0]."_".$firstPage[0][1]."' ";
						if( $_GET['code'] == $pubs[$i][10] && $_GET['id'] == $pubs[$i][0] )
							echo "selected";
						echo ">".( $magazine[0][1] == "Regular" ? $magazine[0][0]." ".$pubs[$i][10] : $magazine[0][0] )."</option>";
						}
				?>
				</select>
			</div>
			<div style='float: left; margin-left: 5px; margin-top: 1px;'>
				<?
					$pubf = sql_get( 'publications', 'id="'.$_GET['id'].'" ORDER BY `code` ASC', '*' );
					$magf = sql_get( 'magazines', 'id="'.$pubf[0][2].'"', 'name, id, code' );
				?>
				<img title="<?= $magf[0][0] ?><br/>Issue: <?= $pubf[0][10] ?><br/>Deadline: <?= $pubf[0][11] ?>" src="images/icons/info.png" height="20px">
			</div>
			<div style='clear:both;'></div>
		<?php } else {
			$pubf = sql_get( 'publications', 'id="'.$_GET['id'].'" ORDER BY `code` ASC', '*' );
			$magf = sql_get( 'magazines', 'id="'.$pubf[0][2].'"', 'name, id, code' );
		} ?>		

		<?php
		$xml = simplexml_load_file( TRKPATH.'/xml/'.PMD.'.xml' );
		$xpath = $xml->xpath('/Publications');
		foreach($xpath as $temp) {
			for( $i = 0; $i < count( $temp->Item ); $i++ ) {
				if( $temp->Item[$i]->Code == $magf[0][2] )
					break;
				}
			}
		
		$pdfstand = (string) $xml->Item[$x]->PDFstandard;		
		$pn = (string) $xml->Item[$i]->PageNumbering;

		if( $pn == "American" ) {
			$parts = sql_aget( "parts", "pub_id='".$pubf[0][0]."'", "*" );
							
			echo "<select id='part' name='part'>";
				for( $i = 0; $i < count( $parts ); $i++ ) {
					$l = array_search( $parts[$i]["name"],PARTS );
					echo "<option ".( $_SESSION["fp_part"] == $parts[$i]["name"] ? "selected" : "" )." value='".$parts[$i]["name"]."'>".$lang["parts"][$l]."</option>";
					}
			echo "</select>";
			}
		else {
			echo "<select id='part' name='part' style='display: none;'>";
				echo "<option selected value=''></option>";
			echo "</select>";
			}
		?>
		
		<div style='margin-left: -1px; margin-top: 7px; font-size: 14px; text-align:left;'>
			<?
				if( !isset( $_GET['alter'] ) ) {
					switch( $user[0][19] ) {
						case "FIN":
							$magazine = sql_get( 'magazines', 'id="'.$pub[0][2].'"', '*' );
							$check = sql_get( 'pageinfo', 'code="'.$magazine[0][3].'" AND issue="'.$pub[0][10].'" AND fin="1" LIMIT 1', '*' );
							
							if( $check[0][0] != "" ) $_GET['alter'] = $user[0][19];
							else $_GET['alter'] = "";
							break;
						
						case "PRE":
							$magazine = sql_get( 'magazines', 'id="'.$pub[0][2].'"', '*' );
							$check = sql_get( 'pageinfo', 'type="PRE" AND code="'.$magazine[0][3].'" AND issue="'.$pub[0][10].'" AND fin="0" LIMIT 1', '*' );
							
							if( $check[0][0] != "" ) $_GET['alter'] = $user[0][19];
							else $_GET['alter'] = "";
							break;
						
						default:
							$_GET['alter'] = "";
							break;
						}
					}

				$magazine = sql_get( 'magazines', 'id="'.$pub[0][2].'"', '*' );
				$xml = simplexml_load_file( 'xml/'.PMD.'.xml' );
				$xpath = $xml->xpath('/Publications');
				foreach($xpath as $temp) {
					for( $x = 0; $x < count( $temp->Item ); $x++ ) {
						if( $temp->Item[$x]->Code == $magazine[0][3] ) {
							break;
							}
						}
					}
					
				$pdfstand = (string) $xml->Item[$x]->PDFstandard;
				$process = (string) $xml->Item[$x]->Workflow;
				$fpStages = (string) $xml->Item[$x]->FlatplanStages;
				// Hybrid: single flatplan, no stage markers at all (the view
				// is already forced to FIN near the top of this file). Otherwise
				// the markers shown depend on FlatplanStages: 1 stage means no
				// PRE/BASIC/FIN distinction at all (no markers), 2 stages means
				// BASIC+FIN (no PRE), 3 stages means all three.
				$flatplans = array();
				if( $process != "Softproof" and $process != "Hybrid" ) {
					if( $fpStages == "3" ) {
						$flatplans = array(
							"PRE" => 'pre',
							"" => 'basic',
							"FIN" => 'final'
							);
						}
					else if( $fpStages == "2" ) {
						$flatplans = array(
							"" => 'basic',
							"FIN" => 'final'
							);
						}
					}
				$_GET['opt'] = $_GET['alter'];
					
				foreach( $flatplans as $key => $val ) {
					$valid = true;
					if( $key == "FIN" ) {
						$check = sql_get( 'pageinfo', 'code="'.$magazine[0][3].'" AND issue="'.$pub[0][10].'" AND fin="1" LIMIT 1', '*' );
						
						if( $check[0][0] == "" ) $valid = false;
						}				
					else if( $key != "" ) {
						$check = sql_get( 'pageinfo', 'type="'.$key.'" AND code="'.$magazine[0][3].'" AND issue="'.$pub[0][10].'" AND fin="0" LIMIT 1', '*' );
		
						if( $check[0][0] == "" ) $valid = false;
						}
					
					if( $valid ) {
						echo "<div id='alter_".$key."' class='kindButton ".$val."2 ";
						if( $_GET['opt'] == $key )
							echo "alterSelected";

						echo "' onclick='changeOpt(\"".$key."\")'>".$val."</div>";
						}	
					}
				echo "<div style='clear:both;'></div>";
			?>
		</div>
		
		<div id='compare_panel' style="display: none;"></div>
		
		<div style=' margin-left: -1px; margin-top: 10px; margin-bottom: 10px;'>
			<select name='fpView'>
				<?
				$options = array(
					"all" => $lang["flatplan"]["all"],
					"newComments" => $lang["flatplan"]["newComments"],
					"newUploads" => $lang["flatplan"]["newUploads"],
					"waiting" => $lang["flatplan"]["waiting"],
					"approved" => $lang["flatplan"]["approved"]
					);
				
				foreach( $options as $key => $val ) {
					echo "<option value='".$key."' ";
					if( $user[0][13] == $key )
						echo "selected";
					echo ">".$val."</option>";
					}
				?>
			</select>
		</div>	
	</div>
	<table cellspacing="0" cellpadding="0" width="100%">
		<tr>
			<td class="innerPreview" style="background: rgb(178, 178, 178); overflow-x: hidden; overflow-y: auto; width: 194px; display: block; white-space: nowrap; height: 250px;"></td>
		</tr>
	</table>
</div>

<div id='fpToolBox' style='visibility: hidden;'>
	<? include_once( "plugins/preview_rightPanel.php" ); ?>
</div>

<?

if( $pdfstand == "Web" ) {
	$user[0][15] = "trimbox";
	}
	
$zoom = 100;
$bgDPI = 72;
$file = array();

for( $i = 0; $i < count( $pages ); $i++ ) {
	$dir = "packages/".$magazine[0][3]."/".$issue[0][10];
	$file2 = '';
	$tag = $_GET['tag'];
	if( $_GET['alter'] != "" && $_GET['alter'] != "FIN" ) {
		$dir .= "/_".strtoupper( $_GET['alter'] );

		if( $_GET['tag'] != "" && $pages[$i] == $_GET['clk'] ) {
			$tag = $_GET['tag'];
			$pageinfo = sql_get( 'pageinfo', 'type="'.$_GET['alter'].'" AND code="'.$magazine[0][3].'" AND issue="'.$issue[0][10].'" AND state="'.$_GET['tag'].'" AND page="'.$pages[$i].'" '.$part.'', '*' );
			}
		else {
			$pageinfo = sql_get( 'pageinfo', 'type="'.$_GET['alter'].'" AND code="'.$magazine[0][3].'" AND issue="'.$issue[0][10].'" AND page="'.$pages[$i].'" '.$part.'', '*' );
			}
		$file2 = str_pad( $pages[$i], 3, '0', STR_PAD_LEFT)."_".$pageinfo[0][1]."_".$tag."preview.pdf";
		}
	else {
		if( $_GET['tag'] != "" && $pages[$i] == $_GET['clk'] ) {
			$tag = $_GET['tag'];
			$pageinfo = sql_get( 'pageinfo', '(type="ad" OR type="magazine") AND code="'.$magazine[0][3].'" AND issue="'.$issue[0][10].'" AND state="'.$_GET['tag'].'" AND page="'.$pages[$i].'" '.$part.'', '*' );
			}
		else {
			if( $stages1 ) {
				$pageinfo = sql_get( 'pageinfo', '(type="ad" OR type="magazine") AND code="'.$magazine[0][3].'" AND issue="'.$issue[0][10].'" AND state="" AND page="'.$pages[$i].'" '.$part.'', '*' );
				}
			elseif( $_GET['alter'] == "FIN" ) {
				$pageinfo = sql_get( 'pageinfo', '(type="ad" OR type="magazine") AND code="'.$magazine[0][3].'" AND issue="'.$issue[0][10].'" AND state="" AND fin="1" AND page="'.$pages[$i].'" '.$part.'', '*' );
				}
			else {
				$pageinfo = sql_get( 'pageinfo', '(type="ad" OR type="magazine") AND code="'.$magazine[0][3].'" AND issue="'.$issue[0][10].'" AND state="" AND fin="0" AND page="'.$pages[$i].'" '.$part.'', '*' );
				}
			}

		if( $pageinfo[0][6] == "ad" ) {
			$dir .= "/_ads";
			$file2 = str_pad( $pages[$i], 3, '0', STR_PAD_LEFT)."_".$pageinfo[0][1]."_".$tag."ad_preview.pdf";
			}
		else {
			$pack = sql_get( 'packages', 'id="'.$pageinfo[0][1].'"', '*' );
			$dir .= "/".$pack[0][4];
			// A 1-stage job's render lives wherever page_pdf-handler.php
			// actually stored it based on this row's own fin (index 11),
			// not wherever the requested $_GET['alter'] would imply.
			if( $stages1 ? $pageinfo[0][11] == 1 : $_GET['alter'] == "FIN" ) $dir .= "/FIN";
			$file2 = str_pad( $pages[$i], 3, '0', STR_PAD_LEFT)."_".$pageinfo[0][1]."_".$tag."preview.pdf";
			}
		}

	if( is_file( $dir."/".$file2 ) ) {
		$viewed = explode( ",", $pageinfo[0][10] );
		if( !in_array( $_SESSION['intra_user'], $viewed ) )
			if( $viewed[0] == "" )
				$viewed[0] = $_SESSION['intra_user'];
			else
				$viewed[] =  $_SESSION['intra_user'];
			
		$viewed = implode( ",", $viewed );
		sql_update( 'pageinfo', 'view="'.$viewed.'"', 'id="'.$pageinfo[0][0].'"' );
			
		$file[$i]["Name"] = $dir."/".$file2;
		$sizes = getBBox( $file[$i]["Name"], "" );
		
		$file[$i]["Right"] = $sizes['Right'];
		$file[$i]["Top"] = $sizes['Top'];
		$file[$i]["Width"] = $sizes['Width'];
		$file[$i]["Left"] = 0;
		$file[$i]["Bottom"] = 0;
		}	
	}

$terminalPath = TRKPATH;
$postfix = $_SESSION['intra_user'];

if( count( $pages ) == 0 ) {
	// No pages exist for this publication/part yet - the loop above never
	// ran, so $file/$pageinfo have nothing real to read. Both branches
	// below unconditionally index into $file[0]/$pageinfo assuming at
	// least one page was loaded, throwing undefined-array-key warnings
	// that (display_errors is on) got printed straight into the inline
	// <script> block further down that embeds file[0]/boxSize into JS
	// (~line 1700), corrupting it - which left toolbar/icon positioning
	// (centerToolbar() etc.) working off garbage/stale coordinates
	// instead of the page grid simply rendering empty. Confirmed live
	// 2026-07-29 (BQW39, a brand-new empty Adhoc publication). The
	// existing degenerate-geometry fallback just below (fullSizes<=0)
	// picks this up and applies its own placeholder size.
	$file[0] = array( "Path" => "", "Name" => "" );
	$sizes = array( 'Height' => 0 );
	$fullSizes = 0;
	}
elseif( count( $pages ) > 1 ) {
	$correctionBoxTemp = $user[0][15];
	if( $pdfstand == "Web" ) {
		$correctionBoxTemp = "mediabox";
		}
	
	switch( $correctionBoxTemp ) {
		case 'mediabox':
			$correctionBox[0] = getBBox( $file[0]["Name"], "" );		
			break;
		default:
			$correctionBox[0] = getBBox( $file[0]["Name"], '', $correctionBoxTemp );
			break;
		}

	$sizes = getBBox( $file[0]["Name"], '' );
	$trim[0] = getBBox( $file[0]["Name"], '', 'trimbox' );
	if( empty( $trim ) ) {
		$trim[0] = getBBox( $file[0]["Name"], '', 'mediabox' );
		}

	$sizes['Left'] = $file[0]["Left"] = $correctionBox[0]['Left'];
	$file[0]["Right"] = $trim[0]['Right'];
	$sizes['Right'] = $trim[0]['Right']+1;
	$file[0]["Top"] = $sizes['Top'] = $correctionBox[0]['Top'];
	$file[0]["Bottom"] = $sizes['Bottom'] = $correctionBox[0]['Bottom'];
	$sizes['Width'] = $trim[0]['Right']-$file[0]["Left"];
	$sizes['Width'] = pixel_( $sizes['Width'], $bgDPI );
	$file[0]["Width"] = $sizes['Width'];
	$sizes['Height'] -= 2*$correctionBox[0]['Bottom'];
	$sizes['Height'] = pixel_( $sizes['Height'], $bgDPI );
	$leftPageHeight = $sizes['Height'];
	
	switch( $correctionBoxTemp ) {
		case 'mediabox':
			$correctionBox[1] = getBBox( $file[1]["Name"], '' );
			break;
		default:
			$correctionBox[1] = getBBox( $file[1]["Name"], '', $correctionBoxTemp );
			break;
		}
	$correctionBox[2] = $user[0][15];
	$sizes = getBBox( $file[1]["Name"], '' );
	$trim[1] = getBBox( $file[1]["Name"], '', 'trimbox' );
	if( empty( $trim ) ) {
		$trim[1] = getBBox( $file[0]["Name"], '', 'mediabox' );
		}	
	$file[1]["Right"] = $sizes['Right'] = $correctionBox[1]['Right'];
	$file[1]["Left"] = $sizes['Left'] = $trim[1]['Left'];
	$sizes['Top'] = $correctionBox[1]['Top'];
	$sizes['Bottom'] = $correctionBox[1]['Bottom'];
	$sizes['Width'] = $sizes['Right']-$trim[1]['Left'];
	$sizes['Width'] = pixel_( $sizes['Width'], $bgDPI );
	$file[1]["Width"] = $sizes['Width'];
	$sizes['Height'] -= 2*$correctionBox[1]['Bottom'];
	// Exact, not intval() (773.86 -> 773 made the first box 0.1% short),
	// and in Show Bleed the LEFT page's height, as reloadbg and the R3
	// render use: an ad (830.55 pt) on the right of an editorial page
	// (832.2 pt) made the first spread's box/fit zoom too small.
	$sizes['Height'] = pixel_( $sizes['Height'], $bgDPI );
	if( $correctionBoxTemp == 'mediabox' ) $sizes['Height'] = $leftPageHeight;
	
	$fullSizes = ( $file[0]["Right"]-$file[0]["Left"] )+( $file[1]["Right"]- $file[1]['Left']);
	}
else {
	$correctionBox[2] = $correctionBoxTemp = $user[0][15];
	$box = getPDFBox( "Mediabox Trimbox Cropbox Bleedbox", $pageinfo );
	if( empty( $box["Bleedbox"] ) ) {
		$box["Bleedbox"] = $box["Trimbox"];
		}
		
	switch( $correctionBoxTemp ) {
		case 'mediabox';
			$differences = array(
				"Left" => ( $box["Cropbox"][0] - $box["Mediabox"][0] ),
				"Bottom" => ( $box["Cropbox"][1] - $box["Mediabox"][1] ),
				"Right" => ( $box["Mediabox"][2] - $box["Cropbox"][2] ),
				"Top" => ( $box["Mediabox"][3] - $box["Cropbox"][3] )
				);
				
			$sizes = array(
				"Left" => ( $box["Cropbox"][0] - $differences['Left'] ),
				"Bottom" => ( $box["Cropbox"][1] - $differences['Bottom'] ),
				"Right" => ( $box["Cropbox"][2] - $differences['Right'] ),
				"Top" => ( $box["Cropbox"][3] - $differences['Top'] )
				);
			$trim[0] = array(
				"Left" => $box["Trimbox"][0],
				"Bottom" => $box["Trimbox"][1],
				"Right" => $box["Trimbox"][2],
				"Top" => $box["Trimbox"][3]
				);
			
			$correctionBox[0] = $differences;	
			$sizes['Width'] = $sizes['Right'] - $sizes['Left'];
			
			$sizes['Height'] = $sizes['Top'] - $sizes['Bottom'];
			$fullSizes = ( $file[0]["Right"]-$file[0]["Left"] );
			break;
		
		case 'trimbox';			
			$differences = array(
				"Left" => ( $box["Trimbox"][0] - $box["Bleedbox"][0] ),
				"Bottom" => ( $box["Trimbox"][1] - $box["Bleedbox"][1] ),
				"Right" => ( $box["Bleedbox"][2] - $box["Trimbox"][2] ),
				"Top" => ( $box["Bleedbox"][3] - $box["Trimbox"][3] )
				);
				
			$sizes = array(
				"Left" => $box["Trimbox"][0]- $differences['Left'],
				"Bottom" => $box["Trimbox"][1] - $differences['Bottom'],
				"Right" => $box["Trimbox"][2] - $differences['Right'],
				"Top" => $box["Trimbox"][3] - $differences['Top']
				);
			$trim[0] = $sizes;

			$correctionBox[0] = $differences;
				
			$sizes['Width'] = $sizes['Right'] - $sizes['Left'];
			$sizes['Height'] = $sizes['Top'] - $sizes['Bottom'];
			$fullSizes = ( $file[0]["Right"]-$file[0]["Left"] );
			break;
		}
	$temp = $file[0]["Path"];
	$temp2 = $file[0]["Name"];
	$file[0] = $sizes;
	$file[0]["Path"] = $temp;
	$file[0]["Name"] = $temp2;

// echo "<pre>";
// var_dump( $box );	
// var_dump( $differences );	
// echo "</pre>";
	}

// Both branches above ultimately derive $fullSizes/$sizes['Height'] from
// R3-measured PDF geometry (getPDFBox()/getBBox(), now hardened to refuse
// degenerate boxes) - but a page whose PDF R3 couldn't read at all can
// still bottom out here at zero/negative if every fallback along the way
// came up empty. A single check at this chokepoint (rather than one per
// branch, several getBBox() calls deep) catches either path: fall back to
// a fixed placeholder size instead of showing a 0px (or negative) preview
// box.
if( empty( $fullSizes ) || $fullSizes <= 0 || empty( $sizes['Height'] ) || $sizes['Height'] <= 0 ) {
	error_log( "flatplan_preview.php: no usable page geometry for pageinfo id ".( $pageinfo[0][0] ?? '?' ).", using placeholder size" );
	$fullSizes = 500;
	$sizes['Height'] = 700;
	}

$boxSize = array(
			"width" => intval( pixel_( $fullSizes, $zoom ) ),
			"height" => intval( pixel_( $sizes['Height'], $zoom ) )
			);
// Same box in exact points, for the JS defaultSizes (see there).
$boxSizeExact = array( "width" => (float) $fullSizes, "height" => (float) $sizes['Height'] );
	
$pages2 = array();
$ad_pages = array();
for( $i = 0; $i < count( $packs ); $i++ ) {
	$pages2[] = str_pad( $packs[$i][5] , 3, '0', STR_PAD_LEFT)."_".$packs[$i][1];
	if( $packs[$i][6] == 'ad' ) {
		$ad_pages[] = $packs[$i][5];
		}
	}

sort( $pages2 );

if( $_GET['alter'] != '' && $_GET['alter'] != 'FIN' ) {
	//echo "1";
	$_GET['pack_id'] = sql_get( 'pageinfo', 'type="'.$_GET['alter'].'"AND page="'.$_GET['p'].'" AND issue="'.$issue[0][10].'" AND code="'.$magazine[0][3].'" AND '.( $_GET["tag"] != "" ? "state='".$_GET["tag"]."'" : "state=''" ).' '.$part.' LIMIT 1', '*' );
	}
elseif( $stages1 ) {
	$_GET['pack_id'] = sql_get( 'pageinfo', 'type!="PRE" AND type!="PSTR" AND page="'.$_GET['p'].'" AND issue="'.$issue[0][10].'" AND code="'.$magazine[0][3].'" AND '.( $_GET["tag"] != "" ? "state='".$_GET["tag"]."'" : "state=''" ).' '.$part.' LIMIT 1', '*' );
	}
else {
	if( $_GET['alter'] == 'FIN' ) {
		//echo "2";
		$_GET['pack_id'] = sql_get( 'pageinfo', 'type!="PRE" AND type!="PSTR" AND page="'.$_GET['p'].'" AND issue="'.$issue[0][10].'" AND code="'.$magazine[0][3].'" AND fin="1" AND '.( $_GET["tag"] != "" ? "state='".$_GET["tag"]."'" : "state=''" ).' '.$part.' LIMIT 1', '*' );
		}
	else {
		//echo "3";
		$_GET['pack_id'] = sql_get( 'pageinfo', 'type!="PRE" AND type!="PSTR" AND page="'.$_GET['p'].'" AND issue="'.$issue[0][10].'" AND code="'.$magazine[0][3].'" AND '.( $_GET["tag"] != "" ? "state='".$_GET["tag"]."'" : "state=''" ).' AND fin="0" '.( $pn == "American" ? "" : "" ).' '.$part.' LIMIT 1', '*' );
		}
	}
//echo 'type!="PRE" AND type!="PSTR" AND page="'.$_GET['p'].'" AND issue="'.$issue[0][10].'" AND code="'.$magazine[0][3].'" AND '.( $_GET["tag"] != "" ? "state='".$_GET["tag"]."'" : "state=''" ).' LIMIT 1';
$_GET['pack_id'] = $_GET['pack_id'][0][1];

$needle = array_search( str_pad( $_GET['p'] , 3, '0', STR_PAD_LEFT)."_".$_GET['pack_id'], $pages2 );
//var_dump( $pages2 );	
$prev = 0;
$prev_id = 0;
$next = 0;
$next_id = 0;

$prev_link = $next_link = "?page=flatlpan_preview";

if( $needle !== false ) {
	$prev = intval( $pages2[$needle-1] );
	$temp = explode( "_", $pages2[$needle-1] );
	

		
	$tempSql = sql_get( 'pageinfo', 'issue="'.$issue[0][10].'" AND code="'.$magazine[0][3].'" AND pack_id="'.$temp[1].'"', '*' );

	$clk = intval( $pages2[$needle-1] ); 
	if( $user[0][14] == "pair" ) {
    if( $prev % 2 != 0 && $prev > 1 && $tempSql[0][9] == 1 ) {
      // $pages2 entries are "PPP_packid" strings (e.g. "006_17"), not plain
      // numbers. PHP 7 compared a non-numeric string like this to an int by
      // extracting its leading numeric run, so "006_17" == 6 was true. PHP
      // 8's "saner string to number comparisons" reversed that: it now
      // stringifies the int instead ("006_17" == "6"), which is always
      // false - silently breaking this pair-mode snap-to-even-page check.
      // intval() restores an explicit integer comparison. See the matching
      // fix (and full writeup) in engine/flatplan_reloadbg.php.
      if( intval( $pages2[$needle-2] ) == ( $prev-1 ) ) {
        $prev = intval( $pages2[$needle-2] );
        $temp = explode( "_", $pages2[$needle-2] );
        }
      }
	}
	$prev_id = $temp[1];

	$next = intval( $pages2[$needle+1] );
	$temp = explode( "_", $pages2[$needle+1] );
	$tempSql = sql_get( 'pageinfo', 'issue="'.$issue[0][10].'" AND code="'.$magazine[0][3].'" AND pack_id="'.$temp[1].'"', '*' );
	$clk2 = intval( $pages2[$needle+1] );
	if( $user[0][14] == "pair" ) {
	    if( $next == ( intval( $pages2[$needle] )+1 ) && $next % 2 != 0 && $tempSql[0][9] == 1 ) {
    		$next = intval( $pages2[$needle+2] );
			$temp = explode( "_", $pages2[$needle+2] );
    		}

    	$next_id = $temp[1];
    	}
    $next_id = $temp[1];
	}



if( $prev != 0 ) {
	$needle = array_search( $prev, $ad_pages );
	if( $needle !== false ) {
		$prev_link .= "&type=ad";
		}
	if( $_GET['alter'] != '' && $_GET['alter'] != 'FIN' )  {
		$prev_link .= "&alter=".$_GET['alter'];
		}
		
	$prev_link .= "&id=".$_GET['id']."&p=".$prev."&clk=".$clk."&pack_id=".$prev_id;


	}
	
if( $next != 0 ) {
	$needle = array_search( $next, $ad_pages );
	if( $needle !== false ) {
		$next_link .= "&type=ad";
		}
	if( $_GET['alter'] != '' && $_GET['alter'] != 'FIN' )  {
		$next_link .= "&alter=".$_GET['alter'];
		}

	$next_link .= "&id=".$_GET['id']."&p=".$next."&clk=".$clk2."&pack_id=".$next_id;
	}

list( $dtitles, $dcolors ) = getAllColors( "../../".$file[0]["Name"] );	

?>
<div id='content_wrapper' style='position: absolute; left: 229px; overflow: hidden; visibility: hidden;'>
	<div id='content_box' style='background-color: rgb( 128, 128, 128 ); overflow: hidden;'>
		<div id="fpnopages" style="margin-top: -12.5px; pointer-events: none; display: none; position: absolute; top: 0px; left: 0px; width: 100%; height: 100%; background-color: transparent; z-index: 900; vertical-align: middle;">
			<div style="display: table; width: 100%; height: 100%;">
				<div style="display: table-cell; height: 100%; width: 100%; vertical-align: middle; font-size: 16px; color: #FFF;">
					<?= $lang["flatplan"]["nopage"] ?>
				</div>
			</div>
		</div>
		<div id="kep" class='pagePreview' style=' background-image: url(<?= $imgData; ?>); background-size:cover; background-repeat:no-repeat; position: relative; width: <?= $boxSize['width'] ?>px; height: <?= $boxSize['height'] ?>px;'>
			<div id='backgroundIMGDiv' style='width: 100%; height: 100%; position: absolute;'>
				<?php
							
				if( count( $pages ) == "1" ) {
					switch( $user[0][15] ) {
						case "mediabox":
							$imgData = str_replace( ".pdf", "-cropbox.jpg", $file[0]["Name"] );
							break;
							
						case "trimbox":
							$imgData = str_replace( ".pdf", "-trimbox.jpg", $file[0]["Name"] );
							break;
						}
					
					$imgData = file_get_contents($imgData);
					$imgData = base64_encode($imgData);
					}				

				?>
				
				<img id='backgroundImage' src='<?php echo ( !empty( $imgData ) ? "data:image/jpg;base64,".$imgData : "" ); ?>' style='width: 100%; height: 100%;'>
			</div>
						
			<div id='renderedIMG1' style='width: 100% !important; height: 100% !important; position: absolute;'>
				<img id="renderedSRC1" src="" style="position: absolute; left: 0px;">
			</div>
			<div id='renderedIMG2' style='width: 100% !important; height: 100% !important; position: absolute;'>
				<img id="renderedSRC2" src="" style="position: absolute; left: 0px;">
			</div>
			
			<div id='left_state' style='position:absolute; left: 0;'>
				<div id='state_a' style='right: 0; overflow: hidden; background-position: right; background-size:cover; background-repeat:no-repeat; z-index: 20 !important; width: <?= $boxSize['width'] ?>px; height: <?= $boxSize['height'] ?>px; position: absolute;'>
					<div id='state_a_img_container' style='position: absolute; right: 0;'>
						<img id='state_a_img' src="images/blank.png" style='position: absolute;'>
					</div>
				</div>
				<div id='state_b' style='right: 0; overflow: hidden; background-position: right; background-size:cover; background-repeat:no-repeat; z-index: 10 !important; width: <?= $boxSize['width'] ?>px; height: <?= $boxSize['height'] ?>px; position: absolute;'>
					<img id='state_b_img' src="images/blank.png" style='position: absolute;'>
				</div>
			</div>
			<div id='state_c' style='right: 0; overflow: hidden; background-position: right; background-size:cover; background-repeat:no-repeat; z-index: 20 !important; width: <?= $boxSize['width'] ?>px; height: <?= $boxSize['height'] ?>px; position: absolute;'>
				<img id='state_c_img' src="images/blank.png" style='position: absolute; right: 0;'>
			</div>
			<div id='state_d' style='right: 0; overflow: hidden; background-position: right; background-size:cover; background-repeat:no-repeat; z-index: 10 !important; width: <?= $boxSize['width'] ?>px; height: <?= $boxSize['height'] ?>px; position: absolute;'>
				<img id='state_d_img' src="images/blank.png" style='position: absolute; right: 0;'>
			</div>
			
			<div id='sidebyside' style='position: absolute; left: 0;'>
				<div id='side_a' style=' position: absolute; left: 0; background-size:cover; background-repeat:no-repeat; z-index: 24 !important; width: <?= $boxSize['width'] ?>px; height: <?= $boxSize['height'] ?>px;'>
					<img id='side_a_img' src="images/blank.png" style='position: absolute;'>
				</div>
				<div id='side_b' style='position: absolute; right: 0; background-size:cover; background-repeat:no-repeat; z-index: 26 !important; width: <?= $boxSize['width'] ?>px; height: <?= $boxSize['height'] ?>px;'>
					<img id='side_b_img' src="images/blank.png" style='position: absolute;'>
				</div>
				<div id='side_break' style='position: absolute; left: 0; background: #848484; width: 10px; height: 100%; z-index: 25 !important;'></div>
			</div>
			
			<div id="state_a_boxDraw" style="z-index: 21 !important; width: 0px; height: 0px;"></div>
			<div id="state_b_boxDraw" style="z-index: 11 !important;width: 0px; height: 0px;"></div>
			<div id="boxDraw" style="width: 0px; height: 0px;"></div>
		</div>		
		<div id="commenDisplay" style="width: 0px; height: 0px;"></div>
		<div id="commenDraw" style="width: 0px; height: 0px;"></div>
		<div id="errorInfo" style="display: none; width: 100%; top: 60px; position: absolute; margin:0px auto;"></div>
	</div>
</div>

<div id='fpFooter' style='visibility: hidden;'>
	<?php if( !isMobile() ) { ?>
		<?php
			// Preflight state for both pages, computed once here (separate
			// from the near-identical lookups further down that also drive
			// the approve/reject status widgets) specifically so
			// #preflightMarker2 can sit as a direct sibling of #loading -
			// the SAME position:relative containing block #loading itself
			// is positioned against (right:Npx) - rather than nested inside
			// .footer_content's own separate position:relative context
			// (which is itself offset via left:15px), which would misalign
			// a right-anchored element placed there.
			$pfAlter = $_GET['alter'];
			$pfStatus0 = checkPageStatus( $pages[0], $_GET['id'], $_GET["pack_id"], $pfAlter, $_GET['tag'], $issue, $magazine, $_GET["part"] );
			$pfPageID = array( $pfStatus0[1], "" );
			$pfRow0 = sql_aget( "pageinfo", "id='".$pfPageID[0]."'", "preflight_error" );
			$pfError = array( ( $pfRow0[0]["preflight_error"] == 1 ) ? 1 : 0, 0 );
			if( count( $pages ) > 1 ) {
				$pfStatus1 = checkPageStatus( $pages[1], $_GET['id'], $_GET["pack_id"], $pfAlter, $_GET['tag'], $issue, $magazine );
				$pfPageID[1] = $pfStatus1[1];
				$pfRow1 = sql_aget( "pageinfo", "id='".$pfPageID[1]."'", "preflight_error" );
				$pfError[1] = ( $pfRow1[0]["preflight_error"] == 1 ) ? 1 : 0;
				}
		?>
		<div id='loading' style='position: absolute; margin-top: 8px; right: 11px; top: 0px;'>
			<div id="floatingBarsG">
			<div class="blockG" id="rotateG_01">
			</div>
			<div class="blockG" id="rotateG_02">
			</div>
			<div class="blockG" id="rotateG_03">
			</div>
			<div class="blockG" id="rotateG_04">
			</div>
			<div class="blockG" id="rotateG_05">
			</div>
			<div class="blockG" id="rotateG_06">
			</div>
			<div class="blockG" id="rotateG_07">
			</div>
			<div class="blockG" id="rotateG_08">
			</div>
			</div>
		</div>
		<!-- Right-side (page 2 / Spread View) preflight indicator - to the
		left of #loading (right:11px, #floatingBarsG is 14px wide -> its own
		left edge sits at right:25px; +7px gap, same convention as
		#preflightMarker -> right:32px). Sibling of #loading, not nested in
		.footer_content, so this right:Npx is relative to the same
		containing block #loading uses. Empty/classless (invisible) in
		single-page mode. -->
		<div id='preflightMarker2' onclick='downloadPreflight("<?= $pfPageID[1] ?>")' data-pageid='<?= $pfPageID[1] ?>' class='<?= ( $pfError[1] == 1 ) ? "preflightError" : "" ?>' style='position: absolute; right: 32px; top: 17.5px; transform: translateY(-50%); width: 16.5px; height: 16.5px;'></div>
	<?php } ?>
	
   	<div id='sbs_v1' class='sbs_ver' style='position: absolute; left: 0px; display: none;'></div>
   	<div id='sbs_v2' class='sbs_ver' style='position: absolute; left: 0px; display: none;'></div>
		<div class='footer_content' style='position: relative; left: 15px;'>
	    <div id="zoomdiv">
	      <input id="zoomLevel" onkeypress="return isEnter(event)" class='zoomclass' type='text'>
	      <font color="#FFFFFF" style='font-size: 10px;'>%</font>
	    </div>
		<div id="zoomRange"></div>
			<?php if( !isMobile() ) { ?>
				<div id='mainstatus' class='status1' style='position: absolute; left: 150px;'>
				<?
					$pageID = $text = array();
					$alter = $_GET['alter'];

					$status = checkPageStatus( $pages[0], $_GET['id'], $_GET["pack_id"], $alter, $_GET['tag'], $issue, $magazine, $_GET["part"] );
					$pageID[0] = $status[1];
					$preflightRow = sql_aget( "pageinfo", "id='".$pageID[0]."'", "preflight_error" );
					if( isMobile() ) {
						
						}
					else {
						switch( $status[0] ) {
							case 2:
								$text[0] = "<div style='color: rgb( 1, 188, 0 ) !important;'>Approved</div>";
								break;
							case 3:
								$text[0] = "<div style='color: rgb( 254, 0, 3 ) !important;'>Rejected</div>";
								break;
							default:
								$text[0] = "<div style='width: 70px;'>";
									if( $rights["acceptPage"] ) {
										$text[0] .= "<div style='cursor: pointer; float: left; margin-top: 2px;'><img class='approveButton' onclick='approvePage( \"".$status[1]."\", \"decline\" )' src='images/decline.png'></div><div style='cursor: pointer; float: left;'><img class='approveButton' onclick='approvePage( \"".$status[1]."\", \"accept\" )' src='images/accept.png'></div>";
										}
								$text[0] .= "</div>";
								break;
							}
						
						echo $text[0];
						}
				?>
				</div>
				<?php if( $user[0][26] == 1 ) { ?>
					<div id='colorStdLabel1' title='Color standard'><?= htmlspecialchars( partDetect( $_GET['id'], $pages[0], "color", $_GET["part"] ) ) ?></div>
				<?php } ?>
				<!-- Always rendered (not gated on preflight_error) so the AJAX
				page-navigation path (reloadBG(), see preview_rightPanel.php)
				can toggle/re-target it per page without recreating the DOM
				node - previously this div didn't exist at all when the
				FIRST page loaded had no error, and never got re-evaluated
				on nav, so it either never appeared or stayed stuck lit for
				every page once created. Positioned to the right of
				#zoomRange (left:42px, width:67px -> right edge 109px), with
				the same 7px gap #zoomdiv leaves before #zoomRange (-15+50=35
				to 42) - so 109+7=116, +10px per follow-up request = 126px.
				Vertically centered in #fpFooter's 35px bar via top:17.5px
				(half of 35) + translateY(-50%). Sized 150% of the base 11px
				marker. -->
				<div id='preflightMarker' onclick='downloadPreflight("<?= $pageID[0] ?>")' data-pageid='<?= $pageID[0] ?>' class='<?= ( $preflightRow[0]["preflight_error"] == 1 ) ? "preflightError" : "" ?>' style='position: absolute; left: 126px; top: 17.5px; transform: translateY(-50%); width: 16.5px; height: 16.5px;'></div>
			<?php } ?>

		<?php if( isMobile() ) { ?>
			<!--- <div class='mobileToolBox' data-prev="single" data-next="pair" data-tool="widePage" id="widePage_div" onclick="toggleTool('widePage')" func='widePage'>
				<div class="mobilePagesButton" style="pointer-events: none; height: 35px;">
				<?php 
					ob_start();
					include('images/SVG/widepage.svg');
					echo ob_get_clean();
				?>
				</div>
			</div> -->
			
			<div class='mobileToolBox' data-prev="single" data-next="single" data-tool="pair" onclick="toggleTool('pair')" func='pair'>
				<div class="mobilePagesButton" style="pointer-events: none; height: 35px;">
				<?php 
					ob_start();
					include('images/SVG/spreads.svg');
					echo ob_get_clean();
				?>
				</div>
			</div>
			
			<div class='mobileToolBox' data-prev="pair" data-next="pair" data-tool="single" onclick="toggleTool('single')" func='single'>
				<div class="mobilePagesButton" style="pointer-events: none; height: 35px;">
				<?php 
					ob_start();
					include('images/SVG/singlepage.svg');
					echo ob_get_clean();
				?>
				</div>
			</div>	
		<?php } ?>

		<div id='pageInfoBox'>
			<?php if( isMobile() ) { ?>
				<div class='status2' style=''></div>
				<div id='leftArrow' onclick="changePic('<?= $prev_link ?>')" style='display: inline-block; width: 35px; margin-top: -4px;'>
					<i class="fas fa-caret-left" style="font-size: 50px;"></i>
				</div>
			<?php } else { ?>
				<div id='leftArrow' onclick="changePic('<?= $prev_link ?>')" style='cursor: pointer; position: absolute; left: 300px; width: 35px; height: 35px;'>
					<div class='cssArrow cssArrowLeft'></div>
				</div>

				<div id='leftArrow_hover' onclick="changePic('<?= $prev_link ?>')" style='display:none; cursor: pointer; position: absolute; left: 300px; width: 35px; height: 35px;'>
					<div class='cssArrow cssArrowLeftHover'></div>
				</div>
			<?php } ?>
	
			<div class='pages' style='display: inline-block; position: absolute;'>
				<div class='pv1 pageVer'></div>
				<?
					$numb = array();
					for( $i = 0; $i < count( $pages ); $i++ ) {
						$txt = $pages[$i];
						$alterCode = "";
						for( $y = 0; $y < count( $packs ); $y++ ) {
							if( $packs[$y][5] == $pages[$i] ) {
								$alterCode = substr( $packs[$y][8], 0, -1);
								}
							}	
						
						if( $alterCode != "") $txt .= "[".$alterCode."]";
						$numb[] = $txt;
						}
					?>			
				<input type="text" id='pageNr' value='<?= implode( "-", $numb ) ?>' style='padding: 0; border: 0; width: 64px; min-width: 64px; max-width: 64px; box-sizing: border-box; text-align: center; -webkit-appearance: none; appearance: none;' onkeypress="return isEnter(event, 'jumpToPage' )" onfocus="this.select();">
				<div class='pv2 pageVer'></div>
			</div>

			<?php if( isMobile() ) { ?>
				<div id='rightArrow' onclick="changePic('<?= $next_link ?>')" style='display: inline-block;  width: 35px; margin-top: -4px;'>
					<i class="fas fa-caret-right" style="font-size: 50px;"></i>
				</div>			
			<?php } else { ?>
				<div id='rightArrow' onclick="changePic('<?= $next_link ?>')" style='z-index: 2; cursor: pointer; position: absolute; left: 300px; width: 35px; height: 35px;'>
					<div class='cssArrow cssArrowRight'></div>
				</div>
				<div id='rightArrow_hover' onclick="changePic('<?= $next_link ?>')" style='z-index: 2; display:none; cursor: pointer; position: absolute; left: 300px; width: 35px; height: 35px;'>
					<div class='cssArrow cssArrowRightHover'></div>
				</div>
			<?php } ?>	
		</div>
		<div id='mainstatus' class='status1' style='position: absolute; left: 150px;'></div>		
		<?php if( !isMobile() ) { ?>
			<div class='status2' style='position: absolute; left: 169px;'>
				<? if( count( $pages ) > 1 ) {
					$alter = $_GET['alter'];
				
					$status = checkPageStatus( $pages[1], $_GET['id'], $_GET["pack_id"], $alter, $_GET['tag'], $issue, $magazine );
					$pageID[1] = $status[1];
					switch( $status[0] ) {
						case 2:
							$text[1] = "<div style='color: rgb( 1, 188, 0 ) !important;'>Approved</div>";
							break;
						case 3:
							$text[1] = "<div style='color: rgb( 254, 0, 3 ) !important;'>Rejected</div>";
							break;
						default:
							$text[1] = "<div style='width: 70px;'>";
								if( $rights["acceptPage"] ) {
									$text[1] .= "<div style='cursor: pointer; float: left; margin-top: 4px;'><img class='approveButton' onclick='approvePage( \"".$status[1]."\", \"decline\" )' src='images/decline.png'></div><div style='cursor: pointer; float: left;'><img class='approveButton' onclick='approvePage( \"".$status[1]."\", \"accept\" )' src='images/accept.png'></div>";
									}
							$text[1] .= "</div>";
							break;
						}
					echo $text[1];
					} ?>
			</div>
			<?php if( $user[0][26] == 1 ) { ?>
				<!-- Always rendered regardless of the page's own current
				count($pages) - gating this on count($pages) > 1 meant that if
				the view happened to load in single-page mode, this element
				was never created at all, and switching to spread/pair mode
				afterward (an AJAX-only transition, no page reload) could
				never make it appear since there was no DOM element left for
				later updates to find. Left empty here in single-page mode;
				an AJAX pair-mode switch fills it in. -->
				<div id='colorStdLabel2' title='Color standard'><?= count( $pages ) > 1 ? htmlspecialchars( partDetect( $_GET['id'], $pages[1], "color", $_GET["part"] ) ) : '' ?></div>
			<?php } ?>
		<?php } ?>
	</div>
</div>

<div class='custom-menu floatCommentMenu'>
	<div class="ownerOnly" data-action="approve">
		<?
			echo $lang["flatplan"]["approve_comment"];
		?>
	</div>
	<? if( $rights['deleteComment'] or $user[0][8] == "2" ) { ?>
		<div class="ownerOnly" data-action="delete"><? echo $lang["flatplan"]["remove_comment"]; ?></div>
	<? } ?>
	
	<div class="ownerOnly" style="margin-top: 6px; height: 1px !important; margin-bottom: 2px; border-top: 1px solid #636363;"></div>
	<div data-action="comment"><? echo $lang["flatplan"]["reply_comment"] ?></div>
</div>
<input type="hidden" id='renderCounter' value="0" onchange="loadingBar( $(this).val() )">


<script>
var nopages = false;
function jumpToPage( page ) {
	var p = page.split("-");
	var temp = new Array();
	for( var i = 0; i < p.length; i++ ) {
		if( p[i] != "" ) {
			temp.push( p[i] );	
			}
		}
	
	if( fpPages == "pair" ) {
		$("div[page='"+temp[0]+"']").click();
		}
	
	else {
		$("div[page='"+temp[0]+"']").click();
		}
	}

function selectAllText( el ) {
        if (typeof window.getSelection != "undefined" && typeof document.createRange != "undefined") {
            var range = document.createRange();
            range.selectNodeContents(el);
            var sel = window.getSelection();
            sel.removeAllRanges();
            sel.addRange(range);
        } else if (typeof document.selection != "undefined" && typeof document.body.createTextRange != "undefined") {
            var textRange = document.body.createTextRange();
            textRange.moveToElementText(el);
            textRange.select();
        }
	}

// tesztAjax.php/vtesztAjax.php's response is [imgData, debug, isRemoteRender] -
// data[2] is r3_render_from_fallback() (r3client.php): true when the render
// was served by the local Ghostscript/DynaPDF fallback instead of the render
// node. Red spinner = fallback (R3 is down or struggling), grey = R3 did the
// render. A silent health signal for the team - see #loading.fallback-render
// in client.css.
function updateRenderModeIndicator( data ) {
	$("#loading").toggleClass( "fallback-render", data[2] == true );
	}

// Watchdog for a stuck spinner: renderCounter is incremented before every
// tesztAjax.php call and decremented in that call's success/error handler,
// but a request whose response the browser gives up on for any reason
// (client-side ajax timeout firing while the render-VM round-trip is still
// in flight server-side, a dropped connection, etc.) never reaches either
// handler - the counter then never returns to 0 and the spinner spins
// forever even after a later render completes normally. This doesn't fix
// the underlying loss of that one response, but it guarantees the UI
// recovers instead of staying stuck: if the spinner has been showing for
// this long, something has already gone wrong, so force it back to a
// clean state rather than trust a counter that's demonstrably out of sync.
// Must stay comfortably above every server-side ceiling a legitimate (if
// slow) render can hit - PHP-FPM's request_terminate_timeout (90s) is the
// tightest of those on this stack - or this fires on a render that's still
// genuinely in progress rather than actually lost, hiding the spinner
// before its real completion arrives.
var renderWatchdogTimer = null;
// Renders run on this server now (gs_renderer.php), but a zoom render of a
// heavy page (100+ MB of image data) can take 20s or more.
var RENDER_WATCHDOG_MS = 60000;

// renderCounter counts the renders in flight; the spinner shows while it's
// above 0. Always change it through these two: the watchdogs below reset it
// to 0 while a slow render may still be running, and that render's own
// decrement used to take it to -1 - after which every render only brought
// it back to 0, so the spinner stayed hidden for the rest of the session
// (seen when panning a zoomed view with the hand tool).
function renderStarted() {
	var n = parseInt( $("#renderCounter").val() );
	if( isNaN( n ) || n < 0 ) n = 0;
	$("#renderCounter").val( n+1 ).trigger("onchange");
	// (Re)armed only here, when a render starts: loadingBar() runs every
	// second via renderCounterCheck(), and arming it there kept pushing
	// the deadline out so it never fired.
	if( renderWatchdogTimer ) clearTimeout( renderWatchdogTimer );
	renderWatchdogTimer = setTimeout(function() {
		console.log( "render watchdog fired - renderCounter stuck at "+$("#renderCounter").val()+", forcing spinner off" );
		renderWatchdogTimer = null;
		$("#renderCounter").val( 0 ).trigger( "onchange" );
		}, RENDER_WATCHDOG_MS );
	}
function renderFinished() {
	var n = parseInt( $("#renderCounter").val() );
	$("#renderCounter").val( ( isNaN( n ) || n <= 1 ) ? 0 : n-1 ).trigger("onchange");
	}

function loadingBar( val ) {
	console.log( "Rendercounter: "+val );
	if( parseInt( val ) > 0 ) {
		$("#loading").fadeIn( 100 );
		$("#compRange").slider( "disable" );

		$('select[name="comp_operation"]').prop('disabled', 'disabled');
		$('#fake').addClass("ui-state-disabled");

		}
	if( !( parseInt( val ) > 0 ) ) {
		$("#loading").fadeOut( 100 );
		$("#compRange").slider( "enable" );
		$('select[name="comp_operation"]').prop('disabled', false);
		$('#fake').removeClass("ui-state-disabled");

		if( renderWatchdogTimer ) {
			clearTimeout( renderWatchdogTimer );
			renderWatchdogTimer = null;
			}
		}

	if( mobile ) {
		if( $("#renderCounter").val() == 0 ) {
			$('#content_box').kinetic( 'attach' );
			}
		}
	}

var unit = "<?= $user[0][16] ?>";
var zoom = parseInt( '<?= $zoom ?>' );
var cMode = "";

function pixel( number, zoom2 ) {
	if( zoom2 == undefined ) zoom2 = zoom;
	
	return ( ( number * zoom2 ) / 72 );
	}
	
function point( number, zoom2 ) {
	if( zoom2 == undefined ) zoom2 = zoom;
	
	return number * 72 / zoom2;
	}
	
var changer = 2.83464567;
var bleed = parseInt( "<?= $pub[0][15] ?>" );
var si = "<?= $user[0][16] ?>";
var safety_on = "<?= $user[0][25] ?>";
var safety = parseInt( "<?= $user[0][24] ?>" );

var tempBleed =  (bleed*changer);
var tempKifuto = (5*changer);

var oldmaxscroll = {
	"Left" : 0,
	"Top" : 0
	};
var oldZoom = 0;
var lang = {
  'width': '<?= $lang["flatplan"]["width"] ?>',
  'height': '<?= $lang["flatplan"]["height"] ?>',
  'area': '<?= $lang["flatplan"]["area"] ?>',
  'angle': '<?= $lang["flatplan"]["angle"] ?>',
  'percent': '<?= $lang["flatplan"]["percent"] ?>',
  'percent2': '<?= $lang["flatplan"]["percent2"] ?>'
  };
  
var dcolors = {
<?
	for( $i = 0; $i < count( $dcolors ); $i++ ) {
		echo "'".($i+1)."': '".$dcolors[$i]."',";
		}
?>
  };
 <?
	for( $i = 0; $i < count( $dcolors ); $i++ ) {
		echo "colors['".($i+1)."'] = 'true';";
		echo "addPantone( '".($i+1)."', '".$dcolors[$i]."', '".$dtitles[$i]."' );";
		}
?>

// Set true for the whole span of a zoom-slider drag, cleared one tick after
// mouseup (not synchronously in stop: - jQuery UI's own document-level
// mouseup listener, which fires stop:, runs BEFORE this app's window-level
// mouseup listener further down for the very same native event, so clearing
// it inside stop: itself would already be false by the time that handler's
// check ran). event.target on that native mouseup can't be used to detect
// "this was the zoom slider" instead - jQuery UI tracks the drag via its own
// document mousemove/mouseup listeners, so by release time the cursor (and
// therefore event.target) is wherever the drag ended, which is very often
// nowhere near #zoomRange at all.
var zoomSliderDragging = false;
$( "#zoomRange" ).slider({
  max: 800,
  min: 60,
  value: zoom,
  start: function( event, ui ) {
    zoomSliderDragging = true;
    },
  slide: function( event, ui ) {
    $( "#zoomLevel" ).val( $( "#zoomRange" ).slider("value") );
    },
  stop: function( event, ui ) {
    var newZoom = parseInt( $( "#zoomRange" ).slider("value") );
    if( newZoom < 1 ) newZoom = 1;
    if( newZoom > 1500 ) newZoom = 1500;

    _zoom( '', 'roll', newZoom );
    setTimeout( function() { zoomSliderDragging = false; }, 0 );
    }
  });
$( "#zoomLevel" ).focusout(function() {
  var newZoom = parseInt( $('#zoomLevel').val() );
  if( newZoom < 1 ) newZoom = 1;
  if( newZoom > 1500 ) newZoom = 1500;

  _zoom( '', 'roll', newZoom ); 
  });
  
$(".innerPreview").mCustomScrollbar({
   theme:"dark"
});

var pageID = new Array();
var statusText = new Array();
<?
	for( $i = 0; $i < count( $pageID ); $i++ ) {
		echo "pageID.push(\"".$pageID[$i]."\");";
		echo "statusText.push(\"".str_replace('"', '\"', $text[$i])."\");";
		}
?>
var txt = "";
var fpFilter = $("select[name='fpView']").val();
var maxWidth = 164;

var pageSeparate = '<?= $user[0][14] ?>';
if( mobile ) {
	$( ".mobileToolBox[data-prev='"+pageSeparate+"']" ).show(0);
	}
else {
	$( "#"+pageSeparate ).attr("src", "plugins/images/"+pageSeparate+"On.png" );
	}

$(function() {
	$("select[name='fpView']").change(function(){
		fpFilter = $(this).val();
		});
	});

var opt = '<?= $alter ?>';
// Fetches the real approve/reject status for the current pageID set and
// writes it into .status1/.status2 - extracted out of refreshPageStatus()
// so navigation (reloadBG(), see preview_rightPanel.php) can call this
// directly, synchronously with the rest of the page's metadata, instead of
// only ever finding out via refreshPageStatus()'s own free-running 600ms
// poll. That poll used to be the ONLY place .status1/.status2's real content
// (as opposed to page number/version badges/color-standard label, all set
// directly by reloadBG()) ever got refreshed - navigating to a new page left
// it showing the PREVIOUS page's approval state until the poll's next tick
// happened to land, unsynchronized with navigation. If that tick landed
// after rendering() had already finished and repositioned the footer once
// (using the stale width), the poll's own catch-up update produced a
// second, visibly different reposition a moment later - the "settles twice"
// jitter. Does not call centerToolbar() itself or reschedule anything -
// purely fetch-and-apply; onComplete(statusChanged) lets each caller decide
// what layout/scheduling follow-up (if any) is appropriate for its own
// context.
function applyPageStatus( onComplete ) {
	var Pages = pageID.toString();
	$.ajax	({
		url:"engine/flatplan_ajax.php",
		data: 'op=refreshPageStatus&pagesID='+Pages+'&fpver='+opt+'&intra_user=<?= $_SESSION['intra_user'] ?>&part='+$("#part").val(),
		dataType: 'json',
		success:function( data ) {
			// Answer for pages no longer shown (a background poll sent just
			// before a navigation, landing after it): don't write the old
			// page's buttons into the footer. The footer is now revealed
			// before the high-res render, so this window matters more.
			// onComplete still runs so the poll keeps rescheduling itself;
			// reloadBG()'s own callback is gen-checked (footerStatusApplied).
			if( pageID.toString() !== Pages ) {
				if( typeof onComplete === "function" ) onComplete( false );
				return;
				}
			var statusChanged = writePageStatus( data );
			if( typeof onComplete === "function" ) onComplete( statusChanged );
			}
		});
	}

// Writes refreshPageStatus-shaped HTML (one entry per displayed page) into
// .status1/.status2; returns whether anything changed. Used by
// applyPageStatus() and by reloadBG(), whose response now carries the same
// HTML (data[20], see engine/page_status.php) so a page turn has its footer
// status without a second request.
function writePageStatus( data ) {
	var statusChanged = false;
	for( var i = 0; i < data.length; i++ ) {
		if( data[i] != statusText[i] ) {
			statusText[i] = data[i];
			$( ".status"+(i+1) ).html( data[i] );
			statusChanged = true;
			}
		}
	if( i < 2 ) {
		$( ".status2" ).html( '' );
		}
	$("#pstatus>div>img").mouseenter(function(e) {
		var id = $(this).parent().attr("id");
		var search = id.indexOf("_hover");
		if( search == -1 ) {
			$("#"+id).fadeOut(1);
			$("#"+id+"_hover").fadeIn(1);
			}
		else {
			$("#"+id).fadeIn(1);
			$("#"+id+"_hover").fadeOut(1);
			}
		});
	$("#pstatus>div>img").mouseleave(function(e) {
		var id = $(this).parent().attr("id");
		var search = id.indexOf("_hover");
		if( search == -1 ) {
			$("#"+id).fadeOut(1);
			$("#"+id+"_hover").fadeIn(1);
			}
		else {
			id = id.substring( 0, search );
			$("#"+id).fadeIn(1);
			$("#"+id+"_hover").fadeOut(1);
			}
		});
	return statusChanged;
	}

// Background safety net for status changes that happen while the user is
// just sitting on a page (someone else approves/rejects it elsewhere) -
// navigation itself no longer depends on this, see applyPageStatus() above.
function refreshPageStatus() {
	applyPageStatus( function( statusChanged ) {
		// .status1/.status2's width changes with approval state (the
		// two-button REJECT/APPROVE group is wider than a plain
		// "Approved"/"Rejected" text), and #colorStdLabel1/2 trail directly
		// off that width - reposition them whenever it changed. Skipping the
		// reposition here while disableZoom is true loses nothing - a
		// render is in flight, which will call applyPageStatus()+
		// centerToolbar() itself once it's ready (see reloadBG()).
		if( statusChanged && !disableZoom ) centerToolbar();
		fit_box();
		setTimeout(function(){ refreshPageStatus(); }, 600);
		});
	}
refreshPageStatus();

function changeOpt( val ) {
	$("#alter_"+opt).removeClass('alterSelected');
	opt = val;
	$("#alter_"+opt).addClass('alterSelected');
	
	$.ajax	({
		url:"engine/flatplan_ajax.php",
		data: 'op=changeOpt&opt='+val+'&intra_user=<?= $_SESSION['intra_user'] ?>',
		dataType: 'json',
		success:function( data ) {
			PageType = val;
			getFirstPage();
			}
		});
	}

$("#part").change(function(){
	loadPages();
	getFirstPage();
	});

function getFirstPage() {
	$.ajax	({
		url:"engine/flatplan_reloadbg.php",
		data: 'op=getFirstPage&intra_user=<?= $_SESSION['intra_user'] ?>&part='+$("#part").val()+'&pageNumbering=<?= $pn ?>&id='+pub+'&alter='+PageType+'',
		dataType: 'json',
		success:function( data ) {
			changePic("?page=flatlpan_preview&type="+data[0][6]+"&alter="+PageType+"&id="+pub+"&p="+data[0][5]+"&clk="+data[0][5]+"&pack_id="+data[0][1]+"");
			}
		});
	}

var firstRun = true;
var realfirstRun = true;

// Page-list thumbnails arrive with their URL in a --lazy-bg custom property
// (lazyThumbs=1, see loadPagePair in engine/flatplan_ajax.php); only those in
// or near the visible part of the list get their real background, so the
// first page load isn't queued behind hundreds of thumbnail downloads.
var lazyThumbsObserver = null;
function lazyThumbsShow( el ) {
	var bg = el.style.getPropertyValue( '--lazy-bg' );
	if( bg ) {
		el.style.backgroundImage = bg;
		el.style.removeProperty( '--lazy-bg' );
		}
	}
function lazyThumbsObserve() {
	var els = $('.innerPreview').find('[style*="--lazy-bg"]').get();
	if( !( 'IntersectionObserver' in window ) ) {
		els.forEach( lazyThumbsShow );
		return;
		}
	if( lazyThumbsObserver ) lazyThumbsObserver.disconnect();
	lazyThumbsObserver = new IntersectionObserver( function( entries, obs ) {
		entries.forEach( function( entry ) {
			if( entry.isIntersecting ) {
				lazyThumbsShow( entry.target );
				obs.unobserve( entry.target );
				}
			});
		}, { root: $('.innerPreview')[0], rootMargin: '600px 0px' } );
	els.forEach( function( el ) { lazyThumbsObserver.observe( el ); } );
	}
var cache = "<?= time() ?>";
function loadPages() {
	$.ajax	({
		url:"engine/flatplan_ajax.php",
		data: 'op=loadPagePair&type=fpPreview&lazyThumbs=1&filter='+fpFilter+'&opt='+opt+'&maxWidth='+maxWidth+'&cache='+cache+'&id=<?= $_GET["id"] ?>&intra_user=<?= $_SESSION['intra_user'] ?>&part='+$("#part").val()+'&pageNumbering=<?= $pn ?>',
		dataType: 'json',
		success:function( data ) {
			//processChecker = false;
			if( txt != data[0] ) {
				$('.innerPreview').html( data[0] );
				lazyThumbsObserve();

				if( data[2] == "1" ) {
					$("#fpnopages").show(0);
					$(".footer_content, #loading").hide(0);
					nopages = true;
					}
				else {
					$("#fpnopages").hide(0);
					$(".footer_content, #loading").show(0);
					nopages = false;
					}
				
				txt = data[0];
				for( var a = 0; a < data[1].length; a++ ) {
					alterHandle( data[1][a] );
					}
				}

			if( firstRun ) {
				setTimeout(function(){
					if( data[2] == "1" ) {
						top = 0;
						$("#fpnopages").show(0);
						$(".footer_content, #loading").hide(0);
						$("#renderCounter").val(-1);
						nopages = true;
						}
					else {
						var top = ( ( $(".innerPreview").scrollTop() + $("#"+parseInt( page )+"_selector").parent().offset().top )-$(".innerPreview").offset().top ) - ( thumbsScrollCorrection = parseInt( $(".innerPreview").height() )/2 )+$("#"+page+"_selector").parent().height();
						$("#fpnopages").hide(0);
						$(".footer_content, #loading").show(0);
					//	$("#renderCounter").val(-1);
						nopages = false;
						}
					var thumbsScrollCorrection = parseInt( $(".innerPreview").height() )/2;
					
					if( top < 0 ) top = 0;
					
					$('.innerPreview').animate({ scrollTop: ( top ) }, 500);
					firstRun = false;
					if( realfirstRun == true ) {
						reloadBG();
						}
					realfirstRun = false;

					fpInitOverlayReady.pages = true;
					if( nopages ) fpInitOverlayReady.canvas = true;
					fpInitOverlayCheck();
					}, 20 );
				}
						
			setTimeout(function(){ loadPages(); }, 1000);
			}
		});
	}
loadPages();

// renderer

var fpBox = {
	'Width': parseInt( $("#content_box").width() ),
	'Height': parseInt( $("#content_box").height() )
	}

var fpPages = '<?= $user[0][14]; ?>';
var pages = '<?= count($pages) ?>';
var viewComment = parseInt( "<?= intval( $rights['viewComment'] ); ?>" );
if( mobile ) {
	viewComment = 0;
	}
	
var replyComment = parseInt( "<?= intval( $rights['replyComment'] ); ?>" );
var trimbox =  {};
var bleedbox =  {};
var cropbox =  {};
var cBox = {};

$('#zoom_in').show( 200 );
$('#zoom_out').show( 200 );

cBox[0] = {<?
	echo "'Left': '".$correctionBox[0]["Left"]."'.replace(',', '.'), ";
	echo "'Bottom': '".$correctionBox[0]["Bottom"]."'.replace(',', '.'), ";
	echo "'Right': '".$correctionBox[0]["Right"]."'.replace(',', '.'), ";
	echo "'Top': '".$correctionBox[0]["Top"]."'.replace(',', '.')";
	?>}
cBox[1] = {<?
	echo "'Left': '".$correctionBox[1]["Left"]."'.replace(',', '.'), ";
	echo "'Bottom': '".$correctionBox[1]["Bottom"]."'.replace(',', '.'), ";
	echo "'Right': '".$correctionBox[1]["Right"]."'.replace(',', '.'), ";
	echo "'Top': '".$correctionBox[1]["Top"]."'.replace(',', '.')";
	?>}
cBox[2] = '<?= $correctionBox[2] ?>';
trimbox[0] = {<?
	echo "'Left': '".$trim[0]["Left"]."'.replace(',', '.'),";
	echo "'Top': '".$trim[0]["Bottom"]."'.replace(',', '.'),";
	?>}
trimbox[1] = {<?
	echo "'Left': '".$trim[1]["Left"]."'.replace(',', '.'),";
	echo "'Top': '".$trim[1]["Bottom"]."'.replace(',', '.'),";
	?>}

trimbox[0] = {<?
	echo "'Left': '".$trim[0]["Left"]."'.replace(',', '.'),";
	echo "'Top': '".$trim[0]["Bottom"]."'.replace(',', '.'),";
	?>}
trimbox[1] = {<?
	echo "'Left': '".$trim[1]["Left"]."'.replace(',', '.'),";
	echo "'Top': '".$trim[1]["Bottom"]."'.replace(',', '.'),";
	?>}

var file = {};
file[0] = {<?
	echo "'Name': '".$file[0]["Name"]."'.replace(',', '.'),";
	echo "'Right': '".$file[0]["Right"]."'.replace(',', '.'),";
	echo "'Top': '".$file[0]["Top"]."'.replace(',', '.'),";
	echo "'Left': '".$file[0]["Left"]."'.replace(',', '.'),";
	echo "'Bottom': '".$file[0]["Bottom"]."'.replace(',', '.'),";
	echo "'Width': pixel( ".$file[0]["Width"]." )";
	?>}

file[1] = {<?
	echo "'Name': '".$file[1]["Name"]."',";
	echo "'Right': '".$file[1]["Right"]."'.replace(',', '.'),";
	echo "'Top': '".$file[1]["Top"]."'.replace(',', '.'),";
	echo "'Left': '".$file[1]["Left"]."'.replace(',', '.'),";
	echo "'Bottom': '".$file[1]["Bottom"]."'.replace(',', '.'),";
	echo "'Width': pixel( ".$file[1]["Width"]." )";
	?>}

var origPic = {
	Width: parseInt( '<?= $fullSizes ?>' ),
	Height: parseInt( '<?= $sizes["Top"] ?>' ),
	};

// Exact page-box size in points (no truncation). The fast-preview JPEG is
// stretched to pixel(defaultSizes) while the high-res R3 render is drawn
// at its natural size, which is pixel(true size); truncating 773.86 pt to
// 773 (and 869.97 px to 869) made the preview ~0.15% shorter, so it
// visibly shifted when the R3 render replaced it (or was removed on a
// page turn). The box is now sized fractionally to match.
var defaultSizes = {
	Width: parseFloat( '<?= $boxSizeExact["width"] ?>' ),
	Height: parseFloat( '<?= $boxSizeExact["height"] ?>' ),
	};

var defaultSizesTrim = {};
if( file[0]['Left'] != "0" ) {
	defaultSizesTrim['Width'] = parseInt( '<?= point_( $boxSize["width"], $zoom ) ?>' );
	defaultSizesTrim['Height'] = parseInt( '<?= point_( $boxSize["height"], $zoom ) ?>' );
	}
if( file[0]['Left'] == "0" ) {

	if( pages > 1 ) {
		defaultSizesTrim['Width'] = (parseFloat(file[0]['Right'])+parseFloat(file[1]['Right']))-trimbox[0]['Left']-trimbox[1]['Left'];
		}
	else {
		defaultSizesTrim['Width'] = parseFloat( file[0]['Right'] )-(2*parseFloat( trimbox[0]['Left']));
		}
	
	defaultSizesTrim['Height'] = parseFloat(file[0]['Top'])-(2*trimbox[0]['Top']);
	}
 
var alphaBoxSize = {
	width: pixel( defaultSizes['Width'] ),
	height: pixel( defaultSizes['Height'] )
	}
	
var width, height;
var down = false;
var delayed = 0;
var ajaxDisabled = false;
var img = 1;
var disableZoom = false;
// Safety-net watchdog: disableZoom is the shared busy-guard set true by every
// zoom/nav action (changePic(), _zoom(), reloadBG()) and is meant to be
// cleared by that action's matching render success/error handler. We've had
// reports of it getting permanently stuck true after back-navigation in
// spread/pair mode specifically - no error shown, no recovery short of a full
// page refresh - and despite extensive testing could not pin down and force
// the exact trigger on demand. Rather than leave users stuck, this watchdog
// guarantees recovery regardless of root cause: if the guard has been
// continuously true for longer than any legitimate render takes, force-clear
// it and log the state that led here so a stuck report can be diagnosed from
// the browser console.
var disableZoomWatchdogTicks = 0;
setInterval( function() {
	if( disableZoom ) {
		disableZoomWatchdogTicks++;
		if( disableZoomWatchdogTicks >= 12 ) {
			console.warn( "disableZoom watchdog: forcibly recovering after "+disableZoomWatchdogTicks+"s stuck. page="+page+" clk="+clk+" pack_id="+pack_id+" zoom="+zoom+" fpPages="+fpPages+" renderCounter="+$("#renderCounter").val() );
			disableZoom = false;
			// Not resetting renderCounter here: a render can legitimately
			// take longer than this (heavy pages, several queued pan
			// renders), and zeroing the counter under it hid the spinner.
			// The render watchdog (RENDER_WATCHDOG_MS) handles a counter
			// stuck by a lost response.
			$("#boxDraw").css( "display", "none" );
			disableZoomWatchdogTicks = 0;
			}
		}
	else {
		disableZoomWatchdogTicks = 0;
		}
	}, 1000 );
var actualPos = {};
var loadedCommandBindings = false;

var myElement = document.getElementById('kep');

var mc = new Hammer.Manager(myElement);

// create a pinch and rotate recognizer
// these require 2 pointers
var pinch = new Hammer.Pinch();
var rotate = new Hammer.Rotate();

// we want to detect both the same time
pinch.recognizeWith(rotate);

// add to the Manager
mc.add([pinch, rotate]);

$('body').mouseup(function() { 
			if( graphState != "" )
				stopDraw();
			});

$( '#content_box' )
	.mousedown(function() {
		if( graphState == "magnify" )
			startDraw();
		})
	.mouseup(function() { 
		if( graphState == "magnify" )
			stopDraw();
		})
	.mousemove(function(e) { coordinate(e); });

$( '.pagePreview' )
	.mousedown(function() {
		if( graphState != "" )
			startDraw();
		})
	.mouseup(function() { 
		if( graphState != "" )
			stopDraw();
		})
	.mousemove(function(e) { coordinate(e); });

function rendering( command, newZoom ) {
	if( mobile ) {
		//alert( "renderingbe "+pinching );
		}
		
	var currentPos = {
		left: $('#content_box').scrollLeft(),
		top: $('#content_box').scrollTop()
		}
	
	if( currentPos.left != actualPos.left || currentPos.top != actualPos.top || command == "force" ) {	
		remarksHide( true );
		ajaxDisabled = true;
		$('#content_box').kinetic( 'detach' );
				
		var boxSize = {
			width: pixel( defaultSizes['Width'] ),
			height: pixel( defaultSizes['Height'] )
			}
		
		if( cMode == "SideBySide" ) {
			boxSize.width = boxSize.width*2+9;
			}	
					
		if( boxSize.width != alphaBoxSize.width ) {
			var difW, difH;
			$("#renderedIMG1").hide( 0 );
			$("#renderedIMG2").hide( 0 );	

			setTimeout( function(){
				refreshComments('');
				}, 50);
			
			boxSize = {
				width: pixel( defaultSizes['Width'] ),
				height: pixel( defaultSizes['Height'] )
				}
						
			if( cMode == "SideBySide" ) {
				boxSize.width = boxSize.width*2+9;
				}					
				
			currentPos = {
				left: $('#content_box').scrollLeft(),
				top: $('#content_box').scrollTop()
				}			
			}	
		var oldScroll = {
			"Left" : $("#content_box").scrollLeft(),
			"Top": $("#content_box").scrollTop()
			};
					
		if( pages == "1" ) {
			$(".pagePreview").css({
				"width": boxSize.width+"px",
				"height": boxSize.height+"px"
				});

			$("#state_a, #state_b, #left_state, #state_a_img_container").css({
				"width": boxSize.width+"px",
				"height": boxSize.height+"px"
				});
			}
		if( pages == "2" ) {
			$(".pagePreview").css({
				"width": boxSize.width+"px",
				"height": boxSize.height+"px"
				});
			$("#state_a, #state_b, #state_c, #state_d, #left_state, #state_a_img_container").css({
				"width": (boxSize.width/2)+"px",
				"height": boxSize.height+"px"
				});					
			}
		console.log( "DEBUG BOXSIZE HEIGHT :"+boxSize.height );	
		$("#compRange").slider( "value", $('#compRange').slider("option", "value") );
								
		switch( newZoom ) {
			case 'button':
			case 'roll':
				var maxScroll = {
					"Left" : parseFloat( $(".pagePreview").width() ) - parseFloat( $("#content_box").width() ),
					"Top" : parseFloat( $(".pagePreview").height() ) - parseFloat( $("#content_box").height() )
					};
				if( maxScroll["Left"] < 0 ) maxScroll["Left"] = 0;
				if( maxScroll["Top"] < 0 ) maxScroll["Top"] = 0;
				var newLeft = parseFloat( maxScroll.Left ) / parseFloat( oldmaxscroll.Left ) * parseFloat( oldScroll.Left );
				var newTop = parseFloat( maxScroll.Top ) / parseFloat( oldmaxscroll.Top ) * parseFloat( oldScroll.Top );
				
				$("#content_box").scrollLeft( newLeft );
				$("#content_box").scrollTop( newTop );
				if( isNaN( newLeft ) && maxScroll.Left > 0 ) {
					$("#content_box").scrollLeft( maxScroll.Left/2 );
					}
				if( isNaN( newTop ) && maxScroll.Top > 0 ) {
					$("#content_box").scrollTop( maxScroll.Top/2 );
					}
				break;
			case 'magnify':
				$("#content_box").scrollLeft( scrollCorrection.left );
				$("#content_box").scrollTop( scrollCorrection.top );
				break;
			}
				
		var positions = {};		
		if( $(".pagePreview").width() > $("#content_box").width() ) {
			positions['left'] = point( $("#content_box").scrollLeft() )-cBox[0]["Left"];
			positions['right'] = positions.left + point( $("#content_box").innerWidth() );
			positions['width'] = $("#content_box").innerWidth();
			
			positions['small'] = "false";
			}
		else {
			if( pages == 1 ) {
				positions['left'] = file[0].Left;
				positions['right'] = file[0].Right;
				positions['width'] = pixel( file[0].Right-file[0].Left );
				positions['small'] = "true";
				}
			if( pages == 2 ) {
				positions['left'] = point( $("#content_box").scrollLeft() )-cBox[0]["Left"];
				positions['right'] = positions.left + point( $("#content_box").innerWidth() );
				positions['width'] = $("#content_box").innerWidth();
				positions['small'] = "false";
				}
			}

		if( $(".pagePreview").height() > $("#content_box").height() ) {
			positions['bottom'] = parseFloat( file[0].Bottom) + point( ( $(".pagePreview").outerHeight(true) )-( $("#content_box").scrollTop() )-( $("#content_box").outerHeight(true) ) ),
			positions['top'] = positions.bottom + point( $("#content_box").innerHeight() );
			positions['height'] = $("#content_box").innerHeight();
			}
		else {
			positions['top'] = file[0].Top;
			positions['bottom'] = file[0].Bottom;
			positions['height'] = pixel( file[0].Top-file[0].Bottom );
			}		
		
		if( pages > 1 )
			correction = {
				0: {
					"Bottom": parseFloat(trimbox[0]["Bottom"])-tempBleed-tempKifuto-cropbox[0]["Bottom"],
					"Left": parseFloat(trimbox[0]["Left"])-tempBleed-tempKifuto-cropbox[0]["Left"]
					},
				1: {
					"Bottom": parseFloat(trimbox[1]["Bottom"])-tempBleed-tempKifuto-cropbox[1]["Bottom"],
					"Left": parseFloat(trimbox[1]["Left"])-tempBleed-tempKifuto-cropbox[1]["Left"]
					}
				}
		else {
			correction = {
				0: {
					"Bottom": parseFloat(trimbox[0]["Bottom"])-tempBleed-tempKifuto-cropbox[0]["Bottom"],
					"Left": parseFloat(trimbox[0]["Left"])-tempBleed-tempKifuto
					}
				}			
			}
			
			
		renderStarted();
		var sendcolors = colors;

		// Fast preview is now at its final size/position: remarks may show,
		// the high-res render below builds up underneath them. Same moment
		// for the footer's approve/reject + color standard (see
		// hideFooterControls()), so the whole footer lands with the preview.
		$(".pagePreview").fadeIn( 200, remarksViewReady );
		footerPreviewShown();
		
		if( !mobile || zoom > 80 ) {
			$("#kep").css("overflow", "hidden");
			if( mobile ) {
				//kep				
				var pan = new Hammer.Pan({ direction: Hammer.DIRECTION_ALL, threshold: 0 });
				mc.remove( pan );
				$('#content_box').kinetic( 'detach' );
				//alert( "bentvagyok" );
				}
			
			$.ajax	({
				url:"tesztAjax.php?zoom="+zoom+"&pubid=<?= $pub[0][0] ?>&intra_user=<?= $_SESSION['intra_user'] ?>&pdfstand=<?= $pdfstand ?>",
				type: "POST",
				data: { positions : positions, file: file, colors: sendcolors, cBox: cBox, fpBox: fpBox, trimbox: trimbox, corr: correction },
				dataType: 'json',
				error:function( data ) {
					console.log( "ez bizony túlcsordult" );
					$.ajax	({
						url:"tesztAjax.php?zoom="+zoom+"&pubid=<?= $pub[0][0] ?>&intra_user=<?= $_SESSION['intra_user'] ?>&pdfstand=Web",
						type: "POST",
						data: { positions : positions, file: file, colors: sendcolors, cBox: cBox, fpBox: fpBox, trimbox: trimbox, corr: correction },
						dataType: 'json',
						timeout: 30000, // was 6000 - too short for a render-VM round-trip (upload + remote r3 + download); see RENDER_WATCHDOG_MS above for the reasoning on the ceiling this needs to stay under
						// This fallback (retried after the primary request above
						// already errored/timed out) had no error handler at all -
						// if it also failed, #renderCounter (incremented once before
						// either request was sent) never got decremented, so
						// loadingBar() kept the spinner showing forever with no
						// further render ever completing to clear it. Mirrors the
						// state cleanup the success handlers do, just without an
						// image to show.
						error:function( data ) {
							console.log( "render fallback also failed - clearing renderCounter so the spinner doesn't stick" );
							ajaxDisabled = false;
							renderFinished();
							if( graphState == "magnify" ) {
								$( "#zoomRange" ).slider( "option", { disabled: false } );
								}
							disableZoom = false;
							},
						success:function( data ) {
							updateRenderModeIndicator( data );
							if( img > 2 ) img = 1;


							$("#renderedIMG"+img).css({
								left: ( $('#content_box').scrollLeft())+"px",
								top: $('#content_box').scrollTop()+"px",
								});

							$("#renderedSRC"+img).attr('src', data[0] );

							switch( img ) {
								case 1:
									$("#renderedIMG2").hide( 20 );
									break;
								case 2:
									$("#renderedIMG1").hide( 20 );
									break;
								}
							$("#renderedIMG"+img).fadeIn(0).show(0);

							ajaxDisabled = false;

							img++;

							$( '.pagePreview' ).mousemove();
							if( viewComment && !loadedCommandBindings ) {
								setTimeout( function(){
									refreshComments('');
									}, 50);
								$(".commentEnabler").click(function(e){
									toggleComments(e);
									});
								$( document ).bind('keydown', function(e) {
									if( e.keyCode == "49" && !disable ) { $(".commentEnabler")[0].click(); }
									if( e.keyCode == "50" && !disable ) { $(".commentEnabler")[1].click(); }
									if( e.keyCode == "51" && !disable ) { $(".commentEnabler")[2].click(); }
									if( e.keyCode == "52" && !disable ) { $("#square").click(); }
									if( e.keyCode == "53" && !disable ) { $("#circle").click(); }
								
									if( e.keyCode == "32" && !disable ) {;
										e.preventDefault();
										toggleComments( 'all' );
										}
									});
								loadedCommandBindings = true;
								}
							renderFinished();
							if( graphState == ""  ) {
								 if( !mobile )
									 $('#content_box').kinetic( 'attach' );
								 }
							if( graphState == "magnify" ) {
								$( "#zoomRange" ).slider( "option", { disabled: false } );
								}
							disableZoom = false;
							showFooterControls();
							setTimeout(function() { refreshComments(''); }, 200 );
							var currentPos = {
								left: $('#content_box').scrollLeft(),
								top: $('#content_box').scrollTop()
								}
								
							actualPos = currentPos;
							alphaBoxSize = boxSize;
							createBoxes();
							}
						});
					},
				timeout: 30000, // was 6000 - too short for a render-VM round-trip (upload + remote r3 + download); see RENDER_WATCHDOG_MS above for the reasoning on the ceiling this needs to stay under
				success:function( data ) {
					updateRenderModeIndicator( data );
					if( img > 2 ) img = 1;


					$("#renderedIMG"+img).css({
						left: ( $('#content_box').scrollLeft())+"px",
						top: $('#content_box').scrollTop()+"px",
						});

					$("#renderedSRC"+img).attr('src', data[0] );
				
					switch( img ) {
						case 1:
							$("#renderedIMG2").hide( 20 );				
							break;					
						case 2:	
							$("#renderedIMG1").hide( 20 );
							break;
						}
					$("#renderedIMG"+img).fadeIn(0).show(0);
	
					ajaxDisabled = false;
				
					img++;	
	
					$( '.pagePreview' ).mousemove();							
					if( viewComment && !loadedCommandBindings ) {
						setTimeout( function(){
							refreshComments('');
							}, 50);
						$(".commentEnabler").click(function(e){
							toggleComments(e);
							});
						$( document ).bind('keydown', function(e) {
							if( e.keyCode == "49" && !disable ) { $(".commentEnabler")[0].click(); }
							if( e.keyCode == "50" && !disable ) { $(".commentEnabler")[1].click(); }
							if( e.keyCode == "51" && !disable ) { $(".commentEnabler")[2].click(); }
							if( e.keyCode == "52" && !disable ) { $("#square").click(); }
							if( e.keyCode == "53" && !disable ) { $("#circle").click(); }
						
							if( e.keyCode == "32" && !disable ) {;
								e.preventDefault();
								toggleComments( 'all' );
								}
							});
						loadedCommandBindings = true;
						}
					renderFinished();
					if( graphState == ""  ) {
						 if( !mobile )
							 $('#content_box').kinetic( 'attach' );
						 }
					if( graphState == "magnify" ) {
						$( "#zoomRange" ).slider( "option", { disabled: false } );
						}
					disableZoom = false;
					showFooterControls();
					setTimeout(function() { refreshComments(''); }, 200 );
					var currentPos = {
						left: $('#content_box').scrollLeft(),
						top: $('#content_box').scrollTop()
						}
						
					actualPos = currentPos;
					alphaBoxSize = boxSize;
					createBoxes();
					}
				});
			}
		else {
					$( '.pagePreview' ).mousemove();							
					if( viewComment && !loadedCommandBindings ) {
						setTimeout( function(){
							refreshComments('');
							}, 50);
						$(".commentEnabler").click(function(e){
							toggleComments(e);
							});
						$( document ).bind('keydown', function(e) {
							if( e.keyCode == "49" && !disable ) { $(".commentEnabler")[0].click(); }
							if( e.keyCode == "50" && !disable ) { $(".commentEnabler")[1].click(); }
							if( e.keyCode == "51" && !disable ) { $(".commentEnabler")[2].click(); }
							if( e.keyCode == "52" && !disable ) { $("#square").click(); }
							if( e.keyCode == "53" && !disable ) { $("#circle").click(); }
						
							if( e.keyCode == "32" && !disable ) {;
								e.preventDefault();
								toggleComments( 'all' );
								}
							});
						loadedCommandBindings = true;
						}
					renderFinished();
					if( graphState == ""  ) {
						 $('#content_box').kinetic( 'attach' );
						 }
					if( graphState == "magnify" ) {
						$( "#zoomRange" ).slider( "option", { disabled: false } );
						}
					disableZoom = false;
					showFooterControls();
					setTimeout(function() { refreshComments(''); }, 200 );
					var currentPos = {
						left: $('#content_box').scrollLeft(),
						top: $('#content_box').scrollTop()
						}
						
					actualPos = currentPos;
					alphaBoxSize = boxSize;
					createBoxes();			
			}
		}
	}

$('#content_box').on('mousedown', function() {
	down = true;
	});

var norefresh = [ "compareTable", "compare_selector", "comp_operation", "compRange", "inner", "hover", "custom-menu", "ownerOnly", "commentBox", "replyComment", "subCancel", "subSave", "panel_top", "panel", "panelElement", "commentText", "commentEnabler", "square", "circle", "dot", "rightPanel", "rightPanel_top", "cyan", "magenta", "yellow", "kblack", "rightPanelElement", "rightPanel_bottom", "fpstatusbutton", "approveButton" ];
window.addEventListener("mouseup", function(event) {
	if( event.button == 0 ) {
		// #zoomRange (the zoom slider) already drives its own dedicated
		// render/scroll-adjust cycle via its jQuery UI "stop" handler ->
		// _zoom() -> placeBox() -> rendering('force', ...). Its drag-handle
		// element has no id and a multi-class className (e.g.
		// "ui-slider-handle ui-corner-all ui-state-default"), so it never
		// matched the plain id/className lookups below the way "compRange"
		// does for the compare slider - every mouseup ending a zoom-slider
		// drag ALSO fell through to the generic rendering() call 10ms later,
		// firing a second, uncoordinated render + scroll-adjustment pass
		// concurrently with the slider's own. The two raced over
		// oldmaxscroll/actualPos, corrupting the scroll bookkeeping that
		// later zoom steps (and centerToolbar()) depend on - the page
		// appearing to "jump" and the slider seeming to stop responding.
		// zoomSliderDragging (not event.target ancestry - see its own
		// definition) is what actually identifies "this mouseup belongs to
		// the zoom slider", since a drag can end with the cursor anywhere,
		// not necessarily still over #zoomRange.
		if( !zoomSliderDragging ) {
		if( jQuery.inArray( event.target.id, norefresh ) == -1 ) {
			if( jQuery.inArray( event.target.className, norefresh ) == -1 ) {
				down = false;
				if( !ajaxDisabled ) {
					setTimeout( function() {
						if( graphState != "magnify" || graphState != "colorPicker" ) {
							if( compareMode == "on" && graphState != "magnify" ) {
								if( cMode == "SideBySide" ) {
									renderComparePages( $("select[name='state_a']").val(), "side_a", 0 );
									renderComparePages( $("select[name='state_b']").val(), "side_b", 1 );
									}

								else {
									renderComparePages( $("select[name='state_a']").val(), "state_a", 0 );
									renderComparePages( $("select[name='state_b']").val(), "state_b", 1 );
									if( pages == "2" ) {
										renderComparePages( $("select[name='state_c']").val(), "state_c", 3 );
										renderComparePages( $("select[name='state_d']").val(), "state_d", 4 );
										}
									}
								}

							rendering();
							}
						}, 10 );
					}
				}
			}
		}
		}
	});

$('#content_box').kinetic();

// commentelő
var extraCorrection = {
	"Left" : 0,
	"Top": 0
	}

var user = "<?= $_SESSION['intra_user'] ?>";
var page = "<?= $_GET['p'] ?>";
var clk = "<?= $_GET['clk'] ?>";
var pub = "<?= $_GET['id'] ?>";
var tag = "<?= $tag ?>";
var pack_id = "<?= $_GET['pack_id'] ?>";
var PageType = "<?= $_GET['alter'] ?>";
var toggle = {
	all: 'block',
	comment: 'block',
	comment2: 'block',
	comment3: 'block'
	};
var tempState = "";
var disable = 0; 
var zoom_ = 0;
var divSize = "";
var activeDivPos = "";
var activeDiv = "";
var comments = new Array();
var nextCommentCounter = 0;
var nextAlterCounter = 0;
var nextDraw = 1;
var relativePosition = "";
var minHeight = 0;
var drawing = false;
var graphState = "";
var previewPic = "";

var $idown;
function downloadPreflight( id ) {
	var link = "filedownload.php?type=preflight&id="+id;

	if ($idown) { $idown.attr('src', link); }
	else { $idown = $('<iframe>', { id:'idown', src:link }).hide().appendTo('body'); }
	}

// Detailed Warning/Error hover tooltip for the .preflightError marker - see
// flatplan.php for the full rationale (same feature, same markup
// convention, kept as an exact duplicate here the same way downloadPreflight
// itself already is between these two files). Click keeps downloading the
// PDF report via downloadPreflight() above, untouched.
var $preflightTooltip = null;
// See flatplan.php for the rationale on the token + self-heal pattern below
// (same duplicated feature).
var preflightHoverToken = 0;

function ensurePreflightTooltip() {
	if( !$preflightTooltip || !$preflightTooltip.closest( 'body' ).length ) {
		$preflightTooltip = $( "<div class='preflightTooltip ui-tooltip ui-widget ui-widget-content ui-corner-all floatMenu'></div>" ).appendTo( 'body' );
		}
	return $preflightTooltip;
	}

$(document).on( 'mouseenter', '.preflightError', function( e ) {
	var pageId = $(this).attr( 'data-pageid' );
	if( !pageId ) return;

	var myToken = ++preflightHoverToken;
	var $tip = ensurePreflightTooltip();

	// #preflightMarker (left page / single-page mode) opens up-right;
	// #preflightMarker2 (right page, spread mode only) opens up-left - both
	// markers sit close to the footer/screen edge, so anchoring the growth
	// direction away from that edge (rather than always down-right, which
	// used to run the tooltip off the bottom/side of the window) keeps it
	// fully on screen regardless of content length.
	//
	// The left-opening (openLeft) case is positioned with `right`, not
	// `left` + a horizontal translateX(-100%) - a shrink-to-fit absolutely
	// positioned box's available width is calculated from its `left` (or
	// `right`) offset to the OPPOSITE edge of its containing block, before
	// any transform is applied (transforms are purely a paint-time effect,
	// invisible to layout). #preflightMarker2 sits near the right edge of
	// the page, so a `left` anchored there left almost no room on that side
	// for the shrink-to-fit calculation, squeezing the box into a narrow,
	// tall wrapped column - confirmed live 2026-09-04 by screenshot - even
	// though translateX(-100%) then visually moved the (already-squeezed)
	// box to the left. Anchoring with `right` instead makes the browser
	// calculate available width towards the LEFT edge of the page from the
	// start, which is the direction the box actually has room in. Only the
	// vertical flip still needs a transform, since text height auto-grows
	// safely either way.
	var off = $(this).offset();
	var openLeft = ( this.id === 'preflightMarker2' );
	$tip.css({
		top: off.top - 6,
		left: openLeft ? 'auto' : ( off.left + this.offsetWidth + 6 ),
		right: openLeft ? ( $(document).width() - off.left + 6 ) : 'auto',
		transform: 'translateY(-100%)'
		}).text( 'Loading…' ).show();

	$.getJSON( 'engine/preflight_issues_ajax.php', { pageid: pageId }, function( issues ) {
		if( myToken !== preflightHoverToken ) return;
		$tip = ensurePreflightTooltip();

		if( !issues || !issues.length ) {
			$tip.text( 'Preflight failed - click to download the report' );
			return;
			}

		$tip.empty();
		for( var i = 0; i < issues.length; i++ ) {
			$( '<div></div>' )
				.toggleClass( 'preflightIssueWarning', issues[i].severity === 'Warning' )
				.text( issues[i].message )
				.appendTo( $tip );
			}
		});
	});

$(document).on( 'mouseleave', '.preflightError', function( e ) {
	preflightHoverToken++;
	if( $preflightTooltip ) $preflightTooltip.hide();
	});

function changePic( data ) {
	removeAdvancedTool();
	// Was "disableZoom = false;" unconditionally, immediately before this
	// very check - which made the guard permanently pass regardless of
	// whether a previous zoom/reload was still in flight. disableZoom is
	// the general busy flag set by reloadBG()/rendering() for both zoom
	// and page-nav (see reloadBG(), which sets it true at its own start),
	// so this let a fast double-click on next/prev fire two overlapping
	// page loads - wasted FPM workers and (before this session's other
	// fixes) races on shared per-user temp render filenames.
	if( !disableZoom ) {
		// Set synchronously, right here, rather than waiting for
		// reloadBG() to set it - reloadBG() only runs after the 200ms
		// fadeOut below completes, which left a real window where a
		// second rapid click still passed this same guard because
		// disableZoom hadn't been flipped true yet.
		disableZoom = true;
		// Hide the approve/reject buttons (and their trailing color-standard
		// label) the instant navigation starts, not just visually reposition
		// them - otherwise they sit there fully clickable, still showing the
		// PREVIOUS page's state, for the whole render round-trip (can be over
		// a second), and a click during that window approves/rejects the
		// wrong page. hideFooterControls() (see its gate comment) reveals
		// them again once the new page's status and fast preview are in.
		hideFooterControls();
		data = data.split( "&" );
		
		if( data != '?page=flatlpan_preview' ) {
			remarksHide( true );
			enableCommentRefresh = false;
			$("#commenDisplay").html('');
			$('.activeGraph').each(function() {
				$(this).removeClass( 'activePanel' );
				$(this).removeClass( 'activeGraph' );
				$(this).attr('src', "plugins/images/"+$(this).attr('id')+".png");
				});		
	
			setState( "" );
			ajaxDisabled = false;
			tag = '';
			PageType = '';
			for( var i = 1; i < data.length; i++ ) {
				var temp = data[i].split( "=" );
				switch( temp[0] ) {
					case 'pack_id':
						pack_id = temp[1];
						break;
					case 'clk':
						clk = parseInt( temp[1] );
						break;
					case 'id':
						pub = temp[1];
						break;
					case 'p':
						page = parseInt( temp[1] );	
						break;
					case 'tag':
						tag = temp[1];	
						break;								
					case 'alter':
						PageType = temp[1];	
						break;	
					}
				}
			if( fpPages == "single" ) page = clk;
			// Request and fade-out run side by side (the request used to
			// start only after the 200 ms fade); reloadBG()'s success waits
			// for the fade to end before swapping the page in.
			// The high-res R3 render (#renderedIMG1/2, inside .pagePreview)
			// fades out WITH the page and is only removed once the fade is
			// done. It used to be hidden at the click, so the old page's
			// fast-preview JPEG showed through for the whole fade - a
			// visible swap of two slightly different images.
			$('.pagePreview').fadeOut( 200, function() {
				$("#renderedIMG1, #renderedIMG2").hide( 0 );
				} );
			reloadBG( undefined, 'changePic' );
			}
		// "data" was reassigned to an array by data.split("&") above, then
		// compared against a string - a single-element array coerces to just
		// its element for == comparisons, so this branch IS reachable: it's
		// what fires when the server had no prev/next page in this direction
		// (the link falls back to the bare "?page=flatlpan_preview" with no
		// params). disableZoom was already set true above, and reloadBG() -
		// the only other place that ever clears it - is never called on this
		// path, so hitting a "no page this way" boundary used to strand the
		// guard true forever, silently deadening every future click with no
		// error shown, until a full page refresh reset the JS state.
		else {
			disableZoom = false;
			// No actual navigation happened on this path (no page in that
			// direction), so the currently displayed page - and its
			// approve/reject state - never stopped being valid. Undo the
			// hide from above rather than leaving the buttons stuck
			// invisible with no render ever coming to reveal them again.
			footerCancelHide();
			}
		}
	}

function panelElementClick( panel, state ) {
	var same = false;
	if( !disable ) {
		removeAdvancedTool();
		$('.activeGraph').each(function() {
			if( $(this).attr('id') == $("#"+panel).attr('id') ) {
				same = true;
				}
			$(this).removeClass( 'activePanel' );
			$(this).removeClass( 'activeGraph' );
			$(this).attr('src', "plugins/images/"+$(this).attr('id')+".png");
			});
	
		if( same ) {
			setState( "" );
			$('#content_box').kinetic( 'attach' );
			ajaxDisabled = false;
			}
		else {
			ajaxDisabled = true;
			$('#content_box').kinetic( 'detach' );
			$("#"+panel).addClass('activeGraph');
			$("#"+panel).attr( 'src', "plugins/images/"+panel+"On.png" )
			$(".pagePreview").bind('dragstart', function(){
				return false; 
				});
			setState( state );
			}
		}
	}

function divHandle() {
	var correction = $(".pagePreview").position();
	previewPic = {
		Width: $( '.pagePreview' ).width(),
		Height: $( '.pagePreview' ).height()
		};
	zoom_ = zoom;
	
	if( correction.left < 0 ) {	correction.left = 0; }
	if( correction.top < 0 ) {	correction.top = 0; }
	
	if( graphState == "dot" ) {
		var newWidth = ( zoom_ / 100 ) * 30;
		var newHeight = ( zoom_ / 100 ) * 30;
		
		relativePosition.left -= newWidth/2;
		relativePosition.top -= newHeight/2;
		}
	
	jQuery('<div/>', {
    	id: 'drawing_'+nextDraw,
    	'class': 'commentDraw , '+graphState,
    	style: 'width: 0px; height: 0px; left: '+(correction.left + relativePosition.left)+'px; top: '+(correction.top + relativePosition.top)+'px;',
   		text: ''
	}).appendTo('#commenDraw');
	activeDiv = 'drawing_'+nextDraw;
	
	var defLeft = 100/ zoom_ * relativePosition.left;
	var defTop = 100/ zoom_ * relativePosition.top;
	
	$('#drawing_'+nextDraw).attr( "defLeft", defLeft );
	$('#drawing_'+nextDraw).attr( "defTop", defTop );
	$('#drawing_'+nextDraw).attr( "shape", graphState );

	activeDivPos = {
		left: (correction.left + relativePosition.left),
		top: (correction.top + relativePosition.top)
		};
		
	comments.push( 'drawing_'+nextDraw );
	if( graphState == "dot" ) {
		$('#drawing_'+nextDraw).attr( "defWidth", '30' );
		$('#drawing_'+nextDraw).attr( "defHeight", '30' );
		$('#drawing_'+nextDraw).css({
			width: newWidth,
			height: newHeight
			});
		}
	
	nextDraw++;
	if( graphState == "dot" ) {
		// Deferred rather than called inline: this runs the whole
		// stopDraw()->addText() chain (which ends in focusing the new
		// comment's textarea) synchronously inside the mousedown handler,
		// since a "dot" placement has no drag to wait for. Left inline,
		// that focus() call races the browser's own mousedown-driven
		// focus/blur handling for the *same* still-in-flight gesture and
		// reliably loses - the textarea appeared but never actually took
		// focus. rect/oval don't hit this because their addText() only
		// ever runs off the real mouseup, by which point mousedown's own
		// focus handling is long finished. Pushing this to a fresh tick
		// puts the dot tool on the same footing.
		setTimeout( function() {
			$( '.pagePreview' ).mouseup();
			}, 0 );
		}
	}

function startDraw() {
	drawing = true;
	if( graphState != "" ) {
		if( graphState == "magnify" ) alterZoom( 'magniBox' );
		else if( graphState == "measure" ) {
			$("#measureInfo").remove();
			alterZoom( 'measureBox' );
			}
		else if( graphState == "colorPicker" ) {
      		$("#colorPick").remove();
      		$("#pickerBox").remove();
      		}
		else divHandle();
		}
	}

function stopDraw() {
	if( drawing && graphState != "" && graphState != "magnify" && graphState != "measure" && graphState != "colorPicker" ) {
		addText( 'drawing_'+(nextDraw-1) );
		}
	else if( drawing && graphState == "magnify" ) {
		magnifyHandle();
		}
	else if( drawing && graphState == "measure" ) {
		measureHandle();
		}
	else if( drawing && graphState == "colorPicker" ) {
    	var defLeft = 100/ zoom * relativePosition.left;
    	var defTop = 100/ zoom * relativePosition.top;
    	
    	pickerHandle( defLeft, defTop);
		}
	drawing = false;
	}

function setState( state ) {
	graphState = state;
	}

function createDiv( options, text, id, parent, callback ) {
	var style = "";
	for( var key in options ) {
		style += key+":"+options[key]+";";
		}

	jQuery('<div/>', {
    	id: id,
    	style: style
	}).appendTo( parent );
	if( id == "divTextBox" ) {
		$( "#"+id ).html( text ).show( 100, callback );
		}
	else {
		$( "#"+id ).html( text );
		if( callback ) callback();
		}
	}

function cancelComment( div_id ) {
	$("#"+div_id).hide(100, function(){
		$("#"+div_id).remove();
		});
		
	$("#divTextBox").hide(100, function(){
		$("#divTextBox").remove();
		});
	
	charBindings = true;
	graphState = tempState;
	disable = 0;
	}

function saveComment( div_id ) {
	var actualPlaceHolder = zoom_/100 * 15;
	var textLeft = ( parseFloat( $("#"+div_id).css("left") )+ parseFloat( $("#"+div_id).css("width") )+actualPlaceHolder);
	
	var textDiv = {
		Left: textLeft,
		Top: ( parseFloat( $("#"+div_id).css("top") ))
		};

	createDiv({
		position: 'absolute',
		display: toggle.comment2,
		left: textDiv.Left+'px',
		top: textDiv.Top+'px',
		background: '#7EFF70',
		}, $("#divText").val().replace(/\n/g,"<br>"), div_id+"_text", '#commenDraw' );
	
	$("#"+div_id+"_text").attr( "owner", user );
	$("#"+div_id+"_text").addClass( "resizeDiv" );
	$("#"+div_id+"_text").addClass( "commentText" );
	
	$("#"+div_id).css("display", toggle.comment2 );
	
	$("#divTextBox").hide(100, function(){
		$("#divTextBox").remove();
		});	

	// Shape's on-screen box -> TrimBox-relative points (see remarkFrame())
	var $shape = $("#"+div_id);
	var pdfRect = remarkScreenToPdf({
		left: parseFloat( $shape.css("left") ),
		top: parseFloat( $shape.css("top") ),
		width: parseFloat( $shape.css("width") ),
		height: parseFloat( $shape.css("height") )
		}, '#commenDraw' );
	if( pdfRect == null ) {
		console.warn( "saveComment: no page geometry yet, remark not saved" );
		cancelComment( div_id );
		return;
		}
	var sqlPage = pdfRect.page;
	var sqlLeft = pdfRect.x;
	var sqlTop = pdfRect.y;

	var uploadData = {
		pub: pub,
		parent: '0',
		left: sqlLeft,
		top: sqlTop,
		width: pdfRect.w,
		height: pdfRect.h,
		page: sqlPage,
		text: $("#"+div_id+"_text").html(),
		user: user,
		shape: $("#"+div_id).attr("shape"),
		PageVersion: tag,
		pageType: PageType
		}

	$.ajax	({
		url:"engine/commentAjax.php",
		type: "GET",
		data: 'op=saveComment&pageType='+uploadData.pageType+'&PageVersion='+uploadData.PageVersion+'&pub='+uploadData.pub+'&shape='+uploadData.shape+'&parent='+uploadData.parent+'&left='+uploadData.left+'&top='+uploadData.top+'&width='+uploadData.width+'&height='+uploadData.height+'&page='+uploadData.page+'&text='+uploadData.text+'&user='+uploadData.user+'&intra_user=<?= $_SESSION['intra_user'] ?>&part='+$("#part").val(),
		dataType: 'json',
		success:function( data ) {
			$("#"+div_id+"_text").attr( "sqlid", data );
			refreshComments('#commenDraw');	
			}
		});
	
	disable = 0;
	graphState = tempState;
	charBindings = true;
	}

function addText( div_id ) {
	charBindings = false;
	tempState = graphState;
	graphState = "";
	disable = 1;

	var defWidth = 100/ zoom_ * parseFloat( $('#'+div_id).css("width") );
	var defHeight = 100/ zoom_ * parseFloat( $('#'+div_id).css("height") );
	
	var defLeft = 100/ zoom_ * relativePosition.left;
	var defTop = 100/ zoom_ * relativePosition.top;
	
	$('#'+div_id).attr( "defWidth", defWidth );
	$('#'+div_id).attr( "defHeight", defHeight );
	
	var innerHTML = "<div style='font-size: 12px; margin-bottom: 4px;'><?= $lang['flatplan']['com_request'] ?>:</div><textarea id='divText' autofocus style='width: 277px; height: 80px; resize: none; background: #ddd;'></textarea>";
	innerHTML += "<br><div style='text-align: center;'><div class='panelButton' style='margin-left:54px; margin-top: 5px;' onclick=\"cancelComment('"+div_id+"')\"><?= $lang['flatplan']['cancel2'] ?></div><div class='panelButton' style='margin-left: 10px; margin-top: 5px;' id='saveCom' disabled style='margin-left: 15px;' onclick=\"saveComment('"+div_id+"')\"><?= $lang['flatplan']['save'] ?></div></div>";
	
	createDiv({
		position: 'fixed',
		display: 'block',
		left: ((truewidth/2)-130)+'px',
		top: '130px',
		width: '283px'
		}, innerHTML, 'divTextBox', 'body', function() {
			$("#divText").focus();
			} );

	if( mobile ) {
		$("#divTextBox").css("top", "60px");
		}

	$("#divTextBox").addClass('floatCommentMenu');
	$("#divText").keyup(function() {
		if( $("#divText").val() != "" ) {
			$("#saveCom").removeAttr('disabled');
			}
		else {
			$("#saveCom").attr('disabled', 'disabled');
			}
		});
	}

function commentPlace() {
	var defLeft, defTop, defWidth, defHeight = "";
	previewPic = {
		Width: $( '.pagePreview' ).width(),
		Height: $( '.pagePreview' ).height()
		};
	zoom_ = zoom;
	var relPosition = {
		left: $(".pagePreview").offset().left - $("#content_box").offset().left,
		top : $(".pagePreview").offset().top - $("#content_box").offset().top
		};
		
	$(".commentDraw, .resizeDiv").each(function(){
		
		defLeft = $(this).attr( "defLeft" );
		defTop = $(this).attr( "defTop" );
		defWidth = $(this).attr( "defWidth" );
		defHeight = $(this).attr( "defHeight" );
		
		if( relPosition.left > 0 ) {
			var newLeft = ( zoom_ / 100 * defLeft) + relPosition.left;
			}
		else {
			var newLeft = ( zoom_ / 100 * defLeft);
			}
			
		if( relPosition.top > 0 ) {
			var newTop = ( zoom_ / 100 * defTop ) + relPosition.top;
			}
		else {
			var newTop = ( zoom_ / 100 * defTop );
			}
		
		if( ! $(this).hasClass('resizeDiv') ) {	
			var newWidth = ( zoom_ / 100 ) * defWidth;
			var newHeight = ( zoom_ / 100 ) * defHeight;
			$(this).css({
				left: newLeft+'px',
				top: newTop+'px',
				width: newWidth+'px',
				height: newHeight+'px'
				});
			}
		else {
			$(this).css({
				left: newLeft+'px',
				top: newTop+'px'
				});			
			}
		});
		
	}

function coordinate(e) {
	previewPic = {
		Width: $( '.pagePreview' ).width(),
		Height: $( '.pagePreview' ).height()
		};
	zoom_ = zoom;
	relativePosition = {
		left: e.pageX - $(document).scrollLeft() - $('.pagePreview').offset().left ,
		top : e.pageY - $(document).scrollTop() - $('.pagePreview').offset().top
		};
	if( drawing && graphState != "" ) {
		var correction = $(".pagePreview").position();
		if( correction.left < 0 ) {	correction.left = 0; }
		if( correction.top < 0 ) {	correction.top = 0; }
		
		var defLeft = 100/ zoom_ * ( parseFloat( $("#"+activeDiv).css("left") ) - correction.left );
		var defTop = 100/ zoom_ * ( parseFloat( $("#"+activeDiv).css("top") ) - correction.top );
		if( defLeft < parseFloat( $("#"+activeDiv).attr( "defLeft" ) ) ) {
			 $("#"+activeDiv).attr("defLeft", defLeft );
			} 
		if( defTop < parseFloat( $("#"+activeDiv).attr( "defTop" ) ) ) {
			 $("#"+activeDiv).attr("defTop", defTop );
			} 
		
		var correction = $(".pagePreview").position();
		var divPos = $('#'+activeDiv).position(); 
		var Left = activeDivPos.left;
		var Top = activeDivPos.top;
		
		if( $('.pagePreview').width() >= $('.pagePreview').width() ) {
			divSize = {
				Width: (relativePosition.left-( activeDivPos.left )+parseFloat( $(".pagePreview").css("left") ) ),
				Height: (relativePosition.top-( activeDivPos.top )+parseFloat( $(".pagePreview").css("top") ) )
				}
			}
		else {
			divSize = {
				Width: (relativePosition.left-( activeDivPos.left-correction.left ) ),
				Height: (relativePosition.top-( activeDivPos.top-correction.top ) )
				}		
			}

		if( divSize.Width < 0 ) {
			divSize.Width = Math.abs( divSize.Width );
			Left = Left-divSize.Width;
			}
			
		if( divSize.Height < 0 ) {
			divSize.Height = Math.abs( divSize.Height );
			Top = Top-divSize.Height;
			}

		$('#'+activeDiv).css({
			width: divSize.Width+'px',
			height: divSize.Height+'px',
			left: Left+'px',
			top: Top+'px'
			});
		}
	}

function toggleComments(event) {
	if( event == 'all')
		var target = 'all';
	else
		var target = event.target.id;

	if( toggle[ target ] == "none" ) {
		toggle[ target ] = "block";
		$("#"+target).attr("src","images/icons/"+target+".png");
		}
	else {
		toggle[ target ] = "none";
		$("#"+target).attr("src","images/icons/"+target+"_disabled.png");
		}
		
	if( target == 'all' ) {
		for( var key in toggle ) {
			if( key != 'all' ) {
				if( toggle[ key ] == "none" ) {
					toggle[ key ] = "block";
					$("#"+key).attr("src","images/icons/"+key+".png");
					}
				else {
					toggle[ key ] = "none";
					$("#"+key).attr("src","images/icons/"+key+"_disabled.png");
					}
				}
			}
		$(".commentDraw, .resizeDiv, .dashLine").css( "display", toggle[ target ] );
		}
	else {
		$(".status_"+target).css( "display", toggle[ target ] );
		}
		
	if( toggle[ target ] == "none" ) {
		if( mobile ) {
			$(".commentsOn").hide(0);
			$(".commentsOff").show(0);
			}
		else {
			$("#showComment").children(".normal").attr( "src", "plugins/images/hidecomment.png" );
			$("#showComment").children(".hover").attr( "src", "plugins/images/hidecomment_hover.png" );
			}
		}
	else {
		if( mobile ) {
			$(".commentsOn").show(0);
			$(".commentsOff").hide(0);			
			}
		else {
			$("#showComment").children(".normal").attr( "src", "plugins/images/showcomment.png" );
			$("#showComment").children(".hover").attr( "src", "plugins/images/showcomment_hover.png" );	
			}
		}		
	}

function autoreply( comment_id ) {
	$.ajax	({
		url:"engine/commentAjax.php",
		type: "GET",
		data: 'op=autoreply&id='+comment_id,
		dataType: 'json',
		success:function( data ) {
			$("div[sqlid='"+comment_id+"']").find(".autoAnswer").remove();
			$("div[sqlid='"+comment_id+"']").find(".commentMenu").css("right", "0px");
			refreshComments('');
			}
		});
	}


// Remark (comments table) coordinates are PostScript points relative to the
// lower-left corner of the remark's own page's TrimBox, y up - the classic
// PDF convention, independent of zoom, pan, the viewer's mediabox/trimbox
// setting and of a later page version's bleed/MediaBox:
//   left/top   = lower-left corner of the shape (x, y), width/height in pt.
// Screen positions are derived from .pagePreview's live on-screen rect
// (which already reflects zoom and #content_box's scroll/pan) plus the
// per-page geometry flatplan_reloadbg.php sends (remarkGeometry() in
// engine/engine.php): which PDF rect each page raster shows and how wide
// it is in the composite. Nothing here re-derives zoom or scroll offsets.
var remarkGeom = [];

// Remarks are never shown in a wrong place. Any view change (zoom, page
// change, single/pair/wide switch, box switch, re-render) calls
// remarksHide(viewChange=true) and hides #commenDisplay (shapes, texts and
// leader lines all live in it) at once. They come back as soon as the new
// view's fast preview is in its final size and position - rendering()
// signals that with remarksViewReady() just before it requests the
// high-res render, which then builds up underneath the remarks.
// Scrolling/panning and window resizes only hide them until there has been
// no movement for REMARK_SETTLE_MS (kinetic panning keeps coasting after
// mouseup); they don't change the page geometry, so no new "ready" signal
// is needed for them.
var REMARK_SETTLE_MS = 100;
var REMARK_SETTLE_MAX_MS = 20000;
var remarkViewBusy = false;
var remarkViewReady = true;
var remarkLastChange = 0;
var remarkBusySince = 0;
var remarkSettleTimer = null;

function remarksHide( viewChange ) {
	remarkLastChange = Date.now();
	if( !remarkViewBusy ) remarkBusySince = remarkLastChange;
	remarkViewBusy = true;
	if( viewChange === true ) remarkViewReady = false;
	$("#commenDisplay").css( "visibility", "hidden" );
	remarksScheduleCheck( REMARK_SETTLE_MS );
	}

// The new view's fast preview is laid out (see rendering())
function remarksViewReady() {
	remarkViewReady = true;
	remarksScheduleCheck( 0 );
	}

function remarksScheduleCheck( ms ) {
	if( remarkSettleTimer != null ) clearTimeout( remarkSettleTimer );
	remarkSettleTimer = setTimeout( remarksSettleCheck, ms );
	}

function remarksSettleCheck() {
	remarkSettleTimer = null;
	if( !remarkViewBusy ) return;
	var now = Date.now();
	var sinceChange = now - remarkLastChange;
	var bg = document.getElementById( "backgroundImage" );
	var bgReady = !bg || !bg.getAttribute( "src" ) || bg.complete;
	var ready = remarkViewReady && bgReady && sinceChange >= REMARK_SETTLE_MS;
	// A view change that never reaches rendering() (an error path) must not
	// hide remarks forever: once the cap passes, lay out against whatever
	// the view is now.
	if( !ready && ( now - remarkBusySince ) < REMARK_SETTLE_MAX_MS ) {
		remarksScheduleCheck( sinceChange < REMARK_SETTLE_MS ? REMARK_SETTLE_MS - sinceChange : 30 );
		return;
		}
	remarkViewBusy = false;
	remarkViewReady = true;
	if( enableCommentRefresh && viewComment && commentCache != "" && commentCacheKey == remarkViewKey() ) {
		// same pages as before: relayout locally, no server round trip
		layoutComments( commentCache );
		remarksShowIfSettled();
		}
	else if( enableCommentRefresh && viewComment ) refreshComments( '' );
	else remarksShowIfSettled();
	}

// Called after every remark layout; shows them only for a settled view
function remarksShowIfSettled() {
	if( !remarkViewBusy ) $("#commenDisplay").css( "visibility", "visible" );
	}

$('#content_box').on( 'scroll', remarksHide );
$(window).on( 'resize', remarksHide );
if( typeof _zoom == "function" ) {
	var remarkZoomOrig = _zoom;
	_zoom = function() {
		if( !disableZoom ) remarksHide( true );
		return remarkZoomOrig.apply( this, arguments );
		};
	}

// 0 = left/single page of the view, 1 = right page of a spread
function remarkSlot( commentPage ) {
	if( remarkGeom.length > 1 && fpPages != "single" && parseInt( commentPage ) == parseInt( page ) + 1 ) return 1;
	return 0;
	}

// Document-coordinate rect of one page's raster, plus its PDF geometry
function remarkFrame( slot ) {
	var g = remarkGeom[slot];
	if( g == undefined ) return null;
	var $kep = $(".pagePreview");
	var off = $kep.offset();
	var W = $kep.innerWidth(), H = $kep.innerHeight();
	var total = 0, before = 0;
	for( var i = 0; i < remarkGeom.length; i++ ) {
		var px = parseFloat( remarkGeom[i].px ) || 0;
		if( i < slot ) before += px;
		total += px;
		}
	if( total <= 0 ) return null;
	return {
		left: off.left + $kep[0].clientLeft + W * before / total,
		top: off.top + $kep[0].clientTop,
		width: W * parseFloat( g.px ) / total,
		height: H,
		view: g.view.map( parseFloat ),
		trim: g.trim.map( parseFloat )
		};
	}

// Document coordinates of left:0/top:0 for absolutely positioned children
// of a container (#commenDisplay / #commenDraw)
function remarkContainerOrigin( container ) {
	var $probe = $("<div style='position: absolute; left: 0; top: 0; width: 0; height: 0; margin: 0; border: 0; padding: 0;'></div>").appendTo( container );
	var o = $probe.offset();
	$probe.remove();
	return o;
	}

// Stored rect (pt, TrimBox-relative) -> CSS left/top/width/height in container
function remarkPdfToScreen( rect, commentPage, container ) {
	var f = remarkFrame( remarkSlot( commentPage ) );
	if( f == null ) return null;
	var o = remarkContainerOrigin( container );
	var sx = f.width / ( f.view[2] - f.view[0] );
	var sy = f.height / ( f.view[3] - f.view[1] );
	return {
		left: f.left - o.left + ( f.trim[0] + rect.x - f.view[0] ) * sx,
		top: f.top - o.top + ( f.view[3] - ( f.trim[1] + rect.y + rect.h ) ) * sy,
		width: rect.w * sx,
		height: rect.h * sy
		};
	}

// CSS box of an element in container -> { page, x, y, w, h } (pt, TrimBox-relative)
function remarkScreenToPdf( css, container ) {
	var o = remarkContainerOrigin( container );
	var docLeft = o.left + css.left, docTop = o.top + css.top;
	var slot = 0;
	var f1 = remarkFrame( 1 );
	if( f1 != null && fpPages != "single" && docLeft + css.width / 2 >= f1.left ) slot = 1;
	var f = ( slot == 1 ) ? f1 : remarkFrame( 0 );
	if( f == null ) return null;
	var sx = f.width / ( f.view[2] - f.view[0] );
	var sy = f.height / ( f.view[3] - f.view[1] );
	var w = css.width / sx, h = css.height / sy;
	var x = ( docLeft - f.left ) / sx + f.view[0] - f.trim[0];
	var yTop = f.view[3] - ( docTop - f.top ) / sy;
	return {
		page: ( fpPages == "single" ) ? clk : ( slot == 1 ? parseInt( page ) + 1 : parseInt( page ) ),
		x: x,
		y: yTop - h - f.trim[1],
		w: w,
		h: h
		};
	}

function loadComments( comment ) {
	if( comment != "" )
		var separate = comment.split( "|" );
	else
		var separate = "";
		
	for( var i = 0; i < separate.length; i++ ) {
		var commentLine = separate[i].split( "^" );
		var commentData = {
			Left: parseFloat( commentLine[3].replace(',', '.') ),
			Top: parseFloat( commentLine[4].replace(',', '.') ),
			Width: parseFloat( commentLine[5].replace(',', '.') ),
			Height: parseFloat( commentLine[6].replace(',', '.') ),
			Shape: commentLine[11],
			Page: parseInt( commentLine[7] ),
			Text: commentLine[8],
			Owner: commentLine[10],
			Id: commentLine[0],
			Status: commentLine[12],
			Extra: commentLine[16]
			}

		if( commentData.Extra == "comment3" ) {
			commentData.Status = "comment3";
			}
		else {
			if( commentData.Status == "approved" ) {
				commentData.Status = "comment";
				}
			else if( commentData.Status == "" ) {
				commentData.Status = "comment2";
				}
			}
		
		previewPic = {
			Width: $( '.pagePreview' ).width(),
			Height: $( '.pagePreview' ).height()
			};
		zoom_ = zoom;

		var screenBox = remarkPdfToScreen( { x: commentData.Left, y: commentData.Top, w: commentData.Width, h: commentData.Height }, commentData.Page, '#commenDisplay' );
		if( screenBox == null ) continue;
		var newLeft = screenBox.left;
		var newTop = screenBox.top;
		var newWidth = screenBox.width;
		var newHeight = screenBox.height;

		if( commentData.Page == page ) {
			nextCommentCounter++;
			var nextComment = nextCommentCounter+"_"+commentData.Page;
			}
		else {
			nextAlterCounter++;
			var nextComment = nextAlterCounter+"_"+commentData.Page;
			}
		
		jQuery('<div/>', {
			id: 'comment_'+nextComment,
			'class': 'commentDraw '+commentData.Shape,
			style: 'display: '+toggle[ commentData.Status ]+'; left: '+newLeft+'px; top: '+newTop+'px; width: '+newWidth+'px; height: '+newHeight+'px;',
			text: ''
		}).appendTo('#commenDisplay');

		
		var actualPlaceHolder = zoom_/100 * 15;
		var textLeft = ( parseFloat( $('#comment_'+nextComment).css("left") )+ parseFloat( $('#comment_'+nextComment).css("width") )+actualPlaceHolder);
	
		var textDiv = {
			Left: textLeft,
			Top: ( parseFloat( $('#comment_'+nextComment).css("top") ))
			};
		
		commentData.Text = commentData.Text;
		
		createDiv({
			position: 'absolute',
			display: toggle[ commentData.Status ],
			left: textDiv.Left+'px',
			top: textDiv.Top+'px',
			background: '#7EFF70'
			}, commentData.Text, "comment_"+nextComment+"_text", '#commenDisplay' );
	
		$("#comment_"+nextComment+"_text").attr( "owner", commentData.Owner );
		$("#comment_"+nextComment+"_text").attr( "sqlid", commentData.Id );
		$("#comment_"+nextComment+"_text").addClass( "resizeDiv" );
		$("#comment_"+nextComment+"_text").addClass( "commentText" );
		
		switch( commentData.Status ) { 
			case 'comment3':
				$( "#comment_"+nextComment ).addClass( "commentNew" );
				$( "#comment_"+nextComment ).addClass( "status_comment3" );
				$( "#comment_"+nextComment+"_text" ).addClass( "commentNew" );
				$( "#comment_"+nextComment+"_text" ).addClass( "status_comment3" );			
				break;
			case 'comment2':
				$( "#comment_"+nextComment ).addClass( "status_comment2" );
				$( "#comment_"+nextComment+"_text" ).addClass( "status_comment2" );
				break;
			case 'comment':
				$( "#comment_"+nextComment ).addClass( "commentApproved" );
				$( "#comment_"+nextComment ).addClass( "status_comment" );
				$( "#comment_"+nextComment+"_text" ).addClass( "commentApproved" );
				$( "#comment_"+nextComment+"_text" ).addClass( "status_comment" )			
				break;				
			}
		comments.push( 'comment_'+nextComment );
		}
	}

var commenDisplayHTML = "";
var enableCommentRefresh = true;
var commentCache = "";
// Lays out the remarks in #commenDisplay against the current view. Used by
// refreshComments() and, without a server round trip, by the settle check
// after a pan/zoom of the same pages (see remarksSettleCheck()).
function layoutComments( commentStr ) {
	$("#commenDisplay").html('');
	nextCommentCounter = 0;
	nextAlterCounter = 0;
	loadComments( commentStr );
	$(".commentDraw").each(function(){
		var status = "";
		var temp = $(this).attr('id');
		var classList = document.getElementById( temp ).className.split(/\s+/);
		for (var i = 0; i < classList.length; i++) {
			if ( classList[i].indexOf('status_comment') >= 0 ) {
				status = classList[i].split("_")[1];
				break;							 	
  								 	}
  								 }
		
		connect( document.getElementById( temp ), document.getElementById( temp+'_text' ), "#0F0", 3, status, temp+'_dash' );
		$("#"+temp+"_text").draggable({ 
			start: function( event, ui ) {
				$('#content_box').kinetic( 'detach' );
				},
			stop: function( event, ui ) {
       								if( graphState == "" ) {
       									$('#content_box').kinetic( 'attach' );
       									}
				},								
			drag: function( event, ui ) {
				ui.position.top += $("#content_box").scrollTop();
				ui.position.left += $("#content_box").scrollLeft();
				connect( document.getElementById( temp ), document.getElementById( temp+'_text' ), "#0F0", 3, status, temp+'_dash' );
				},
			cursor: "move" 
			});
		});
	}

// Identifies which remarks the view shows; a pan/zoom keeps it, a page,
// version, part or single/pair change doesn't.
var commentCacheKey = "";
function remarkViewKey() {
	return [ page, clk, pack_id, PageType, tag, $("#part").val(), fpPages, pages ].join( "|" );
	}

function refreshComments( suboption ) {
	if( enableCommentRefresh && viewComment ) {
		$.ajax	({
			url:"engine/preview_ajax.php",
			type: "GET",
			data: 'op=refreshComments&pgs='+pages+'&alter='+PageType+'&clicked='+clk+'&tag='+tag+'&type=<?= $_GET["type"] ?>&id='+pub+'&pack_id='+pack_id+'&p='+page+'&intra_user=<?= $_SESSION['intra_user'] ?>&part='+$("#part").val(),
			dataType: 'json',
			success:function( data ) {
				if( enableCommentRefresh ) {
					if( data != "" ) {
						layoutComments( data[0] );
						commentCache = data[0];
						commentCacheKey = remarkViewKey();
						}
					else {
						// none left (e.g. just deleted) - don't relayout stale ones
						commentCache = "";
						}
					remarksShowIfSettled();

					if( suboption != "" ) {
						$( suboption ).html('');
						}
					}
				//if( suboption == "" ) setTimeout(function() { refreshComments( suboption ); }, 1000 );
				},
			error:function() {
				remarksShowIfSettled();
				}
			});
		}
	else {
		remarksShowIfSettled();
		//if( suboption == "" ) setTimeout(function() { refreshComments( suboption ); }, 1000 );
		}	
	}
	
// Centers the page-number/nav-arrow complex on the actual spread spine
// (where the two rendered pages touch on screen) rather than on some
// computed midpoint of the toolbar's free space, and centers each
// approve/reject control group (and its trailing color-standard label) on
// its own page's rendered center - not on an arbitrary half of the
// remaining bar width. file[0]/file[1] hold each page's own Left/Right
// trim extents in PDF points (same source zoomCalc() uses for its own
// width math); pixel() converts those to on-screen pixels at the current
// zoom, and .pagePreview is the actual rendered image's own box (verified
// its rect is pixel-identical to the rendered <img> itself), so the left
// page spans [0, leftWidthPx) from .pagePreview's left edge and, in pair
// mode, the right page spans [leftWidthPx, leftWidthPx+rightWidthPx).
// animate: true uses the same 200ms slide toggleBar() already used: false
// (default) applies instantly, for initial load / resize.
function centerToolbar( animate ) {
	var fcOffset = $(".footer_content").offset().left;
	// file[1] always exists as an object even in single-page mode (just with
	// empty Left/Right/Width), so pages > 1 is the only reliable check here.
	var isPair = ( pages > 1 );

	var pagesWidth = parseInt( $(".pages").outerWidth() );
	var status1Width = parseInt( $(".status1").outerWidth() );
	var labelGap = 8;
	var colorLabelWidth = parseInt( $("#colorStdLabel1").outerWidth() ) || 0;
	var extra = colorLabelWidth > 0 ? labelGap+colorLabelWidth : 0;

	// #content_box's right edge, converted into .footer_content's coordinate
	// space (what pagesLeft/status1Left/status2Left are expressed in) - built
	// from fpBox.Width (== $("#content_box").width(), the same value
	// posPreview() centers .pagePreview against - see
	// plugins/preview_rightPanel.php) rather than #fpFooter's own
	// getBoundingClientRect(). The two normally coincide, but .width() is a
	// content-box measurement (excludes a visible scrollbar) while
	// getBoundingClientRect() is border-box - whenever #content_box actually
	// shows a scrollbar (common right at a "fits the window" zoom, from
	// rounding), that gap was enough to visibly throw .pages off the true
	// page/spread center by a few pixels. Matching posPreview()'s own basis
	// keeps this centered on the SAME "content area" .pagePreview itself is
	// centered against, whichever way it's measured.
	var footerRightEdge = ( $("#content_box").offset().left+fpBox.Width )-fcOffset;

	// #zoomdiv (left:-15px, width:50px -> right edge 35px) and #zoomRange
	// (left:42px, width:67px -> right edge 109px, per their own CSS in
	// flatplan.css) occupy the start of .footer_content's coordinate space -
	// nothing else may sit left of this.
	var leftSafeBound = 109+8;
	var groupGap = 8;

	// Deliberately independent of zoom/scroll: an earlier version derived
	// these from the rendered page's live on-screen position (ppOffset),
	// which meant every control here drifted, collapsed onto each other, or
	// ran off-screen as zoom/scroll changed - because the bar itself never
	// grows, but the page being tracked does. The only inputs that should
	// ever move these are things that change the bar's own available width
	// (window resize, the side-panel toggle - both already re-run
	// centerToolbar() on their own) - not what part of the page happens to
	// be in view right now.
	var pagesLeft, status1Left, status2Left;

	// Centered on the bar's FULL width (0 to footerRightEdge), not the
	// range left after excluding the zoom controls - #content_box spans the
	// exact same width as #fpFooter, so the bar's true midpoint is also the
	// rendered page/spread's true midpoint. Reserving leftSafeBound out of
	// the centering range itself (rather than clamping the result) would
	// skew the center rightward by half that reservation, same mistake as
	// the "moving right" bug from before, just smaller and constant instead
	// of zoom-driven.
	pagesLeft = ( footerRightEdge-pagesWidth )/2;
	if( pagesLeft < leftSafeBound ) pagesLeft = leftSafeBound;

	if( isPair ) {
		var status2Width = parseInt( $(".status2").outerWidth() );
		var colorLabel2Width = parseInt( $("#colorStdLabel2").outerWidth() ) || 0;
		var extra2 = colorLabel2Width > 0 ? labelGap+colorLabel2Width : 0;

		// status1 centered in the free space left of .pages, status2
		// centered in the free space right of it.
		var leftSegmentEnd = pagesLeft-groupGap;
		status1Left = leftSafeBound+( ( leftSegmentEnd-leftSafeBound-( status1Width+extra ) )/2 );

		var rightSegmentStart = pagesLeft+pagesWidth+groupGap;
		status2Left = rightSegmentStart+( ( footerRightEdge-rightSegmentStart-( status2Width+extra2 ) )/2 );
		}
	else {
		// Single page: .status1 (+ its trailing color-standard label, which
		// collapses to 0 width if it doesn't exist - prepress tools off)
		// sits to the right of .pages, centered within whatever toolbar
		// space is actually left over there (.pages' right edge out to the
		// bar's own right edge).
		var rightAvailStart = pagesLeft+pagesWidth;
		status1Left = rightAvailStart+( ( footerRightEdge-rightAvailStart-( status1Width+extra ) )/2 );
		status2Left = null;
		}

	function setLeft( $el, val ) {
		if( val == null || $el.length == 0 ) return;
		if( animate ) $el.animate({ left: val+"px" }, 200 );
		else $el.css( "left", val+"px" );
		}

	setLeft( $(".pages"), pagesLeft );
	// Both arrow containers are 35px wide: left's "left" is measured
	// backwards from .pages (container's RIGHT edge = pagesLeft-40+35 =
	// pagesLeft-5, i.e. a 5px gap), right's is measured forwards from
	// .pages' own right edge directly (+5 = a 5px gap).
	//
	// .pv1 (the left version badge, e.g. "v2") reserves a fixed 19px via
	// .pageVer's own width:19px - even when it has no content and sits at
	// opacity:0 (reloadBG()'s success handler, see preview_rightPanel.php,
	// only ever gives it real content when there's more than one version to
	// show; otherwise it's left empty and #pageNr gets margin-left:-10px to
	// visually compensate). That leaves 9px (19-10) of invisible, unseen
	// space at the very start of .pages' own box in the empty-.pv1 case -
	// measured live 2026-08-01: real visible-content gap was 25.5px on the
	// left (pv1 empty) vs 16.5px on the right (pv2 always populated when
	// it's the one shown), a live-confirmed 9px mismatch, not a screenshot
	// estimate. Only the left side needs this - .pv2 is always either
	// populated or, in the two-version case, so is .pv1, so the right
	// arrow's gap is never thrown off this way.
	var pv1Empty = $(".pv1").text() === "";
	setLeft( $("#leftArrow, #leftArrow_hover"), pagesLeft-40+( pv1Empty ? 9 : 0 ) );
	setLeft( $("#rightArrow, #rightArrow_hover"), pagesLeft+pagesWidth+5 );
	setLeft( $(".status1"), status1Left );
	setLeft( $(".status2"), status2Left );

	// Trails its page's approve/reject group rather than being centered
	// itself - its own width varies with the standard's name length, and
	// centering it independently would drift it away from the button.
	setLeft( $("#colorStdLabel1"), status1Left+status1Width+8 );
	if( isPair ) setLeft( $("#colorStdLabel2"), status2Left+parseInt( $(".status2").outerWidth() )+8 );

	return pagesLeft;
	}

// Footer reveal gate for the approve/reject controls and their trailing
// color-standard labels. Navigation hides them at once (they still show the
// PREVIOUS page, and a click would approve/reject the wrong one) and shows
// them again as soon as both of these hold for that same navigation:
//   - statusReady:  applyPageStatus() has written the NEW page's status
//                   (its buttons carry the new page IDs) and centerToolbar()
//                   has positioned it (see reloadBG());
//   - previewReady: the new page's fast preview is on screen (rendering()'s
//                   .pagePreview fadeIn, armed by reloadBG()'s success).
// So the whole footer appears together with the fast preview, and only the
// high-res render builds up afterwards. They used to wait for the high-res
// render (tesztAjax.php round-trip, often the slowest step), which also
// revealed them even if applyPageStatus() hadn't landed yet - stale buttons.
// footerGen discards callbacks from a navigation that was superseded.
var footerGen = 0;
var footerStatusReady = true;
var footerPreviewArmed = false;
var footerPreviewReady = true;
function hideFooterControls() {
	footerGen++;
	footerStatusReady = false;
	footerPreviewArmed = false;
	footerPreviewReady = false;
	// visibility (not display) so centerToolbar() can still measure them.
	$(".status1, .status2, #colorStdLabel1, #colorStdLabel2").css( "visibility", "hidden" );
	return footerGen;
	}
function footerTryReveal() {
	if( footerStatusReady && footerPreviewReady ) {
		$(".status1, .status2, #colorStdLabel1, #colorStdLabel2").css( "visibility", "visible" );
		}
	}
// reloadBG() success: the new page's data and fast-preview image are in.
function footerArmPreview( gen ) {
	if( gen === footerGen ) footerPreviewArmed = true;
	}
// applyPageStatus() for the new page finished and centerToolbar() ran.
function footerStatusApplied( gen ) {
	if( gen !== footerGen ) return;
	footerStatusReady = true;
	footerTryReveal();
	}
// rendering(): the fast preview is now at its final size/position.
function footerPreviewShown() {
	if( footerPreviewArmed ) {
		footerPreviewArmed = false;
		footerPreviewReady = true;
		}
	footerTryReveal();
	// Lift the first-load curtain on the fast preview too, not only on the
	// high-res render.
	fpInitOverlayReady.canvas = true;
	fpInitOverlayCheck();
	}
// Navigation was aborted (no page in that direction): the shown page and
// its controls never stopped being valid.
function footerCancelHide() {
	footerGen++;
	footerStatusReady = true;
	footerPreviewArmed = false;
	footerPreviewReady = true;
	footerTryReveal();
	}

// Called when a render (rendering()) finishes. Safety net only: the gate
// above normally revealed the controls at fast-preview time already.
function showFooterControls() {
	footerTryReveal();
	fpInitOverlayReady.canvas = true;
	fpInitOverlayCheck();
	}

function fit_pages() {
	centerToolbar();
	}

// The static "left: 300px" / "left: 150px" / "left: 169px" inline styles on
// the arrows/status divs in the HTML above are only rough placeholders for
// the instant before this runs - toggleBar() was the only other place this
// layout ever got (re)computed, which only fires when the side panel is
// manually toggled, so the true initial position on a fresh page load was
// never actually centered. Same font-swap timing issue fit_nav() has
// elsewhere in this app: if the custom @font-face text is still loading the
// first time this runs, .status1/.status2/.pages measure narrower than
// their final rendered width, so re-running once the font is confirmed
// ready (or after a fallback timeout) catches that.
$(function() {
	centerToolbar();
	// Not "document.fonts.ready.then( centerToolbar )" directly - .then()
	// resolves with a FontFaceSet, which would land in centerToolbar's own
	// "animate" parameter and make this run as an unwanted 200ms slide.
	if( document.fonts && document.fonts.ready ) {
		document.fonts.ready.then( function() { centerToolbar(); } );
		}
	else {
		setTimeout( function() { centerToolbar(); }, 300 );
		}
	});

var starting_zoom = 0;

function compareZoomCalc() {
	var defHeight = pixel( (file[0]['Top'] - file[0]['Bottom'] ), 100 );
	var defWidth = pixel( ( (file[0]['Right'] - file[0]['Left']) ), 100 )*2+9;
	if( defHeight > ( fpBox['Height'] -30 ) ) {
		var heightPer = ( ( fpBox['Height'] -30 ) / defHeight )*100;
		zoom = heightPer;
		var width = pixel( (file[0]['Right'] - file[0]['Left']) )*2+9;
		if( width > ( fpBox['Width'] -30 ) ) {
			var widthPer = ( ( fpBox['Width'] -30 ) / defWidth )*100;
			zoom = widthPer;
			}
		}
	else {
		if( defWidth > ( fpBox['Width'] -30 ) ) {
			var widthPer = ( ( fpBox['Width'] -30 ) / defWidth )*100;
			zoom = widthPer;
			}		
		}
	starting_zoom = zoom;
	}

function zoomCalc( zoomBox ) {
	jQuery.each( file, function(){

		});
	
	console.log( "DEFHEIGHT = "+file[0]['Top']+" - "+file[0]['Bottom'] );
	var defHeight = pixel( (file[0]['Top'] - file[0]['Bottom'] ), 100 );
	var defWidth = pixel( ( (file[0]['Right'] - file[0]['Left'])+(file[1]['Right'] - file[1]['Left']) ), 100 );
	if( zoomBox == undefined ) {
		if( defHeight > ( fpBox['Height'] -30 ) ) {
			console.log( "( ( "+fpBox['Height']+" -30 ) / "+defHeight+" )*100" );
			var heightPer = ( ( fpBox['Height'] -30 ) / defHeight )*100;
			zoom = heightPer;
			var width = pixel( ( (file[0]['Right'] - file[0]['Left'])+(file[1]['Right'] - file[1]['Left']) ) );
			if( width > ( fpBox['Width'] -30 ) ) {
				var widthPer = ( ( fpBox['Width'] -30 ) / defWidth )*100;
				zoom = widthPer;
				}
			}
		else {		
			console.log( "2");		
			if( defWidth > ( fpBox['Width'] -30 ) ) {
				var widthPer = ( ( fpBox['Width'] -30 ) / defWidth )*100;
				zoom = widthPer;
				}		
			else {
				var temp_height = (fpBox['Height'] -30 ) - defHeight;
				var temp_width = (fpBox['Width'] -30 ) - defWidth;
				
				if( temp_width < temp_height ) {
					var widthPer = ( ( fpBox['Width'] -30 ) / defWidth )*100;
					zoom = widthPer;
					}
				else {
					var heightPer = ( ( fpBox['Height'] -30 ) / defHeight )*100;
					zoom = heightPer;
					}
				}
			}
			
		console.log( "DEBUG ZOOM: "+zoom );
		starting_zoom = zoom;
		}
	else {		
		fpCanvas = {
			'width': $("#content_wrapper").width(),
			'height': $("#content_wrapper").height(),
			};
		var percent = ( fpCanvas.width / zoomBox.Width ) * zoom;	
		var orient = 'landscape'
		var scaled = {
			'width': fpCanvas.width,
			'height': ( percent / zoom ) * zoomBox.Height
			};
		
		if( scaled.height > fpCanvas.height ) {
			percent = ( fpCanvas.height / zoomBox.Height ) * zoom;
			orient = 'portrait';
			var scaled = {
				'width': ( percent / zoom ) * zoomBox.Width,
				'height': fpCanvas.height
				}
			}
		if( percent > 1500 ) percent = 1500;
		var scalePic = {
			'width': ( percent / zoom ) * $(".pagePreview").width(),
			'height': ( percent / zoom ) * $(".pagePreview").height()
			};
		
		var corr = {
			'left': ( percent / 100 ) * $("#magniBox" ).attr("defleft" ),
			'top': ( percent / 100 ) * $("#magniBox" ).attr("deftop" )
			};
			
		zoom = percent;
		scrollCorrection.left = corr.left - ( ( fpCanvas.width - scaled.width ) / 2 );
		scrollCorrection.top = corr.top - ( ( fpCanvas.height - scaled.height ) / 2 );
		}	
	}

var alapzoom = 0;
var panning = 0;
var pinching = 0;
var truewidth;
var trueheight;
var winWidth;
	
$( document ).ready(function() {
	truewidth = $("#mainPage").width();
	trueheight = $("#mainPage").height();
	winWidth = truewidth;
	
	$(".pagePreview").fadeOut(0);
	fit_box_preview();
	zoomCalc();

	placeBox();
	rendering();

	alapzoom = zoom;
	
	if( mobile ) {
		var swipe = new Hammer.Swipe();
		var pan = new Hammer.Pan({ direction: Hammer.DIRECTION_ALL, threshold: 0 });
		
		var sx1, sx2;
		
		mc.add( swipe );
		mc.add( pan );
		mc.add( new Hammer.Press({ time: 300 }) );
		mc.add( new Hammer.Tap({ event: 'doubletap', taps: 2, interval: 400, time: 200, threshold: 120 }) );
	    
	    /*mc.on("swipeleft", function(ev) {
			alert("swipe");
			});*/
	        
		mc.on("doubletap press", function(ev) {
			if( !disableZoom ) {
				_zoom( '', 'roll', alapzoom );
				}
			});    
			
		mc.on("panstart", function(ev) {	
			sx1 = ev.deltaX;
	
			panning = 1;
			mc.remove( pinch );
			});
		        	
		mc.on("panend", function(ev) {
			sx2 = ev.deltaX;
			if( pinching == 0 ) {
				//alert( "ezt érzékelem" );
				rendering();
				mc.add( pinch );
				}
			
			//alert( sx1+" => "+sx2 );
			
			if( alapzoom == zoom ) {
				var dist = Math.abs( sx1 - sx2 );
				if( dist > 150 ) {
					if( sx1 > sx2 ) {
						$("#rightArrow").click();
						}
					else {
						$("#leftArrow").click();
						}
					}
				}
			
			setTimeout( function() {
				panning = 0;
				}, 500 );	
			});
			
		mc.on("pinchstart", function(ev) {
			mc.remove( pan );
			pinching = 1;
			
			$('#content_box').kinetic( 'detach' );
			});
			
		mc.on("pinchend", function(ev) {
			if( panning == 0 ) { 
				if( !disableZoom ) {
				    newZoom = zoom * ev.scale;
				    if( newZoom > 800) newZoom = 800;
					_zoom( '', 'roll', newZoom );
					}
				
				$('#content_box').kinetic( 'attach' );
				mc.add( pan );
				}
	
			setTimeout( function() {
				pinching = 0;
				}, 500 );
			});
			
		window.addEventListener("orientationchange", function() {
			//?page=flatplan_preview&pack_id=11229&clk=2&alter=FIN&type=ad&id=2356&p=2
			//?page=flatplan_preview&clk=11&alter=FIN&p=2
			
			window.location.href = "?page=flatplan_preview&clk="+clk+"&alter=<?= $_GET["alter"] ?>&p="+page;
			});
		}			
	});

$(window).resize(function(){
	if( !mobile ) {
		winWidth = $(window).width();
		fit_box_preview();
		zoomCalc();

		placeBox();
		centerToolbar();
		}
	});

function Redirect( val ) {
	var temp = val.split("_");
	
	location.href='?page=flatplan_preview&clk='+temp[2]+'&id='+temp[0]+'&p='+temp[2];
	}

var userGRP = "<?= $user[0][8] ?>";
var enableContext = 1;
var contextWidth = $(".custom-menu").width();

function cmenu( event, go_to ) {
	$(".custom-menu").fadeOut(100, function(){
    	if( enableContext ) {
    		var checker = winWidth-contextWidth-5;
    		if( event.pageX >= checker ) {
    			event.pageX = event.pageX-contextWidth;
    			}
    		
			$(".custom-menu").fadeIn(100).css({
				top: (event.pageY-50) + "px",
				left: event.pageX + "px"
				});
			var target = event.target.id;
			if( target == "" ) {
				target = $( event.target ).closest(".commentText").attr("id");
				}
				
			if( go_to == "reply" ) {
				myContextMenu( 'comment', target );
				return "";
				}
				
			$(".custom-menu").attr( "selectedComment", target );
			if( $("#"+target).attr("owner") != user ) {
				$(".ownerOnly").each(function(){
					if( userGRP != "2") $(this).css('display', 'none' );
					});
				}
			else {
				$(".ownerOnly").css('display', 'block' );				
				}
			$('#content_box').kinetic( 'detach' );
	   		}
	   	});
	}

$(document).on("contextmenu", ".resizeDiv", function(event){
    event.preventDefault();
    cmenu( event );
	return false;
	});

$(document).on("dragstart", function(e) {
     if (e.target.nodeName.toUpperCase() == "IMG") {
         return false;
     }
});
	
$(document).mousedown(function (e) {
    var container = $(".custom-menu");
    if (!container.is(e.target) && container.has(e.target).length === 0) {
        container.fadeOut(100);
        if( disable != 1 && !drawing ) {
       		if( graphState == "" ) {
       			$('#content_box').kinetic( 'attach' );
       			}
       		}
       	}
	});

var stopRefresh = false;
var commentTXT = "";
var refreshTarget = "";
var approveComment = "";

function getComments() {
	if( !stopRefresh ) {
		if( commentTXT == "" ) {
			$(".commentBox").html( '<div class="commentLoad">...<?= $lang["flatplan"]["load_comments"] ?>...<br><img src="images/ajax_loader.gif"></div>' );
			}
		
		$.ajax	({
			url:"engine/commentAjax.php",
			type: "GET",
			data: 'op=getComments&id='+$('#'+refreshTarget).attr('sqlid')+'&intra_user=<?= $_SESSION['intra_user'] ?>',
			dataType: 'json',
			success:function( data ) {
				if( commentTXT != data[0] && !stopRefresh ) {
					$(".commentBox").html( data[0] );
					commentTXT = data[0];
					if( data[1] == false ) {
						$("#subApprove").hide(0);
						}
					}	
				
				setTimeout( function(){ getComments(); }, 250);
				}
			});
		}
	}

function saveSubComment(target ) {
	$("#subSave").attr('disabled', 'disabled');
	$("#replyLoader").html( "<img src='images/ajax-loader.gif'>" );
	$.ajax	({
		url:"engine/commentAjax.php",
		type: "GET",
		data: 'op=saveReply&id='+$('#'+target).attr('sqlid')+'&txt='+$('#replyComment').val().replace(/\n/g,"<br>")+'&intra_user=<?= $_SESSION['intra_user'] ?>',
		dataType: 'json',
		success:function( data ) {
			$("#replyLoader").html( '' );
			$('#replyComment').val('');
			$("#replyComment").keyup();

			$("div[id='"+target+"']").find(".autoAnswer").remove();
			$("div[id='"+target+"']").find(".commentMenu").css("right", "0px");
			refreshComments('');
			}
		});
	}

function myContextMenu( operation, target ) {
	switch( operation ) {	
		case "comment":
			tempState = graphState;
			graphState = "";
			disable = 1;

			if( replyComment )
				var text = "<div class='commentDrag'></div><div class='commentBox'></div><?= $lang['flatplan']['reply'] ?>:<textarea id='replyComment' style='width: 295px; height: 80px; resize: none;'></textarea><br><div class='anim' style='text-align: center;'><span id='subCancel' class='panelButton' style='display: inline-block; float: none; margin-left: 0px; margin-top: 5px;'><?= $lang['flatplan']['close'] ?></span><span id='subSave' class='panelButton' style='display: inline-block; float: none; margin-left: 8px; margin-top: 5px;' disabled style='margin-left: 15px;'><?= $lang['flatplan']['send'] ?></span><span id='subApprove' class='panelButton' style='display: inline-block; float: none; margin-left: 8px; margin-top: 5px;' disabled style='margin-left: 15px;'><?= $lang['flatplan']['approve_comment'] ?></span></div>";
			else
				var text = "<div class='commentBox' style='height: 422px !important;'></div><div class='anim' style='text-align: center;'><div id='subCancel' class='panelButton' style='margin-left: 150px; margin-top: 5px;'><?= $lang['flatplan']['close'] ?></div>";
			
			if( $('#commentComment').length > 0 ) {
				$('#commentComment').remove();
				$('#commentBox').html('');
				commentTXT = "";
				refreshTarget = "";
				}
			createDiv({ 
				position: 'fixed',
				display: 'block',
				'-webkit-box-shadow': '0px 0px 14px 0px rgba(50, 50, 50, 1)',
				'-moz-box-shadow': '0px 0px 14px 0px rgba(50, 50, 50, 1)',
				'box-shadow': '0px 0px 14px 0px rgba(50, 50, 50, 1)',
				left: ((truewidth/2)-130)+'px',
				top: '130px',
				'-webkit-user-select': 'text',
				'-ms-user-select': 'text',
				'user-select': 'text',
				width: '300px',
				'font-size': '12px',
				'line-height': '15px',
				'max-height': '469px',
				}, text, 'commentComment', 'body' );
			
			$( ".commentDrag" ).parent().draggable({
				cursor: "move",
				handle: $(".commentDrag")
				});
			
			if( mobile ) {
				$("#commentComment").css("top", "60px");
				}
				
			disableZoom = true;
			$('#commentComment').addClass('floatMenu');
			$('#replyComment').focus();
			$("#replyComment").keyup(function() {
				if( $("#replyComment").val() != "" ) {
					$("#subSave").removeAttr('disabled');
					}
				else {
					$("#subSave").attr('disabled', 'disabled');
					}
				});
			
			$("#subApprove").attr("onclick", "myContextMenu( 'approve', '"+target+"' )" );	
				
			$('#subSave').click(function(){ 
				saveSubComment(target);				
				});
			$('#subCancel').click(function(){
				stopRefresh = true;
				refreshTarget = "";

				graphState = tempState;
				commentTXT = '';
				disable = 0;
				disableZoom = false;
				$('#commentComment').remove();				
				});
			refreshTarget = target;
			stopRefresh = false;
			getComments();
			break;
		case "approve":
			$.ajax	({
				url:"engine/commentAjax.php",
				type: "GET",
				data: 'op=approveComment&id='+$('#'+target).attr('sqlid')+'&intra_user=<?= $_SESSION['intra_user'] ?>',
				dataType: 'json',
				success:function( data ) {
					if( data == "success" ) {
						var temp = target.split("_");

						$('#'+target).addClass("commentApproved");
						$('#'+temp[0]+'_'+temp[1]+'_'+temp[2]).addClass("commentApproved");
						}

					// Same panel-close cleanup #subCancel's click handler
					// does - approving is just another way of closing this
					// panel, and skipping this left `disable` stuck at 1
					// forever (set when the panel opened, only ever reset
					// here or by Cancel), silently breaking the Space-key
					// comment toggle and the 1/2/3/4/5 shortcut keys for
					// the rest of the session after the first approval.
					stopRefresh = true;
					refreshTarget = "";
					graphState = tempState;
					commentTXT = '';
					disable = 0;
					disableZoom = false;
					$('#commentComment').remove();
					}
				});
			break;
		case "delete":
			if( confirm( "<?= $lang['flatplan']['remove_com'] ?>" ) ) {
				$.ajax	({
					url:"engine/commentAjax.php",
					type: "GET",
					data: 'op=deleteComment&id='+$('#'+target).attr('sqlid')+'&intra_user=<?= $_SESSION['intra_user'] ?>',
					dataType: 'json',
					success:function( data ) {
						if( data == "success" ) {
							var temp = target.split("_");
							$('#'+target).remove();
							$('#'+temp[0]+'_'+temp[1]+'_'+temp[2]).remove();
							$('#'+temp[0]+'_'+temp[1]+'_'+temp[2]+'_dash').remove();
							}
						}
					});
				}
			break;
		}
	}

$(".custom-menu div").click(function(){
    var actual = $(".custom-menu").attr("selectedComment");
    switch($(this).attr("data-action")) {
    	case "approve": myContextMenu('approve', actual); break;
        case "delete": myContextMenu('delete', actual); break;
        case "comment": myContextMenu('comment', actual); break;		
    	}
     $(".custom-menu").fadeOut(100);
 	});	

if( !mobile ) {
	$("#leftArrow").mouseenter(function(){
		$("#leftArrow").fadeOut(1);
		$("#leftArrow_hover").fadeIn(1);
		});
	$("#rightArrow").mouseenter(function(){
		$("#rightArrow").fadeOut(1);
		$("#rightArrow_hover").fadeIn(1);
		});
	$("#leftArrow_hover").mouseleave(function(){
		$("#leftArrow_hover").fadeOut(1);
		$("#leftArrow").fadeIn(1);
		});
	$("#rightArrow_hover").mouseleave(function(){
		$("#rightArrow_hover").fadeOut(1);
		$("#rightArrow").fadeIn(1);
		});
	}
	
function renderCounterCheck() {
	$("#renderCounter").change();
	setTimeout(function(){ renderCounterCheck(); }, 1000);
	}
renderCounterCheck();

</script>