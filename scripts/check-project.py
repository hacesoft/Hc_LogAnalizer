"""Ověření identity, katalogů a statických souborů. Předpony o objekt, s text, a kolekce. 2026-12-18 / 1.0.0: první kontrola. 2026-12-18 / 1.0.1: nová verze. 2026-12-18 / 1.0.2: předvolby a menu. 2026-12-18 / 1.0.3: počty úrovní. 2026-12-18 / 1.0.4: záložky nastavení a plán čištění. 2026-12-18 / 1.0.6: časové filtry. 2026-12-20 / 1.0.9: ověření nové verze. 2026-12-20 / 1.0.10: kontrola verze a lokalizace bilance. 2026-12-20 / 1.0.11: Dashboard assety a překlady. 2026-12-20 / 1.0.12: kontrola nové verze. 2026-12-20 / 1.0.13: kontrola nové verze. 2026-12-20 / 1.0.14: kontrola nové verze. 2026-12-20 / 1.0.15: metadata, veřejná dokumentace a vydávací kontrola. 2026-12-20 / 1.0.16: externí ukázka. 2026-12-20 / 1.0.17: kompaktní mazání. 2026-12-21 / 1.0.19: kontrola nové verze. 2026-12-21 / 1.0.20: kontrola nové verze. 2026-12-21 / 1.0.21: kontrola nové verze. 2026-12-21 / 1.0.22: kontrola nové verze. 2026-12-21 / 1.0.23: kontrola nové verze. 2026-12-22 / 1.0.24: kontrola nové verze. 2026-12-22 / 1.1.0: kontrola nové verze a souhrnu změn. 2026-12-23 / 1.2.2: kontrola nové verze."""
from pathlib import Path
import json
import re
from xml.etree import ElementTree as ET

o_root = Path(__file__).resolve().parents[1]
o_src = o_root / 'src'
o_info = ET.parse(o_src/'appinfo/info.xml').getroot()
assert o_info.findtext('id') == 'hc_hclogmanager'
assert o_info.findtext('version') == '1.2.2'
a_langs = 'en cs de es fr it nl pl pt sk uk'.split()
for s_tag in ('name','summary','description'):
    assert {o_node.get('lang','en') for o_node in o_info.findall(s_tag)} == set(a_langs)
a_keys = set(json.loads((o_src/'l10n/en.json').read_text())['translations'])
for s_lang in a_langs:
    o_data = json.loads((o_src/'l10n'/f'{s_lang}.json').read_text())
    assert set(o_data['translations']) == a_keys and all(o_data['translations'].values())
    s_js = (o_src/'l10n'/f'{s_lang}.js').read_text()
    a_parts = re.fullmatch(r'OC\.L10N\.register\("hc_hclogmanager", (.*), ("[^"]*")\);\s*',s_js,re.S)
    assert a_parts and json.loads(a_parts[1]) == o_data['translations'] and json.loads(a_parts[2]) == o_data['pluralForm']
s_sources = (o_src/'templates/main.php').read_text() + (o_src/'js/main.js').read_text() + (o_src/'js/dashboard.js').read_text()
assert set(re.findall(r"(?:fnT|->t)\('([^']+)'\)",s_sources)) <= a_keys
for s_path in ('js/main.js','js/dashboard.js','css/dashboard.css','css/style.css','img/app.svg','appinfo/routes.php','appinfo/hc_shared_app_core.json'):
    assert (o_src/s_path).is_file()
ET.parse(o_src/'img/app.svg')
print('PASS: metadata, 11 consistent translation catalogs, SVG, static assets')
