# Scholarship Finder — Feedback & Next Steps

Organizing the Slack feedback (Sept 2026) into a plan, grounded in what the plugin actually does today (`hrvhs-scholarship-finder.php` / `finder.js` v1.1.0). Two of your open questions turned out to have concrete answers once I checked the code — flagged below.

## 1. Spreadsheet redesign (do this first, as you said)

### New columns to add

| Column | Purpose | Status |
|---|---|---|
| `Link` (or `URL` / `Apply Link`) | Per-scholarship URL for the "View & apply" button | **Code already supports this** — see §3 |
| `Visible` (Y/N) | Hide nomination-only scholarships from the site without deleting their row | Needs code support — see §3 |
| Multiple tag-group columns (replacing the single `Tags` column) | Grouped filter chips instead of one flat "Interests" cloud | Needs code support — see §3 |

### Tag-column naming — one heads-up

You suggested `"Category: Extra Curricular Activities"` as an example. Don't use the word **"Category"** for these — the sheet already has a `Category` column that drives the funding-partner/organization grouping (HRCEF, GCF, Rotary, etc.) and the parser keys off that exact word. Reusing it for tag groups would collide. Suggest a distinct prefix instead, e.g.:

- `Tags: Essay Bank Prompt`
- `Tags: Major / Career Focus`
- `Tags: Residence / School`
- `Tags: Miscellaneous`

### Proposed tag groups (reacting to your list)

Your OG-site groups were: Essay Bank Prompt, Major / Degree / Career Type, Residence / School, Application Documents, Miscellaneous. My take:

- **Essay Bank Prompt** — keep as its own group. (Note: the plugin already has a separate "Essay Bank Question" concept driven by the `Essay` column, distinct from the general tags — worth confirming these two aren't meant to be the same thing before building both.)
- **Major / Degree / Career Type → split it.** Degree path (4-year vs. trade/vocational/2-year) is already its own structured filter ("After high school, I'm headed to…"), so folding "Degree Type" into a tag group would duplicate it. Recommend just **"Major / Career Focus"** as the tag group (nursing, business, agriculture, etc.), and leave degree path to the filter that already exists.
- **Residence / School** — keep. Good candidate for its own group (Parkdale, Mosier, Mid-Valley, Cascade Locks already show up as tags today, just uncategorized).
- **Application Documents — cut it**, per your own note. The essay checkbox and FAFSA/ORSAA filter already cover that ground on the new site.
- **Miscellaneous** — keep as a catch-all so nothing gets lost during the transition.

That's my read — you know the sheet's actual tag values better than I do, so treat this as a starting point rather than a final answer.

### Data cleanup needed in the sheet itself

- Scholarship names: make every `Scholarship Name` cell match its eschol page exactly (currently inconsistent, e.g. "Isabel Gilkerson Memorial" is missing "Scholarship"). You tagged Jaileen for this.
- Ten for Tomorrow Reserve: mark it hidden (once the `Visible` column exists) rather than deleting the row, so it comes back cleanly if that ever changes.
- Consider renaming very broad category dividers like "Local & Community" — see the search note in §4.

## 2. Translations file (new deliverable, separate from code)

Right now English/Spanish tag labels live inline in `finder.js` (`TAG_ES` and `ESSAY_ES` objects — around 60 entries). That's fine for the plugin to *read*, but it's a bad hand-off format for a native speaker to *review*. Recommend a standalone translations file:

- A CSV or a simple two-column sheet: `English` | `Español`, one row per UI string, tag value, and essay-prompt value currently hardcoded in `finder.js`, plus the fixed UI strings (button labels, headers, empty-state text, etc.)
- Once a native speaker has marked up corrections, the values get pasted back into `finder.js`'s dictionaries (or, if you'd rather not touch code every time, the plugin could instead load this file directly — that's a bigger change; happy to scope it if you want translations to be editable without a code deploy)
- I can generate the first draft of this file (everything currently in the code, in English, ready for translation review) whenever you're ready — just say the word.

## 3. Plugin code changes needed

Roughly in order of how tightly they depend on the spreadsheet redesign landing first:

1. **Grouped tag columns.** Parser needs to recognize any `Tags: <Group>` header and keep each group's values separate (instead of the current single flat `tags` array), and the front end needs to render one filter group per column, the way it already does for Essay Bank Question and Funding Partner.
2. **Remove "Funding Partner" as a sidebar filter group.** Keep the organization name + colored dot at the top of each card (that part stays) — just drop the `group(t("partner"))` chip cloud in the sidebar. Straightforward removal.
3. **`Visible` column support.** Sync should skip rows marked not-visible so they're cached out entirely, not just hidden client-side.
4. **Remove the GPA filter's explanatory text** ("Hides scholarships you fall short of" / Spanish equivalent) — one line removed from both language dictionaries and the template.
5. **Copy changes** (English + Spanish, both are simple string edits):
   - "Essay prompt focus" → "Essay Bank Question"
   - "Financial-need paperwork" → "FAFSA/ORSAA required"
   - Button labels → "Doesn't matter" (already matches) / "FAFSA required" / "No FAFSA"
6. **Search scope.** See below — needs a decision before I touch code.
7. **Make "Clear all" findable.** The function already exists: `resetAll()` is wired to a "Reset all" button in the filter rail header (`.sf-reset`), plus a second one in the empty state. But `.sf-reset` is `background: none; border: none;` at 12.5px, and it sits in the sidebar while the active filter pills (`.sf-active`) render in the main results column — so someone staring at their active filters never sees it. Fix is prominence and placement, not new functionality: real button styling, and a "Clear all" appended to the active-filter pill row.
8. **Clear filters when a search begins.** Wipe active filters when text is entered in the search box. Should trigger only on the first keystroke of a new search (i.e. when `state.q` was empty), not on every `input` event — otherwise it fights the user mid-word and makes filters unusable after searching. Filters applied *after* a search starts should still combine with it normally. Consider a brief "Filters cleared" acknowledgement, since otherwise pills vanish and the result count jumps with no explanation.
7. **"HRCEF portal" link and the separate "scholarship documents" tag group** you mentioned aren't actually in the WordPress plugin — they only exist in the older standalone HTML prototype. Nothing to remove from the plugin; just don't carry them over if the prototype gets revisited.

## 4. Your two open questions — answered

**"Can we delete scholarships from the website after uploading from the spreadsheet?"**
Not as a one-time action — every sync fully replaces the cached data with whatever's in the sheet at that moment, so a manual deletion on the site would just come back at the next daily sync. The `Visible` column above is the fix: keep nomination-only scholarships in the sheet (so they're still tracked internally) but flagged not-visible, and the plugin will simply skip caching them.

**"Can 'View & apply' map to a spreadsheet column/URL?"**
This already works — the plugin looks for a column named `Link`, `URL`, or `Apply Link` and wires it straight to the button. You just need to add that column to the sheet and fill in URLs; no code change required.

## 5. Search — three problems in one function

All three live in `matches()` in `finder.js`, so they're one pass, not three.

### 5a. Matching too much (the "community" problem)

Right now the search box matches against name, notes (English + Spanish), all tags, and the category/organization label — which is why "community" surfaces every scholarship whose *category* happens to be something like "Local & Community," even when the scholarship itself isn't community-related. Two independent levers, worth trying separately:

- **Narrow what's searched** — drop the category label from the search text (keep it for display, just stop matching against it). This alone might fix most of what you're seeing.
- **Rename the broad category dividers** — "Local & Community" as an umbrella label is doing double duty (grouping *and* searchable text). If it's renamed to something more specific once the tag redesign lands, fewer accidental matches happen either way.

I'd try the first change alone before touching category names, since it's reversible and easy to A/B by eye.

### 5b. Matching too little in Spanish (accents)

The comparison is a plain `hay.indexOf(state.q.toLowerCase())` with no diacritic folding, so any query typed without accents misses:

```
typed "educacion"  ->  "Educación"                        NO MATCH
typed "musica"     ->  "Música y artes"                   NO MATCH
typed "espanol"    ->  "Español"                          NO MATCH
typed "enfermeria" ->  "Enfermería"                       NO MATCH
typed "generacion" ->  "Primera generación universitaria" NO MATCH
```

This hits a large share of `TAG_ES`: Educación, Música y artes, Artes escénicas, Enfermería, Español, Bilingüe, Natación, Sóftbol/béisbol/básquetbol, Primera generación universitaria, Vínculos con la comunidad local. Typing without accents is the realistic case on a phone keyboard, so in practice a Spanish-speaking student searching the most obvious term in their own language gets zero results and no explanation why.

Fix — fold both sides before comparing:

```js
function fold(s) {
  return s.normalize("NFD").replace(/[̀-ͯ]/g, "").toLowerCase();
}
```

Verified this resolves every case above, `ñ` included (it decomposes to `n` + combining tilde under NFD).

Related: cards in Spanish display `t("catName")(it.category)` — "Becas HRCEF" — while the index holds the raw `"HRCEF Scholarships"`, so the word "Becas," printed on every card, matches nothing. Fixing 5a removes this as a side effect.

### 5c. Not indexing what's displayed (both languages)

The card pills aren't in the haystack at all — degree label, GPA label, `fafsaReq`, `noEssay`, `multiYear` — and neither is `it.essay`. So "sin ensayo," "renovable," and "no essay" all return nothing despite being printed on the cards. Anything visible on a card should be findable from the search box.

Minor inconsistency worth cleaning up in the same pass: `notes_es` is in the haystack unconditionally, so English-mode searches can match Spanish note text.

One trade-off to settle alongside this: clearing filters on search (item 8 above) means students lose the ability to search *within* a filtered set. Someone who filters to 4-year + 3.0 GPA and then types "nursing" gets all nursing scholarships, including ones they don't qualify for. That's inherent to the requested behavior, not a bug — but worth confirming it's the intent.

## Suggested order of operations

1. Redesign the sheet: add `Link`, `Visible`, and the new `Tags: …` columns; clean up scholarship names (Jaileen) and hide Ten for Tomorrow Reserve
2. I draft the translations hand-off file for your native speaker
3. I update the plugin to read the new columns and ship the copy/UI fixes in §3
4. Test search scope change, then decide on category renaming

---

**Created:** September 10, 2026


## 9. Sheet v2 (modified Sept 30) — what landed, and what it breaks

Verified by running the plugin's real `hrvhs_sf_parse_csv()` against the new sheet, not by eye.

### Landed

- `Organization Name` column, replacing the merged divider rows
- Six tag group columns: `Tags: Major/Career Interest`, `Tags: Extracurricular`, `Tags: Athletics`, `Tags: Background`, `Tags: Location`, `Tags: Multi-Year` — a different and arguably better taxonomy than the one proposed in section 1
- Old single `Tags` column retired
- Ten for Tomorrow Reserve deleted outright
- `Degree Type` normalized to Any Degree Type / Four-year Degree / Trade / Vocational / Assoc.
- `Essay Bank` normalized to named prompts plus "Custom Prompt" / "No Essay"
- Most scholarship names now end in "Scholarship"
- 75 rows, 25 real organizations

### Still missing

- **`Link` — not added.** Still blocks the apply button and the translation scope. This remains the single blocking item.
- `Visible` — not added. Ten for Tomorrow was handled by deleting the row instead.
- `Notes` — **removed**, which was not in the plan. See the open decision below.

### Three verified breaks

Real parser output against the new sheet:

```
items parsed:       75
category on cards:  {"Scholarships": 75}
filter chips:       {"Yes": 11}
multi_year flagged: 0
notes present:      0
apply links:        0
```

1. **Every card shows the same organization.** `hrvhs_sf_header_key()` matches the substring `category`; the column is named `Organization Name`, so it is dropped. With divider rows gone, `$current_cat` never changes from its default, so all 75 cards read "Scholarships" — the org name and colored dot become identical on every card.

2. **One filter chip, reading "Yes".** `header_key()` does `strpos($h, 'tags')`, which matches all six `Tags: …` headers. Each overwrites `$col['tags']`, so only the last (`Tags: Multi-Year`) survives. All 54 real tags across the five meaningful groups are discarded.

3. **No Multi-year pills.** The old detection sniffed tags + notes for `renewable|multi-year`. That phrase no longer appears in the data; the signal is now a column whose value is "Yes". Eleven multi-year scholarships lose the badge.

### Data cleanup for Alex / Jaileen

- `Gorge Community Foundation` is stored three ways — clean, with a trailing space, and with a trailing newline — and ` Hood River Valley High School Wrestling` has a leading space. 27 stored values, 25 real orgs. These will split into separate groups the moment the column is wired up.
- `Women` is filed under both Background and Location (Preceptor Theta row)
- `Parkdale` and `Mid-Valley` are under Background on the Kate Mills row; they belong in Location
- `Performing Arts` and `STEM` appear in both Major/Career Interest and Extracurricular — possibly deliberate (studying it vs. doing it), but it produces two identical-looking chips in different filter groups
- Essay Bank holds both `Music & Arts` (2 rows) and `Music and Arts` (1 row), splitting one chip into two
- `Custom Prompt` is 30 of 75 Essay Bank values — as a filter chip it groups 40% of the list under a label that isn't a topic
- `Earl C. Koberg Memorial` still missing "Scholarship"
- `Preceptor Theta Sorority Scholarship ` has a trailing space
- Typo: "next offere 25-26" (Hogg Family)
- `Susanna Black Gabay Memorial` vs `Susanna Blake Gabay Peace` — Black/Blake, one is likely wrong

### Open decision: do notes come back?

The `Notes` column supplied the eligibility detail on each card ("Must attend an Oregon college or university", "First generation in family to attend college"). It was also the only human-translated free-text channel, via the optional `Notes (ES)` column. Without it, cards are reduced to pills and tags, and the finder has no free-text Spanish content at all — which changes what the translation workstream is actually translating.
