<?php
/**
 * تقييم مقال أو تصنيف من 1 إلى 5 نجوم.
 * صوت واحد لكل زائر على كل عنصر؛ وإعادة التصويت تعدّل الصوت السابق ولا تضيف صوتًا.
 */
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}
ob_start();
header( 'Content-Type: application/json; charset=utf-8' );
nocache_headers();
$json = array();

$is_tax = isset( $_POST['Type'] ) && 'taxonomy' === $_POST['Type'];
$id     = isset( $_POST['id'] ) ? absint( $_POST['id'] ) : 0;
$rate   = isset( $_POST['RateValue'] ) ? (int) $_POST['RateValue'] : 0;
$valid  = $id && $rate >= 1 && $rate <= 5;
if ( $valid ) {
    $target = $is_tax ? get_term( $id ) : get_post( $id );
    $valid  = $target && ! is_wp_error( $target ) && ( $is_tax || 'publish' === $target->post_status );
}

if ( $valid && yc_rate_ok( 'rate', 40, HOUR_IN_SECONDS ) ) {
    $type = $is_tax ? 'term' : 'post';
    $get  = function ( $k ) use ( $type, $id ) {
        return get_metadata( $type, $id, $k, true );
    };
    $sum   = (int) $get( 'RatingValue_v1' );
    $count = (int) $get( 'RateUserCount_v1' );
    $data  = $get( 'RateUsersData_v1' );
    $data  = is_array( $data ) ? $data : array();
    for ( $i = 1; $i < 6; $i++ ) {
        $data[ $i ] = isset( $data[ $i ] ) ? max( 0, (int) $data[ $i ] ) : 0;
    }

    // الصوت السابق يُقرأ من الخادم لا من المتصفح
    $ip   = isset( $_SERVER['REMOTE_ADDR'] ) ? (string) wp_unslash( $_SERVER['REMOTE_ADDR'] ) : '';
    $ua   = isset( $_SERVER['HTTP_USER_AGENT'] ) ? (string) wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) : '';
    $key  = 'yc_rate_' . md5( $type . $id . '|' . $ip . '|' . $ua );
    $last = (int) get_transient( $key );
    if ( $last >= 1 && $last <= 5 ) {
        $data[ $last ] = max( 0, $data[ $last ] - 1 );
        $sum           = max( 0, $sum - $last );
    } else {
        $count++;
    }
    $count = max( 1, $count );
    $data[ $rate ]++;
    $sum += $rate;
    set_transient( $key, $rate, 90 * DAY_IN_SECONDS );

    update_metadata( $type, $id, 'RateUsersData_v1', $data );
    update_metadata( $type, $id, 'RateUserCount_v1', $count );
    update_metadata( $type, $id, 'RatingValue_v1', $sum );

    for ( $q = 5; $q >= 1; $q-- ) {
        $avg = $data[ $q ] * 100 / $count;
        if ( ! $is_tax ) {
            $avg = round( $avg, 1 );
        }
        echo '<div class="-Rate-Average-element">';
            echo '<em>' . (int) $q . '</em>';
            echo '<div class="-Rate-Average-Label"><div class="-Average--progress" data-progressload="' . esc_attr( $avg ) . '"></div></div>';
            echo '<span>' . esc_html( $is_tax ? $data[ $q ] : $avg . '%' ) . '</span>';
        echo '</div>';
    }
    $json['output']           = ob_get_clean();
    $json['RateUserCount_v1'] = $count;
    $json['RatingValue_v1']   = $sum;
    $total                    = $sum / $count;
    if ( ! $is_tax ) {
        $total = round( $total, 1 );
    }
    update_metadata( $type, $id, 'TotalRate_v1', $total );
    $json['TotalValue'] = $total;
} else {
    ob_end_clean();
}
echo wp_json_encode( $json );
