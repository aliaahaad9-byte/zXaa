<?php
defined( 'ABSPATH' ) || exit;

/**
 * طبقة الحماية المشتركة في القالب.
 * دوال التحقق من الطلبات العامة + حد أقصى للتكرار + ترويسات الأمان + إغلاق منافذ جمع المعلومات.
 */

/**
 * عنوان الزائر. لا نثق بترويسة Cloudflare إلا إذا كان الاتصال قادمًا من شبكتها فعلًا،
 * وإلا أمكن لأي شخص تزوير عنوانه لتخطي الحد الأقصى.
 */
function yc_client_ip() {
	$remote = isset( $_SERVER['REMOTE_ADDR'] ) ? (string) $_SERVER['REMOTE_ADDR'] : '';
	if ( ! empty( $_SERVER['HTTP_CF_CONNECTING_IP'] ) ) {
		$cf = trim( (string) $_SERVER['HTTP_CF_CONNECTING_IP'] );
		if ( filter_var( $cf, FILTER_VALIDATE_IP ) && yc_is_cloudflare_ip( $remote ) ) {
			return $cf;
		}
	}
	return filter_var( $remote, FILTER_VALIDATE_IP ) ? $remote : '0.0.0.0';
}

function yc_is_cloudflare_ip( $ip ) {
	if ( filter_var( $ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6 ) ) {
		foreach ( array( '2400:cb00:', '2606:4700:', '2803:f800:', '2405:b500:', '2405:8100:', '2a06:98c', '2c0f:f248:' ) as $prefix ) {
			if ( stripos( $ip, $prefix ) === 0 ) {
				return true;
			}
		}
		return false;
	}
	$long = ip2long( $ip );
	if ( $long === false ) {
		return false;
	}
	$ranges = array( '173.245.48.0/20', '103.21.244.0/22', '103.22.200.0/22', '103.31.4.0/22', '141.101.64.0/18', '108.162.192.0/18', '190.93.240.0/20', '188.114.96.0/20', '197.234.240.0/22', '198.41.128.0/17', '162.158.0.0/15', '104.16.0.0/13', '104.24.0.0/14', '172.64.0.0/13', '131.0.72.0/22' );
	foreach ( $ranges as $range ) {
		list( $net, $bits ) = explode( '/', $range );
		$mask = -1 << ( 32 - (int) $bits );
		if ( ( $long & $mask ) === ( ip2long( $net ) & $mask ) ) {
			return true;
		}
	}
	return false;
}

/**
 * حد أقصى لعدد الطلبات من نفس الزائر. يعيد false عند تجاوز الحد.
 * لا يُخزَّن عنوان الزائر نفسه، بل بصمة منه فقط.
 */
function yc_rate_limit( $bucket, $max, $window ) {
	$key  = 'yc_rl_' . substr( wp_hash( $bucket . '|' . yc_client_ip() ), 0, 24 );
	$data = get_transient( $key );
	$now  = time();
	if ( ! is_array( $data ) || ! isset( $data['n'], $data['until'] ) || $data['until'] <= $now ) {
		$data = array( 'n' => 0, 'until' => $now + $window );
	}
	if ( $data['n'] >= $max ) {
		return false;
	}
	$data['n']++;
	set_transient( $key, $data, max( 1, $data['until'] - $now ) );
	return true;
}

/**
 * التأكد أن الطلب صادر من صفحات الموقع نفسه.
 * النونس لا يصلح هنا لأن الصفحات مخزنة في كاش LiteSpeed وتنتهي صلاحيته للزوار.
 */
function yc_same_origin() {
	$host = strtolower( (string) wp_parse_url( home_url(), PHP_URL_HOST ) );
	$from = '';
	if ( ! empty( $_SERVER['HTTP_ORIGIN'] ) ) {
		$from = (string) $_SERVER['HTTP_ORIGIN'];
	} elseif ( ! empty( $_SERVER['HTTP_REFERER'] ) ) {
		$from = (string) $_SERVER['HTTP_REFERER'];
	}
	$from = strtolower( (string) wp_parse_url( $from, PHP_URL_HOST ) );
	return $from !== '' && preg_replace( '/^www\./', '', $from ) === preg_replace( '/^www\./', '', $host );
}

/** إنهاء طلب مرفوض برد JSON. */
function yc_ajax_reject( $message, $code = 403 ) {
	while ( ob_get_level() > 1 ) {
		ob_end_clean();
	}
	status_header( $code );
	nocache_headers();
	header( 'Content-Type: application/json; charset=utf-8' );
	echo wp_json_encode( array( 'ok' => false, 'error' => true, 'message' => $message ) );
	exit;
}

/** حارس موحد للطلبات العامة التي تكتب في قاعدة البيانات. */
function yc_ajax_guard( $bucket, $max, $window ) {
	if ( ! isset( $_SERVER['REQUEST_METHOD'] ) || $_SERVER['REQUEST_METHOD'] !== 'POST' ) {
		yc_ajax_reject( 'طريقة الطلب غير مسموحة.', 405 );
	}
	if ( ! yc_same_origin() ) {
		yc_ajax_reject( 'الطلب لم يصدر من الموقع.' );
	}
	if ( ! yc_rate_limit( $bucket, $max, $window ) ) {
		yc_ajax_reject( 'وصلنا منك أكثر من طلب خلال وقت قصير. حاول بعد قليل أو اتصل بنا مباشرة.', 429 );
	}
}

/** قراءة نص من POST منظفًا وبطول محدد. */
function yc_post_text( $key, $max = 200, $multiline = false ) {
	if ( ! isset( $_POST[ $key ] ) || ! is_scalar( $_POST[ $key ] ) ) {
		return '';
	}
	$value = wp_unslash( (string) $_POST[ $key ] );
	$value = $multiline ? sanitize_textarea_field( $value ) : sanitize_text_field( $value );
	return trim( mb_substr( $value, 0, $max ) );
}

/** تحويل رقم الجوال أو الهاتف السعودي إلى الصيغة المحلية، أو نص فارغ إن كان غير صحيح. */
function yc_normalize_phone( $raw ) {
	$raw = strtr( (string) $raw, array( '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4', '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9' ) );
	$num = preg_replace( '/\D+/', '', $raw );
	$num = preg_replace( '/^(00)?966/', '', $num );
	if ( preg_match( '/^[15]\d{8}$/', $num ) ) {
		$num = '0' . $num;
	}
	return preg_match( '/^0(5\d{8}|1[1-7]\d{7})$/', $num ) ? $num : '';
}

/* ---------------- توقيع معاملات «تحميل المزيد» ---------------- */

/** ما يُسمح للزائر بحمله من معاملات الاستعلام. */
function yc_clean_query_args( $args ) {
	$allowed = array( 'post_type', 'posts_per_page', 'paged', 'orderby', 'order', 'meta_key', 'tax_query', 'author', 'cat', 'post__not_in' );
	$args    = array_intersect_key( (array) $args, array_flip( $allowed ) );
	$per     = isset( $args['posts_per_page'] ) ? (int) $args['posts_per_page'] : 12;
	$args['posts_per_page']      = ( $per < 1 || $per > 48 ) ? 24 : $per;
	$args['paged']               = isset( $args['paged'] ) ? min( 500, max( 1, (int) $args['paged'] ) ) : 1;
	$args['post_type']           = 'post';
	$args['post_status']         = 'publish';
	$args['has_password']        = false;
	$args['ignore_sticky_posts'] = true;
	return $args;
}

function yc_sign_query( $args ) {
	$payload = rtrim( strtr( base64_encode( wp_json_encode( $args ) ), '+/', '-_' ), '=' );
	return $payload . '.' . substr( hash_hmac( 'sha256', $payload, wp_salt( 'nonce' ) ), 0, 40 );
}

function yc_verify_query( $token ) {
	$parts = explode( '.', trim( (string) $token, '/ ' ) );
	if ( count( $parts ) !== 2 ) {
		return false;
	}
	if ( ! hash_equals( substr( hash_hmac( 'sha256', $parts[0], wp_salt( 'nonce' ) ), 0, 40 ), $parts[1] ) ) {
		return false;
	}
	$args = json_decode( (string) base64_decode( strtr( $parts[0], '-_', '+/' ) ), true );
	return is_array( $args ) ? $args : false;
}

/* ---------------- ترويسات وإغلاق منافذ ---------------- */

add_action( 'send_headers', function () {
	if ( headers_sent() ) {
		return;
	}
	header( 'X-Content-Type-Options: nosniff' );
	header( 'X-Frame-Options: SAMEORIGIN' );
	header( 'Referrer-Policy: strict-origin-when-cross-origin' );
	header( 'Permissions-Policy: camera=(), microphone=(), geolocation=()' );
	header_remove( 'X-Powered-By' );
	header_remove( 'X-Pingback' );
} );

remove_action( 'wp_head', 'wp_generator' );
remove_action( 'wp_head', 'rsd_link' );
remove_action( 'wp_head', 'wlwmanifest_link' );
add_filter( 'the_generator', '__return_empty_string' );

/* XML-RPC غير مستخدم في الموقع، وهو مدخل شائع لتخمين كلمات المرور وهجمات pingback. */
add_filter( 'xmlrpc_enabled', '__return_false' );
add_filter( 'xmlrpc_methods', '__return_empty_array' );
add_filter( 'pings_open', '__return_false', 20 );

/* منع كشف أسماء دخول المستخدمين لغير المسجلين. */
add_filter( 'rest_endpoints', function ( $endpoints ) {
	if ( ! is_user_logged_in() ) {
		unset( $endpoints['/wp/v2/users'], $endpoints['/wp/v2/users/(?P<id>[\d]+)'] );
	}
	return $endpoints;
} );
add_action( 'template_redirect', function () {
	if ( ! is_user_logged_in() && isset( $_GET['author'] ) && ! is_array( $_GET['author'] ) && preg_match( '/^\d+$/', trim( (string) $_GET['author'] ) ) ) {
		wp_safe_redirect( home_url( '/' ), 302 );
		exit;
	}
}, 0 );
add_filter( 'redirect_canonical', function ( $redirect ) {
	return ( ! is_user_logged_in() && isset( $_GET['author'] ) ) ? false : $redirect;
} );
add_filter( 'login_errors', function () {
	return 'بيانات الدخول غير صحيحة.';
} );
add_filter( 'oembed_response_data', function ( $data ) {
	unset( $data['author_name'], $data['author_url'] );
	return $data;
} );

/* ---------------- نونس تلقائي لطلبات لوحة التحكم الخاصة بالقالب ---------------- */

const YC_ADMIN_NONCE = 'yc_theme_admin';

function yc_admin_ajax_check( $capability, $object_id = 0 ) {
	if ( ! check_ajax_referer( YC_ADMIN_NONCE, 'yc_nonce', false ) ) {
		wp_die( 'انتهت صلاحية الصفحة، حدّثها ثم حاول مرة أخرى.', '', array( 'response' => 403 ) );
	}
	$allowed = $object_id ? current_user_can( $capability, $object_id ) : current_user_can( $capability );
	if ( ! $allowed ) {
		wp_die( 'لا تملك صلاحية هذا الإجراء.', '', array( 'response' => 403 ) );
	}
}

add_action( 'admin_print_footer_scripts', function () {
	?>
	<script>
	(function ($) {
		if (!$ || !$.ajaxPrefilter) return;
		var nonce = <?php echo wp_json_encode( wp_create_nonce( YC_ADMIN_NONCE ) ); ?>;
		$.ajaxPrefilter(function (options) {
			if (!options.url || options.url.indexOf('admin-ajax.php') === -1 || options.crossDomain) return;
			if (typeof options.data === 'string' && /(^|&)action=(YTS|APB|pinned|yc_)/.test(options.data)) {
				options.data += '&yc_nonce=' + encodeURIComponent(nonce);
			}
		});
	})(window.jQuery);
	</script>
	<?php
}, 1 );

/* ---------------- مكتبات لوحة التحكم من الخادم نفسه بدل المواقع الخارجية ---------------- */

function yc_admin_fontawesome() {
	$html = '';
	foreach ( array( 'fontawesome', 'solid', 'regular', 'light', 'brands' ) as $file ) {
		$html .= '<link rel="stylesheet" href="' . esc_url( get_template_directory_uri() . '/components/styles/fontawesome/css/' . $file . '.css' ) . '">';
	}
	return $html;
}

function yc_print_jquery_ui() {
	wp_print_scripts( array( 'jquery-ui-sortable', 'jquery-ui-draggable', 'jquery-ui-droppable', 'jquery-ui-resizable', 'jquery-ui-datepicker', 'jquery-ui-slider', 'jquery-ui-tabs', 'jquery-ui-accordion' ) );
}

/* ---------------- قيم حقول لوحة التحكم ---------------- */

function yc_attr( $value ) {
	return is_scalar( $value ) ? htmlspecialchars( (string) $value, ENT_QUOTES, 'UTF-8' ) : '';
}

function yc_area( $value ) {
	return is_scalar( $value ) ? esc_textarea( (string) $value ) : '';
}
