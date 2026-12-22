"""Vytvoří interní stavební ZIPy pro další zpracování.
Předpony o objekt, s text, a kolekce, b bool; 2026-12-18 / 1.0.0.
2026-12-20 / 1.0.15: oddělení soukromých důkazů a lokálního zdrojového sestavení.
2026-12-22 / 1.1.0: veřejné jazykové souhrny změn v kořeni běhového ZIPu.
"""
from pathlib import Path
from xml.etree import ElementTree as ET
import zipfile


o_root = Path(__file__).resolve().parents[1]
o_meta = ET.parse(o_root/'src/appinfo/info.xml').getroot()
s_app = o_meta.findtext('id')
s_version = o_meta.findtext('version')
# -------------------------------------------------------------------
def is_private(o_rel: Path) -> bool:
    """Rozpozná lokální/soukromé položky, které nesmějí do veřejného ani běhového sestavení.

    :param o_rel: Relativní cesta položky.
    :return: True pro privátní důkazy, tajemství, cache a archivy.
    """
    a_parts = o_rel.parts
    s_name = o_rel.name.lower()
    return (bool(set(a_parts) & {'release','__pycache__','.git','.cache','.pytest_cache','node_modules','secrets','coverage','.app-private'})
            or a_parts[:2] == ('docs','hds')
            or s_name in {'config.php','signature.json'}
            or s_name.startswith(('.env','credentials.'))
            or s_name.endswith(('.log','.key','.pem','.p12','.pfx','.crt','.csr','.sig','.sqlite','.sqlite3','.sql','.sql.gz','.zip','.tar','.tar.gz','.7z')))


o_out = o_root/'release'
o_out.mkdir(exist_ok=True)
o_runtime = o_out/f'{s_app}-{s_version}.zip'
o_source = o_out/f'{s_app}-{s_version}-source.zip'
if o_runtime.exists() or o_source.exists():
    raise RuntimeError('Refusing to overwrite existing build.')
with zipfile.ZipFile(o_runtime,'x',zipfile.ZIP_DEFLATED) as o_zip:
    for o_path in sorted((o_root/'src').rglob('*')):
        if o_path.is_symlink():
            raise RuntimeError(f'Runtime symlink: {o_path}')
        if o_path.is_file():
            o_rel = o_path.relative_to(o_root/'src')
            if is_private(o_rel):
                raise RuntimeError(f'Private or signed content in runtime: {o_rel}')
            o_zip.write(o_path,f'{s_app}/{o_rel.as_posix()}')
    for s_name in ('LICENSE','CHANGELOG.md','CHANGELOG.en.md','CHANGELOG.cs.md'):
        o_zip.write(o_root/s_name,f'{s_app}/{s_name}')
with zipfile.ZipFile(o_source,'x',zipfile.ZIP_DEFLATED) as o_zip:
    for o_path in sorted(o_root.rglob('*')):
        if o_path.is_file():
            o_rel = o_path.relative_to(o_root)
            if is_private(o_rel): continue
            assert not o_path.is_symlink()
            o_zip.write(o_path,f'{s_app}-{s_version}/{o_rel.as_posix()}')
for o_path in (o_runtime,o_source):
    with zipfile.ZipFile(o_path) as o_zip:
        if o_zip.testzip() is not None: raise RuntimeError('Invalid output archive.')
with zipfile.ZipFile(o_runtime) as o_zip:
    for s_name in ('CHANGELOG.md','CHANGELOG.en.md','CHANGELOG.cs.md'):
        if o_zip.read(f'{s_app}/{s_name}') != (o_root/s_name).read_bytes():
            raise RuntimeError(f'Release notes missing or changed: {s_name}')
print('Created internal unsigned build artifacts with localized release notes.')
