<?php
defined( 'ABSPATH' ) || exit;

/** أيقونة SVG مدمجة. */
function yc_icon( $name, $class = '' ) {
	static $icons = null;
	if ( $icons === null ) {
		$icons = require YC_SEC_DIR . 'inc/icons.php';
	}
	if ( empty( $icons[ $name ] ) ) {
		return '';
	}
	return '<svg class="y-i ' . esc_attr( $class ) . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $icons[ $name ] . '</svg>';
}

function yc_icon_options() {
	return array(
		'phone' => 'هاتف', 'message-circle' => 'محادثة', 'map-pin' => 'موقع', 'users' => 'عملاء', 'calendar-check' => 'موعد', 'circle-check-big' => 'علامة صح',
		'sparkles' => 'نظافة', 'house' => 'منزل', 'building' => 'مبنى', 'building-2' => 'منشأة', 'factory' => 'مصنع', 'school' => 'مدرسة', 'store' => 'معرض',
		'briefcase-business' => 'مكتب', 'hotel' => 'فندق', 'hospital' => 'مستشفى', 'shopping-bag' => 'مجمع تجاري', 'utensils' => 'مطعم', 'bug' => 'حشرات',
		'droplets' => 'خزانات', 'sofa' => 'كنب', 'gem' => 'رخام', 'grid-2x2' => 'أرضيات', 'sun' => 'ألواح شمسية', 'truck' => 'نقل', 'hard-hat' => 'سلامة',
		'file-badge' => 'سجل تجاري', 'receipt-text' => 'فاتورة', 'clipboard-check' => 'عرض سعر', 'shield-check' => 'ضمان وأمان', 'award' => 'اعتماد',
		'wallet' => 'دفع', 'thumbs-up' => 'رضا', 'leaf' => 'بيئة', 'clock' => 'وقت', 'star' => 'نجمة', 'file-text' => 'مستند', 'image' => 'صورة', 'headset' => 'خدمة العملاء', 'scale' => 'سياسات', 'info' => 'معلومات', 'circle-help' => 'سؤال',
	);
}

/** محتوى أمسيت الافتراضي لا يظهر إلا على موقعها، لأن القالب قد يُركَّب على موقع آخر. */
function yc_is_amset() {
	return (bool) apply_filters( 'yc_is_amset', strpos( (string) wp_parse_url( home_url(), PHP_URL_HOST ), 'amsetclean' ) !== false );
}

/** إعداد من لوحة القالب: الفارغ يعني القيمة الجاهزة، وكلمة no تعني الإخفاء. */
function yc_opt( $key, $default = '' ) {
	$value = trim( (string) get_option( $key, '' ) );
	if ( strtolower( $value ) === 'no' ) {
		return '';
	}
	return $value === '' ? $default : $value;
}

/** السجل والرقم الضريبي ورابط الخريطة: من الإعدادات، وإلا فبيانات أمسيت المنشورة على موقعها. */
function yc_biz( $key ) {
	$known = array( 'cr' => array( 'cr_number', '3050014372' ), 'vat' => array( 'vat_number', '300398982400003' ), 'map' => array( 'map_link', 'https://maps.google.com/?cid=3877611386579057135' ) );
	return yc_opt( $known[ $key ][0], yc_is_amset() ? $known[ $key ][1] : '' );
}

/** أرقام التواصل مع مراعاة الأرقام الخاصة بالمقال أو التصنيف أو المدينة. */
function yc_contact() {
	static $c = null;
	if ( $c !== null ) {
		return $c;
	}
	$c = array(
		'phone'    => trim( (string) get_option( 'Phone' ) ),
		'mobile'   => trim( (string) get_option( 'Phone_2' ) ),
		'whatsapp' => trim( (string) get_option( 'Whatsapp' ) ),
		'email'    => trim( (string) get_option( 'Email' ) ),
	);
	$phone = $wa = '';
	if ( is_singular() ) {
		$phone = get_post_meta( get_queried_object_id(), 'call_number', true );
		$wa    = get_post_meta( get_queried_object_id(), 'whatsapp_number', true );
	} elseif ( is_category() || is_tax() ) {
		$phone = get_term_meta( get_queried_object_id(), 'call_number', true );
		$wa    = get_term_meta( get_queried_object_id(), 'whatsapp_number', true );
	}
	if ( ! empty( $phone ) ) {
		$c['phone'] = trim( (string) $phone );
	}
	if ( ! empty( $wa ) ) {
		$c['whatsapp'] = trim( (string) $wa );
	}
	return $c;
}

function yc_wa_url( $text = '' ) {
	$c   = yc_contact();
	$num = preg_replace( '/\D+/', '', $c['whatsapp'] );
	if ( $num === '' ) {
		return '';
	}
	return 'https://wa.me/' . $num . ( $text !== '' ? '?text=' . rawurlencode( $text ) : '' );
}

function yc_tel( $number ) {
	return 'tel:' . preg_replace( '/[^\d+]/', '', $number );
}

/**
 * تحويل مرجع إلى رابط: رقم مقال، page:key، term:id، رابط كامل، أو مسار.
 * يعيد نصًا فارغًا إذا كان الهدف غير منشور، فلا يظهر رابط مكسور.
 */
function yc_link( $ref ) {
	$ref = trim( (string) $ref );
	if ( $ref === '' ) {
		return '';
	}
	if ( ctype_digit( $ref ) ) {
		return get_post_status( (int) $ref ) === 'publish' ? (string) get_permalink( (int) $ref ) : '';
	}
	if ( strpos( $ref, 'page:' ) === 0 ) {
		$id = yc_page_id( substr( $ref, 5 ) );
		return $id && get_post_status( $id ) === 'publish' ? (string) get_permalink( $id ) : '';
	}
	if ( strpos( $ref, 'term:' ) === 0 ) {
		$term = get_term( (int) substr( $ref, 5 ) );
		$link = $term && ! is_wp_error( $term ) ? get_term_link( $term ) : '';
		return is_string( $link ) ? $link : '';
	}
	if ( $ref === 'tel' ) {
		return yc_tel( yc_contact()['mobile'] ? yc_contact()['mobile'] : yc_contact()['phone'] );
	}
	if ( $ref === 'wa' ) {
		return yc_wa_url();
	}
	if ( $ref[0] === '/' ) {
		return home_url( $ref );
	}
	return esc_url_raw( $ref );
}

/** أسطر «الاسم | المرجع». */
function yc_lines( $text ) {
	$out = array();
	foreach ( preg_split( '/\R/u', (string) $text ) as $line ) {
		$line = trim( $line );
		if ( $line === '' ) {
			continue;
		}
		$parts = array_map( 'trim', explode( '|', $line, 2 ) );
		$out[] = array( $parts[0], isset( $parts[1] ) ? $parts[1] : '' );
	}
	return $out;
}

function yc_order_url( $service = '', $city = '' ) {
	$url = yc_link( 'page:order' );
	if ( $url === '' ) {
		$url = yc_link( 'page:contact' );
	}
	if ( $url === '' ) {
		return yc_link( 'tel' );
	}
	$args = array_filter( array( 'srv' => $service, 'cty' => $city ) );
	return $args ? add_query_arg( array_map( 'rawurlencode', $args ), $url ) : $url;
}

function yc_services() {
	$default = "تنظيف واجهات | building\nتنظيف منازل وفلل | house\nتنظيف خزانات | droplets\nمكافحة حشرات | bug\nتنظيف كنب وسجاد | sofa\nجلي رخام وبلاط | gem\nمصانع ومستودعات | factory\nألواح شمسية | sun\nخدمة أخرى | circle-help";
	$list    = yc_lines( yc_opt( 'form_services', $default ) );
	return $list ? $list : yc_lines( $default );
}

function yc_cities() {
	$default = "الدمام\nالخبر\nالظهران\nالقطيف\nسيهات\nالجبيل\nالأحساء";
	$list    = wp_list_pluck( yc_lines( yc_opt( 'form_cities', $default ) ), 0 );
	return $list ? $list : wp_list_pluck( yc_lines( $default ), 0 );
}

/** صورة مع أبعادها ونصها البديل من مكتبة الوسائط إن وُجدت. */
function yc_img( $url, $alt, $sizes = '(max-width:900px) 50vw, 420px', $lazy = true ) {
	$id  = is_array( $url ) ? (int) ( $url['id'] ?? 0 ) : 0;
	$src = is_array( $url ) ? ( $url['url'] ?? '' ) : $url;
	if ( ! $id && $src ) {
		static $map = array();
		if ( ! isset( $map[ $src ] ) ) {
			$map[ $src ] = (int) attachment_url_to_postid( preg_replace( '/-\d+x\d+(?=\.\w+$)/', '', $src ) );
		}
		$id = $map[ $src ];
	}
	if ( $id ) {
		$html = wp_get_attachment_image( $id, 'large', false, array( 'alt' => $alt, 'sizes' => $sizes, 'loading' => $lazy ? 'lazy' : 'eager' ) );
		if ( $html ) {
			return $html;
		}
	}
	return $src ? '<img src="' . esc_url( $src ) . '" alt="' . esc_attr( $alt ) . '" width="760" height="760"' . ( $lazy ? ' loading="lazy"' : '' ) . ' decoding="async">' : '';
}

/** روابط ملفات الأقسام، برقم إصدار من تاريخ تعديل الملف. */
function yc_sections_styles() {
	return '<link rel="stylesheet" href="' . esc_url( YC_SEC_URL . 'assets/sections.css?v=' . filemtime( YC_SEC_DIR . 'assets/sections.css' ) ) . '">';
}
add_action( 'AfterWPFooter', function () {
	$c = yc_contact();
	echo '<script>window.ycSec=' . wp_json_encode( array(
		'send'  => home_url( '/AjaxCenter/sendinfo/' ),
		'wa'    => preg_replace( '/\D+/', '', $c['whatsapp'] ),
		'phone' => $c['mobile'] ? $c['mobile'] : $c['phone'],
	), JSON_HEX_TAG ) . ';</script>';
	echo '<script src="' . esc_url( YC_SEC_URL . 'assets/sections.js?v=' . filemtime( YC_SEC_DIR . 'assets/sections.js' ) ) . '" defer></script>';
} );
