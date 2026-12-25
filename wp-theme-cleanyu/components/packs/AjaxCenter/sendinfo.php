<?php
/** حفظ طلب عميل من نماذج الموقع. */
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}
header( 'Content-Type: application/json; charset=utf-8' );
nocache_headers();

$in    = wp_unslash( $_POST );
$text  = function ( $k, $max ) use ( $in ) {
    return isset( $in[ $k ] ) && is_string( $in[ $k ] ) ? mb_substr( sanitize_text_field( $in[ $k ] ), 0, $max ) : '';
};
$name  = $text( 'names', 120 );
$phone = mb_substr( trim( preg_replace( '/[^\d+٠-٩\s()-]/u', '', $text( 'phone', 40 ) ) ), 0, 25 );
$email = isset( $in['email'] ) && is_string( $in['email'] ) ? sanitize_email( $in['email'] ) : '';
$addr  = $text( 'address', 200 );
$msg   = isset( $in['message'] ) && is_string( $in['message'] ) ? mb_substr( sanitize_textarea_field( $in['message'] ), 0, 3000 ) : '';

$error = '';
if ( 'POST' !== ( isset( $_SERVER['REQUEST_METHOD'] ) ? $_SERVER['REQUEST_METHOD'] : '' ) || ( '' === $name && '' === $phone ) ) {
    $error = 'يرجى كتابة الاسم ورقم الهاتف.';
} elseif ( ! yc_rate_ok( 'sendinfo', 20, 10 * MINUTE_IN_SECONDS ) ) {
    $error = 'أرسلت عددًا كبيرًا من الطلبات، حاول بعد قليل أو اتصل بنا.';
}

if ( '' === $error ) {
    $post_id = wp_insert_post( wp_slash( array(
        'post_title'   => '' !== $name ? $name : $phone,
        'post_content' => '',
        'post_status'  => 'publish',
        'post_type'    => 'clint',
    ) ) );
    if ( $post_id && ! is_wp_error( $post_id ) ) {
        foreach ( array( 'email' => $email, 'phone' => $phone, 'message' => $msg, 'address' => $addr ) as $k => $v ) {
            update_post_meta( $post_id, $k, wp_slash( $v ) );
        }
    } else {
        $error = 'تعذّر حفظ الطلب، حاول مرة أخرى.';
    }
}

$output  = '<div class="success" data-close="true">';
$output .= '<span data-closeclick="true" id="Close" class="hoverable activable"><i class="fal fa-times"></i></span>';
$output .= '<p>' . esc_html( '' === $error ? 'تم اضافة طلبك بنجاح ' : $error ) . '</p>';
$output .= '</div>';

echo wp_json_encode( array( 'output' => $output ) );
