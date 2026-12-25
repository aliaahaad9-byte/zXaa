<?php if ( ! defined( 'ABSPATH' ) ) { exit; }
class AjaxCenter {
     private $ThemeStatic;
	function __construct() {
		$this->ThemeStatic = new ThemeStatic;
	}
	public function QueryEndpoint() {
		add_rewrite_endpoint( 'AjaxCenter', EP_ROOT );
	}
	public function AjaxCenterPage() {
		if($AjaxCenter = get_query_var('AjaxCenter')){
			$Action = explode('/', $AjaxCenter)[0];
			$Before = explode('/', $AjaxCenter);
			if (isset($Before[1])){
				$Params = explode($Action.'/', $AjaxCenter)[1];
			}else{
				$Params = explode($Action.'/', $AjaxCenter)[0];
			}
			$AjaxCenterPath = get_template_directory().'/components/packs/AjaxCenter/';
			$AjaxCenterURL = get_template_directory_uri().'/components/packs/AjaxCenter/';
			// قائمة بيضاء: لا يُضمَّن أي ملف خارج هذه الأسماء
			$Allowed = array('AddComment', 'Loadmore', 'RateAjax', 'RelatedPosts', 'UserSubmissions', 'callupdate', 'removepost', 'sendinfo', 'singletabs');
			if( !in_array($Action, $Allowed, true) ) {
				status_header(404);
				nocache_headers();
				header('Content-Type: application/json; charset=utf-8');
				echo '{}';
				die();
			}
	    	require($AjaxCenterPath.$Action.'.php');
	    	die();
	    }
	}
	public function Setup() {
		add_action( 'init', array( $this, 'QueryEndpoint' ) );
		add_action( 'BeforeHeader', array( $this, 'AjaxCenterPage' ) );
	}
}
(new AjaxCenter)->Setup();