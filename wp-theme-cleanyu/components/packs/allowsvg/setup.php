<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}
// SVG قد يحمل سكربتات، لذلك رفعه متاح للمدير فقط (والفحص في حزمة Security)
function add_file_types_to_uploads( $file_types ) {
    if ( current_user_can( 'manage_options' ) ) {
        $file_types['svg'] = 'image/svg+xml';
    } else {
        unset( $file_types['svg'] );
    }
    return $file_types;
}
add_filter( 'upload_mimes', 'add_file_types_to_uploads' );
