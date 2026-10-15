# HRVHS Scholarship Finder Plugin - Development Summary

## Overview

A WordPress plugin that renders a filterable, student-facing scholarship finder for the HRVHS Local Scholarship Program site (a separate site from the main hrcef.org site — see "Site" note below). The Google Sheet "Scholarship Info At a Glance for Students / Staff — 2026 HRVHS Local Scholarship Program" (shared as "anyone with link can view") is the single source of truth; the plugin syncs from it on a daily schedule (or on demand) and caches the data in the database so visitors never hit Google directly.

**Site:** https://eschohrcef.wordpress.com/ (HRVHS Local Scholarship Program — distinct from hrcef.wordpress.com)
**Status:** Ready for installation (v1.2.0)

> **Note:** The sheet structure and Spanish handling described below are from v1.1.0. Since v1.2.0 the sheet uses an Organization Name column, `Tags: <Group>` columns and a Link column, and has no Notes column. See `hrvhs-scholarship-finder/readme.txt` for the current sheet format, and `scholarship-finder-feedback-plan.md` §9 for what changed.
**Text Domain:** `hrvhs-sf`

### Naming note

This plugin predates and sits alongside the `hrcef-` naming convention documented in `hosting-and-deployment.md`. It kept its existing `hrvhs-` prefix (folder, main file, text domain, DB options, JS globals) rather than being renamed, because it's built for and branded as the HRVHS Local Scholarship Program site rather than the main HRCEF site — the two are related but distinct. If it's ever consolidated under the main hrcef.org site, renaming to the `hrcef-` convention would be worth revisiting.

## Project Structure

```
hrcef-wordpress/
├── prototypes/
│   └── scholarship-finder/           # HTML/CSS/JS prototype (reference)
│       └── index.html
└── hrvhs-scholarship-finder/         # WordPress plugin (production)
    ├── hrvhs-scholarship-finder.php  # Main plugin file
    ├── readme.txt                    # WordPress.org-style readme (install steps, sheet format)
    └── assets/
        ├── finder.js                 # Frontend filtering logic + Spanish tag dictionary
        └── finder.css                # Styles
```

## Key Features

### 1. Google Sheet Sync
- Settings → Scholarship Finder: paste the Google Sheet URL/ID, pick the tab gid, Save, then "Sync from Google Sheet now"
- Daily WP-Cron re-sync keeps data current
- Data cached in the DB (`hrvhs_sf_data` option); visitors never hit Google directly
- Parses the sheet as-is, including section-divider rows ("HRCEF SCHOLARSHIPS" etc.), multi-line notes, "--" GPAs, and dollar ranges

### 2. Frontend Finder
- Shortcode: `[scholarship_finder]` (add `lang="es"` to default a page to Spanish)
- Students filter by degree path (4-year vs. trade/vocational/2-year), their own GPA, FAFSA/ORSAA requirement, essay workload/topic, funding partner, and interest tags
- English/Español toggle throughout the UI

### 3. Spanish Localization
- All UI strings translated
- Interest tags via the `TAG_ES` dictionary in `assets/finder.js`
- Free-text Notes use an optional "Notes (ES)" column in the sheet (falls back to English; nothing machine-translated)
- Scholarship names are never translated

## Decisions Already Made

- Custom plugin (not Code Snippets or a client-side embed) was chosen
- The site is on WordPress.com Premium; uploading a custom plugin triggers WordPress.com's one-time migration to managed hosting (address becomes `*.wpcomstaging.com` until a custom domain is attached; old links redirect)

## Recommended Sheet Improvements (optional — plugin adapts automatically)

1. Add an explicit "Category" column (funding partner) — more robust than divider-row detection
2. Add a "Link" column with each scholarship's URL — hyperlinks embedded in name cells don't survive CSV export, and this enables per-card "View & apply" buttons

## Open Items

- Wire per-scholarship links once a Link column exists in the sheet
- The separate domain eschol.hrcef.org appears to be a per-scholarship portal; worth linking cards there if it has stable per-scholarship pages

---

**Last Updated:** September 1, 2026
**Maintained by:** HRCEF Web Team
