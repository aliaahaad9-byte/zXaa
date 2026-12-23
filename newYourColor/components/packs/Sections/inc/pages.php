<?php
defined( 'ABSPATH' ) || exit;
/**
 * إعداد الصفحات الرسمية بضغطة واحدة.
 * لا يحذف شيئًا: الصفحة الناقصة تُنشأ، والموجودة لا تُعدَّل إلا إذا حددتها، ويُحفظ نصها السابق مع زر استرجاع.
 */

function yc_pages_def() {
	return array(
		'about'      => array( 'نبذة عنا', 'نبذة-عنا', 'yc-about', 'من نحن، أرقام الشركة، والسجل والعنوان' ),
		'business'   => array( 'قطاع الأعمال', 'قطاع-الأعمال', 'yc-business', 'صفحة المنشآت والعقود ونموذج مسؤول المشتريات' ),
		'works'      => array( 'سابقة الأعمال', 'سابقة-الأعمال', 'yc-works', 'كل المشاريع المنفذة' ),
		'order'      => array( 'طلب خدمة', 'طلب-خدمة', 'yc-order', 'نموذج الطلب في ثلاث خطوات' ),
		'faq'        => array( 'الأسئلة الشائعة', 'الأسئلة-الشائعة', 'yc-faq', 'تعرض أسئلة قسم «الأسئلة الشائعة» في لوحة التحكم' ),
		'complaints' => array( 'الشكاوى والاقتراحات', 'الشكاوى-والاقتراحات', 'yc-complaints', 'نموذج يصل إلى «طلبات العملاء»' ),
		'terms'      => array( 'الشروط والأحكام', 'الشروط-والأحكام', 'yc-policy', 'نفس التزاماتك الحالية بترتيب أوضح' ),
		'privacy'    => array( 'سياسة الخصوصية', 'سياسة-الخصوصية', 'yc-policy', 'البيانات التي يجمعها الموقع فعلًا' ),
		'warranty'   => array( 'سياسة الضمان', 'سياسة-الضمان', 'yc-policy', 'الاستلام والملاحظات والأغراض الحساسة' ),
		'refund'     => array( 'سياسة الإلغاء والاسترجاع', 'سياسة-الإلغاء-والاسترجاع', 'yc-policy', 'التأجيل والعربون كما في شروطك' ),
		'payment'    => array( 'سياسة الدفع والفواتير', 'سياسة-الدفع-والفواتير', 'yc-policy', 'وسائل الدفع والفاتورة الضريبية' ),
		'safety'     => array( 'السلامة المهنية', 'السلامة-المهنية', 'yc-policy', 'أعمال الارتفاعات والمبيدات' ),
		'cookies'    => array( 'سياسة ملفات تعريف الارتباط', 'سياسة-ملفات-تعريف-الارتباط', 'yc-policy', 'ملفات الارتباط والكاش' ),
	);
}

/** صفحات موجودة على الموقع يُستخدم رابطها فقط. */
function yc_pages_existing() {
	return array( 'contact' => 'اتصل-بنا', 'gallery' => 'photo-gallery', 'clients' => 'عملاءنا', 'licences' => 'الاعتمادات-والتراخيص', 'calculator' => 'حاسبة-الأسعار' );
}

/** رقم الصفحة من مفتاحها: ما سُجّل عند الإعداد، ثم البحث بالمسار. */
function yc_page_id( $key ) {
	static $cache = array();
	if ( isset( $cache[ $key ] ) ) {
		return $cache[ $key ];
	}
	$saved = get_option( 'yc_pages', array() );
	$id    = is_array( $saved ) && ! empty( $saved[ $key ] ) ? (int) $saved[ $key ] : 0;
	if ( ! $id || ! in_array( get_post_status( $id ), array( 'publish', 'draft', 'private', 'pending' ), true ) ) {
		$id   = 0;
		$defs = yc_pages_def();
		$slug = isset( $defs[ $key ] ) ? $defs[ $key ][1] : ( yc_pages_existing()[ $key ] ?? '' );
		if ( $slug !== '' ) {
			$found = get_posts( array( 'name' => sanitize_title( $slug ), 'post_type' => 'page', 'post_status' => array( 'publish', 'draft' ), 'numberposts' => 1, 'fields' => 'ids', 'suppress_filters' => true ) );
			$id    = $found ? (int) $found[0] : 0;
		}
		if ( ! $id && $key === 'privacy' ) {
			$id = (int) get_option( 'wp_page_for_privacy_policy' );
			$id = $id && get_post( $id ) ? $id : 0;
		}
	}
	return $cache[ $key ] = $id;
}

function yc_pages_nav( $current ) {
	$html = '';
	foreach ( array( 'about', 'terms', 'privacy', 'warranty', 'refund', 'payment', 'safety', 'cookies', 'complaints', 'faq' ) as $key ) {
		$id = yc_page_id( $key );
		if ( $id && get_post_status( $id ) === 'publish' ) {
			$html .= '<a href="' . esc_url( get_permalink( $id ) ) . '"' . ( $id === (int) $current ? ' aria-current="page"' : '' ) . '>' . esc_html( get_the_title( $id ) ) . '</a>';
		}
	}
	return $html;
}

/** رأس موحد للصفحات الجديدة. */
function yc_page_head( $post, $lead = '', $actions = '' ) {
	echo '<div class="y-ph"><div class="y-w"><div class="y-crumb">';
	Breadcrumb();
	echo '</div><h1>' . esc_html( get_the_title( $post ) ) . '</h1>' . ( $lead !== '' ? '<p>' . esc_html( $lead ) . '</p>' : '' ) . ( $actions ? '<div class="y-acts">' . $actions . '</div>' : '' ) . '</div></div>';
}

function yc_page_content( $post ) {
	setup_postdata( $post );
	return trim( (string) apply_filters( 'the_content', $post->post_content ) );
}

function yc_contact_aside( $title, $points ) {
	$c    = yc_contact();
	$num  = $c['mobile'] !== '' ? $c['mobile'] : $c['phone'];
	$html = '<aside class="y-side"><h3>' . esc_html( $title ) . '</h3>';
	if ( $num !== '' ) {
		$html .= '<a class="y-btn y-red" href="' . esc_url( yc_tel( $num ) ) . '" data-call="Phone">' . yc_icon( 'phone' ) . '<span class="y-num">' . esc_html( $num ) . '</span></a>';
	}
	if ( yc_wa_url() !== '' ) {
		$html .= '<a class="y-btn y-wa" href="' . esc_url( yc_wa_url() ) . '" target="_blank" rel="nofollow noopener noreferrer" data-call="whatsapp">' . yc_icon( 'message-circle' ) . 'واتساب</a>';
	}
	$html .= '<ul>';
	foreach ( $points as $p ) {
		$html .= '<li>' . yc_icon( $p[0] ) . esc_html( $p[1] ) . '</li>';
	}
	return $html . '</ul></aside>';
}

/** نص الصفحة الجاهز مع تعبئة بيانات الشركة من إعدادات القالب. */
function yc_page_template_content( $key ) {
	$file = YC_SEC_DIR . 'content/' . sanitize_key( $key ) . '.html';
	if ( ! is_file( $file ) ) {
		return '';
	}
	$c    = yc_contact();
	$html = (string) file_get_contents( $file );
	$vars = array(
		'{name}'  => yc_is_amset() ? 'شركة أمسيت' : (string) ( get_option( 'sitename' ) ? get_option( 'sitename' ) : get_bloginfo( 'name' ) ),
		'{phone}' => $c['phone'], '{mobile}' => $c['mobile'], '{email}' => $c['email'],
		'{cr}'    => yc_biz( 'cr' ), '{vat}' => yc_biz( 'vat' ),
		'{address}' => (string) get_option( 'Adress' ),
		'{hours}' => yc_opt( 'work_hours', yc_is_amset() ? 'كل أيام الأسبوع | 8:00 ص إلى 8:30 م' : '' ),
	);
	$vars['{hours}'] = trim( str_replace( array( '|', "\n" ), array( 'من', '، ' ), $vars['{hours}'] ) );
	/* سطر فيه بيان غير مُدخل في الإعدادات يُحذف بدل أن يظهر فارغًا */
	$lines = array();
	foreach ( explode( "\n", $html ) as $line ) {
		foreach ( $vars as $k => $v ) {
			if ( trim( $v ) === '' && strpos( $line, $k ) !== false ) {
				continue 2;
			}
		}
		$lines[] = $line;
	}
	return trim( strtr( implode( "\n", $lines ), array_map( 'esc_html', $vars ) ) );
}

class YC_Pages_Setup {

	const PAGE = 'yc-pages';

	public static function init() {
		add_action( 'admin_menu', function () {
			add_menu_page( 'إعداد الصفحات', 'إعداد الصفحات', 'manage_options', self::PAGE, array( __CLASS__, 'page' ), 'dashicons-welcome-widgets-menus', 5 );
		} );
		add_action( 'admin_post_yc_pages', array( __CLASS__, 'handle' ) );
	}

	/** الأقسام الجديدة وموضع كل قسم: يُوضع بعد أول ودجت موجود من القائمة. */
	private static function home_plan() {
		return array(
			'yc_stats'      => array( 'intro' ),
			'yc_facilities' => array( 'text', 'postssorts', 'yc_stats' ),
			'yc_contracts'  => array( 'benfits', 'yc_facilities' ),
			'yc_works'      => array( 'yc_contracts' ),
			'yc_reviews'    => array( 'postsmodel', 'price', 'yc_works' ),
			'yc_map'        => array( 'yc_reviews' ),
			'yc_trust'      => array( 'faq', 'yc_map' ),
		);
	}

	private static function base( $widget_id ) {
		return preg_replace( '/-\d+$/', '', $widget_id );
	}

	public static function install_home() {
		$all  = get_option( 'sidebars_widgets', array() );
		$home = isset( $all['home'] ) && is_array( $all['home'] ) ? array_values( $all['home'] ) : array();
		update_option( 'yc_home_backup', array( 'time' => time(), 'home' => $home, 'inactive' => isset( $all['wp_inactive_widgets'] ) ? $all['wp_inactive_widgets'] : array() ), false );
		$added = 0;
		foreach ( self::home_plan() as $base => $after ) {
			if ( in_array( $base, array_map( array( __CLASS__, 'base' ), $home ), true ) ) {
				continue;
			}
			$instances = get_option( 'widget_' . $base, array() );
			$instances = is_array( $instances ) ? $instances : array();
			$n         = max( array_merge( array( 0 ), array_filter( array_keys( $instances ), 'is_int' ) ) ) + 1;
			$instances[ $n ]           = array();
			$instances['_multiwidget'] = 1;
			update_option( 'widget_' . $base, $instances );
			$pos = count( $home );
			foreach ( $after as $anchor ) {
				$found = array_search( $anchor, array_map( array( __CLASS__, 'base' ), $home ), true );
				if ( $found !== false ) {
					$pos = $found + 1;
					break;
				}
			}
			array_splice( $home, $pos, 0, $base . '-' . $n );
			$added++;
		}
		/* قسم الأعمال القديم يُنقل إلى «الودجات غير المستخدمة» ولا يُحذف */
		foreach ( $home as $i => $w ) {
			if ( self::base( $w ) === 'works' ) {
				unset( $home[ $i ] );
				$all['wp_inactive_widgets'][] = $w;
			}
		}
		$all['home'] = array_values( $home );
		wp_set_sidebars_widgets( $all );
		return $added;
	}

	private static function restore_home() {
		$b = get_option( 'yc_home_backup' );
		if ( ! is_array( $b ) || ! isset( $b['home'] ) ) {
			return;
		}
		$all     = get_option( 'sidebars_widgets', array() );
		$current = isset( $all['home'] ) ? (array) $all['home'] : array();
		$all['home']                = $b['home'];
		$all['wp_inactive_widgets'] = array_values( array_unique( array_merge( array_diff( isset( $all['wp_inactive_widgets'] ) ? (array) $all['wp_inactive_widgets'] : array(), $b['home'] ), array_diff( $current, $b['home'] ) ) ) );
		wp_set_sidebars_widgets( $all );
	}

	public static function apply_page( $key, $status = 'publish' ) {
		$defs = yc_pages_def();
		if ( ! isset( $defs[ $key ] ) ) {
			return 0;
		}
		list( $title, $slug, $template ) = $defs[ $key ];
		$content = yc_page_template_content( $key );
		$id      = yc_page_id( $key );
		$pages   = get_option( 'yc_pages', array() );
		$pages   = is_array( $pages ) ? $pages : array();
		if ( $id ) {
			$post = get_post( $id );
			if ( ! get_post_meta( $id, '_yc_backup', true ) ) {
				update_post_meta( $id, '_yc_backup', wp_slash( array( 'title' => $post->post_title, 'content' => $post->post_content, 'status' => $post->post_status, 'template' => (string) get_post_meta( $id, 'template', true ), 'time' => time() ) ) );
			}
			wp_save_post_revision( $id );
			$update = array( 'ID' => $id );
			if ( $content !== '' ) {
				$update['post_content'] = $content;
			}
			if ( $post->post_status !== 'publish' ) {
				$update['post_status'] = $status;
				if ( $post->post_name === '' ) {
					$update['post_name'] = $slug;
				}
				$update['post_title'] = $title;
			}
			wp_update_post( wp_slash( $update ) );
		} else {
			$id = wp_insert_post( wp_slash( array( 'post_type' => 'page', 'post_status' => $status, 'post_title' => $title, 'post_name' => $slug, 'post_content' => $content, 'comment_status' => 'closed', 'ping_status' => 'closed' ) ) );
			if ( ! $id || is_wp_error( $id ) ) {
				return 0;
			}
		}
		update_post_meta( $id, 'template', $template );
		$pages[ $key ] = $id;
		update_option( 'yc_pages', $pages );
		if ( $key === 'privacy' && ! get_option( 'wp_page_for_privacy_policy' ) ) {
			update_option( 'wp_page_for_privacy_policy', $id );
		}
		return $id;
	}

	public static function handle() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'لا تملك صلاحية هذا الإجراء.', '', array( 'response' => 403 ) );
		}
		check_admin_referer( 'yc_pages' );
		$do = isset( $_POST['do'] ) ? sanitize_key( $_POST['do'] ) : '';
		$n  = 0;
		if ( $do === 'pages' ) {
			$status = yc_post_text( 'status', 10 ) === 'draft' ? 'draft' : 'publish';
			foreach ( isset( $_POST['pages'] ) ? array_filter( (array) $_POST['pages'], 'is_scalar' ) : array() as $key ) {
				$n += self::apply_page( sanitize_key( $key ), $status ) ? 1 : 0;
			}
		} elseif ( $do === 'restore' ) {
			$id = absint( yc_post_text( 'id', 12 ) );
			$b  = get_post_meta( $id, '_yc_backup', true );
			if ( is_array( $b ) && get_post_type( $id ) === 'page' ) {
				wp_update_post( wp_slash( array( 'ID' => $id, 'post_title' => $b['title'], 'post_content' => $b['content'], 'post_status' => $b['status'] ) ) );
				update_post_meta( $id, 'template', $b['template'] );
				delete_post_meta( $id, '_yc_backup' );
				$n = 1;
			}
		} elseif ( $do === 'home' ) {
			$n = self::install_home();
		} elseif ( $do === 'home_restore' ) {
			self::restore_home();
			$n = 1;
		}
		do_action( 'litespeed_purge_all' );
		wp_safe_redirect( add_query_arg( array( 'page' => self::PAGE, 'ok' => $do, 'n' => $n ), admin_url( 'admin.php' ) ) );
		exit;
	}

	private static function open( $do ) {
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="yc_pages"><input type="hidden" name="do" value="' . esc_attr( $do ) . '">';
		wp_nonce_field( 'yc_pages' );
	}

	public static function page() {
		$ok   = isset( $_GET['ok'] ) ? sanitize_key( $_GET['ok'] ) : '';
		$n    = isset( $_GET['n'] ) ? absint( $_GET['n'] ) : 0;
		$msgs = array( 'pages' => 'تم تجهيز ' . $n . ' صفحة.', 'restore' => 'تم استرجاع النص السابق.', 'home' => 'تمت إضافة ' . $n . ' قسم إلى الصفحة الرئيسية.', 'home_restore' => 'عاد ترتيب الصفحة الرئيسية كما كان.' );
		echo '<div class="wrap" dir="rtl" style="max-width:1100px"><h1>إعداد الصفحات</h1>';
		if ( isset( $msgs[ $ok ] ) ) {
			echo '<div class="notice notice-success is-dismissible"><p>' . esc_html( $msgs[ $ok ] ) . '</p></div>';
		}
		echo '<h2>1. أقسام الصفحة الرئيسية</h2><p>يضيف الأقسام الجديدة (الأرقام، المنشآت، العقود، سابقة الأعمال، تقييمات جوجل، الخريطة، مؤسسة سعودية مسجلة) بين أقسامك الحالية. أقسامك تبقى كما هي، وقسم الأعمال القديم يُنقل إلى «الودجات غير المستخدمة».</p>';
		self::open( 'home' );
		echo '<p><button class="button button-primary">إضافة الأقسام الجديدة للرئيسية</button> <a class="button" href="' . esc_url( admin_url( 'widgets.php' ) ) . '">تعديل الودجات</a></p></form>';
		$b = get_option( 'yc_home_backup' );
		if ( is_array( $b ) ) {
			self::open( 'home_restore' );
			echo '<p><button class="button">استرجاع ترتيب الرئيسية قبل ' . esc_html( wp_date( 'Y-m-d H:i', $b['time'] ) ) . '</button></p></form>';
		}

		echo '<h2>2. الصفحات الرسمية</h2><p>المحدد تلقائيًا هو الناقص فقط. الصفحة الموجودة لا تتغير إلا إذا حددتها بنفسك، ويمكن استرجاع نصها السابق بعد ذلك.</p>';
		self::open( 'pages' );
		echo '<table class="widefat striped"><thead><tr><th></th><th>الصفحة</th><th>المحتوى</th><th>الحالة</th><th></th></tr></thead><tbody>';
		$restore = array();
		foreach ( yc_pages_def() as $key => $def ) {
			$id    = yc_page_id( $key );
			$ready = $id && get_post_meta( $id, 'template', true ) === $def[2];
			$state = ! $id ? 'غير موجودة، سيتم إنشاؤها' : ( $ready ? 'جاهزة بالتصميم الجديد' : ( get_post_status( $id ) === 'publish' ? 'موجودة بالتصميم القديم' : 'مسودة موجودة' ) );
			echo '<tr><td><input type="checkbox" name="pages[]" id="yp-' . esc_attr( $key ) . '" value="' . esc_attr( $key ) . '"' . checked( ! $id, true, false ) . '></td><td><label for="yp-' . esc_attr( $key ) . '"><strong>' . esc_html( $def[0] ) . '</strong></label></td><td>' . esc_html( $def[3] ) . '</td><td>' . esc_html( $state ) . '</td><td>';
			if ( $id ) {
				echo '<a href="' . esc_url( get_permalink( $id ) ) . '" target="_blank">عرض</a> · <a href="' . esc_url( (string) get_edit_post_link( $id ) ) . '">تعديل</a>';
				if ( get_post_meta( $id, '_yc_backup', true ) ) {
					$restore[] = $id;
					echo ' · <button class="button-link" form="yr-' . (int) $id . '">استرجاع القديم</button>';
				}
			}
			echo '</td></tr>';
		}
		echo '</tbody></table><p><label>حالة الصفحات الجديدة <select name="status"><option value="publish">منشورة</option><option value="draft">مسودة للمراجعة أولًا</option></select></label> <button class="button button-primary">تجهيز الصفحات المحددة</button></p></form>';
		foreach ( $restore as $id ) {
			echo '<form id="yr-' . (int) $id . '" method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="yc_pages"><input type="hidden" name="do" value="restore"><input type="hidden" name="id" value="' . (int) $id . '"><input type="hidden" name="_wpnonce" value="' . esc_attr( wp_create_nonce( 'yc_pages' ) ) . '"></form>';
		}
		echo '<p class="description">نصوص السياسات مبنية على شروطك المنشورة وعلى ما يفعله الموقع. راجعها قبل النشر، ويفضل عرضها على مستشار قانوني.</p></div>';
	}
}
YC_Pages_Setup::init();
