<?php if ( ! defined( 'ABSPATH' ) ) { exit; }
header("Content-Type: application/json");
global $current_user;
$json = array();
//
$post = isset($_POST['post']) ? absint($_POST['post']) : 0;
$type = isset($_POST['type']) ? sanitize_key($_POST['type']) : '';
if( get_post_status($post) !== 'publish' ) { echo '{}'; die(); }
#
ReviewArticle($type, $post);
#
ob_start();
(new ThemeStatic)->Part("social-mini", array("post"=>get_post($post)));
$json['output'] = ob_get_clean();
echo json_encode($json);
die();