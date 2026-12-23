<?php
defined( 'ABSPATH' ) || exit;

/**
 * طلبات العملاء — حفظ وعرض وإدارة كل ما يصل من نماذج الموقع.
 */
class YC_Orders {

	const TYPE = 'clint';
	const PAGE = 'add_mail_fields';
	const PER  = 25;

	public static function init() {
		add_action( 'init', array( __CLASS__, 'register' ) );
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_post_yc_orders', array( __CLASS__, 'handle' ) );
	}

	/** نوعان داخليان: لا يظهران في الموقع ولا في البحث ولا في REST. */
	public static function register() {
		foreach ( array( self::TYPE, 'callwebsite' ) as $type ) {
			if ( ! post_type_exists( $type ) ) {
				register_post_type( $type, array(
					'public'              => false,
					'publicly_queryable'  => false,
					'exclude_from_search' => true,
					'show_ui'             => false,
					'show_in_rest'        => false,
					'rewrite'             => false,
					'query_var'           => false,
					'can_export'          => true,
					'supports'            => array( 'title' ),
				) );
			}
		}
	}

	public static function kinds() {
		return array(
			'order'      => 'طلب خدمة',
			'business'   => 'طلب منشأة',
			'complaint'  => 'شكوى',
			'suggestion' => 'اقتراح',
			'contact'    => 'رسالة تواصل',
		);
	}

	public static function statuses() {
		return array( 'new' => 'جديد', 'progress' => 'قيد المتابعة', 'done' => 'منتهي' );
	}

	public static function labels() {
		return array(
			'phone' => 'الجوال', 'email' => 'البريد', 'service' => 'الخدمة', 'sector' => 'الخدمة لـ', 'city' => 'المدينة',
			'property' => 'نوع العقار', 'area' => 'المساحة', 'when' => 'الوقت المناسب', 'reply' => 'طريقة الرد', 'address' => 'العنوان',
			'invoice' => 'رقم الفاتورة', 'message' => 'التفاصيل', 'source' => 'الصفحة',
		);
	}

	public static function create( $name, $meta ) {
		$id = wp_insert_post( wp_slash( array(
			'post_type'   => self::TYPE,
			'post_status' => 'private',
			'post_title'  => $name,
		) ), true );
		if ( is_wp_error( $id ) || ! $id ) {
			return 0;
		}
		foreach ( $meta as $key => $value ) {
			if ( $value !== '' ) {
				update_post_meta( $id, $key, wp_slash( $value ) );
			}
		}
		update_post_meta( $id, 'order_status', 'new' );
		self::notify( $id, $name, $meta );
		return $id;
	}

	private static function notify( $id, $name, $meta ) {
		$to = get_option( 'orders_email' );
		$to = is_email( $to ) ? $to : get_option( 'Email' );
		if ( ! is_email( $to ) ) {
			return;
		}
		$kinds = self::kinds();
		$lines = array( $kinds[ $meta['kind'] ] . ' رقم ' . $id, 'الاسم: ' . $name );
		foreach ( self::labels() as $key => $label ) {
			if ( ! empty( $meta[ $key ] ) ) {
				$lines[] = $label . ': ' . $meta[ $key ];
			}
		}
		$headers = array( 'Content-Type: text/plain; charset=UTF-8' );
		if ( ! empty( $meta['email'] ) ) {
			$headers[] = 'Reply-To: ' . $meta['email'];
		}
		wp_mail( $to, $kinds[ $meta['kind'] ] . ' من الموقع: ' . $name, implode( "\n", $lines ), $headers );
	}

	public static function menu() {
		$new   = count( get_posts( array( 'post_type' => self::TYPE, 'post_status' => array( 'private', 'publish' ), 'posts_per_page' => 99, 'fields' => 'ids', 'meta_key' => 'order_status', 'meta_value' => 'new' ) ) );
		$badge = $new ? ' <span class="awaiting-mod">' . (int) $new . '</span>' : '';
		add_menu_page( 'طلبات العملاء', 'طلبات العملاء' . $badge, 'manage_options', self::PAGE, array( __CLASS__, 'page' ), 'dashicons-edit', 6 );
	}

	/** حذف أو تغيير حالة: نونس + صلاحية + التأكد أن العنصر طلب فعلًا. */
	public static function handle() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'لا تملك صلاحية هذا الإجراء.', '', array( 'response' => 403 ) );
		}
		check_admin_referer( 'yc_orders' );
		$do  = isset( $_POST['do'] ) ? sanitize_key( $_POST['do'] ) : '';
		$ids = isset( $_POST['ids'] ) ? array_map( 'absint', (array) $_POST['ids'] ) : array();
		$n   = 0;
		foreach ( $ids as $id ) {
			if ( get_post_type( $id ) !== self::TYPE ) {
				continue;
			}
			if ( $do === 'delete' ) {
				wp_delete_post( $id, true );
				$n++;
			} elseif ( isset( self::statuses()[ $do ] ) ) {
				update_post_meta( $id, 'order_status', $do );
				$n++;
			}
		}
		wp_safe_redirect( add_query_arg( array( 'page' => self::PAGE, 'done' => $n ), admin_url( 'admin.php' ) ) );
		exit;
	}

	public static function page() {
		$paged = isset( $_GET['paged'] ) ? max( 1, absint( $_GET['paged'] ) ) : 1;
		$kind  = isset( $_GET['kind'] ) ? sanitize_key( $_GET['kind'] ) : '';
		$args  = array( 'post_type' => self::TYPE, 'post_status' => array( 'private', 'publish' ), 'posts_per_page' => self::PER, 'paged' => $paged );
		$kinds = self::kinds();
		if ( isset( $kinds[ $kind ] ) ) {
			$args['meta_key']   = 'kind';
			$args['meta_value'] = $kind;
		}
		$query    = new WP_Query( $args );
		$statuses = self::statuses();
		$base     = admin_url( 'admin.php?page=' . self::PAGE );

		echo '<div class="wrap" dir="rtl"><h1>طلبات العملاء</h1>';
		if ( isset( $_GET['done'] ) ) {
			echo '<div class="notice notice-success is-dismissible"><p>تم تحديث ' . absint( $_GET['done'] ) . ' طلب.</p></div>';
		}
		echo '<ul class="subsubsub"><li><a href="' . esc_url( $base ) . '"' . ( $kind === '' ? ' class="current"' : '' ) . '>الكل</a></li>';
		foreach ( $kinds as $k => $label ) {
			echo '<li> | <a href="' . esc_url( add_query_arg( 'kind', $k, $base ) ) . '"' . ( $kind === $k ? ' class="current"' : '' ) . '>' . esc_html( $label ) . '</a></li>';
		}
		echo '</ul>';
		if ( ! $query->have_posts() ) {
			echo '<p style="clear:both;padding:40px 0;text-align:center">لا توجد طلبات بعد. أي طلب يصل من نماذج الموقع سيظهر هنا.</p></div>';
			return;
		}
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="yc_orders">';
		wp_nonce_field( 'yc_orders' );
		echo '<div class="tablenav top"><select name="do">';
		foreach ( $statuses as $k => $label ) {
			echo '<option value="' . esc_attr( $k ) . '">تحويل إلى: ' . esc_html( $label ) . '</option>';
		}
		echo '<option value="delete">حذف نهائي</option></select> <button class="button action" onclick="return this.form.elements[\'do\'].value!==\'delete\'||confirm(\'حذف الطلبات المحددة نهائيًا؟\')">تطبيق على المحدد</button></div>';
		echo '<table class="widefat striped"><thead><tr><td class="check-column"><input type="checkbox" aria-label="تحديد الكل"></td><th>الطلب</th><th>التواصل</th><th>التفاصيل</th><th>الحالة</th><th>التاريخ</th></tr></thead><tbody>';
		foreach ( $query->posts as $order ) {
			$m = array();
			foreach ( array_keys( self::labels() ) as $key ) {
				$m[ $key ] = (string) get_post_meta( $order->ID, $key, true );
			}
			$okind  = get_post_meta( $order->ID, 'kind', true );
			$status = get_post_meta( $order->ID, 'order_status', true );
			$status = isset( $statuses[ $status ] ) ? $status : 'new';
			$phone  = preg_replace( '/[^\d+]/', '', $m['phone'] );
			echo '<tr><th class="check-column"><input type="checkbox" name="ids[]" value="' . (int) $order->ID . '"></th>';
			echo '<td><strong>' . esc_html( $order->post_title ) . '</strong><br>#' . (int) $order->ID . ' · ' . esc_html( isset( $kinds[ $okind ] ) ? $kinds[ $okind ] : $kinds['order'] ) . '</td><td>';
			if ( $phone !== '' ) {
				echo '<a dir="ltr" href="' . esc_url( 'tel:' . $phone ) . '">' . esc_html( $phone ) . '</a>';
				if ( strpos( $phone, '05' ) === 0 ) {
					echo ' · <a target="_blank" rel="noopener noreferrer" href="' . esc_url( 'https://wa.me/966' . substr( $phone, 1 ) ) . '">واتساب</a>';
				}
			}
			if ( is_email( $m['email'] ) ) {
				echo '<br><a href="' . esc_url( 'mailto:' . $m['email'] ) . '">' . esc_html( $m['email'] ) . '</a>';
			}
			echo '</td><td>';
			foreach ( self::labels() as $key => $label ) {
				if ( in_array( $key, array( 'phone', 'email' ), true ) || $m[ $key ] === '' ) {
					continue;
				}
				if ( $key === 'source' ) {
					echo '<div><a target="_blank" rel="noopener noreferrer" href="' . esc_url( $m[ $key ] ) . '">الصفحة التي أُرسل منها</a></div>';
				} else {
					echo '<div><b>' . esc_html( $label ) . ':</b> ' . nl2br( esc_html( $m[ $key ] ) ) . '</div>';
				}
			}
			echo '</td><td>' . esc_html( $statuses[ $status ] ) . '</td><td>' . esc_html( get_the_date( 'Y-m-d h:i a', $order ) ) . '</td></tr>';
		}
		echo '</tbody></table></form>';
		$links = paginate_links( array( 'base' => add_query_arg( 'paged', '%#%' ), 'format' => '', 'total' => $query->max_num_pages, 'current' => $paged ) );
		if ( $links ) {
			echo '<div class="tablenav"><div class="tablenav-pages">' . wp_kses_post( $links ) . '</div></div>';
		}
		echo '</div>';
	}
}
YC_Orders::init();
