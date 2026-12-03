<?php
kses_remove_filters();
$en_blocks = array_values( array_filter( parse_blocks( get_post_field( 'post_content', 3436 ) ), fn( $b ) => $b['blockName'] ) );
$en_cols = array_values( array_filter( $en_blocks, fn( $b ) => 'core/columns' === $b['blockName'] ) );
$es_id = 7537;
$es_blocks = array_values( array_filter( parse_blocks( get_post_field( 'post_content', $es_id ) ), fn( $b ) => $b['blockName'] ) );
$list_idx = array_keys( array_filter( $es_blocks, fn( $b ) => 'core/list' === $b['blockName'] ) );
if ( count( $en_cols ) !== 2 || count( $list_idx ) < 2 ) { WP_CLI::error( 'unexpected structure' ); }
$wrap = function ( $en_list, $items ) {
	$s = serialize_block( $en_list );
	$a = strpos( $s, '<!-- wp:list-item' ); $z = strrpos( $s, '<!-- /wp:list-item -->' ) + strlen( '<!-- /wp:list-item -->' );
	return substr( $s, 0, $a ) . implode( "\n\n", array_map( 'serialize_block', $items ) ) . substr( $s, $z );
};
$new = array();
foreach ( array( 0, 1 ) as $k ) {
	$cols   = $en_cols[ $k ];
	$items  = array_values( $es_blocks[ $list_idx[ $k ] ]['innerBlocks'] );
	$n0     = count( $cols['innerBlocks'][0]['innerBlocks'][0]['innerBlocks'] );
	$n1     = count( $cols['innerBlocks'][1]['innerBlocks'][0]['innerBlocks'] );
	$split  = ( 0 === $k ) ? $n0 : (int) ceil( count( $items ) / 2 );
	$s      = serialize_block( $cols );
	foreach ( array( 0, 1 ) as $c ) {
		$en_list = $cols['innerBlocks'][ $c ]['innerBlocks'][0];
		$part    = 0 === $c ? array_slice( $items, 0, $split ) : array_slice( $items, $split );
		$s = str_replace( serialize_block( $en_list ), $wrap( $en_list, $part ), $s );
	}
	$new[ $list_idx[ $k ] ] = $s;
	echo "list $k: ", count( $items ), " items -> ", $split, " + ", count( $items ) - $split, " (English had $n0 + $n1)\n";
}
$out = array();
foreach ( $es_blocks as $i => $b ) { $out[] = isset( $new[ $i ] ) ? $new[ $i ] : serialize_block( $b ); }
wp_update_post( array( 'ID' => $es_id, 'post_content' => implode( "\n\n", $out ) ) );
$check = array_values( array_filter( parse_blocks( get_post_field( 'post_content', $es_id ) ), fn( $b ) => $b['blockName'] ) );
echo "Spanish page now: ", implode( ' ', array_map( fn( $b ) => str_replace( 'core/', '', $b['blockName'] ), $check ) ), "\n";
