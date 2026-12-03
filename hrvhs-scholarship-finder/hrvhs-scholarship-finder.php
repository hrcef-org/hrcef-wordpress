<?php
/**
 * Plugin Name:       HRVHS Scholarship Finder
 * Plugin URI:        https://eschohrcef.wordpress.com/
 * Description:       Renders a filterable scholarship finder from the HRVHS Local Scholarship Program Google Sheet. The spreadsheet stays the single source of truth: this plugin fetches it on a daily schedule (or on demand), caches it, and displays it via the [scholarship_finder] shortcode.
 * Version:           1.2.12
 * Author:            HRCEF / built with Claude
 * License:           GPL-2.0-or-later
 * Text Domain:       hrvhs-sf
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'HRVHS_SF_VERSION', '1.2.12' );
define( 'HRVHS_SF_OPTION_SETTINGS', 'hrvhs_sf_settings' );
define( 'HRVHS_SF_OPTION_DATA', 'hrvhs_sf_data' );
define( 'HRVHS_SF_CRON_HOOK', 'hrvhs_sf_daily_sync' );

/* -------------------------------------------------------------------------
 * Activation / deactivation: schedule the daily sync
 * ---------------------------------------------------------------------- */

register_activation_hook( __FILE__, 'hrvhs_sf_activate' );
function hrvhs_sf_activate() {
	if ( ! wp_next_scheduled( HRVHS_SF_CRON_HOOK ) ) {
		wp_schedule_event( time() + 60, 'daily', HRVHS_SF_CRON_HOOK );
	}
}

register_deactivation_hook( __FILE__, 'hrvhs_sf_deactivate' );
function hrvhs_sf_deactivate() {
	wp_clear_scheduled_hook( HRVHS_SF_CRON_HOOK );
}

add_action( HRVHS_SF_CRON_HOOK, 'hrvhs_sf_sync' );

/* -------------------------------------------------------------------------
 * Settings
 * ---------------------------------------------------------------------- */

function hrvhs_sf_get_settings() {
	$defaults = array(
		'sheet_id' => '',
		'gid'      => '0',
	);
	$saved = get_option( HRVHS_SF_OPTION_SETTINGS, array() );
	return wp_parse_args( is_array( $saved ) ? $saved : array(), $defaults );
}

add_action( 'admin_menu', 'hrvhs_sf_admin_menu' );
function hrvhs_sf_admin_menu() {
	add_options_page(
		__( 'Scholarship Finder', 'hrvhs-sf' ),
		__( 'Scholarship Finder', 'hrvhs-sf' ),
		'manage_options',
		'hrvhs-sf',
		'hrvhs_sf_render_admin_page'
	);
}

add_action( 'admin_init', 'hrvhs_sf_register_settings' );
function hrvhs_sf_register_settings() {
	register_setting(
		'hrvhs_sf',
		HRVHS_SF_OPTION_SETTINGS,
		array( 'sanitize_callback' => 'hrvhs_sf_sanitize_settings' )
	);
}

function hrvhs_sf_sanitize_settings( $input ) {
	$out = hrvhs_sf_get_settings();
	if ( isset( $input['sheet_id'] ) ) {
		$raw = trim( (string) $input['sheet_id'] );
		// Accept either a bare sheet ID or a full pasted URL.
		if ( preg_match( '~/spreadsheets/d/([a-zA-Z0-9\-_]+)~', $raw, $m ) ) {
			$raw = $m[1];
		}
		$out['sheet_id'] = preg_replace( '/[^a-zA-Z0-9\-_]/', '', $raw );
	}
	if ( isset( $input['gid'] ) ) {
		$out['gid'] = preg_replace( '/[^0-9]/', '', (string) $input['gid'] );
		if ( '' === $out['gid'] ) {
			$out['gid'] = '0';
		}
	}
	return $out;
}

function hrvhs_sf_render_admin_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$settings = hrvhs_sf_get_settings();
	$data     = get_option( HRVHS_SF_OPTION_DATA, array() );
	$synced   = ! empty( $data['synced_at'] ) ? wp_date( 'M j, Y g:i a', $data['synced_at'] ) : __( 'never', 'hrvhs-sf' );
	$count    = isset( $data['items'] ) ? count( $data['items'] ) : 0;
	$last_err = ! empty( $data['last_error'] ) ? $data['last_error'] : '';
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'Scholarship Finder', 'hrvhs-sf' ); ?></h1>

		<?php if ( isset( $_GET['hrvhs_synced'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification.Recommended ?>
			<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Sync finished. See status below.', 'hrvhs-sf' ); ?></p></div>
		<?php endif; ?>

		<form method="post" action="options.php">
			<?php settings_fields( 'hrvhs_sf' ); ?>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><label for="hrvhs_sf_sheet_id"><?php esc_html_e( 'Google Sheet ID or URL', 'hrvhs-sf' ); ?></label></th>
					<td>
						<input name="<?php echo esc_attr( HRVHS_SF_OPTION_SETTINGS ); ?>[sheet_id]" id="hrvhs_sf_sheet_id" type="text" class="regular-text" value="<?php echo esc_attr( $settings['sheet_id'] ); ?>" placeholder="1o9hhOTyr... or full URL">
						<p class="description"><?php esc_html_e( 'Paste the full spreadsheet URL or just the long ID from it. The sheet must be shared as “Anyone with the link can view.”', 'hrvhs-sf' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="hrvhs_sf_gid"><?php esc_html_e( 'Tab (gid)', 'hrvhs-sf' ); ?></label></th>
					<td>
						<input name="<?php echo esc_attr( HRVHS_SF_OPTION_SETTINGS ); ?>[gid]" id="hrvhs_sf_gid" type="text" class="small-text" value="<?php echo esc_attr( $settings['gid'] ); ?>">
						<p class="description"><?php esc_html_e( 'The number after gid= in the sheet URL when the right tab is open. The first tab is 0.', 'hrvhs-sf' ); ?></p>
					</td>
				</tr>
			</table>
			<?php submit_button( __( 'Save settings', 'hrvhs-sf' ) ); ?>
		</form>

		<hr>
		<h2><?php esc_html_e( 'Sync status', 'hrvhs-sf' ); ?></h2>
		<p>
			<?php
			printf(
				/* translators: 1: count, 2: date */
				esc_html__( '%1$d scholarships cached. Last successful sync: %2$s.', 'hrvhs-sf' ),
				(int) $count,
				esc_html( $synced )
			);
			?>
			<?php esc_html_e( 'The sheet is re-fetched automatically once a day.', 'hrvhs-sf' ); ?>
		</p>
		<?php if ( $last_err ) : ?>
			<div class="notice notice-error inline"><p><strong><?php esc_html_e( 'Last sync problem:', 'hrvhs-sf' ); ?></strong> <?php echo esc_html( $last_err ); ?></p></div>
		<?php endif; ?>

		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="hrvhs_sf_sync_now">
			<?php wp_nonce_field( 'hrvhs_sf_sync_now' ); ?>
			<?php submit_button( __( 'Sync from Google Sheet now', 'hrvhs-sf' ), 'secondary' ); ?>
		</form>

		<hr>
		<h2><?php esc_html_e( 'How to display the finder', 'hrvhs-sf' ); ?></h2>
		<p><?php esc_html_e( 'Add this shortcode to any page or post:', 'hrvhs-sf' ); ?> <code>[scholarship_finder]</code></p>
	</div>
	<?php
}

add_action( 'admin_post_hrvhs_sf_sync_now', 'hrvhs_sf_handle_sync_now' );
function hrvhs_sf_handle_sync_now() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'Not allowed.', 'hrvhs-sf' ) );
	}
	check_admin_referer( 'hrvhs_sf_sync_now' );
	hrvhs_sf_sync();
	wp_safe_redirect( add_query_arg( 'hrvhs_synced', '1', admin_url( 'options-general.php?page=hrvhs-sf' ) ) );
	exit;
}

/* -------------------------------------------------------------------------
 * Sync: fetch the sheet as CSV and parse it
 * ---------------------------------------------------------------------- */

function hrvhs_sf_sync() {
	$settings = hrvhs_sf_get_settings();
	$data     = get_option( HRVHS_SF_OPTION_DATA, array() );
	if ( ! is_array( $data ) ) {
		$data = array();
	}

	if ( empty( $settings['sheet_id'] ) ) {
		$data['last_error'] = __( 'No Google Sheet ID is configured yet (Settings → Scholarship Finder).', 'hrvhs-sf' );
		update_option( HRVHS_SF_OPTION_DATA, $data, false );
		return false;
	}

	$url = sprintf(
		'https://docs.google.com/spreadsheets/d/%s/gviz/tq?tqx=out:csv&gid=%s',
		rawurlencode( $settings['sheet_id'] ),
		rawurlencode( $settings['gid'] )
	);

	$response = wp_remote_get( $url, array( 'timeout' => 30 ) );
	if ( is_wp_error( $response ) ) {
		$data['last_error'] = $response->get_error_message();
		update_option( HRVHS_SF_OPTION_DATA, $data, false );
		return false;
	}
	$code = wp_remote_retrieve_response_code( $response );
	$body = wp_remote_retrieve_body( $response );
	if ( 200 !== $code || '' === $body ) {
		$data['last_error'] = sprintf( __( 'Google returned HTTP %d. Is the sheet shared as “Anyone with the link can view”?', 'hrvhs-sf' ), $code );
		update_option( HRVHS_SF_OPTION_DATA, $data, false );
		return false;
	}
	// A private sheet returns an HTML login page rather than CSV.
	if ( false !== stripos( substr( $body, 0, 200 ), '<html' ) ) {
		$data['last_error'] = __( 'Google returned a sign-in page instead of CSV. Share the sheet as “Anyone with the link can view” and sync again.', 'hrvhs-sf' );
		update_option( HRVHS_SF_OPTION_DATA, $data, false );
		return false;
	}

	$parsed = hrvhs_sf_parse_csv( $body );
	if ( empty( $parsed['items'] ) ) {
		$data['last_error'] = __( 'The sheet was fetched but no scholarship rows were recognized. Check that the header row contains “Scholarship Name”.', 'hrvhs-sf' );
		update_option( HRVHS_SF_OPTION_DATA, $data, false );
		return false;
	}

	$no_link = 0;
	foreach ( $parsed['items'] as $item ) {
		if ( '' === $item['link'] ) {
			$no_link++;
		}
	}
	$parsed['stats'] = array(
		'orgs'    => count( $parsed['orgs'] ),
		'groups'  => wp_list_pluck( $parsed['tag_groups'], 'label' ),
		'no_link' => $no_link,
	);
	$parsed['synced_at']  = time();
	$parsed['last_error'] = '';
	update_option( HRVHS_SF_OPTION_DATA, $parsed, false );
	delete_transient( 'hrvhs_sf_es_links' ); // sheet links may have changed
	return true;
}

/**
 * Parse the sheet CSV into normalized scholarship items.
 *
 * Layout assumptions (matching the 2026 HRVHS sheet):
 * - A header row whose first cell is "Scholarship Name" maps the columns.
 * - Rows with exactly one non-empty cell whose text ends in "SCHOLARSHIPS"
 *   are category dividers (e.g. "HRCEF SCHOLARSHIPS").
 * - Other single-cell rows (disclaimers) are skipped.
 * - If the sheet ever gains an explicit "Category" column, it wins over
 *   divider rows automatically.
 */
function hrvhs_sf_parse_csv( $csv ) {
	$fh = fopen( 'php://temp', 'r+' );
	fwrite( $fh, $csv );
	rewind( $fh );

	$col          = array(); // field key => column index
	$tag_cols     = array(); // "Tags: <Group>" label => column index, in sheet order
	$items        = array();
	$orgs         = array();
	$current_org  = __( 'Scholarships', 'hrvhs-sf' );
	$header_found = false;

	while ( ( $row = fgetcsv( $fh, 0, ',', '"', '' ) ) !== false ) {
		$cells = array_map( function ( $c ) {
			return trim( (string) $c );
		}, $row );

		$non_empty = array_values( array_filter( $cells, function ( $c ) {
			return '' !== $c;
		} ) );

		if ( empty( $non_empty ) ) {
			continue;
		}

		// Locate the header row. The first column to claim a key keeps it, so a
		// later header can never silently overwrite an earlier one.
		if ( ! $header_found ) {
			$col      = array();
			$tag_cols = array();
			foreach ( $cells as $i => $c ) {
				$key = hrvhs_sf_header_key( $c );
				if ( null === $key ) {
					continue;
				}
				if ( 0 === strpos( $key, 'tag:' ) ) {
					$label = substr( $key, 4 );
					if ( ! isset( $tag_cols[ $label ] ) ) {
						$tag_cols[ $label ] = $i;
					}
				} elseif ( ! isset( $col[ $key ] ) ) {
					$col[ $key ] = $i;
				}
			}
			if ( isset( $col['name'] ) ) {
				$header_found = true;
			}
			continue;
		}

		// Older sheets mark organizations with divider rows ("HRCEF SCHOLARSHIPS")
		// instead of an Organization Name column. Other single-cell rows are skipped.
		if ( 1 === count( $non_empty ) ) {
			if ( ! isset( $col['org'] ) && preg_match( '/scholarships\s*$/i', $non_empty[0] ) ) {
				$current_org = hrvhs_sf_titlecase( $non_empty[0] );
			}
			continue;
		}

		$name = hrvhs_sf_cell( $cells, $col, 'name' );
		if ( '' === $name ) {
			continue;
		}

		$org = isset( $col['org'] ) ? hrvhs_sf_cell( $cells, $col, 'org' ) : '';
		$org = '' === $org ? $current_org : preg_replace( '/\s+/', ' ', $org );
		if ( ! in_array( $org, $orgs, true ) ) {
			$orgs[] = $org;
		}

		$tags = array();
		foreach ( $tag_cols as $label => $i ) {
			$values = hrvhs_sf_split_list( isset( $cells[ $i ] ) ? $cells[ $i ] : '' );
			if ( $values ) {
				$tags[ hrvhs_sf_group_key( $label ) ] = $values;
			}
		}

		$amount = hrvhs_sf_cell( $cells, $col, 'amount' );

		$items[] = array(
			'name'        => $name,
			'org'         => $org,
			'awards'      => hrvhs_sf_cell( $cells, $col, 'awards' ),
			'amount'      => $amount,
			'amount_sort' => hrvhs_sf_amount_sort( $amount ),
			'gpa'         => hrvhs_sf_parse_gpa( hrvhs_sf_cell( $cells, $col, 'gpa' ) ),
			'fafsa'       => hrvhs_sf_parse_yes( hrvhs_sf_cell( $cells, $col, 'fafsa' ) ),
			'essay'       => hrvhs_sf_normalize_essay( hrvhs_sf_cell( $cells, $col, 'essay' ) ),
			'degree'      => hrvhs_sf_parse_degree( hrvhs_sf_cell( $cells, $col, 'degree' ) ),
			'multi_year'  => hrvhs_sf_parse_yes( hrvhs_sf_cell( $cells, $col, 'multi_year' ) ),
			'tags'        => $tags,
			'link'        => hrvhs_sf_normalize_link( hrvhs_sf_cell( $cells, $col, 'link' ) ),
		);
	}
	fclose( $fh );

	$groups = array();
	foreach ( array_keys( $tag_cols ) as $label ) {
		$groups[] = array(
			'key'   => hrvhs_sf_group_key( $label ),
			'label' => $label,
		);
	}

	return array(
		'items'      => $items,
		'orgs'       => $orgs,
		'tag_groups' => $groups,
	);
}

function hrvhs_sf_header_key( $header ) {
	$header = trim( (string) $header );
	$h      = strtolower( $header );
	if ( '' === $h ) {
		return null;
	}
	// "Tags: <Group>" columns are checked first, so a group whose name happens to
	// contain another column's keyword (e.g. "Tags: Essay Topics") stays a tag group.
	if ( preg_match( '/^tags?\s*:\s*(.+)$/i', $header, $m ) ) {
		$label = trim( $m[1] );
		if ( preg_match( '/multi[\s\-]*year/i', $label ) ) {
			return 'multi_year';
		}
		return 'tag:' . $label;
	}
	if ( false !== strpos( $h, 'scholarship name' ) ) return 'name';
	if ( false !== strpos( $h, 'organization' ) || false !== strpos( $h, 'organisation' ) || false !== strpos( $h, 'category' ) ) return 'org';
	if ( false !== strpos( $h, 'award' ) && false !== strpos( $h, 'total' ) ) return 'amount';
	if ( false !== strpos( $h, 'awards' ) || false !== strpos( $h, '# of' ) ) return 'awards';
	if ( false !== strpos( $h, 'gpa' ) ) return 'gpa';
	if ( false !== strpos( $h, 'fafsa' ) || false !== strpos( $h, 'orsaa' ) ) return 'fafsa';
	if ( false !== strpos( $h, 'essay' ) ) return 'essay';
	if ( false !== strpos( $h, 'degree' ) ) return 'degree';
	if ( 'link' === $h || 'url' === $h || false !== strpos( $h, 'apply link' ) ) return 'link';
	return null;
}

function hrvhs_sf_cell( $cells, $col, $key ) {
	if ( ! isset( $col[ $key ] ) || ! isset( $cells[ $col[ $key ] ] ) ) {
		return '';
	}
	return trim( $cells[ $col[ $key ] ] );
}

function hrvhs_sf_parse_gpa( $raw ) {
	if ( preg_match( '/(\d\.\d+|\d)/', $raw, $m ) ) {
		$v = (float) $m[1];
		if ( $v > 0 && $v <= 4.5 ) {
			return $v;
		}
	}
	return null;
}

function hrvhs_sf_parse_yes( $raw ) {
	return (bool) preg_match( '/^\s*y/i', $raw );
}

function hrvhs_sf_parse_degree( $raw ) {
	$r = strtolower( $raw );
	if ( false !== strpos( $r, 'four' ) || false !== strpos( $r, '4-year' ) ) {
		return 'four';
	}
	if ( false !== strpos( $r, 'trade' ) || false !== strpos( $r, 'vocational' ) || false !== strpos( $r, 'two-year' ) ) {
		return 'trade';
	}
	return 'any';
}

function hrvhs_sf_normalize_essay( $raw ) {
	$r = trim( $raw );
	if ( '' === $r || '--' === $r || '-' === $r ) {
		return __( 'Not specified', 'hrvhs-sf' );
	}
	if ( preg_match( '/^no( essay)?$/i', $r ) ) {
		return 'No Essay';
	}
	return $r;
}

/**
 * Split a comma-separated cell into trimmed, de-duplicated values.
 */
function hrvhs_sf_split_list( $raw ) {
	$out = array();
	foreach ( explode( ',', (string) $raw ) as $part ) {
		$part = trim( preg_replace( '/\s+/', ' ', $part ) );
		if ( '' !== $part && ! in_array( $part, $out, true ) ) {
			$out[] = $part;
		}
	}
	return $out;
}

/**
 * Stable machine key for a tag group label: "Major/Career Interest" -> "major-career-interest".
 */
function hrvhs_sf_group_key( $label ) {
	return trim( preg_replace( '/[^a-z0-9]+/', '-', strtolower( $label ) ), '-' );
}

/**
 * Domains that are this scholarship site under another name: the old host,
 * the launch domain and the WordPress.com staging addresses. Links to any of
 * them are made relative, so they open on whichever address the site is
 * served from. The site's own address is always included.
 */
function hrvhs_sf_local_hosts() {
	$hosts = array(
		'eschol.hrcef.org',
		'hrvscholarships.hrcef.org',
		'eschohrcef.wpcomstaging.com',
		'eschohrcef.wordpress.com',
	);
	$own = wp_parse_url( home_url(), PHP_URL_HOST );
	if ( $own ) {
		$hosts[] = $own;
	}
	$hosts = (array) apply_filters( 'hrvhs_sf_local_hosts', $hosts );
	return array_unique( array_map( function ( $h ) {
		return preg_replace( '/^www\./', '', strtolower( trim( $h ) ) );
	}, $hosts ) );
}

/**
 * Normalize a Link cell.
 *
 * - A link to this site, under any of its addresses, becomes a relative path
 *   ("/hrcef-avid-scholarships/").
 * - A bare page slug with a hyphen ("hrcef-tot-asai-memorial-scholarship")
 *   becomes "/slug/".
 * - A domain without a scheme ("eschol.hrcef.org/x/") is read as https.
 * - Links to other sites stay absolute. Anything else is dropped.
 */
function hrvhs_sf_normalize_link( $raw ) {
	$raw = trim( (string) $raw );
	if ( '' === $raw ) {
		return '';
	}
	if ( '/' === $raw[0] && ( ! isset( $raw[1] ) || '/' !== $raw[1] ) ) {
		return esc_url_raw( $raw );
	}
	// A bare slug must contain a hyphen, so a stray word such as "TBD" is not
	// turned into a link.
	if ( false !== strpos( $raw, '-' ) && preg_match( '~^[a-z0-9][a-z0-9_-]*(/[a-z0-9_-]+)*/?$~i', $raw ) ) {
		return '/' . trim( $raw, '/' ) . '/';
	}
	if ( ! preg_match( '~^https?://~i', $raw ) ) {
		if ( ! preg_match( '~^[a-z0-9-]+(\.[a-z0-9-]+)+(/|$)~i', $raw ) ) {
			return '';
		}
		$raw = 'https://' . $raw;
	}
	$parts = wp_parse_url( $raw );
	if ( empty( $parts['host'] ) ) {
		return '';
	}
	$host = preg_replace( '/^www\./', '', strtolower( $parts['host'] ) );
	if ( in_array( $host, hrvhs_sf_local_hosts(), true ) ) {
		$path = isset( $parts['path'] ) && '' !== $parts['path'] ? $parts['path'] : '/';
		if ( isset( $parts['query'] ) ) {
			$path .= '?' . $parts['query'];
		}
		if ( isset( $parts['fragment'] ) ) {
			$path .= '#' . $parts['fragment'];
		}
		return esc_url_raw( $path );
	}
	return esc_url_raw( $raw );
}

function hrvhs_sf_amount_sort( $raw ) {
	if ( preg_match_all( '/\$?\s*([\d,]+)/', $raw, $m ) && ! empty( $m[1] ) ) {
		$nums = array_map( function ( $n ) {
			return (int) str_replace( ',', '', $n );
		}, $m[1] );
		$max = max( $nums );
		return $max > 0 ? $max : null;
	}
	return null;
}

function hrvhs_sf_titlecase( $s ) {
	$out      = ucwords( strtolower( $s ) );
	$acronyms = array( 'HRCEF', 'HRVHS', 'HRMH', 'VFW', 'PEO', 'OSU', 'ESL', 'LEO', 'NHS' );
	foreach ( $acronyms as $a ) {
		$out = preg_replace( '/\b' . preg_quote( ucwords( strtolower( $a ) ), '/' ) . '\b/', $a, $out );
	}
	return $out;
}

/* -------------------------------------------------------------------------
 * Shortcode + front-end assets
 * ---------------------------------------------------------------------- */

/**
 * Add "link_es" to each item whose Link points at a page on this site that has
 * a published Spanish (Polylang) translation. In Spanish, the finder sends
 * "Ver y solicitar" to that page; otherwise it uses the English link.
 *
 * Lookups are cached for 15 minutes and cleared whenever a page is saved, so a
 * newly published Spanish page shows up quickly.
 */
function hrvhs_sf_add_spanish_links( $items ) {
	if ( ! is_array( $items ) || ! function_exists( 'pll_get_post' ) ) {
		return $items;
	}
	$map = get_transient( 'hrvhs_sf_es_links' );
	if ( ! is_array( $map ) ) {
		$map = array();
		foreach ( $items as $it ) {
			$link = isset( $it['link'] ) ? (string) $it['link'] : '';
			if ( '' === $link || '/' !== $link[0] || isset( $map[ $link ] ) ) {
				continue;
			}
			$map[ $link ] = '';
			$path   = wp_parse_url( $link, PHP_URL_PATH );
			// Look the page up by its path directly. url_to_postid() runs a query
			// that Polylang limits to the current language, so on a Spanish page it
			// can't see the English scholarship pages.
			$page   = $path ? get_page_by_path( trim( $path, '/' ), OBJECT, 'page' ) : null;
			$en_id  = $page ? (int) $page->ID : 0;
			$es_id  = $en_id ? (int) pll_get_post( $en_id, 'es' ) : 0;
			if ( $es_id && $es_id !== $en_id && 'publish' === get_post_status( $es_id ) ) {
				$map[ $link ] = wp_make_link_relative( get_permalink( $es_id ) );
			}
		}
		set_transient( 'hrvhs_sf_es_links', $map, 15 * MINUTE_IN_SECONDS );
	}
	foreach ( $items as $i => $it ) {
		$link = isset( $it['link'] ) ? (string) $it['link'] : '';
		if ( '' !== $link && ! empty( $map[ $link ] ) ) {
			$items[ $i ]['link_es'] = $map[ $link ];
		}
	}
	return $items;
}
add_action( 'save_post_page', function () { delete_transient( 'hrvhs_sf_es_links' ); } );

add_shortcode( 'scholarship_finder', 'hrvhs_sf_shortcode' );
function hrvhs_sf_shortcode( $atts = array() ) {
	$atts = shortcode_atts( array( 'lang' => '' ), $atts, 'scholarship_finder' );

	// Which language the page itself is in. An explicit lang="es"/"en" wins;
	// otherwise the page's Polylang language is used. When the page language is
	// known, the finder shows only that language and hides its own
	// English/Español buttons (the site's language switcher handles it). With
	// no page language, the buttons show and the visitor's choice is remembered.
	$attr_lang = strtolower( trim( (string) $atts['lang'] ) );
	$page_lang = in_array( $attr_lang, array( 'en', 'es' ), true ) ? $attr_lang : '';
	if ( '' === $page_lang && function_exists( 'pll_current_language' ) ) {
		$pll = pll_current_language();
		if ( in_array( $pll, array( 'en', 'es' ), true ) ) {
			$page_lang = $pll;
		}
	}
	$data = get_option( HRVHS_SF_OPTION_DATA, array() );

	// A cache written by the pre-1.2 parser has the old shape; rebuild it once.
	if ( ! empty( $data['items'] ) && ! isset( $data['tag_groups'] ) ) {
		hrvhs_sf_sync();
		$data = get_option( HRVHS_SF_OPTION_DATA, array() );
	}

	if ( empty( $data['items'] ) ) {
		if ( current_user_can( 'manage_options' ) ) {
			return '<p><em>' . esc_html__( 'Scholarship Finder: no data yet. Go to Settings → Scholarship Finder, enter the Google Sheet ID, and click “Sync from Google Sheet now.” (Only admins see this message.)', 'hrvhs-sf' ) . '</em></p>';
		}
		return '';
	}

	wp_enqueue_style( 'hrvhs-sf', plugins_url( 'assets/finder.css', __FILE__ ), array(), HRVHS_SF_VERSION );
	wp_enqueue_script( 'hrvhs-sf', plugins_url( 'assets/finder.js', __FILE__ ), array(), HRVHS_SF_VERSION, true );

	$payload = array(
		'items'        => hrvhs_sf_add_spanish_links( $data['items'] ),
		'orgs'         => isset( $data['orgs'] ) ? array_values( $data['orgs'] ) : array(),
		'tag_groups'   => isset( $data['tag_groups'] ) ? $data['tag_groups'] : array(),
		'synced_at'    => ! empty( $data['synced_at'] ) ? wp_date( 'M j, Y', $data['synced_at'] ) : '',
		'default_lang' => ( 'es' === $page_lang ) ? 'es' : 'en',
		'force_lang'   => $page_lang,
		'show_toggle'  => '' === $page_lang,
	);

	ob_start();
	?>
	<div id="hrvhs-scholarship-finder" class="hrvhs-sf" data-hrvhs-sf>
		<noscript><p><?php esc_html_e( 'The scholarship finder needs JavaScript. Please enable it, or contact the counseling office for the full scholarship list.', 'hrvhs-sf' ); ?></p></noscript>
	</div>
	<script type="application/json" id="hrvhs-sf-data"><?php echo wp_json_encode( $payload, JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP ); ?></script>
	<?php
	return ob_get_clean();
}
