<?php
/** لوحة «واجهة الموقع»: تشغيل الهيدر، وتركيب ودجات الرئيسية، وإنشاء صفحات السياسات — وكل خطوة قابلة للرجوع. */
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

add_action( 'admin_menu', function () {
    add_menu_page( 'واجهة الموقع', 'واجهة الموقع', 'manage_options', 'yx-ui', 'yx_admin_page', 'dashicons-layout', 61 );
} );

/** الصفحة الحالية لكل سياسة (منشورة أو مسودة أنشأناها) */
function yx_admin_find( $k ) {
    if ( 'about' === $k ) {
        $id = yx_page_by_template( 'about' );
        if ( ! $id ) {
            $p  = get_posts( array( 'post_type' => 'page', 'post_status' => 'publish', 'title' => 'من نحن', 'posts_per_page' => 1, 'fields' => 'ids' ) );
            $id = $p ? (int) $p[0] : 0;
        }
        return $id;
    }
    if ( 'team' === $k ) {
        $id = yx_page_by_template( 'team' );
        if ( ! $id ) {
            $p  = get_page_by_path( 'work-team' );
            $id = $p && 'trash' !== $p->post_status ? (int) $p->ID : 0;
        }
        return $id;
    }
    $p = get_posts( array( 'post_type' => 'page', 'post_status' => array( 'publish', 'draft', 'pending', 'private' ), 'posts_per_page' => 1, 'fields' => 'ids', 'meta_key' => 'yx_policy', 'meta_value' => $k ) );
    if ( $p ) {
        return (int) $p[0];
    }
    $a = yx_policy_pages();
    return isset( $a[ $k ] ) ? (int) $a[ $k ]['id'] : 0;
}

add_action( 'admin_post_yx_ui', function () {
    if ( ! current_user_can( 'manage_options' ) ) {
        wp_die( 'غير مصرح.' );
    }
    check_admin_referer( 'yx_ui' );
    $do  = isset( $_POST['do'] ) ? sanitize_key( $_POST['do'] ) : '';
    $k   = isset( $_POST['k'] ) ? sanitize_key( $_POST['k'] ) : '';
    $msg = 'saved';

    if ( 'save' === $do ) {
        $o = array( 'header' => empty( $_POST['header'] ) ? 0 : 1 );
        foreach ( array( 'phone_e', 'phone_w', 'wa_e', 'wa_w' ) as $f ) {
            $o[ $f ] = isset( $_POST[ $f ] ) ? preg_replace( '/[^\d+]/', '', (string) wp_unslash( $_POST[ $f ] ) ) : '';
        }
        update_option( 'yx_options', $o );
    } elseif ( 'team_save' === $do ) {
        $v = isset( $_POST['team'] ) && is_string( $_POST['team'] ) ? sanitize_textarea_field( wp_unslash( $_POST['team'] ) ) : '';
        update_option( 'yx_team', trim( str_replace( "\r", '', $v ) ) === trim( yx_team_default() ) ? '' : $v, false );
    } elseif ( 'home' === $do || 'home_undo' === $do ) {
        $sb = get_option( 'sidebars_widgets', array() );
        if ( 'home_undo' === $do ) {
            $b = get_option( 'yx_home_backup' );
            if ( is_array( $b ) ) {
                $sb['home'] = $b;
                foreach ( $b as $id ) {
                    $sb['wp_inactive_widgets'] = array_values( array_diff( isset( $sb['wp_inactive_widgets'] ) ? (array) $sb['wp_inactive_widgets'] : array(), array( $id ) ) );
                }
                update_option( 'sidebars_widgets', $sb );
                delete_option( 'yx_home_backup' );
            }
            $msg = 'undone';
        } else {
            $home = isset( $sb['home'] ) && is_array( $sb['home'] ) ? array_values( $sb['home'] ) : array();
            if ( ! get_option( 'yx_home_backup' ) ) {
                update_option( 'yx_home_backup', $home, false );
            }
            foreach ( array( 'yx_hero' => 'Theme__WidgetModel__yx_hero', 'yx_coverage' => 'Theme__WidgetModel__yx_coverage' ) as $b => $cls ) {
                $w = get_option( 'widget_' . $b );
                $w = is_array( $w ) ? $w : array();
                if ( ! isset( $w[2] ) ) {
                    $w[2] = call_user_func( array( $cls, 'defaults' ) );
                }
                $w['_multiwidget'] = 1;
                update_option( 'widget_' . $b, $w );
            }
            $out     = array();
            $removed = array();
            $texts   = get_option( 'widget_text', array() );
            $cov     = false;
            foreach ( $home as $id ) {
                if ( 0 === strpos( $id, 'yx_hero-' ) || 0 === strpos( $id, 'yx_coverage-' ) ) {
                    continue;
                }
                if ( preg_match( '/^intro-\d+$/', $id ) ) {
                    $removed[] = $id;
                    continue;
                }
                $n = preg_match( '/^text-(\d+)$/', $id, $m ) ? (int) $m[1] : 0;
                if ( $n && isset( $texts[ $n ]['text'] ) && false !== mb_strpos( $texts[ $n ]['text'], 'موقعنا' ) ) {
                    $out[]     = 'yx_coverage-2';
                    $cov       = true;
                    $removed[] = $id;
                    continue;
                }
                $out[] = $id;
            }
            array_unshift( $out, 'yx_hero-2' );
            if ( ! $cov ) {
                $out[] = 'yx_coverage-2';
            }
            $sb['home']                = $out;
            $sb['wp_inactive_widgets'] = array_values( array_unique( array_merge( isset( $sb['wp_inactive_widgets'] ) ? (array) $sb['wp_inactive_widgets'] : array(), $removed ) ) );
            update_option( 'sidebars_widgets', $sb );
            $msg = 'home';
        }
    } elseif ( 'page' === $do || 'page_undo' === $do ) {
        $t  = 'about' === $k ? yx_about_text() : ( 'team' === $k ? yx_team_text() : ( isset( yx_policy_texts()[ $k ] ) ? yx_policy_texts()[ $k ] : null ) );
        $id = yx_admin_find( $k );
        if ( $t && 'page_undo' === $do && $id ) {
            $b = get_post_meta( $id, '_yx_backup', true );
            if ( is_array( $b ) ) {
                wp_update_post( wp_slash( array( 'ID' => $id, 'post_content' => $b['content'], 'post_excerpt' => $b['excerpt'] ) ) );
                update_post_meta( $id, 'template', $b['template'] );
                delete_post_meta( $id, '_yx_backup' );
                delete_post_meta( $id, 'yx_policy' );
            }
            $msg = 'undone';
        } elseif ( $t ) {
            $tpl = in_array( $k, array( 'about', 'team' ), true ) ? $k : 'policy';
            if ( $id ) {
                $p = get_post( $id );
                if ( ! get_post_meta( $id, '_yx_backup', true ) ) {
                    update_post_meta( $id, '_yx_backup', wp_slash( array( 'content' => $p->post_content, 'excerpt' => $p->post_excerpt, 'template' => (string) get_post_meta( $id, 'template', true ) ) ) );
                }
                wp_update_post( wp_slash( array( 'ID' => $id, 'post_content' => $t['content'], 'post_excerpt' => $t['excerpt'] ) ) );
                $msg = 'applied';
            } else {
                $id  = wp_insert_post( wp_slash( array( 'post_type' => 'page', 'post_status' => 'draft', 'post_title' => $t['title'], 'post_name' => 'team' === $k ? 'work-team' : sanitize_title( $t['title'] ), 'post_content' => $t['content'], 'post_excerpt' => $t['excerpt'] ) ) );
                $msg = 'draft';
            }
            if ( $id && ! is_wp_error( $id ) ) {
                update_post_meta( $id, 'template', $tpl );
                if ( 'policy' === $tpl ) {
                    update_post_meta( $id, 'yx_policy', $k );
                }
            }
        }
        delete_transient( 'yx_policies' );
    }
    do_action( 'litespeed_purge_all' );
    wp_safe_redirect( add_query_arg( 'done', $msg, admin_url( 'admin.php?page=yx-ui' ) ) );
    exit;
} );

function yx_admin_btn( $do, $label, $k = '', $cls = 'button', $confirm = '' ) {
    echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" style="display:inline-block;margin-inline-end:6px"' . ( $confirm ? ' onsubmit="return confirm(\'' . esc_js( $confirm ) . '\')"' : '' ) . '>';
    wp_nonce_field( 'yx_ui', '_wpnonce', true );
    echo '<input type="hidden" name="action" value="yx_ui"><input type="hidden" name="do" value="' . esc_attr( $do ) . '"><input type="hidden" name="k" value="' . esc_attr( $k ) . '"><button class="' . esc_attr( $cls ) . '">' . esc_html( $label ) . '</button></form>';
}

function yx_admin_page() {
    $done = array( 'saved' => 'تم الحفظ.', 'home' => 'رُكّب الهيرو وودجت المدن على الصفحة الرئيسية.', 'undone' => 'رجع الوضع السابق كما كان.', 'applied' => 'طُبّق التصميم والنص الجديد، والنسخة السابقة محفوظة ويمكن الرجوع إليها.', 'draft' => 'أُنشئت الصفحة كمسودة. راجع النص ثم انشرها.' );
    $d    = isset( $_GET['done'] ) ? sanitize_key( $_GET['done'] ) : '';
    echo '<div class="wrap"><h1>واجهة الموقع</h1>';
    if ( isset( $done[ $d ] ) ) {
        echo '<div class="notice notice-success is-dismissible"><p>' . esc_html( $done[ $d ] ) . '</p></div>';
    }

    echo '<h2>1. الصفحة الرئيسية</h2><p>يضع الهيرو الجديد مكان «إنترو»، وخريطة المدن مكان «موقعنا». الودجات القديمة تنتقل إلى «الودجات غير النشطة» ولا تُحذف.</p>';
    $sb = get_option( 'sidebars_widgets', array() );
    $on = isset( $sb['home'] ) && preg_grep( '/^yx_hero-/', (array) $sb['home'] );
    if ( $on ) {
        echo '<p><strong>مُركّب حاليًا.</strong></p>';
    } else {
        yx_admin_btn( 'home', 'تركيب على الرئيسية', '', 'button button-primary' );
    }
    if ( get_option( 'yx_home_backup' ) ) {
        yx_admin_btn( 'home_undo', 'الرجوع للقديم', '', 'button', 'الرجوع إلى ودجات الرئيسية السابقة؟' );
    }

    echo '<h2 style="margin-top:32px">2. صفحات السياسات ومن نحن وفريق العمل</h2><p>«إنشاء مسودة» لا ينشر شيئًا. و«تطبيق على الصفحة الحالية» يستبدل نصها ويحفظ النسخة السابقة، والرابط لا يتغير. راجع النصوص قبل النشر.</p>';
    echo '<table class="widefat striped" style="max-width:900px"><thead><tr><th>الصفحة</th><th>الحالة</th><th>الإجراء</th></tr></thead><tbody>';
    $st = array( 'publish' => 'منشورة', 'draft' => 'مسودة', 'pending' => 'بانتظار المراجعة', 'private' => 'خاصة' );
    foreach ( array( 'terms' => 'الشروط والأحكام', 'warranty' => 'سياسة الضمان', 'refund' => 'سياسة الإلغاء والاسترجاع', 'payment' => 'سياسة الدفع والفواتير', 'privacy' => 'سياسة الخصوصية', 'safety' => 'السلامة المهنية', 'cookies' => 'ملفات تعريف الارتباط', 'about' => 'من نحن', 'team' => 'فريق العمل' ) as $k => $l ) {
        $id  = yx_admin_find( $k );
        $new = $id && in_array( get_post_meta( $id, 'template', true ), array( 'policy', 'about', 'team' ), true );
        echo '<tr><td><strong>' . esc_html( $l ) . '</strong></td><td>';
        if ( $id ) {
            $s = get_post_status( $id );
            echo esc_html( ( isset( $st[ $s ] ) ? $st[ $s ] : $s ) . ( $new ? '، بالتصميم الجديد' : '، بالتصميم القديم' ) ) . '<br><a href="' . esc_url( get_edit_post_link( $id ) ) . '">تحرير</a> | <a href="' . esc_url( 'publish' === $s ? get_permalink( $id ) : get_preview_post_link( $id ) ) . '" target="_blank" rel="noopener">عرض</a>';
        } else {
            echo 'غير موجودة';
        }
        echo '</td><td>';
        if ( ! $id ) {
            yx_admin_btn( 'page', 'إنشاء مسودة', $k, 'button button-primary' );
        } elseif ( ! $new ) {
            yx_admin_btn( 'page', 'تطبيق على الصفحة الحالية', $k, 'button', 'سيُستبدل نص الصفحة المنشورة بالنص الجديد. النسخة السابقة تُحفظ ويمكن الرجوع إليها. متابعة؟' );
        }
        if ( $id && get_post_meta( $id, '_yx_backup', true ) ) {
            yx_admin_btn( 'page_undo', 'الرجوع للنص السابق', $k, 'button', 'الرجوع إلى النص والتصميم السابقين؟' );
        }
        echo '</td></tr>';
    }
    echo '</tbody></table>';

    $tm = trim( (string) get_option( 'yx_team' ) );
    echo '<h2 style="margin-top:32px">أسماء فريق العمل</h2><p>سطر يبدأ بـ <code>#</code> لاسم القسم، وتحته كل شخص في سطر: الاسم | الدور | الوصف | رابط الصورة (اختياري).</p><form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
    wp_nonce_field( 'yx_ui' );
    echo '<input type="hidden" name="action" value="yx_ui"><input type="hidden" name="do" value="team_save"><textarea name="team" rows="14" class="large-text" style="max-width:900px" aria-label="أسماء فريق العمل">' . esc_textarea( '' !== $tm ? $tm : yx_team_default() ) . '</textarea><p><button class="button button-primary">حفظ الفريق</button></p></form>';

    echo '<h2 style="margin-top:32px">3. الهيدر والأرقام</h2><form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
    wp_nonce_field( 'yx_ui' );
    echo '<input type="hidden" name="action" value="yx_ui"><input type="hidden" name="do" value="save"><table class="form-table"><tbody>';
    echo '<tr><th>الهيدر الجديد</th><td><label><input type="checkbox" name="header" value="1"' . checked( (bool) yx_opt( 'header' ), true, false ) . '> تشغيل الهيدر الجديد (إلغاء العلامة يرجع القديم)</label></td></tr>';
    foreach ( array( 'phone_e' => array( 'هاتف المنطقة الشرقية', '' ), 'phone_w' => array( 'هاتف المنطقة الغربية', '' ), 'wa_e' => array( 'واتساب المنطقة الشرقية', 'الطلبات من مدن المنطقة تصل إلى هذا الرقم. اتركه فارغًا لاستخدام هاتف الفرع نفسه، واكتب رقم الرياض إن لم يكن على رقم الفرع واتساب.' ), 'wa_w' => array( 'واتساب المنطقة الغربية', 'الطلبات من مدن المنطقة تصل إلى هذا الرقم. اتركه فارغًا لاستخدام هاتف الفرع نفسه، واكتب رقم الرياض إن لم يكن على رقم الفرع واتساب.' ) ) as $f => $x ) {
        echo '<tr><th><label for="yx_' . esc_attr( $f ) . '">' . esc_html( $x[0] ) . '</label></th><td><input class="regular-text" dir="ltr" id="yx_' . esc_attr( $f ) . '" name="' . esc_attr( $f ) . '" value="' . esc_attr( yx_opt( $f ) ) . '">' . ( $x[1] ? '<p class="description">' . esc_html( $x[1] ) . '</p>' : '' ) . '</td></tr>';
    }
    echo '</tbody></table><p><button class="button button-primary">حفظ</button></p></form></div>';
}
