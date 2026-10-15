# Scholarship Finder — preview

## What this is

`index.html` is the **real plugin front-end** (`assets/finder.js` and `assets/finder.css` from `hrvhs-scholarship-finder/`, version 1.2.0) running on a snapshot of the program spreadsheet taken October 15, 2026. The data block in the page is the exact output of the plugin's own `[scholarship_finder]` shortcode, so what you see here is what the WordPress page will show.

It replaces the earlier hand-built prototype, which was a separate implementation that had drifted from the plugin.

## Spanish

Spanish mode loads every draft translation from `translations/spanish-review.csv` through `window.HRVHS_SF_ES_DRAFT`, so Jaileen can review each one in context — including whether it fits its chip. The plugin itself never sets that variable and ships reviewed Spanish only.

## Running it

Open `index.html` directly, or serve the folder:

```bash
cd prototypes/scholarship-finder
python3 -m http.server 8003
```

## Refreshing it

The page is a snapshot, so it does not change when the sheet does. To refresh it, regenerate it from the plugin and the current sheet (Claude can do this), or install the plugin and use the live site.
