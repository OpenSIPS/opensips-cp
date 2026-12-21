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

if (isset($form_error)) {
                          echo(' <tr align="center">');
                          echo('  <td colspan="2" class="dataRecord"><div class="formError">'.$form_error.'</div></td>');
                          echo(' </tr>');
                         }
$id=$_GET['id'];
	
$sql = "select * from ".$table." where id=?";
$stm = $link->prepare($sql);
if ($stm === false) {
	die('Failed to issue query ['.$sql.'], error message : ' . print_r($link->errorInfo(), true));
}
$stm->execute( array($id) );
$resultset = $stm->fetchAll(PDO::FETCH_ASSOC);
$link=NULL;

$index_row=0;
?>

<form action="<?=$page_name?>?action=modify&id=<?=urlencode((string)$_GET['id'])?>" method="post">
<?php csrfguard_generate(); ?>
<table width="400" cellspacing="2" cellpadding="2" border="0">
 <tr>
 <td colspan="2" class="mainTitle" align="center">Edit Admin Information</td>
 </tr>
 
 <tr>
  <td class="dataRecord"><b>Username</b></td>
  <td class="dataRecord" width="275"><input type="text" name="listuname" value="<?=htmlspecialchars((string)$resultset[0]['username'], ENT_QUOTES)?>" maxlength="128" class="dataInput"></td>
 </tr>

 <tr>
  <td class="dataRecord"><b>First Name</b></td>
  <td class="dataRecord" width="275"><input type="text" name="listfname" value="<?=htmlspecialchars((string)$resultset[0]['first_name'], ENT_QUOTES)?>" maxlength="128" class="dataInput"></td>
  </tr>

 <tr>
  <td class="dataRecord"><b>Last Name</b></td>
  <td class="dataRecord" width="275"><input type="text" name="listlname" value="<?=htmlspecialchars((string)$resultset[0]['last_name'], ENT_QUOTES)?>" maxlength="128" class="dataInput"></td>
 </tr>
 
 <tr>
  <td class="dataRecord"><b>Password</b></td>
  <td class="dataRecord" width="275"><input type="password" name="listpasswd" value="<?=htmlspecialchars((string)$resultset[0]['password'], ENT_QUOTES)?>" maxlength="128" class="dataInput" autocomplete="off"></td>
 </tr>

 <tr>
  <td class="dataRecord"><b>Confirm Password</b></td>
  <td class="dataRecord" width="275"><input type="password" name="conf_passwd" value="<?=htmlspecialchars((string)$resultset[0]['password'], ENT_QUOTES)?>" maxlength="128" class="dataInput" autocomplete="off"></td>
 </tr>

 <tr>
  <td colspan="2" >
    <table cellspacing=20>
      <tr>
        <td class="dataRecord" align="right" width="50%"><input type="submit" name="save" value="Save" class="formButton"></td>
	<td class="dataRecord" align="left" width="50%"><?php print_back_input(); ?></td>
      </tr>
    </table>

 </tr>
</table>
</form>

