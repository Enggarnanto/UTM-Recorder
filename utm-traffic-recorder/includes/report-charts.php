<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

function utr_chart_data( $table, $where, $filters ) {
	global $wpdb;
	$start = new DateTimeImmutable( $filters[0], wp_timezone() );
	$end = ( new DateTimeImmutable( $filters[1], wp_timezone() ) )->modify( '+1 day' );
	$days = (int) $start->diff( $end )->days;
	$step = max( 1, (int) ceil( $days / 90 ) );
	$buckets = array();
	$cases = array();
	$utc = new DateTimeZone( 'UTC' );
	for ( $date = $start; $date < $end; $date = $next ) {
		$next = min( $date->modify( '+' . $step . ' days' ), $end );
		$key = $date->format( 'Y-m-d' );
		$buckets[ $key ] = array( 'label' => $step > 1 ? $key . ' - ' . $next->modify( '-1 day' )->format( 'Y-m-d' ) : $key, 'organic' => 0, 'sessions' => 0, 'browsers' => 0 );
		$cases[] = $wpdb->prepare( 'WHEN occurred_at >= %s AND occurred_at < %s THEN %s', $date->setTimezone( $utc )->format( 'Y-m-d H:i:s' ), $next->setTimezone( $utc )->format( 'Y-m-d H:i:s' ), $key );
	}
	$tagged = "(utm_source <> '' OR utm_medium <> '' OR utm_campaign <> '' OR utm_term <> '' OR utm_content <> '' OR utm_match_type <> '')";
	$bucket_sql = 'CASE ' . implode( ' ', $cases ) . ' END';
	$rows = $wpdb->get_results( "SELECT {$bucket_sql} AS bucket, SUM(CASE WHEN NOT {$tagged} THEN 1 ELSE 0 END) AS organic, COUNT(DISTINCT CASE WHEN {$tagged} THEN NULLIF(session_id, '') END) AS sessions, COUNT(DISTINCT CASE WHEN {$tagged} THEN NULLIF(visitor_id, '') END) AS browsers FROM {$table} {$where} GROUP BY bucket ORDER BY bucket" );
	foreach ( (array) $rows as $row ) {
		if ( isset( $buckets[ $row->bucket ] ) ) {
			foreach ( array( 'organic', 'sessions', 'browsers' ) as $metric ) { $buckets[ $row->bucket ][ $metric ] = (int) $row->$metric; }
		}
	}
	return $buckets;
}

function utr_render_report_chart( $title, $table, $where, $filters, $unit ) {
	$data = utr_chart_data( $table, $where, $filters );
	$metrics = array( 'organic' => 'Tanpa UTM (' . $unit . ')', 'sessions' => 'UTM: sesi unik', 'browsers' => 'UTM: browser unik' );
	$colors = array( 'organic' => '#526276', 'sessions' => '#1d4ed8', 'browsers' => '#087f5b' );
	$max = 1;
	foreach ( $data as $row ) { foreach ( $metrics as $key => $label ) { $max = max( $max, $row[ $key ] ); } }
	$id = 'utr-chart-' . ( 'klik' === $unit ? 'wa' : 'traffic' );
	?>
	<section class="utr-panel utr-report-chart" aria-labelledby="<?php echo esc_attr( $id ); ?>">
		<h2 id="<?php echo esc_attr( $id ); ?>"><?php echo esc_html( $title ); ?></h2>
		<p><?php echo esc_html( $filters[0] . ' sampai ' . $filters[1] . ' · ' . wp_timezone_string() ); ?>. Mengikuti filter halaman.</p>
		<p>Tanpa UTM mencakup direct, referral, dan sumber lain tanpa parameter UTM. Sesi dan browser dihitung unik per interval, sehingga jumlah antarinterval bukan total unik periode.</p>
		<fieldset class="utr-chart-options"><legend>Tampilkan grafik</legend><div class="utr-chart-legend"><?php foreach ( $metrics as $key => $label ) : ?><label><input type="checkbox" class="utr-chart-toggle" data-metric="<?php echo esc_attr( $key ); ?>" checked><span style="background:<?php echo esc_attr( $colors[ $key ] ); ?>"></span><?php echo esc_html( $label ); ?></label><?php endforeach; ?></div></fieldset>
		<p class="utr-chart-selection-empty" role="status" hidden>Pilih minimal satu metrik untuk menampilkan grafik.</p>
		<div class="utr-chart-scroll" tabindex="0" role="region" aria-label="<?php echo esc_attr( 'Grafik ' . $title ); ?>">
		<svg class="utr-report-svg" viewBox="0 0 960 260" role="img" aria-label="<?php echo esc_attr( $title . '. Angka lengkap tersedia pada tabel di bawah grafik.' ); ?>">
		<?php for ( $tick = 0; $tick <= 4; ++$tick ) : $y = 215 - $tick * 47.5; ?>
			<line x1="50" y1="<?php echo esc_attr( $y ); ?>" x2="935" y2="<?php echo esc_attr( $y ); ?>" stroke="#d9e1ec"/><text x="42" y="<?php echo esc_attr( $y + 4 ); ?>" text-anchor="end" font-size="12"><?php echo esc_html( round( $max * $tick / 4, 1 ) ); ?></text>
		<?php endfor; ?>
		<?php foreach ( $metrics as $key => $label ) : $points = array(); $index = 0; ?>
			<g data-chart-series="<?php echo esc_attr( $key ); ?>">
			<?php foreach ( $data as $row ) : $x = 65 + $index * 855 / max( 1, count( $data ) - 1 ); $y = 215 - 190 * $row[ $key ] / $max; $points[] = $x . ',' . $y; ?>
			<circle cx="<?php echo esc_attr( $x ); ?>" cy="<?php echo esc_attr( $y ); ?>" r="3" fill="<?php echo esc_attr( $colors[ $key ] ); ?>"><title><?php echo esc_html( $row['label'] . ' | ' . $label . ': ' . $row[ $key ] ); ?></title></circle>
			<text class="utr-chart-value" x="<?php echo esc_attr( $x ); ?>" y="<?php echo esc_attr( $y + ( 'sessions' === $key ? 16 : ( 'browsers' === $key ? 30 : -9 ) ) ); ?>" text-anchor="middle" fill="<?php echo esc_attr( $colors[ $key ] ); ?>"><?php echo esc_html( number_format_i18n( $row[ $key ] ) ); ?></text>
			<?php ++$index; endforeach; ?>
			<polyline points="<?php echo esc_attr( implode( ' ', $points ) ); ?>" fill="none" stroke="<?php echo esc_attr( $colors[ $key ] ); ?>" stroke-width="2" <?php if ( 'browsers' === $key ) : ?>stroke-dasharray="5 4"<?php endif; ?>/>
			</g>
		<?php endforeach; ?>
		<?php $index = 0; foreach ( $data as $row ) : if ( 0 === $index % max( 1, (int) ceil( count( $data ) / 6 ) ) || $index === count( $data ) - 1 ) : ?>
		<text x="<?php echo esc_attr( 65 + $index * 855 / max( 1, count( $data ) - 1 ) ); ?>" y="245" text-anchor="middle" font-size="11"><?php echo esc_html( substr( $row['label'], 0, 10 ) ); ?></text>
		<?php endif; ++$index; endforeach; ?>
		</svg></div>
		<?php if ( 1 === $max && ! array_filter( $data, function ( $row ) { return $row['organic'] || $row['sessions'] || $row['browsers']; } ) ) : ?><p>Belum ada data sesuai filter.</p><?php endif; ?>
		<details><summary>Lihat angka per interval</summary><div class="utr-chart-scroll"><table class="widefat striped"><thead><tr><th>Interval</th><?php foreach ( $metrics as $label ) : ?><th><?php echo esc_html( $label ); ?></th><?php endforeach; ?></tr></thead><tbody><?php foreach ( $data as $row ) : ?><tr><td><?php echo esc_html( $row['label'] ); ?></td><?php foreach ( $metrics as $key => $label ) : ?><td><?php echo esc_html( number_format_i18n( $row[ $key ] ) ); ?></td><?php endforeach; ?></tr><?php endforeach; ?></tbody></table></div></details>
	</section>
	<?php
}
