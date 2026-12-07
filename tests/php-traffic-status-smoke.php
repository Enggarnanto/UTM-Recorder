<?php
require __DIR__ . '/php-admin-smoke.php';
define( 'DAY_IN_SECONDS', 86400 );
function wp_timezone() { return new DateTimeZone('Asia/Jakarta'); }
function wp_timezone_string() { return 'Asia/Jakarta'; }
function wp_nonce_url($url, $action) { return $url; }
function wp_nonce_field($action) {}
function checked($value) { if ($value) echo 'checked'; }
function number_format_i18n($value) { return number_format($value); }

class TrafficStatusDb {
    public $prefix = 'fixture_';
    public $rows = array();
    public $clicks = array();
    public $lookups = 0;
    public $queries = array();
    public function prepare($query, ...$args) {
        if (count($args) === 1 && is_array($args[0])) $args = $args[0];
        foreach ($args as $arg) {
            $query = preg_replace('/%[sd]/', "'" . str_replace("'", "''", (string)$arg) . "'", $query, 1);
        }
        return $query;
    }
    public function get_col($query) {
        ++$this->lookups;
        $this->queries[] = $query;
        check(str_starts_with($query, 'SELECT DISTINCT session_id FROM fixture_utm_traffic_wa_clicks WHERE session_id IN ('), 'Wrong lookup table or query');
        check(!str_contains($query, 'occurred_at'), 'Lead status must include clicks outside the pageview date filter');
        preg_match_all("/'([^']*)'/", $query, $matches);
        return array_values(array_unique(array_intersect($this->clicks, $matches[1])));
    }
    public function get_var($query) { return count($this->rows); }
    public function get_results($query) { return str_starts_with($query, 'SELECT * ') ? $this->rows : array(); }
}
$wpdb = new TrafficStatusDb();
$lead = 'aaaaaaaa-aaaa-4aaa-8aaa-aaaaaaaaaaaa';
$traffic = 'aaaaaaaa-bbbb-4bbb-8bbb-bbbbbbbbbbbb';
$other = 'cccccccc-cccc-4ccc-8ccc-cccccccccccc';
$wpdb->clicks = array($lead, $lead, $other, '');
check(utr_lead_session_ids(array()) === array() && $wpdb->lookups === 0, 'Empty page should not query clicks');
check(utr_lead_session_ids(array((object)array('session_id'=>''))) === array() && $wpdb->lookups === 0, 'Empty session cannot be a lead');
$wpdb->rows = array_map(function($id) {
    return (object)array('session_id'=>$id, 'visitor_id'=>'dddddddd-dddd-4ddd-8ddd-dddddddddddd', 'occurred_at'=>'2026-12-07 03:00:00', 'page_path'=>'/program/', 'landing_path'=>'/', 'utm_source'=>'google', 'utm_medium'=>'cpc', 'utm_campaign'=>'promo', 'utm_term'=>'', 'utm_content'=>'', 'utm_match_type'=>'', 'referrer_url'=>'', 'referrer_host'=>'');
}, array($lead, $lead, $traffic, ''));
check(utr_lead_session_ids($wpdb->rows) === array($lead), 'Full session IDs must match; duplicate clicks must not duplicate results');
check(substr_count($wpdb->queries[0], $lead) === 1, 'Duplicate pageviews should share one lookup');
$_GET = array('from'=>'2026-12-07', 'to'=>'2026-12-07');
ob_start(); utr_render_utm_manager(); $html = ob_get_clean();
check($wpdb->lookups === 2, 'Rendering should issue one click lookup for the entire page');
check(str_contains($html, '<th scope="col">Keterangan</th>'), 'Status column missing');
preg_match_all('/<td data-label="Keterangan">(.*?)<\/td>/s', $html, $cells);
check(count($cells[1]) === 4, 'Every pageview needs a status');
check(array_map('strip_tags', $cells[1]) === array('Leads','Leads','Traffic','Traffic'), 'Rendered statuses do not match full session IDs');
check(!preg_match('/<(input|select|button)\b/i', implode('', $cells[1])), 'Status must not be editable');
$wpdb->clicks = array();
ob_start(); utr_render_utm_manager(); $after = ob_get_clean();
check(substr_count($after, '>Traffic</span>') === 4, 'Status should update when matching click history no longer exists');
if (isset($argv[1])) file_put_contents($argv[1], $html);
echo "Traffic Web session matching, batch lookup and read-only status rendering: PASS\n";
