<?php
/** حذف طلب عميل من لوحة التحكم — للمدير فقط، ولطلبات العملاء (clint) فقط. */
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}
header( 'Content-Type: application/json; charset=utf-8' );
nocache_headers();

if ( ! current_user_can( 'manage_options' ) || ! yc_same_origin() ) {
    status_header( 403 );
    echo '{"error":true}';
    return;
}

$json = array();
$post = isset( $_POST['Removed'] ) ? get_post( absint( $_POST['Removed'] ) ) : null;
if ( $post && 'clint' === $post->post_type ) {
    wp_delete_post( $post->ID );
}
echo wp_json_encode( $json );
