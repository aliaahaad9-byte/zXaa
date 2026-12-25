<?php if ( ! defined( 'ABSPATH' ) ) { exit; }
header("Content-Type: application/json");
global $current_user;
//
$color = isset($_POST['color']) ? sanitize_hex_color(wp_unslash($_POST['color'])) : '';
if( $color ) update_user_meta($current_user->ID, "color", $color);
echo json_encode(GetAvatar($current_user->ID));
die();