<?php if ( ! defined( 'ABSPATH' ) ) { exit; }
/** نموذج الصفحة: فريق العمل — القائمة من «واجهة الموقع ← فريق العمل». */
global $post;
$team = yx_team();
$h1   = trim( (string) get_post_meta( $post->ID, 'yx_h1', true ) );
$ex   = trim( (string) $post->post_excerpt );
$txt  = trim( (string) $post->post_content );
$t    = yx_team_text();
$pic  = function ( $m, $size ) {
    if ( '' !== $m['i'] ) {
        return '<img src="' . esc_url( $m['i'] ) . '" width="' . (int) $size . '" height="' . (int) $size . '" loading="lazy" alt="' . esc_attr( $m['n'] ) . '">';
    }
    // بلا صورة: أول حرف من الاسم
    return '<i class="yx-tav" aria-hidden="true">' . esc_html( mb_substr( preg_replace( '/^ال/u', '', $m['n'] ), 0, 1 ) ) . '</i>';
};

echo yx_css( 'base', 'page', 'team' );
echo '<div class="yx yx-team"><section class="yx-ph"><div class="yx-w"><div class="yx-bc"><breadcrumb>'; Breadcrumb(); echo '</breadcrumb></div>';
echo '<h1>' . esc_html( '' !== $h1 ? $h1 : get_the_title( $post ) ) . '</h1><p class="yx-ld">' . esc_html( '' !== $ex ? $ex : $t['excerpt'] ) . '</p>';
echo '<nav class="yx-tj" aria-label="أقسام الفريق">';
foreach ( $team as $i => $g ) {
    echo '<a href="#yx-g' . (int) $i . '">' . esc_html( $g['t'] ) . '</a>';
}
echo '</nav></div></section>';
if ( '' !== trim( wp_strip_all_tags( strip_shortcodes( $txt ) ) ) && false === strpos( $txt, '<style' ) ) {
    echo '<section class="yx-tx"><div class="yx-w">' . wp_kses_post( wpautop( strip_shortcodes( $txt ) ) ) . '</div></section>';
}
echo '<div class="yx-w yx-tgs">';
foreach ( $team as $i => $g ) {
    echo '<section class="yx-tg" id="yx-g' . (int) $i . '"><h2>' . esc_html( $g['t'] ) . '</h2><ul>';
    foreach ( $g['m'] as $m ) {
        echo '<li' . ( preg_match( '/^(رئيس|مدير|المؤسس|نائب)/u', $m['r'] ) ? ' class="ld"' : '' ) . '>' . $pic( $m, 88 ) . '<div><h3>' . esc_html( $m['n'] ) . '</h3><b>' . esc_html( $m['r'] ) . '</b>' . ( '' !== $m['d'] ? '<p>' . esc_html( $m['d'] ) . '</p>' : '' ) . '</div></li>';
    }
    echo '</ul></section>';
}
echo '</div>';
$order = yx_url_by_template( 'order' );
$about = yx_url_by_template( 'about' );
echo '<section class="yx-tc"><div class="yx-w"><h2>تحتاج أحد هؤلاء في بيتك أو منشأتك؟</h2><div>';
echo '<a class="yx-btn" href="' . esc_url( 'tel:' . yx_phone() ) . '">' . yx_ic( 'p' ) . 'اتصل بنا</a>';
echo $order ? '<a class="yx-btn yx-btn--line" href="' . esc_url( $order ) . '">اطلب خدمتك</a>' : '';
echo $about ? '<a class="yx-lnk" href="' . esc_url( $about ) . '">تعرف على الشركة' . yx_ic( 'ar' ) . '</a>' : '';
echo '</div></div></section></div>';
