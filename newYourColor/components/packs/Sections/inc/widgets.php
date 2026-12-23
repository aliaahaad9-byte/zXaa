<?php
defined( 'ABSPATH' ) || exit;
/** ودجات الصفحة الرئيسية. كل النصوص والعناصر قابلة للتعديل، وكل قسم يمكن إخفاؤه دون حذفه. */

abstract class YC_Section_Widget extends WP_Widget {

	/** @var array حقول مفردة: id => [العنوان، النوع، الخيارات] */
	protected $fields = array();
	/** @var array مجموعات متكررة: id => [العنوان، [الحقول]] */
	protected $groups = array();

	abstract protected function defaults();
	abstract protected function body( $d );

	protected function data( $instance ) {
		return array_merge( $this->defaults(), is_array( $instance ) ? $instance : array() );
	}

	/** صفوف المجموعة بعد استبعاد الفارغ والمخفي. */
	protected function rows( $d, $group, $required = 'title' ) {
		$rows = isset( $d[ $group ] ) && is_array( $d[ $group ] ) ? $d[ $group ] : array();
		return array_values( array_filter( $rows, function ( $r ) use ( $required ) {
			return is_array( $r ) && isset( $r[ $required ] ) && trim( (string) $r[ $required ] ) !== '' && empty( $r['hide'] );
		} ) );
	}

	protected function heading( $d ) {
		$out = '';
		if ( ! empty( $d['title'] ) ) {
			$out .= '<h2>' . esc_html( $d['title'] ) . '</h2>';
		}
		if ( ! empty( $d['text'] ) ) {
			$out .= '<p class="y-lead">' . esc_html( $d['text'] ) . '</p>';
		}
		return $out ? '<div class="y-hd">' . $out . '</div>' : '';
	}

	public function widget( $args, $instance ) {
		$d = $this->data( $instance );
		if ( ! empty( $d['hide_section'] ) ) {
			return;
		}
		$body = $this->body( $d );
		if ( $body !== '' ) {
			echo $args['before_widget'] . '<div class="y">' . $body . '</div>' . $args['after_widget'];
		}
	}

	public function form( $instance ) {
		$d     = $this->data( $instance );
		$stack = array();
		$all   = $this->fields + array( 'hide_section' => array( 'إخفاء هذا القسم من الموقع', 'checkbox' ) );
		foreach ( $all as $id => $f ) {
			$stack[] = array_filter( array( 'title' => $f[0], 'type' => $f[1], 'options' => isset( $f[2] ) ? $f[2] : null, 'id' => $this->get_field_id( $id ), 'singleID' => $id, 'name' => $this->get_field_name( $id ) ) );
		}
		WidgetInput( array( 'instance' => $d, 'title' => 'الإعدادات', 'singleID' => 'main', 'id' => $this->get_field_id( 'main' ), 'name' => $this->get_field_name( 'main' ), 'stack' => $stack, 'repeat' => false ) );
		foreach ( $this->groups as $id => $g ) {
			$stack = array();
			foreach ( $g[1] as $fid => $f ) {
				$stack[] = array_filter( array( 'title' => $f[0], 'type' => $f[1], 'options' => isset( $f[2] ) ? $f[2] : null, 'id' => $this->get_field_id( $id . '_' . $fid ), 'singleID' => $fid, 'name' => $fid ) );
			}
			WidgetInput( array( 'instance' => $d, 'title' => $g[0], 'singleID' => $id, 'id' => $this->get_field_id( $id ), 'name' => $this->get_field_name( $id ), 'stack' => $stack, 'repeat' => true ) );
		}
	}

	public function update( $new, $old ) {
		$out = array();
		foreach ( $this->fields + array( 'hide_section' => array( '', 'checkbox' ) ) as $id => $f ) {
			$out[ $id ] = $this->clean( isset( $new[ $id ] ) ? $new[ $id ] : '', $f[1] );
		}
		foreach ( $this->groups as $id => $g ) {
			$out[ $id ] = array();
			foreach ( isset( $new[ $id ] ) && is_array( $new[ $id ] ) ? $new[ $id ] : array() as $row ) {
				$clean = array();
				foreach ( $g[1] as $fid => $f ) {
					$clean[ $fid ] = $this->clean( isset( $row[ $fid ] ) ? $row[ $fid ] : '', $f[1] );
				}
				$content = array_diff_key( $clean, array( 'icon' => 1, 'hide' => 1 ) );
				if ( array_filter( $content ) ) {
					$out[ $id ][] = $clean;
				}
			}
		}
		return $out;
	}

	private function clean( $value, $type ) {
		if ( ! is_scalar( $value ) ) {
			return '';
		}
		return $type === 'textarea' ? sanitize_textarea_field( $value ) : sanitize_text_field( $value );
	}
}

/* ================= إنجازاتنا بالأرقام ================= */
class YC_Widget_Stats extends YC_Section_Widget {
	public function __construct() {
		parent::__construct( 'yc_stats', '[أمسيت] إنجازاتنا بالأرقام', array( 'classname' => 'yc-stats', 'description' => 'صف واحد هادئ من الأرقام مع عدّاد عند الظهور.' ) );
		$this->fields = array( 'title' => array( 'العنوان', 'text' ), 'since' => array( 'سنة التأسيس (تُحسب منها سنوات الخبرة)', 'text' ) );
		$this->groups = array( 'items' => array( 'رقم', array( 'number' => array( 'الرقم (اكتب years لحساب سنوات الخبرة تلقائيًا)', 'text' ), 'label' => array( 'الوصف', 'text' ), 'icon' => array( 'الأيقونة', 'select', yc_icon_options() ) ) ) );
	}
	protected function defaults() {
		return array(
			'title' => 'إنجازاتنا بالأرقام',
			'since' => yc_is_amset() ? '1984' : '',
			'items' => yc_is_amset() ? array(
				array( 'number' => 'years', 'label' => 'سنة خبرة', 'icon' => 'calendar-check' ),
				array( 'number' => '15620', 'label' => 'عميل', 'icon' => 'users' ),
				array( 'number' => '23250', 'label' => 'خدمة منجزة', 'icon' => 'circle-check-big' ),
				array( 'number' => '7', 'label' => 'مدن نخدمها', 'icon' => 'map-pin' ),
			) : array(),
		);
	}
	protected function body( $d ) {
		$html = '';
		foreach ( $this->rows( $d, 'items', 'number' ) as $r ) {
			$raw = trim( $r['number'] );
			$n   = $raw === 'years' ? (int) wp_date( 'Y' ) - (int) $d['since'] : ( preg_match( '/^[\d,]+$/', $raw ) ? (int) str_replace( ',', '', $raw ) : null );
			if ( $raw === 'years' && ( (int) $d['since'] < 1900 || $n < 1 ) ) {
				continue;
			}
			$html .= '<li>' . yc_icon( $r['icon'] ) . '<b class="y-num"' . ( $n !== null ? ' data-count="' . $n . '"' : '' ) . '>' . esc_html( $n !== null ? number_format( $n ) : $raw ) . '</b><span>' . esc_html( $r['label'] ) . '</span></li>';
		}
		return $html === '' ? '' : '<section class="y-sec y-stats"><div class="y-w"><div class="y-sb"><h2>' . esc_html( $d['title'] ) . '</h2><ul>' . $html . '</ul></div></div></section>';
	}
}

/* ================= المنشآت التي نخدمها ================= */
function yc_facilities_default() {
	return array(
		array( 'title' => 'المدارس والجامعات', 'text' => 'تنظيف الفصول والمرافق في الإجازات وبعد الدوام', 'icon' => 'school', 'need' => 'زيارة مكثفة قبل بداية كل فصل وعقد نظافة أثناءه', 'link' => '' ),
		array( 'title' => 'المعارض وصالات العرض', 'text' => 'تجهيز قبل الافتتاح ونظافة بعد الفعاليات', 'icon' => 'store', 'need' => 'زيارة قبل الفعالية وفريق أثناءها وبعدها', 'link' => '' ),
		array( 'title' => 'المكاتب الإدارية', 'text' => 'نظافة يومية أو أسبوعية خارج ساعات العمل', 'icon' => 'briefcase-business', 'need' => 'جدول ثابت بعد الدوام مع تنظيف موكيت دوري', 'link' => '' ),
		array( 'title' => 'المصانع والمستودعات', 'text' => 'أرضيات وأسقف شينكو وإزالة الزيوت', 'icon' => 'factory', 'need' => 'غسيل أسقف وأرضيات ثقيلة دون تعطيل خط الإنتاج', 'link' => '' ),
		array( 'title' => 'الفنادق والشقق المفروشة', 'text' => 'غرف ومفروشات وواجهات', 'icon' => 'hotel', 'need' => 'تنظيف مفروشات وستائر بين الحجوزات', 'link' => '' ),
		array( 'title' => 'المستشفيات والعيادات', 'text' => 'نظافة وتعقيم المناطق العامة', 'icon' => 'hospital', 'need' => 'نظافة وتعقيم مع مراعاة ساعات العيادة', 'link' => '' ),
		array( 'title' => 'المجمعات التجارية', 'text' => 'واجهات وممرات ومواقف', 'icon' => 'shopping-bag', 'need' => 'واجهات بالرافعات وممرات قبل الافتتاح اليومي', 'link' => '' ),
		array( 'title' => 'المطاعم', 'text' => 'مطابخ ومداخن ومكافحة حشرات', 'icon' => 'utensils', 'need' => 'تنظيف عميق ليلي وعقد مكافحة حشرات', 'link' => '' ),
	);
}
class YC_Widget_Facilities extends YC_Section_Widget {
	public function __construct() {
		parent::__construct( 'yc_facilities', '[أمسيت] المنشآت التي نخدمها', array( 'classname' => 'yc-facilities', 'description' => 'بطاقات بأيقونات للقطاعات.' ) );
		$this->fields = array( 'title' => array( 'العنوان', 'text' ), 'text' => array( 'الوصف', 'textarea' ), 'link' => array( 'رابط البطاقات (رقم مقال أو رابط، والفارغ = صفحة قطاع الأعمال)', 'text' ) );
		$this->groups = array( 'items' => array( 'منشأة', array( 'title' => array( 'الاسم', 'text' ), 'text' => array( 'الوصف', 'textarea' ), 'icon' => array( 'الأيقونة', 'select', yc_icon_options() ), 'link' => array( 'رابط خاص بهذه البطاقة (اختياري)', 'text' ) ) ) );
	}
	protected function defaults() {
		return array( 'title' => 'المنشآت التي نخدمها', 'text' => 'لكل منشأة مواعيد وأسطح واشتراطات مختلفة، فنرتب العمل حسب نشاطك.', 'link' => '', 'items' => yc_facilities_default() );
	}
	protected function body( $d ) {
		$fallback = $d['link'] !== '' ? yc_link( $d['link'] ) : yc_link( 'page:business' );
		$html     = '';
		foreach ( $this->rows( $d, 'items' ) as $r ) {
			$link  = ! empty( $r['link'] ) ? yc_link( $r['link'] ) : $fallback;
			$inner = '<span class="y-ic">' . yc_icon( $r['icon'] ) . '</span><h3>' . esc_html( $r['title'] ) . '</h3><p>' . esc_html( $r['text'] ) . '</p>';
			$html .= $link ? '<a href="' . esc_url( $link ) . '">' . $inner . '</a>' : '<div>' . $inner . '</div>';
		}
		return $html === '' ? '' : '<section class="y-sec"><div class="y-w">' . $this->heading( $d ) . '<div class="y-fc">' . $html . '</div></div></section>';
	}
}

/* ================= عقود الصيانة ================= */
class YC_Widget_Contracts extends YC_Section_Widget {
	public function __construct() {
		parent::__construct( 'yc_contracts', '[أمسيت] عقود صيانة المنشآت', array( 'classname' => 'yc-contracts', 'description' => 'العقود مع خط زمني لزيارات السنة.' ) );
		$this->fields = array( 'title' => array( 'العنوان', 'text' ), 'text' => array( 'الوصف', 'textarea' ), 'button' => array( 'نص الزر', 'text' ), 'link' => array( 'رابط الزر (الفارغ = صفحة قطاع الأعمال)', 'text' ), 'includes' => array( 'يشمل العقد (كل بند في سطر)', 'textarea' ) );
		$this->groups = array( 'items' => array( 'عقد', array( 'title' => array( 'اسم العقد', 'text' ), 'text' => array( 'لمن يناسب', 'text' ), 'months' => array( 'أشهر الزيارات، أرقام بينها فواصل (مثال: 1,4,7,10) أو all', 'text' ) ) ) );
	}
	protected function defaults() {
		return array(
			'title' => 'عقود صيانة دورية للمنشآت والشركات', 'text' => 'زيارات مجدولة على مدار السنة بدل الطلب في كل مرة. توزيع الزيارات هنا مثال، ويُحدد بعد المعاينة.', 'button' => 'اطلب العقد', 'link' => '',
			'includes' => "نظافة داخلية\nواجهات\nمكافحة حشرات\nخزانات المياه\nفاتورة ضريبية",
			'items' => array(
				array( 'title' => 'عقد شهري', 'text' => 'للمكاتب والمطاعم والعيادات', 'months' => 'all' ),
				array( 'title' => 'عقد ربع سنوي', 'text' => 'للواجهات والخزانات', 'months' => '1,4,7,10' ),
				array( 'title' => 'عقد سنوي مخصص', 'text' => 'للمصانع والمجمعات، مع زيارات موسمية بعد مواسم الغبار', 'months' => '2,5,6,9,11' ),
			),
		);
	}
	protected function body( $d ) {
		$names = array( 'ينا', 'فبر', 'مار', 'أبر', 'ماي', 'يون', 'يول', 'أغس', 'سبت', 'أكت', 'نوف', 'ديس' );
		$link  = $d['link'] !== '' ? yc_link( $d['link'] ) : yc_link( 'page:business' );
		$link  = $link ? $link : yc_order_url();
		$html  = '';
		foreach ( $this->rows( $d, 'items' ) as $r ) {
			$on   = trim( $r['months'] ) === 'all' ? range( 1, 12 ) : array_filter( array_unique( array_map( 'intval', explode( ',', $r['months'] ) ) ), function ( $m ) { return $m >= 1 && $m <= 12; } );
			$bars = '';
			foreach ( $names as $i => $m ) {
				$bars .= '<div class="' . ( in_array( $i + 1, $on, true ) ? 'on' : '' ) . '"><i></i><span>' . $m . '</span></div>';
			}
			$html .= '<div class="y-plan"><div><h3>' . esc_html( $r['title'] ) . '</h3><p>' . esc_html( $r['text'] ) . '</p></div>'
				. ( $on ? '<div class="y-mon" role="img" aria-label="' . count( $on ) . ' زيارات في السنة">' . $bars . '</div>' : '<div></div>' )
				. ( $d['button'] !== '' && $link ? '<a class="y-btn y-red" href="' . esc_url( $link ) . '">' . esc_html( $d['button'] ) . '</a>' : '' ) . '</div>';
		}
		if ( $html === '' ) {
			return '';
		}
		$inc = '';
		foreach ( yc_lines( $d['includes'] ) as $l ) {
			$inc .= '<li>' . yc_icon( 'check' ) . esc_html( $l[0] ) . '</li>';
		}
		return '<section class="y-sec y-con"><div class="y-w">' . $this->heading( $d ) . '<div>' . $html . '</div>' . ( $inc ? '<ul class="y-inc">' . $inc . '</ul>' : '' ) . '</div></section>';
	}
}

/* ================= سابقة الأعمال ================= */
/** معرض: صورتان مربعتان جنبًا إلى جنب مع وصف، وشريط اختيار أسفلها. */
function yc_works_gallery( $number = 6 ) {
	$works = get_posts( array( 'post_type' => 'works', 'post_status' => 'publish', 'posts_per_page' => max( 1, min( 24, (int) $number ) ) ) );
	$panes = $tabs = '';
	$i     = 0;
	foreach ( $works as $w ) {
		$photos = get_post_meta( $w->ID, 'imageservice', true );
		$photos = is_array( $photos ) ? array_values( array_filter( $photos ) ) : array();
		$thumb  = (int) get_post_thumbnail_id( $w->ID );
		/* مشروع بصورة واحدة: نكمل بالصورة البارزة إذا كانت مختلفة عنها */
		if ( $thumb && wp_get_attachment_url( $thumb ) && count( $photos ) < 2 && ( ! $photos || $thumb !== (int) attachment_url_to_postid( preg_replace( '/-\d+x\d+(?=\.\w+$)/', '', $photos[0] ) ) ) ) {
			$photos[] = array( 'id' => $thumb, 'url' => (string) wp_get_attachment_url( $thumb ) );
		}
		if ( ! $photos ) {
			continue;
		}
		$photos  = array_slice( $photos, 0, 2 );
		$service = (string) get_post_meta( $w->ID, 'service', true );
		$figs    = '';
		foreach ( $photos as $k => $p ) {
			$figs .= '<figure>' . yc_img( $p, $w->post_title . ( $k ? ' (صورة ثانية)' : '' ) ) . '</figure>';
		}
		$text   = wp_trim_words( wp_strip_all_tags( strip_shortcodes( $w->post_content ) ), 34, '…' );
		$panes .= '<div class="y-wv' . ( count( $photos ) === 1 ? ' one' : '' ) . '" id="y-wk-' . $w->ID . '"' . ( $i ? ' hidden' : '' ) . '>' . $figs . '<div class="y-wi">'
			. ( $service !== '' ? '<p class="y-ws">' . esc_html( $service ) . '</p>' : '' )
			. '<h3><a href="' . esc_url( get_permalink( $w ) ) . '">' . esc_html( $w->post_title ) . '</a></h3>' . ( $text ? '<p>' . esc_html( $text ) . '</p>' : '' )
			. '<a class="y-btn y-red" href="' . esc_url( yc_order_url() ) . '">اطلب خدمة مشابهة</a></div></div>';
		$tabs  .= '<button type="button" aria-pressed="' . ( $i ? 'false' : 'true' ) . '" aria-controls="y-wk-' . $w->ID . '">' . yc_img( $photos[0], '', '54px' ) . '<span>' . esc_html( $w->post_title ) . '</span></button>';
		$i++;
	}
	return $panes === '' ? '' : '<div class="y-gal">' . $panes . ( $i > 1 ? '<div class="y-wt">' . $tabs . '</div>' : '' ) . '</div>';
}
class YC_Widget_Works extends YC_Section_Widget {
	public function __construct() {
		parent::__construct( 'yc_works', '[أمسيت] سابقة الأعمال', array( 'classname' => 'yc-works', 'description' => 'صورتان لكل مشروع من قسم «الأعمال» مع شريط اختيار.' ) );
		$this->fields = array( 'title' => array( 'العنوان', 'text' ), 'text' => array( 'الوصف', 'textarea' ), 'number' => array( 'عدد المشاريع', 'number' ) );
	}
	protected function defaults() {
		return array( 'title' => 'سابقة أعمالنا', 'text' => 'صور من مواقع نفذنا فيها العمل. اختر مشروعًا لعرض صوره.', 'number' => 6 );
	}
	protected function body( $d ) {
		$gallery = yc_works_gallery( $d['number'] ? $d['number'] : 6 );
		$all     = yc_link( 'page:works' );
		return $gallery === '' ? '' : '<section class="y-sec"><div class="y-w">' . $this->heading( $d ) . $gallery . ( $all ? '<p class="y-more"><a class="y-btn y-out" href="' . esc_url( $all ) . '">كل المشاريع</a></p>' : '' ) . '</div></section>';
	}
}

/* ================= تقييمات جوجل ================= */
class YC_Widget_Reviews extends YC_Section_Widget {
	public function __construct() {
		parent::__construct( 'yc_reviews', '[أمسيت] تقييمات جوجل', array( 'classname' => 'yc-reviews', 'description' => 'يعرض التقييمات التي اخترتها من صفحة «تقييمات جوجل» في القائمة الجانبية.' ) );
		$this->fields = array( 'title' => array( 'العنوان', 'text' ), 'text' => array( 'الوصف', 'textarea' ), 'number' => array( 'أقصى عدد', 'number' ), 'button' => array( 'نص زر جوجل', 'text' ) );
	}
	protected function defaults() {
		return array( 'title' => 'تقييمات عملائنا على خرائط Google', 'text' => '', 'number' => 12, 'button' => 'اقرأ كل التقييمات على Google' );
	}
	protected function body( $d ) {
		$cards = YC_Reviews::cards( $d['number'] ? (int) $d['number'] : 12 );
		if ( $cards === '' ) {
			return ''; // لا يظهر القسم قبل اختيار تقييمات حقيقية
		}
		$s    = YC_Reviews::settings();
		$head = '<h2>' . esc_html( $d['title'] ) . '</h2>' . ( $d['text'] !== '' ? '<p class="y-lead">' . esc_html( $d['text'] ) . '</p>' : '' );
		if ( $s['rating'] !== '' && $s['total'] !== '' ) {
			$head .= '<p class="y-score"><b class="y-num">' . esc_html( $s['rating'] ) . '</b>' . YC_Reviews::stars( (float) $s['rating'] ) . '<span>من <span class="y-num">' . esc_html( number_format( (int) $s['total'] ) ) . '</span> تقييم على Google</span></p>';
		}
		return '<section class="y-sec y-rv"><div class="y-w"><div class="y-rvh"><div>' . $head . '</div><div class="y-ar"><button type="button" data-car="-1" aria-label="السابق">' . yc_icon( 'chevron-right' ) . '</button><button type="button" data-car="1" aria-label="التالي">' . yc_icon( 'chevron-left' ) . '</button></div></div><div class="y-car" tabindex="0" role="group" aria-label="التقييمات">' . $cards . '</div>'
			. ( $s['url'] !== '' && $d['button'] !== '' ? '<p class="y-more"><a class="y-btn y-out" href="' . esc_url( $s['url'] ) . '" target="_blank" rel="nofollow noopener noreferrer">' . esc_html( $d['button'] ) . '</a></p>' : '' ) . '</div></section>';
	}
}

/* ================= خريطة المنطقة الشرقية ================= */
class YC_Widget_Map extends YC_Section_Widget {
	const POINTS = array( 'الدمام' => array( 303.3, 224.9, 1 ), 'الخبر' => array( 342.7, 292.2, 1 ), 'الظهران' => array( 311.6, 287.8, -1 ), 'القطيف' => array( 272.8, 156.2, 1 ), 'سيهات' => array( 287.4, 195.1, 1 ), 'الجبيل' => array( 157.2, 36, 1 ), 'الأحساء' => array( 137.7, 421.9, 1 ) );
	const COAST  = 'M-20 -60L23.2 -30C33.1 -24.1 65 -1.9 82.6 5.5C100.2 13 114 10.1 128.8 14.7C143.6 19.3 162.9 27.3 171.7 33.1C180.5 38.9 170 44.2 181.6 49.7C193.1 55.2 222.3 60.4 241 66.2C259.7 72.1 280.6 77.2 293.8 84.6C307 92.1 321.8 106.6 320.2 111C318.5 115.4 290.5 106.3 283.9 111C277.3 115.8 279 130.1 280.6 139.6C282.3 149.1 291.1 158.6 293.8 168.2C296.5 177.7 292.7 189.6 297.1 196.7C301.5 203.9 313 205.4 320.2 211C327.3 216.6 335.6 221.3 340 230C344.4 238.8 343.8 253 346.6 263.4C349.3 273.7 355.9 280.8 356.5 291.9C357 303 354.3 321.8 349.9 330C345.5 338.2 340 338.1 330.1 341C320.2 343.9 297.6 344.7 290.5 347.6C283.3 350.5 282.2 354.2 287.2 358.6C292.1 363 309.2 367.8 320.2 374C331.2 380.2 340 389.6 353.2 396C366.4 402.4 385.1 405.2 399.4 412.5C413.7 419.8 432.4 431.3 439 440C445.6 448.8 439 460.8 439 465L-20 500z';

	public function __construct() {
		parent::__construct( 'yc_map', '[أمسيت] خريطة المنطقة الشرقية', array( 'classname' => 'yc-map', 'description' => 'خريطة توضيحية بالمدن والخدمات المتوفرة في كل مدينة.' ) );
		$this->fields = array( 'title' => array( 'العنوان', 'text' ) );
		$this->groups = array( 'items' => array( 'مدينة', array( 'title' => array( 'المدينة (الدمام، الخبر، الظهران، القطيف، سيهات، الجبيل، الأحساء)', 'text' ), 'note' => array( 'ملاحظة بجوار الاسم', 'text' ), 'services' => array( 'الخدمات: كل خدمة في سطر بصيغة «الاسم | رقم المقال أو الرابط»', 'textarea' ) ) ) );
	}
	protected function defaults() {
		if ( ! yc_is_amset() ) {
			return array( 'title' => 'المدن التي نخدمها', 'items' => array() );
		}
		return array(
			'title' => 'نخدم 7 مدن في المنطقة الشرقية',
			'items' => array(
				array( 'title' => 'الدمام', 'note' => 'المركز الرئيسي', 'services' => "تنظيف منازل | 903\nتنظيف فلل | 782\nواجهات | 971\nخزانات | 1086\nمكافحة حشرات | 1151\nتنظيف كنب | 1010\nجلي رخام | 1021\nمصانع ومستودعات | 996\nألواح شمسية | 951" ),
				array( 'title' => 'الخبر', 'note' => '', 'services' => "تنظيف عام | 2019\nواجهات | 2113\nخزانات | 3254\nتنظيف كنب | 3195\nمكافحة حشرات | 1303\nجلي بلاط ورخام | 3546\nمطاعم | 3307\nمساجد | 3312" ),
				array( 'title' => 'الظهران', 'note' => '', 'services' => "واجهات | 2132\nمكافحة حشرات | 2343" ),
				array( 'title' => 'القطيف', 'note' => '', 'services' => "واجهات زجاج | 1239\nخزانات | 3180\nمكافحة حشرات | 1328" ),
				array( 'title' => 'سيهات', 'note' => '', 'services' => "واجهات | 2409\nخزانات | 3648\nمكافحة حشرات | 2353" ),
				array( 'title' => 'الجبيل', 'note' => '', 'services' => 'واجهات | 2207' ),
				array( 'title' => 'الأحساء', 'note' => '', 'services' => 'واجهات | 2194' ),
			),
		);
	}
	protected function body( $d ) {
		$rows = $this->rows( $d, 'items' );
		if ( ! $rows ) {
			return '';
		}
		$tabs = $panes = $pins = '';
		foreach ( $rows as $i => $r ) {
			$name  = trim( $r['title'] );
			$id    = $this->id . '-c' . $i;
			$tabs .= '<button type="button" role="tab" id="' . esc_attr( $id ) . '-t" aria-controls="' . esc_attr( $id ) . '" aria-selected="' . ( $i ? 'false' : 'true' ) . '" data-city="' . $i . '">' . esc_html( $name ) . '</button>';
			$list  = '';
			foreach ( yc_lines( $r['services'] ) as $s ) {
				$url   = yc_link( $s[1] );
				$list .= '<li>' . yc_icon( 'check' ) . ( $url ? '<a href="' . esc_url( $url ) . '">' . esc_html( $s[0] ) . '</a>' : esc_html( $s[0] ) ) . '</li>';
			}
			$panes .= '<div class="y-ci" role="tabpanel" id="' . esc_attr( $id ) . '" aria-labelledby="' . esc_attr( $id ) . '-t"' . ( $i ? ' hidden' : '' ) . '><h3>' . esc_html( $name ) . ( $r['note'] !== '' ? ' <small>' . esc_html( $r['note'] ) . '</small>' : '' ) . '</h3><ul>' . $list . '</ul><a class="y-btn y-red" href="' . esc_url( yc_order_url( '', $name ) ) . '">اطلب خدمة في ' . esc_html( $name ) . '</a></div>';
			$key    = str_replace( 'الاحساء', 'الأحساء', $name );
			if ( isset( self::POINTS[ $key ] ) ) {
				list( $x, $y, $side ) = self::POINTS[ $key ];
				$w     = mb_strlen( $key ) * 9 + 24;
				$rx    = $side > 0 ? $x + 15 : $x - 15 - $w;
				$pins .= '<g class="y-pt' . ( $i ? '' : ' on' ) . '" data-city="' . $i . '" tabindex="0" role="button" aria-label="' . esc_attr( $key ) . '"><path class="y-pin" d="M' . $x . ' ' . $y . 'c-3-7-10-11-10-19a10 10 0 0 1 20 0c0 8-7 12-10 19z"/><circle cx="' . $x . '" cy="' . ( $y - 19 ) . '" r="3.6" fill="#fff"/><rect x="' . $rx . '" y="' . ( $y - 31 ) . '" width="' . $w . '" height="26" rx="13"/><text x="' . ( $rx + $w / 2 ) . '" y="' . ( $y - 13 ) . '" text-anchor="middle">' . esc_html( $key ) . '</text></g>';
			}
		}
		$svg = $pins === '' ? '' : '<svg viewBox="0 0 480 440" role="group" aria-label="خريطة توضيحية لمدن المنطقة الشرقية"><rect width="480" height="440" fill="#d3e8ee"/><path d="' . self::COAST . '" fill="#fff" stroke="#b9d3da" stroke-width="2"/><text x="400" y="40" font-size="15" text-anchor="middle" fill="#3d6b79">الخليج العربي</text>' . $pins . '</svg>';
		return '<section class="y-sec"><div class="y-w"><div class="y-mc' . ( $svg ? '' : ' nomap' ) . '"><div class="y-mt"><h2>' . esc_html( $d['title'] ) . '</h2><div class="y-cl" role="tablist" aria-label="المدن">' . $tabs . '</div>' . $panes . '</div>' . $svg . '</div></div></section>';
	}
}

/* ================= شريط الثقة: مؤسسة سعودية مسجلة ================= */
class YC_Widget_Trust extends YC_Section_Widget {
	public function __construct() {
		parent::__construct( 'yc_trust', '[أمسيت] مؤسسة سعودية مسجلة', array( 'classname' => 'yc-trust', 'description' => 'السجل والرقم الضريبي ونقاط الثقة. يمكن إخفاء القسم كله أو أي بند منه.' ) );
		$this->fields = array( 'title' => array( 'العنوان', 'text' ) );
		$this->groups = array( 'items' => array( 'بند', array( 'title' => array( 'العنوان (اكتب cr للسجل التجاري أو vat للرقم الضريبي من الإعدادات)', 'text' ), 'text' => array( 'الوصف', 'text' ), 'icon' => array( 'الأيقونة', 'select', yc_icon_options() ), 'hide' => array( 'إخفاء هذا البند', 'checkbox' ) ) ) );
	}
	protected function defaults() {
		return array( 'title' => 'مؤسسة سعودية مسجلة', 'items' => array(
			array( 'title' => 'cr', 'text' => 'رقم السجل التجاري', 'icon' => 'file-badge' ),
			array( 'title' => 'vat', 'text' => 'الرقم الضريبي', 'icon' => 'receipt-text' ),
			array( 'title' => 'سعر مكتوب', 'text' => 'عرض السعر يصلك قبل بدء العمل', 'icon' => 'clipboard-check' ),
			array( 'title' => 'مبيدات مسجلة', 'text' => 'لدى هيئة الغذاء والدواء', 'icon' => 'shield-check' ),
		) );
	}
	protected function body( $d ) {
		$html = '';
		foreach ( $this->rows( $d, 'items' ) as $r ) {
			$key   = strtolower( trim( $r['title'] ) );
			$isnum = $key === 'cr' || $key === 'vat';
			$value = $isnum ? yc_biz( $key ) : $r['title'];
			if ( $value === '' ) {
				continue;
			}
			$html .= '<li>' . yc_icon( $r['icon'] ) . '<b' . ( $isnum ? ' class="y-num"' : '' ) . '>' . esc_html( $value ) . '</b><p>' . esc_html( $r['text'] ) . '</p></li>';
		}
		return $html === '' ? '' : '<section class="y-sec"><div class="y-w">' . $this->heading( array( 'title' => $d['title'] ) ) . '<ul class="y-tr">' . $html . '</ul></div></section>';
	}
}

/**
 * عرض قسم داخل صفحة بنفس إعداداته في الصفحة الرئيسية.
 * إذا أُخفي القسم من الرئيسية يختفي من كل الصفحات، وإذا عُدِّل نصه يتعدل فيها كلها.
 */
function yc_section( $class, $over = array() ) {
	$base     = strtolower( str_replace( 'YC_Widget_', 'yc_', $class ) );
	$sidebars = get_option( 'sidebars_widgets', array() );
	$all      = get_option( 'widget_' . $base, array() );
	$instance = array();
	foreach ( isset( $sidebars['home'] ) ? (array) $sidebars['home'] : array() as $id ) {
		if ( preg_match( '/^' . $base . '-(\d+)$/', $id, $m ) && isset( $all[ (int) $m[1] ] ) && is_array( $all[ (int) $m[1] ] ) ) {
			$instance = $all[ (int) $m[1] ];
			break;
		}
	}
	the_widget( $class, array_merge( $instance, $over ), array( 'before_widget' => '', 'after_widget' => '' ) );
}

add_action( 'widgets_init', function () {
	foreach ( array( 'Stats', 'Facilities', 'Contracts', 'Works', 'Reviews', 'Map', 'Trust' ) as $w ) {
		register_widget( 'YC_Widget_' . $w );
	}
}, 20 );
