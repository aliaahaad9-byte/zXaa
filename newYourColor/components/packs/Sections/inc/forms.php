<?php
defined( 'ABSPATH' ) || exit;
/** كل نماذج الموقع. ترسل إلى نفس نقطة الاستقبال وتُحفظ في «طلبات العملاء». */

function yc_form_open( $kind, $class ) {
	return '<form class="y-form ' . esc_attr( $class ) . '" method="post" action="' . esc_url( home_url( '/AjaxCenter/sendinfo/' ) ) . '" data-yform novalidate>'
		. '<input type="hidden" name="kind" value="' . esc_attr( $kind ) . '">'
		. '<p class="y-hp" aria-hidden="true"><label>اترك هذا الحقل فارغًا<input name="website" tabindex="-1" autocomplete="off"></label></p>';
}

function yc_form_close( $button ) {
	$policy = yc_link( 'page:privacy' );
	return '<button class="y-btn y-red" type="submit">' . esc_html( $button ) . '</button><p class="y-msg" role="status"></p>'
		. ( $policy ? '<p class="y-note">بإرسال النموذج أنت موافق على <a href="' . esc_url( $policy ) . '">سياسة الخصوصية</a>.</p>' : '' ) . '</form>';
}

function yc_field( $label, $name, $attrs = array(), $type = 'input', $options = array() ) {
	static $n = 0;
	$n++;
	$id   = 'yf-' . $name . '-' . $n;
	$html = '';
	foreach ( $attrs as $k => $v ) {
		$html .= ' ' . $k . ( $v === true ? '' : '="' . esc_attr( $v ) . '"' );
	}
	$base = ' id="' . $id . '" name="' . esc_attr( $name ) . '"' . $html;
	if ( $type === 'select' ) {
		$input = '<select' . $base . '>';
		foreach ( $options as $o ) {
			$input .= '<option value="' . esc_attr( $o ) . '">' . esc_html( $o ) . '</option>';
		}
		$input .= '</select>';
	} elseif ( $type === 'textarea' ) {
		$input = '<textarea' . $base . '></textarea>';
	} else {
		$input = '<input' . $base . '>';
	}
	return '<div><label for="' . $id . '">' . esc_html( $label ) . '</label>' . $input . '</div>';
}

function yc_name_field( $label = 'الاسم' ) {
	return yc_field( $label, 'names', array( 'autocomplete' => 'name', 'maxlength' => 80, 'required' => true ) );
}

function yc_phone_field() {
	return yc_field( 'رقم الجوال', 'phone', array( 'type' => 'tel', 'inputmode' => 'tel', 'dir' => 'ltr', 'placeholder' => '05xxxxxxxx', 'autocomplete' => 'tel', 'maxlength' => 20, 'required' => true ) );
}

function yc_segment( $legend, $name, $options ) {
	$html = '<fieldset><legend>' . esc_html( $legend ) . '</legend><div class="y-seg">';
	$i    = 0;
	foreach ( $options as $value => $icon ) {
		$html .= '<label><input type="radio" name="' . esc_attr( $name ) . '" value="' . esc_attr( $value ) . '"' . ( $i++ ? '' : ' checked' ) . '><span>' . yc_icon( $icon ) . esc_html( $value ) . '</span></label>';
	}
	return $html . '</div></fieldset>';
}

/** النموذج الزجاجي فوق الهيرو. */
function yc_quote_form( $title = 'اطلب عرض سعر' ) {
	return yc_form_open( 'order', 'y-quote' )
		. '<h2>' . esc_html( $title ) . '</h2>'
		. yc_segment( 'الخدمة لـ', 'sector', array( 'منزل' => 'house', 'منشأة' => 'building-2' ) )
		. yc_field( 'نوع الخدمة', 'service', array(), 'select', wp_list_pluck( yc_services(), 0 ) )
		. '<div class="y-two">' . yc_field( 'المدينة', 'city', array(), 'select', yc_cities() ) . yc_name_field() . '</div>'
		. yc_phone_field()
		. yc_form_close( 'أرسل طلب عرض السعر' );
}

function yc_business_form( $activities ) {
	return yc_form_open( 'business', 'y-box' )
		. '<div class="y-two">' . yc_name_field( 'اسم المنشأة' ) . yc_field( 'نوع النشاط', 'property', array(), 'select', array_merge( $activities, array( 'نشاط آخر' ) ) ) . '</div>'
		. '<div class="y-two">' . yc_field( 'اسم المسؤول', 'address', array( 'maxlength' => 80, 'autocomplete' => 'name' ) ) . yc_phone_field() . '</div>'
		. yc_field( 'المدينة', 'city', array(), 'select', yc_cities() )
		. yc_field( 'المطلوب', 'message', array( 'rows' => 4, 'maxlength' => 2000, 'placeholder' => 'مثال: مبنى 5 أدوار، واجهة زجاج، زيارة كل شهر' ), 'textarea' )
		. yc_form_close( 'أرسل الطلب' );
}

function yc_complaint_form() {
	return yc_form_open( 'complaint', 'y-box' )
		. '<fieldset><legend>نوع الرسالة</legend><div class="y-seg"><label><input type="radio" name="kind" value="complaint" checked><span>' . yc_icon( 'circle-help' ) . 'شكوى</span></label><label><input type="radio" name="kind" value="suggestion"><span>' . yc_icon( 'thumbs-up' ) . 'اقتراح</span></label></div></fieldset>'
		. '<div class="y-two">' . yc_name_field() . yc_phone_field() . '</div>'
		. '<div class="y-two">' . yc_field( 'رقم الفاتورة أو العقد (اختياري)', 'invoice', array( 'maxlength' => 60, 'dir' => 'ltr' ) ) . yc_field( 'المدينة', 'city', array(), 'select', yc_cities() ) . '</div>'
		. yc_field( 'الخدمة', 'service', array(), 'select', wp_list_pluck( yc_services(), 0 ) )
		. yc_field( 'اكتب ما حدث أو ما تقترحه', 'message', array( 'rows' => 5, 'maxlength' => 2000, 'required' => true ), 'textarea' )
		. yc_form_close( 'أرسل الرسالة' );
}

/** طلب خدمة في ثلاث خطوات. بدون جافاسكربت تظهر الخطوات كلها في صفحة واحدة. */
function yc_order_wizard() {
	$pick = '';
	foreach ( yc_services() as $i => $s ) {
		$pick .= '<label><input type="radio" name="service" value="' . esc_attr( $s[0] ) . '" required><span>' . yc_icon( $s[1] ? $s[1] : 'sparkles' ) . esc_html( $s[0] ) . '</span></label>';
	}
	return yc_form_open( 'order', 'y-box y-wiz' )
		. '<ol class="y-prog"><li>الخدمة</li><li>المكان والموعد</li><li>بياناتك</li></ol>'
		. '<div class="y-step"><h2>ما الخدمة المطلوبة؟</h2><div class="y-pick">' . $pick . '</div></div>'
		. '<div class="y-step"><h2>أين ومتى؟</h2>'
		. yc_segment( 'الخدمة لـ', 'sector', array( 'منزل' => 'house', 'منشأة' => 'building-2' ) )
		. '<div class="y-two">' . yc_field( 'المدينة', 'city', array(), 'select', yc_cities() ) . yc_field( 'الحي', 'address', array( 'maxlength' => 120, 'placeholder' => 'مثال: ابن خلدون' ) ) . '</div>'
		. '<div class="y-two">' . yc_field( 'اليوم المناسب (اختياري)', 'day', array( 'type' => 'date' ) ) . yc_field( 'الوقت', 'time', array(), 'select', array( 'أي وقت', 'صباحًا', 'مساءً' ) ) . '</div>'
		. yc_field( 'تفاصيل تساعدنا في السعر (اختياري)', 'message', array( 'rows' => 3, 'maxlength' => 2000, 'placeholder' => 'المساحة، عدد الأدوار، سعة الخزان' ), 'textarea' ) . '</div>'
		. '<div class="y-step"><h2>كيف نتواصل معك؟</h2>' . yc_name_field() . yc_phone_field()
		. yc_segment( 'طريقة الرد', 'reply', array( 'واتساب' => 'message-circle', 'اتصال' => 'phone' ) ) . '</div>'
		. '<div class="y-bar"><button type="button" class="y-btn y-out" data-back>السابق</button><button type="button" class="y-btn y-red" data-next>التالي</button><button type="submit" class="y-btn y-red" data-send>أرسل الطلب</button></div>'
		. '<p class="y-msg" role="status"></p></form>';
}
