<?php if ( ! defined( 'ABSPATH' ) ) { exit; }
ob_start();
header("Content-Type: application/json");
if( is_user_logged_in() ) {
	global $current_user;
	if( !isset($_POST['user']) || $current_user->ID != absint($_POST['user']) || !yc_same_origin() ) {
		$json['error'] = 'إجراء منتهي الصلاحية';
	}else {
		$Sub = trim((string) $Params, '/');
		if( in_array($Sub, array('ChangeColor', 'Follow', 'Like'), true) ) {
			require($AjaxCenterPath.'UserSubmissions/'.$Sub.'.php');
		}
		$html = ob_get_clean();
		$json['output'] = $html;
	}
}else {
	$json['error'] = 'سجّل دخولك اولاََ';
}
echo json_encode($json);