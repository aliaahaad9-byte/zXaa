<?php
defined( 'ABSPATH' ) || exit;

global $post;
$yc_text = yc_page_content( $post );
echo '<main class="y">';
yc_page_head( $post, 'مواقع نفذنا فيها العمل، بالصور.', '<a class="y-btn" href="' . esc_url( yc_order_url() ) . '">اطلب خدمة مشابهة</a>' );
echo '<section class="y-sec"><div class="y-w"><div class="y-wks">';
foreach ( get_posts( array( 'post_type' => 'works', 'post_status' => 'publish', 'posts_per_page' => 60 ) ) as $yc_w ) {
	$yc_p = get_post_meta( $yc_w->ID, 'imageservice', true );
	$yc_p = array_slice( is_array( $yc_p ) ? array_values( array_filter( $yc_p ) ) : array(), 0, 2 );
	if ( ! $yc_p && has_post_thumbnail( $yc_w ) ) {
		$yc_p = array( array( 'id' => get_post_thumbnail_id( $yc_w ), 'url' => get_the_post_thumbnail_url( $yc_w, 'large' ) ) );
	}
	if ( ! $yc_p ) {
		continue;
	}
	$yc_i = '';
	foreach ( $yc_p as $yc_k => $yc_one ) {
		$yc_i .= yc_img( $yc_one, $yc_k ? '' : $yc_w->post_title, '(max-width:560px) 50vw, 210px' );
	}
	echo '<a href="' . esc_url( get_permalink( $yc_w ) ) . '"><span class="y-duo' . ( count( $yc_p ) === 1 ? ' one' : '' ) . '">' . $yc_i . '</span><h3>' . esc_html( $yc_w->post_title ) . '</h3><p class="y-ws">' . esc_html( (string) get_post_meta( $yc_w->ID, 'service', true ) ) . '</p></a>';
}
echo '</div>' . ( $yc_text !== '' ? '<div class="y-txt">' . $yc_text . '</div>' : '' ) . '</div></section></main>';
