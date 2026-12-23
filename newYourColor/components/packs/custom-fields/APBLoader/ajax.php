<?php
defined( 'ABSPATH' ) || exit;

add_action( 'wp_ajax_APBLayoutsBuilder', 'APBLayoutsBuilder' );

function APBLayoutsBuilder() {
	yc_admin_ajax_check( 'edit_posts' );
	$APB = new APB();
	//
	(new APBFields)->AjaxFields($_POST['layout'], $_POST['fields'], $_POST['numb']);
	wp_die();
}
add_action( 'wp_ajax_APBAddLayoutBuilder', 'APBAddLayoutBuilder' );

function APBAddLayoutBuilder() {
	yc_admin_ajax_check( 'edit_posts' );
	$APB = new APB();
	//
	(new APBFields)->APBAddLayoutBuilder($_POST['metabox'], $_POST['numb']);
	wp_die();
}
add_action( 'wp_ajax_APBAddGroupFields', 'APBAddGroupFields' );

function APBAddGroupFields() {
	yc_admin_ajax_check( 'edit_posts' );
	$APB = new APB();
	//
	(new APBFields)->APBAddGroupFields($_POST['metabox'], $_POST['group'], $_POST['numb']);
	wp_die();
}
add_action( 'wp_ajax_pinned', 'pinned' );
function pinned() {
	$id = isset( $_POST['id'] ) ? absint( $_POST['id'] ) : 0;
	yc_admin_ajax_check( 'edit_post', $id ? $id : -1 );
	update_post_meta( $id, 'pin', get_post_meta( $id, 'pin', true ) === 'on' ? '' : 'on' );
	wp_die();
}
