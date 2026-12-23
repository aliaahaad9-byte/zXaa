<?php
defined( 'ABSPATH' ) || exit;
/** الشريط العلوي والقائمة الموسعة. إذا كانت القائمة الجديدة متوقفة أو فارغة يعود القالب لقائمة ووردبريس. */

function yc_mega_default() {
	if ( ! yc_is_amset() ) {
		return '';
	}
	return <<<'M'
# الخدمات
## النظافة | sparkles
تنظيف المنازل | 903
تنظيف الفلل | 782
تنظيف القصور | 890
تنظيف الكنب | 1010
تنظيف السجاد | 863
تنظيف المجالس | 1070
تنظيف بعد التشطيب | 1044
تنظيف الخزانات | 1086
تنظيف المسابح | 904
## الواجهات والخارج | building
تنظيف واجهات المباني | 971
واجهات زجاج وألمنيوم | 885
تنظيف الحجر ECO BLAST | 874
الشاشات واللوحات الإعلانية | 1094
ألواح الطاقة الشمسية | 951
## مكافحة الحشرات | bug
مكافحة حشرات شاملة | 1151
النمل الأبيض | 1199
رش الدفان | 1279
الصراصير | 1175
البق | 1183
الفئران | 1032
## الأرضيات | grid-2x2
جلي وتلميع الرخام | 1021
جلي البلاط | 1076
# قطاع الأعمال
## المنشآت | building-2
المدارس | 1110
المساجد | 1059
المطاعم | 1126
العمائر السكنية | 925
## الصناعي | factory
المصانع والمستودعات بالدمام | 996
نظافة المصانع والمستودعات | 882
## العقود | calendar-check
عقود تنظيف الواجهات | 2057
عقود مكافحة الحشرات | 2836
## للمشتريات | file-text
خدمات المنشآت | page:business
الاعتمادات والتراخيص | page:licences
عملاؤنا | page:clients
# المدن
## حاضرة الدمام | map-pin
الدمام | term:11
الخبر | term:20
الظهران | term:29
## القطيف | map-pin
القطيف | term:19
سيهات | term:32
## الجبيل | map-pin
الجبيل | term:31
## الأحساء | map-pin
الأحساء | term:30
# أعمالنا | page:works
# الأسعار | page:calculator
# عن أمسيت
## الشركة | info
نبذة عنا | page:about
الاعتمادات والتراخيص | page:licences
عملاؤنا | page:clients
## شاهد | image
معرض الصور | page:gallery
سابقة الأعمال | page:works
## خدمة العملاء | headset
اتصل بنا | page:contact
الأسئلة الشائعة | page:faq
الشكاوى والاقتراحات | page:complaints
## السياسات | scale
سياسة الخصوصية | page:privacy
الشروط والأحكام | page:terms
سياسة الضمان | page:warranty
الإلغاء والاسترجاع | page:refund
M;
}

/** تحليل نص القائمة إلى شجرة، مع حذف أي رابط لصفحة غير منشورة وأي عمود فارغ. */
function yc_mega_tree() {
	static $tree = null;
	if ( $tree !== null ) {
		return $tree;
	}
	$tree = array();
	if ( get_option( 'mega_off' ) ) {
		return $tree;
	}
	$text = trim( (string) get_option( 'mega_menu', '' ) );
	foreach ( yc_lines( $text !== '' ? $text : yc_mega_default() ) as $l ) {
		$t = count( $tree ) - 1;
		if ( preg_match( '/^##\s*(.+)$/u', $l[0], $m ) ) {
			if ( $t >= 0 ) {
				$tree[ $t ]['cols'][] = array( 'name' => $m[1], 'icon' => $l[1], 'links' => array() );
			}
		} elseif ( preg_match( '/^#\s*(.+)$/u', $l[0], $m ) ) {
			$tree[] = array( 'name' => $m[1], 'url' => yc_link( $l[1] ), 'cols' => array() );
		} elseif ( $t >= 0 ) {
			$url = yc_link( $l[1] );
			if ( $url !== '' ) {
				if ( ! $tree[ $t ]['cols'] ) {
					$tree[ $t ]['cols'][] = array( 'name' => $tree[ $t ]['name'], 'icon' => '', 'links' => array() );
				}
				$tree[ $t ]['cols'][ count( $tree[ $t ]['cols'] ) - 1 ]['links'][] = array( $l[0], $url );
			}
		}
	}
	foreach ( $tree as $i => $item ) {
		$tree[ $i ]['cols'] = array_values( array_filter( $item['cols'], function ( $c ) { return (bool) $c['links']; } ) );
	}
	$tree = array_values( array_filter( $tree, function ( $i ) { return $i['cols'] || $i['url'] !== ''; } ) );
	return $tree;
}

/** يعيد true إذا طُبع الهيدر الجديد. */
function yc_header() {
	$tree = yc_mega_tree();
	if ( ! $tree ) {
		return false;
	}
	$c    = yc_contact();
	$cr   = yc_biz( 'cr' );
	$logo = get_option( 'logo' );
	$cta  = yc_opt( 'header_cta', 'اطلب عرض سعر' );
	$map  = yc_biz( 'map' );
	$adr  = trim( (string) get_option( 'Adress' ) );

	if ( ! get_option( 'topbar_off' ) ) {
		echo '<div class="y y-top"><div class="y-w">';
		if ( $c['phone'] !== '' ) {
			echo '<a href="' . esc_url( yc_tel( $c['phone'] ) ) . '" data-call="Phone">' . yc_icon( 'phone' ) . '<span class="y-num">' . esc_html( $c['phone'] ) . '</span></a>';
		}
		if ( $c['email'] !== '' ) {
			echo '<a class="y-h" href="' . esc_url( 'mailto:' . $c['email'] ) . '">' . yc_icon( 'mail' ) . esc_html( $c['email'] ) . '</a>';
		}
		if ( $adr !== '' ) {
			echo $map !== '' ? '<a class="y-h" target="_blank" rel="nofollow noopener noreferrer" href="' . esc_url( $map ) . '">' . yc_icon( 'map-pin' ) . esc_html( $adr ) . '</a>' : '<span class="y-h">' . yc_icon( 'map-pin' ) . esc_html( $adr ) . '</span>';
		}
		if ( $cr !== '' ) {
			echo '<span class="y-sp">' . yc_icon( 'file-badge' ) . 'سجل تجاري <span class="y-num">' . esc_html( $cr ) . '</span></span>';
		}
		echo '</div></div>';
	}

	echo '<header class="y y-nav"><div class="y-w"><a class="y-logo" href="' . esc_url( home_url( '/' ) ) . '">';
	if ( is_array( $logo ) && ! empty( $logo['url'] ) ) {
		$meta = ! empty( $logo['id'] ) ? wp_get_attachment_metadata( (int) $logo['id'] ) : array();
		echo '<img src="' . esc_url( $logo['url'] ) . '" alt="' . esc_attr( get_bloginfo( 'name' ) ) . '" width="' . (int) ( ! empty( $meta['width'] ) ? $meta['width'] : 160 ) . '" height="' . (int) ( ! empty( $meta['height'] ) ? $meta['height'] : 60 ) . '">';
	} else {
		echo '<b>' . esc_html( get_bloginfo( 'name' ) ) . '</b>';
	}
	echo '</a><nav class="y-menu" aria-label="القائمة الرئيسية"><ul>';
	$mega = $drawer = '';
	foreach ( $tree as $i => $item ) {
		if ( $item['cols'] ) {
			echo '<li><button type="button" aria-expanded="false" aria-controls="y-m' . $i . '">' . esc_html( $item['name'] ) . yc_icon( 'chevron-down' ) . '</button></li>';
			$cols = $list = '';
			foreach ( $item['cols'] as $col ) {
				$links = '';
				foreach ( $col['links'] as $l ) {
					$links .= '<li><a href="' . esc_url( $l[1] ) . '">' . esc_html( $l[0] ) . '</a></li>';
				}
				$cols .= '<div><p class="y-mh">' . yc_icon( $col['icon'] ) . esc_html( $col['name'] ) . '</p><ul>' . $links . '</ul></div>';
				$list .= ( count( $item['cols'] ) > 1 ? '<p>' . esc_html( $col['name'] ) . '</p>' : '' ) . '<ul>' . $links . '</ul>';
			}
			$mega   .= '<div class="y-mega" id="y-m' . $i . '" hidden><div class="y-w"><div class="y-cols">' . $cols . '</div><div class="y-help"><p class="y-hh">لست متأكدًا أي خدمة تناسبك؟</p><p>صف لنا المشكلة ونحدد الخدمة المناسبة.</p><a class="y-btn y-red" href="' . esc_url( yc_order_url() ) . '">اطلب معاينة</a></div></div></div>';
			$drawer .= '<details><summary>' . esc_html( $item['name'] ) . yc_icon( 'chevron-down' ) . '</summary>' . $list . '</details>';
		} else {
			$a       = '<a href="' . esc_url( $item['url'] ) . '">' . esc_html( $item['name'] ) . '</a>';
			$drawer .= $a;
			echo '<li>' . $a . '</li>';
		}
	}
	echo '</ul></nav>';
	echo '<button type="button" class="y-sbtn" aria-label="بحث" aria-expanded="false" aria-controls="y-search">' . yc_icon( 'search' ) . '</button>';
	if ( $cta !== '' ) {
		echo '<a class="y-btn y-red y-cta" href="' . esc_url( yc_order_url() ) . '">' . esc_html( $cta ) . '</a>';
	}
	echo '<button type="button" class="y-burger" aria-label="القائمة" aria-expanded="false" aria-controls="y-drawer">' . yc_icon( 'menu' ) . '</button></div>';
	echo '<div class="y-search" id="y-search" hidden><form class="y-w" method="get" action="' . esc_url( home_url( '/' ) ) . '" role="search"><input type="search" name="s" placeholder="ابحث عن خدمة" aria-label="ابحث عن خدمة"><button class="y-btn y-red" type="submit">بحث</button></form></div>';
	echo $mega;
	echo '<div class="y-drawer" id="y-drawer" hidden>' . ( $cta !== '' ? '<a class="y-btn y-red" href="' . esc_url( yc_order_url() ) . '">' . esc_html( $cta ) . '</a>' : '' ) . $drawer . '</div></header>';
	return true;
}

/** الفوتر: أسود كما هو في القالب، وكل عموده اختياري حسب ما هو مُدخل في الإعدادات. */
function yc_footer() {
	$c    = yc_contact();
	$logo = get_option( 'logoFooter' );
	$map  = yc_biz( 'map' );
	$adr  = trim( (string) get_option( 'Adress' ) );
	$cr   = yc_biz( 'cr' );
	$vat  = yc_biz( 'vat' );
	/* إذا كان الرقم مكتوبًا داخل نص الفوتر فلا يُكرَّر */
	$note = (string) get_option( 'contentFooter' );
	$cr   = $cr !== '' && strpos( $note, $cr ) !== false ? '' : $cr;
	$vat  = $vat !== '' && strpos( $note, $vat ) !== false ? '' : $vat;
	$t    = function ( $key, $default ) {
		$v = trim( (string) get_option( $key ) );
		return esc_html( $v !== '' ? $v : $default );
	};

	echo '<footer class="y y-foot"><div class="y-w"><div class="y-fg"><div class="y-flogo">';
	if ( is_array( $logo ) && ! empty( $logo['url'] ) ) {
		echo '<a href="' . esc_url( home_url( '/' ) ) . '"><img src="' . esc_url( $logo['url'] ) . '" alt="' . esc_attr( get_bloginfo( 'name' ) ) . '" width="190" height="74" loading="lazy"></a>';
	}
	echo '<p>' . wp_kses_post( (string) get_option( 'contentFooter' ) ) . '</p>';
	( new ThemeStatic )->Part( 'social' );
	echo '</div>';

	$links = '';
	$text  = trim( (string) get_option( 'footer_links' ) );
	foreach ( yc_lines( $text !== '' ? $text : "نبذة عنا | page:about\nقطاع الأعمال | page:business\nسابقة الأعمال | page:works\nالاعتمادات والتراخيص | page:licences\nالأسئلة الشائعة | page:faq\nالشكاوى والاقتراحات | page:complaints\nالشروط والأحكام | page:terms\nسياسة الخصوصية | page:privacy\nسياسة الضمان | page:warranty\nالإلغاء والاسترجاع | page:refund\nالدفع والفواتير | page:payment\nالسلامة المهنية | page:safety\nملفات تعريف الارتباط | page:cookies" ) as $l ) {
		$url    = yc_link( $l[1] );
		$links .= $url !== '' ? '<a href="' . esc_url( $url ) . '">' . esc_html( $l[0] ) . '</a>' : '';
	}
	echo '<nav class="y-fl" aria-label="روابط الفوتر"><h3>' . $t( 'footer_links_title', 'صفحات رسمية' ) . '</h3>';
	if ( $links !== '' ) {
		echo $links;
	} else {
		wp_nav_menu( array( 'theme_location' => 'footer-menu-2', 'container' => '', 'fallback_cb' => false, 'depth' => 1 ) );
	}
	echo '</nav>';

	echo '<div class="y-ct"><h3>' . $t( 'title_mune_3', 'تواصل معنا' ) . '</h3><ul>';
	if ( $adr !== '' ) {
		echo '<li>' . yc_icon( 'map-pin' ) . ( $map !== '' ? '<a class="y-adr" target="_blank" rel="nofollow noopener noreferrer" href="' . esc_url( $map ) . '">' . esc_html( $adr ) . '</a>' : '<span>' . esc_html( $adr ) . '</span>' ) . '</li>';
	}
	foreach ( array_unique( array_filter( array( $c['phone'], $c['mobile'] ) ) ) as $num ) {
		echo '<li>' . yc_icon( 'phone' ) . '<a class="y-num" href="' . esc_url( yc_tel( $num ) ) . '" data-call="Phone">' . esc_html( $num ) . '</a></li>';
	}
	if ( $c['email'] !== '' ) {
		echo '<li>' . yc_icon( 'mail' ) . '<a href="' . esc_url( 'mailto:' . $c['email'] ) . '">' . esc_html( $c['email'] ) . '</a></li>';
	}
	if ( $cr !== '' ) {
		echo '<li>' . yc_icon( 'file-badge' ) . '<span>السجل التجاري <span class="y-num">' . esc_html( $cr ) . '</span></span></li>';
	}
	if ( $vat !== '' ) {
		echo '<li>' . yc_icon( 'receipt-text' ) . '<span>الرقم الضريبي <span class="y-num">' . esc_html( $vat ) . '</span></span></li>';
	}
	echo '</ul></div>';

	$hours  = yc_lines( yc_opt( 'work_hours', yc_is_amset() ? 'كل أيام الأسبوع | 8:00 ص إلى 8:30 م' : '' ) );
	$iframe = (string) get_option( 'map' );
	$iframe = preg_match( '/<iframe[^>]*\ssrc=["\'](https:\/\/(?:www\.google\.[a-z.]+|maps\.google\.[a-z.]+)\/maps[^"\']*)["\']/i', $iframe, $m ) ? $m[1] : '';
	if ( $hours || $iframe !== '' ) {
		echo '<div>';
		if ( $hours ) {
			echo '<h3>ساعات العمل</h3><ul class="y-hr">';
			foreach ( $hours as $h ) {
				echo '<li><span>' . esc_html( $h[0] ) . '</span><span>' . esc_html( $h[1] ) . '</span></li>';
			}
			echo '</ul>';
		}
		if ( $iframe !== '' ) {
			echo '<div class="y-fmap"><iframe src="' . esc_url( html_entity_decode( $iframe ) ) . '" title="موقعنا على الخريطة" loading="lazy" referrerpolicy="no-referrer-when-downgrade" allowfullscreen></iframe></div>';
		}
		echo '</div>';
	}
	echo '</div>';

	$pay = yc_lines( yc_opt( 'pay_methods', yc_is_amset() ? "مدى\nVISA\nMastercard\nApple Pay\nSTC Pay\nتحويل بنكي" : '' ) );
	if ( $pay ) {
		echo '<div class="y-pay"><b>وسائل الدفع</b>';
		foreach ( $pay as $p ) {
			echo '<span>' . esc_html( $p[0] ) . '</span>';
		}
		echo '</div>';
	}
	echo '</div></footer>';
}
