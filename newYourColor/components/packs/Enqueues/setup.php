<?php
defined( 'ABSPATH' ) || exit;

/* سكربتات الواجهة: رقم الإصدار ثابت حتى يعمل كاش المتصفح، ويتغير وحده عند تعديل الملف. */
add_action( 'wp_footer', function () {
	$dir = get_template_directory() . '/components/packs/#footer/js/';
	$url = get_template_directory_uri() . '/components/packs/' . rawurlencode( '#footer' ) . '/js/';
	wp_enqueue_script( 'news-script', $url . 'jquery-3.7.1.min.js', array(), null, true );
	wp_enqueue_script( 'news-owlcarousel', $url . 'owl.carousel.min.js', array( 'news-script' ), null, true );
	wp_enqueue_script( 'news-init', $url . 'setup.js?' . filemtime( $dir . 'setup.js' ), array( 'news-owlcarousel' ), null, true );
} );
