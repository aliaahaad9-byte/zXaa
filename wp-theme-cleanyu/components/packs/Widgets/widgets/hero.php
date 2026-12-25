<?php if ( ! defined( 'ABSPATH' ) ) { exit; }
/** [Widget] هيرو التنفيذ — عنوان ونموذج طلب زجاجي يُرسل على واتساب. */
class Theme__WidgetModel__yx_hero extends WP_Widget {

    function __construct() {
        parent::__construct( 'yx_hero', '[Widget] هيرو التنفيذ + نموذج الطلب', array( 'classname' => 'theme__yx_hero' ) );
    }

    static function defaults() {
        return array(
            'title' => 'شركة التنفيذ',
            'sub'   => 'أربع خدمات تحت سقف واحد',
            'text'  => 'تنظيف، ومكافحة حشرات، وعزل، وكشف تسربات، من شركة سعودية تعمل منذ 2001.',
            'form'  => 'اطلب خدمتك',
        );
    }

    public function widget( $args, $instance ) {
        if ( ! function_exists( 'yx_css' ) ) {
            return;
        }
        $d = wp_parse_args( array_filter( (array) $instance, 'strlen' ), self::defaults() );
        $phone = yx_phone();
        $cr    = trim( (string) get_option( 'cr_number' ) );
        $vat   = trim( (string) get_option( 'vat_number' ) );
        $calc  = yx_url_by_template( 'calculator' );

        // الخدمات من القائمة نفسها: كل تبويب وأعمدته
        $tree = yx_nav_tree();
        $svc  = array();
        foreach ( $tree['services'] as $s ) {
            $g = array();
            foreach ( $s['g'] as $x ) {
                $g[] = array( '' !== $x['t'] ? $x['t'] : 'الأكثر طلبًا', wp_list_pluck( $x['l'], 0 ) );
            }
            $svc[] = array( $s['t'], $g );
        }
        if ( ! $svc ) {
            foreach ( array( 'التنظيف', 'مكافحة الحشرات', 'العزل', 'كشف التسربات' ) as $n ) {
                $svc[] = array( $n, array() );
            }
        }
        $svc = array_slice( $svc, 0, 4 );

        // واتساب الطلب حسب المدينة إن حُدد رقم للمنطقة
        $wa = array( 'r' => yx_wa(), 'e' => yx_opt( 'wa_e' ) ? yx_wa( yx_opt( 'wa_e' ) ) : yx_wa(), 'w' => yx_opt( 'wa_w' ) ? yx_wa( yx_opt( 'wa_w' ) ) : yx_wa() );

        echo yx_css( 'base', 'hero' );
        echo '<section class="yx yx-hero">';
        echo '<picture class="yx-hero__bg"><source media="(max-width:700px)" srcset="' . esc_url( yx_img( 'hero-m' ) ) . '"><img src="' . esc_url( yx_img( 'hero' ) ) . '" alt="" width="1472" height="736" fetchpriority="high" decoding="async"></picture>';
        echo '<div class="yx-w"><div class="yx-hero__t">';
        echo '<h1>' . esc_html( $d['title'] ) . ' <small>' . esc_html( $d['sub'] ) . '</small></h1>';
        echo '<p>' . esc_html( $d['text'] ) . '</p>';
        echo '<div class="yx-hero__c"><a class="yx-btn" href="tel:' . esc_attr( $phone ) . '">' . yx_ic( 'p' ) . 'اتصل بنا</a>';
        if ( $calc ) {
            echo '<a class="yx-btn yx-btn--line" href="' . esc_url( $calc ) . '">احسب السعر</a>';
        }
        echo '</div>';
        if ( $cr || $vat ) {
            echo '<div class="yx-hero__l">' . ( $cr ? '<span>سجل تجاري <bdi>' . esc_html( $cr ) . '</bdi></span>' : '' ) . ( $vat ? '<span>رقم ضريبي <bdi>' . esc_html( $vat ) . '</bdi></span>' : '' ) . '</div>';
        }
        echo '</div>';

        echo '<form class="yx-gl" id="yx-ask" novalidate><h2>' . esc_html( $d['form'] ) . '</h2>';
        echo '<div class="yx-gl__s" role="radiogroup" aria-label="نوع الخدمة">';
        foreach ( $svc as $i => $s ) {
            $lb = preg_replace( '/\s+والتسليك$/u', '', $s[0] );
            echo '<label><input type="radio" name="yxs" value="' . (int) $i . '"' . ( 0 === $i ? ' checked' : '' ) . '><span>' . esc_html( $lb ) . '</span></label>';
        }
        echo '</div>';
        echo '<label class="yx-gl__f">الخدمة المطلوبة<select id="yx_x"><option value="">غير محدد</option></select></label>';
        echo '<label class="yx-gl__f">المدينة<select id="yx_c">';
        foreach ( yx_cities() as $n => $c ) {
            echo '<option data-z="' . esc_attr( $c['zone'] ) . '">' . esc_html( $n ) . '</option>';
        }
        echo '<option data-z="r">مدينة أخرى</option></select></label>';
        echo '<label class="yx-gl__f">الاسم<input id="yx_n" type="text" autocomplete="name" maxlength="80" aria-describedby="yx_en"><em id="yx_en" role="alert"></em></label>';
        echo '<label class="yx-gl__f">رقم الجوال<input id="yx_p" type="tel" inputmode="tel" autocomplete="tel" dir="ltr" maxlength="20" placeholder="05xxxxxxxx" aria-describedby="yx_ep"><em id="yx_ep" role="alert"></em></label>';
        // رابط حقيقي حتى يُحتسب في تتبع المكالمات
        echo '<a class="yx-btn yx-btn--wa" id="yx-send" href="https://wa.me/' . esc_attr( $wa['r'] ) . '" target="_blank" rel="noopener">' . yx_ic( 'w' ) . 'إرسال الطلب على واتساب</a></form>';
        echo '</div></section>';
        echo '<svg width="0" height="0" style="position:absolute" aria-hidden="true" focusable="false"><filter id="yx-lens" filterUnits="userSpaceOnUse" primitiveUnits="userSpaceOnUse" color-interpolation-filters="sRGB"><feGaussianBlur in="SourceGraphic" stdDeviation="2.2" result="b"/><feImage id="yx-lmap" x="0" y="0" result="m" preserveAspectRatio="none"/><feDisplacementMap in="b" in2="m" scale="90" xChannelSelector="R" yChannelSelector="G" result="d"/><feColorMatrix in="d" type="saturate" values="1.35"/></filter></svg>';
        echo '<script>var YXH=' . wp_json_encode( array( 's' => $svc, 'wa' => $wa ), JSON_HEX_TAG | JSON_UNESCAPED_UNICODE ) . ';</script>' . yx_js( 'hero' );
    }

    public function form( $instance ) {
        $d = wp_parse_args( (array) $instance, self::defaults() );
        foreach ( array( 'title' => 'العنوان الكبير', 'sub' => 'العنوان الثاني', 'text' => 'الوصف', 'form' => 'عنوان النموذج' ) as $k => $l ) {
            echo '<p><label for="' . esc_attr( $this->get_field_id( $k ) ) . '">' . esc_html( $l ) . '</label>';
            echo 'text' === $k
                ? '<textarea class="widefat" rows="3" id="' . esc_attr( $this->get_field_id( $k ) ) . '" name="' . esc_attr( $this->get_field_name( $k ) ) . '">' . esc_textarea( $d[ $k ] ) . '</textarea></p>'
                : '<input class="widefat" id="' . esc_attr( $this->get_field_id( $k ) ) . '" name="' . esc_attr( $this->get_field_name( $k ) ) . '" value="' . esc_attr( $d[ $k ] ) . '"></p>';
        }
        echo '<p class="description">الخدمات تُقرأ من «القائمة الثابتة»، والأرقام من «واجهة الموقع».</p>';
    }

    public function update( $new, $old ) {
        $o = array();
        foreach ( array_keys( self::defaults() ) as $k ) {
            $o[ $k ] = isset( $new[ $k ] ) ? sanitize_text_field( $new[ $k ] ) : '';
        }
        return $o;
    }
}
add_action( 'widgets_init', function () {
    register_widget( 'Theme__WidgetModel__yx_hero' );
} );
