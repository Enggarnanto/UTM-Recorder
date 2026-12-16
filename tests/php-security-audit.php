<?php
require __DIR__ . '/php-admin-smoke.php';
class WP_REST_Request {
    private $params;
    public function __construct( $params ) { $this->params = $params; }
    public function get_header( $key ) { return ''; }
    public function get_param( $key ) { return $this->params[$key] ?? null; }
}
class WP_REST_Response {
    public $status;
    public function __construct( $body, $status ) { $this->status = $status; }
}
class WP_Error { public function __construct( ...$args ) {} }
function home_url( $path = '' ) { return 'https://example.com' . $path; }
function current_time( $type, $gmt = false ) { return '2026-12-16 01:00:00'; }
$wpdb = new class {
    public $prefix = 'wp_';
    public $inserts = array();
    public function insert( $table, $row ) { $this->inserts[] = array( $table, $row ); return 1; }
};
$params = array( 'visitor_id' => 'aaaaaaaa-aaaa-4aaa-8aaa-aaaaaaaaaaaa', 'session_id' => 'bbbbbbbb-bbbb-4bbb-8bbb-bbbbbbbbbbbb', 'page_path' => '/', 'landing_path' => '/', 'utm_source' => 'spoofed-campaign', 'phone' => '628123456789', 'link_type' => 'shortcode' );
$options['utr_recorded_utm_fields'] = utr_all_utm_fields();
foreach ( array( 'utr_record_hit', 'utr_wa_record_click' ) as $callback ) {
    $before = count( $wpdb->inserts );
    for ( $i = 0; $i < 3; ++$i ) {
        $response = $callback( new WP_REST_Request( $params ) );
        check( $response instanceof WP_REST_Response && 201 === $response->status, 'Unexpected rejection' );
    }
    check( count( $wpdb->inserts ) - $before === 3, 'Probe did not reproduce repeated inserts' );
    echo $callback . ": confirmed 3 identical unauthenticated requests without Origin/Referer create 3 records (mock database only)\n";
}
