"""Write the reviewed Spanish from spanish-review.csv into finder.js.

Usage (from the repo root):
    python3 translations/tools/bake_es.py translations/spanish-review.csv hrvhs-scholarship-finder/assets/finder.js

Uses rows whose Status is "Reviewed" and their "Final Spanish" column.
Replaces the block from '    es: {' through the GROUP_ES dictionary;
nothing else in finder.js is touched. Safe to run repeatedly.
"""
import re, sys, os
sys.path.insert(0, os.path.dirname(os.path.abspath(__file__)))
from es_gen import generate, js_dict

csv_path, JS = sys.argv[1], sys.argv[2]
g = generate(csv_path, reviewed=True)

block = ('    es: {\n      ' + ',\n      '.join(g['ui']) + '\n    }\n  };\n\n'
  '  /* Spanish for tag values from the sheet\'s "Tags: …" columns, keyed by the\n'
  '   * lowercase English value. Unlisted tags show in English. */\n'
  '  var TAG_ES = ' + js_dict(g['tags']) + ';\n\n'
  '  /* Spanish for Essay Bank values, keyed by the lowercase English value. */\n'
  '  var ESSAY_ES = ' + js_dict(g['essay']) + ';\n\n'
  '  /* Spanish for filter group headings, keyed by normalised English label\n'
  '   * ("major/career interest"). */\n'
  '  var GROUP_ES = ' + js_dict(g['groups']) + ';')

src = open(JS, encoding='utf-8').read()
new, n = re.subn(r'    es: \{\n.*?\n  var GROUP_ES = (?:\{\}|\{\n.*?\n  \});', lambda m: block, src, flags=re.S)
assert n == 1, 'could not find the Spanish block in ' + JS
open(JS, 'w', encoding='utf-8').write(new)
print('ui', len(g['ui']), 'tags', len(g['tags']), 'essay', len(g['essay']), 'groups', len(g['groups']))
