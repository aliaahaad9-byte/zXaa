<?php
defined( 'ABSPATH' ) || exit;

global $post;
$yc_text = yc_page_content( $post );
$yc_nav  = yc_pages_nav( $post->ID );
$yc_ld   = array();
$yc_html = '';
foreach ( get_posts( array( 'post_type' => 'faq', 'post_status' => 'publish', 'posts_per_page' => 60, 'orderby' => 'date', 'order' => 'ASC' ) ) as $yc_q ) {
	$yc_a = trim( wp_kses_post( wpautop( $yc_q->post_content ) ) );
	if ( $yc_a === '' ) {
		continue;
	}
	$yc_html .= '<details' . ( $yc_html === '' ? ' open' : '' ) . '><summary>' . esc_html( $yc_q->post_title ) . yc_icon( 'chevron-down' ) . '</summary><div>' . $yc_a . '</div></details>';
	$yc_ld[]  = array( '@type' => 'Question', 'name' => $yc_q->post_title, 'acceptedAnswer' => array( '@type' => 'Answer', 'text' => $yc_a ) );
}
echo '<main class="y">';
yc_page_head( $post, 'إجابات عن السعر والمواعيد والفواتير والمواد المستخدمة.' );
echo '<section class="y-sec"><div class="y-w ' . ( $yc_nav ? 'y-pol' : '' ) . '">' . ( $yc_nav ? '<nav aria-label="صفحات الموقع الرسمية">' . $yc_nav . '</nav>' : '' ) . '<div><div class="y-faq">' . $yc_html . '</div>' . ( $yc_text !== '' ? '<div class="y-txt">' . $yc_text . '</div>' : '' ) . '</div></div></section></main>';
if ( $yc_ld ) {
	echo '<script type="application/ld+json">' . wp_json_encode( array( '@context' => 'https://schema.org', '@type' => 'FAQPage', 'mainEntity' => $yc_ld ), JSON_HEX_TAG | JSON_UNESCAPED_UNICODE ) . '</script>';
}
