<?php
defined( 'ABSPATH' ) || exit;

/**
 * تسجيل نقرة اتصال / واتساب قادمة من واجهة الموقع.
 * يستقبل: page (عنوان الصفحة) , call_type (call|whatsapp) , page_url (رابط الصفحة)
 */
yc_ajax_guard( 'call', 20, 10 * MINUTE_IN_SECONDS );
header("Content-Type: application/json; charset=utf-8");

$json = array();

$page_name = isset($_POST['page']) ? yc_post_text( 'page', 200 ) : '';
$call_type = isset($_POST['call_type']) ? sanitize_key( yc_post_text( 'call_type', 20 ) ) : '';
$page_url  = isset($_POST['page_url']) ? esc_url_raw( yc_post_text( 'page_url', 1000 ) ) : '';

if ( ! in_array( $call_type, array( 'call', 'whatsapp' ), true ) ) {
    $call_type = '';
}
// نقبل فقط الروابط التابعة لنفس الموقع
if ( $page_url !== '' && strtolower( (string) wp_parse_url( $page_url, PHP_URL_HOST ) ) !== strtolower( (string) wp_parse_url( home_url(), PHP_URL_HOST ) ) ) {
    $page_url = '';
}

$calldate = current_time( 'mysql' );

$new_post = array(
    'post_title'   => '--',
    'post_type'    => 'callwebsite',
    'post_status'  => 'publish',
);

$post_id = wp_insert_post( $new_post );

if ( $post_id && ! is_wp_error( $post_id ) ) {
    update_post_meta( $post_id, 'calldate', $calldate );
    update_post_meta( $post_id, 'page', $page_name );
    if ( $call_type !== '' ) {
        update_post_meta( $post_id, 'call_type', $call_type );
    }
    if ( $page_url !== '' ) {
        update_post_meta( $post_id, 'page_url', $page_url );
    }
    $json['output']    = 'Success';
    $json['calldate']  = $calldate;
    $json['page']      = $page_name;
    $json['call_type'] = $call_type;
} else {
    $json['output'] = 'Error';
}

echo wp_json_encode( $json );
