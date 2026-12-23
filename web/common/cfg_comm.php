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



// the group, the name and the optional title of a tool, as set in
// config/modules.inc.php; the tool being shown if none is given
function get_tool_names($tool = null) {
	if ($tool == null)
		$tool = $_SESSION['current_tool'];
	require(__DIR__."/../../config/modules.inc.php");
	if (isset($config_admin_modules[$tool]))
		return array("Admin", $config_admin_modules[$tool]['name'], $config_admin_modules[$tool]['title'] ?? null);
	foreach ($config_modules as $group_attr)
		if (isset($group_attr['modules'][$tool]))
			return array($group_attr['name'], $group_attr['modules'][$tool]['name'], $group_attr['modules'][$tool]['title'] ?? null);
	return array("", $tool, null);
}

function get_tool_name($tool = null) {
	return get_tool_names($tool)[1];
}

// the title of a tool's pages: group / tool / permission; a group named as its
// tool (like Dashboard) is not repeated. The tool goes by its title in the config,
// else by $custom_name, else by its name in the config
function print_tool_title($tool = null, $show_permission = true, $custom_name = null) {
	list($group, $name, $title) = get_tool_names($tool);
	$parts = array_unique(array_filter(array($group, $title ?: ($custom_name ?: $name))));
	if ($show_permission)
		$parts[] = $_SESSION['permission'];
	print implode(" / ", $parts);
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
	if (settings()->params() && ($_SESSION['permission'] ?? '') == 'Admin') {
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

// a tool's settings (config/tools/<path>/settings.inc.php), read from the tools_config
// table on first use and kept for the rest of the request: a box's own value wins over
// the tool-wide one, which wins over the settings.inc.php default
class ToolSettings implements ArrayAccess {
	private static $link = null;
	private $tool;
	private $params = null;
	private $values = array();	// box id ('' for the tool-wide rows) => param => value

	function __construct($tool) {
		$this->tool = $tool;
	}

	function params() {
		if (is_null($this->params)) {
			// a tool's settings.inc.php returns its definitions; $config must exist
			// for older ones, which fill it in
			global $config;
			if (!isset($config))
				$config = new stdClass();
			$file = __DIR__."/../../config/tools/".get_tool_path($this->tool)."/settings.inc.php";
			$params = ($this->tool && file_exists($file)) ? require($file) : null;
			if (!is_array($params)) {
				// backwards compatibility with settings.inc.php files that fill in $config-><tool>
				$tool = $this->tool;
				$params = isset($config->$tool) ? $config->$tool : array();
			}
			$this->params = $params;
		}
		return $this->params;
	}

	function get($param, $box_id = null) {
		foreach (array_unique(array((string)$box_id, '')) as $box) {
			if (!isset($this->values[$box]))
				$this->values[$box] = $this->load($box);
			if (isset($this->values[$box][$param]))
				return $this->values[$box][$param];
		}
		$params = $this->params();
		if (!isset($params[$param])) {
			// most likely a typo: settings.inc.php does not define it
			error_log("opensips-cp: unknown setting '".$param."' of tool '".$this->tool."'");
			return null;
		}
		if ($params[$param]['type'] != "title")
			return $params[$param]['default'];
		return null;
	}

	// $settings['param'] reads the same value as get('param'); settings are read-only
	#[\ReturnTypeWillChange]
	function offsetGet($param) {
		return $this->get($param);
	}

	#[\ReturnTypeWillChange]
	function offsetExists($param) {
		return array_key_exists($param, $this->params()) && !is_null($this->get($param));
	}

	#[\ReturnTypeWillChange]
	function offsetSet($param, $value) {
		throw new LogicException("tool settings are read-only");
	}

	#[\ReturnTypeWillChange]
	function offsetUnset($param) {
		throw new LogicException("tool settings are read-only");
	}

	private function load($box) {
		global $config;
		if (is_null(self::$link)) {
			require(__DIR__."/../tools/admin/tools_config/lib/db_connect.php");
			require(__DIR__."/../../config/tools/admin/tools_config/local.inc.php");
			self::$link = $link;
		}
		$sql = 'select param, value from '.$config->table_tools_config.' where module=? and ';
		if ($box == '') {
			$sql .= '(box_id IS NULL OR box_id=\'\')';
			$vals = array($this->tool);
		} else {
			$sql .= 'box_id=?';
			$vals = array($this->tool, $box);
		}
		$stm = self::$link->prepare($sql);
		if ($stm === false || $stm->execute($vals) === false)
			die('Failed to issue query ['.$sql.'], error message : ' .
				print_r(($stm === false ? self::$link : $stm)->errorInfo(), true));
		$params = $this->params();
		$values = array();
		foreach ($stm->fetchAll(PDO::FETCH_ASSOC) as $row) {
			if (isset($params[$row['param']]) && $params[$row['param']]['type'] == "json")
				$values[$row['param']] = json_decode($row['value'], true);
			else
				$values[$row['param']] = $row['value'];
		}
		return $values;
	}
}

// the settings of $tool, or of the current tool
function settings($tool = null) {
	static $tools = array();
	if (is_null($tool))
		$tool = isset($_SESSION['current_tool']) ? $_SESSION['current_tool'] : null;
	if (!isset($tools[$tool]))
		$tools[$tool] = new ToolSettings($tool);
	return $tools[$tool];
}

// backwards compatibility with tools that read their settings the old way
function get_settings_value($param, $box_id = null) {
	return settings()->get($param, $box_id);
}

function get_settings_value_from_tool($param, $tool, $box_id = null) {
	return settings($tool)->get($param, $box_id);
}

function get_boxes_params() {
	require(__DIR__."/../../config/tools/admin/boxes_config/settings.inc.php");
	return $config->boxes;
}

function get_system_params() {
	require(__DIR__."/../../config/tools/admin/boxes_config/settings.inc.php");
	return $config->systems;
}

function load_panels() {
	require("".__DIR__."/../tools/system/dashboard/lib/db_connect.php");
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

// $follows_default: whether the tool goes by the default profile, see db_follows_default()
function get_db_configs($follows_default = true) {
	// "Default config" first: a select whose stored profile was deleted shows the
	// first option, and the default is also what the connection falls back to
	if ($follows_default && ($id = ($_SESSION['db_config_default'] ?? 0)) && isset($_SESSION['db_config'][$id]))
		$configs = array("Default config (".htmlspecialchars($_SESSION['db_config'][$id]['config_name']).")" => 0,
			"Panel database" => DB_CONFIG_PANEL);
	else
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
	if (!isset($_SESSION['db_config']) || !isset($_SESSION['db_config_default'])) {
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
		$id = count($resultset) > 0 ? settings("db_config")["default_profile"] : 0;
		$_SESSION['db_config_default'] = isset($_SESSION['db_config'][$id]) ? $id : 0;
	}
}

// the id of the DB Config profile used by the tools without a database of their own,
// 0 when they use config/db.inc.php's
function get_default_db_config() {
	if (!isset($_SESSION['db_config_default']))
		load_db_config();
	return $_SESSION['db_config_default'];
}

// kept as a setting of the db_config tool; no row stands for config/db.inc.php
function set_default_db_config($id) {
	global $config;
	require(__DIR__."/../tools/admin/tools_config/lib/db_connect.php");
	require(__DIR__."/../../config/tools/admin/tools_config/local.inc.php");
	$queries = array("DELETE FROM ".$config->table_tools_config." WHERE module='db_config' AND param='default_profile'" => array());
	if ($id)
		$queries["INSERT INTO ".$config->table_tools_config." (module, param, value) VALUES ('db_config', 'default_profile', ?)"] = array($id);
	foreach ($queries as $sql => $vals) {
		$stm = $link->prepare($sql);
		if ($stm === false || $stm->execute($vals) === false)
			die('Failed to issue query ['.$sql.'], error message : ' . print_r($link->errorInfo(), true));
	}
	$_SESSION['db_config_default'] = $id;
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

// State-changing actions still reachable over GET. With the tool links now
// posting through csrf_post_link(), this stays as defense in depth: any such
// action that is still requested over GET is accepted only when the request
// originates from this site.
function csrfguard_is_state_changing_get($action = null)
{
	if ($action === null)
		$action = $_REQUEST['action'] ?? '';
	return in_array($action, array(
		'delete', 'delete_widget', 'reset2FA', 'reset',
		'enablegw', 'disablegw', 'enablecar', 'disablecar', 'toggle',
		'up', 'down', 'clone', 'change_name', 'clean', 'flush', 'move',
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
