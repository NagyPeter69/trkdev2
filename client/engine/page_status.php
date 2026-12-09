<?PHP
// Footer approve/reject status HTML for the Pages View (flatplan_preview.php).
// Shared by flatplan_ajax.php's refreshPageStatus op (the 600 ms background
// poll) and flatplan_reloadbg.php, which returns it with a page turn so the
// footer needs no second request. Moved here verbatim from the op on
// 2026-12-09; only $_GET['pagesID'] / $_GET['fpver'] became parameters.
//
// $pagesID: array of pageinfo ids, one entry per displayed page.
// $fpver:   the viewer's current stage tab ("", "PRE", "FIN"), what the
//           client keeps in `opt`.
// $langFile: optional path of the viewer's lang file; loaded into this
//           function's own scope so a caller whose global $lang is another
//           language (flatplan_reloadbg.php always loads en.php) is
//           unaffected. Without it the global $lang is used.
// Needs the caller's global $rights (the viewer's user_groups row).
function trkPageStatusHtml( $pagesID, $fpver, $langFile = null ) {
	global $rights;
	if( $langFile !== null && is_file( $langFile ) ) {
		include( $langFile );
		}
	else {
		global $lang;
		}
	$_fpver = $fpver;

	$text = array();
	$i = 0;
	
	foreach( $pagesID as $pageID ) {
		if( $pageID != "" ) {
			$status = sql_get( 'pageinfo', 'id="'.$pageID.'"', 'status, id, type, code, issue' );
			$mag = sql_get( 'magazines', 'code="'.$status[0][3].'"', '*' );
			$pub = sql_aget( 'publications', "magazine_id='".$mag[0][0]."' AND code='".$status[0][4]."'", "*" );
			
			$fpstages = collectFromXml( "../xml/".PMD.".xml", $status[0][3], "FlatplanStages", $returnnode = '' );
			$fpstages = $fpstages["FlatplanStages"];
			$fpworkflow = collectFromXml( "../xml/".PMD.".xml", $status[0][3], "Workflow", $returnnode = '' );
			$fpworkflow = $fpworkflow["Workflow"];
			$allowed = false;
			// A 1-stage job's fpver reflects whatever stage tab the
			// view currently happens to be resolved to (e.g. "FIN"),
			// which is meaningless for these jobs - approvals must be
			// allowed regardless of fpver, not just when it's "".
			// Without this, this endpoint's 600ms poll
			// (refreshPageStatus() in flatplan_preview.php) wipes out
			// the correctly-rendered accept/decline buttons within a
			// second of page load whenever fpver isn't exactly "".
			if( $fpstages == 1 && $fpworkflow != "Hybrid" ) $allowed = true;
			if( $_fpver == "" && $fpstages == 1 ) $allowed = true;
			// Hybrid: the single flatplan is FINAL regardless of the
			// stored stage count (which is hidden/meaningless for
			// Hybrid), so FIN-view approvals are always allowed.
			if( $_fpver == "FIN" && ( $fpstages == 2 or $fpstages == 3 or $fpworkflow == "Hybrid" ) ) $allowed = true;
			// 2/3-stage job with no FIN pages yet: BASIC is the
			// approvable stage - the same rule flatplan.php's
			// $allowedOpt applies to its accept/reject buttons
			// (BAV is approved this way). Without it this poll wiped
			// the footer status/buttons for every user on such jobs.
			if( !$allowed && $_fpver == "" && ( $fpstages == 2 or $fpstages == 3 ) && $fpworkflow != "Hybrid" ) {
				$finCheck = sql_get( "pageinfo", "(type='ad' OR type='magazine') AND code='".$status[0][3]."' AND issue='".$status[0][4]."' AND fin='1' LIMIT 1", "id" );
				if( count( $finCheck ) == 0 ) $allowed = true;
				}

			//$text[] = $fpstages;
			if( ( $status[0][2] == "ad" or $status[0][2] == "magazine" ) && !$allowed ) {
				// Stage not approvable here: still show the page's
				// state, read-only, instead of a blank footer.
				if( $status[0][0] == 2 ) $text[] = "<div style='color: rgb( 1, 188, 0 ) !important; padding-top: 1px;'>".$lang["flatplan"]["approved"]."</div>";
				elseif( $status[0][0] == 3 ) $text[] = "<div style='color: rgb( 254, 0, 3 ) !important; padding-top: 1px;'>".$lang["flatplan"]["rejected"]."</div>";
				else $text[] = "";
				}
			elseif( ( $status[0][2] == "ad" or $status[0][2] == "magazine" ) && $allowed ) {
				
				$status = $status[0];
				
				switch( $status[0]) {
					case 2:
						if( $rights["cancelApprove"] ) {
							$allowed = ( ( $pub[0]["status"] == "created" or $pub[0]["status"] == "active" or $pub[0]["status"] == "current" ) ? "true" : "false" );
							$t = "<div id='pstatus' style='width: auto; height: 35px;'>";
								$t .= "<div id='".$pageID."_acc' style='display: inline-block; cursor: pointer; margin-top: 0px;'>";
									$t .= "<div style='cursor: pointer; float: left; color: rgb( 1, 188, 0 ) !important; padding-top: 1px;'>".$lang["flatplan"]["approved"]."</div>";
									 if( $allowed == "true" ) {
										$t .= "<div onclick='approvePage( \"".$status[1]."\", \"cancel\" )' class='fpstatusbutton' style='background-color: #000000; margin-left: 5px;'>".$lang["flatplan"]["pages_cancel"]."</div>";
										}
								$t .= "</div>";
							$text[] = $t;
							}
			
						else {
							$text[] = "<div style='color: rgb( 1, 188, 0 ) !important; padding-top: 1px;'>".$lang["flatplan"]["approved"]."</div>";
							}
						break;
					case 3:
						$text[] = "<div style='color: rgb( 254, 0, 3 ) !important; padding-top: 1px;'>".$lang["flatplan"]["rejected"]."</div>";
						break;
					default:
						$text[$i] = "<div id='pstatus' style='width: auto; height: 35px;'>";
							if( $rights["acceptPage"] ) {
								$allowed = ( ( $pub[0]["status"] == "created" or $pub[0]["status"] == "active" or $pub[0]["status"] == "current" ) ? "true" : "false" );
								if( $allowed == "true" ) {
                    					if( isMobile() ) {
                    					$text[$i] .= "<div onclick='approvePage( \"".$status[1]."\", \"decline\" )' id='".$pageID."_dec' style='cursor: pointer; display: inline-block;'><i class='fas fa-times mobileDecline'></i></div>";
                    					$text[$i] .= "<div onclick='approvePage( \"".$status[1]."\", \"accept\" )' id='".$pageID."_acc' style='cursor: pointer; display: inline-block;'><i class='fas fa-check mobileAccept'></i></div>";
                    						}
                    					else {
										$text[$i] .= "<div id='".$pageID."_dec' style='display: inline-block; cursor: pointer; margin-top: 0px;'>";
											$text[$i] .= "<div onclick='approvePage( \"".$status[1]."\", \"decline\" )' class='fpstatusbutton' style='background-color: #b60000; z-index: 1000;'>".$lang["flatplan"]["pages_reject"]."</div>";
										$text[$i] .= "</div><div id='".$pageID."_acc' style='display: inline-block; cursor: pointer; margin-left: 5px; margin-top: 0px;'>";
											$text[$i] .= "<div onclick='approvePage( \"".$status[1]."\", \"accept\" )' class='fpstatusbutton' style='background-color: #009700; z-index: 1000;'>".$lang["flatplan"]["pages_approve"]."</div>";
										$text[$i] .= "</div>";
										
										
										$ttext[$i] .= "<div id='".$pageID."_dec' style='cursor: pointer; float: left; margin-top: 4px;'><img class='approveButton' onclick='approvePage( \"".$status[1]."\", \"decline\" )' src='images/decline.png'></div>
												<div id='".$pageID."_dec_hover' style='display: none; position: absolute; left: 0px; cursor: pointer; float: left; margin-top: 4px;'><img class='approveButton' onclick='approvePage( \"".$status[1]."\", \"decline\" )' src='images/decline_hover.png'></div>
				
												<div id='".$pageID."_acc' style='position: absolute; right: 0px; cursor: pointer; float: right; margin-top: 4px;'><img class='approveButton' onclick='approvePage( \"".$status[1]."\", \"accept\" )' src='images/accept.png'></div>
												<div id='".$pageID."_acc_hover' style='display: none; position: absolute; right: 0px; cursor: pointer; float: right; margin-top: 4px;'><img class='approveButton' onclick='approvePage( \"".$status[1]."\", \"accept\" )' src='images/accept_hover.png'></div>";
											}
										}
								 }
						$text[$i] .= "</div>";
						break;
					}
				}
			else {
				$text[] = "";
				}
			}
		$i++;
		}

	return $text;
	}

// The viewer's lang file, as flatplan_ajax.php picks it.
function trkUserLangFile( $user ) {
	$code = !empty( $user[0][17] ) ? basename( $user[0][17] ) : "en";
	$f = __DIR__.'/../lang/'.$code.'.php';
	return is_file( $f ) ? $f : __DIR__.'/../lang/en.php';
	}
