<?php if ( ! defined( 'ABSPATH' ) ) { exit; }
global $post;
$model = preg_replace('/[^A-Za-z0-9_-]/', '', (string) get_post_meta($post->ID, 'template', true));
$model = $this->packsPath.'@models/'.$model.'.php';
if( basename($model) !== '.php' && file_exists($model) ) {
	require($model);
}else {
	$path = $CurrentDir.'default.php';
	require($path);
}