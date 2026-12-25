<?php if ( ! defined( 'ABSPATH' ) ) { exit; }
/** نموذج الصفحة: المدونة — كل المقالات بترقيم حقيقي وتصفية بالتصنيف. */
global $post;
$page_id = $post->ID;
$b     = yx_blog_state();
$paged = $b ? $b['paged'] : 1;
$topic = $b ? $b['topic'] : 0;
$per   = (int) get_option( 'posts_per' );
$per   = $per > 0 ? min( 48, $per ) : 24;
$per   = $per - ( $per % 3 ? $per % 3 : 0 ); // صفوف كاملة على الشاشات الكبيرة
$cats  = get_terms( array( 'taxonomy' => 'category', 'hide_empty' => true, 'parent' => 0 ) );
$cats  = is_array( $cats ) ? array_values( array_filter( $cats, function ( $c ) {
    return (int) get_option( 'default_category' ) !== (int) $c->term_id || 'uncategorized' !== $c->slug;
} ) ) : array();
$rank  = array( 'clean' => 1, 'pest' => 2, 'insulation' => 3, 'leak' => 4, 'other' => 5 );
usort( $cats, function ( $a, $b2 ) use ( $rank ) {
    return $rank[ yx_kind( $a->name ) ] - $rank[ yx_kind( $b2->name ) ];
} );
if ( $topic && ! in_array( $topic, array_map( 'intval', wp_list_pluck( $cats, 'term_id' ) ), true ) ) {
    $topic = 0;
}
$args = array( 'post_type' => 'post', 'post_status' => 'publish', 'posts_per_page' => max( 3, $per ), 'paged' => $paged, 'orderby' => array( 'modified' => 'DESC', 'ID' => 'DESC' ), 'ignore_sticky_posts' => true );
if ( $topic ) {
    $args['cat'] = $topic;
}
$q    = new WP_Query( $args );
$base = get_permalink( $page_id );

echo yx_css( 'base', 'page', 'blog' );
echo '<div class="yx yx-blog"><div class="yx-ph"><div class="yx-w"><div class="yx-bc"><breadcrumb>';
Breadcrumb();
echo '</breadcrumb></div><h1>' . esc_html( get_the_title( $page_id ) ) . ( $paged > 1 ? ' <small>صفحة ' . (int) $paged . '</small>' : '' ) . '</h1>';
if ( 1 === $paged && ! $topic ) {
    $intro = trim( wp_strip_all_tags( apply_filters( 'the_content', get_post_field( 'post_content', $page_id ) ) ) );
    if ( '' !== $intro ) {
        echo '<p class="yx-ld">' . esc_html( $intro ) . '</p>';
    }
}
echo '</div></div><div class="yx-bl"><div class="yx-w"><nav class="yx-fl" aria-label="تصفية المقالات">';
echo '<a href="' . esc_url( $base ) . '"' . ( $topic ? '' : ' aria-current="page"' ) . '>الكل</a>';
foreach ( $cats as $c ) {
    echo '<a rel="nofollow" href="' . esc_url( add_query_arg( 'topic', $c->term_id, $base ) ) . '"' . ( $topic === (int) $c->term_id ? ' aria-current="page"' : '' ) . '>' . esc_html( yx_short( $c->name ) ) . '</a>';
}
echo '</nav><p class="yx-ct">' . esc_html( number_format_i18n( $q->found_posts ) ) . ' مقالًا</p>';
if ( $q->posts ) {
    echo '<div class="yx-gr">';
    foreach ( $q->posts as $i => $p ) {
        $img = get_the_post_thumbnail_url( $p->ID, 'medium_large' );
        $ct  = get_the_terms( $p->ID, 'category' );
        echo '<a href="' . esc_url( get_permalink( $p ) ) . '">' . ( $img ? '<img src="' . esc_url( $img ) . '" width="400" height="267" alt=""' . ( $i > 2 ? ' loading="lazy"' : '' ) . ' decoding="async">' : '<img src="' . esc_url( yx_img( 't-clean' ) ) . '" width="400" height="267" alt="" loading="lazy">' );
        echo '<h3>' . esc_html( trim( $p->post_title ) ) . '</h3><small>' . esc_html( is_array( $ct ) && $ct ? yx_short( $ct[0]->name ) : '' ) . '</small></a>';
    }
    echo '</div>';
} else {
    echo '<p>لا توجد مقالات في هذه الصفحة. <a class="yx-lnk" href="' . esc_url( $base ) . '">العودة إلى المدونة</a></p>';
}
echo yx_pager( $q->max_num_pages, $paged );
echo '</div></div></div>';
