=== HRVHS Scholarship Finder ===
Contributors: hrcef
Tags: scholarships, google sheets, education
Requires at least: 6.0
Tested up to: 7.0
Requires PHP: 7.4
Stable tag: 1.1.0
License: GPL-2.0-or-later

Displays a filterable scholarship finder driven by the HRVHS Local Scholarship
Program Google Sheet. The spreadsheet stays the single source of truth.

== How it works ==

1. Once a day (and whenever you click "Sync now"), the plugin downloads the
   sheet as CSV from Google and caches the parsed rows in the WordPress
   database. Visitors never hit Google directly, so the page stays fast even
   if Google is slow.
2. The [scholarship_finder] shortcode renders the finder anywhere you place
   it: students can filter by degree path, their own GPA, FAFSA/ORSAA
   requirement, essay type, funding partner, and interest tags.

== Setup ==

1. Install and activate the plugin (Plugins -> Add New -> Upload Plugin,
   choose the zip).
2. Make sure the Google Sheet is shared as "Anyone with the link can view".
3. Go to Settings -> Scholarship Finder, paste the spreadsheet URL (or just
   its long ID), set the tab gid (0 for the first tab), and Save.
4. Click "Sync from Google Sheet now" and confirm the scholarship count.
5. Edit the page where the finder should appear and add a Shortcode block
   containing: [scholarship_finder]

== Year-to-year workflow ==

Edit the Google Sheet as usual. Changes appear on the site within a day
automatically, or immediately after clicking "Sync from Google Sheet now"
in Settings -> Scholarship Finder. Nothing else needs to change annually.

== Sheet format ==

The plugin reads these columns by their header names (matching is fuzzy and
case-insensitive): Scholarship Name, # of awards, Award Total, GPA?,
FAFSA/ORSAA, Essay Bank, Tags, Degree Type, Notes.

Rows like "HRCEF SCHOLARSHIPS" that contain only one filled cell ending in
the word SCHOLARSHIPS are treated as funding-partner section dividers.

Optional columns that improve the finder if you add them to the sheet:

* Category - an explicit funding-partner column. If present it overrides the
  section-divider detection, which is more robust.
* Link (or URL) - a per-scholarship application/details URL. When present,
  each card gets a "View & apply" button. Note: hyperlinks embedded in the
  scholarship-name cell do NOT survive CSV export, so a plain-text URL
  column is the reliable way to get per-scholarship links.

Tags that merely duplicate other columns (e.g. "Four-Year Degrees",
"FAFSA/ORSAA Required", "... Essay Prompt") are filtered out of the interest
chips automatically; the list lives in hrvhs_sf_tag_blocklist() in the main
plugin file if you ever want to adjust it.

== Spanish / Español ==

The finder has a built-in English/Español toggle (top of the results area).
The choice is remembered in the visitor's browser.

* All interface text (filters, buttons, pills, messages) is fully translated.
* Scholarship names are proper nouns and stay as written in the sheet.
* Interest tags are translated through a dictionary of the sheet's known tag
  values (TAG_ES in assets/finder.js). A tag not in the dictionary shows in
  English — add new tags there if you coin new ones in the sheet.
* The free-text Notes column shows in English until you add an optional
  "Notes (ES)" column to the sheet (a header containing "Notes (ES)",
  "Notes Spanish", or "Notas" all work). Where that column has text, the
  Spanish view uses it; empty cells fall back to the English note. Nothing
  is ever machine-translated automatically.

To make a page default to Spanish (for example a "Becas" page), use:
[scholarship_finder lang="es"]

== Notes for WordPress.com ==

Uploading a custom plugin on WordPress.com requires a plugin-enabled plan
and triggers a one-time move of the site to WordPress.com's managed hosting
(the site address changes to *.wpcomstaging.com until a custom domain is
attached; old links redirect automatically). WP-Cron runs on visits, which
is plenty for a daily sync on an active site.
