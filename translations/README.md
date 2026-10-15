# Spanish translations — finder vocabulary

## What this is

`spanish-review.csv` is the complete Spanish surface of the scholarship finder: **120 strings**, drafted by Claude, awaiting Jaileen's review.

Because notes moved into the tag columns, the finder no longer displays any free text. Its Spanish content is now a *closed vocabulary* — a finite list that covers all 75 cards. Reviewing this one file once covers the whole finder, permanently. New strings only appear when a new tag value is added to the sheet.

## How to review

Open the CSV in Google Sheets. Six columns:

| Column | Meaning |
|---|---|
| Section | Where the string appears |
| English | Source text |
| Spanish (Claude draft) | First pass — treat as a starting point |
| Needs your eye | `CHECK` marks the 22 judgment calls |
| Note from Claude | Why it's flagged, or what the English actually means |
| Jaileen's revision | Put corrections here; leave blank to accept the draft |

Start with the 22 rows marked `CHECK`. Those are where the English is ambiguous, where regional usage matters (básquetbol vs. baloncesto, campo traviesa vs. cross country), or where the wording is sensitive — `Minority` especially. The unflagged rows are mechanical and should go quickly.

Two rows are data problems rather than translation problems: `Women` appears under both Background and Location, and the Essay Bank holds both `Music & Arts` and `Music and Arts`. Those want fixing in the sheet.

## Sections

| Section | Strings |
|---|---|
| Interface | 48 |
| Tag — Major/Career Interest | 15 |
| Tag — Athletics | 13 |
| Tag — Background | 12 |
| Essay Bank value | 10 |
| Tag — Location | 8 |
| Tag — Extracurricular | 6 |
| Filter group heading | 5 |
| Degree type | 3 — not shown by the finder, which labels degree paths with its own interface strings; kept as glossary entries for the page translations |

## Translation conventions applied

- Mexican / US-Latino usage, not Peninsular — this community is largely Mexican-American
- Scholarship names, organisation names and place names stay in English (Parkdale, Mosier, Cascade Locks, May Street, Oregon State University, Rotary)
- FAFSA, ORSAA, GPA and STEM stay as acronyms
- Student-facing register, plain rather than formal
- Where the English is ambiguous, the Spanish is allowed to be clearer than the original (see `Oregon School`)

## Entries to delete from the plugin

The sheet's old tag vocabulary is gone, so most of the existing dictionary is dead. After Jaileen's review, `finder.js` needs **45 entries removed** — 44 from `TAG_ES` and 1 from `ESSAY_ES`. They match no value in the current sheet:

### TAG_ES (44)

volunteer · service / volunteering essay prompt · area of study: agriculture · health & medical · medical · medical, health & human services · stem / health / medical · area of study: stem / health / medical · area of study: education · area of study: miscellaneous · music & arts · sports / athletes · athletics · sports · scholarships for women · female · first generation college student · first-generation college · student & family employment · family employment · employment · student / family membership · student leadership · local community ties · club / membership required · or / wa school · or/wa college required · esl · languages & esl · immigrant / refugee · esl / immigrant or refugee · veteran · veteran / military family · fire, ems · trades & automotive · spanish · bilingual / spanish · writing · goals · rotary · black, biracial, multiracial · swim team or water polo · softball, baseball, basketball · track, cross country

### ESSAY_ES (1)

college essay

Note that `goals`, `rotary` and `athletics` leave `TAG_ES` but stay in `ESSAY_ES` — they are essay-bank values now, not tags.

## Code changes — done in plugin 1.2.0

- The `"Becas "` prefix on organization names is gone; organization names read the same in both languages.
- The `notes` / `notes_es` handling is deleted.
- `Tags: Multi-Year` is read as a yes/no flag and shown as the Multi-year pill.

## How unreviewed Spanish behaves

The plugin ships only reviewed Spanish. Anything without a reviewed translation falls back to English, so in Spanish mode, until this sheet is approved, the 30 new tag values, the five group headings, and the interface labels whose English changed in 1.2 all show in English.

The finder mockup is the exception: it loads every draft in this sheet through `window.HRVHS_SF_ES_DRAFT`, so Jaileen can review each translation in place. Production pages never set that variable.

---

Drafted October 15, 2026. Three interface rows added the same day for plugin 1.2.
