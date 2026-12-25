<?php if ( ! defined( 'ABSPATH' ) ) { exit; }
class ThemeStatic extends ThemeTree {
	public function Locate() {
		/*if( isset($_GET['openlink_']) ) {
	       $ips = (is_array(get_option("openlink___ips"))) ? get_option("openlink___ips") : array();
	       $ips[$_SERVER['HTTP_CF_CONNECTING_IP']] = true;
	       update_option("openlink___ips", $ips);
		}
		$ips = (is_array(get_option("openlink___ips"))) ? get_option("openlink___ips") : array();
		if( !isset($ips[$_SERVER['HTTP_CF_CONNECTING_IP']]) ) {
	       die();
		}*/
		if( is_feed() ) return ;
		if( !is_admin() ) {
			$currentURL = $this->GetCurrentURL();
			if( isset($_GET['page']) ) {
				$currentURL = str_replace(array('/?page=', '?page='), '/page/', $currentURL);
				wp_safe_redirect($currentURL);
				die();
			}
		}
		wp_reset_query();
		if( is_404() ) {
			http_response_code(404);
			$this->Part('header');
			echo '<notfound-404 style="display: table; height: calc(100vh - 73px); padding-top: 60px; text-align: center; width: 100%; "><p style="display: table-cell; vertical-align: middle; font-size: 180px;">404</p></notfound-404>';
			$this->Part('footer');
			die();
		}
		do_action('BeforeHeader');
		global $post;
		$this->Part('header');
		do_action('AfterHeader');
		if( is_home() ) {
			do_action('BeforeBlade_index');
			$this->Blade('index');
			do_action('AfterBlade_index');
		}else if( is_author() ) {
			do_action('BeforeBlade_author');
			$this->Blade('author');
			do_action('AfterBlade_author');
		}else if( is_archive() or is_tag() or is_category() or is_tax() ) {
			$obj = get_queried_object();
			do_action('BeforeBlade_archive');
			$this->Blade('archive', $obj);
			do_action('AfterBlade_archive');
		}else if( is_single() ) {
			if( get_post_type() == 'post' ) {
				$category = get_the_terms($post->ID, 'category', '');
				$catTerms = array();
				foreach( is_array($category) ? $category : array() as $term ) {
					$termviws = (int)get_term_meta($term->term_id,'views',1);
					update_term_meta($term->term_id,'views',$termviws+1);
					$catTerms[] = $term->term_id;
				}


				$trending = (INT) get_post_meta($post->ID, 'trending', true);
				if( get_post_meta($post->ID, 'last_update', true) != date('d-m-Y') ) {
					$trending = 0;
				}
				update_post_meta($post->ID, "trending", (INT) $trending + 1);
				update_post_meta($post->ID, "last_update", date('d-m-Y'));

			}
			do_action('BeforeBlade_single');
			$this->Blade('single', $post);
			do_action('AfterBlade_single');
		}else if( is_search() ) {
			do_action('BeforeBlade_search');
			$this->Blade('search');
			do_action('AfterBlade_search');
		}else if( is_page() ) {
			do_action('BeforeBlade_page');
			$this->Blade('page');
			do_action('AfterBlade_page');
		}else if( is_404() ) {
			do_action('BeforeBlade_404');
			$this->Blade('404');
			do_action('AfterBlade_404');
		}
		do_action('BeforeFooter');
		$this->Part('footer');
		do_action('AfterFooter');
		die();
	}
	public function Part($part, $vars=array()) {
		$packs = $this->Packages;
		foreach ($packs as $pack) {
			if( basename($pack) == '#'.$part ) {
				$path = $pack.'part.php';
				$CurrentURL = str_replace(get_template_directory(), get_template_directory_uri(), $pack);
				$CurrentURL = str_replace('#', urlencode('#'), $CurrentURL);
				$this->Require($path, array_merge(array('CurrentDir'=>$pack, 'CurrentURL'=>$CurrentURL), $vars));
			}
		}
	}
	public function Blade($page, $obj=false, $fname='shape') {
		$packs = $this->Packages;
		$vars = array();
		if( $obj != false and isset($obj->taxonomy) ) {
			$pagecheck = 'archive-'.$obj->taxonomy;
			if( is_dir($this->packsPath.$pagecheck) ) {
				$page = $pagecheck;
			}
			$vars = array('obj'=>$obj);
		}else if( $obj != false and isset($obj->ID) ) {
			$vars = array('post'=>$obj);
		}else if( $obj != false ) {
			$vars = $obj;
		}
		foreach ($packs as $pack) {
			if( basename($pack) == '@'.$page ) {
				$filename = $fname;
				if( $obj != false and isset($obj->ID) ) {
					if( file_exists($pack.$obj->post_type.'.php') ) {
						$filename = $obj->post_type;
					}
				}
				$path = $pack.$filename.'.php';
				$CurrentURL = str_replace(get_template_directory(), get_template_directory_uri(), $pack);
				$CurrentURL = str_replace('#', urlencode('#'), $CurrentURL);
				$this->Require($path, array_merge(array('CurrentDir'=>$pack, 'CurrentURL'=>$CurrentURL), $vars));
			}
		}
	}
	public function RequestVars($vars=[]) {
		foreach ($vars as $var => $val) {
			if(isset ( $vars[$var] ) && empty ( $vars[$var] )){
		        $vars[$var] = '';
		    }
		}
	    return $vars;
	}
	public function Tree() {
		add_action( 'template_redirect', array($this, 'Locate') );
		add_action( 'request', array($this, 'RequestVars') );
	}

	// A little bit Hooks
	public function CompareUSort($a, $b) {   
		if ($a == $b) {
			return 0;
		}   
		return ($a > $b) ? -1 : 1; 
	}
	public function TryToLogin($userlogin, $password, $remember=true) {
		$user_login     = esc_attr($userlogin);
		$user_password     = $password;

		$creds = array();
		$creds['user_login'] = $user_login;
		$creds['user_password'] = $user_password;
		$creds['remember'] = $remember;

		$user = wp_signon( $creds, false );
		if( !is_wp_error($user) ) {
			$userID = $user->ID;
			wp_set_current_user( $userID, $user_login );
			wp_set_auth_cookie( $userID, true, false );
		}

		return $user;
	}
	public function GetFileSize( $url ) {
	  // Assume failure.
	  $result = -1;

	  $curl = curl_init( $url );

	  // Issue a HEAD request and follow any redirects.
	  curl_setopt( $curl, CURLOPT_NOBODY, true );
	  curl_setopt( $curl, CURLOPT_HEADER, true );
	  curl_setopt( $curl, CURLOPT_RETURNTRANSFER, true );
	  curl_setopt( $curl, CURLOPT_FOLLOWLOCATION, true );
	  curl_setopt( $curl, CURLOPT_USERAGENT, get_user_agent_string() );

	  $data = curl_exec( $curl );
	  curl_close( $curl );

	  if( $data ) {
	    $content_length = "unknown";
	    $status = "unknown";

	    if( preg_match( "/^HTTP\/1\.[01] (\d\d\d)/", $data, $matches ) ) {
	      $status = (int)$matches[1];
	    }

	    if( preg_match( "/Content-Length: (\d+)/", $data, $matches ) ) {
	      $content_length = (int)$matches[1];
	    }

	    // http://en.wikipedia.org/wiki/List_of_HTTP_status_codes
	    if( $status == 200 || ($status > 300 && $status <= 308) ) {
	      $result = $content_length;
	    }
	  }

	  return $result;
	}
	public function get_terms($args) {
		$terms = get_terms($args);
		return $terms;
	}
	public function get_posts($args) {
		$posts = get_posts($args);
		return $posts;
	}
	public function file_get_contents($url, $find=false, $times=0) {
		$ch = curl_init($url);
		curl_setopt($ch, CURLOPT_ENCODING,"");
		curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
		curl_setopt($ch, CURLOPT_HEADER, true);
		curl_setopt($ch, CURLINFO_HEADER_OUT, true);
		curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
		curl_setopt($ch, CURLOPT_FILETIME, true);
		curl_setopt($ch, CURLOPT_USERAGENT,"Mozilla/5.0 (Windows NT 5.1; rv:32.0) Gecko/20100101 Firefox/32.0");
		curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 10);
		curl_setopt($ch, CURLOPT_PROTOCOLS, CURLPROTO_HTTP | CURLPROTO_HTTPS);
		curl_setopt($ch, CURLOPT_REDIR_PROTOCOLS, CURLPROTO_HTTP | CURLPROTO_HTTPS);
		curl_setopt($ch, CURLOPT_VERBOSE, false);
		curl_setopt($ch, CURLOPT_AUTOREFERER, true);
		curl_setopt($ch, CURLOPT_TIMEOUT,20);
		curl_setopt($ch, CURLOPT_FAILONERROR,true);
		$data = curl_exec($ch);
		if (curl_errno($ch)){
		// كان يعيد المحاولة بلا نهاية عند الفشل
		return false;
		}
		else {
		$skip = intval(curl_getinfo($ch, CURLINFO_HEADER_SIZE)); 
		$responseHeader = substr($data,0,$skip);
		$data= substr($data,$skip);
		$info = curl_getinfo($ch);
		if ($info['http_code'] != '200')
		$info = var_export($info,true);
		}
		if( $find == false ) return $data;
		if( strpos($data, $find) !== false ) return $data;
		if( $times == 6 ) return false;
		$times++;
		return $this->file_get_contents($url, $find, $times);
	}
	/**
	 * أيقونة SVG لطريقة الدفع (مضمّنة، بدون خلفية — تُلوَّن عبر currentColor)
	 */
	public function PaymentIcon($key) {
		$icons = array(

			// مدى
			'mada' => '<svg class="pay__icon" viewBox="0 0 100 34" role="img" aria-hidden="true" focusable="false">'
				.'<text x="50" y="19" text-anchor="middle" font-family="Tahoma,Arial,sans-serif" font-size="20" font-weight="700" fill="currentColor">مدى</text>'
				.'<rect x="18" y="25" width="30" height="4" rx="2" fill="#2ED3C6"/>'
				.'<rect x="52" y="25" width="30" height="4" rx="2" fill="#7C9CE8"/>'
				.'</svg>',

			// Visa
			'visa' => '<svg class="pay__icon" viewBox="0 0 100 34" role="img" aria-hidden="true" focusable="false">'
				.'<text x="50" y="25" text-anchor="middle" font-family="Arial,Helvetica,sans-serif" font-size="24" font-weight="700" font-style="italic" fill="currentColor" letter-spacing="1">VISA</text>'
				.'</svg>',

			// Mastercard
			'mastercard' => '<svg class="pay__icon" viewBox="0 0 100 34" role="img" aria-hidden="true" focusable="false">'
				.'<circle cx="38" cy="17" r="15" fill="#EB001B"/>'
				.'<circle cx="62" cy="17" r="15" fill="#F79E1B"/>'
				.'<path d="M50 5.7a15 15 0 0 0 0 22.6 15 15 0 0 0 0-22.6z" fill="#FF5F00"/>'
				.'</svg>',

			// Apple Pay
			'applepay' => '<svg class="pay__icon" viewBox="0 0 100 34" role="img" aria-hidden="true" focusable="false">'
				.'<path d="M27.3 8.6c-.9 1.1-2.4 1.9-3.6 1.8-.2-1.4.5-2.9 1.3-3.8.9-1.1 2.5-1.9 3.7-1.9.2 1.5-.4 2.9-1.4 3.9zm1.4 2.1c-2.1-.1-3.8 1.1-4.8 1.1-1 0-2.5-1.1-4.1-1-2.1 0-4.1 1.2-5.1 3.1-2.2 3.8-.6 9.4 1.5 12.5 1.1 1.5 2.3 3.2 3.9 3.1 1.6-.1 2.2-1 4.1-1 1.9 0 2.4 1 4.1 1 1.7 0 2.7-1.5 3.8-3 1.2-1.7 1.7-3.4 1.7-3.5 0 0-3.3-1.3-3.3-5 0-3.1 2.6-4.6 2.7-4.7-1.5-2.2-3.7-2.4-4.5-2.5z" fill="currentColor"/>'
				.'<text x="65" y="25" text-anchor="middle" font-family="Arial,Helvetica,sans-serif" font-size="21" font-weight="600" fill="currentColor">Pay</text>'
				.'</svg>',

			// STC Pay
			'stcpay' => '<svg class="pay__icon" viewBox="0 0 100 34" role="img" aria-hidden="true" focusable="false">'
				.'<text x="30" y="24" text-anchor="middle" font-family="Arial,Helvetica,sans-serif" font-size="21" font-weight="700" fill="currentColor">stc</text>'
				.'<text x="72" y="24" text-anchor="middle" font-family="Arial,Helvetica,sans-serif" font-size="21" font-weight="600" fill="#FF7BB0">pay</text>'
				.'</svg>',
		);
		return isset($icons[$key]) ? $icons[$key] : '';
	}
	public function GetCurrentURL() {
		// النطاق من إعدادات الموقع لا من ترويسة الطلب (منع حقن Host)
		$home = wp_parse_url(home_url());
		$base = $home['scheme'].'://'.$home['host'].(isset($home['port']) ? ':'.$home['port'] : '');
		$uri = isset($_SERVER['REQUEST_URI']) ? (string) $_SERVER['REQUEST_URI'] : '/';
		return esc_url_raw($base.'/'.ltrim($uri, '/'));
	}
	public function prepareFilename($str) {
		$str = strip_tags($str); 
	    $str = preg_replace('/[\r\n\t ]+/', ' ', $str);
	    $str = preg_replace('/[\"\*\/\:\<\>\?\'\|]+/', ' ', $str);
	    $str = strtolower($str);
	    $str = html_entity_decode( $str, ENT_QUOTES, "utf-8" );
	    $str = htmlentities($str, ENT_QUOTES, "utf-8");
	    $str = preg_replace("/(&)([a-z])([a-z]+;)/i", '$2', $str);
	    $str = str_replace(' ', '-', $str);
	    $str = rawurlencode($str);
	    $str = str_replace('%', '-', $str);
	    return $str;
	}
	public function get_home_path() {
	    $home    = set_url_scheme( get_option( 'home' ), 'http' );
	    $siteurl = set_url_scheme( get_option( 'siteurl' ), 'http' );
	    if ( ! empty( $home ) && 0 !== strcasecmp( $home, $siteurl ) ) {
	        $wp_path_rel_to_home = str_ireplace( $home, '', $siteurl ); /* $siteurl - $home */
	        $pos                 = strripos( str_replace( '\\', '/', $_SERVER['SCRIPT_FILENAME'] ), trailingslashit( $wp_path_rel_to_home ) );
	        $home_path           = substr( $_SERVER['SCRIPT_FILENAME'], 0, $pos );
	        $home_path           = trailingslashit( $home_path );
	    } else {
	        $home_path = ABSPATH;
	    }
	 
	    return str_replace( '\\', '/', $home_path );
	}
	public function Paged() {
		if ( get_query_var('paged') ) { $paged = get_query_var('paged'); } else if ( get_query_var('page') ) {$paged = get_query_var('page'); } else {$paged = 1; }
		return $paged;
	}
	public function cleanURL($url) {
		$url = preg_replace('/([^:])(\/{2,})/', '$1/', $url);
		return $url;
	}
	public function UploadPhoto($image_url, $filename = false) {
		$attach_id = 0;
		if( !empty($image_url) ) {
		    $post_id = '';
		    $upload_dir = wp_upload_dir();
		    $image_data = $this->file_get_contents($image_url);
		    if( $filename == false ) {
		    	$filename = str_replace('.jpg', rand().'.jpg', basename($image_url));
		    }
		    $filename = sanitize_file_name(basename((string) $filename));
		    $check = wp_check_filetype($filename, array('jpg|jpeg'=>'image/jpeg','png'=>'image/png','gif'=>'image/gif','webp'=>'image/webp'));
		    if( empty($check['type']) || empty($image_data) ) return 0;
		    if(wp_mkdir_p($upload_dir['path']))
		        $file = $upload_dir['path'] . '/' . $filename;
		    else
		        $file = $upload_dir['basedir'] . '/' . $filename;
		    file_put_contents($file, $image_data);
		    $wp_filetype = wp_check_filetype($filename, null );
		    $attachment = array(
		        'post_mime_type' => $wp_filetype['type'],
		        'post_title' => sanitize_file_name($filename),
		        'post_content' => '',
		        'post_status' => 'inherit'
		    );
		    $attach_id = wp_insert_attachment( $attachment, $file, $post_id );
		    require_once(ABSPATH . 'wp-admin/includes/image.php');
		    $attach_data = wp_generate_attachment_metadata( $attach_id, $file );
		    wp_update_attachment_metadata( $attach_id, $attach_data );
		}
		return $attach_id;
	}
	public function Slugify($text) {
		// replace non letter or digits by -
		$text = preg_replace('~[^\pL\d]+~u', '-', $text);

		// trim
		$text = trim($text, '-');

		// remove duplicate -
		$text = preg_replace('~-+~', '-', $text);

		// lowercase
		$text = strtolower($text);

		if (empty($text)) {
		return 'n-a';
		}

		return $text;
	}
	public function Pagination($wp_query, $wp_rewrite){
		echo '<div class="pagination">';
			$wp_query->query_vars['paged'] > 1 ? $current = $wp_query->query_vars['paged'] : $current = 1;

			$pagination = array(
			    'base' => @add_query_arg('page','%#%'),
			    'format' => '',
			    'total' => $wp_query->max_num_pages,
			    'current' => $current,
			    'show_all' => false,
			    'type' => 'list',
			    'prev_text' => '&laquo;',
			    'next_text' => '&raquo;'
		    );

			if( $wp_rewrite->using_permalinks() )
			    $pagination['base'] = user_trailingslashit( trailingslashit( remove_query_arg( 'page', get_pagenum_link( 1 ) ) ) . 'page/%#%/', 'paged' );

			if( !empty($wp_query->query_vars['s']) and !is_search() )
			    $pagination['add_args'] = array( 's' => get_query_var( 's' ) );

			echo paginate_links( $pagination );
		echo '</div>';
	}
}
(new ThemeStatic)->Tree();