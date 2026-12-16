<?php
require __DIR__ . '/php-admin-smoke.php';
define( 'DAY_IN_SECONDS', 86400 );
function wp_timezone() { return new DateTimeZone( 'Asia/Jakarta' ); }
$wpdb = new class {
    public function prepare( $query, ...$values ) {
        foreach ( $values as $value ) {
            $query = preg_replace( '/%s/', "'" . str_replace( "'", "''", $value ) . "'", $query, 1 );
        }
        return $query;
    }
};
$_GET = array( 'from' => '2026-12-16', 'to' => '2026-12-16', 'source' => 'GADS', 'campaign' => 'Bimbel UI PTN', 'term' => "les ' UI", 'medium' => 'cpc', 'content' => 'ad & 1' );
$filters = utr_filters();
$args = utr_filter_args( $filters );
check( $args['campaign'] === 'Bimbel UI PTN' && $args['term'] === "les ' UI", 'Campaign/term lost' );
$where = utr_where( $filters );
check( strpos( $where, "utm_campaign = 'Bimbel UI PTN'" ) !== false, 'Campaign not filtered' );
check( strpos( $where, "utm_term = 'les '' UI'" ) !== false, 'Term not prepared' );
check( strpos( $where, '2026-12-15 17:00:00' ) !== false, 'Jakarta date boundary changed' );
foreach ( array( 'source', 'campaign', 'term', 'medium', 'content' ) as $parameter ) {
    $url = add_query_arg( array_merge( $args, array( $parameter => 'nilai & baru', 'paged' => false ) ), 'https://example.com/' );
    parse_str( parse_url( $url, PHP_URL_QUERY ), $parsed );
    check( $parsed[$parameter] === 'nilai & baru' && $parsed['from'] === '2026-12-16', 'Drilldown lost value/date' );
}
$_GET['campaign'] = array( 'bad' );
check( utr_filters()[4] === '', 'Array filter accepted' );
check( strpos( utr_where( array_slice( $filters, 0, 4 ) ), 'utm_campaign' ) === false, 'Legacy filters broken' );
echo "UTM drilldown filter tests: PASS\n";
