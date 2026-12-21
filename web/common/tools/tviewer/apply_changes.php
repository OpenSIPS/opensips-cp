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

?>
<?php

require_once("../../../../config/session.inc.php");
require("../../../common/mi_comm.php");
require("../../../common/cfg_comm.php");
require("lib/functions.inc.php");

require_once("../../../../config/db.inc.php");
require_once("lib/functions.inc.php");
require_once("lib/db_connect.php");
// sends an MI command: like a state-changing link, accepted only from this site
if (!csrfguard_same_origin())
	throw new ErrorException("401 Unauthorized");

$module_id = $_SESSION["current_tool"];

session_load_from_tool($module_id);
if (file_exists("../../../../config/tools/".get_tool_path($module_id)."/tviewer.inc.php"))
	require_once("../../../../config/tools/".get_tool_path($module_id)."/tviewer.inc.php");

$custom_mi_command=$custom_config[$module_id][$_SESSION[$module_id]['submenu_item_id']]['custom_mi_command'];

/*
 * custom_mi_command may be given either as:
 *   - a string: "command" or "command param1 param2" (space-separated
 *     positional params), or
 *   - an array: array("command", array("param1"=>"value1", ...)) to pass
 *     named params (the second element may be omitted for no params).
 */
if (is_array($custom_mi_command)) {
	$params = isset($custom_mi_command[1]) ? $custom_mi_command[1] : NULL;
	$command = $custom_mi_command[0];
} elseif (strpos($custom_mi_command, " ")) {
	$params = explode(" ", $custom_mi_command);
	$command = array_shift($params);
} else {
	$params = NULL;
	$command = $custom_mi_command;
}

$display_command = $command;
if (!empty($params)) {
	$display_command .= " " . json_encode($params);
}

?>
<fieldset><legend>Sending MI command: <?=htmlspecialchars($display_command)?></legend>
<br>
<?php

$mi_connectors=get_all_proxys_by_assoc_id(get_settings_value('talk_to_this_assoc_id'));

for ($i=0;$i<count($mi_connectors);$i++){
	echo "Sending to <b>".$mi_connectors[$i]."</b> : ";

	// clean error state per connector (see the other apply_changes scripts)
	$errors = array();
	$message=mi_command($command, $params, $mi_connectors[$i], $errors, true);

	if (empty($errors)) {
		echo "<font color='green'><b>Success</b></font>";
	} else {
		echo "<font color='red'><b>ERROR: </b></font>".mi_error_text($errors);
	}
	echo "<br>";
}

?>

</fieldset>
