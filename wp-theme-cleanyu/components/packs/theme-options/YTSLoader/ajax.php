<?php if ( ! defined( 'ABSPATH' ) ) { exit; }
add_action( 'wp_ajax_YTSLayoutsBuilder', 'YTSLayoutsBuilder' );

function YTSLayoutsBuilder() {
	yc_admin_ajax_guard('manage_options');
	$YTS = new YTS();
	//
	(new YTSFields)->AjaxFields(sanitize_text_field($_POST['layout']), sanitize_text_field($_POST['fields']), sanitize_key($_POST['numb']));
	wp_die();
}
add_action( 'wp_ajax_YTSAddLayoutBuilder', 'YTSAddLayoutBuilder' );

function YTSAddLayoutBuilder() {
	yc_admin_ajax_guard('manage_options');
	$YTS = new YTS();
	//
	(new YTSFields)->YTSAddLayoutBuilder(sanitize_text_field($_POST['metabox']), sanitize_key($_POST['numb']));
	wp_die();
}
add_action( 'wp_ajax_YTSAddGroupFields', 'YTSAddGroupFields' );

function YTSAddGroupFields() {
	yc_admin_ajax_guard('manage_options');
	$YTS = new YTS();
	//
	(new YTSFields)->YTSAddGroupFields(sanitize_text_field($_POST['metabox']), sanitize_text_field($_POST['group']), sanitize_key($_POST['numb']));
	wp_die();
}