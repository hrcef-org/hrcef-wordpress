<?php
/**
 * Plugin Name:       HRVHS Scholarship Finder
 * Plugin URI:        https://eschohrcef.wordpress.com/
 * Description:       Renders a filterable scholarship finder from the HRVHS Local Scholarship Program Google Sheet. The spreadsheet stays the single source of truth: this plugin fetches it on a daily schedule (or on demand), caches it, and displays it via the [scholarship_finder] shortcode.
 * Version:           1.1.0
 * Author:            HRCEF / built with Claude
 * License:           GPL-2.0-or-later
 * Text Domain:       hrvhs-sf
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'HRVHS_SF_VERSION', '1.1.0' );
define( 'HRVHS_SF_OPTION_SETTINGS', 'hrvhs_sf_settings' );
define( 'HRVHS_SF_OPTION_DATA', 'hrvhs_sf_data' );
define( 'HRVHS_SF_CRON_HOOK', 'hrvhs_sf_daily_sync' );

/**
 * Tags in the sheet's "Tags" column that duplicate other columns
 * (degree type, FAFSA, essay). They are hidden from the interest-filter
 * chips so the list stays useful. Edit freely.
 */
function hrvhs_sf_tag_blocklist() {
	return array(
		'/^four[\- ]year degrees?$/i',
		'/^two[\- ]year degrees?( (&|and) trade certificates?)?$/i',
		'/^trade certificates?$/i',
		'/^fafsa/i',
		'/^orsaa/i',
		'/^no essay required$/i',
		'/^no additional documents required$/i',
		'/^category$/i',
		'/essay prompt$/i',
		'/^renewable \/ multi[\- ]year scholarships?$/i', // shown as its own pill instead
		'/^rotary essay$/i',
	);
}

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

	$parsed['synced_at']  = time();
	$parsed['last_error'] = '';
	update_option( HRVHS_SF_OPTION_DATA, $parsed, false );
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

	$col          = array();
	$items        = array();
	$categories   = array();
	$current_cat  = __( 'Scholarships', 'hrvhs-sf' );
	$header_found = false;

	while ( ( $row = fgetcsv( $fh ) ) !== false ) {
		$cells = array_map( function ( $c ) {
			return trim( (string) $c );
		}, $row );

		$non_empty = array_values( array_filter( $cells, function ( $c ) {
			return '' !== $c;
		} ) );

		if ( empty( $non_empty ) ) {
			continue;
		}

		// Locate the header row.
		if ( ! $header_found ) {
			foreach ( $cells as $i => $c ) {
				$key = hrvhs_sf_header_key( $c );
				if ( $key ) {
					$col[ $key ] = $i;
				}
			}
			if ( isset( $col['name'] ) ) {
				$header_found = true;
			} else {
				$col = array();
			}
			continue;
		}

		// Divider / disclaimer rows: one filled cell.
		if ( 1 === count( $non_empty ) ) {
			if ( preg_match( '/scholarships\s*$/i', $non_empty[0] ) ) {
				$current_cat = hrvhs_sf_titlecase( $non_empty[0] );
				if ( ! in_array( $current_cat, $categories, true ) ) {
					$categories[] = $current_cat;
				}
			}
			continue;
		}

		$name = hrvhs_sf_cell( $cells, $col, 'name' );
		if ( '' === $name ) {
			continue;
		}

		$cat = hrvhs_sf_cell( $cells, $col, 'category' );
		if ( '' === $cat ) {
			$cat = $current_cat;
		} elseif ( ! in_array( $cat, $categories, true ) ) {
			$categories[] = $cat;
		}
		if ( ! in_array( $cat, $categories, true ) ) {
			$categories[] = $cat;
		}

		$amount = hrvhs_sf_cell( $cells, $col, 'amount' );
		$gpa    = hrvhs_sf_parse_gpa( hrvhs_sf_cell( $cells, $col, 'gpa' ) );
		$essay  = hrvhs_sf_normalize_essay( hrvhs_sf_cell( $cells, $col, 'essay' ) );
		$tags_r = hrvhs_sf_cell( $cells, $col, 'tags' );

		$items[] = array(
			'name'        => $name,
			'category'    => $cat,
			'awards'      => hrvhs_sf_cell( $cells, $col, 'awards' ),
			'amount'      => $amount,
			'amount_sort' => hrvhs_sf_amount_sort( $amount ),
			'gpa'         => $gpa,
			'fafsa'       => hrvhs_sf_parse_yes( hrvhs_sf_cell( $cells, $col, 'fafsa' ) ),
			'essay'       => $essay,
			'degree'      => hrvhs_sf_parse_degree( hrvhs_sf_cell( $cells, $col, 'degree' ) ),
			'multi_year'  => (bool) preg_match( '/renewable|multi[\- ]year/i', $tags_r . ' ' . hrvhs_sf_cell( $cells, $col, 'notes' ) ),
			'tags'        => hrvhs_sf_parse_tags( $tags_r ),
			'notes'       => hrvhs_sf_cell( $cells, $col, 'notes' ),
			'notes_es'    => hrvhs_sf_cell( $cells, $col, 'notes_es' ),
			'link'        => esc_url_raw( hrvhs_sf_cell( $cells, $col, 'link' ) ),
		);
	}
	fclose( $fh );

	return array(
		'items'      => $items,
		'categories' => $categories,
	);
}

function hrvhs_sf_header_key( $header ) {
	$h = strtolower( trim( $header ) );
	if ( '' === $h ) {
		return null;
	}
	if ( false !== strpos( $h, 'scholarship name' ) ) return 'name';
	if ( false !== strpos( $h, 'award' ) && false !== strpos( $h, 'total' ) ) return 'amount';
	if ( false !== strpos( $h, 'awards' ) || false !== strpos( $h, '# of' ) ) return 'awards';
	if ( false !== strpos( $h, 'gpa' ) ) return 'gpa';
	if ( false !== strpos( $h, 'fafsa' ) || false !== strpos( $h, 'orsaa' ) ) return 'fafsa';
	if ( false !== strpos( $h, 'essay' ) ) return 'essay';
	if ( false !== strpos( $h, 'tags' ) ) return 'tags';
	if ( false !== strpos( $h, 'degree' ) ) return 'degree';
	if ( false !== strpos( $h, 'notas' ) || ( false !== strpos( $h, 'notes' ) && ( false !== strpos( $h, '(es' ) || false !== strpos( $h, 'spanish' ) ) ) ) return 'notes_es';
	if ( false !== strpos( $h, 'notes' ) ) return 'notes';
	if ( false !== strpos( $h, 'category' ) ) return 'category';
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

function hrvhs_sf_parse_tags( $raw ) {
	if ( '' === trim( $raw ) ) {
		return array();
	}
	// The sheet sometimes appends "CATEGORY ..." lines inside the cell.
	$raw   = preg_replace( '/category\b.*$/is', '', $raw );
	$parts = array_map( 'trim', explode( ',', $raw ) );
	$out   = array();
	foreach ( $parts as $p ) {
		if ( '' === $p ) {
			continue;
		}
		$blocked = false;
		foreach ( hrvhs_sf_tag_blocklist() as $re ) {
			if ( preg_match( $re, $p ) ) {
				$blocked = true;
				break;
			}
		}
		if ( ! $blocked && ! in_array( $p, $out, true ) ) {
			$out[] = $p;
		}
	}
	return $out;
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

add_shortcode( 'scholarship_finder', 'hrvhs_sf_shortcode' );
function hrvhs_sf_shortcode( $atts = array() ) {
	$atts = shortcode_atts( array( 'lang' => 'en' ), $atts, 'scholarship_finder' );
	$data = get_option( HRVHS_SF_OPTION_DATA, array() );

	if ( empty( $data['items'] ) ) {
		if ( current_user_can( 'manage_options' ) ) {
			return '<p><em>' . esc_html__( 'Scholarship Finder: no data yet. Go to Settings → Scholarship Finder, enter the Google Sheet ID, and click “Sync from Google Sheet now.” (Only admins see this message.)', 'hrvhs-sf' ) . '</em></p>';
		}
		return '';
	}

	wp_enqueue_style( 'hrvhs-sf', plugins_url( 'assets/finder.css', __FILE__ ), array(), HRVHS_SF_VERSION );
	wp_enqueue_script( 'hrvhs-sf', plugins_url( 'assets/finder.js', __FILE__ ), array(), HRVHS_SF_VERSION, true );

	$payload = array(
		'items'        => $data['items'],
		'categories'   => array_values( $data['categories'] ),
		'synced_at'    => ! empty( $data['synced_at'] ) ? wp_date( 'M j, Y', $data['synced_at'] ) : '',
		'default_lang' => ( 'es' === strtolower( $atts['lang'] ) ) ? 'es' : 'en',
	);

	ob_start();
	?>
	<div id="hrvhs-scholarship-finder" class="hrvhs-sf" data-hrvhs-sf>
		<noscript><p><?php esc_html_e( 'The scholarship finder needs JavaScript. Please enable it, or contact the counseling office for the full scholarship list.', 'hrvhs-sf' ); ?></p></noscript>
	</div>
	<script type="application/json" id="hrvhs-sf-data"><?php echo wp_json_encode( $payload, JSON_UNESCAPED_SLASHES ); ?></script>
	<?php
	return ob_get_clean();
}
