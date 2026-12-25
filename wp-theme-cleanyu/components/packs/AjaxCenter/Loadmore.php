<?php
/**
 * تحميل المزيد من المقالات.
 * الاستعلام يأتي من المتصفح، لذلك يُعاد بناؤه من قيم مسموحة فقط:
 * مقالات منشورة، وعدد محدود، وتصنيفات/كاتب/ترتيب معروف.
 */
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}
header( 'Content-Type: application/json; charset=utf-8' );

$raw = json_decode( (string) base64_decode( (string) $Params ), true );
$raw = is_array( $raw ) ? $raw : array();
$ids = function ( $v ) {
    return array_values( array_filter( array_map( 'absint', is_array( $v ) ? $v : explode( ',', is_scalar( $v ) ? (string) $v : '' ) ) ) );
};

$arguments = array(
    'post_type'      => isset( $raw['post_type'] ) && 'works' === $raw['post_type'] ? 'works' : 'post',
    'post_status'    => 'publish',
    'posts_per_page' => min( 30, max( 1, isset( $raw['posts_per_page'] ) ? (int) $raw['posts_per_page'] : 25 ) ),
    'paged'          => min( 500, max( 1, isset( $raw['paged'] ) && is_scalar( $raw['paged'] ) ? (int) $raw['paged'] : 1 ) + 1 ),
);
if ( isset( $raw['orderby'] ) && in_array( $raw['orderby'], array( 'date', 'modified', 'rand', 'meta_value_num' ), true ) ) {
    $arguments['orderby'] = $raw['orderby'];
    if ( 'meta_value_num' === $raw['orderby'] ) {
        $arguments['meta_key'] = 'trending';
    }
}
if ( isset( $raw['order'] ) && 'ASC' === $raw['order'] ) {
    $arguments['order'] = 'ASC';
}
if ( ! empty( $raw['author'] ) && is_scalar( $raw['author'] ) ) {
    $arguments['author'] = absint( $raw['author'] );
}
if ( ! empty( $raw['cat'] ) ) {
    $arguments['cat'] = implode( ',', $ids( $raw['cat'] ) );
}
if ( ! empty( $raw['post__not_in'] ) ) {
    $arguments['post__not_in'] = array_slice( $ids( $raw['post__not_in'] ), 0, 50 );
}
if ( ! empty( $raw['tax_query'] ) && is_array( $raw['tax_query'] ) ) {
    foreach ( $raw['tax_query'] as $t ) {
        if ( ! is_array( $t ) || empty( $t['taxonomy'] ) || ! in_array( $t['taxonomy'], array( 'category', 'post_tag', 'country' ), true ) || empty( $t['terms'] ) ) {
            continue;
        }
        $slug = isset( $t['field'] ) && 'slug' === $t['field'];
        $arguments['tax_query'][] = array(
            'taxonomy' => $t['taxonomy'],
            'field'    => $slug ? 'slug' : 'term_id',
            'terms'    => $slug ? array_map( 'sanitize_title', array_filter( (array) $t['terms'], 'is_scalar' ) ) : $ids( $t['terms'] ),
        );
    }
}

$query = new WP_Query( $arguments );
$i     = 0;
ob_start();
foreach ( $query->posts as $item ) {
    $i++;
    ( new ThemeStatic )->Part( 'Griditem', array( 'post' => $item, 'i' => $i, 'model' => 2 ) );
}
$json = array(
    'end'       => $arguments['paged'] >= (int) $query->max_num_pages,
    'output'    => yc_native_images( ob_get_clean() ),
    'arguments' => base64_encode( wp_json_encode( $arguments ) ),
);
echo json_encode( $json, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE );
