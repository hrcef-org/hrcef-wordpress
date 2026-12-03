# Scholarship Finder — preview

## What this is

`index.html` is the **real plugin front-end** (`assets/finder.js` and `assets/finder.css` from `hrvhs-scholarship-finder/`, version 1.2.8) running on the data the live staging site last synced from the program spreadsheet (`snapshot.json`, copied from the finder page). What you see here is what the WordPress page shows.

It replaces the earlier hand-built prototype, which was a separate implementation that had drifted from the plugin.

## Spanish

Spanish mode shows the reviewed Spanish built into the plugin — all 120 strings. If new strings are added later, the page can preview unreviewed ones through `window.HRVHS_SF_ES_DRAFT`; the plugin itself never sets that variable.

## Running it

Open `index.html` directly, or serve the folder:

```bash
cd prototypes/scholarship-finder
python3 -m http.server 8003
```

## Refreshing it

The page is a snapshot, so it does not change when the sheet does. To refresh it, regenerate it from the plugin and the current sheet (Claude can do this), or install the plugin and use the live site.
