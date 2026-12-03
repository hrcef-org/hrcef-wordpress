<?php
/**
 * Plugin Name: HRCEF Spanish site tweaks
 * Description: Spanish home page uses the "Pages - Spanish" template; the header title links to the Spanish home page on Spanish pages; on English pages a small "¿Prefieres español?" bubble points at the header's Español link; on phones the page sidebar becomes a ☰ menu in the header. Requires Polylang.
 * Version: 1.3.1
 *
 * Installed as a must-use plugin at wp-content/mu-plugins/hrcef-spanish-site.php
 * Source: hrcef-wordpress/translations/tools/mu-plugins/hrcef-spanish-site.php
 */

if ( ! defined( 'ABSPATH' ) ) { exit; }

function hrcef_es_is_spanish() {
	return function_exists( 'pll_current_language' ) && 'es' === pll_current_language();
}

// WordPress always gives the home page the "Front Page" template (English header
// and sidebar). For the Spanish home page, prefer the Spanish page template.
add_filter( 'frontpage_template_hierarchy', function ( $templates ) {
	if ( hrcef_es_is_spanish() ) {
		array_unshift( $templates, 'pages-spanish' );
	}
	return $templates;
} );

// The Site Title block links to the site's main (English) address. On Spanish
// pages, point it at the Spanish home page instead.
add_filter( 'render_block_core/site-title', function ( $html ) {
	if ( ! hrcef_es_is_spanish() || ! function_exists( 'pll_home_url' ) ) {
		return $html;
	}
	$es_home = pll_home_url( 'es' );
	return preg_replace_callback( '#(<a\s[^>]*href=")([^"]*)(")#i', function ( $m ) use ( $es_home ) {
		$home = untrailingslashit( home_url() );
		return untrailingslashit( $m[2] ) === $home ? $m[1] . esc_url( $es_home ) . $m[3] : $m[0];
	}, $html, 1 );
} );

// On English pages, show a small dismissible bubble under
// the header switcher's Spanish button: "¿Prefieres español? Haz clic en ES."
// It sits inside the switcher and is positioned under the ES button by script,
// kept on screen on narrow phones. Once closed it stays closed in that browser.
add_filter( 'render_block_polylang/language-switcher', function ( $html ) {
	static $done = false;
	// Every English page whose switcher offers Spanish (pages without a Spanish
	// version have no ES button, so they get no bubble).
	if ( $done || ! function_exists( 'pll_current_language' ) || 'en' !== pll_current_language() || false === strpos( $html, 'lang-item-es' ) ) {
		return $html;
	}
	$label = 'Español';
	if ( preg_match( '#lang-item-es.*?<a[^>]*>(.*?)</a>#s', $html, $m ) ) {
		$text = trim( wp_strip_all_tags( $m[1] ) );
		if ( '' !== $text ) { $label = $text; }
	}
	$done = true;
	ob_start();
	?>
	<div class="hrcef-lang-callout" role="note" lang="es" hidden>
		<button type="button" class="hrcef-lang-callout-close" aria-label="Cerrar">&times;</button>
		¿Prefieres español? Haz clic en <strong><?php echo esc_html( $label ); ?></strong>.
	</div>
	<style>
	.hrcef-lang-switch{position:relative}
	.hrcef-lang-callout{position:absolute;top:calc(100% + 11px);left:0;z-index:60;width:max-content;max-width:min(230px,calc(100vw - 24px));padding:9px 32px 9px 12px;background:#fff;color:#0f2846;border-radius:8px;box-shadow:0 4px 14px rgba(0,0,0,.28);font-size:14px;font-weight:400;letter-spacing:normal;line-height:1.35;text-align:left;text-transform:none}
	.hrcef-lang-callout[hidden]{display:none}
	.hrcef-lang-callout::before{content:"";position:absolute;top:-7px;left:var(--hrcef-arrow,24px);border:7px solid transparent;border-top:0;border-bottom-color:#fff}
	.hrcef-lang-callout strong{color:#0f2846;font-weight:700}
	.hrcef-lang-callout-close{position:absolute;top:3px;right:4px;width:26px;height:26px;padding:0;border:0;background:none;color:#0f2846;font-size:20px;line-height:1;cursor:pointer}
	.hrcef-lang-callout-close:focus-visible{outline:2px solid #2c7384;border-radius:4px}
	</style>
	<script>
	(function () {
		var box = document.querySelector('.hrcef-lang-callout');
		if (!box) return;
		var key = 'hrcef_lang_callout_closed';
		try { if (window.localStorage.getItem(key) === '1') return; } catch (e) {}
		var sw = box.closest('.hrcef-lang-switch') || box.parentNode;
		var es = sw.querySelector('.lang-item-es a');
		function place() {
			if (box.hidden || !es) return;
			var s = sw.getBoundingClientRect(), e = es.getBoundingClientRect(), w = box.offsetWidth;
			var mid = e.left + e.width / 2;
			var vw = document.documentElement.clientWidth;
			var left = Math.max(8, Math.min(mid - 24, vw - w - 8));
			box.style.left = (left - s.left) + 'px';
			box.style.setProperty('--hrcef-arrow', Math.max(10, Math.min(w - 24, mid - left - 7)) + 'px');
		}
		box.hidden = false;
		place();
		window.addEventListener('resize', place);
		window.addEventListener('load', place);
		box.querySelector('button').addEventListener('click', function () {
			box.hidden = true;
			try { window.localStorage.setItem(key, '1'); } catch (e) {}
		});
	})();
	</script>
	<?php
	$callout = ob_get_clean();
	// Put the bubble inside the switcher's wrapper so it is positioned against it.
	$pos = strrpos( $html, '</div>' );
	return false === $pos ? $html . $callout : substr( $html, 0, $pos ) . $callout . substr( $html, $pos );
} );

/* ---------------------------------------------------------------------------
 * Phone menu: on narrow screens the page sidebar (English "Sidebar Pages"
 * template part, Spanish "Sidebar Pages - Spanish" pattern) is hidden from the
 * bottom of the page and opens as a slide-in panel from a ☰ button in the
 * header. Wider screens are unchanged.
 * ------------------------------------------------------------------------ */
function hrcef_mark_sidebar( $html ) {
	if ( '' === trim( $html ) || ! class_exists( 'WP_HTML_Tag_Processor' ) ) {
		return $html;
	}
	$p = new WP_HTML_Tag_Processor( $html );
	if ( $p->next_tag() ) {
		$p->add_class( 'hrcef-sidebar' );
		$p->set_attribute( 'id', 'hrcef-sidebar' );
		$GLOBALS['hrcef_has_sidebar'] = true;
		return $p->get_updated_html();
	}
	return $html;
}
add_filter( 'render_block_core/template-part', function ( $html, $block ) {
	return ( isset( $block['attrs']['slug'] ) && 'sidebar-pages' === $block['attrs']['slug'] && empty( $GLOBALS['hrcef_has_sidebar'] ) ) ? hrcef_mark_sidebar( $html ) : $html;
}, 10, 2 );
add_filter( 'render_block_core/block', function ( $html, $block ) {
	if ( empty( $block['attrs']['ref'] ) || ! empty( $GLOBALS['hrcef_has_sidebar'] ) ) {
		return $html;
	}
	$ref = get_post( (int) $block['attrs']['ref'] );
	return ( $ref && 'sidebar-pages-spanish' === $ref->post_name ) ? hrcef_mark_sidebar( $html ) : $html;
}, 10, 2 );

add_action( 'wp_footer', function () {
	if ( empty( $GLOBALS['hrcef_has_sidebar'] ) ) {
		return;
	}
	$es = function_exists( 'pll_current_language' ) && 'es' === pll_current_language();
	$labels = array(
		'open'  => $es ? 'Abrir el menú' : 'Open menu',
		'close' => $es ? 'Cerrar el menú' : 'Close menu',
	);
	?>
	<style>
	.hrcef-menu-btn{display:none}
	@media (max-width:781px){
		.hrcef-menu-row{align-self:stretch!important;width:100%!important;max-width:none!important}
		.hrcef-menu-btn{display:inline-flex;align-items:center;justify-content:center;order:-1;flex:0 0 42px!important;width:42px!important;min-width:42px!important;height:42px;margin:0 auto 0 0!important;padding:0;border:1.5px solid rgba(255,255,255,.85);border-radius:100px;background:transparent;color:#fff;cursor:pointer;flex:none}
		.hrcef-menu-btn:hover,.hrcef-menu-btn:focus-visible{background:rgba(255,255,255,.18)}
		.hrcef-menu-btn svg{width:20px;height:20px}
		.hrcef-sidebar-col{position:fixed!important;top:var(--wp-admin--admin-bar--height,0px);right:0;bottom:0;z-index:1001;box-sizing:border-box;width:min(330px,84vw)!important;max-width:none!important;flex-basis:auto!important;margin:0!important;padding:58px 20px 28px!important;background:#fff;overflow-y:auto;overscroll-behavior:contain;box-shadow:-6px 0 24px rgba(0,0,0,.25);transform:translateX(105%);visibility:hidden;transition:transform .25s ease,visibility 0s linear .25s}
		html.hrcef-menu-open .hrcef-sidebar-col{transform:none;visibility:visible;transition:transform .25s ease}
		html.hrcef-menu-open{overflow:hidden}
		.hrcef-menu-backdrop{position:fixed;inset:0;z-index:1000;background:rgba(10,25,45,.45);opacity:0;visibility:hidden;transition:opacity .25s ease,visibility 0s linear .25s}
		html.hrcef-menu-open .hrcef-menu-backdrop{opacity:1;visibility:visible;transition:opacity .25s ease}
		.hrcef-menu-close{position:absolute;top:10px;right:10px;width:40px;height:40px;padding:0;border:0;border-radius:100px;background:none;color:#082c5e;font-size:30px;line-height:1;cursor:pointer}
		.hrcef-menu-close:focus-visible{outline:2px solid #2c7384}
	}
	@media (min-width:782px){.hrcef-menu-close,.hrcef-menu-backdrop{display:none}}
	@media (prefers-reduced-motion:reduce){.hrcef-sidebar-col,.hrcef-menu-backdrop{transition:none!important}}
	</style>
	<script>
	(function () {
		var sb = document.getElementById('hrcef-sidebar');
		if (!sb) return;
		var col = sb.closest('.wp-block-column') || sb;
		col.classList.add('hrcef-sidebar-col');
		if (!col.id) col.id = 'hrcef-sidebar-panel';
		var L = <?php echo wp_json_encode( $labels ); ?>;
		var icon = '<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path fill="currentColor" d="M3 6h18v2H3zm0 5h18v2H3zm0 5h18v2H3z"/></svg>';
		var btn = document.createElement('button');
		btn.type = 'button'; btn.className = 'hrcef-menu-btn'; btn.innerHTML = icon;
		btn.setAttribute('aria-label', L.open); btn.setAttribute('aria-expanded', 'false'); btn.setAttribute('aria-controls', col.id);
		var anchor = document.querySelector('header .hrcef-lang-switch') || document.querySelector('header .wp-block-buttons');
		if (anchor && anchor.parentNode) { anchor.parentNode.insertBefore(btn, anchor.nextSibling); anchor.parentNode.classList.add('hrcef-menu-row'); }
		else { btn.style.position = 'fixed'; btn.style.top = '12px'; btn.style.right = '12px'; btn.style.zIndex = '999'; btn.style.background = '#082c5e'; document.body.appendChild(btn); }
		var close = document.createElement('button');
		close.type = 'button'; close.className = 'hrcef-menu-close'; close.innerHTML = '&times;'; close.setAttribute('aria-label', L.close);
		col.insertBefore(close, col.firstChild);
		var back = document.createElement('div'); back.className = 'hrcef-menu-backdrop'; document.body.appendChild(back);
		var mq = window.matchMedia('(max-width:781px)');
		function setOpen(open) {
			document.documentElement.classList.toggle('hrcef-menu-open', open);
			btn.setAttribute('aria-expanded', open ? 'true' : 'false');
			if (open) { col.setAttribute('role', 'dialog'); col.setAttribute('aria-modal', 'true'); col.setAttribute('aria-label', L.open.replace(/^Abrir el |^Open /, '')); close.focus(); }
			else { col.removeAttribute('role'); col.removeAttribute('aria-modal'); col.removeAttribute('aria-label'); }
		}
		btn.addEventListener('click', function () { setOpen(true); });
		close.addEventListener('click', function () { setOpen(false); btn.focus(); });
		back.addEventListener('click', function () { setOpen(false); btn.focus(); });
		document.addEventListener('keydown', function (e) {
			if (e.key === 'Escape' && document.documentElement.classList.contains('hrcef-menu-open')) { setOpen(false); btn.focus(); }
		});
		col.addEventListener('click', function (e) { if (e.target.closest('a') && mq.matches) setOpen(false); });
		(mq.addEventListener ? mq.addEventListener('change', function () { if (!mq.matches) setOpen(false); }) : null);
	})();
	</script>
	<?php
} );
