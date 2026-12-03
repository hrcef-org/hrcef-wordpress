"""Turn translations/spanish-review.csv into finder.js Spanish objects.

generate(csv_path, reviewed=True)  -> dict(ui=[js lines], tags={}, essay={}, groups={})
Only rows whose Status matches `reviewed` are used, and the 'Final Spanish'
column is what ships.
"""
import csv, json, re, unicodedata

def fold(s):
    return ''.join(c for c in unicodedata.normalize('NFD', s) if unicodedata.category(c) != 'Mn').lower()
def norm_group(label):
    return re.sub(r'\s+', ' ', re.sub(r'\s*/\s*', '/', fold(label))).strip()
def lit(s):
    return json.dumps(s, ensure_ascii=False).replace('</', '<\\/')
def tmpl(template, var):
    """'Ensayo: {topic}' -> '"Ensayo: " + x' (JS expression)."""
    parts = re.split(r'\{[a-z]+\}', template)
    toks = []
    for i, p in enumerate(parts):
        if i: toks.append(var)
        if p: toks.append(lit(p))
    return ' + '.join(toks)

PLAIN = {
  'filter':'Filter','clearAll':'Clear all','search':'Search','searchPh':'Name, topic, keyword…',
  'headedTo':"After high school, I'm headed to…",'anyPath':'Any path','fourYear':'A 4-year college',
  'tradePath':'Trade / vocational / 2-year','myGpa':'My GPA','needPaperwork':'FAFSA/ORSAA required',
  'needAny':"Doesn't matter",'needFiled':'FAFSA required','needSkip':'No FAFSA',
  'noEssayOnly':'Only show scholarships with no essay','essayFocus':'Essay Bank Question',
  'showMore':'+ Show more','showFewer':'− Show fewer','sort':'Sort',
  'sortAmount':'Award amount, high to low','sortAwards':'Most awards given','sortAz':'Name, A–Z',
  'degAny':'Any degree path','degFour':'4-year only','degTrade':'Trade / 2-year only',
  'noGpaMin':'No GPA minimum','fafsaReq':'FAFSA/ORSAA required (card pill)',
  'noEssay':'No essay (card pill)','essaySee':'Essay: see page','multiYear':'Multi-year',
  'amountVaries':'Amount varies','amountUnknown':'Amount not listed','awardsVary':'Number of awards varies',
  'viewApply':'View & apply →','emptyTitle':'No scholarships match yet',
  'emptyBody':'Try loosening a filter — GPA and FAFSA/ORSAA narrow the list the most.',
  'emptyReset':'Reset all filters','requiresFafsa':'Requires FAFSA/ORSAA','skipsFafsa':'Skips FAFSA/ORSAA',
  'noEssayPill':'No essay only','clearedForSearch':'Other filters were cleared for this search.',
}
FUNCS = [  # key, English row, JS arg name
  ('gpaPlus', '{gpa}+ GPA', 'x'),
  ('essayOf', '{topic} essay', 'x'),
  ('gpaLe', 'GPA ≤ {gpa}', 'x'),
  ('removeFilter', 'Remove filter: {label}', 'x'),
  ('footer', "Scholarship data last updated from the program spreadsheet on {date}. Always verify details on each scholarship's own page.", 'x'),
]

def generate(csv_path, reviewed=True):
    rows = list(csv.DictReader(open(csv_path, newline='', encoding='utf-8')))
    rows = [r for r in rows if (r['Status'] == 'Reviewed') == reviewed]
    tags, essay, groups, ui_by_en = {}, {}, {}, {}
    for r in rows:
        sec, en, es = r['Section'], r['English'].strip(), r['Final Spanish'].strip()
        if sec.startswith('Tag — '):         tags[en.lower()] = es
        elif sec == 'Essay Bank value':      essay[en.lower()] = es
        elif sec == 'Filter group heading':  groups[norm_group(en)] = es
        elif sec == 'Interface':             ui_by_en[en.replace('’', "'")] = es
    U = lambda en: ui_by_en.get(en.replace('’', "'"))

    ui = ['%s: %s' % (k, lit(U(v))) for k, v in PLAIN.items() if U(v) is not None]
    of = U('{n} of {total} scholarships')
    if of:
        ui.append('ofScholarships: function (n, total) { return [String(n), %s]; }'
                  % tmpl(of.split('{n}', 1)[1], 'total'))
    for key, en, var in FUNCS:
        if U(en):
            ui.append('%s: function (%s) { return %s; }' % (key, var, tmpl(U(en), var)))
    aw = U('{n} awards')
    if aw:
        plural = aw.replace('{n}', '').strip()
        single = plural[:-1] if plural.endswith('s') else plural
        ui.append('awards: function (a) { return a === "1" ? %s : String(a).replace(/\\s+or\\s+/i, " o ") + %s; }'
                  % (lit('1 ' + single), lit(' ' + plural)))
    return dict(ui=ui, tags=tags, essay=essay, groups=groups)

def js_dict(d, indent='    '):
    return '{\n' + ',\n'.join('%s%s: %s' % (indent, lit(k), lit(v)) for k, v in d.items()) + '\n' + indent[:-2] + '}'
