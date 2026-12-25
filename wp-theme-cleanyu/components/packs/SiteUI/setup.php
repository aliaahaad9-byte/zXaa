<?php
/**
 * واجهة الموقع: الهيدر، الهيرو، ودجت المدن، قوالب السياسات ومن نحن، والترقيم.
 *
 * - كل الأنماط مضمّنة ومحصورة تحت .yx حتى لا يتأثر main.css ولا بقية الصفحات.
 * - روابط الاتصال والواتساب <a> عادية ليعدّها تتبع المكالمات كما هو (لا يُمس هنا).
 */
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/** إعدادات الواجهة مع القيم الافتراضية */
function yx_opt( $k ) {
    $d = array(
        'header'  => 1,
        'phone_e' => '0556072931',
        'phone_w' => '0561676850',
        'wa_e'    => '',
        'wa_w'    => '',
    );
    $o = get_option( 'yx_options' );
    $o = is_array( $o ) ? $o : array();
    return isset( $o[ $k ] ) && '' !== $o[ $k ] ? $o[ $k ] : $d[ $k ];
}

function yx_ic( $k, $cls = '' ) {
    static $i = null;
    if ( null === $i ) {
        $i = require __DIR__ . '/icons.php';
    }
    return isset( $i[ $k ] ) ? '<svg class="yx-ic' . ( $cls ? ' ' . esc_attr( $cls ) : '' ) . '" viewBox="0 0 24 24" aria-hidden="true" focusable="false">' . $i[ $k ] . '</svg>' : '';
}

/** يطبع ملفات CSS المطلوبة مرة واحدة لكل صفحة */
function yx_css() {
    static $done = array();
    $out = '';
    foreach ( func_get_args() as $f ) {
        if ( isset( $done[ $f ] ) ) {
            continue;
        }
        $done[ $f ] = 1;
        $p = __DIR__ . '/css/' . $f . '.css';
        if ( is_readable( $p ) ) {
            $out .= file_get_contents( $p );
        }
    }
    return '' === $out ? '' : '<style>' . $out . '</style>';
}

function yx_js( $f ) {
    $p = __DIR__ . '/js/' . $f . '.js';
    return is_readable( $p ) ? '<script>' . file_get_contents( $p ) . '</script>' : '';
}

function yx_img( $f ) {
    $p = __DIR__ . '/img/' . $f . '.webp';
    return get_template_directory_uri() . '/components/packs/SiteUI/img/' . $f . '.webp?v=' . ( is_readable( $p ) ? filemtime( $p ) : 1 );
}

function yx_phone() {
    $p = preg_replace( '/[^\d+]/', '', (string) get_option( 'Phone' ) );
    return '' !== $p ? $p : '0503317073';
}

/** رقم واتساب بصيغة دولية بلا علامات */
function yx_wa( $raw = '' ) {
    $n = preg_replace( '/\D/', '', (string) ( '' !== $raw ? $raw : get_option( 'Whatsapp' ) ) );
    if ( '' === $n ) {
        return '966503317073';
    }
    $n = preg_replace( '/^00/', '', $n );
    return 0 === strpos( $n, '0' ) ? '966' . substr( $n, 1 ) : $n;
}

/** واتساب المنطقة: رقم الواتساب المحفوظ لها، وإلا هاتف الفرع نفسه */
function yx_zone_wa( $z ) {
    if ( 'e' !== $z && 'w' !== $z ) {
        return yx_wa();
    }
    $n = yx_opt( 'wa_' . $z );
    return yx_wa( $n ? $n : yx_opt( 'phone_' . $z ) );
}

/** منطقة المدينة: e الشرقية، w الغربية، r الرياض وما عداها */
function yx_city_zone( $name ) {
    static $m = null;
    if ( null === $m ) {
        $m = array();
        foreach ( yx_cities() as $n => $c ) {
            foreach ( array_merge( array( $n ), $c['terms'] ) as $t ) {
                $m[ yx_norm( $t ) ] = $c['zone'];
            }
        }
        foreach ( array( 'الظهران', 'الجبيل', 'رأس تنورة', 'صفوى', 'عنك', 'بقيق', 'الخفجي', 'حفر الباطن', 'الهفوف', 'المبرز' ) as $t ) {
            $m[ yx_norm( $t ) ] = 'e';
        }
        foreach ( array( 'الطائف', 'ينبع', 'رابغ', 'المدينة', 'مكه' ) as $t ) {
            $m[ yx_norm( $t ) ] = 'w';
        }
    }
    $k = yx_norm( $name );
    return isset( $m[ $k ] ) ? $m[ $k ] : 'r';
}

/** سمة data-wa لاختيار المدينة في النماذج؛ فارغة عندما يبقى الطلب على رقم النموذج الأساسي */
function yx_city_attr( $name ) {
    $z = yx_city_zone( $name );
    return 'r' === $z ? '' : ' data-wa="' . esc_attr( yx_zone_wa( $z ) ) . '"';
}

/** رابط أول صفحة منشورة تستخدم نموذجًا معيّنًا */
function yx_page_by_template( $tpl ) {
    static $c = array();
    if ( ! isset( $c[ $tpl ] ) ) {
        $p = get_posts( array( 'post_type' => 'page', 'post_status' => 'publish', 'posts_per_page' => 1, 'orderby' => 'ID', 'order' => 'ASC', 'fields' => 'ids', 'meta_key' => 'template', 'meta_value' => $tpl, 'no_found_rows' => true ) );
        $c[ $tpl ] = $p ? (int) $p[0] : 0;
    }
    return $c[ $tpl ];
}

function yx_url_by_template( $tpl, $fallback = '' ) {
    $id = yx_page_by_template( $tpl );
    return $id ? get_permalink( $id ) : $fallback;
}

/** الاسم المختصر للخدمة: «خدمات التنظيف» ← «التنظيف» */
function yx_short( $name ) {
    return trim( preg_replace( '/^خدمات\s+/u', '', (string) $name ) );
}

/** نوع الخدمة من اسمها: يحدد اللون والصورة */
function yx_kind( $name ) {
    foreach ( array( 'clean' => 'تنظيف', 'pest' => 'حشرات', 'insulation' => 'عزل', 'leak' => 'تسرب' ) as $k => $w ) {
        if ( false !== mb_strpos( $name, $w ) ) {
            return $k;
        }
    }
    return 'other';
}

/** المدن: الهاتف والوصف والخدمات (اسم الخدمة => مقطع البحث في عناوين المقالات) */
function yx_cities() {
    $r = yx_phone();
    $e = yx_opt( 'phone_e' );
    $w = yx_opt( 'phone_w' );
    return array(
        'الرياض'         => array( 'tel' => $r, 'zone' => 'r', 'note' => 'المقر الرئيسي، شارع التخصصي، حي العليا', 'in' => 'بالرياض', 'terms' => array( 'الرياض' ) ),
        'جدة'            => array( 'tel' => $w, 'zone' => 'w', 'note' => 'فرع المنطقة الغربية', 'in' => 'بجدة', 'terms' => array( 'جدة' ) ),
        'مكة المكرمة'    => array( 'tel' => $w, 'zone' => 'w', 'note' => 'فرع المنطقة الغربية', 'in' => 'بمكة', 'terms' => array( 'مكة', 'مكة المكرمة' ) ),
        'المدينة المنورة' => array( 'tel' => $w, 'zone' => 'w', 'note' => 'يخدمها فرع المنطقة الغربية', 'in' => 'بالمدينة المنورة', 'terms' => array( 'المدينة المنورة' ) ),
        'الدمام'         => array( 'tel' => $e, 'zone' => 'e', 'note' => 'فرع المنطقة الشرقية', 'in' => 'بالدمام', 'terms' => array( 'الدمام' ) ),
        'الخبر'          => array( 'tel' => $e, 'zone' => 'e', 'note' => 'فرع المنطقة الشرقية', 'in' => 'بالخبر', 'terms' => array( 'الخبر' ) ),
        'القطيف'         => array( 'tel' => $e, 'zone' => 'e', 'note' => 'فرع المنطقة الشرقية', 'in' => 'بالقطيف', 'terms' => array( 'القطيف' ) ),
        'سيهات'          => array( 'tel' => $e, 'zone' => 'e', 'note' => 'يخدمها فرع المنطقة الشرقية', 'in' => 'بسيهات', 'terms' => array( 'سيهات' ) ),
        'الأحساء'        => array( 'tel' => $e, 'zone' => 'e', 'note' => 'يخدمها فرع المنطقة الشرقية', 'in' => 'بالاحساء', 'terms' => array( 'الأحساء', 'الاحساء' ) ),
    );
}

/** يحذف الهمزات حتى تتطابق «الأحساء» و«الاحساء» */
function yx_norm( $s ) {
    return trim( str_replace( array( 'أ', 'إ', 'آ', 'ى', 'ة' ), array( 'ا', 'ا', 'ا', 'ي', 'ه' ), (string) $s ) );
}

function yx_city_term( $names ) {
    if ( ! taxonomy_exists( 'country' ) ) {
        return null;
    }
    foreach ( (array) $names as $n ) {
        $t = get_term_by( 'name', $n, 'country' );
        if ( $t && ! is_wp_error( $t ) ) {
            return $t;
        }
    }
    return null;
}

/** أقسام الخدمات الأربعة بترتيب ثابت */
function yx_services() {
    static $out = null;
    if ( null !== $out ) {
        return $out;
    }
    $out   = array();
    $terms = get_terms( array( 'taxonomy' => 'category', 'hide_empty' => true, 'parent' => 0 ) );
    foreach ( array( 'clean', 'pest', 'insulation', 'leak' ) as $k ) {
        foreach ( is_array( $terms ) ? $terms : array() as $t ) {
            if ( yx_kind( $t->name ) === $k ) {
                $out[ $k ] = $t;
                break;
            }
        }
    }
    return $out;
}

/** رابط الترقيم داخل صفحات القوائم — روابط حقيقية قابلة للزحف */
function yx_pager( $total, $current ) {
    $total   = (int) $total;
    $current = max( 1, (int) $current );
    if ( $total < 2 ) {
        return '';
    }
    $url = function ( $n ) {
        return esc_url( get_pagenum_link( $n, false ) );
    };
    $show = array();
    for ( $i = 1; $i <= $total; $i++ ) {
        if ( 1 === $i || $i === $total || abs( $i - $current ) <= 1 || ( $current < 3 && $i <= 3 ) ) {
            $show[] = $i;
        }
    }
    $h  = yx_css( 'base', 'pager' ) . '<nav class="yx yx-pn" aria-label="صفحات المقالات">';
    $h .= $current > 1 ? '<a class="yx-nx" rel="prev" href="' . $url( $current - 1 ) . '" aria-label="الصفحة السابقة">' . yx_ic( 'bk' ) . '<span>السابق</span></a>' : '';
    $p = 0;
    foreach ( $show as $i ) {
        if ( $i - $p > 1 ) {
            $h .= '<span aria-hidden="true">…</span>';
        }
        $h .= $i === $current ? '<span aria-current="page">' . $i . '</span>' : '<a href="' . $url( $i ) . '">' . $i . '</a>';
        $p  = $i;
    }
    $h .= $current < $total ? '<a class="yx-nx" rel="next" href="' . $url( $current + 1 ) . '" aria-label="الصفحة التالية"><span>التالي</span>' . yx_ic( 'ar' ) . '</a>' : '';
    return $h . '</nav>';
}

/* صور بطاقات المقالات: الإطار بنسبة الصورة نفسها (370×246) فتظهر كاملة بلا قص */
add_action( 'wp_head', function () {
    echo '<style>.-GridItem-2 .-GridItem-2--ThumbBox{position:relative;height:auto;aspect-ratio:370/246}.-GridItem-2 .-GridItem-2--ThumbBox>a,.-GridItem-2 .-GridItem-2--ThumbBox>a img{position:absolute;inset:0;width:100%;height:100%}</style>';
}, 99 );

/* عدد المقالات في الأرشيفات يطابق إعداد القالب حتى لا تظهر 404 في الصفحات التالية */
add_action( 'pre_get_posts', function ( $q ) {
    if ( is_admin() || ! $q->is_main_query() || ! ( $q->is_author() || $q->is_category() || $q->is_tag() || $q->is_tax( 'country' ) ) ) {
        return;
    }
    $per = (int) get_option( 'posts_per' );
    $q->set( 'posts_per_page', $per > 0 ? $per : 25 );
    $q->set( 'post_type', 'post' );
} );

/* صفحات المدونة المرقّمة: canonical وعنوان خاص بكل صفحة، وصفحات التصفية لا تُفهرس */
function yx_blog_state() {
    if ( ! is_page() || 'news' !== get_post_meta( get_queried_object_id(), 'template', true ) ) {
        return null;
    }
    return array(
        'paged' => max( 1, (int) get_query_var( 'paged' ) ),
        'topic' => isset( $_GET['topic'] ) && is_string( $_GET['topic'] ) ? absint( $_GET['topic'] ) : 0,
    );
}
add_filter( 'rank_math/frontend/canonical', function ( $c ) {
    $b = yx_blog_state();
    return $b && $b['paged'] > 1 ? user_trailingslashit( trailingslashit( get_permalink( get_queried_object_id() ) ) . 'page/' . $b['paged'] ) : $c;
} );
add_filter( 'rank_math/frontend/title', function ( $t ) {
    $b = yx_blog_state();
    return $b && $b['paged'] > 1 && false === mb_strpos( $t, 'صفحة ' . $b['paged'] ) ? $t . ' - صفحة ' . $b['paged'] : $t;
} );
add_filter( 'rank_math/frontend/robots', function ( $r ) {
    $b = yx_blog_state();
    if ( $b && $b['topic'] && is_array( $r ) ) {
        $r['index'] = 'noindex';
    }
    return $r;
} );

require __DIR__ . '/header.php';
require __DIR__ . '/policies.php';
require __DIR__ . '/team.php';
require __DIR__ . '/admin.php';
