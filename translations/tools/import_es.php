<?php
/**
 * Create Polylang-linked Spanish versions of English scholarship pages.
 *
 * Run on the WordPress.com server:
 *   wp eval-file import_es.php batch.json [publish|draft] [dry]
 *
 * batch.json: [{"en_id":3073,"blocks":"<!-- wp:paragraph -->..."}, ...]
 * Each Spanish page = the English page's leading non-text blocks (logo image)
 * + the Spanish body blocks + the English page's trailing non-text blocks
 * (sponsor logos and the HRVHS Eagles logo are language-neutral). New pages use
 * the "Pages - Spanish" template (Spanish header and sidebar).
 * Pages that already have a Spanish translation, or that have images/columns
 * between text blocks, are skipped and reported.
 */
if ( ! function_exists( 'pll_set_post_language' ) ) { WP_CLI::error( 'Polylang not active' ); }
$file   = $args[0] ?? '';
$status = in_array( $args[1] ?? 'draft', array( 'publish', 'draft' ), true ) ? ( $args[1] ?? 'draft' ) : 'draft';
$dry    = ( $args[2] ?? '' ) === 'dry';
$batch  = json_decode( file_get_contents( $file ), true );
if ( ! is_array( $batch ) ) { WP_CLI::error( "Bad batch file $file" ); }

kses_remove_filters(); // content is our own block markup
$TEXT = array( 'core/paragraph', 'core/list', 'core/heading' );
$out  = array();

foreach ( $batch as $row ) {
	$en_id = (int) $row['en_id'];
	$en    = get_post( $en_id );
	$res   = array( 'en_id' => $en_id );
	if ( ! $en || 'page' !== $en->post_type ) { $out[] = $res + array( 'result' => 'skip:no-english-page' ); continue; }
	if ( 'en' !== pll_get_post_language( $en_id ) ) { $out[] = $res + array( 'result' => 'skip:english-page-not-en' ); continue; }
	$existing = pll_get_post( $en_id, 'es' );
	if ( $existing ) { $out[] = $res + array( 'result' => 'skip:spanish-exists', 'es_id' => $existing ); continue; }

	$blocks = array_values( array_filter( parse_blocks( $en->post_content ), fn( $b ) => ! empty( $b['blockName'] ) ) );
	// A text block counts only if it has visible text (empty paragraphs are just spacing).
	$is_text  = fn( $b ) => in_array( $b['blockName'], $TEXT, true )
		&& '' !== trim( str_replace( "\xc2\xa0", ' ', html_entity_decode( wp_strip_all_tags( render_block( $b ) ) ) ) );
	$text_idx = array_keys( array_filter( $blocks, $is_text ) );
	if ( ! $text_idx ) { $out[] = $res + array( 'result' => 'skip:no-text-blocks' ); continue; }
	$first = min( $text_idx ); $last = max( $text_idx );
	$mid = array();
	for ( $i = $first; $i <= $last; $i++ ) {
		if ( ! in_array( $blocks[ $i ]['blockName'], $TEXT, true ) ) { $mid[] = $blocks[ $i ]['blockName']; }
	}
	if ( $mid && empty( $row['force'] ) ) { $out[] = $res + array( 'result' => 'skip:mixed-layout', 'mid' => array_values( array_unique( $mid ) ) ); continue; }

	$content = trim( serialize_blocks( array_slice( $blocks, 0, $first ) ) ) . "\n\n"
		. trim( $row['blocks'] ) . "\n\n"
		. trim( serialize_blocks( array_slice( $blocks, $last + 1 ) ) );
	$slug = $en->post_name . '-spanish';
	$res += array( 'title' => $en->post_title, 'slug' => $slug );
	if ( $dry ) { $out[] = $res + array( 'result' => 'dry-run-ok', 'chars' => strlen( $content ) ); continue; }

	$es_id = wp_insert_post( array(
		'post_type'    => 'page',
		'post_status'  => $status,
		'post_title'   => $en->post_title,
		'post_name'    => $slug,
		'post_content' => $content,
		'post_author'  => $en->post_author,
		'post_parent'  => 0,
		'menu_order'   => $en->menu_order,
		'comment_status' => $en->comment_status,
		'ping_status'  => $en->ping_status,
	), true );
	if ( is_wp_error( $es_id ) ) { $out[] = $res + array( 'result' => 'error:' . $es_id->get_error_message() ); continue; }
	update_post_meta( $es_id, '_wp_page_template', 'pages-spanish' ); // Spanish header + sidebar
	pll_set_post_language( $es_id, 'es' );
	pll_save_post_translations( array( 'en' => $en_id, 'es' => $es_id ) );
	$out[] = $res + array( 'result' => 'created', 'es_id' => $es_id, 'status' => $status, 'url' => get_permalink( $es_id ) );
}
echo wp_json_encode( $out, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ), "\n";
