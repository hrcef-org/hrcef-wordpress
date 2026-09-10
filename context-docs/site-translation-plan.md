# Scholarship Site Translation Plan (Spanish)

Plan for translating the WordPress site itself — the ~200 individual scholarship pages, "The BIG List," and hub/instruction pages — as distinct from the scholarship finder plugin's own EN/ES toggle, which is separate and already built.

## Decision: human-translated only

You've confirmed the site pages should follow the same policy already set for the finder's Notes column: no machine translation. Every Spanish page is written or reviewed by a person. That points to a specific plugin choice below.

## Recommended plugin: Polylang (free)

- **Cost:** Free, forever, for unlimited languages — no Pro purchase needed for this project (Pro adds optional DeepL machine translation and a few power-user features you won't need)
- **Custom content:** The free version translates pages, posts, and custom post types, which should cover however the ~200 scholarship listings are structured on the site
- **No built-in machine translation:** Translation is entered by a person for every page — nothing gets auto-translated and published without a human writing it, matching your existing policy
- **Maturity:** One of the most widely used WordPress multilingual plugins, actively maintained

*(If this ever changes to allow machine-translation-with-review for speed, TranslatePress or Weglot would be the alternatives — happy to write that version of the plan if the policy changes later.)*

## How it fits with what already exists

This is separate from — and doesn't touch — the scholarship finder plugin's own English/Español toggle, which already works today via `finder.js`'s built-in dictionaries and the sheet's optional "Notes (ES)" column. Polylang only covers the surrounding WordPress content: individual scholarship pages, category/degree-type hub pages, "The BIG List," instructions and forms pages, and so on. The two systems run independently; a visitor could in principle be looking at the finder in English while the WordPress page around it is in Spanish, or vice versa, unless the two toggles are wired together later.

## Hosting requirement — piggybacks on a decision you've already made

Polylang, like any custom plugin, needs a WordPress.com plan that allows plugin installs (Business/Commerce, or the managed-hosting tier). That's the same requirement — and the same one-time migration off Premium — already planned for uploading the `hrvhs-scholarship-finder` plugin. No separate hosting decision needed; install both in the same maintenance window once the migration happens.

One research note: `eschol.hrcef.org` and `eschohrcef.wordpress.com` both resolve to what looks like the same underlying WordPress site (same content structure, same "BIG List," same Kaleidoscope application integration) — very likely `eschol.hrcef.org` is (or will be) the custom domain mapped onto this same WordPress.com install, the way HANDOFF.md described for the migration. Worth a two-second confirmation before assuming they're two different codebases to translate.

## Scale reality check

~200 scholarship pages plus hub pages is a lot of hand-translation — this is the main cost of the human-only approach. Suggest phasing rather than a big-bang translation:

1. **Phase 1 — highest traffic:** homepage, "The BIG List," FAFSA/ORSAA and essay instructions, degree-type and area-of-study hub pages
2. **Phase 2 — highest-value individual scholarships:** the largest awards and/or most-applied-to scholarships
3. **Phase 3 — everything else:** remaining scholarship pages, translated on a rolling basis as time allows

## Who translates

Whoever ends up reviewing the tag and Notes (ES) translations for the finder plugin is a natural fit to also review (or write) the page content, since they're already doing this kind of QA for the project. Otherwise, a volunteer or student translator group would be the next place to look.

## Next steps

- [ ] Confirm `eschol.hrcef.org` / `eschohrcef.wordpress.com` are the same site (see note above)
- [ ] Confirm current WordPress.com plan and whether the plugin-install migration has happened yet
- [ ] Install & activate Polylang, add Spanish as a language
- [ ] Agree on the Phase 1 page list
- [ ] Identify who's doing the actual translation work

---

**Created:** September 10, 2026
