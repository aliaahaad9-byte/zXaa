<?php
defined( 'ABSPATH' ) || exit;
/**
 * أقسام الموقع الجديدة: الهيدر، نموذج عرض السعر، ودجات الرئيسية، الصفحات الرسمية، وتقييمات جوجل.
 */
define( 'YC_SEC_DIR', get_template_directory() . '/components/packs/Sections/' );
define( 'YC_SEC_URL', get_template_directory_uri() . '/components/packs/Sections/' );

require YC_SEC_DIR . 'inc/helpers.php';
require YC_SEC_DIR . 'inc/forms.php';
require YC_SEC_DIR . 'inc/header.php';
require YC_SEC_DIR . 'inc/reviews.php';
require YC_SEC_DIR . 'inc/widgets.php';
require YC_SEC_DIR . 'inc/pages.php';

/* محرر الودجات الكلاسيكي: ودجات القالب لا تعمل داخل محرر المكوّنات */
add_filter( 'use_widgets_block_editor', '__return_false' );
