"""Kontrola veřejné dokumentace a metadat (lokální, bez sítě).
Předpony: o objekt/cesta, s text, a kolekce, n číslo.
2026-12-20 / 1.0.15: párové návody, odkazy, changelog, metadata a API.
2026-12-21 / 1.0.21: kontrola proti soukromým údajům a neveřejným vydavatelským postupům.
2026-12-22 / 1.1.0: kontrola neprázdného souhrnu aktuální verze pro katalog aplikací.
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
    s_changelog = (o_root / s_rel).read_text(encoding='utf-8')
    o_release = re.search(r'^## ' + re.escape(s_version) + r'(?=\s|$)[^\n]*\n(.*?)(?=^## |\Z)',
                          s_changelog, re.M | re.S)
    assert o_release and re.search(r'^[-*]\s+\S', o_release.group(1), re.M), (s_rel, s_version)
    assert re.findall(r'^## (\d+\.\d+\.\d+)', s_changelog, re.M)[0] == s_version, s_rel
for s_tag, s_file in (('user', 'USER_GUIDE.md'), ('admin', '01_INSTALLATION.md'), ('developer', 'DEVELOPMENT.md')):
    assert o_meta.findtext('documentation/' + s_tag) == s_repo + '/blob/main/docs/en/' + s_file
    assert (o_root / 'docs/en' / s_file).is_file()

# Kontrola pokrývá veškeré dokumenty v kořeni a docs, včetně nových návodů.
a_docs = sorted(o_root.glob('*.md')) + sorted((o_root / 'docs').rglob('*.md'))
a_private_paths = (
    'docs/hds', '.app-private', 'HDS_CERTIFICATE.json', 'HDS_AUDIT_REPORT_CZ.md',
    'SOURCE_MANIFEST.sha256', 'EVIDENCE_MANIFEST.sha256',
)
for s_rel in a_private_paths:
    if (o_root / s_rel).exists():
        raise RuntimeError(f'Non-public material found in source checkout: {s_rel}')

# Vzory neobsahují skutečné identifikátory ani hodnoty tajemství.
# Neodhalí všechny myslitelné osobní údaje; ruční kontrola obsahu má stále smysl.
a_privacy_rules = (
    ('internal audit or workflow', r'\b(?:HDS|CP21|Publisher|RAW-SOURCE|full-source\.zip)\b'),
    ('release-author instructions', r'\b(?:integrity:sign-app|code_signing|release_process|signing\s+(?:private\s+)?keys?|private\s+(?:signing\s+)?keys?|certificate\s+(?:request|issuance)|podpisov\w*\s+(?:soukrom\w*\s+)?klíč\w*|soukrom\w*\s+(?:podpisov\w*\s+)?klíč\w*|žádost\w*\s+o\s+(?:podpis|certifikát))\b'),
    ('private machine path', r'/volume\d+/|/(?:var/)?(?:services/)?homes?/[\w.-]+/|/(?:workspace|mnt|Users)/[\w.-]+/|[A-Za-z]:\\Users\\'),
    ('private network address', r'\b(?:10\.\d{1,3}\.\d{1,3}\.\d{1,3}|192\.168\.\d{1,3}\.\d{1,3}|172\.(?:1[6-9]|2\d|3[01])\.\d{1,3}\.\d{1,3})\b'),
    ('potential secret', r'-----BEGIN (?:[A-Z]+ )*PRIVATE KEY-----|\btk_[A-Za-z0-9_-]{20,}|\bgh[pousr]_[A-Za-z0-9_]{20,}|https?://[^/\s]+:[^/\s]+@'),
)
for o_doc in a_docs + [o_root / 'src/appinfo/info.xml']:
    s_text = o_doc.read_text(encoding='utf-8')
    for s_label, s_pattern in a_privacy_rules:
        o_match = re.search(s_pattern, s_text, re.IGNORECASE)
        if o_match:
            n_line = s_text.count('\n', 0, o_match.start()) + 1
            raise RuntimeError(f'{o_doc.relative_to(o_root)}:{n_line}: {s_label}')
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
print(f'PASS: {len(a_docs)} public documents, {n_links} local links, paired guides, project metadata, changelog, API routes and privacy patterns')
