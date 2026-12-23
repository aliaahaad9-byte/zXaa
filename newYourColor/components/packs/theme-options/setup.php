<?php
defined( 'ABSPATH' ) || exit;

define('YTS_Path', trailingslashit( dirname( __FILE__ ) ));
$YTSURL = explode(get_template_directory(), trailingslashit( dirname( __FILE__ ) ))[1];
$YTSURL = get_template_directory_uri().$YTSURL;
define('YTS_URL', $YTSURL);
/////////////////////////////////
class YTS {
	private $args;
	private $boxes;

	public function __construct($arguments=array()) {
	    $this->args = $arguments;

	    $layouts = array();
	    $metaboxes = array();
	    $Config = array();
		require(YTS_Path.'/layouts.php');
		require(YTS_Path.'/fields.php');
		require(YTS_Path.'/config.php');
		$this->layouts = $layouts;
		$this->boxes = $metaboxes;
		$this->ConfigTheme = $Config;
	}
	private function Methods() {
		return $this->stripslashes_deep($_POST);
	}
	protected function stripslashes_deep($value) {
	    $value = is_array($value) ? array_map(array($this, 'stripslashes_deep'), $value) : stripslashes($value);
	    return $value;
	}
	public function CanSave() {
		$return = false;
		if( current_user_can('manage_options') ) {
			$return = true;
		}
		return $return;
	}
	public function AdminEnqueue() {
		echo '<link rel="stylesheet" type="text/css" media="all" href="'.YTS_URL.'UI/style.css?'.rand().'" />';
		if( !is_rtl() ) {
			echo '<link rel="stylesheet" type="text/css" media="all" href="'.YTS_URL.'UI/ltr.css?'.rand().'" />';
		}
	}
	public function AdminFooter() {
		
	}
	public function SetupYTS() {
		add_action( 'admin_menu', array($this,'SetupControlPanel') );
		add_action('admin_enqueue_scripts', array($this, 'AdminEnqueue'));
		add_action('admin_footer', array($this, 'AdminFooter'));
	}
	public function UpdateOption($key, $val) {
		if( $this->CanSave() ) {
			update_option($key, $val);
		}
	}
	public function DeleteOption($key) {
		if( $this->CanSave() ) {
			delete_option($key);
		}
	}
	public function SaveOptions($FieldsID) {
		if( $this->CanSave() ) {
			$v = $this->boxes[$FieldsID];
			if( $v['type'] == 'layouts' ) {
				if( isset($this->Methods()[$k]) ) {
					$this->UpdateOption($k, $this->Methods()[$k]);
				}
			}else if( $v['type'] == 'fields' ) {
				foreach ($v['fields'] as $kf => $vf) {
					if( isset($this->Methods()[$vf['id']]) ) {
						if( $vf['type'] == 'textarea_code' ) {
							$this->UpdateOption($vf['id'], stripslashes($this->Methods()[$vf['id']]));
						}else {
							$this->UpdateOption($vf['id'], $this->Methods()[$vf['id']]);
						}
						if( isset($vf['switch']) and $vf['switch'] == true ) {
							$this->UpdateOption($vf['id'].'_switch', (isset($this->Methods()[$vf['id'].'_switch'])) ? $this->Methods()[$vf['id'].'_switch'] : 0);
						}
					}else {
						$this->DeleteOption($vf['id']);
					}
				}
			}
		}
	}
	public function ImportExportPanel() {
		echo yc_admin_fontawesome();
		echo '<div style="height:20px;"></div>';
		echo '<form action="" method="POST" enctype="multipart/form-data">';
			echo '<div class="YTSData">';
				$name = (is_rtl()) ? 'تصدير الإعدادات' : 'Export settings';
				echo '<div class="Heading">';
					echo '<h2>'.$name.'</h2>';
				echo '</div>';
				echo '<div id="YTSTabInner">';
					echo '<div class="yts-field yts-field-Exportdata yts-type-textarea_code">';
						echo '<div class="yts-field-inner" style="float:none;width:auto;">';
							$JSON = array();
							foreach ($this->boxes as $k => $v) {
								if( $v['type'] == 'layouts' ) {
									$JSON[$k] = YT_Option($k);
								}else if( $v['type'] == 'fields' ) {
									foreach ($v['fields'] as $kf => $vf) {
										$JSON[$vf['id']] = YT_Option($vf['id']);
										if( isset($vf['switch']) and $vf['switch'] == true ) {
											$JSON[$vf['id'].'_switch'] = YT_Option($vf['id'].'_switch');
										}
									}
								}
							}
							$JSON = json_encode($JSON);
							echo '<textarea autocomplete="off" autocorrect="off" autocapitalize="off" spellcheck="false" onFocus="this.focus();this.select();" onClick="this.focus();this.select();" style="height:300px;direction:ltr;">'.$JSON.'</textarea>';
						echo '</div>';
					echo '</div>';
				echo '</div>';
			echo '</div>';
			echo '<div style="height:20px;"></div>';
			echo '<div class="YTSData">';
				$name = (is_rtl()) ? 'إستيراد إعدادات' : 'Import settings';
				echo '<div class="Heading">';
					echo '<h2>'.$name.'</h2>';
				echo '</div>';
				echo '<div id="YTSTabInner">';
					if( isset($this->Methods()['YTSSubmit']) ) {
							check_admin_referer( 'yts_save', 'yts_nonce' );
						$json = json_decode( (string) $this->Methods()['ImportData'], true );
						if( !is_array($json) ) $json = json_decode( stripslashes( (string) $this->Methods()['ImportData'] ), true );
						/* تُستورد حقول القالب المعروفة فقط، فلا يمكن تغيير إعدادات ووردبريس نفسها من هنا */
						$known = array();
						foreach( $this->boxes as $bk => $bv ) {
							if( $bv['type'] == 'layouts' ) { $known[$bk] = true; continue; }
							foreach( $bv['fields'] as $bf ) {
								if( empty($bf['id']) ) continue;
								$known[$bf['id']] = true;
								$known[$bf['id'].'_switch'] = true;
							}
						}
						foreach( array_intersect_key( is_array($json) ? $json : array(), $known ) as $k => $v ) {
							$this->UpdateOption($k, $v);
						}
						echo '<div class="alert alert-success">'.((is_rtl()) ? 'تم إستيراد الإعدادات !!' : 'Settings imported !!').'</div>';
					}
					echo '<div class="yts-field yts-field-Exportdata">';
						echo '<label for="Exportdata">كود الإستيراد</label>';
						echo '<div class="yts-field-inner">';
							echo '<textarea name="ImportData" style="height:300px;direction:ltr;"></textarea>';
						echo '</div>';
					echo '</div>';
				echo '</div>';
			echo '</div>';
			echo '<input type="hidden" name="YTSSubmit" value="1" />';
				wp_nonce_field( 'yts_save', 'yts_nonce' );
			echo '<div class="YTSBottomBar">';
				$text = (is_rtl()) ? 'إستيراد الإعدادات' : 'Import settings';
				echo '<button type="submit"><i class="fa fa-check"></i> '.$text.'</button>';
			echo '</div>';
		echo '</form>';
	}
	public function ControlPanelFields($current='') {
		// CSS
		echo '<link rel="stylesheet" type="text/css" media="all" href="'.YTS_URL.'UI/css/codemirror.css" />';
		echo '<link rel="stylesheet" type="text/css" media="all" href="'.YTS_URL.'UI/css/richtext.min.css" />';
		echo yc_admin_fontawesome();
		echo '<link id="bsdp-css" href="'.get_template_directory_uri().'/components/vendor/bootstrap-datepicker/bootstrap-datepicker3.min.css" rel="stylesheet">';
		echo '<link href="'.APB_URL.'UI/css/datepicker.css?'.rand().'" rel="stylesheet">';
		echo '<link href="'.APB_URL.'UI/css/colorpicker.css?'.rand().'" rel="stylesheet">';

		echo '<script type="text/javascript">$ = jQuery;</script>';
		echo '<script type="text/javascript" src="'.YTS_URL.'UI/js/owl.carousel.min.js"></script>';
		echo '<script type="text/javascript" src="'.YTS_URL.'UI/js/UploadAction.js"></script>';
		/////////////////////////////////////
		echo '<div class="YTSMain">';
			echo '<div class="YTSTabMenu">';
				echo '<div class="YTSTabMenuTitle">';
					echo '<h1><span class="dashicons dashicons-smiley"></span></h1>';
					$text = (is_rtl()) ? 'لوحة تحكم القالب' : 'Control Panel';
					echo '<h2>'.$text.'</h2>';
				echo '</div>';
				echo '<div class="YTSTabListManage">';
					echo '<ul class="YTSTabList">';
						$i = 0;
						$currentclass = '';
						foreach ($this->boxes as $k => $v) { $i++;
							$currentclass = '';
							if( $current == '' and $i == 1 ) {
								$currentclass = ' class="current"';
								$fieldsID = $k;
							}else if( $k == $current ){
								$currentclass = ' class="current"';
								$fieldsID = $k;
							}
							$name = (is_rtl()) ? $v['name'] : $v['nameEN'];
							echo '<li data-tab="'.$k.'"'.$currentclass.'>';
								echo '<a href="admin.php?page=yts-'.strtolower($k).'">';
									echo $v['icon'];
									echo '<strong>'.$name.'</strong>';
								echo '</a>';
							echo '</li>';
						}
					echo '</ul>';
				echo '</div>';
			echo '</div>';
			echo '<script type="text/javascript">'; ?>var NavBarSlider = ["<a class='SliderOwl-prev'><i class='fa fa-angle-right'></i></a>", "<a class='SliderOwl-next'><i class='fa fa-angle-left'></i></a>"];<?php 
				echo '$(".YTSTabList").owlCarousel({
			        responsiveClass:true,
			        stopOnHover: true,
			        loop: false,
			        autoPlay: false,
			        autoWidth: true,
			        addClassActive: true,
			        rtl: '.((is_rtl()) ? 'true' : 'false').',
			        navText : NavBarSlider,
			    }).on("loaded.owl.carousel", function(event) {
				    $(".YTSTabList").css({"opacity":"1"});
				});
			</script>';
			echo '<form action="" method="POST" enctype="multipart/form-data">';
				$arg = $this->boxes[$fieldsID];
				echo '<div class="YTSData">';
					$name = (is_rtl()) ? $arg['name'] : $arg['nameEN'];
					echo '<div class="Heading">';
						echo '<h2>'.$name.'</h2>';
					echo '</div>';
					echo '<div id="YTSTabInner">';
						if( isset($this->Methods()['YTSSubmit']) ) {
							check_admin_referer( 'yts_save', 'yts_nonce' );
							#print_r($this->Methods());die;
							$this->SaveOptions($fieldsID);
							echo '<div class="alert alert-success">'.((is_rtl()) ? 'تم حفظ الإعدادات بنجاح !!' : 'Settings saved !!').'</div>';
						}
						(new YTSFields)->SetupFields($arg, $fieldsID, '0');
					echo '</div>';
				echo '</div>';
				echo '<input type="hidden" name="YTSSubmit" value="1" />';
				wp_nonce_field( 'yts_save', 'yts_nonce' );
				echo '<div class="YTSBottomBar">';
					$text = (is_rtl()) ? 'حفظ الإعدادات' : 'Save settings';
					echo '<button type="submit"><i class="fa fa-check"></i> '.$text.'</button>';
				echo '</div>';
			echo '</form>';
		echo '</div>';
		if ( ! did_action( 'wp_enqueue_media' ) ) {
			wp_enqueue_media();
		}
	}
	public function SetupControlPanel() {
		$name = (is_rtl()) ? $this->ConfigTheme['name'] : $this->ConfigTheme['nameEN'];
		add_menu_page($name, $name, $this->ConfigTheme['roles'], 'YTS', array($this, "ControlPanelFields"), 'dashicons-smiley' );
		foreach ($this->boxes as $slug => $arr) {
			$name = (is_rtl()) ? $arr['name'] : $arr['nameEN'];
			$id   = 'yts-'.strtolower($slug);
			add_submenu_page( 'YTS', $name, $name, $this->ConfigTheme['roles'], $id, function($a) use ($slug) {$this->ControlPanelFields($slug);});
		}
		add_submenu_page( 'YTS', 'إستيراد / تصدير', 'إستيراد / تصدير', $this->ConfigTheme['roles'], 'yts-dataexport', array($this, 'ImportExportPanel'));
	}
}
require(YTS_Path.'/YTSLoader/core.php');
$YTS = new YTS();
$YTS->SetupYTS();
remove_action('template_redirect', 'wp_old_slug_redirect');