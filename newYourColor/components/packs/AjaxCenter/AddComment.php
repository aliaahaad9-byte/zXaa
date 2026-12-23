<?php
defined( 'ABSPATH' ) || exit;

/* إضافة تعليق: يمر على فلاتر ووردبريس، ويبقى دائمًا بانتظار المراجعة. */
yc_ajax_guard( 'comment', 4, 10 * MINUTE_IN_SECONDS );

$post_id = isset( $_POST['postID'] ) ? absint( $_POST['postID'] ) : 0;
$parent  = isset( $_POST['parent'] ) ? absint( $_POST['parent'] ) : 0;
$content = yc_post_text( 'comment', 3000, true );
$user    = wp_get_current_user();
$author  = $user->ID ? $user->display_name : yc_post_text( 'user_name', 80 );
$email   = $user->ID ? $user->user_email : sanitize_email( yc_post_text( 'email', 120 ) );

if ( ! $post_id || ! is_post_publicly_viewable( $post_id ) || ! comments_open( $post_id ) ) {
	yc_ajax_reject( 'التعليقات مغلقة على هذه الصفحة.' );
}
if ( $author === '' || $content === '' || ! is_email( $email ) ) {
	yc_ajax_reject( 'اكتب الاسم والبريد الإلكتروني والتعليق.', 400 );
}
if ( $parent ) {
	$parent_comment = get_comment( $parent );
	if ( ! $parent_comment || (int) $parent_comment->comment_post_ID !== $post_id || $parent_comment->comment_approved !== '1' ) {
		$parent = 0;
	}
}

$hold = function ( $approved ) {
	return ( $approved === 'spam' || $approved === 'trash' || is_wp_error( $approved ) ) ? $approved : 0;
};
add_filter( 'pre_comment_approved', $hold, 99 );
$comment_id = wp_new_comment( wp_slash( array(
	'comment_post_ID'      => $post_id,
	'comment_author'       => $author,
	'comment_author_email' => $email,
	'comment_author_url'   => '',
	'comment_content'      => $content,
	'comment_parent'       => $parent,
	'comment_type'         => 'comment',
	'user_id'              => $user->ID,
) ), true );
remove_filter( 'pre_comment_approved', $hold, 99 );

if ( is_wp_error( $comment_id ) || ! $comment_id ) {
	yc_ajax_reject( 'تعذر حفظ التعليق. ربما أرسلته من قبل.', 409 );
}

$rate = isset( $_POST['rate'] ) ? (int) $_POST['rate'] : 0;
if ( $rate >= 1 && $rate <= 5 ) {
	update_comment_meta( $comment_id, 'rating', $rate );
	$counter = $rate >= 3 ? 'wp_review_comments_positive_count' : 'wp_review_comments_negative_count';
	update_post_meta( $post_id, $counter, (int) get_post_meta( $post_id, $counter, true ) + 1 );
}
$type = isset( $_POST['customtype'] ) && is_scalar( $_POST['customtype'] ) ? sanitize_key( $_POST['customtype'] ) : '';
if ( $type !== '' ) {
	update_comment_meta( $comment_id, 'type', $type );
}

/* متوسط التقييم من التعليقات المعتمدة فقط */
$sum   = 0;
$rated = 0;
foreach ( get_comments( array( 'status' => 'approve', 'post_id' => $post_id, 'parent' => 0, 'fields' => 'ids', 'number' => 500 ) ) as $cid ) {
	$r = (int) get_comment_meta( $cid, 'rating', true );
	if ( $r >= 1 && $r <= 5 ) {
		$sum += $r;
		$rated++;
	}
}
if ( $rated ) {
	update_post_meta( $post_id, '_wc_average_rating', round( $sum / $rated, 1 ) );
}

header( 'Content-Type: application/json; charset=utf-8' );
echo wp_json_encode( array( 'comment_ID' => $comment_id, 'output' => '' ) );
