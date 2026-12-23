<?php
defined( 'ABSPATH' ) || exit;

/* تقييم مقال أو تصنيف: قيمة من 1 إلى 5 فقط، وصوت واحد لكل زائر يمكنه تعديله. */
yc_ajax_guard( 'rate', 20, 10 * MINUTE_IN_SECONDS );

$id     = isset( $_POST['id'] ) ? absint( $_POST['id'] ) : 0;
$value  = isset( $_POST['RateValue'] ) ? (int) $_POST['RateValue'] : 0;
$object = ( isset( $_POST['Type'] ) && $_POST['Type'] === 'taxonomy' ) ? 'term' : 'post';

if ( $value < 1 || $value > 5 || ! $id ) {
	yc_ajax_reject( 'قيمة التقييم غير صحيحة.', 400 );
}
if ( $object === 'term' ) {
	$term = get_term( $id );
	if ( ! $term || is_wp_error( $term ) || ! is_taxonomy_viewable( $term->taxonomy ) ) {
		yc_ajax_reject( 'العنصر غير موجود.', 404 );
	}
} elseif ( ! is_post_publicly_viewable( $id ) ) {
	yc_ajax_reject( 'العنصر غير موجود.', 404 );
}

$total = (int) get_metadata( $object, $id, 'RatingValue_v1', true );
$count = (int) get_metadata( $object, $id, 'RateUserCount_v1', true );
$saved = get_metadata( $object, $id, 'RateUsersData_v1', true );
$data  = array();
for ( $i = 1; $i <= 5; $i++ ) {
	$data[ $i ] = isset( $saved[ $i ] ) ? max( 0, (int) $saved[ $i ] ) : 0;
}

$lock     = 'yc_rate_' . substr( wp_hash( $object . $id . '|' . yc_client_ip() ), 0, 24 );
$previous = (int) get_transient( $lock );
if ( $previous >= 1 && $previous <= 5 && $count > 0 ) {
	$data[ $previous ] = max( 0, $data[ $previous ] - 1 );
	$total             = max( 0, $total - $previous );
} else {
	$count++;
}
$data[ $value ]++;
$total += $value;
set_transient( $lock, $value, MONTH_IN_SECONDS );

$average = round( min( 5, $total / max( 1, $count ) ), 1 );
update_metadata( $object, $id, 'RateUsersData_v1', $data );
update_metadata( $object, $id, 'RateUserCount_v1', $count );
update_metadata( $object, $id, 'RatingValue_v1', $total );
update_metadata( $object, $id, 'TotalRate_v1', $average );

$html = '';
for ( $q = 5; $q >= 1; $q-- ) {
	$percent = round( $data[ $q ] * 100 / max( 1, $count ), 1 );
	$html   .= '<div class="-Rate-Average-element"><em>' . $q . '</em><div class="-Rate-Average-Label"><div class="-Average--progress" data-progressload="' . $percent . '"></div></div><span>' . ( $object === 'term' ? $data[ $q ] : $percent . '%' ) . '</span></div>';
}
header( 'Content-Type: application/json; charset=utf-8' );
echo wp_json_encode( array( 'output' => $html, 'RateUserCount_v1' => $count, 'RatingValue_v1' => $total, 'TotalValue' => $average ) );
