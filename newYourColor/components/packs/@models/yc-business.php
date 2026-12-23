<?php
defined( 'ABSPATH' ) || exit;

global $post;
$yc_wa  = yc_wa_url( 'السلام عليكم، أحتاج خدمة لمنشأة' );
$yc_fac = yc_facilities_default();
echo '<main><div class="y">';
yc_page_head( $post, wp_strip_all_tags( yc_page_content( $post ) ), '<a class="y-btn" href="#y-biz">اطلب معاينة لمنشأتك</a>' . ( $yc_wa ? '<a class="y-btn y-out" href="' . esc_url( $yc_wa ) . '" target="_blank" rel="nofollow noopener noreferrer" data-call="whatsapp">واتساب</a>' : '' ) );
echo '<section class="y-sec"><div class="y-w"><div class="y-hd"><h2>ما الذي تحتاجه منشأتك؟</h2></div><div class="y-rows">';
$yc_links = yc_is_amset() ? array( 'المدارس والجامعات' => 1110, 'المصانع والمستودعات' => 996, 'المطاعم' => 1126 ) : array();
foreach ( $yc_fac as $yc_f ) {
	$yc_u = isset( $yc_links[ $yc_f['title'] ] ) ? yc_link( $yc_links[ $yc_f['title'] ] ) : '';
	echo '<article><span class="y-ic">' . yc_icon( $yc_f['icon'] ) . '</span><h3>' . esc_html( $yc_f['title'] ) . '</h3><p>' . esc_html( $yc_f['need'] ) . '</p>' . ( $yc_u ? '<a href="' . esc_url( $yc_u ) . '">تفاصيل الخدمة</a>' : '' ) . '</article>';
}
echo '</div></div></section></div>';
yc_section( 'YC_Widget_Contracts', array( 'link' => '#y-biz' ) );
echo '<div class="y"><section class="y-sec"><div class="y-w"><div class="y-hd"><h2>من الطلب إلى الفاتورة</h2></div><ol class="y-stp"><li><h3>ترسل بيانات المنشأة</h3><p>النشاط والمدينة والمطلوب.</p></li><li><h3>نعاين الموقع</h3><p>نحدد المساحة والأسطح والأوقات المناسبة.</p></li><li><h3>يصلك السعر مكتوبًا</h3><p>لزيارة واحدة أو لعقد دوري.</p></li><li><h3>التنفيذ والفاتورة</h3><p>تستلم العمل مع المشرف وتصلك الفاتورة الضريبية.</p></li></ol></div></section>';
echo '<section class="y-sec y-grey" id="y-biz"><div class="y-w"><div class="y-hd"><h2>أرسل بيانات منشأتك</h2></div><div class="y-ord">' . yc_business_form( wp_list_pluck( $yc_fac, 'title' ) ) . yc_contact_aside( 'تفضل التواصل مباشرة؟', array( array( 'clipboard-check', 'عرض سعر مكتوب بعد المعاينة' ), array( 'receipt-text', 'فاتورة ضريبية لكل خدمة' ), array( 'calendar-check', 'مواعيد خارج ساعات العمل عند الحاجة' ) ) ) . '</div></div></section></div>';
yc_section( 'YC_Widget_Trust' );
echo '</main>';
