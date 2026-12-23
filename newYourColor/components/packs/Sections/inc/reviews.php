<?php
defined( 'ABSPATH' ) || exit;
/**
 * تقييمات جوجل: تُسحب من خرائط جوجل من متصفح صاحب الموقع مباشرة، دون إضافة أو تسجيل أو مفتاح.
 * تُخزَّن محليًا، ويختار صاحب الموقع ما يظهر منها. لا يمكن تعديل نص التقييم حتى يبقى كما كتبه صاحبه.
 */
class YC_Reviews {

	const OPT  = 'yc_reviews';
	const SET  = 'yc_reviews_settings';
	const PAGE = 'yc-reviews';
	const MAX  = 500;

	public static function init() {
		add_action( 'admin_menu', function () {
			add_menu_page( 'تقييمات جوجل', 'تقييمات جوجل', 'manage_options', self::PAGE, array( __CLASS__, 'page' ), 'dashicons-star-filled', 7 );
		} );
		add_action( 'admin_post_yc_reviews', array( __CLASS__, 'handle' ) );
	}

	public static function all() {
		$all = get_option( self::OPT, array() );
		return is_array( $all ) ? $all : array();
	}

	private static function save( $all ) {
		update_option( self::OPT, $all, false );
	}

	public static function settings() {
		$s = get_option( self::SET, array() );
		return array_merge( array( 'url' => yc_is_amset() ? 'https://maps.google.com/?cid=3877611386579057135' : '', 'rating' => '', 'total' => '' ), is_array( $s ) ? $s : array() );
	}

	/** تحويل «قبل 3 أشهر» إلى تاريخ تقريبي حتى لا يبقى النص قديمًا مع مرور الوقت. */
	public static function parse_date( $raw ) {
		$t = strtr( trim( (string) $raw ), array( '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4', '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9' ) );
		$units = array(
			'year'  => array( '/سنتين|عامين/u', '/سنة|سنوات|عام|أعوام|year/iu', YEAR_IN_SECONDS ),
			'month' => array( '/شهرين/u', '/شهر|أشهر|اشهر|month/iu', MONTH_IN_SECONDS ),
			'week'  => array( '/أسبوعين|اسبوعين/u', '/أسبوع|اسبوع|أسابيع|اسابيع|week/iu', WEEK_IN_SECONDS ),
			'day'   => array( '/يومين/u', '/يوم|أيام|ايام|day/iu', DAY_IN_SECONDS ),
			'hour'  => array( '/ساعتين|دقيقتين/u', '/ساعة|ساعات|دقيقة|دقائق|hour|minute|الآن|now/iu', HOUR_IN_SECONDS ),
		);
		foreach ( $units as $unit => $u ) {
			$two = preg_match( $u[0], $t );
			if ( $two || preg_match( $u[1], $t ) ) {
				$n = $two ? 2 : ( preg_match( '/\d+/', $t, $m ) ? (int) $m[0] : 1 );
				return array( 'ts' => time() - min( 60, $n ) * $u[2], 'unit' => $unit );
			}
		}
		$ts = $t !== '' ? strtotime( $t ) : false;
		return array( 'ts' => $ts && $ts <= time() ? $ts : 0, 'unit' => 'day' );
	}

	private static function clean( $r ) {
		$name   = isset( $r['name'] ) && is_scalar( $r['name'] ) ? mb_substr( sanitize_text_field( $r['name'] ), 0, 80 ) : '';
		$rating = isset( $r['rating'] ) ? (int) $r['rating'] : 0;
		if ( $name === '' || $rating < 1 || $rating > 5 ) {
			return null;
		}
		$photo = isset( $r['photo'] ) && is_scalar( $r['photo'] ) ? esc_url_raw( $r['photo'], array( 'https' ) ) : '';
		if ( ! preg_match( '/^lh\d\.googleusercontent\.com$/', (string) wp_parse_url( $photo, PHP_URL_HOST ) ) ) {
			$photo = '';
		}
		$date = self::parse_date( isset( $r['date'] ) && is_scalar( $r['date'] ) ? $r['date'] : '' );
		return array(
			'name'   => $name,
			'rating' => $rating,
			'text'   => isset( $r['text'] ) && is_scalar( $r['text'] ) ? mb_substr( sanitize_textarea_field( $r['text'] ), 0, 3000 ) : '',
			'ts'     => $date['ts'],
			'unit'   => $date['unit'],
			'photo'  => $photo,
			'show'   => 0,
		);
	}

	private static function key( $r, $gid = '' ) {
		return substr( md5( $gid !== '' ? $gid : $r['name'] . '|' . mb_substr( $r['text'], 0, 80 ) ), 0, 16 );
	}

	public static function handle() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'لا تملك صلاحية هذا الإجراء.', '', array( 'response' => 403 ) );
		}
		check_admin_referer( 'yc_reviews' );
		$do  = isset( $_POST['do'] ) ? sanitize_key( $_POST['do'] ) : '';
		$all = self::all();
		$msg = 'saved';
		$n   = 0;
		if ( $do === 'import' ) {
			$json = json_decode( isset( $_POST['data'] ) && is_string( $_POST['data'] ) ? trim( wp_unslash( $_POST['data'] ) ) : '', true );
			if ( ! is_array( $json ) || empty( $json['yc'] ) || empty( $json['reviews'] ) || ! is_array( $json['reviews'] ) ) {
				$msg = 'bad';
			} else {
				foreach ( array_slice( $json['reviews'], 0, self::MAX ) as $raw ) {
					$r = is_array( $raw ) ? self::clean( $raw ) : null;
					if ( ! $r ) {
						continue;
					}
					$k = self::key( $r, isset( $raw['id'] ) && is_scalar( $raw['id'] ) ? (string) $raw['id'] : '' );
					if ( isset( $all[ $k ] ) ) {
						$r['show'] = $all[ $k ]['show'];
					}
					if ( isset( $all[ $k ] ) || count( $all ) < self::MAX ) {
						$all[ $k ] = $r;
						$n++;
					}
				}
				self::save( $all );
				$s = self::settings();
				if ( isset( $json['rating'] ) && is_scalar( $json['rating'] ) && preg_match( '/^[1-5](\.\d)?$/', (string) $json['rating'] ) ) {
					$s['rating'] = (string) $json['rating'];
				}
				if ( isset( $json['total'] ) && is_scalar( $json['total'] ) && preg_match( '/^\d{1,7}$/', (string) $json['total'] ) ) {
					$s['total'] = (string) $json['total'];
				}
				update_option( self::SET, $s, false );
				$msg = 'imported';
			}
		} elseif ( $do === 'add' ) {
			$r = self::clean( array( 'name' => yc_post_text( 'name', 80 ), 'rating' => yc_post_text( 'rating', 1 ), 'text' => yc_post_text( 'text', 3000, true ), 'date' => yc_post_text( 'date', 40 ) ) );
			if ( $r && count( $all ) < self::MAX ) {
				$r['show']               = 1;
				$all[ self::key( $r ) ] = $r;
				self::save( $all );
			} else {
				$msg = 'bad';
			}
		} elseif ( $do === 'choose' ) {
			$on = isset( $_POST['show'] ) ? array_flip( array_map( 'sanitize_key', array_filter( (array) $_POST['show'], 'is_scalar' ) ) ) : array();
			foreach ( $all as $k => $r ) {
				$all[ $k ]['show'] = isset( $on[ $k ] ) ? 1 : 0;
			}
			self::save( $all );
		} elseif ( $do === 'delete' ) {
			unset( $all[ sanitize_key( yc_post_text( 'key', 20 ) ) ] );
			self::save( $all );
		} elseif ( $do === 'settings' ) {
			$rating = yc_post_text( 'rating', 3 );
			update_option( self::SET, array(
				'url'    => esc_url_raw( yc_post_text( 'url', 500 ), array( 'https' ) ),
				'rating' => preg_match( '/^[1-5](\.\d)?$/', $rating ) ? $rating : '',
				'total'  => preg_replace( '/\D/', '', yc_post_text( 'total', 7 ) ),
			), false );
		}
		wp_safe_redirect( add_query_arg( array( 'page' => self::PAGE, 'msg' => $msg, 'n' => $n ), admin_url( 'admin.php' ) ) );
		exit;
	}

	public static function stars( $n ) {
		$out = '<span class="y-stars" role="img" aria-label="' . esc_attr( $n ) . ' من 5">';
		for ( $i = 1; $i <= 5; $i++ ) {
			$out .= yc_icon( 'star', $i <= round( $n ) ? 'full' : '' );
		}
		return $out . '</span>';
	}

	private static function date_label( $r ) {
		if ( empty( $r['ts'] ) ) {
			return '';
		}
		return wp_date( $r['unit'] === 'year' ? 'Y' : 'F Y', $r['ts'] );
	}

	public static function cards( $limit ) {
		$rows = array_filter( self::all(), function ( $r ) { return ! empty( $r['show'] ); } );
		uasort( $rows, function ( $a, $b ) { return $b['ts'] <=> $a['ts']; } );
		$g    = '<svg class="y-g" width="24" height="24" viewBox="0 0 48 48" role="img" aria-label="Google"><path fill="#4285F4" d="M45 24.5c0-1.6-.1-2.700-.4-3.900H24v7.100h12c-.2 1.800-1.500 4.500-4.400 6.300l6.800 5.200C42.500 35.600 45 30.600 45 24.500z"/><path fill="#34A853" d="M24 46c5.900 0 10.900-2 14.500-5.300l-6.900-5.300c-1.800 1.300-4.300 2.200-7.600 2.200-5.800 0-10.700-3.900-12.500-9.200l-7.100 5.500C8 41.100 15.400 46 24 46z"/><path fill="#FBBC05" d="M11.500 28.400c-.5-1.400-.7-2.900-.7-4.400s.3-3 .7-4.400l-7.100-5.600C2.900 17 2 20.400 2 24s.9 7 2.400 10z"/><path fill="#EA4335" d="M24 10.400c4.100 0 6.900 1.800 8.500 3.300l6.200-6C34.900 4.100 29.900 2 24 2 15.400 2 8 6.900 4.400 14l7.100 5.500c1.800-5.300 6.700-9.100 12.500-9.100z"/></svg>';
		$tint = array( '#7b4b94', '#2f6f6a', '#8a4b2a', '#3d5a99', '#8f0f15', '#4c6b2f' );
		$out  = '';
		foreach ( array_slice( $rows, 0, max( 1, $limit ), true ) as $k => $r ) {
			$av   = '<span class="y-av" style="background:' . $tint[ hexdec( substr( $k, 0, 2 ) ) % 6 ] . '">' . esc_html( mb_substr( $r['name'], 0, 1 ) ) . ( $r['photo'] ? '<img src="' . esc_url( $r['photo'] ) . '" alt="" width="48" height="48" loading="lazy" referrerpolicy="no-referrer" onerror="this.remove()">' : '' ) . '</span>';
			$out .= '<article><div class="y-who">' . $av . '<div><b>' . esc_html( $r['name'] ) . '</b><p>' . esc_html( self::date_label( $r ) ) . '</p></div>' . $g . '</div>' . self::stars( $r['rating'] )
				. ( $r['text'] !== '' ? '<p class="y-rt">' . nl2br( esc_html( $r['text'] ) ) . '</p>' . ( mb_strlen( $r['text'] ) > 190 ? '<button type="button" class="y-rm" aria-expanded="false">اقرأ المزيد</button>' : '' ) : '' ) . '</article>';
		}
		return $out;
	}

	private static function open( $do ) {
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="yc_reviews"><input type="hidden" name="do" value="' . esc_attr( $do ) . '">';
		wp_nonce_field( 'yc_reviews' );
	}

	public static function page() {
		$all  = self::all();
		$s    = self::settings();
		$msgs = array( 'saved' => 'تم الحفظ.', 'imported' => 'تم استيراد ' . ( isset( $_GET['n'] ) ? absint( $_GET['n'] ) : 0 ) . ' تقييم. حدّد ما يظهر منها ثم احفظ.', 'bad' => 'البيانات غير مكتملة. تأكد أنك نسخت الناتج كاملًا من الأداة.' );
		$msg  = isset( $_GET['msg'] ) ? sanitize_key( $_GET['msg'] ) : '';
		$code = (string) file_get_contents( YC_SEC_DIR . 'assets/collector.js' );
		$code = trim( preg_replace( array( '#/\*.*?\*/#s', '/\s*\n\s*/' ), array( '', ' ' ), $code ) );
		echo '<div class="wrap" dir="rtl" style="max-width:1100px"><h1>تقييمات جوجل</h1>';
		if ( isset( $msgs[ $msg ] ) ) {
			echo '<div class="notice notice-' . ( $msg === 'bad' ? 'error' : 'success' ) . '"><p>' . esc_html( $msgs[ $msg ] ) . '</p></div>';
		}
		echo '<div class="card" style="max-width:none"><h2>1. سحب التقييمات من خرائط جوجل</h2><ol style="font-size:14px;line-height:2">'
			. '<li>من الكمبيوتر، اسحب هذا الزر بالماوس إلى شريط الإشارات في المتصفح: <a class="button button-primary" onclick="return false" href="' . esc_attr( 'javascript:' . rawurlencode( $code ) ) . '">سحب تقييمات أمسيت</a> (لإظهار الشريط: Ctrl+Shift+B)</li>'
			. '<li>' . ( $s['url'] ? '<a href="' . esc_url( $s['url'] ) . '" target="_blank" rel="noopener noreferrer">افتح نشاطك على خرائط جوجل</a>' : 'افتح نشاطك على خرائط جوجل' ) . '، ثم اضغط تبويب «المراجعات».</li>'
			. '<li>اضغط الزر من شريط الإشارات، وانتظر حتى يكتمل العدد، ثم اضغط «نسخ».</li><li>الصق هنا واضغط «استيراد».</li></ol>';
		self::open( 'import' );
		echo '<textarea name="data" rows="4" style="width:100%;direction:ltr" required aria-label="البيانات المنسوخة"></textarea><p><button class="button button-primary">استيراد</button></p></form>';
		echo '<details><summary>الزر لا يعمل في متصفحك؟</summary><p>في صفحة المراجعات اضغط F12 ثم افتح تبويب Console، والصق هذا الكود واضغط Enter:</p><textarea readonly rows="4" style="width:100%;direction:ltr" onclick="this.select()" aria-label="كود السحب">' . esc_textarea( $code ) . '</textarea></details></div>';

		echo '<h2>2. اختر ما يظهر على الموقع (' . count( $all ) . ')</h2>';
		if ( $all ) {
			self::open( 'choose' );
			echo '<p><label><input type="checkbox" onclick="document.querySelectorAll(\'.yc-show\').forEach(c=>c.checked=this.checked)"> تحديد الكل</label></p><table class="widefat striped"><thead><tr><th>يظهر</th><th>الاسم</th><th>التقييم</th><th>النص</th><th>التاريخ</th><th></th></tr></thead><tbody>';
			foreach ( $all as $k => $r ) {
				echo '<tr><td><input class="yc-show" type="checkbox" name="show[]" value="' . esc_attr( $k ) . '"' . checked( ! empty( $r['show'] ), true, false ) . ' aria-label="إظهار تقييم ' . esc_attr( $r['name'] ) . '"></td><td>' . esc_html( $r['name'] ) . '</td><td style="color:#b87900;white-space:nowrap">' . esc_html( str_repeat( '★', $r['rating'] ) . str_repeat( '☆', 5 - $r['rating'] ) ) . '</td><td>' . esc_html( wp_trim_words( $r['text'], 40 ) ) . '</td><td>' . esc_html( self::date_label( $r ) ) . '</td><td><button class="button-link-delete" form="yc-del-' . esc_attr( $k ) . '">حذف</button></td></tr>';
			}
			echo '</tbody></table><p><button class="button button-primary button-large">حفظ الاختيار</button></p></form>';
			foreach ( $all as $k => $r ) {
				echo '<form id="yc-del-' . esc_attr( $k ) . '" method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" onsubmit="return confirm(\'حذف هذا التقييم من القائمة؟\')"><input type="hidden" name="action" value="yc_reviews"><input type="hidden" name="do" value="delete"><input type="hidden" name="key" value="' . esc_attr( $k ) . '"><input type="hidden" name="_wpnonce" value="' . esc_attr( wp_create_nonce( 'yc_reviews' ) ) . '"></form>';
			}
		} else {
			echo '<p>لا توجد تقييمات بعد. قسم التقييمات في الموقع يبقى مخفيًا حتى تختار تقييمًا واحدًا على الأقل.</p>';
		}

		echo '<div class="card" style="max-width:none"><h2>إضافة تقييم يدويًا</h2><p>لنسخ تقييم موجود فعلًا على جوجل كما كتبه صاحبه.</p>';
		self::open( 'add' );
		echo '<p><label>الاسم<br><input class="regular-text" name="name" required maxlength="80"></label></p><p><label>النجوم<br><select name="rating"><option>5</option><option>4</option><option>3</option><option>2</option><option>1</option></select></label></p><p><label>التاريخ كما يظهر في جوجل (مثل: قبل 3 أشهر)<br><input class="regular-text" name="date" maxlength="40"></label></p><p><label>نص التقييم<br><textarea name="text" rows="4" class="large-text" maxlength="3000"></textarea></label></p><p><button class="button">إضافة</button></p></form></div>';

		echo '<div class="card" style="max-width:none"><h2>رابط النشاط والمتوسط</h2>';
		self::open( 'settings' );
		echo '<p><label>رابط نشاطك على خرائط جوجل<br><input class="large-text" dir="ltr" type="url" name="url" value="' . esc_attr( $s['url'] ) . '"></label></p><p><label>المتوسط كما يظهر في جوجل<br><input dir="ltr" name="rating" value="' . esc_attr( $s['rating'] ) . '" placeholder="4.8"></label></p><p><label>عدد التقييمات في جوجل<br><input dir="ltr" name="total" value="' . esc_attr( $s['total'] ) . '"></label></p><p class="description">اتركهما فارغين لإخفاء سطر المتوسط. يُحدَّثان تلقائيًا مع كل استيراد.</p><p><button class="button">حفظ</button></p></form></div></div>';
	}
}
YC_Reviews::init();
