<?php if ( ! defined( 'ABSPATH' ) ) { exit; }
/** نموذج الصفحة: من نحن — مقدمة، ونص الصفحة، ورؤساء الفرق، والبيانات الرسمية. */
global $post;
$html = apply_filters( 'the_content', $post->post_content );
$html = preg_replace( '/<div[^>]*id="ez-toc-container".*?<\/nav>\s*<\/div>/is', '', $html );
$thumb = get_the_post_thumbnail_url( $post->ID, 'large' );
$h1    = trim( (string) get_post_meta( $post->ID, 'yx_h1', true ) );
$cr    = trim( (string) get_option( 'cr_number' ) );
$vat   = trim( (string) get_option( 'vat_number' ) );
$addr  = trim( wp_strip_all_tags( (string) get_option( 'Adress' ) ) );
$mail  = get_option( 'email' ) ? get_option( 'email' ) : ( get_option( 'Email' ) ? get_option( 'Email' ) : 'info@altnfez.com' );
$team  = get_posts( array( 'post_type' => 'page', 'post_status' => 'publish', 'name' => 'work-team', 'posts_per_page' => 1, 'no_found_rows' => true ) );

echo yx_css( 'base', 'page', 'policy', 'about' );
echo '<div class="yx yx-abt"><section class="yx-ab1"><div class="yx-w"><div>';
echo '<div class="yx-bc"><breadcrumb>'; Breadcrumb(); echo '</breadcrumb></div>';
echo '<h1>' . esc_html( '' !== $h1 ? $h1 : 'نعمل في البيوت السعودية منذ 2001' ) . '</h1>';
echo '<p>' . esc_html( '' !== trim( $post->post_excerpt ) ? $post->post_excerpt : 'شركة التنفيذ شركة سعودية مقرها حي العليا بالرياض، ونعمل في أربعة مجالات: التنظيف، ومكافحة الحشرات، والعزل، وكشف التسربات. نخدم البيوت والمنشآت في تسع مدن.' ) . '</p>';
echo '</div><img src="' . esc_url( $thumb ? $thumb : yx_img( 'about' ) ) . '" width="560" height="448" alt="فريق شركة التنفيذ أثناء العمل" fetchpriority="high"></div></section>';
echo '<section class="yx-rule"><div class="yx-w"><p>نعاين المكان أولًا، ونكتب السعر والطريقة والضمان قبل أن نبدأ العمل.</p></div></section>';
if ( '' !== trim( wp_strip_all_tags( $html ) ) ) {
    echo '<section class="yx-abt__c"><div class="yx-w"><div class="yx-art">' . $html . '</div></div></section>';
}
echo '<section class="yx-ld4"><div class="yx-w"><h2>من يقود الفرق</h2><div class="yx-tm">';
foreach ( array( array( 'team-ahmed', 'أحمد السيد', 'رئيس فريق التنظيف العام' ), array( 'team-khaled', 'خالد الشمري', 'رئيس فريق مكافحة الحشرات' ), array( 'team-yasser', 'ياسر التميمي', 'رئيس فرق العزل' ), array( 'team-saad', 'سعد البقعمي', 'متخصص تسليك المجاري' ) ) as $t ) {
    echo '<div><img src="' . esc_url( yx_img( $t[0] ) ) . '" width="300" height="300" loading="lazy" alt="' . esc_attr( $t[1] ) . '"><b>' . esc_html( $t[1] ) . '</b><span>' . esc_html( $t[2] ) . '</span></div>';
}
echo '</div>' . ( $team ? '<a class="yx-lnk" href="' . esc_url( get_permalink( $team[0] ) ) . '">كل فريق العمل' . yx_ic( 'ar' ) . '</a>' : '' ) . '</div></section>';
$rows = array_filter( array(
    'السجل التجاري'  => $cr ? '<bdi>' . esc_html( $cr ) . '</bdi>' : '',
    'الرقم الضريبي'  => $vat ? '<bdi>' . esc_html( $vat ) . '</bdi>' : '',
    'المقر الرئيسي'  => esc_html( $addr ),
    'الفروع'         => 'الدمام، الخبر، القطيف، جدة، مكة المكرمة',
    'ساعات العمل'    => 'السبت إلى الخميس 9 ص – 11 م، الجمعة 2 ظ – 11 م',
    'الهاتف'         => '<a href="tel:' . esc_attr( yx_phone() ) . '"><bdi>' . esc_html( yx_phone() ) . '</bdi></a>',
    'البريد الرسمي'  => '<a href="mailto:' . esc_attr( $mail ) . '"><bdi>' . esc_html( $mail ) . '</bdi></a>',
) );
echo '<section class="yx-off"><div class="yx-w"><h2>البيانات الرسمية</h2><dl>';
foreach ( $rows as $k => $v ) {
    echo '<dt>' . esc_html( $k ) . '</dt><dd>' . $v . '</dd>';
}
echo '</dl></div></section></div>';
