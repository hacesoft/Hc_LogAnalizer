"""Kontrola veřejné dokumentace a metadat (lokální, bez sítě).
Předpony: o objekt/cesta, s text, a kolekce, n číslo.
2026-12-20 / 1.0.15: párové návody, odkazy, changelog, metadata a API.
"""
from pathlib import Path
import re
from urllib.parse import unquote, urlsplit
from xml.etree import ElementTree as ET

o_root = Path(__file__).resolve().parents[1]
o_meta = ET.parse(o_root / 'src/appinfo/info.xml').getroot()
s_repo = 'https://github.com/hacesoft/Hc_LogAnalizer'
s_version = o_meta.findtext('version')
a_pairs = (
    ('01_INSTALLATION.md', '01_INSTALACE.md'),
    ('02_CORE.md', '02_CORE.md'),
    ('USER_GUIDE.md', 'UZIVATELSKA_PRIRUCKA.md'),
    ('STATISTICS.md', 'STATISTIKY.md'),
    ('NTFY.md', 'NTFY.md'),
    ('03_DATA.md', '03_DATA.md'),
    ('API.md', 'API.md'),
    ('DEVELOPMENT.md', 'VYVOJ_A_VYDANI.md'),
    ('APPSTORE_SCREENSHOTS.md', 'OBRAZKY_APPSTORE.md'),
)
for s_en, s_cs in a_pairs:
    for s_rel in (f'docs/en/{s_en}', f'docs/cz/{s_cs}'):
        assert (o_root / s_rel).is_file() and (o_root / s_rel).stat().st_size > 100, s_rel
    assert f'../cz/{s_cs}' in (o_root / 'docs/en' / s_en).read_text(encoding='utf-8')
    assert f'../en/{s_en}' in (o_root / 'docs/cz' / s_cs).read_text(encoding='utf-8')

assert o_meta.findtext('website') == s_repo
assert o_meta.findtext('repository') == s_repo
assert o_meta.findtext('bugs') == s_repo + '/issues'
assert o_meta.findtext('licence') == 'AGPL-3.0-or-later'
assert 'GNU AFFERO GENERAL PUBLIC LICENSE' in (o_root / 'LICENSE').read_text(encoding='utf-8')
assert (o_root / 'CHANGELOG.md').read_bytes() == (o_root / 'CHANGELOG.en.md').read_bytes()
for s_rel in ('CHANGELOG.md', 'CHANGELOG.en.md', 'CHANGELOG.cs.md'):
    assert re.search(r'^## ' + re.escape(s_version) + r'\s+—', (o_root / s_rel).read_text(encoding='utf-8'), re.M), s_rel
for s_tag, s_file in (('user', 'USER_GUIDE.md'), ('admin', '01_INSTALLATION.md'), ('developer', 'DEVELOPMENT.md')):
    assert o_meta.findtext('documentation/' + s_tag) == s_repo + '/blob/main/docs/en/' + s_file
    assert (o_root / 'docs/en' / s_file).is_file()

a_docs = [o_root / s for s in ('README.md', 'README_CZ.md', 'CHANGELOG.md', 'CHANGELOG.en.md', 'CHANGELOG.cs.md', 'docs/CLEANUP.md')]
a_docs += sorted((o_root / 'docs/en').glob('*.md')) + sorted((o_root / 'docs/cz').glob('*.md'))
n_links = 0
for o_doc in a_docs:
    s_text = o_doc.read_text(encoding='utf-8')
    assert s_text.strip(), o_doc
    # Link destinations from the Markdown authored in this project, not code-block paths.
    for s_link in re.findall(r'!?\[[^\]\n]+\]\(([^\s()]+)\)', s_text):
        o_url = urlsplit(s_link)
        if o_url.scheme or not o_url.path:
            if o_url.scheme:
                assert o_url.scheme == 'https' and o_url.hostname, (o_doc, s_link)
            continue
        o_target = (o_doc.parent / unquote(o_url.path)).resolve()
        assert o_target.is_relative_to(o_root) and o_target.exists(), (o_doc, s_link)
        n_links += 1

s_routes = (o_root / 'src/appinfo/routes.php').read_text(encoding='utf-8')
for s_path, s_verb in re.findall(r"'url'\s*=>\s*'(/api/[^']+)'\s*,\s*'verb'\s*=>\s*'([^']+)'", s_routes):
    for s_rel in ('docs/en/API.md', 'docs/cz/API.md'):
        assert f'{s_verb} `{s_path}`' in (o_root / s_rel).read_text(encoding='utf-8'), (s_rel, s_path, s_verb)

for s_readme in ('README.md', 'README_CZ.md'):
    s_readme_text = (o_root / s_readme).read_text(encoding='utf-8')
    for o_shot in o_meta.findall('screenshot'):
        s_shot = (o_shot.text or '').strip()
        assert urlsplit(s_shot).scheme == 'https' and urlsplit(s_shot).hostname
        assert s_shot in s_readme_text
print(f'PASS: {len(a_docs)} public documents, {n_links} local links, paired guides, project metadata, changelog and API routes')
