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
		// the decorative total: an exact count(*) is seconds-long on a real
		// CDR table (measured ~20s on 5M rows on a busy shared server), so it
		// is cached across requests: the cache key covers the effective
		// database (DSN) and table, the value is TTL-gated, and the refresh
		// is single-flight — concurrent ticks share one full scan and show
		// the previous total (or "Unavailable" on a cold cache) meanwhile;
		// the four interval counts stay exact per refresh
		$total_ttl = 300;
		$table = preg_replace('/[^A-Za-z0-9_]/', '', (string)$cdr_table);
		$cache_file = sys_get_temp_dir()."/cdr_total_cache_".md5(db_dsn(db_effective_config(db_tool_settings("cdrviewer")))."|".$table).".json";
		$cached_total = null;   // fresh value (within TTL)
		$stale_total = null;    // expired value, shown while another worker refreshes
		$raw = @file_get_contents($cache_file);
		if ($raw !== false) {
			$c = json_decode($raw, true);
			if (is_array($c) && isset($c["ts"], $c["total"])) {
				if (time() - (int)$c["ts"] < $total_ttl)
					$cached_total = (int)$c["total"];
				else
					$stale_total = (int)$c["total"];
			}
		}
		$lock_fp = null;
		$can_scan = true;                 // exact scan allowed on this request
		if ($cached_total === null) {
			// a fresh cached value needs no lock and no scan
			$lock_fp = @fopen($cache_file.".lock", "c");
			if ($lock_fp === false) {
				// cannot open the lock file (permissions, open_basedir, ...):
				// scan without single-flight rather than never refreshing
			} elseif (flock($lock_fp, LOCK_EX | LOCK_NB)) {
				// double-check under the lock: another worker may have published
				// a fresh total between our read and the lock
				$raw = @file_get_contents($cache_file);
				if ($raw !== false) {
					$c = json_decode($raw, true);
					if (is_array($c) && isset($c["ts"], $c["total"]) && time() - (int)$c["ts"] < $total_ttl) {
						$cached_total = (int)$c["total"];
						$stale_total = null;
					}
				}
			} else {
				// foreign lock: another worker is refreshing right now
				fclose($lock_fp);
				$lock_fp = null;
				$can_scan = false;
			}
		}
		$driver = db_driver($link);
		// the total branch returns exactly one row on every path: the literal
		// carries no FROM (a FROM on a literal returns one row per table row),
		// the exact count is an aggregate over the table; MAX_EXECUTION_TIME
		// caps the statement server-side on mysql (5.7+)
		if ($driver == "sqlite") {
			// no heavy tables in sqlite deployments: keep everything exact
			$sql = "select count(*) from ".$cdr_table. " union all ".
      "select count(*) from ".$cdr_table." where time > date('now','localtime') union all ".
      "select count(*) from ".$cdr_table." where time > date('now','localtime','-1 day') and time < datetime('now','localtime','-1 day') union all ".
      "select count(*) from ".$cdr_table." where time < datetime('now','localtime') and time > datetime('now','localtime','-7 days') union all ".
      "select count(*) from ".$cdr_table." where time < datetime('now','localtime','-7 days') and time > datetime('now','localtime','-14 days');";
		} else {
			if ($cached_total !== null)
				$total_branch = "select ".(int)$cached_total;
			elseif (!$can_scan)
				// NULL: a text literal here would break the UNION type on
				// PostgreSQL (bigint column, 22P02); NULL survives on all
				// engines and the consumer renders it as "Unavailable"
				$total_branch = "select ".($stale_total !== null ? (int)$stale_total : "null");
			elseif ($driver == "pgsql")
				$total_branch = "select count(*) from ".$cdr_table;
			else
				$total_branch = "select /*+ MAX_EXECUTION_TIME(30000) */ count(*) from ".$cdr_table;
			if ($driver == "pgsql") {
    $sql = $total_branch." union all ".
      "select count(*) from ".$cdr_table." where time > current_date union all ".
      "select count(*) from ".$cdr_table." where time > current_date - interval '1 day' and time < now() - interval '1 day' union all ".
      "select count(*) from ".$cdr_table." where time < now() and time > now() - interval '1 week' union all ".
      "select count(*) from ".$cdr_table." where time < now() - interval '1 week' and time > now() - interval '2 weeks';";
			} else {
    $sql = $total_branch." union all ".
      "select count(*) from ".$cdr_table." where time > curdate() union all ".
      "select count(*) from ".$cdr_table." where time > curdate() - interval 1 day and time < now() - interval 1 day union all ".
      "select count(*) from ".$cdr_table." where time < NOW() and time > NOW() - interval 1 week union all ".
      "select count(*) from ".$cdr_table." where time < NOW() - interval 1 week and time > NOW() - interval 2 week;";
			}
		}
		$stm = $link->prepare($sql);
		$stm->execute();
		// by position: pgsql names a count(*) column "count", mysql and sqlite "count(*)"
		$rows = $stm->fetchAll(PDO::FETCH_COLUMN);
		// best-effort cache of the exact total for the following refreshes
		// (tmp + rename: readers without the lock never see a torn file)
		if ($driver != "sqlite" && $cached_total === null && $can_scan && $rows[0] !== null)
			@file_put_contents($cache_file.".tmp", json_encode(array("ts" => time(), "total" => (int)$rows[0])), LOCK_EX)
			and @rename($cache_file.".tmp", $cache_file);
		// release the per-key lock only after the fresh value is published
		if ($lock_fp) { flock($lock_fp, LOCK_UN); fclose($lock_fp); }
		// NULL total_approx = cold cache while another worker refreshes
		$this->total_cdrs = $rows[0] === null ? "Unavailable" : $rows[0];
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
