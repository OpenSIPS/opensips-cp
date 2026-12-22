
<?php
/*
 * Copyright (C) 2011 OpenSIPS Project
 *
 * This file is part of opensips-cp, a free Web Control Panel Application for 
 * OpenSIPS SIP server.
 *
 * opensips-cp is free software; you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation; either version 2 of the License, or
 * (at your option) any later version.
 *
 * opensips-cp is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License
 * along with this program; if not, write to the Free Software
 * Foundation, Inc., 59 Temple Place - Suite 330, Boston, MA  02111-1307, USA.
 */

require("../../../common/cfg_comm.php");
require("../../../common/mi_comm.php");
require("../../../../config/tools/system/tracer/db.inc.php");
require("../../../../config/db.inc.php");
require_once('../../../../config/boxes.load.php');
require("../../../../config/session.inc.php");
require("template/header.php");
require("lib/HEPpacket.php");
require("../../../common/forms.php");

if(isset($_GET['action'])) {
	$action = $_GET['action'];

	if ($action == "start") {
		session_write_close();

		set_time_limit(0);              // making maximum execution time unlimited
		ob_implicit_flush(1);           // Send content immediately to the browser on every statement which produces output
		ob_end_flush(); 


	}
} else {
	$action = NULL;
}
echo ('
<form action="tracer.php?action=start" method="post">
<table width="400" cellspacing="2" cellpadding="2" border="0" name="filters_table">
<tr align="center">
<td colspan="2" height="10" class="mainTitle">Set filters</td>
</tr>
');
form_generate_input_text("Caller", "Caller", "caller_id", "y", (isset($_GET['action'])?$_POST['caller_id']:NULL), 100, NULL);
form_generate_input_text("Callee", "Callee", "callee_id", "y", (isset($_GET['action'])?$_POST['callee_id']:NULL), 100, NULL);
form_generate_input_text("IP", "IP address", "ip_id", "y", (isset($_GET['action'])?$_POST['ip_id']:NULL), 100, $re_ip);

echo (' <tr>
<td colspan="2">
  <table cellspacing=20>
	<tr>
	  <td class="dataRecord" align="left" width="50%"><input type="submit" name="setFilters" onclick="return confirmStart()" value="Start" class="formButton" ></td>');
	  if ($action == "start") echo ('<td class="dataRecord" align="right" width="50%"><input onclick="window.location.href=\'tracer.php\';" class="formButton" value="Stop" type="button"></td>');
echo ('
	</tr>
  </table>
</tr>
</table>
</form>');
$i = 0;
$test_pack;
$spawn = null;
$socket = null;
if ($action == "start") {
	echo ('
	<table class="ttable" width="95%" cellspacing="1" cellpadding="1" border="1" align="right">
	<tr align="center">
	<th class="listTitle" align="center">Data</th>
	</tr>
	');
	echo ("Tracing started");
	$host = get_settings_value("hep_bind_ip");
	if (empty($host))
		$host = "0.0.0.0";
	$port = get_settings_value("hep_bind_port");
	if (empty($port))
		$port = 9060;
	$adv_ip = get_settings_value("hep_advertised_ip");
	$adv_port = get_settings_value("hep_advertised_port");
	$prefix = get_settings_value("hep_trace_identifier_prefix");
	$random = substr(sha1(rand()), 0, 6);
	// not told where OpenSIPS should send the traffic: to the address bound here,
	// or to the one this page is served from when bound on all of them
	if (empty($adv_ip))
		$adv_ip = ($host != "0.0.0.0" ? $host : $_SERVER['SERVER_ADDR']);
	if (empty($adv_port))
		$adv_port = $port;

	$socket = socket_create(AF_INET, SOCK_STREAM, SOL_TCP) or die("create fail\n");
	if (!socket_set_option($socket, SOL_SOCKET, SO_REUSEADDR, 1) ||
	!socket_set_option($socket, SOL_SOCKET, SO_REUSEPORT, 1)) {
		echo socket_strerror(socket_last_error($socket));
		exit;
	}
	$result = socket_bind($socket, $host, $port) or die(" bind fail\n");
	$params = array("id" => $prefix.$random, "uri" => "hep:".$adv_ip.":".$adv_port.";transport=tcp;version=3");
	// OpenSIPS takes a list of "condition=value" strings, and ignores any other form
	foreach (array("caller", "callee", "ip") as $condition)
		if (!empty($_POST[$condition."_id"]))
			$params["filter"][] = $condition."=".$_POST[$condition."_id"];
	$errors = array();
	mi_command("tracer:start", $params, $boxes[0]['mi_conn'], $errors, true);
	if (!empty($errors))
		die(" failed: ".htmlspecialchars(mi_error_text($errors)));

	// runs however the page ends: enough packets, an error, or the user leaving
	register_shutdown_function(function() use ($prefix, $random, $boxes) {
		$errors = array();
		mi_command("tracer:stop", array("id" => $prefix.$random), $boxes[0]['mi_conn'], $errors, true);
	});

	// PHP notices that the user left (Stop) only when it writes to the page, so
	// wait for traffic in short steps, writing a blank at each of them
	$wait_for_data = function($sock) {
		do {
			echo " ";
			$read = array($sock);
			$write = $except = NULL;
		} while (socket_select($read, $write, $except, 2) === 0);
	};

	$result = socket_listen($socket, 3) or die(" listen fail\n");
	$i = 0;
	while (true) {
		$wait_for_data($socket);
		$spawn = socket_accept($socket) or die(" accept fail\n");
		echo ("<br>Accepted<br>");
		$remaining = "";
		do {
			$wait_for_data($spawn);
			if (false === ($buf = socket_read($spawn, 2048))) {
				echo "socket_read() failed: reason: " . socket_strerror(socket_last_error($spawn)) . "\n";
				break 2;
			}
			if ($buf === "")
				break; // closed by OpenSIPS: wait for it to connect again

			$remaining .= bin2hex($buf);
			// a read may bring only a part of a packet, or several packets
			while (strlen($remaining) >= 12) {
				if (substr($remaining, 0, 8) != "48455033")
					break 3;
				$pack_length = hexdec(substr($remaining, 8, 4));
				if (strlen($remaining) < $pack_length * 2)
					break;
				$bytes = array_map(function($in) {
					return pack("H*", $in);
				}, str_split(substr($remaining, 12, ($pack_length - 6) * 2), 2));
				$hep = new HEPpacket($bytes);
				$hep->parse();
				$remaining = substr($remaining, $pack_length * 2);
				// the traced SIP comes from the network: escape it
				echo ("<tr><td>");
				echo (str_replace("\n", "<br>", htmlspecialchars($hep->get_meta(), ENT_QUOTES | ENT_SUBSTITUTE)));
				echo ("<br>");
				echo (str_replace("\n", "<br>", htmlspecialchars((string)$hep->get_data(), ENT_QUOTES | ENT_SUBSTITUTE)));
				echo ("</td></tr>");
				$i++;
				if ($i == 5)
					break 3;
			}
		} while (true);
		if ($spawn)
			socket_close($spawn);
	}
}



if ($spawn)
	socket_close($spawn);
if ($socket)
	socket_close($socket);
die(1);
?>
