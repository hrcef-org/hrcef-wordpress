# Scholarship Finder Prototype

## Purpose
Standalone UI prototype for the HRVHS Local Scholarship Program scholarship finder — used to design and test filtering and the EN/ES toggle before building the WordPress plugin.

## Features
- All 78 scholarships hand-transcribed from the Google Sheet
- Filter by degree path, GPA, FAFSA/ORSAA requirement, essay workload/topic, funding partner, and interest tags
- English/Español toggle

## Running the Prototype
1. Start local server: `python3 -m http.server 8005`
2. Open browser: http://localhost:8005

Data is a snapshot baked into the page, not live — the production plugin (`/hrvhs-scholarship-finder/`) pulls live from the Google Sheet instead.

## Files
- `index.html` — everything (markup, styles, data, filtering logic) in a single file

## Next Steps
- [x] Get feedback
- [x] Implement in WordPress (`hrvhs-scholarship-finder` plugin)
- [ ] Wire per-scholarship links once a Link column exists in the sheet
