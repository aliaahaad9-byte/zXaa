<?php
/** الهيدر الجديد: يُبنى من «القائمة الثابتة» نفسها، فتبقى الإدارة من المظهر ← القوائم. */
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * يحوّل القائمة إلى أقسام:
 *  - عناصر التصنيفات ← تبويبات «خدماتنا»، والعناوين (#) داخلها ← أعمدة.
 *  - بقية العناصر ← روابط أو قوائم منسدلة بترتيب منطقي.
 */
function yx_nav_tree() {
    $loc   = get_nav_menu_locations();
    $items = ! empty( $loc['home-menu'] ) ? wp_get_nav_menu_items( $loc['home-menu'] ) : array();
    $kids  = array();
    foreach ( is_array( $items ) ? $items : array() as $it ) {
        $kids[ (int) $it->menu_item_parent ][] = $it;
    }
    $is_head = function ( $it ) {
        return 'custom' === $it->type && in_array( trim( $it->url ), array( '', '#' ), true );
    };
    $groups = function ( $id ) use ( $kids, $is_head ) {
        $g   = array();
        $cur = -1;
        foreach ( isset( $kids[ $id ] ) ? $kids[ $id ] : array() as $k ) {
            if ( $is_head( $k ) ) {
                $g[] = array( 't' => $k->title, 'l' => array() );
                $cur = count( $g ) - 1;
                foreach ( isset( $kids[ $k->ID ] ) ? $kids[ $k->ID ] : array() as $s ) {
                    $g[ $cur ]['l'][] = array( $s->title, $s->url );
                }
                continue;
            }
            if ( $cur < 0 ) {
                $g[] = array( 't' => '', 'l' => array() );
                $cur = 0;
            }
            $g[ $cur ]['l'][] = array( $k->title, $k->url );
        }
        return array_values( array_filter( $g, function ( $x ) {
            return ! empty( $x['l'] );
        } ) );
    };

    $tree  = array( 'services' => array(), 'top' => array(), 'order' => '' );
    $rank  = array( 'price' => 10, 'projects' => 20, 'business' => 30, 'city' => 40, 'company' => 50 );
    $n     = 0;
    $added = array();
    foreach ( isset( $kids[0] ) ? $kids[0] : array() as $it ) {
        $n++;
        $tpl = 'post_type' === $it->type ? (string) get_post_meta( $it->object_id, 'template', true ) : '';
        if ( 'taxonomy' === $it->type && 'category' === $it->object ) {
            $tree['services'][] = array( 't' => yx_short( $it->title ), 'u' => $it->url, 'g' => $groups( $it->ID ), 'k' => yx_kind( $it->title ) );
            continue;
        }
        if ( untrailingslashit( $it->url ) === untrailingslashit( home_url() ) ) {
            continue; // الشعار هو رابط الرئيسية
        }
        if ( 'order' === $tpl ) {
            $tree['order'] = $it->url;
            continue;
        }
        $g    = $groups( $it->ID );
        $flat = $g ? call_user_func_array( 'array_merge', wp_list_pluck( $g, 'l' ) ) : array();
        $row  = array( 't' => $it->title, 'u' => $it->url, 'l' => $flat, 'g' => array(), 'r' => 60 + $n );
        if ( 'calculator' === $tpl ) {
            $row['t'] = 'الأسعار';
            $row['r'] = $rank['price'];
            array_unshift( $row['l'], array( $it->title, $it->url ) );
        } elseif ( 'business' === $tpl ) {
            $row['r'] = $rank['business'];
        } elseif ( 'city' === $tpl ) {
            $row['r'] = $rank['city'];
            $row['t'] = 'المدن';
            $row['g'] = $g;
        } elseif ( 'about' === $tpl || false !== mb_strpos( $it->title, 'من نحن' ) ) {
            $row['r'] = $rank['company'];
            $row['t'] = 'الشركة';
            $row['c'] = 1;
            array_unshift( $row['l'], array( $it->title, $it->url ) );
        }
        $tree['top'][] = $row;
    }

    // «سابقة أعمالنا» تُرفع من القائمة الفرعية إلى الشريط الرئيسي
    $pr = yx_page_by_template( 'projects' );
    if ( $pr ) {
        $u  = untrailingslashit( get_permalink( $pr ) );
        $on = false;
        foreach ( $tree['top'] as &$t ) {
            if ( untrailingslashit( $t['u'] ) === $u ) {
                $on = true;
                $t['r'] = $rank['projects'];
            }
            $t['l'] = array_values( array_filter( $t['l'], function ( $x ) use ( $u ) {
                return untrailingslashit( $x[1] ) !== $u;
            } ) );
        }
        unset( $t );
        if ( ! $on ) {
            $tree['top'][] = array( 't' => 'سابقة أعمالنا', 'u' => trailingslashit( $u ), 'l' => array(), 'g' => array(), 'r' => $rank['projects'] );
        }
    }

    // قائمة «الشركة»: تُستكمل بالصفحات المنشورة غير الموجودة فيها
    foreach ( $tree['top'] as &$t ) {
        if ( empty( $t['c'] ) ) {
            continue;
        }
        $have = array_map( function ( $x ) {
            return untrailingslashit( $x[1] );
        }, $t['l'] );
        $extra = array();
        $hub   = yx_policy_pages();
        if ( $hub ) {
            $first   = isset( $hub['warranty'] ) ? $hub['warranty'] : reset( $hub );
            $extra[] = array( 'الضمان والسياسات', $first['url'] );
        }
        foreach ( array( 'news' => 'المدونة', 'contact-us' => 'اتصل بنا' ) as $tp => $lb ) {
            $extra[] = array( $lb, yx_url_by_template( $tp ) );
        }
        foreach ( $extra as $x ) {
            if ( $x[1] && ! in_array( untrailingslashit( $x[1] ), $have, true ) ) {
                $t['l'][] = $x;
            }
        }
    }
    unset( $t );

    usort( $tree['top'], function ( $a, $b ) {
        return $a['r'] - $b['r'];
    } );
    if ( '' === $tree['order'] ) {
        $tree['order'] = yx_url_by_template( 'order', home_url( '/' ) );
    }
    return apply_filters( 'yx_nav_tree', $tree );
}

function yx_header( $logo, $phone, $whatsapp ) {
    $t     = yx_nav_tree();
    $name  = get_bloginfo( 'name' );
    $phone = preg_replace( '/[^\d+]/', '', (string) $phone );
    $phone = '' !== $phone ? $phone : yx_phone();
    $color = array( 'clean' => '#0aa5f8', 'pest' => '#ff661f', 'insulation' => '#ffb21f', 'leak' => '#0f449f', 'other' => '#5b6c86' );
    $links = function ( $l ) {
        $h = '';
        foreach ( $l as $x ) {
            $h .= '<a href="' . esc_url( $x[1] ) . '">' . esc_html( $x[0] ) . '</a>';
        }
        return $h;
    };
    $h  = yx_css( 'base', 'header' );
    $h .= '<header class="yx yx-hd"><div class="yx-w">';
    $h .= '<a class="yx-hd__logo" href="' . esc_url( home_url( '/' ) ) . '"><img src="' . esc_url( $logo ) . '" width="190" height="48" alt="' . esc_attr( $name ) . '"></a>';
    $h .= '<nav class="yx-navw" aria-label="القائمة الرئيسية"><ul class="yx-nav">';
    if ( $t['services'] ) {
        $h .= '<li><button type="button" aria-expanded="false" aria-controls="yx-mega" id="yx-mb">خدماتنا' . yx_ic( 'ch', 'yx-ch' ) . '</button></li>';
    }
    foreach ( $t['top'] as $i => $x ) {
        if ( ! $x['l'] ) {
            $h .= '<li><a href="' . esc_url( $x['u'] ) . '">' . esc_html( $x['t'] ) . '</a></li>';
            continue;
        }
        $h .= '<li class="yx-drop"><button type="button" aria-expanded="false" data-dp>' . esc_html( $x['t'] ) . yx_ic( 'ch', 'yx-ch' ) . '</button>';
        if ( $x['g'] ) {
            // المدن: عمود لكل مدينة، وعنوانها رابط لصفحة المدينة
            $h   .= '<div class="yx-dp yx-dp--c">';
            $seen = array();
            foreach ( $x['g'] as $g ) {
                $ct = '' !== $g['t'] ? yx_city_term( array( $g['t'], str_replace( 'أ', 'ا', $g['t'] ), $g['t'] . ' المكرمة' ) ) : null;
                $ul = $ct ? get_term_link( $ct ) : '';
                $h .= '<section><h3>' . ( $ul && ! is_wp_error( $ul ) ? '<a href="' . esc_url( $ul ) . '">' . esc_html( $g['t'] ) . '</a>' : esc_html( $g['t'] ) ) . '</h3>' . $links( $g['l'] ) . '</section>';
                $seen[ yx_norm( $g['t'] ) ] = 1;
            }
            $rest = array();
            foreach ( yx_cities() as $cn => $c ) {
                $ct = yx_city_term( $c['terms'] );
                if ( $ct && ! isset( $seen[ yx_norm( $ct->name ) ] ) ) {
                    $ul = get_term_link( $ct );
                    if ( ! is_wp_error( $ul ) ) {
                        $rest[] = array( $cn, $ul );
                    }
                }
            }
            $rest[] = array( 'كل المدن', $x['u'] );
            $h .= '<section><h3>مدن أخرى</h3>' . $links( $rest ) . '</section></div>';
        } else {
            $h .= '<div class="yx-dp">' . $links( $x['l'] ) . '</div>';
        }
        $h .= '</li>';
    }
    $h .= '</ul>';
    if ( $t['services'] ) {
        $h .= '<div class="yx-mega" id="yx-mega"><div class="yx-w"><div class="yx-mt" role="tablist" aria-label="الخدمات">';
        foreach ( $t['services'] as $i => $s ) {
            $h .= '<button type="button" role="tab" id="yx-t' . $i . '" aria-controls="yx-p' . $i . '" aria-selected="' . ( 0 === $i ? 'true' : 'false' ) . '" data-mt="' . $i . '"><i style="background:' . esc_attr( $color[ $s['k'] ] ) . '"></i>' . esc_html( $s['t'] ) . '</button>';
        }
        $h .= '</div><div>';
        foreach ( $t['services'] as $i => $s ) {
            $h .= '<div class="yx-mp' . ( 0 === $i ? ' on' : '' ) . '" role="tabpanel" id="yx-p' . $i . '" aria-labelledby="yx-t' . $i . '" data-img="' . ( 'other' !== $s['k'] ? esc_url( yx_img( 't-' . $s['k'] ) ) : '' ) . '"><div class="yx-mp__h"><b>' . esc_html( $s['t'] ) . '</b><a class="yx-lnk" href="' . esc_url( $s['u'] ) . '">كل خدمات ' . esc_html( $s['t'] ) . yx_ic( 'ar' ) . '</a></div><div class="yx-mp__g">';
            foreach ( $s['g'] as $g ) {
                $h .= '<section><h3>' . esc_html( '' !== $g['t'] ? $g['t'] : 'الأكثر طلبًا' ) . '</h3>' . $links( $g['l'] ) . '</section>';
            }
            $h .= '</div></div>';
        }
        $h .= '</div></div></div>';
    }
    $h .= '</nav>';
    $h .= '<div class="yx-hd__act"><button type="button" class="yx-ib s" id="yx-sb" aria-expanded="false" aria-controls="yx-sf" aria-label="بحث">' . yx_ic( 's' ) . '</button>';
    $h .= '<a class="yx-hd__tel" href="tel:' . esc_attr( $phone ) . '" aria-label="اتصل ' . esc_attr( $phone ) . '">' . yx_ic( 'p' ) . '<span>' . esc_html( $phone ) . '</span></a>';
    $h .= '<a class="yx-btn" href="' . esc_url( $t['order'] ) . '">اطلب خدمتك</a>';
    $h .= '<button type="button" class="yx-ib yx-bur" aria-label="القائمة" aria-expanded="false" id="yx-bur">' . yx_ic( 'm' ) . '</button></div>';
    $h .= '</div><form class="yx-sf" id="yx-sf" role="search" action="' . esc_url( home_url( '/' ) ) . '" method="get"><div class="yx-w"><label class="yx-srch">' . yx_ic( 's' ) . '<input type="search" name="s" required placeholder="ابحث عن خدمة أو مقال" aria-label="ابحث في الموقع"></label><button class="yx-btn" type="submit">بحث</button></div></form></header>';
    $h .= '<div class="yx yx-dr" id="yx-dr" role="dialog" aria-modal="true" aria-label="القائمة" hidden><div class="yx-dr__top" id="yx-drt"></div><div class="yx-dr__b" id="yx-drb"></div><div class="yx-dr__f"><a class="yx-btn" href="tel:' . esc_attr( $phone ) . '">' . yx_ic( 'p' ) . 'اتصال</a><a class="yx-btn yx-btn--wa" href="https://wa.me/' . esc_attr( yx_wa( $whatsapp ) ) . '" target="_blank" rel="noopener">' . yx_ic( 'w' ) . 'واتساب</a></div></div>';
    $h .= '<script>var YXI=' . wp_json_encode( array( 'x' => yx_ic( 'x' ), 'ar' => yx_ic( 'ar' ), 'bk' => yx_ic( 'bk' ), 's' => yx_ic( 's' ) ), JSON_HEX_TAG ) . ';</script>' . yx_js( 'header' );
    return $h;
}
