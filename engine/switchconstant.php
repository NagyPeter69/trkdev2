<?php
$flows = GetSwitchFlows2();

//Switch beállítások
// HTTPS since 2026-12-01: the Sophos firewall pushes plain HTTP through snort
// (~33 MB/s per flow, too slow for multi-GB packs under Switch's ~300s request
// cap); TLS passes at line rate. switch.colorcom.hu -> 192.168.1.8 comes from
// /etc/hosts and matches Switch's *.colorcom.hu cert. Switch serves no
// intermediate, so the GlobalSign AlphaSSL CA 2025 intermediate is installed in
// /usr/local/share/ca-certificates on this box.
define( "SWITCHBASEURL", "https://switch.colorcom.hu:51088" );
define( "SWITCHLOGINURL", SWITCHBASEURL."/login" );
define( "SWITCHURL", SWITCHBASEURL."/api/v1/job" );

define( "AQID", $flows["uploads"]["flowid"] );
define( "AQOID", $flows["uploads"]["objectid"] );

define( "FLOWID", $flows["commands"]["flowid"] );
define( "OBJECTID", $flows["commands"]["objectid"] );

define( "FLOWID_TESZT", $flows["commands"]["flowid"] );
define( "OBJECTID_TESZT", $flows["commands"]["objectid"] );

?>