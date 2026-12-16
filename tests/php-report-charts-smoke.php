<?php
require __DIR__ . '/php-utm-filters-smoke.php';
function wp_timezone_string() { return 'Asia/Jakarta'; }
function number_format_i18n( $value ) { return number_format( $value ); }
$wpdb = new class {
    public $sql;
    public $rows = array();
    public function prepare( $query, ...$values ) {
        foreach ( $values as $value ) { $query = preg_replace( '/%s/', "'" . str_replace( "'", "''", $value ) . "'", $query, 1 ); }
        return $query;
    }
    public function get_results( $sql ) { $this->sql = $sql; return $this->rows; }
};
$filters = array( '2026-12-15', '2026-12-16', '', '' );
$wpdb->rows = array( (object) array( 'bucket' => '2026-12-16', 'organic' => '4', 'sessions' => '2', 'browsers' => '1' ) );
$data = utr_chart_data( 'wp_clicks', 'WHERE account_id = 2', $filters );
check( count( $data ) === 2 && $data['2026-12-15']['organic'] === 0, 'Missing zero interval' );
check( $data['2026-12-16']['sessions'] === 2 && $data['2026-12-16']['browsers'] === 1, 'Metrics lost' );
check( strpos( $wpdb->sql, '2026-12-14 17:00:00' ) !== false && strpos( $wpdb->sql, '2026-12-16 17:00:00' ) !== false, 'UTC boundaries wrong' );
check( strpos( $wpdb->sql, "NULLIF(visitor_id, '')" ) !== false && strpos( $wpdb->sql, 'COUNT(DISTINCT CASE' ) !== false, 'Unique counts missing' );
check( strpos( $wpdb->sql, 'WHERE account_id = 2' ) !== false, 'Account filter lost' );
$long = utr_chart_data( 'wp_clicks', 'WHERE 1=1', array( '2025-01-01', '2026-12-16' ) );
check( count( $long ) <= 90, 'Excessive chart intervals' );
ob_start(); utr_render_report_chart( 'WhatsApp Tracker', 'wp_clicks', 'WHERE 1=1', $filters, 'klik' ); $html = ob_get_clean();
check( strpos( $html, '<svg' ) !== false && strpos( $html, '<details>' ) !== false && strpos( $html, '2026-12-16' ) !== false, 'Chart or accessible table missing' );
check( substr_count( $html, 'class="utr-chart-value"' ) === 6, 'Each metric point must display a number' );
$wpdb->rows = array();
ob_start(); utr_render_report_chart( 'Traffic Web', 'wp_traffic', 'WHERE 1=1', $filters, 'pageview' ); $empty = ob_get_clean();
check( strpos( $empty, 'Belum ada data sesuai filter.' ) !== false, 'Empty state missing' );
echo "Report charts date/aggregation/render tests: PASS\n";
