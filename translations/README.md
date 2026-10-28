# Spanish translations — finder vocabulary

## What this is

`spanish-review.csv` is the complete Spanish surface of the scholarship finder: **120 strings**. Claude drafted them on October 15, 2026; Jaileen reviewed 117 of them on October 27. Those 117 ship in plugin 1.2.1.

Because notes moved into the tag columns, the finder no longer displays any free text. Its Spanish content is a *closed vocabulary* — a finite list that covers all 75 cards. New strings only appear when a new tag value is added to the sheet.

## Columns

| Column | Meaning |
|---|---|
| Section | Where the string appears |
| English | Source text |
| Spanish (Claude draft) | First pass |
| Needs your eye | `CHECK` marks the 22 judgment calls |
| Note from Claude | Why it was flagged, or what the English actually means |
| Jaileen's revision | Her correction or comment; blank means she accepted the draft |
| Final Spanish | What the plugin shows. **This is the column that ships.** |
| Status | `Reviewed` ships; `Not yet reviewed` falls back to English |
| How the final was chosen | Audit trail for anything other than an accepted draft |

## Outcome of Jaileen's review

Five revisions:

| English | Final Spanish |
|---|---|
| Background (group heading) | Antecedentes personales |
| Student in Agriculture | Con experiencia en agricultura |
| River Sports | Deportes acuáticos |
| Custom Prompt (Essay Bank) | Pregunta personalizada de la beca |
| Trade / Vocational / Assoc. (glossary only) | Escuela técnica (o vocacional) / Escuela de oficios / Título de asociado |

She also confirmed *requerido* (over *obligatorio*) for "FAFSA/ORSAA required", and agreed `Women` under Location is a data fix.

Three rows she left with two options and no pick. Claude chose, and these are worth a second look:

| English | Shipped | Her alternative |
|---|---|---|
| Forestry | Ciencias forestales | Silvicultura (draft) |
| Healthcare | Área de salud | Atención médica (draft) |
| Minority | Grupo minoritario | Grupo étnico minoritario |

Every other row, including the remaining `CHECK` rows, was accepted as drafted.

## Still awaiting review (3)

Added for plugin 1.2 after the review sheet went out, so Jaileen hasn't seen them. They show in English on Spanish pages until she does:

| English | Draft |
|---|---|
| Amount not listed | Monto no publicado |
| Number of awards varies | El número de becas varía |
| Other filters were cleared for this search. | Se quitaron los demás filtros para esta búsqueda. |

## Changing a translation, or adding a new tag

1. Edit the row (or add one) in `spanish-review.csv`: put the wording in **Final Spanish** and set **Status** to `Reviewed` once Jaileen approves it.
2. From the repo root, write the reviewed Spanish into the plugin:
   ```bash
   python3 translations/tools/bake_es.py translations/spanish-review.csv hrvhs-scholarship-finder/assets/finder.js
   ```
   It replaces only the Spanish block in `finder.js` and is safe to run repeatedly.
3. Bump the plugin version, rebuild the zip, upload.

Never edit the Spanish in `finder.js` by hand — the next run of the tool would overwrite it.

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

## Translation conventions

- Mexican / US-Latino usage, not Peninsular — this community is largely Mexican-American
- Scholarship names, organisation names and place names stay in English (Parkdale, Mosier, Cascade Locks, May Street, Oregon State University, Rotary)
- FAFSA, ORSAA, GPA and STEM stay as acronyms
- Student-facing register, plain rather than formal
- Where the English is ambiguous, the Spanish is allowed to be clearer than the original (see `Oregon School`)

These carry over to the scholarship page translations, along with the glossary decisions above.

## Data fixes for the sheet

- `Women` appears under both Background and Location — remove it from Location.
- The Essay Bank holds both `Music & Arts` and `Music and Arts` — pick one so it's one filter chip.
- `Parkdale` appears under both Background and Location — remove it from Background.

---

Drafted October 15, 2026. Reviewed by Jaileen October 27, 2026. Folded into plugin 1.2.1 October 28, 2026.
