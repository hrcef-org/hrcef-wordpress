<?php
kses_remove_filters();
// 1. Spanish copy of the "Scholarship Finder" template (Spanish header).
$tpl = get_posts( array( 'post_type' => 'wp_template', 'name' => 'scholarship-finder-spanish', 'post_status' => 'any', 'numberposts' => 1 ) );
if ( $tpl ) { $tpl_id = $tpl[0]->ID; echo "template exists $tpl_id\n"; }
else {
	$src = get_post( 6752 );
	$content = str_replace( '{"slug":"header","theme":"eventure","area":"header"}', '{"slug":"header-spanish","theme":"eventure","area":"header"}', $src->post_content, $n );
	if ( 1 !== $n ) { WP_CLI::error( "header swap count $n" ); }
	$tpl_id = wp_insert_post( array( 'post_type' => 'wp_template', 'post_status' => 'publish', 'post_title' => 'Scholarship Finder - Spanish', 'post_name' => 'scholarship-finder-spanish', 'post_content' => $content, 'post_author' => $src->post_author ), true );
	if ( is_wp_error( $tpl_id ) ) { WP_CLI::error( $tpl_id->get_error_message() ); }
	wp_set_object_terms( $tpl_id, 'eventure', 'wp_theme' );
	update_post_meta( $tpl_id, 'is_wp_suggestion', '' );
	echo "template created $tpl_id\n";
}
// 2. Spanish finder page linked to the English finder page (6751).
$existing = pll_get_post( 6751, 'es' );
if ( $existing ) { echo "spanish finder exists $existing\n"; $es = $existing; }
else {
	$body = <<<HTML
<!-- wp:group {"layout":{"type":"constrained"}} -->
<div class="wp-block-group"><!-- wp:paragraph -->
<p><a href="/es/">&lt; Volver a la página principal</a></p>
<!-- /wp:paragraph --></div>
<!-- /wp:group -->

<!-- wp:paragraph -->
<p><strong>Encuentra las becas para las que calificas</strong><br>Usa los filtros para reducir la lista a las becas que coinciden con tus planes, tu GPA y tus intereses, o busca por nombre o tema. Haz clic en <strong>Ver y solicitar</strong> en cualquier beca para ver todos sus requisitos y cómo solicitarla.</p>
<!-- /wp:paragraph -->

<!-- wp:paragraph -->
<p><em>Prefer English? Click</em> <em><strong>English</strong></em> <em>above the list.</em></p>
<!-- /wp:paragraph -->

<!-- wp:shortcode -->
[scholarship_finder lang="es"]
<!-- /wp:shortcode -->
HTML;
	$en = get_post( 6751 );
	$es = wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => 'Buscador de becas locales de Hood River Valley', 'post_name' => $en->post_name . '-spanish', 'post_content' => $body, 'post_author' => $en->post_author, 'comment_status' => $en->comment_status, 'ping_status' => $en->ping_status ), true );
	if ( is_wp_error( $es ) ) { WP_CLI::error( $es->get_error_message() ); }
	update_post_meta( $es, '_wp_page_template', 'scholarship-finder-spanish' );
	pll_set_post_language( $es, 'es' );
	pll_save_post_translations( array( 'en' => 6751, 'es' => $es ) );
	echo "spanish finder created $es ", get_permalink( $es ), "\n";
}
