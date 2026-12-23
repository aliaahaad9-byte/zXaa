<?php
defined( 'ABSPATH' ) || exit;

/* تحميل المزيد: لا يُقبل إلا استعلام وقّعه القالب نفسه. */
$arguments = yc_verify_query( $Params );
if ( ! $arguments ) {
	yc_ajax_reject( 'طلب غير صالح.', 400 );
}
$arguments = yc_clean_query_args( $arguments );
$arguments['paged']++;

header( 'Content-Type: application/json; charset=utf-8' );
ob_start();
$yc_posts = get_posts( array_merge( $arguments, array( 'suppress_filters' => false ) ) );
foreach ( $yc_posts as $i => $yc_post ) {
	( new ThemeStatic )->Part( 'Griditem', array( 'post' => $yc_post, 'i' => $i + 1, 'model' => 1 ) );
}
$html = ob_get_clean();

echo wp_json_encode( array(
	'end'       => count( $yc_posts ) < $arguments['posts_per_page'],
	'output'    => $html,
	'arguments' => yc_sign_query( $arguments ),
) );
