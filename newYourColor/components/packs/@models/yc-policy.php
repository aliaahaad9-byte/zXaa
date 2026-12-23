<?php
defined( 'ABSPATH' ) || exit;

global $post;
$yc_nav = yc_pages_nav( $post->ID );
echo '<main class="y">';
yc_page_head( $post );
echo '<section class="y-sec"><div class="y-w ' . ( $yc_nav ? 'y-pol' : '' ) . '">' . ( $yc_nav ? '<nav aria-label="صفحات الموقع الرسمية">' . $yc_nav . '</nav>' : '' );
echo '<article class="y-txt">' . yc_page_content( $post ) . '<p class="y-upd">آخر تحديث: ' . esc_html( get_the_modified_date( 'j F Y', $post ) ) . '</p></article></div></section></main>';
