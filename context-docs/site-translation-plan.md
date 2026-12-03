# Scholarship Site Translation Plan (Spanish)

Plan for translating the WordPress site: the instruction pages and menus (Phase 2), then the individual scholarship pages linked from the program spreadsheet (Phase 3). Distinct from the scholarship finder plugin's own EN/ES toggle, which is already built and handled separately.

## Release phases (agreed October 28, 2026)

| Release | What's in Spanish | Before it ships |
|---|---|---|
| **Release 1 — Tuesday, November 3** | The scholarship finder only (plugin 1.2.1). Every other page stays English. | John's check of the finder in both languages. Jaileen's three remaining strings are optional. |
| **Phase 2** | The instruction pages reached from the sidebar menu and the home page, plus the sidebar menu and main navigation | Page list, review format, the two-toggles decision (Polylang's switcher appears for the first time), then John's check |
| **Phase 3** | Every scholarship description page (one per row in the sheet's Link column) | Pilot batch of 5–10, then the rest, then John's check |

Phase 2 is the first full-page review, so Jaileen's corrections there start the shared glossary that Phase 3 builds on. The rest of this document describes the workflow, which applies to both phases.

## Workflow: AI first pass, native-speaker review

Decided approach:

1. **Claude drafts** a first-pass Spanish translation of each in-scope page
2. **Jaileen (native speaker) reviews and refines** every page before anything publishes
3. **Approved Spanish text is entered** into WordPress as the linked Spanish version of each page

Nothing publishes without Jaileen's review, so this stays consistent with the "no unreviewed machine translation" standard already set for the finder's Notes (ES) column — the difference is only that she starts from a draft rather than a blank page, which is a large time saving across ~78 pages.

## Scope

**In scope:**

- Individual scholarship pages **linked from the spreadsheet** (~78 rows, pending link extraction — see prerequisite below)
- **Main navigation** menu items

**Not in scope (for now):** the rest of the site — "The BIG List," area-of-study and degree-type hub pages, forms/instructions pages, FAFSA and essay guidance. These can be added as a later phase if the first pass goes well.

Note on volume: the site advertises ~200 scholarships awarded annually, but the spreadsheet holds **78 distinct scholarship entries** across five sections (HRCEF, Gorge Community Foundation, Rotary, Lions, Local). 78 is the realistic upper bound on pages, not 200.

## Prerequisite: the Link column

This is the blocker, and it's the same change already recommended in `scholarship-finder-feedback-plan.md`:

Right now the per-scholarship URLs appear to exist only as **hyperlinks embedded in the Scholarship Name cells**. Those don't survive CSV export, which is why the finder plugin can't see them and why "which pages are in scope" isn't currently answerable from the sheet as-published. Two ways forward:

- **Preferred:** add the plain-text `Link` column to the sheet (needed for the finder's "View & apply" button anyway — one change, two payoffs). Scope then becomes self-defining: any row with a Link is in scope.
- **Interim:** extract the embedded hyperlinks programmatically from the sheet's underlying file. Workable for generating a one-time list, but it doesn't help the finder plugin and has to be redone whenever the sheet changes.

Either way, **the list of in-scope pages should be reviewed and confirmed before translation starts** — some rows are nomination-only or otherwise shouldn't be public (Ten for Tomorrow Reserve, per the feedback round), and those shouldn't get translated pages.

## Proposed process

1. **Confirm scope** — extract/collect the linked URLs, produce a numbered list of pages, get sign-off on the list before drafting anything
2. **Pull page content** — fetch each linked page's English text
3. **Draft translations** — Claude produces Spanish for each page, preserving structure (headings, eligibility bullets, deadlines, dollar amounts) and leaving proper nouns, scholarship names, and organization names untranslated per existing project convention
4. **Package for review** — one document, page by page, English and Spanish side by side, with space for Jaileen's edits and a per-page status marker
5. **Jaileen reviews** — she edits directly in the review document
6. **Enter into WordPress** — approved Spanish text goes in as the Polylang-linked Spanish version of each page
7. **Main nav** — same cycle, but small enough to do in one pass

## Open questions

- **Review format for Jaileen.** A Google Doc or Sheet she can edit in place is probably easiest, and a Sheet gives a clean per-page status column ("needs work / approved"). Worth asking her what she'd actually prefer to work in before building it.
- **Batch size.** 78 pages is a lot to hand someone at once. Suggest a pilot batch of 5–10 pages first, so she can calibrate the draft quality and flag recurring issues (tone, terminology, formality) before the remaining pages are drafted with those corrections baked in.
- **Terminology consistency.** Scholarship/financial-aid vocabulary (FAFSA, ORSAA, GPA, "award," "recipient," "trade certificate") should be settled once and applied uniformly. Worth building a short glossary during the pilot batch and reusing it — this also feeds the finder plugin's translation file, keeping both in sync.
- **Maintenance.** Scholarship details change year to year. Whatever the process, it needs a lightweight way to re-review the pages that changed rather than redoing all 78 annually.

## Dependencies

- `Link` column added to the spreadsheet (shared with the finder's "View & apply" work)
- WordPress.com plugin-install capability + Polylang installed (shared with the finder plugin's hosting migration)
- Jaileen's availability, and her preferred review format

---

**Created:** September 10, 2026
