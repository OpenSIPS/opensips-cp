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

<form action="<?=$page_name?>" method="post">
<?php csrfguard_generate(); ?>
<table width="100%" cellspacing="2" cellpadding="2" border="0">
 <tr>
  <td align="center" class="mainTitle">Click a statistic to see its chart</td>
 </tr>
</table>

<table width="100%" class="ttable" cellspacing="2" cellpadding="2" border="0">
<?php 
$i = 0;

$settings = settings();
$sampling_time=$settings['sampling_time'];
$monitored_table=$settings['table_monitored'];
$stat_img="../../../images/share/chart.png";

foreach (get_stats_list($box_id) as $stat_details) {
	$group = false;
	if (substr($stat_details['name'], 0, 5) == "Group") {
		$stat = substr($stat_details['name'], 7);
		$group = true;
	}
	else
		$stat = $stat_details['name'];
	$from_time= $stat_details['from_time'];

	// grouping statistics does not start their sampling: point out the ones left out
	$not_collected = array();
	if ($group) {
		$group_stats = get_group_stats($settings['groups'][$stat]);
		foreach ($group_stats as list($name, $stat_box_id))
			if (!in_array($name, get_monitored_stats($stat_box_id)))
				$not_collected[] = htmlspecialchars($name.($stat_box_id != $box_id ? " (".get_box_name($stat_box_id).")" : ""));
	}

		?>
		<tr>
			<td class="searchRecord">
				<div id="stat_<?=$stat?>" class="Data"  onMouseOver="this.style.cursor='pointer'" onClick="document.location.href='<?=$page_name?>?stat_id=<?=$i?>'">
				<img src="<?=$stat_img?>"><b><?=$stat?></b> - <?=$group ? "group of ".count($group_stats)." statistics, monitored" : "monitored from ".$from_time?> every <?=$sampling_time?> minute(s)
				</div>
				<?php if (!empty($not_collected)) { ?>
				<div class="Data">Not collected yet: <b><?=implode(", ", $not_collected)?></b>. To chart them, tick each one in the <a href="rt_stats.php">Statistics</a> tab.</div>
				<?php } ?>
			</td>
		</tr>
		<?php
	
		if (isset($_SESSION["stat_open"][$i]) && $_SESSION["stat_open"][$i]=="yes") {
			?>
			<tr><td class="rowEven"><?php if (!$group) show_graph(str_replace(':', '', $stat), $stat,$box_id); else show_graphs("group".$i, $stat) ?></td></tr>
			<tr><td><img src="../../../images/share/spacer.gif"></td></tr>
			<?php
		}
	$i++;
}
?>
 </tr>
</table>
<br>
<?php
 if ((!$_read_only) && ($data_no!=0)) echo('<input type="submit" name="flush" value="Clear Statistics Logs" class="formButton">');
?>
</form>
