<?php
defined( 'ABSPATH' ) || exit;

/**
 * استقبال كل نماذج الموقع: طلب خدمة، عرض سعر، شكوى أو اقتراح، ونموذج اتصل بنا.
 * الطلب يُحفظ في «طلبات العملاء» ويُرسل إشعارًا بالبريد.
 */
yc_ajax_guard( 'order', 6, 15 * MINUTE_IN_SECONDS );

/* حقل مخفي لا يملؤه إلا الروبوت: نرد بنجاح وهمي دون حفظ شيء */
if ( yc_post_text( 'website', 50 ) !== '' ) {
	header( 'Content-Type: application/json; charset=utf-8' );
	echo wp_json_encode( array( 'ok' => true, 'output' => '' ) );
	exit;
}

$name  = yc_post_text( 'names', 80 );
$raw   = yc_post_text( 'phone', 25 );
$phone = yc_normalize_phone( $raw );
$email = sanitize_email( yc_post_text( 'email', 120 ) );

if ( mb_strlen( $name ) < 2 ) {
	yc_ajax_reject( 'اكتب الاسم.', 422 );
}
if ( $raw !== '' && $phone === '' ) {
	yc_ajax_reject( 'رقم الجوال غير صحيح. اكتبه بهذا الشكل: 05xxxxxxxx', 422 );
}
if ( $phone === '' && ! is_email( $email ) ) {
	yc_ajax_reject( 'اكتب رقم الجوال حتى نتواصل معك.', 422 );
}

$kinds = YC_Orders::kinds();
$kind  = sanitize_key( yc_post_text( 'kind', 20 ) );
$kind  = isset( $kinds[ $kind ] ) ? $kind : 'order';

$meta = array(
	'kind'     => $kind,
	'phone'    => $phone,
	'email'    => is_email( $email ) ? $email : '',
	'address'  => yc_post_text( 'address', 200 ),
	'message'  => yc_post_text( 'message', 2000, true ),
	'service'  => yc_post_text( 'service', 300 ),
	'sector'   => yc_post_text( 'sector', 60 ),
	'city'     => yc_post_text( 'city', 60 ),
	'property' => yc_post_text( 'property', 80 ),
	'area'     => yc_post_text( 'area', 60 ),
	'when'     => trim( ( preg_match( '/^\d{4}-\d{2}-\d{2}$/', yc_post_text( 'day', 10 ) ) ? yc_post_text( 'day', 10 ) : '' ) . ' ' . yc_post_text( 'time', 30 ) ),
	'reply'    => yc_post_text( 'reply', 30 ),
	'invoice'  => yc_post_text( 'invoice', 60 ),
);
$source = esc_url_raw( yc_post_text( 'source', 600 ) );
if ( $source && strcasecmp( (string) wp_parse_url( $source, PHP_URL_HOST ), (string) wp_parse_url( home_url(), PHP_URL_HOST ) ) === 0 ) {
	$meta['source'] = $source;
}

$order_id = YC_Orders::create( $name, $meta );
if ( ! $order_id ) {
	yc_ajax_reject( 'تعذر حفظ الطلب. اتصل بنا مباشرة وسنخدمك.', 500 );
}

$done = in_array( $kind, array( 'complaint', 'suggestion' ), true )
	? 'وصلتنا رسالتك برقم ' . $order_id . '، وسنتواصل معك.'
	: 'وصلنا طلبك برقم ' . $order_id . '، وسنتواصل معك.';

header( 'Content-Type: application/json; charset=utf-8' );
echo wp_json_encode( array(
	'ok'      => true,
	'id'      => $order_id,
	'message' => $done,
	'output'  => '<div class="success" data-close="true"><span data-closeclick="true" id="Close" class="hoverable activable"><i class="fal fa-times"></i></span><p>' . esc_html( $done ) . '</p></div>',
) );
