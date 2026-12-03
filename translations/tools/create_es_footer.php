<?php
kses_remove_filters();
$src = get_post( 6611 );
$c = $src->post_content;
$swaps = array(
	'text-transform:uppercase">Contact US</p>' => 'text-transform:uppercase">Contáctenos</p>',
	'text-transform:uppercase">Connect</p>'    => 'text-transform:uppercase">Síguenos</p>',
	'<p>Phone: (541) 387-5713</p>'             => '<p>Teléfono: (541) 387-5713</p>',
	'<p>Email: ed.foundation@hoodriver.k12.or.us</p>' => '<p>Correo electrónico: ed.foundation@hoodriver.k12.or.us</p>',
	'<!-- wp:social-link {"url":"ed.foundation@hoodriver.k12.or.us","service":"mail"} /-->' => '<!-- wp:social-link {"url":"ed.foundation@hoodriver.k12.or.us","service":"mail","label":"Correo"} /-->',
);
foreach ( $swaps as $a => $b ) {
	if ( 1 !== substr_count( $c, $a ) ) { WP_CLI::error( "not found once: $a" ); }
	$c = str_replace( $a, $b, $c );
}
$c = str_replace( '"metadata":{"name":"footer","patternName":"eventure/footer"}', '"metadata":{"name":"footer (Spanish)","patternName":"eventure/footer"}', $c );

$existing = get_posts( array( 'post_type' => 'wp_template_part', 'name' => 'footer-spanish', 'post_status' => 'any', 'numberposts' => 1 ) );
if ( $existing ) { $fid = $existing[0]->ID; wp_update_post( array( 'ID' => $fid, 'post_content' => $c ) ); echo "updated footer-spanish $fid\n"; }
else {
	$fid = wp_insert_post( array( 'post_type' => 'wp_template_part', 'post_status' => 'publish', 'post_title' => 'Footer (Spanish)', 'post_name' => 'footer-spanish', 'post_content' => $c, 'post_author' => $src->post_author ), true );
	if ( is_wp_error( $fid ) ) { WP_CLI::error( $fid->get_error_message() ); }
	wp_set_object_terms( $fid, 'eventure', 'wp_theme' );
	wp_set_object_terms( $fid, 'footer', 'wp_template_part_area' );
	echo "created footer-spanish $fid\n";
}
// Point the Spanish templates at the Spanish footer.
foreach ( array( 6799, 7421 ) as $tid ) {
	$t = get_post_field( 'post_content', $tid );
	$n = str_replace( '{"slug":"footer","theme":"eventure","area":"footer","align":"full"}', '{"slug":"footer-spanish","theme":"eventure","area":"footer","align":"full"}', $t, $cnt );
	if ( 1 === $cnt ) { wp_update_post( array( 'ID' => $tid, 'post_content' => $n ) ); echo "template $tid now uses footer-spanish\n"; }
	else { echo "template $tid: footer reference count $cnt (unchanged)\n"; }
}
