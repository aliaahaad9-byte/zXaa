<?php
defined( 'ABSPATH' ) || exit;

header("Content-Type: application/json");
$json    = array();
$hometab = isset( $_POST['hometab'] ) && is_scalar( $_POST['hometab'] ) ? sanitize_key( $_POST['hometab'] ) : '';
$term    = isset( $_POST['term'] ) && is_scalar( $_POST['term'] ) ? absint( $_POST['term'] ) : 0;
$not_in  = isset( $_POST['not_in'] ) && is_scalar( $_POST['not_in'] ) ? absint( $_POST['not_in'] ) : 0;
$UniqId  = uniqid();
ob_start();
$arguments = array(
	'post_type'      => 'post',
	'post_status'    => 'publish',
	'has_password'   => false,
	'posts_per_page' => 20,
	'post__not_in'   => array_filter( array( $not_in ) ),
	'cat'            => $term,
);
if ( in_array( $hometab, array( 'trending', 'trendingcat' ), true ) ) {
	$arguments['meta_key'] = 'trending';
	$arguments['orderby']  = 'meta_value_num';
} elseif ( in_array( $hometab, array( 'rand', 'randcat' ), true ) ) {
	$arguments['orderby'] = 'rand';
} elseif ( $hometab === 'old' ) {
	$arguments['order'] = 'ASC';
}
(new ThemeStatic)->Part('Posts',array('AutoLoadmore'=>false,'UniqId'=>$UniqId,'arguments'=>$arguments,'ajax'=>true));
$html = ob_get_clean();




$parts = explode( '<CutAjax>', $html );
$html  = $parts[0];
$meta  = isset( $parts[1] ) ? json_decode( str_replace( '</CutAjax>', '', $parts[1] ), true ) : array();
if(empty($html)){
    $html = '<div class="NothingFoundFilter">';
        $html .= '<svg version="1.1" id="Layer_1" xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink" x="0px" y="0px" viewBox="0 0 512 512" style="enable-background:new 0 0 512 512;" xml:space="preserve"> <g> <g> <path d="M174.829,187.317c-13.772,0-24.976,11.204-24.976,24.976s11.204,24.976,24.976,24.976 c13.767,0,24.971-11.202,24.976-24.976C199.805,198.521,188.603,187.317,174.829,187.317z"></path> </g> </g> <g> <g> <path d="M337.171,187.317c-13.772,0-24.976,11.204-24.976,24.976s11.204,24.976,24.976,24.976 c13.767,0,24.971-11.202,24.976-24.976C362.146,198.521,350.945,187.317,337.171,187.317z"></path> </g> </g> <g> <g> <path d="M256,0C114.84,0,0,114.842,0,256s114.84,256,256,256s256-114.842,256-256S397.16,0,256,0z M256,474.537 c-120.501,0-218.537-98.036-218.537-218.537S135.499,37.463,256,37.463S474.537,135.499,474.537,256S376.501,474.537,256,474.537z "></path> </g> </g> <g> <g> <path d="M239.464,314.134l-73.929,12.203l6.102,36.964l74.046-12.223c35.402-6.082,68.507,7.402,90.821,36.983l29.908-22.56 C335.818,324.943,288.313,305.755,239.464,314.134z"></path> </g> </g></svg>';
        $html .= '<p>لم يتم العثور على نتائج اخري </p>';
        $html .= '<p>لقد شاهدت كل العناصر التي تُعرض فى هذه الصفحة</p>';
    $html .= '</div>';
}
$json['output'] = $html;
$json['arguments'] = yc_sign_query( $arguments );
$json['ScrollLoader'] = ! empty( $meta['ScrollLoader'] );
echo json_encode($json, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE);