<?php
defined( 'ABSPATH' ) || exit;

/* تبويبات المقالات في الصفحة الرئيسية */
$tabs   = isset( $_POST['tabs'] ) && is_scalar( $_POST['tabs'] ) ? sanitize_key( $_POST['tabs'] ) : '';
$cats   = isset( $_POST['cats'] ) && is_scalar( $_POST['cats'] ) ? absint( $_POST['cats'] ) : 0;
$number = isset( $_POST['number'] ) && is_scalar( $_POST['number'] ) ? (int) $_POST['number'] : 8;
$type   = isset( $_POST['type'] ) && is_scalar( $_POST['type'] ) ? absint( $_POST['type'] ) : 1;
$number = ( $number < 1 || $number > 24 ) ? 12 : $number;

$arguments = array( 'post_type' => 'post', 'post_status' => 'publish', 'has_password' => false, 'posts_per_page' => $number );
if ( $cats ) {
	$arguments['cat'] = $cats;
}
if ( $tabs === 'trending' ) {
	$arguments['meta_key'] = 'trending';
	$arguments['orderby']  = 'meta_value_num';
} elseif ( $tabs === 'rand' ) {
	$arguments['orderby'] = 'rand';
}

$static = new ThemeStatic;
ob_start();
if ( $type === 2 ) {
	$arguments['posts_per_page'] = 8;
	$chunks = get_posts( $arguments );
	echo '<div class="postmodel-model-2">';
	foreach ( array( array( 'left', 0, 2, 1 ), array( 'midden', 2, 4, 4 ), array( 'right', 6, 2, 1 ) ) as $col ) {
		$items = array_slice( $chunks, $col[1], $col[2] );
		if ( ! $items ) {
			continue;
		}
		echo '<div class="Griditem-posts-' . $col[0] . '">';
		foreach ( $items as $item ) {
			$static->Part( 'Griditem', array( 'post' => $item, 'model' => $col[3] ) );
		}
		echo '</div>';
	}
	echo '</div>';
} else {
	echo '<div class="postmodel model-' . ( $type === 3 ? 3 : 1 ) . '">';
	foreach ( get_posts( $arguments ) as $item ) {
		$static->Part( 'Griditem', array( 'post' => $item, 'model' => 2 ) );
	}
	echo '</div>';
}
$html = ob_get_clean();
header( 'Content-Type: application/json; charset=utf-8' );
echo wp_json_encode( array( 'output' => $html ) );
