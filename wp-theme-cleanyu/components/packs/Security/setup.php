<?php
/**
 * أدوات الحماية المشتركة للقالب.
 * لا تعتمد على أي ملف من ملفات تتبع المكالمات ولا تغيّرها.
 */
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/** هل الطلب صادر من صفحات الموقع نفسه؟ (حماية من CSRF لطلبات AJAX القديمة التي لا ترسل nonce) */
function yc_same_origin() {
    $src = '';
    if ( ! empty( $_SERVER['HTTP_ORIGIN'] ) ) {
        $src = wp_unslash( $_SERVER['HTTP_ORIGIN'] );
    } elseif ( ! empty( $_SERVER['HTTP_REFERER'] ) ) {
        $src = wp_unslash( $_SERVER['HTTP_REFERER'] );
    }
    $host = strtolower( (string) wp_parse_url( $src, PHP_URL_HOST ) );
    if ( '' === $host ) {
        return false;
    }
    $strip = function ( $h ) {
        return preg_replace( '/^www\./', '', strtolower( (string) $h ) );
    };
    return in_array( $strip( $host ), array( $strip( wp_parse_url( home_url(), PHP_URL_HOST ) ), $strip( wp_parse_url( site_url(), PHP_URL_HOST ) ) ), true );
}

/** حد أقصى لعدد المحاولات من نفس العنوان. يعيد false عند تجاوز الحد. */
function yc_rate_ok( $bucket, $max, $seconds ) {
    $ip  = isset( $_SERVER['REMOTE_ADDR'] ) ? (string) wp_unslash( $_SERVER['REMOTE_ADDR'] ) : '';
    $key = 'yc_rl_' . md5( $bucket . '|' . $ip );
    $n   = (int) get_transient( $key );
    if ( $n >= $max ) {
        return false;
    }
    set_transient( $key, $n + 1, $seconds );
    return true;
}

/** قيمة آمنة داخل خاصية HTML (value="...") */
function yc_av( $v ) {
    return is_scalar( $v ) ? esc_attr( (string) $v ) : '';
}

/** قيمة آمنة داخل textarea */
function yc_tv( $v ) {
    return is_scalar( $v ) ? esc_textarea( (string) $v ) : '';
}

/** من لا يملك صلاحية HTML الحر تُنقّى حقوله من السكربتات قبل الحفظ (القيم قادمة من $_POST بشرطات). */
function yc_safe_meta( $val ) {
    if ( current_user_can( 'unfiltered_html' ) ) {
        return $val;
    }
    if ( is_array( $val ) ) {
        return array_map( 'yc_safe_meta', $val );
    }
    return is_string( $val ) ? addslashes( wp_kses_post( stripslashes( $val ) ) ) : $val;
}

/** يتحقق من صلاحية طلبات AJAX في لوحة التحكم ومصدرها، ويوقف التنفيذ عند الرفض. */
function yc_admin_ajax_guard( $cap ) {
    if ( ! current_user_can( $cap ) || ! yc_same_origin() ) {
        wp_die( 'غير مصرح.', '', array( 'response' => 403 ) );
    }
}

/* رفع SVG للمدير فقط، مع رفض أي ملف يحوي سكربتًا */
add_filter( 'wp_handle_upload_prefilter', function ( $file ) {
    $name = isset( $file['name'] ) ? strtolower( $file['name'] ) : '';
    if ( ! preg_match( '/\.svgz?$/', $name ) ) {
        return $file;
    }
    $code = is_readable( $file['tmp_name'] ) ? (string) file_get_contents( $file['tmp_name'] ) : '';
    if ( '' === $code || preg_match( '/<\s*(script|foreignObject|iframe|embed|object|handler|animate[a-z]*[^>]+attributeName\s*=\s*["\']?\s*(xlink:)?href)|\son[a-z]+\s*=|javascript\s*:|data\s*:\s*text\/|<!ENTITY|<\?php/iu', html_entity_decode( $code, ENT_QUOTES | ENT_HTML5, 'UTF-8' ) ) ) {
        $file['error'] = 'ملف SVG يحتوي على كود غير مسموح.';
    }
    return $file;
} );

/* طلبات العملاء بيانات خاصة: لا تُعرض في الواجهة إطلاقًا */
add_action( 'template_redirect', function () {
    if ( is_singular() && 'clint' === get_post_type( get_queried_object_id() ) ) {
        global $wp_query;
        $wp_query->set_404();
        status_header( 404 );
        nocache_headers();
    }
}, 0 );

/* إخفاء رقم إصدار ووردبريس */
remove_action( 'wp_head', 'wp_generator' );
add_filter( 'the_generator', '__return_empty_string' );
