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

require_once("../../../common/cfg_comm.php");
require("../../../../config/db.inc.php");
require("template/header.php");
require("../../../../config/tools/admin/db_config/db.inc.php");
require("../../../../config/tools/admin/db_config/settings.inc.php");
include("lib/db_connect.php");
require("../../../../config/globals.php");

csrfguard_validate();

$table=$config->table_db_config; 
$current_page="current_page_db_config";
load_db_config();

if (isset($_POST['action'])) $action=$_POST['action'];
else if (isset($_GET['action'])) $action=$_GET['action'];
else $action="";

if (isset($_GET['page'])) $_SESSION[$current_page]=$_GET['page'];
else if (!isset($_SESSION[$current_page])) $_SESSION[$current_page]=1;

if ($action=="modify_params")
{ 
	if(!$_SESSION['read_only']){
		$config_name = $_POST['config_name'];
		$db_host = $_POST['db_host'];
		$db_name = $_POST['db_name'];
		$db_port = $_POST['db_port'];
		$db_pass = $_POST['db_pass'];
		$db_user = $_POST['db_user'];
		$db_driver = db_config_driver($_POST['db_driver']);

		$id = $_GET['db_id'];
		$sql = "UPDATE ".$table." SET config_name=?, db_host=?, db_pass=?,
		 db_user=?, db_name=?, db_port=?, db_driver=? WHERE id=?";
		$stm = $link->prepare($sql);

		if ($stm === false) {
		die('Failed to issue query ['.$sql.'], error message : ' . print_r($link->errorInfo(), true));
		}
		if ($stm->execute(array($config_name, $db_host, $db_pass, $db_user, $db_name, $db_port, $db_driver, $id)) == false) {
			$errors= "Updating record in DB failed: ".print_r($stm->errorInfo(), true); 
		}    else {
			$info="Configuration was modified";
		}
		unset($_SESSION['db_config']);
		load_db_config();
	}   else {
   		$errors= "User with Read-Only Rights";
   	} 
	//header('Location: ../../'.$_SESSION['current_group'].'/'.$_SESSION['current_tool'].'/index.php');
}

if ($action=="edit_db")
{
	$id = $_GET['db_id'];
 require("template/".$page_id.".edit_db.php");
	require("template/footer.php");
	exit();
}

if ($action=="delete")
{
	if(!$_SESSION['read_only']){

		$id = $_POST['db_id'];

		$sql = "DELETE FROM ".$table." WHERE id=?";
      		$stm = $link->prepare($sql);
		if ($stm === false) {
			die('Failed to issue query ['.$sql.'], error message : ' . print_r($link->errorInfo(), true));
		}
		$stm->execute( array($id) );
		if (settings("db_config")["default_profile"] == $id)
			set_default_db_config(0);
		unset($_SESSION['db_config']);
		load_db_config();
	}else{

		$errors= "User with Read-Only Rights";
	}
}

// only as a tokenized POST: in a plain link it would come without an id
if ($action=="set_default" && isset($_POST['db_id']))
{
	if(!$_SESSION['read_only']){
		$id = (int)$_POST['db_id'];
		unset($_SESSION['db_config']);
		load_db_config();
		$error = $id ? db_config_test($_SESSION['db_config'][$id] ?? null) : null;
		if (is_null($error))
			set_default_db_config($id);
		else
			$errors = "The tools were not switched to this configuration: ".htmlspecialchars($error);
	}else{
		$errors= "User with Read-Only Rights";
	}
}

if ($action == "details") {
	
	$id = $_GET['db_id'];
	require("template/".$page_id.".details.php");
	require("template/footer.php");
	exit();
}

if ($action=="add")
{
	if(!$_SESSION['read_only'])
	{
									require("template/".$page_id.".add.php");
									require("template/footer.php");
									exit();
	}else {
									$errors= "User with Read-Only Rights";
	}
}

if ($action == "add_verify") { 
	if(!$_SESSION['read_only']){
		$config_name = $_POST['config_name'];
		$db_host = $_POST['db_host'];
		$db_name = $_POST['db_name'];
		$db_port = $_POST['db_port'];
		$db_pass = $_POST['db_pass'];
		$db_user = $_POST['db_user'];
		$db_driver = db_config_driver($_POST['db_driver']);
	
		$sql = 'INSERT INTO '.$table.' (config_name, db_host, db_name,
		db_port, db_pass, db_user, db_driver) VALUES (?,?,?,?,?,?,?)';
				$stm = $link->prepare($sql);
		if ($stm === false) {
			die('Failed to issue query ['.$sql.'], error message : ' . print_r($link->errorInfo(), true));
		}
		$form_valid = true;
		if ($stm->execute(array($config_name, $db_host, $db_name, $db_port, $db_pass, $db_user, $db_driver)) == false) {
			$errors= "Inserting record into DB failed: ".print_r($stm->errorInfo(), true);
			$form_valid=false;
		} 
		unset ($_SESSION['db_config']);
		load_db_config();
	
		if ($form_valid) {
		  print "New configuration added!";
		  $action="add";
		}
   } else {
	   $errors= "User with Read-Only Rights";
	  }
}

require("template/".$page_id.".main.php");
if(isset($errors)) echo($errors);
require("template/footer.php");
exit();

?>
