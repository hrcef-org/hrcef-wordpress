=== HRVHS Scholarship Finder ===
Contributors: hrcef
Tags: scholarships, google sheets, education
Requires at least: 6.0
Tested up to: 7.0
Requires PHP: 7.4
Stable tag: 1.2.12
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
   requirement, essay type, and each of the sheet's tag groups.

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

The plugin reads columns by their header names (matching is
case-insensitive, and the first column to match a field wins):

* Organization Name - shown at the top of each card.
* Scholarship Name, # of awards, Award Total, GPA?, FAFSA/ORSAA,
  Essay Bank, Degree Type.
* Tags: <Group> - any number of these. Each becomes its own filter group
  in the sidebar, in the order the columns appear, labelled with the text
  after "Tags:". Put several values in a cell separated by commas. Adding
  a new "Tags: ..." column needs no code change.
* Tags: Multi-Year - a yes/no column. "Yes" shows the Multi-year pill on
  the card; it is not a filter group.
* Link - each scholarship's page. Gives the card a "View & apply" button.
  A full address or just the page slug both work; links to this site are
  made relative, so they survive a change of domain.
  Use a plain-text URL: hyperlinks embedded in another cell's text do not
  survive the CSV export the plugin reads.

After each sync, Settings -> Scholarship Finder lists the filter groups it
found and how many scholarships have no Link, so a renamed or misspelled
column shows up straight away.

Older sheets without an Organization Name column still work: rows that
contain only one filled cell ending in "SCHOLARSHIPS" (e.g. "HRCEF
SCHOLARSHIPS") are treated as organization dividers.

== Spanish / Español ==

The finder has a built-in English/Español toggle (top of the results area).
The choice is remembered in the visitor's browser.

* Interface text (filters, buttons, pills, messages) is translated.
* Scholarship names are proper nouns and stay as written in the sheet.
* Tag values, Essay Bank values and filter group headings are translated
  through dictionaries in assets/finder.js (TAG_ES, ESSAY_ES, GROUP_ES).
  A value with no entry shows in English, so a new tag never breaks the
  page.
* All Spanish lives in translations/spanish-review.csv in the project
  repository. Only rows marked Reviewed ship; translations/tools/bake_es.py
  writes them into finder.js. When you coin a new tag in the sheet, add a
  row to the CSV, have it reviewed, then re-run the tool.
* Nothing is ever machine-translated automatically.

== Changelog ==

= 1.2.12 =
* On a page with a set language (a Polylang page, or [scholarship_finder
  lang="en"/"es"]) the finder shows only that language and hides its own
  English/Español buttons; use the site's language switcher instead. The
  buttons still show where the page has no set language.

= 1.2.11 =
* The whole scholarship card is now clickable and opens the scholarship page
  (the Spanish page in Spanish, when there is one). Tags and pills on the
  card still filter the list. Cards highlight on hover.

= 1.2.10 =
* Fix: Spanish "Ver y solicitar" links were not found when the finder was
  shown on a Spanish page (Polylang hid the English pages from the lookup).

= 1.2.9 =
* In Spanish, "Ver y solicitar" opens the scholarship's Spanish page when
  one exists (a Polylang translation), and the English page otherwise.
* A page in a set language always opens the finder in that language: the
  Spanish finder page (a Spanish Polylang page, or [scholarship_finder
  lang="es"]) starts in Spanish even if the visitor last chose English. On
  other pages the visitor's last choice is still remembered.

= 1.2.8 =
* The degree-path filter is now strict: "A 4-year college" shows only
  scholarships marked Four-year Degree, and "Trade / vocational / 2-year"
  only those marked Trade / Vocational / Assoc. Scholarships open to any
  path show under "Any path", or by clicking "Any degree path" on a card.

= 1.2.7 =
* Every label on a card now filters when clicked, including "Any degree
  path", "No GPA minimum", "Essay: see page" and "Multi-year", which have
  no sidebar control. They show in the active-filter row with an × like
  any other filter.

= 1.2.6 =
* On a phone, while the filters fill the screen, a button pinned to the
  bottom shows the live result count ("12 of 75 scholarships") and jumps
  to the list when tapped. It hides once the list is in view and never
  appears on wider screens. It reuses the reviewed result-count text, so
  it needs no new translation.

= 1.2.5 =
* Clicking a tag on a card now starts over: it clears the search and
  every filter, then filters on that tag alone. Clicking it again clears it.
* The filter pills on a card work the same way: degree path, GPA,
  FAFSA/ORSAA required, No essay and the essay topic.
* On a phone, adding a filter in any way jumps to the top of the
  scholarship list. Search and GPA jump once entered (Enter or the
  keyboard's Search/Done key), not on every keystroke.

= 1.2.4 =
* The tags on each scholarship card are now buttons. Clicking one filters
  its group to that tag, keeping every other filter and the search;
  clicking it again removes it.

= 1.2.3 =
* Links to the scholarship site are made relative ("/hood-river-rotary/"),
  so View & apply opens on whatever address the site is served from:
  staging, eschol.hrcef.org or hrvscholarships.hrcef.org. Links to other
  sites stay as written. Developers can add addresses with the
  hrvhs_sf_local_hosts filter.
* A Link cell holding only a page slug ("hrcef-tot-asai-memorial-scholarship")
  now becomes a working link instead of a broken one.

= 1.2.2 =
* All finder text is now reviewed Spanish, including the three messages
  added in 1.2.0 (amount not listed, number of awards varies, filters
  cleared for a search).
* Forestry now reads "Silvicultura".

= 1.2.1 =
* Spanish reviewed by a native speaker: all filter headings, tag values,
  Essay Bank values and interface text now ship in Spanish.
* Three messages added in 1.2.0 (amount not listed, number of awards
  varies, filters cleared for a search) still show in English until reviewed.

= 1.2.0 =
* Reads the redesigned sheet: "Tags: …" columns become filter groups,
  Tags: Multi-Year flag, Link column for View & apply.
* Clear all button; starting a search clears other filters.

To make a page default to Spanish (for example a "Becas" page), use:
[scholarship_finder lang="es"]

== Notes for WordPress.com ==

Uploading a custom plugin on WordPress.com requires a plugin-enabled plan
and triggers a one-time move of the site to WordPress.com's managed hosting
(the site address changes to *.wpcomstaging.com until a custom domain is
attached; old links redirect automatically). WP-Cron runs on visits, which
is plenty for a daily sync on an active site.
