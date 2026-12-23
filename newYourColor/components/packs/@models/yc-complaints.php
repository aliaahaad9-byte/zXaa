<?php
defined( 'ABSPATH' ) || exit;

global $post;
echo '<main class="y">';
yc_page_head( $post, wp_strip_all_tags( yc_page_content( $post ) ) );
echo '<section class="y-sec"><div class="y-w"><div class="y-ord">' . yc_complaint_form() . yc_contact_aside( 'الموضوع عاجل؟', array( array( 'clock', 'ملاحظات الخدمة تُقبل خلال 24 ساعة من موعد الزيارة' ), array( 'file-text', 'رقم الفاتورة أو العقد يسرّع المتابعة' ), array( 'image', 'يمكنك إرسال الصور على الواتساب' ) ) ) . '</div></div></section></main>';
