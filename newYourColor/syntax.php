<?php
defined( 'ABSPATH' ) || exit;

class ThemeStatic extends ThemeTree {
	public function Locate() {
		if( is_feed() ) return ;
		if( !is_admin() ) {
			$currentURL = $this->GetCurrentURL();

			if( isset($_GET['page']) ) {
				$currentURL = str_replace(array('/?page=', '?page='), '/page/', $currentURL);
				wp_safe_redirect($currentURL);
				die();
			}
			if( isset($_GET['s']) ) {
				$currentURL = str_replace(array('/?s=', '?s='), '/search/', $currentURL);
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
				foreach( $category as $term ) {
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
	public function get_terms($args) {
		$terms = get_terms($args);
		return $terms;
	}
	public function get_posts($args) {
		$posts = get_posts($args);
		return $posts;
	}
	/** الرابط الحالي مبنيًا على دومين الموقع المحفوظ، لا على ترويسة Host التي يستطيع الزائر تزويرها. */
	public function GetCurrentURL() {
		$home = wp_parse_url( home_url() );
		$uri  = isset( $_SERVER['REQUEST_URI'] ) ? (string) $_SERVER['REQUEST_URI'] : '/';
		$uri  = '/' . ltrim( preg_replace( '#^https?://[^/]+#i', '', $uri ), '/' );
		return esc_url_raw( $home['scheme'] . '://' . $home['host'] . ( isset( $home['port'] ) ? ':' . $home['port'] : '' ) . $uri );
	}
	public function Paged() {
		if ( get_query_var('paged') ) { $paged = get_query_var('paged'); } else if ( get_query_var('page') ) {$paged = get_query_var('page'); } else {$paged = 1; }
		return $paged;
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