<?php if ( ! defined( 'ABSPATH' ) ) { exit; }
/** [Widget] المدن والفروع — خريطة تفاعلية مرسومة داخل القالب (بلا خرائط Google ولا خطوط خارجية). */
class Theme__WidgetModel__yx_coverage extends WP_Widget {

    function __construct() {
        parent::__construct( 'yx_coverage', '[Widget] موقعنا: خريطة المدن والفروع', array( 'classname' => 'theme__yx_cov' ) );
    }

    static function defaults() {
        return array( 'title' => 'نخدم تسع مدن', 'text' => 'اختر مدينتك لترى خدماتها ورقم فرعها.' );
    }

    /** خدمات المدينة: مقالاتها المنشورة، واحدة من كل نوع */
    static function city_links( $term ) {
        if ( ! $term ) {
            return array();
        }
        $key = 'yx_cov_' . $term->term_id;
        $c   = get_transient( $key );
        if ( is_array( $c ) ) {
            return $c;
        }
        $rules = array(
            'تنظيف'         => '/^(افضل |أفضل )?شركة تنظيف ب/u',
            'مكافحة حشرات'  => '/مكافحة حشرات/u',
            'كشف تسربات'    => '/كشف تسربات/u',
            'عزل خزانات'    => '/عزل خزانات/u',
            'عزل أسطح'      => '/عزل [اأ]سطح/u',
            'تسليك مجاري'   => '/تسليك مجاري/u',
            'عزل مواسير'    => '/عزل (ال)?مواسير/u',
            'تنظيف خزانات'  => '/تنظيف خزانات/u',
            'تنظيف كنب'     => '/تنظيف كنب/u',
            'تنظيف سجاد'    => '/تنظيف سجاد/u',
            'تنظيف مكيفات'  => '/تنظيف مكيفات/u',
        );
        $posts = get_posts( array( 'post_type' => 'post', 'post_status' => 'publish', 'posts_per_page' => 100, 'orderby' => 'ID', 'order' => 'ASC', 'no_found_rows' => true, 'tax_query' => array( array( 'taxonomy' => 'country', 'field' => 'term_id', 'terms' => $term->term_id ) ) ) );
        $out   = array();
        foreach ( $rules as $label => $re ) {
            foreach ( $posts as $p ) {
                if ( preg_match( $re, trim( $p->post_title ) ) ) {
                    $out[] = array( $label, get_permalink( $p ) );
                    break;
                }
            }
            if ( count( $out ) >= 6 ) {
                break;
            }
        }
        set_transient( $key, $out, 12 * HOUR_IN_SECONDS );
        return $out;
    }

    static function pin( $c, $xy, $lx, $ly, $end, $lead = null ) {
        list( $x, $y ) = $xy;
        $hq = 'الرياض' === $c;
        $hx = $end ? $lx - 110 : $lx - 8;
        $hy = $ly - 25;
        $hw = 125;
        $hh = 35;
        if ( ! $lead ) {
            $x2 = max( $hx + $hw, $x + 14 );
            $y2 = max( $hy + $hh, $y + 14 );
            $hx = min( $hx, $x - 14 );
            $hy = min( $hy, $y - 14 );
            $hw = $x2 - $hx;
            $hh = $y2 - $hy;
        }
        return '<g data-c="' . esc_attr( $c ) . '" tabindex="0" role="button" aria-label="' . esc_attr( $c ) . '"><rect class="pan" x="' . $hx . '" y="' . $hy . '" width="' . $hw . '" height="' . $hh . '"/>'
            . ( $lead ? '<path class="ld" d="M' . $x . ' ' . $y . 'L' . $lead[0] . ' ' . $lead[1] . '"/>' : '' )
            . ( $hq ? '<circle class="hq" cx="' . $x . '" cy="' . $y . '" r="17"/>' : '' )
            . '<circle class="d" cx="' . $x . '" cy="' . $y . '" r="' . ( $hq ? 8 : 5.5 ) . '"/>'
            . '<text x="' . $lx . '" y="' . $ly . '" text-anchor="' . ( $end ? 'start' : 'end' ) . '">' . esc_html( $c ) . '</text></g>';
    }

    public function widget( $args, $instance ) {
        if ( ! function_exists( 'yx_css' ) ) {
            return;
        }
        $d    = wp_parse_args( array_filter( (array) $instance, 'strlen' ), self::defaults() );
        $map  = require get_template_directory() . '/components/packs/SiteUI/map.php';
        $xy   = $map['cities'];
        $all  = yx_cities();
        $names = array_keys( $all );

        echo yx_css( 'base', 'cov' );
        echo '<section class="yx yx-cov" id="yx-cov"><div class="yx-w"><div>';
        echo '<h2>' . esc_html( $d['title'] ) . '</h2><p class="yx-cov__i">' . esc_html( $d['text'] ) . '</p>';
        echo '<div class="yx-cov__c" role="tablist" aria-label="المدن">';
        foreach ( $names as $i => $n ) {
            echo '<button type="button" role="tab" id="yx-ct' . $i . '" aria-controls="yx-cp' . $i . '" data-c="' . esc_attr( $n ) . '" aria-selected="' . ( 0 === $i ? 'true' : 'false' ) . '">' . esc_html( $n ) . '</button>';
        }
        echo '</div>';
        // كل المدن مكتوبة في الصفحة (روابط داخلية قابلة للزحف)، والظاهر واحدة
        foreach ( $names as $i => $n ) {
            $c = $all[ $n ];
            $t = yx_city_term( $c['terms'] );
            $u = $t ? get_term_link( $t ) : '';
            echo '<div class="yx-cov__d" role="tabpanel" id="yx-cp' . $i . '" aria-labelledby="yx-ct' . $i . '" data-c="' . esc_attr( $n ) . '"' . ( 0 === $i ? '' : ' hidden' ) . '>';
            echo '<h3>' . esc_html( $n ) . '</h3><p>' . esc_html( $c['note'] ) . '</p>';
            $l = self::city_links( $t );
            if ( $l ) {
                echo '<div class="yx-cov__l">';
                foreach ( $l as $x ) {
                    echo '<a href="' . esc_url( $x[1] ) . '">' . esc_html( $x[0] ) . '</a>';
                }
                echo '</div>';
            }
            echo '<div class="yx-cov__a"><a class="yx-btn" href="tel:' . esc_attr( $c['tel'] ) . '">' . yx_ic( 'p' ) . '<bdi>' . esc_html( $c['tel'] ) . '</bdi></a>';
            if ( $u && ! is_wp_error( $u ) ) {
                echo '<a class="yx-btn yx-btn--line" href="' . esc_url( $u ) . '">كل الخدمات</a>';
            }
            echo '</div></div>';
        }
        echo '</div><div class="yx-cov__m"><svg class="yx-map" viewBox="-10 0 680 520" role="group" aria-label="خريطة مدن الخدمة في السعودية"><path class="land" d="' . esc_attr( $map['path'] ) . '"/>';
        echo self::pin( 'الرياض', $xy['الرياض'], 372, 260, false );
        echo self::pin( 'المدينة المنورة', $xy['المدينة المنورة'], 150, 218, false );
        echo self::pin( 'جدة', $xy['جدة'], 116, 362, true );
        echo self::pin( 'مكة المكرمة', $xy['مكة المكرمة'], 164, 374, false );
        foreach ( array( 'القطيف', 'سيهات', 'الدمام', 'الخبر', 'الأحساء' ) as $i => $n ) {
            echo self::pin( $n, $xy[ $n ], 540, 112 + $i * 36, false, array( 532, 106 + $i * 36 ) );
        }
        echo '</svg></div></div></section>' . yx_js( 'coverage' );
    }

    public function form( $instance ) {
        $d = wp_parse_args( (array) $instance, self::defaults() );
        foreach ( array( 'title' => 'العنوان', 'text' => 'الوصف' ) as $k => $l ) {
            echo '<p><label for="' . esc_attr( $this->get_field_id( $k ) ) . '">' . esc_html( $l ) . '</label><input class="widefat" id="' . esc_attr( $this->get_field_id( $k ) ) . '" name="' . esc_attr( $this->get_field_name( $k ) ) . '" value="' . esc_attr( $d[ $k ] ) . '"></p>';
        }
        echo '<p class="description">أرقام الفروع من «واجهة الموقع»، والخدمات من مقالات كل مدينة.</p>';
    }

    public function update( $new, $old ) {
        return array( 'title' => sanitize_text_field( $new['title'] ), 'text' => sanitize_text_field( $new['text'] ) );
    }
}
add_action( 'widgets_init', function () {
    register_widget( 'Theme__WidgetModel__yx_coverage' );
} );
// قائمة خدمات المدينة تتحدث عند حفظ أي مقال
add_action( 'save_post_post', function ( $id ) {
    $t = get_the_terms( $id, 'country' );
    foreach ( is_array( $t ) ? $t : array() as $x ) {
        delete_transient( 'yx_cov_' . $x->term_id );
    }
} );
