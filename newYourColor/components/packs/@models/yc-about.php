<?php
defined( 'ABSPATH' ) || exit;

global $post;
$yc_nav     = yc_pages_nav( $post->ID );
$yc_call    = yc_link( 'tel' );
$yc_actions = '<a class="y-btn" href="' . esc_url( yc_order_url() ) . '">اطلب عرض سعر</a>' . ( yc_link( 'page:business' ) ? '<a class="y-btn y-out" href="' . esc_url( yc_link( 'page:business' ) ) . '">خدمات المنشآت</a>' : '' );
echo '<main>';
echo '<div class="y">';
yc_page_head( $post, '', $yc_actions );
echo '</div>';
yc_section( 'YC_Widget_Stats' );
echo '<div class="y"><section class="y-sec"><div class="y-w ' . ( $yc_nav ? 'y-pol' : '' ) . '">' . ( $yc_nav ? '<nav aria-label="صفحات الموقع الرسمية">' . $yc_nav . '</nav>' : '' ) . '<article class="y-txt">' . yc_page_content( $post ) . '</article></div></section></div>';
if ( $yc_works = yc_works_gallery( 6 ) ) {
	echo '<div class="y"><section class="y-sec y-grey"><div class="y-w"><div class="y-hd"><h2>من أعمالنا</h2></div>' . $yc_works . '</div></section></div>';
}
yc_section( 'YC_Widget_Trust' );
echo '</main>';
