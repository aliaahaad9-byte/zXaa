<?php
defined( 'ABSPATH' ) || exit;

global $post;
$yc_text = yc_page_content( $post );
echo '<main class="y">';
yc_page_head( $post, 'اختر الخدمة، ثم المكان والموعد، ثم رقمك.' );
echo '<section class="y-sec"><div class="y-w"><div class="y-ord">' . yc_order_wizard() . yc_contact_aside( 'أسرع عبر الهاتف', array( array( 'image', 'أرسل صور المكان على الواتساب لتحديد السعر أسرع' ), array( 'clipboard-check', 'يصلك السعر مكتوبًا قبل بدء العمل' ), array( 'receipt-text', 'تحصل على فاتورة' ) ) ) . '</div></div></section>';
echo $yc_text !== '' ? '<section class="y-sec"><div class="y-w"><div class="y-txt">' . $yc_text . '</div></div></section>' : '';
echo '</main>';
