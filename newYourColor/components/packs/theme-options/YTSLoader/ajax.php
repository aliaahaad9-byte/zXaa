<?php
defined( 'ABSPATH' ) || exit;

add_action( 'wp_ajax_YTSLayoutsBuilder', 'YTSLayoutsBuilder' );

function YTSLayoutsBuilder() {
	yc_admin_ajax_check( 'manage_options' );
	$YTS = new YTS();
	//
	(new YTSFields)->AjaxFields(( isset( $_POST['layout'] ) ? wp_unslash( $_POST['layout'] ) : '' ), ( isset( $_POST['fields'] ) ? wp_unslash( $_POST['fields'] ) : '' ), ( isset( $_POST['numb'] ) ? wp_unslash( $_POST['numb'] ) : '' ));
	wp_die();
}
add_action( 'wp_ajax_YTSAddLayoutBuilder', 'YTSAddLayoutBuilder' );

function YTSAddLayoutBuilder() {
	yc_admin_ajax_check( 'manage_options' );
	$YTS = new YTS();
	//
	(new YTSFields)->YTSAddLayoutBuilder(( isset( $_POST['metabox'] ) ? wp_unslash( $_POST['metabox'] ) : '' ), ( isset( $_POST['numb'] ) ? wp_unslash( $_POST['numb'] ) : '' ));
	wp_die();
}
add_action( 'wp_ajax_YTSAddGroupFields', 'YTSAddGroupFields' );

function YTSAddGroupFields() {
	yc_admin_ajax_check( 'manage_options' );
	$YTS = new YTS();
	//
	(new YTSFields)->YTSAddGroupFields(( isset( $_POST['metabox'] ) ? wp_unslash( $_POST['metabox'] ) : '' ), ( isset( $_POST['group'] ) ? wp_unslash( $_POST['group'] ) : '' ), ( isset( $_POST['numb'] ) ? wp_unslash( $_POST['numb'] ) : '' ));
	wp_die();
}