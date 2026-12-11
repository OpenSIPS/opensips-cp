<?php
require_once(__DIR__."/../../../../system/dashboard/template/widget/widget.php");

class cdr_widget extends widget
{
	public $total_cdrs;

	function __construct($array) {
    if (isset($array['widget_refresh']) && $array['widget_refresh'] != '')
      $r = intval($array['widget_refresh']) * 1000;
    else
      $r = 60000; # one minute is the default
		parent::__construct($array['panel_id'], $array['widget_name'], 2, 3, $array['widget_name'], $r);
		$this->set_cdr_entries();
	}

	public static function get_name() {
		return "CDR widget";
	}

	function display_test() {
    echo ('
      <table style="table-layout: fixed;
        width: 90%; height:20px; margin: auto; margin-left: 10px; font-weight: bolder;" cellspacing="2" cellpadding="2" border="0">
      ');
    echo ('
      <tr><td class="rowEven" width="55%">Today: </td><td style="text-align: right;">'.$this->today_cdrs.'</td></tr>
      <tr><td class="rowEven">Yesterday: </td><td style="text-align: right;">'.$this->yesterday_cdrs.'</td></tr>
      <tr><td class="rowEven">Last 7 days: </td><td style="text-align: right;">'.$this->last_week_cdrs.'</td></tr>
      <tr><td class="rowEven">Prev 7 days: </td><td style="text-align: right;">'.$this->prev_week_cdrs.'</td></tr>
      <tr><td class="rowEven" width="40%">Total: </td><td style="text-align: right;">'.$this->total_cdrs.'</td></tr>');
    echo('</table>');
	}

	function echo_content() {
		$this->display_test();
	}

	function set_cdr_entries() {
		require(__DIR__."/../../lib/db_connect.php");
		$cdr_table = settings("cdrviewer")["cdr_table"];
		// the total row count is decorative here, but a full count(*) runs on
		// every widget refresh, inside the user's locked session, and takes
		// seconds to minutes on real CDR volumes (measured 20s on a 5M row
		// acc table, minutes under load). Take the total from the engine's
		// statistics instead; the four interval counts stay exact, their time
		// predicates keep them bounded to recent rows.
		if (db_driver($link) == "sqlite") {
			// no row estimate available in sqlite; tables are small there
    $sql = "select count(*) from ".$cdr_table. " union all ".
      "select count(*) from ".$cdr_table." where time > date('now','localtime') union all ".
      "select count(*) from ".$cdr_table." where time > date('now','localtime','-1 day') and time < datetime('now','localtime','-1 day') union all ".
      "select count(*) from ".$cdr_table." where time < datetime('now','localtime') and time > datetime('now','localtime','-7 days') union all ".
      "select count(*) from ".$cdr_table." where time < datetime('now','localtime','-7 days') and time > datetime('now','localtime','-14 days');";
    } else if (db_driver($link) == "pgsql") {
    $sql = "select greatest(max(c.reltuples)::bigint, 0) from pg_class c join pg_namespace n on n.oid = c.relnamespace where c.relname = '".$cdr_table."' and n.nspname = current_schema() union all ".
      "select count(*) from ".$cdr_table." where time > current_date union all ".
      "select count(*) from ".$cdr_table." where time > current_date - interval '1 day' and time < now() - interval '1 day' union all ".
      "select count(*) from ".$cdr_table." where time < now() and time > now() - interval '1 week' union all ".
      "select count(*) from ".$cdr_table." where time < now() - interval '1 week' and time > now() - interval '2 weeks';";
    } else {
    // MAX_EXECUTION_TIME caps the whole statement server-side (MySQL 5.7+;
    // other engines are handled above)
    $sql = "select /*+ MAX_EXECUTION_TIME(30000) */ coalesce((select table_rows from information_schema.tables where table_schema = database() and table_name = '".$cdr_table."'), 0) union all ".
      "select count(*) from ".$cdr_table." where time > curdate() union all ".
      "select count(*) from ".$cdr_table." where time > curdate() - interval 1 day and time < now() - interval 1 day union all ".
      "select count(*) from ".$cdr_table." where time < NOW() and time > NOW() - interval 1 week union all ".
      "select count(*) from ".$cdr_table." where time < NOW() - interval 1 week and time > NOW() - interval 2 week;";
    }
		$stm = $link->prepare($sql);
		$stm->execute();
		// by position: pgsql names a count(*) column "count", mysql and sqlite "count(*)"
		$rows = $stm->fetchAll(PDO::FETCH_COLUMN);
		$this->total_cdrs = $rows[0];
		$this->today_cdrs = $rows[1];
		$this->yesterday_cdrs = $rows[2];
		$this->last_week_cdrs = $rows[3];
		$this->prev_week_cdrs = $rows[4];
	}

	public static function new_form($params = null) { 
		if (!$params['widget_name'])
			$params['widget_name'] = "CDR";
		form_generate_input_text("Name", "", "widget_name", null, $params['widget_name'], 20,null);
    form_generate_input_text("Refresh period", "Period (in seconds) when the widget should update", "widget_refresh", "y", $params['widget_refresh'], 20, '^([0-9]+)$');
	}

  static function get_description() {
    return "Shows the various CDR countings (from the acc table) on different time intervals (as history)";
  }

}
// vim:set sw=2 ts=2 et ft=php fdm=marker:
?>
