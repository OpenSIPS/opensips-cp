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




function get_proxys_by_assoc_id($my_assoc_id){

	$global="".__DIR__."/../../config/boxes.global.inc.php";
	require($global);

	$mi_connectors=array();

	foreach ($boxes as $box) {

		if ($box['assoc_id']==$my_assoc_id){

			$mi_connectors[]=$box['mi']['conn'];

		}

	}

	return $mi_connectors;
}


function get_all_proxys_by_assoc_id($my_assoc_id){

	$global="../../../../config/boxes.global.inc.php";
	require($global);

	$mi_connectors=array();

	foreach ($boxes as $box) {

		if ($box['assoc_id']==$my_assoc_id){

			$mi_connectors[]=$box['mi']['conn'];

		}

	}

	return $mi_connectors;
}


function get_priv($my_tool) {

		$modules = get_modules();

		foreach($modules as $mod_key=>$mod_value) {
			foreach($mod_value as $key=>$value)
				$all_tools[$key] = $value;
		}

		if($_SESSION['user_tabs']=="*") {
			foreach ($all_tools as $lable=>$val)
				$available_tabs[]=$lable;
		} else {
			$available_tabs=explode(",",$_SESSION['user_tabs']);
		}

		if ($_SESSION['user_priv']=="*") {
			$_SESSION['read_only'] = false;
			$_SESSION['permission'] = "Admin";
		} else {
			$available_privs=explode(",",$_SESSION['user_priv']);
			if( ($key = array_search($my_tool, $available_tabs))!==false) {
				if ($available_privs[$key]=="read-only"){
					$_SESSION['read_only'] = true;
					$_SESSION['permission'] = "Read-Only";
				}
				if ($available_privs[$key]=="read-write"){
					$_SESSION['read_only'] = false;
					$_SESSION['permission'] = "Read-Write";
				}
				if ($available_privs[$key]=="admin"){
					$_SESSION['read_only'] = false;
					$_SESSION['permission'] = "Admin";
				}
			} else {
				$_SESSION['permission'] = "No permissions";
				require("template/header.php");
				print("<b>You do not have permissions to access this tool</b>");
				exit();
			}
		}
		return;
}

function get_assoc_id() {
	require_once("".__DIR__."/../../config/boxes.global.inc.php");
	$assoc_ids = array();
	if (isset($_SESSION['systems'])) {
		foreach( $_SESSION['systems'] as $el) {
			$assoc_ids[$el['name']] = $el['assoc_id'];
		}
	}
	return $assoc_ids;
}



function get_tool_name($tool = null, $group = null) {
	if ($tool == null)
		$tool = $_SESSION['current_tool'];
	if ($group == null)
		$group = $_SESSION['current_group'];
	require("../../../../config/modules.inc.php");
	if (isset($config_admin_modules) && isset($config_admin_modules[$_SESSION['current_tool']]))
		return $config_admin_modules[$tool];
	return $config_modules[$group]['modules'][$tool]['name'];
}

function get_group_name() {
	require("../../../../config/modules.inc.php");
	return $config_modules[$_SESSION['current_group']]['name'];
}

function get_tool_path($tool) {
	require("".__DIR__."/../../config/modules.inc.php");
	foreach ($config_modules as $group=>$group_attr) {
		foreach ($group_attr['modules'] as $module=>$module_attr) {
			if ($module != $tool)
			       continue;
			if (isset($module_attr["path"]))
				return $module_attr["path"];
			else
				return $group . "/" . $tool;
		}
	}
}

function get_group() {
	require("".__DIR__."/../../config/modules.inc.php");
	$tool = $_SESSION['current_tool'];
	foreach ($config_modules as $group=>$group_attr) {
		foreach ($group_attr['modules'] as $module=>$module_attr) {
			if ($module == $tool) return $group;
		}
	}
}

function load_widgets() {
	$tools = get_tools();
	$widgets = [];
	foreach ($tools as $tool => $group) {
		$files = glob('../../'.get_tool_path($tool).'/template/dashboard_widgets/*.php');
		foreach ($files as $file) {
			require_once($file);
			$file_name = basename($file);
			$wname = substr($file_name, 0, strlen($file_name) - 4);
			if ($wname::$ignore != 1)
				$widgets[] = $wname;
		}
	}

	return $widgets;
}

/* Resolve an ocp_dashboard row id for a panel token.
 *
 * Widget ids embed the panel row id AS IT WAS at widget creation time
 * ("panel_20_widget_2"); if the panel row is later re-created (new
 * autoincrement id), the stale number no longer matches any row and every
 * widget lookup silently fails ("unknown widget"). Resolution order:
 *   1. exact row id match (the common case, wins whenever it exists),
 *   2. a widget id: the row whose content JSON actually contains it,
 *   3. a bare panel number: the row owning widgets "panel_<n>_widget_*".
 * $rows: list of rows with 'id' and 'content' (raw JSON) keys.
 * Returns the int row id, or null when nothing matches.
 */
function dashboard_resolve_panel_id($rows, $needle) {
	foreach ($rows as $row) {
		if ((string)$row['id'] === (string)$needle)
			return (int)$row['id'];
	}
	foreach ($rows as $row) {
		$widgets = json_decode($row['content'] ?? '', true);
		if (is_array($widgets) && array_key_exists($needle, $widgets))
			return (int)$row['id'];
	}
	if (preg_match('/^(?:panel_)?(\d+)/', (string)$needle, $m)) {
		$prefix = 'panel_'.$m[1].'_widget_';
		foreach ($rows as $row) {
			$widgets = json_decode($row['content'] ?? '', true);
			if (!is_array($widgets)) continue;
			foreach (array_keys($widgets) as $widget_id)
				if (strpos($widget_id, $prefix) === 0)
					return (int)$row['id'];
		}
	}
	return null;
}

function display_settings_button($box_id=null) {
	if (file_exists(__DIR__."/../../config/tools/".get_tool_path($_SESSION['current_tool'])."/settings.inc.php") && ($_SESSION['permission'] ?? '') == 'Admin') {
		require(__DIR__."/../../config/tools/".get_tool_path($_SESSION['current_tool'])."/settings.inc.php");
		if (!is_null($config))
			if(is_null($box_id))
				echo("
					<td align=right style=\"border-bottom: 1px solid #ccc!important\">
						<a  onclick=\"top.frames['main_body'].location.href='../../admin/tools_config/tools_config.php?action=edit_tools';\" href=\"#\"   id=\"config_admin\"></a>
					</td 
				");    
			else 
				echo("
					<td align=right style=\"border-bottom: 1px solid #ccc!important\">
					<a  onclick=\"top.frames['main_body'].location.href='../../admin/tools_config/tools_config.php?action=edit_tools&box_id=$box_id';\" href=\"#\"   id=\"config_admin\"></a> 
					</td>
				");    
	}
}

function get_modules() {
	require("../../../../config/modules.inc.php");
	$modules = array();
	foreach ($config_modules as $tool => $tool_config) {
		if (!$tool_config['enabled'])
			continue;
		$tool_array = array();
		foreach ($tool_config['modules'] as $module => $module_config) {
			if (!$module_config['enabled'])
				continue;
			$tool_array[$module] = $module_config['name'];
		}
		if (sizeof($tool_array) > 0)
			$modules[$tool_config['name']] = $tool_array;
	}
	return $modules;
}

function isAssoc(array $arr)
{
    if (array() === $arr) return false;
    return array_keys($arr) !== range(0, count($arr) - 1);
}

function get_params() {
	return get_params_from_tool($_SESSION['current_tool']);
}

function get_params_from_tool($current_tool) {
	require("".__DIR__."/../../config/tools/".get_tool_path($current_tool)."/settings.inc.php");
	return $config->$current_tool;
}

function get_boxes_params() {
	require(__DIR__."/../../config/tools/admin/boxes_config/settings.inc.php");
	return $config->boxes;
}

function get_system_params() {
	require(__DIR__."/../../config/tools/admin/boxes_config/settings.inc.php");
	return $config->systems;
}

// the driver of an open connection (mysql or pgsql), so SQL can be built for it
function db_driver($link) {
	return $link->getAttribute(PDO::ATTR_DRIVER_NAME);
}

// quote a column name (needed for reserved words like order, desc):
// backticks on mysql, standard double quotes on pgsql
function db_ident($name, $link) {
	return db_driver($link) == "mysql" ? "`".$name."`" : '"'.$name.'"';
}

function load_panels() {
	require("".__DIR__."/../tools/system/dashboard/lib/db_connect.php");
	require("".__DIR__."/../../config/tools/system/dashboard/settings.inc.php");
	unset($_SESSION['config']['panels']);
	$max_order = -1;
	$sql = 'select name, id, content, positions, '.db_ident('order', $link).' from ocp_dashboard';
	$stm = $link->prepare($sql);
	if ($stm === false) {
		die('Failed to issue query ['.$sql.'], error message : ' . print_r($link->errorInfo(), true));
	}

	if ($stm->execute( array()) == false)
		echo('<tr><td align="center"><div class="formError">'.print_r($stm->errorInfo(), true).'</div></td></tr>');
	else {
		$resultset = $stm->fetchAll(PDO::FETCH_ASSOC);
		foreach ($resultset as $elem) {
			$max_widget_no = 0;
			$_SESSION['config']['panels'][$elem['id']]['name'] = $elem['name'];
			$_SESSION['config']['panels'][$elem['id']]['content'] = $elem['content'];
			$_SESSION['config']['panels'][$elem['id']]['positions'] = $elem['positions'];
			foreach (json_decode($elem['content']) as $widget_id => $widget) {
				$id_details = explode("_", $widget_id);
				if ($id_details[3] > $max_widget_no )
					$max_widget_no = $id_details[3]; // for creation of new ids
				$_SESSION['config']['panels'][$elem['id']]['widgets'][$widget_id]['content'] = $widget;
				foreach (json_decode($elem['positions']) as $el) {
					if ($el->id == $widget_id) {
						$_SESSION['config']['panels'][$elem['id']]['widgets'][$widget_id]['positions'] = json_encode($el);
					}
				}
			}
			$_SESSION['config']['panels'][$elem['id']]['order'] = $elem['order'];
			$_SESSION['config']['panels'][$elem['id']]['id'] = $elem['id'];
			$_SESSION['config']['panels'][$elem['id']]['widget_no'] = $max_widget_no;
			if ($elem['order'] > $max_order) $max_order = $elem['order'];
		}
	}
	$_SESSION['config']['panels_max_order'] = $max_order;
}

function get_db_configs() {
	// "Default config" first: a select whose stored profile was deleted shows the
	// first option, and the default is also what the connection falls back to
	$configs = array("Default config" => 0);
	if (isset($_SESSION['db_config'])) {
		foreach($_SESSION['db_config'] as $id => $configuration) {
			$configs[$configuration['config_name']] = $id;
		}
	}
	return $configs;
}

function load_db_config() {
	require("".__DIR__."/../tools/admin/db_config/lib/db_connect.php");
	require("".__DIR__."/../../config/tools/admin/db_config/settings.inc.php");
	global $config;
	if (!isset($_SESSION['db_config'])) {
		$sql = 'select * from '.$config->table_db_config;
		$stm = $link->prepare($sql);
		if ($stm === false) {
						die('Failed to issue query ['.$sql.'], error message : ' . print_r($link->errorInfo(), true));
		}
		$stm->execute( array() );
		$resultset = $stm->fetchAll(PDO::FETCH_ASSOC);
		foreach($resultset as $elem) {
			$_SESSION['db_config'][$elem['id']] = $elem;
		}
	}
}

function get_settings_value_from_tool($current_param, $current_tool, $box_id = null) {
	require("".__DIR__."/../../config/tools/".get_tool_path($current_tool)."/settings.inc.php");
	if (is_null($box_id)){
		if (isset($_SESSION['config'][$current_tool][$current_param])){ 
			return $_SESSION['config'][$current_tool][$current_param];}}

	else {
		if (isset($_SESSION['config'][$current_tool][$box_id][$current_param])) {
			return $_SESSION['config'][$current_tool][$box_id][$current_param];}}
	foreach($config->$current_tool as $module=>$params) {
		if ($module == $current_param && $params['type'] != "title") return $params['default'];
	}

	return null;
}

function get_settings_value($current_param, $box_id = null) {
	$current_tool = $_SESSION['current_tool'];

	return get_settings_value_from_tool($current_param, $current_tool, $box_id);
}


function inspect_config_mi(){
	global $opensips_boxes ;
	global $box_count ;
	$a=0; $b=0 ;

	$global='../../../../config/boxes.global.inc.php';
	require ($global);

	$my_mis = array();

	foreach ( $boxes as $ar ) {

		$mi_url=$ar['mi']['conn'];

		if (!empty($mi_url)){

			$b++ ;

			if ( in_array( $mi_url , $my_mis) ) {
				echo "Re-usage of MI URL $mi_url in box ".$ar['name']." in $global " . "<br>" ;
				echo "MI URLs must be uniques"."<br>" ;
				exit();
			}

			$my_mis[] = $mi_url;

			$boxlist[$ar['mi']['conn']]=$ar['name'];
		}

	}

	$box_count=$b;

	return $boxlist;
}


function print_back_button() {
	$previous = "javascript:history.go(-1)";
	if(isset($_SERVER['HTTP_REFERER'])) {
		$previous = strtok($_SERVER['HTTP_REFERER'],'?');
	}
	echo("<form method=\"get\" action=\"$previous?action=back\"><button class=\"formButton\" type=\"submit\">Back</button></form>");
}

function print_back_input() {
	$previous = "javascript:history.go(-1)";
	if(isset($_SERVER['HTTP_REFERER'])) {
		$previous = strtok($_SERVER['HTTP_REFERER'],'?');
	}
	echo("<input onclick=\"window.location.href='$previous?action=back';\" class=\"formButton\" value=\"Back\" type=\"button\"/>");
}

function session_load($box_id = null) {
	session_load_from_tool($_SESSION['current_tool'], $box_id);
}

function session_load_from_tool($tool, $box_id = null) {
	require("".__DIR__."/../tools/admin/tools_config/lib/db_connect.php");
	require("".__DIR__."/../../config/tools/admin/tools_config/local.inc.php");
	global $config;
	$table_tools_config = $config->table_tools_config;
	$module_params = get_params_from_tool($tool);
	// the tool's global settings are the rows without a box; a box's own rows are
	// kept apart under their box id, so they never replace the global values
	$loads = array();
	if (!isset($_SESSION['config'][$tool]))
		$loads[] = null;
	if (!is_null($box_id) && !isset($_SESSION['config'][$tool][$box_id]))
		$loads[] = $box_id;
	foreach ($loads as $box) {
		if (is_null($box)) {
			$sql = 'select param, value from '.$table_tools_config.' where module=? and (box_id IS NULL OR box_id=\'\')';
			$vals = array($tool);
		} else {
			$sql = 'select param, value from '.$table_tools_config.' where module=? and box_id=?';
			$vals = array($tool, $box);
		}
		$stm = $link->prepare($sql);
		if ($stm === false) {
			die('Failed to issue query ['.$sql.'], error message : ' . print_r($link->errorInfo(), true));
		}
		if ($stm->execute($vals) == false) {
			echo('<tr><td align="center"><div class="formError">'.print_r($stm->errorInfo(), true).'</div></td></tr>');
			continue;
		}
		$target = &$_SESSION['config'][$tool];
		if (!is_null($box))
			$target = &$_SESSION['config'][$tool][$box];
		$target = is_array($target) ? $target : array();
		foreach ($stm->fetchAll(PDO::FETCH_ASSOC) as $elem) {
			if ($module_params[$elem['param']]['type'] == "json")
				$target[$elem['param']] = json_decode($elem['value'], true);
			else
				$target[$elem['param']] = $elem['value'];
		}
		unset($target);
	}
	foreach ($module_params as $module=>$params) {
		$config->$module = get_settings_value_from_tool($module, $tool); 
	}
}


function get_tools() {
	require("../../../../config/modules.inc.php");
	$tools = [];
	foreach ($config_modules as $group => $modules) {
		if (!$modules['enabled'])
			continue;
		foreach ($modules['modules'] as $name => $attrs) {
			if (!$attrs['enabled'])
				continue;
			$tools[$name] = $group;
		}
	}
	return $tools;
}


function store_in_session($key,$value)
{
	if (isset($_SESSION))
		$_SESSION[$key]=$value;
}

function unset_session($key)
{
	$_SESSION[$key]=' ';
	unset($_SESSION[$key]);
}

function get_from_session($key)
{
	if (isset($_SESSION[$key]))
		return $_SESSION[$key];
	else
		return false;
}

function csrfguard_generate_token($unique_form_name)
{
	if( !function_exists('random_bytes') )
	{
		function random_bytes($length = 6)
		{
			$characters = '0123456789';
			$characters_length = strlen($characters);
			$output = '';
			for ($i = 0; $i < $length; $i++)
				$output .= $characters[rand(0, $characters_length - 1)];

			return $output;
		}
	}
	$token = bin2hex(random_bytes(64));
	store_in_session($unique_form_name,$token);
	return $token;
}

function csrfguard_validate_token($unique_form_name,$token_value)
{
	$token = get_from_session($unique_form_name);
	if (!is_string($token))
		return false;
	$result = ($token == $token_value);
	unset_session($unique_form_name);
	return $result;
}

function csrfguard_generate($prefix="")
{
	$name="CSRFGuard_".$prefix.mt_rand(0,mt_getrandmax());
	$token=csrfguard_generate_token($name);
	echo("<input type='hidden' name='CSRFName' value='{$name}' />
		<input type='hidden' name='CSRFToken' value='{$token}' />");
}

/*
 * Emit a state-changing request as a tokenized POST instead of a GET link.
 *
 * $page    the handler script to post to (e.g. $page_name)
 * $params  the request fields, action included: array('action'=>'delete','id'=>$id)
 * $content the inner HTML of the link, typically the existing <img ...>
 * $confirm optional JS expression that must return true for the request to be
 *          sent (e.g. 'confirmDelete()'); the click is cancelled otherwise
 *
 * The form is built in JavaScript and appended to <body> on click, so it never
 * nests inside a surrounding <form>. One single-use CSRF token is bootstrapped
 * per page render and reused by whichever single action the user triggers -- a
 * click submits and reloads the page, so a second token is never needed.
 */
function csrf_post_link($page, array $params, $content, $confirm = null)
{
	static $bootstrapped = false;
	$out = '';
	if (!$bootstrapped) {
		$bootstrapped = true;
		$name = "CSRFGuard_".mt_rand(0, mt_getrandmax());
		$token = csrfguard_generate_token($name);
		$out .= "<script>\n"
			."window.cpCsrf = {name: ".json_encode($name).", token: ".json_encode($token)."};\n"
			."function cpPostAction(url, params) {\n"
			."  var f = document.createElement('form');\n"
			."  f.method = 'post'; f.action = url;\n"
			."  params.CSRFName = window.cpCsrf.name;\n"
			."  params.CSRFToken = window.cpCsrf.token;\n"
			."  Object.keys(params).forEach(function (k) {\n"
			."    var i = document.createElement('input');\n"
			."    i.type = 'hidden'; i.name = k; i.value = params[k];\n"
			."    f.appendChild(i);\n"
			."  });\n"
			."  document.body.appendChild(f); f.submit();\n"
			."  return false;\n"
			."}\n"
			."</script>\n";
	}
	$call = "return cpPostAction(".json_encode($page).", ".json_encode($params).");";
	$onclick = ($confirm !== null ? "if (!($confirm)) return false; " : "").$call;
	return $out.'<a href="#" onclick="'.htmlspecialchars($onclick, ENT_QUOTES).'">'.$content.'</a>';
}


// State-changing actions that are triggered over GET (delete links, 2FA reset,
// gateway enable/disable, reordering, ...). These links carry no per-form token,
// so they are accepted only when the request originates from this site.
function csrfguard_is_state_changing_get($action = null)
{
	if ($action === null)
		$action = $_REQUEST['action'] ?? '';
	return in_array($action, array(
		'delete', 'delete_widget', 'reset2FA', 'reset',
		'enablegw', 'disablegw', 'enablecar', 'disablecar', 'toggle',
		'up', 'down', 'clone', 'change_name', 'clean', 'flush', 'move',
		// still GET links on this branch (POST forms on master)
		'change_state', 'move_panels', 'import_widget_true', 'probegw',
	), true);
}

// True only when the request's Origin/Referer is this same site. A request that
// carries neither is treated as cross-site: a genuine same-site click sends a
// Referer.
function csrfguard_same_origin()
{
	$host = $_SERVER['HTTP_HOST'] ?? '';
	if ($host === '')
		return false;
	foreach (array('HTTP_ORIGIN', 'HTTP_REFERER') as $header) {
		if (empty($_SERVER[$header]))
			continue;
		$src = parse_url($_SERVER[$header], PHP_URL_HOST);
		if (!is_string($src) || $src === '')
			return false;
		$port = parse_url($_SERVER[$header], PHP_URL_PORT);
		if (!empty($port))
			$src .= ':' . $port;
		return strcasecmp($src, $host) === 0;
	}
	return false;
}

function csrfguard_validate($deny = true)
{
	if (isset($_POST['CSRFName']) and isset($_POST['CSRFToken']) ) {
		// Form submission: validate the single-use, per-form token.
		$name = $_POST['CSRFName'];
		$token = $_POST['CSRFToken'];
		$valid = csrfguard_validate_token($name, $token);
	} else if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
		// A POST with no token is never valid - this closes the old
		// count($_POST)==0 bypass that let an empty body skip the check.
		$valid = false;
	} else if (csrfguard_is_state_changing_get()) {
		// State change exposed over GET: no per-form token exists, so require
		// the request to be same-origin.
		$valid = csrfguard_same_origin();
	} else {
		// Plain navigation, listing or form-render request.
		$valid = true;
	}

	if ($valid == false && $deny == true) {
		//header("HTTP/1.1 401 Unauthorized");
		throw new ErrorException("401 Unauthorized");
		exit;
	}
	return $valid;
}


?>
