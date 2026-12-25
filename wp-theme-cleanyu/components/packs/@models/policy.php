<?php if ( ! defined( 'ABSPATH' ) ) { exit; }
/** نموذج الصفحة: سياسة — ملخص، وفهرس تلقائي من عناوين H2، وجداول تتكيف مع الجوال. */
global $post;
$html = apply_filters( 'the_content', $post->post_content );
$html = preg_replace( '/<div[^>]*id="ez-toc-container".*?<\/nav>\s*<\/div>/is', '', $html );

// الملخص يُعرض قبل الأقسام
$sum = '';
if ( preg_match( '/<div class="yx-sum">.*?<\/ul>\s*<\/div>/is', $html, $m ) ) {
    $sum  = $m[0];
    $html = str_replace( $m[0], '', $html );
}

// الجداول: عنوان العمود يظهر بجانب القيمة على الجوال
$html = preg_replace_callback( '/<table\b.*?<\/table>/is', function ( $t ) {
    preg_match_all( '/<th\b[^>]*>(.*?)<\/th>/is', $t[0], $h );
    $h = array_map( 'wp_strip_all_tags', $h[1] );
    $o = preg_replace_callback( '/<tr\b[^>]*>.*?<\/tr>/is', function ( $r ) use ( $h ) {
        $i = -1;
        return preg_replace_callback( '/<td\b(?![^>]*data-l)([^>]*)>/i', function ( $d ) use ( $h, &$i ) {
            $i++;
            return '<td' . $d[1] . ( $i > 0 && isset( $h[ $i ] ) ? ' data-l="' . esc_attr( $h[ $i ] ) . '"' : '' ) . '>';
        }, $r[0] );
    }, $t[0] );
    return preg_replace( '/<table\b[^>]*>/i', '<table class="yx-tb">', $o, 1 );
}, $html );

// الأقسام
$parts = preg_split( '/(?=<h2\b)/i', $html );
$secs  = array();
$lead  = '';
foreach ( $parts as $p ) {
    if ( preg_match( '/^<h2\b[^>]*>(.*?)<\/h2>(.*)$/is', $p, $m ) ) {
        $secs[] = array( wp_strip_all_tags( $m[1] ), $m[2] );
    } else {
        $lead .= $p;
    }
}
$all = yx_policy_pages();
$n   = count( $secs );

echo yx_css( 'base', 'page', 'policy' );
echo '<div class="yx yx-pol"><div class="yx-ph"><div class="yx-w">';
echo '<div class="yx-bc"><breadcrumb>'; Breadcrumb(); echo '</breadcrumb></div>';
echo '<h1>' . esc_html( get_the_title( $post ) ) . '</h1>';
if ( '' !== trim( $post->post_excerpt ) ) {
    echo '<p class="yx-ld">' . esc_html( $post->post_excerpt ) . '</p>';
}
echo '<div class="yx-po__m"><span>آخر تحديث: <time datetime="' . esc_attr( get_post_modified_time( 'c', true, $post ) ) . '">' . esc_html( date_i18n( 'j F Y', get_post_modified_time( 'U', false, $post ) ) ) . '</time></span></div>';
echo '</div></div><div class="yx-po"><div class="yx-w">';
if ( $n > 1 ) {
    $toc = '';
    foreach ( $secs as $i => $s ) {
        $toc .= '<a href="#s' . ( $i + 1 ) . '">' . esc_html( $s[0] ) . '</a>';
    }
    echo '<aside class="yx-po__n" aria-label="في هذه الصفحة"><b>في هذه الصفحة</b>' . $toc . '</aside>';
    echo '<details class="yx-toc"><summary>محتويات الصفحة' . yx_ic( 'ch' ) . '</summary>' . $toc . '</details>';
} else {
    echo '<div></div>';
}
echo '<div>' . $sum;
if ( '' !== trim( wp_strip_all_tags( $lead ) ) ) {
    echo '<div class="yx-art">' . $lead . '</div>';
}
foreach ( $secs as $i => $s ) {
    echo '<section class="yx-art" id="s' . ( $i + 1 ) . '"><h2><span aria-hidden="true">' . ( $i + 1 ) . '</span>' . esc_html( $s[0] ) . '</h2>' . $s[1] . '</section>';
}
$other = array_filter( $all, function ( $x ) use ( $post ) {
    return (int) $x['id'] !== (int) $post->ID;
} );
if ( $other ) {
    echo '<nav class="yx-po__x" aria-label="بقية السياسات"><h2>بقية السياسات</h2>';
    foreach ( $other as $x ) {
        echo '<a href="' . esc_url( $x['url'] ) . '">' . esc_html( $x['title'] ) . '</a>';
    }
    echo '</nav>';
}
echo '</div></div></div></div>' . yx_js( 'policy' );
