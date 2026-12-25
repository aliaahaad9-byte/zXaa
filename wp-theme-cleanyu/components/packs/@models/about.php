<?php if ( ! defined( 'ABSPATH' ) ) { exit; }
/**
 * نموذج الصفحة: من نحن.
 * مقطع بيت بشكل شعار الشركة، وكل خدمة في مكانها منه، ثم مراحل العمل والضمان والفريق والفروع والبيانات الرسمية.
 */
global $post;
$h1    = trim( (string) get_post_meta( $post->ID, 'yx_h1', true ) );
$cr    = trim( (string) get_option( 'cr_number' ) );
$vat   = trim( (string) get_option( 'vat_number' ) );
$addr  = trim( wp_strip_all_tags( (string) get_option( 'Adress' ) ) );
$mail  = get_option( 'email' ) ? get_option( 'email' ) : ( get_option( 'Email' ) ? get_option( 'Email' ) : 'info@altnfez.com' );
$order = yx_url_by_template( 'order' );
$proj  = yx_url_by_template( 'projects' );
$biz   = yx_url_by_template( 'business' );
$calc  = yx_url_by_template( 'calculator' );
$tid   = yx_admin_find( 'team' );
$team  = $tid && 'publish' === get_post_status( $tid ) ? get_permalink( $tid ) : '';
$ex    = trim( (string) $post->post_excerpt );
$svc   = yx_services();

// نص المحرر يظهر في فقرة «من نحن»؛ النصوص القديمة التي تكرر أقسام الصفحة لا تُعرض مرتين
$story = trim( (string) $post->post_content );
if ( '' === trim( wp_strip_all_tags( $story ) ) || preg_match( '/ماذا نقدم|<style|\[wpcode/u', $story ) ) {
    $story = yx_about_text()['content'];
}

$more = function ( $kind, $label ) use ( $svc ) {
    return isset( $svc[ $kind ] ) ? '<a class="yx-lnk" href="' . esc_url( get_term_link( $svc[ $kind ] ) ) . '">' . esc_html( $label ) . yx_ic( 'ar' ) . '</a>' : '';
};
$list = function ( $a ) {
    $h = '';
    foreach ( $a as $title => $label ) {
        $h .= '<li>' . yx_post_link( $title, $label ) . '</li>';
    }
    return '<ul>' . $h . '</ul>';
};

echo yx_css( 'base', 'page', 'about' );
echo '<div class="yx yx-abt" style="--roof:url(' . esc_url( yx_img( 'ab-roof' ) ) . ')">';

/* الافتتاح */
echo '<section class="yx-a1"><div class="yx-w"><div class="yx-a1__t"><div class="yx-bc"><breadcrumb>'; Breadcrumb(); echo '</breadcrumb></div>';
echo '<h1>' . esc_html( '' !== $h1 ? $h1 : 'نعمل في البيوت السعودية منذ 2001' ) . '</h1>';
echo '<p>' . esc_html( '' !== $ex ? $ex : yx_about_text()['excerpt'] ) . '</p><div class="yx-a1__b">';
echo $order ? '<a class="yx-btn" href="' . esc_url( $order ) . '">اطلب معاينة</a>' : '';
echo $proj ? '<a class="yx-btn yx-btn--line" href="' . esc_url( $proj ) . '">شاهد أعمالنا</a>' : '';
echo '</div></div><div class="yx-a1__h"><img src="' . esc_url( yx_img( 'ab-hero' ) ) . '" width="1000" height="820" alt="فريق شركة التنفيذ أثناء تنظيف مجلس" fetchpriority="high"></div></div></section>';

/* من نحن */
echo '<section class="yx-a2"><div class="yx-w"><h2>لا نحدد السعر قبل أن نرى المكان، ولا نكتب في الضمان ما لا نستطيع الوفاء به.</h2><div class="yx-a2__p">' . wp_kses_post( wpautop( strip_shortcodes( $story ) ) ) . '</div></div></section>';

/* مقطع البيت: كل خدمة في مكانها */
echo '<section class="yx-a3"><div class="yx-w"><div class="yx-a3__i"><h2>أربع خدمات، كل واحدة في مكانها من البيت</h2><p>من السطح إلى ما تحت البلاط، شركة واحدة تعرف المكان كله.</p></div><div class="yx-hs">';
echo '<article class="yx-hs__r"><div><h3>على السطح: العزل</h3><p>نفحص السطح أو الخزان أولًا، ثم نختار النظام المناسب لنوعه.</p>' . $list( array( 'شركة عزل اسطح بالرياض' => 'عزل الأسطح', 'شركة عزل خزانات بالرياض' => 'عزل الخزانات', 'شركة عزل مواسير المياه بالرياض' => 'عزل المواسير', 'شركة عزل فوم بالرياض' => 'عزل الفوم' ) ) . $more( 'insulation', 'كل خدمات العزل' ) . '</div></article>';
echo '<article class="yx-hs__m"><img src="' . esc_url( yx_img( 'ab-clean' ) ) . '" width="720" height="513" loading="lazy" alt="تنظيف كنب في مجلس"><div><h3>في الغرف: التنظيف</h3><p>المنازل والكنب والسجاد والمجالس والمكيفات، والمطاعم والمكاتب والمدارس والمساجد والفنادق.</p>' . $list( array( 'افضل شركة تنظيف بالرياض' => 'تنظيف بالرياض', 'شركة تنظيف كنب بالرياض' => 'تنظيف الكنب', 'شركة تنظيف خزانات بالرياض' => 'تنظيف الخزانات', 'شركة تنظيف مكيفات بالرياض' => 'تنظيف المكيفات' ) ) . $more( 'clean', 'كل خدمات التنظيف' ) . '</div></article>';
echo '<article class="yx-hs__m"><img src="' . esc_url( yx_img( 's-villa' ) ) . '" width="620" height="530" loading="lazy" alt="رش مبيدات في مدخل فيلا"><div><h3>حول البيت: مكافحة الحشرات</h3><p>معاينة ثم خطة حسب نوع الحشرة والمكان، مع زيارات متابعة.</p>' . $list( array( 'شركة مكافحة حشرات بالرياض' => 'مكافحة الحشرات', 'شركة رش مبيدات بالرياض' => 'رش المبيدات', 'شركة مكافحة الفئران بالرياض' => 'مكافحة الفئران', 'شركة مكافحة الحمام بالرياض' => 'مكافحة الحمام' ) ) . $more( 'pest', 'كل خدمات المكافحة' ) . '</div></article>';
echo '<article class="yx-hs__g"><img src="' . esc_url( yx_img( 'ab-leak' ) ) . '" width="570" height="430" loading="lazy" alt="كشف تسربات المياه بجهاز في حمام"><div><h3>تحت البلاط: كشف التسربات والتسليك</h3><p>نفحص الشبكة ونحدد موضع التسرب قبل أي تكسير، ونسلك المجاري والمطابخ.</p>' . $list( array( 'شركة كشف تسربات المياه بالرياض | كشف بدون تكسير وتقرير معتمد' => 'كشف تسربات المياه', 'شركة تسليك مجاري بالرياض' => 'تسليك المجاري' ) ) . $more( 'leak', 'كل خدمات التسربات' ) . '</div></article>';
echo '</div></div></section>';

/* مراحل العمل + ما يُكتب في العرض */
echo '<section class="yx-a4"><div class="yx-w"><div><h2>من أول اتصال إلى ما بعد التسليم</h2><ol>';
foreach ( array(
    array( 'تتواصل معنا', 'بالهاتف أو واتساب أو من صفحة طلب الخدمة.' ),
    array( 'نعاين المكان', 'نحدد الحالة قبل أي سعر.' ),
    array( 'نرسل عرض السعر', 'مكتوبًا، بكل البنود التي تراها هنا.' ),
    array( 'ننفذ العمل', 'بإشراف رئيس الفريق المختص.' ),
    array( 'نتابع بعد التسليم', 'أي ملاحظة ضمن الضمان نعالجها.' ),
) as $s ) {
    echo '<li><h3>' . esc_html( $s[0] ) . '</h3><p>' . esc_html( $s[1] ) . '</p></li>';
}
echo '</ol></div><aside class="yx-a4__o"><h3>ماذا تجد في عرض السعر</h3><dl>';
foreach ( array( 'طريقة العمل' => 'كيف سننفذ الخدمة في مكانك', 'المادة' => 'اسم المادة المستخدمة', 'عدد الزيارات' => 'التنفيذ والمتابعة', 'مدة الضمان' => 'وشروطه وما لا يشمله', 'السعر' => 'محسوبًا بعد المعاينة' ) as $k => $v ) {
    echo '<dt>' . esc_html( $k ) . '</dt><dd>' . esc_html( $v ) . '</dd>';
}
echo '</dl>' . ( $calc ? '<a class="yx-lnk" href="' . esc_url( $calc ) . '">احسب تقديرًا أوليًا' . yx_ic( 'ar' ) . '</a>' : '' ) . '</aside></div></section>';

/* الضمان */
echo '<section class="yx-a5"><div class="yx-w"><div class="yx-a5__h"><h2>الضمان بالأرقام</h2><p>مكتوب في عرض السعر قبل أن نبدأ. إذا ظهرت ملاحظة خلال المدة نعيد العمل مجانًا، ونرد على طلبك خلال 48 ساعة.</p></div><ul>';
foreach ( array( array( '10', 'سنوات', 'عزل الأسطح' ), array( '10', 'سنوات', 'رش الدفان والنمل الأبيض في التربة' ), array( '6', 'أشهر', 'الحشرات الزاحفة والقوارض، مع 3 زيارات متابعة' ), array( '7', 'أيام', 'تنظيف الخزانات' ), array( '7', 'أيام', 'تسليك المجاري' ) ) as $x ) {
    echo '<li><b>' . esc_html( $x[0] ) . '<small>' . esc_html( $x[1] ) . '</small></b><span>' . esc_html( $x[2] ) . '</span></li>';
}
$pl = array();
foreach ( array( 'warranty' => 'سياسة الضمان', 'refund' => 'الإلغاء والاسترجاع', 'terms' => 'الشروط والأحكام' ) as $k => $l ) {
    $pp = yx_policy_pages();
    if ( isset( $pp[ $k ] ) ) {
        $pl[] = '<a class="yx-lnk" href="' . esc_url( $pp[ $k ]['url'] ) . '">' . esc_html( $l ) . '</a>';
    }
}
echo '</ul>' . ( $pl ? '<p class="yx-a5__l">' . implode( '', $pl ) . '</p>' : '' ) . '</div></section>';

/* الفريق */
$lead = array();
foreach ( yx_team() as $g ) {
    foreach ( $g['m'] as $m ) {
        if ( '' !== $m['i'] ) {
            $lead[] = $m;
        }
    }
}
if ( $lead ) {
    echo '<section class="yx-a6"><div class="yx-w"><div class="yx-a6__h"><h2>من يصل إليك</h2><p>' . (int) yx_team_count() . ' شخصًا في ' . count( yx_team() ) . ' أقسام، ولكل قسم رئيس مسؤول عن التنفيذ.</p>' . ( $team ? '<a class="yx-lnk" href="' . esc_url( $team ) . '">كل فريق العمل' . yx_ic( 'ar' ) . '</a>' : '' ) . '</div><ul>';
    foreach ( array_slice( $lead, 0, 5 ) as $m ) {
        echo '<li><img src="' . esc_url( $m['i'] ) . '" width="300" height="300" loading="lazy" alt="' . esc_attr( $m['n'] ) . '"><h3>' . esc_html( $m['n'] ) . '</h3><span>' . esc_html( $m['r'] ) . '</span></li>';
    }
    echo '</ul></div></section>';
}

/* الفروع */
$zones = array( 'r' => array( 'الرياض', 'المقر الرئيسي' ), 'e' => array( 'المنطقة الشرقية', 'فروع الدمام والخبر والقطيف' ), 'w' => array( 'المنطقة الغربية', 'فرعا جدة ومكة المكرمة' ) );
$by    = array();
$tel   = array();
foreach ( yx_cities() as $n => $c ) {
    $ct = yx_city_term( $c['terms'] );
    $u  = $ct ? get_term_link( $ct ) : '';
    $by[ $c['zone'] ][]  = $u && ! is_wp_error( $u ) ? '<a href="' . esc_url( $u ) . '">' . esc_html( $n ) . '</a>' : '<span>' . esc_html( $n ) . '</span>';
    $tel[ $c['zone'] ] = $c['tel'];
}
echo '<section class="yx-a7"><div class="yx-w"><h2>أين نعمل</h2><div class="yx-a7__g">';
foreach ( $zones as $z => $x ) {
    echo '<div><h3>' . esc_html( $x[0] ) . '</h3><p>' . esc_html( $x[1] ) . '</p><div class="yx-a7__c">' . implode( '', $by[ $z ] ) . '</div><div class="yx-a7__b"><a class="yx-btn" href="tel:' . esc_attr( $tel[ $z ] ) . '">' . yx_ic( 'p' ) . '<bdi>' . esc_html( $tel[ $z ] ) . '</bdi></a><a class="yx-btn yx-btn--wa" href="https://wa.me/' . esc_attr( yx_zone_wa( $z ) ) . '" target="_blank" rel="noopener" aria-label="واتساب ' . esc_attr( $x[0] ) . '">' . yx_ic( 'w' ) . '</a></div></div>';
}
echo '</div>' . ( $biz ? '<p class="yx-a7__z">لديك مطعم أو مكتب أو مدرسة أو مجمع سكني؟ نوفر عقودًا دورية للتنظيف والمكافحة. <a class="yx-lnk" href="' . esc_url( $biz ) . '">قطاع الأعمال' . yx_ic( 'ar' ) . '</a></p>' : '' ) . '</div></section>';

/* البيانات الرسمية */
$cert = get_posts( array( 'post_type' => 'page', 'post_status' => 'publish', 'title' => 'الاعتمادات والتراخيص', 'posts_per_page' => 1, 'no_found_rows' => true ) );
$rows = array_filter( array(
    'السجل التجاري' => $cr ? '<bdi>' . esc_html( $cr ) . '</bdi>' : '',
    'الرقم الضريبي' => $vat ? '<bdi>' . esc_html( $vat ) . '</bdi>' : '',
    'المقر الرئيسي' => esc_html( $addr ),
    'ساعات العمل'   => '<span>السبت إلى الخميس: 9 ص – 11 م</span><span>الجمعة: 2 ظ – 11 م</span>',
    'البريد الرسمي' => '<a href="mailto:' . esc_attr( $mail ) . '"><bdi>' . esc_html( $mail ) . '</bdi></a>',
    'الوثائق'       => $cert ? '<a href="' . esc_url( get_permalink( $cert[0] ) ) . '">الاعتمادات والتراخيص</a>' : '',
) );
echo '<section class="yx-a8"><div class="yx-w"><h2>البيانات الرسمية</h2><dl>';
foreach ( $rows as $k => $v ) {
    echo '<div><dt>' . esc_html( $k ) . '</dt><dd>' . $v . '</dd></div>';
}
echo '</dl></div></section></div>';
