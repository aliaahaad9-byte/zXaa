<?php
/**
 * آراء العملاء الصوتية — شريط مدمج بعد أول صورة في المقال يُشغَّل داخله، مع «شارك تجربتك» عبر واتساب.
 *
 * - الآراء: لوحة التحكم ← الآراء الصوتية (الاسم، ملف الصوت، الحي/المدينة، الخدمة، الأقسام، الترتيب).
 * - الإعدادات: الآراء الصوتية ← الإعدادات (أين يظهر: كل المقالات / أقسام / مقالات محددة، والنصوص).
 * - العرض: @single/post.php عبر yc_vr_render( $post ). لا يُطبع شيء في المقالات التي لا يظهر فيها،
 *   والصوت لا يُحمَّل إلا عند الضغط على تشغيل.
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/* ---------- نوع المحتوى ---------- */
add_action( 'init', function () {
    register_post_type( 'yc_voice', array(
        'labels'              => array(
            'name'               => 'الآراء الصوتية',
            'singular_name'      => 'رأي صوتي',
            'menu_name'          => 'الآراء الصوتية',
            'add_new'            => 'إضافة رأي',
            'add_new_item'       => 'إضافة رأي صوتي',
            'edit_item'          => 'تعديل الرأي الصوتي',
            'all_items'          => 'كل الآراء',
            'search_items'       => 'بحث في الآراء',
            'not_found'          => 'لا توجد آراء بعد',
            'not_found_in_trash' => 'لا توجد آراء في سلة المهملات',
        ),
        'public'              => false,
        'show_ui'             => true,
        'show_in_menu'        => true,
        'menu_icon'           => 'dashicons-microphone',
        'menu_position'       => 9,
        'supports'            => array( 'title', 'page-attributes' ),
        'taxonomies'          => array( 'category' ),
        'exclude_from_search' => true,
        'publicly_queryable'  => false,
        'rewrite'             => false,
    ) );
    register_taxonomy_for_object_type( 'category', 'yc_voice' );
} );

add_filter( 'enter_title_here', function ( $t, $post ) {
    return 'yc_voice' === $post->post_type ? 'اسم العميل (مثال: أم خالد)' : $t;
}, 10, 2 );

/* ---------- الإعدادات ---------- */
function yc_vr_defaults() {
    return array(
        'enabled'     => 1,
        'title'       => 'استمع إلى ما يقوله عملاؤنا',
        'title_short' => 'استمع لآراء عملائنا',
        'share'       => 'شارك تجربتك',
        'share_short' => 'شارك',
        'share_title' => 'شارك تجربتك معنا بصوتك',
        'share_text'  => 'سجّل رسالة صوتية قصيرة على واتساب عن الخدمة التي نفذناها لك. بعد مراجعتها وموافقتك ننشرها هنا مع آراء العملاء.',
        'share_btn'   => 'سجّل رأيك على واتساب',
        'msg'         => 'السلام عليكم، أحب أشارك تجربتي برسالة صوتية عن خدمة: {title}',
        'wa'          => '',
        'mode'        => 'all',   // all | cats | posts
        'cats'        => array(),
        'posts'       => array(),
        'match'       => 'all',   // all = كل الآراء · cat = آراء قسم المقال (+ الآراء العامة)
    );
}

function yc_vr_options() {
    $o = get_option( 'yc_vr' );
    return wp_parse_args( is_array( $o ) ? $o : array(), yc_vr_defaults() );
}

function yc_vr_wa( $o ) {
    $raw = '' !== trim( $o['wa'] ) ? $o['wa'] : get_option( 'Whatsapp' );
    if ( function_exists( 'yc_pt_wa_number' ) ) {
        return yc_pt_wa_number( $raw );
    }
    $n = preg_replace( '/\D/', '', (string) $raw );
    return ( 0 === strpos( $n, '05' ) && 10 === strlen( $n ) ) ? '966' . substr( $n, 1 ) : $n;
}

/** هل يظهر الشريط في هذا المقال؟ */
function yc_vr_applies( $post, $o ) {
    if ( empty( $o['enabled'] ) || ! $post || 'post' !== $post->post_type ) {
        return false;
    }
    if ( 'posts' === $o['mode'] ) {
        return in_array( (int) $post->ID, array_map( 'intval', (array) $o['posts'] ), true );
    }
    if ( 'cats' === $o['mode'] ) {
        $want = array_map( 'intval', (array) $o['cats'] );
        foreach ( wp_get_post_categories( $post->ID ) as $c ) {
            if ( in_array( (int) $c, $want, true ) ) {
                return true;
            }
            // المقال في قسم فرعي تحت قسم مختار
            foreach ( get_ancestors( $c, 'category' ) as $a ) {
                if ( in_array( (int) $a, $want, true ) ) {
                    return true;
                }
            }
        }
        return false;
    }
    return true;
}

/** الآراء الصالحة للعرض في المقال (لها ملف صوت). */
function yc_vr_items( $post, $o ) {
    $ids = get_posts( array(
        'post_type'      => 'yc_voice',
        'post_status'    => 'publish',
        'posts_per_page' => 30,
        'orderby'        => array( 'menu_order' => 'ASC', 'date' => 'DESC' ),
        'fields'         => 'ids',
        'no_found_rows'  => true,
    ) );
    $pcats = array();
    if ( 'cat' === $o['match'] ) {
        foreach ( wp_get_post_categories( $post->ID ) as $c ) {
            $pcats[] = (int) $c;
            foreach ( get_ancestors( $c, 'category' ) as $a ) {
                $pcats[] = (int) $a;
            }
        }
    }
    $out = array();
    foreach ( $ids as $id ) {
        $att = (int) get_post_meta( $id, 'yc_vr_audio', true );
        $src = $att ? wp_get_attachment_url( $att ) : '';
        if ( ! $src ) {
            continue;
        }
        if ( 'cat' === $o['match'] ) {
            $vc = wp_get_post_categories( $id );
            if ( $vc && ! array_intersect( array_map( 'intval', $vc ), $pcats ) ) {
                continue;
            }
        }
        $meta  = wp_get_attachment_metadata( $att );
        $out[] = array(
            'src'     => $src,
            'name'    => html_entity_decode( wp_strip_all_tags( get_the_title( $id ) ), ENT_QUOTES, 'UTF-8' ),
            'place'   => (string) get_post_meta( $id, 'yc_vr_place', true ),
            'service' => (string) get_post_meta( $id, 'yc_vr_service', true ),
            'dur'     => is_array( $meta ) && ! empty( $meta['length_formatted'] ) ? (string) $meta['length_formatted'] : '',
        );
    }
    return $out;
}

/** HTML الشريط (فارغ إن لم يظهر في هذا المقال). */
function yc_vr_render( $post ) {
    static $done = false;
    if ( $done ) {
        return '';
    }
    $o = yc_vr_options();
    if ( ! yc_vr_applies( $post, $o ) ) {
        return '';
    }
    $items = yc_vr_items( $post, $o );
    if ( ! $items ) {
        return '';
    }
    $done = true;
    $n    = count( $items );
    $cnt  = 1 === $n ? 'رأي واحد' : ( 2 === $n ? 'رأيان' : ( $n <= 10 ? $n . ' آراء' : $n . ' رأيًا' ) );
    $msg  = str_replace( '{title}', html_entity_decode( wp_strip_all_tags( get_the_title( $post ) ), ENT_QUOTES, 'UTF-8' ), $o['msg'] );
    $dir  = __DIR__;

    $h  = '<style>' . file_get_contents( $dir . '/vr.css' ) . '</style>';
    $h .= '<section class="yc-vr" aria-label="آراء العملاء الصوتية"'
        . ' data-list="' . esc_attr( wp_json_encode( $items, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) ) . '"'
        . ' data-wa="' . esc_attr( yc_vr_wa( $o ) ) . '" data-msg="' . esc_attr( $msg ) . '"'
        . ' data-share-title="' . esc_attr( $o['share_title'] ) . '" data-share-text="' . esc_attr( $o['share_text'] ) . '" data-share-btn="' . esc_attr( $o['share_btn'] ) . '">';
    $h .= '<div class="yc-vr__main">';
    $h .= '<button type="button" class="yc-vr__pp" aria-pressed="false" aria-label="استمع إلى آراء العملاء">'
        . '<svg class="i-play" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M8 5.5v13a1 1 0 0 0 1.5.86l10.4-6.5a1 1 0 0 0 0-1.72L9.5 4.64A1 1 0 0 0 8 5.5z"/></svg>'
        . '<svg class="i-pause" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><rect x="6.5" y="5" width="4" height="14" rx="1.2"/><rect x="13.5" y="5" width="4" height="14" rx="1.2"/></svg></button>';
    $h .= '<span class="yc-vr__title"><span class="yc-vr__tl">' . esc_html( $o['title'] ) . '</span><span class="yc-vr__ts">' . esc_html( $o['title_short'] ) . '</span></span>';
    $h .= '<span class="yc-vr__cnt">' . esc_html( $cnt ) . '</span>';
    $h .= '<div class="yc-vr__now"><div class="yc-vr__who" aria-live="polite"></div><div class="yc-vr__bar"><span class="yc-vr__track" aria-hidden="true"><i></i></span><span class="yc-vr__t">0:00</span></div></div>';
    $h .= '<div class="yc-vr__nav">'
        . '<button type="button" data-vr="prev" aria-label="الرأي السابق"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" aria-hidden="true"><path d="M9 6l6 6-6 6"/></svg></button>'
        . '<button type="button" data-vr="next" aria-label="الرأي التالي"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" aria-hidden="true"><path d="M15 6l-6 6 6 6"/></svg></button></div>';
    $h .= '</div>';
    $h .= '<button type="button" class="yc-vr__share" aria-haspopup="dialog" aria-label="' . esc_attr( $o['share'] ) . '">'
        . '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true"><rect x="9" y="2.5" width="6" height="12" rx="3"/><path d="M5 11a7 7 0 0 0 14 0M12 18v3.5"/></svg>'
        . '<b><span class="yc-vr__tl">' . esc_html( $o['share'] ) . '</span><span class="yc-vr__ts">' . esc_html( $o['share_short'] ) . '</span></b></button>';
    $h .= '</section>';
    $h .= '<script>' . file_get_contents( $dir . '/vr.js' ) . '</script>';
    return $h;
}

/* ---------- حقول الرأي في لوحة التحكم ---------- */
add_action( 'add_meta_boxes', function () {
    add_meta_box( 'yc_vr_box', 'بيانات الرأي الصوتي', 'yc_vr_box', 'yc_voice', 'normal', 'high' );
} );

function yc_vr_box( $post ) {
    wp_nonce_field( 'yc_vr_save', 'yc_vr_nonce' );
    $att   = (int) get_post_meta( $post->ID, 'yc_vr_audio', true );
    $url   = $att ? wp_get_attachment_url( $att ) : '';
    $place = get_post_meta( $post->ID, 'yc_vr_place', true );
    $svc   = get_post_meta( $post->ID, 'yc_vr_service', true );
    echo '<p><b>ملف الصوت</b> <span class="description">(mp3 أو m4a أو ogg — يفضَّل أقل من دقيقة)</span></p>';
    echo '<p class="yc-vr-audio"><input type="hidden" name="yc_vr_audio" value="' . (int) $att . '">';
    echo '<audio controls preload="none" style="width:100%;max-width:460px;' . ( $url ? '' : 'display:none' ) . '" src="' . esc_url( $url ) . '"></audio><br>';
    echo '<button type="button" class="button yc-vr-pick">' . ( $att ? 'تغيير الملف' : 'اختيار ملف صوت' ) . '</button> ';
    echo '<button type="button" class="button-link yc-vr-clear" style="color:#b32d2e;' . ( $att ? '' : 'display:none' ) . '">إزالة</button></p>';
    echo '<p><label><b>الحي / المدينة</b><br><input type="text" class="regular-text" name="yc_vr_place" value="' . esc_attr( $place ) . '" placeholder="مثال: حي العليا، الرياض"></label></p>';
    echo '<p><label><b>الخدمة</b><br><input type="text" class="regular-text" name="yc_vr_service" value="' . esc_attr( $svc ) . '" placeholder="مثال: مكافحة صراصير"></label></p>';
    echo '<p class="description">الأقسام (يمين الصفحة) اختيارية: تُستخدم فقط إذا اخترت في الإعدادات «آراء قسم المقال فقط». الرأي بلا أقسام يظهر في كل المقالات. الترتيب من «خصائص» ← الترتيب (الأصغر أولًا).</p>';
}

add_action( 'save_post_yc_voice', function ( $post_id ) {
    if ( ! isset( $_POST['yc_vr_nonce'] ) || ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST['yc_vr_nonce'] ) ), 'yc_vr_save' ) ) {
        return;
    }
    if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || ! current_user_can( 'edit_post', $post_id ) ) {
        return;
    }
    $att = isset( $_POST['yc_vr_audio'] ) ? absint( $_POST['yc_vr_audio'] ) : 0;
    if ( $att && 0 !== strpos( (string) get_post_mime_type( $att ), 'audio/' ) ) {
        $att = 0;
    }
    update_post_meta( $post_id, 'yc_vr_audio', $att );
    update_post_meta( $post_id, 'yc_vr_place', isset( $_POST['yc_vr_place'] ) ? sanitize_text_field( wp_unslash( $_POST['yc_vr_place'] ) ) : '' );
    update_post_meta( $post_id, 'yc_vr_service', isset( $_POST['yc_vr_service'] ) ? sanitize_text_field( wp_unslash( $_POST['yc_vr_service'] ) ) : '' );
} );

add_action( 'admin_enqueue_scripts', function ( $hook ) {
    $s = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
    if ( $s && 'yc_voice' === $s->post_type && in_array( $hook, array( 'post.php', 'post-new.php' ), true ) ) {
        wp_enqueue_media();
        add_action( 'admin_footer', 'yc_vr_admin_js' );
    }
} );

function yc_vr_admin_js() {
    ?>
<script>
jQuery(function($){
  var box=$('.yc-vr-audio'),frame;
  box.on('click','.yc-vr-pick',function(e){e.preventDefault();
    if(!frame){frame=wp.media({title:'اختيار ملف صوت',library:{type:'audio'},button:{text:'استخدام هذا الملف'},multiple:false});
      frame.on('select',function(){var a=frame.state().get('selection').first().toJSON();
        box.find('input').val(a.id);box.find('audio').attr('src',a.url).show();box.find('.yc-vr-pick').text('تغيير الملف');box.find('.yc-vr-clear').show();});}
    frame.open();});
  box.on('click','.yc-vr-clear',function(e){e.preventDefault();box.find('input').val('');box.find('audio').attr('src','').hide();$(this).hide();box.find('.yc-vr-pick').text('اختيار ملف صوت');});
});
</script>
    <?php
}

/* أعمدة قائمة الآراء */
add_filter( 'manage_yc_voice_posts_columns', function ( $c ) {
    $n = array();
    foreach ( $c as $k => $v ) {
        $n[ $k ] = $v;
        if ( 'title' === $k ) {
            $n['yc_vr_audio'] = 'الصوت';
            $n['yc_vr_meta']  = 'الحي · الخدمة';
        }
    }
    return $n;
} );
add_action( 'manage_yc_voice_posts_custom_column', function ( $col, $id ) {
    if ( 'yc_vr_audio' === $col ) {
        $att = (int) get_post_meta( $id, 'yc_vr_audio', true );
        $url = $att ? wp_get_attachment_url( $att ) : '';
        echo $url ? '<audio controls preload="none" style="width:220px;height:32px" src="' . esc_url( $url ) . '"></audio>' : '<span style="color:#b32d2e">بلا ملف — لن يظهر</span>';
    } elseif ( 'yc_vr_meta' === $col ) {
        echo esc_html( implode( ' · ', array_filter( array( get_post_meta( $id, 'yc_vr_place', true ), get_post_meta( $id, 'yc_vr_service', true ) ) ) ) );
    }
}, 10, 2 );

/* ---------- صفحة الإعدادات ---------- */
add_action( 'admin_menu', function () {
    add_submenu_page( 'edit.php?post_type=yc_voice', 'إعدادات الآراء الصوتية', 'الإعدادات', 'manage_options', 'yc-vr-settings', 'yc_vr_settings_page' );
} );

add_action( 'admin_init', function () {
    if ( empty( $_POST['yc_vr_settings'] ) || ! current_user_can( 'manage_options' ) ) {
        return;
    }
    check_admin_referer( 'yc_vr_settings' );
    $in = isset( $_POST['vr'] ) && is_array( $_POST['vr'] ) ? wp_unslash( $_POST['vr'] ) : array();
    $d  = yc_vr_defaults();
    $o  = array( 'enabled' => empty( $in['enabled'] ) ? 0 : 1 );
    foreach ( array( 'title', 'title_short', 'share', 'share_short', 'share_title', 'share_btn', 'msg' ) as $k ) {
        $o[ $k ] = isset( $in[ $k ] ) && '' !== trim( $in[ $k ] ) ? sanitize_text_field( $in[ $k ] ) : $d[ $k ];
    }
    $o['share_text'] = isset( $in['share_text'] ) && '' !== trim( $in['share_text'] ) ? sanitize_textarea_field( $in['share_text'] ) : $d['share_text'];
    $o['wa']         = isset( $in['wa'] ) ? sanitize_text_field( $in['wa'] ) : '';
    $o['mode']       = isset( $in['mode'] ) && in_array( $in['mode'], array( 'cats', 'posts' ), true ) ? $in['mode'] : 'all';
    $o['cats']       = isset( $in['cats'] ) && is_array( $in['cats'] ) ? array_values( array_unique( array_map( 'absint', $in['cats'] ) ) ) : array();
    $o['match']      = isset( $in['match'] ) && 'cat' === $in['match'] ? 'cat' : 'all';
    $posts = array();
    $miss  = 0;
    foreach ( preg_split( '/[\r\n,]+/', isset( $in['posts'] ) ? (string) $in['posts'] : '' ) as $l ) {
        $l = trim( $l );
        if ( '' === $l ) {
            continue;
        }
        $id = ctype_digit( $l ) ? (int) $l : url_to_postid( $l );
        if ( ! $id && preg_match( '/[?&]p=(\d+)/', $l, $m ) ) {
            $id = (int) $m[1];
        }
        if ( $id && 'post' === get_post_type( $id ) ) {
            $posts[] = $id;
        } else {
            $miss++;
        }
    }
    $o['posts'] = array_values( array_unique( $posts ) );
    update_option( 'yc_vr', $o, false );
    wp_safe_redirect( add_query_arg( array( 'post_type' => 'yc_voice', 'page' => 'yc-vr-settings', 'saved' => 1, 'miss' => $miss ), admin_url( 'edit.php' ) ) );
    exit;
} );

function yc_vr_settings_page() {
    $o    = yc_vr_options();
    $cats = get_terms( array( 'taxonomy' => 'category', 'hide_empty' => false ) );
    $cats = is_wp_error( $cats ) ? array() : $cats;
    $box  = 'background:#fff;border:1px solid #dcdcde;border-radius:12px;padding:14px 22px;margin:14px 0';
    $txt  = function ( $k, $label, $wide = false ) use ( $o ) {
        echo '<p><label><b>' . esc_html( $label ) . '</b><br><input type="text" class="' . ( $wide ? 'large-text' : 'regular-text' ) . '" name="vr[' . esc_attr( $k ) . ']" value="' . esc_attr( $o[ $k ] ) . '"></label></p>';
    };
    $n = wp_count_posts( 'yc_voice' );
    echo '<div class="wrap" style="max-width:920px"><h1>إعدادات الآراء الصوتية</h1>';
    if ( isset( $_GET['saved'] ) ) {
        echo '<div class="notice notice-success is-dismissible"><p>تم الحفظ.</p></div>';
        if ( ! empty( $_GET['miss'] ) ) {
            echo '<div class="notice notice-warning"><p>' . (int) $_GET['miss'] . ' رابط لم يُتعرَّف عليه كمقال وتم تجاهله.</p></div>';
        }
    }
    echo '<p class="description">الشريط يظهر بعد أول صورة في المقال (' . (int) ( isset( $n->publish ) ? $n->publish : 0 ) . ' رأي منشور). يظهر فقط إذا وُجد رأي واحد على الأقل له ملف صوت.</p>';
    echo '<form method="post">';
    wp_nonce_field( 'yc_vr_settings' );
    echo '<input type="hidden" name="yc_vr_settings" value="1">';

    echo '<div style="' . $box . '"><h2 style="margin-top:6px">الإظهار</h2>';
    echo '<p><label><input type="checkbox" name="vr[enabled]" value="1" ' . checked( $o['enabled'], 1, false ) . '> <b>تفعيل الآراء الصوتية</b></label></p>';
    echo '<p><label><input type="radio" name="vr[mode]" value="all" ' . checked( $o['mode'], 'all', false ) . '> كل المقالات</label><br>';
    echo '<label><input type="radio" name="vr[mode]" value="cats" ' . checked( $o['mode'], 'cats', false ) . '> أقسام معيّنة (تشمل أقسامها الفرعية)</label><br>';
    echo '<label><input type="radio" name="vr[mode]" value="posts" ' . checked( $o['mode'], 'posts', false ) . '> مقالات أختارها</label></p>';
    echo '<div style="display:grid;grid-template-columns:repeat(3,1fr);gap:4px 14px;max-height:240px;overflow:auto;border:1px solid #eee;border-radius:8px;padding:8px 12px;margin:0 0 10px"><b style="grid-column:1/-1">الأقسام:</b>';
    foreach ( $cats as $c ) {
        echo '<label><input type="checkbox" name="vr[cats][]" value="' . (int) $c->term_id . '" ' . checked( in_array( (int) $c->term_id, array_map( 'intval', (array) $o['cats'] ), true ), true, false ) . '> ' . ( $c->parent ? '— ' : '' ) . esc_html( $c->name ) . '</label>';
    }
    echo '</div>';
    $lines = array();
    foreach ( (array) $o['posts'] as $pid ) {
        $u = get_permalink( $pid );
        if ( $u ) {
            $lines[] = rawurldecode( $u );
        }
    }
    echo '<p><label><b>المقالات المختارة</b> <span class="description">(رابط في كل سطر)</span><br><textarea class="large-text" dir="ltr" rows="4" name="vr[posts]">' . esc_textarea( implode( "\n", $lines ) ) . '</textarea></label></p>';
    foreach ( (array) $o['posts'] as $pid ) {
        echo '<div style="font-size:12px;color:#1d6b2f">✓ ' . esc_html( get_the_title( $pid ) ) . '</div>';
    }
    echo '<p style="margin-top:12px"><b>أي الآراء تظهر؟</b><br><label><input type="radio" name="vr[match]" value="all" ' . checked( $o['match'], 'all', false ) . '> كل الآراء في كل مقال</label><br>';
    echo '<label><input type="radio" name="vr[match]" value="cat" ' . checked( $o['match'], 'cat', false ) . '> آراء قسم المقال فقط (حسب أقسام الرأي) + الآراء التي بلا قسم</label></p></div>';

    echo '<div style="' . $box . '"><h2 style="margin-top:6px">النصوص</h2>';
    $txt( 'title', 'عنوان الشريط (الكمبيوتر)' );
    $txt( 'title_short', 'عنوان الشريط (الجوال — قصير)' );
    $txt( 'share', 'زر المشاركة (الكمبيوتر)' );
    $txt( 'share_short', 'زر المشاركة (الجوال — كلمة واحدة)' );
    echo '</div>';

    echo '<div style="' . $box . '"><h2 style="margin-top:6px">نافذة «شارك تجربتك»</h2>';
    $txt( 'share_title', 'العنوان', true );
    echo '<p><label><b>النص</b><br><textarea class="large-text" rows="3" name="vr[share_text]">' . esc_textarea( $o['share_text'] ) . '</textarea></label></p>';
    $txt( 'share_btn', 'نص زر واتساب' );
    $txt( 'msg', 'الرسالة الجاهزة في واتساب ({title} = عنوان المقال)', true );
    echo '<p><label><b>رقم واتساب</b> <span class="description">(اتركه فارغًا لرقم واتساب الموقع)</span><br><input type="text" dir="ltr" class="regular-text" name="vr[wa]" value="' . esc_attr( $o['wa'] ) . '" placeholder="' . esc_attr( yc_vr_wa( array_merge( $o, array( 'wa' => '' ) ) ) ) . '"></label></p></div>';

    echo '<p class="submit"><button class="button button-primary button-large">حفظ الإعدادات</button></p></form></div>';
}
