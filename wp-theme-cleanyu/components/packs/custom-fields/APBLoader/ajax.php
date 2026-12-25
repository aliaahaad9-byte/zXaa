<?php if ( ! defined( 'ABSPATH' ) ) { exit; }
add_action( 'wp_ajax_APBLayoutsBuilder', 'APBLayoutsBuilder' );

function APBLayoutsBuilder() {
	yc_admin_ajax_guard('edit_posts');
	$APB = new APB();
	//
	(new APBFields)->AjaxFields(sanitize_text_field($_POST['layout']), sanitize_text_field($_POST['fields']), sanitize_key($_POST['numb']));
	wp_die();
}
add_action( 'wp_ajax_APBAddLayoutBuilder', 'APBAddLayoutBuilder' );

function APBAddLayoutBuilder() {
	yc_admin_ajax_guard('edit_posts');
	$APB = new APB();
	//
	(new APBFields)->APBAddLayoutBuilder(sanitize_text_field($_POST['metabox']), sanitize_key($_POST['numb']));
	wp_die();
}
add_action( 'wp_ajax_APBAddGroupFields', 'APBAddGroupFields' );

function APBAddGroupFields() {
	yc_admin_ajax_guard('edit_posts');
	$APB = new APB();
	//
	(new APBFields)->APBAddGroupFields(sanitize_text_field($_POST['metabox']), sanitize_text_field($_POST['group']), sanitize_key($_POST['numb']));
	wp_die();
}
add_action( 'wp_ajax_pinned', 'pinned' );
function pinned() {
    yc_admin_ajax_guard('edit_posts');
    $id = isset($_POST['id']) ? absint($_POST['id']) : 0;
    if( !$id || !current_user_can('edit_post', $id) ) wp_die('غير مصرح.', '', array('response'=>403));
    if(get_post_meta($id,'pin',1)=='on'){
    	update_post_meta($id,'pin','');
    }else{
    	update_post_meta($id,'pin','on');
    }
    wp_die(); 
}
add_action( 'wp_ajax_removepost', 'removepost' );
function removepost() {
    yc_admin_ajax_guard('manage_options');
    header("Content-Type: application/json");
	ob_start();
	$json = array();
	if( isset( $_POST['removedID'] ) ){
		$RemoveList = array();
		if( strpos($_POST['removedID'],',') !== FALSE ){
			$RemoveList = explode(',', $_POST['removedID']);
		}else{
			$RemoveList[] = $_POST['removedID'];
		}
		foreach ($RemoveList as $post_id) {
			$post = get_post(absint($post_id));
			if( isset( $post->ID ) && $post->post_type === 'clint' ){
				wp_delete_post($post->ID);
				$json['type'] = 'sucsses';
			}		
		}

		if( isset( $Ajax__data['location'] ) && $Ajax__data['location'] != 'stay' ){
			$json['reload__page'] = $Ajax__data['location'];
		}


	}else{
		$json['type'] = 'error';
	}
	echo json_encode($json);
    wp_die(); 
}