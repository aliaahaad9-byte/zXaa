<?php
defined( 'ABSPATH' ) || exit;

/* رفع SVG للمدير فقط، بعد تنظيف الملف من أي سكربت. */
add_filter( 'upload_mimes', function ( $types ) {
	if ( current_user_can( 'manage_options' ) ) {
		$types['svg'] = 'image/svg+xml';
	} else {
		unset( $types['svg'], $types['svgz'] );
	}
	return $types;
} );

add_filter( 'wp_handle_upload_prefilter', 'yc_check_svg_upload' );
add_filter( 'wp_handle_sideload_prefilter', 'yc_check_svg_upload' );
function yc_check_svg_upload( $file ) {
	if ( strtolower( pathinfo( (string) $file['name'], PATHINFO_EXTENSION ) ) !== 'svg' ) {
		return $file;
	}
	$clean = current_user_can( 'manage_options' ) ? yc_sanitize_svg( (string) file_get_contents( $file['tmp_name'] ) ) : false;
	if ( $clean === false ) {
		$file['error'] = 'ملف SVG غير صالح أو يحتوي على كود غير مسموح.';
	} else {
		file_put_contents( $file['tmp_name'], $clean );
	}
	return $file;
}

function yc_sanitize_svg( $svg ) {
	if ( trim( $svg ) === '' || stripos( $svg, '<!DOCTYPE' ) !== false || stripos( $svg, '<!ENTITY' ) !== false ) {
		return false;
	}
	$dom  = new DOMDocument();
	$prev = libxml_use_internal_errors( true );
	$ok   = $dom->loadXML( $svg, LIBXML_NONET );
	libxml_clear_errors();
	libxml_use_internal_errors( $prev );
	if ( ! $ok || ! $dom->documentElement || strtolower( $dom->documentElement->localName ) !== 'svg' ) {
		return false;
	}
	$allowed = array( 'svg', 'g', 'path', 'rect', 'circle', 'ellipse', 'line', 'polyline', 'polygon', 'text', 'tspan', 'defs', 'lineargradient', 'radialgradient', 'stop', 'clippath', 'mask', 'symbol', 'use', 'title', 'desc', 'pattern', 'filter', 'fegaussianblur', 'feoffset', 'feblend', 'fecolormatrix', 'femerge', 'femergenode', 'fecomposite', 'feflood' );
	$nodes   = array();
	foreach ( $dom->getElementsByTagName( '*' ) as $node ) {
		$nodes[] = $node;
	}
	foreach ( $nodes as $node ) {
		if ( ! in_array( strtolower( $node->localName ), $allowed, true ) ) {
			if ( $node->parentNode ) {
				$node->parentNode->removeChild( $node );
			}
			continue;
		}
		foreach ( iterator_to_array( $node->attributes ) as $attr ) {
			$name  = strtolower( $attr->localName );
			$value = preg_replace( '/[\s\x00-\x1f]+/', '', strtolower( $attr->value ) );
			if ( strpos( $name, 'on' ) === 0
				|| ( $name === 'href' && strpos( $value, '#' ) !== 0 )
				|| strpos( $value, 'javascript:' ) !== false
				|| preg_match( '/url\((?![\'"]?#)/', $value )
				|| strpos( $value, 'expression(' ) !== false ) {
				$node->removeAttributeNode( $attr );
			}
		}
	}
	$xpath = new DOMXPath( $dom );
	foreach ( iterator_to_array( $xpath->query( '//processing-instruction()|//comment()' ) ) as $node ) {
		$node->parentNode->removeChild( $node );
	}
	return $dom->saveXML( $dom->documentElement );
}
