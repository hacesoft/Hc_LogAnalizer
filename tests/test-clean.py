"""Regrese offline čištění. Předpony s text, o objekt, a seznam, b bool.
2026-12-18 / 1.0.0: první testy.
2026-12-18 / 1.0.4: potvrzení plánu, vícenásobné úrovně, plné vyprázdnění.
"""
import gzip
import hashlib
import json
from pathlib import Path
import subprocess
import sys
import tempfile

o_script = Path(__file__).resolve().parents[1] / 'docs/tools/clean-log.py'
with tempfile.TemporaryDirectory() as s_temp:
    o_path = Path(s_temp) / 'log'
    o_backup = Path(s_temp) / 'removed.gz'
    s_first = b'{"app":"hc_test","level":3,"reqId":"one"}\n'
    s_second = b'{"app":"other","level":3}\n'
    s_invalid = b'broken\n'
    s_original = s_first + s_second + s_first + s_invalid
    o_path.write_bytes(s_original)
    a_base = [sys.executable,str(o_script),str(o_path),'--app','hc_test','--level','3']
    o_preview = subprocess.run(a_base,capture_output=True,check=True)
    assert b'Would remove: 2' in o_preview.stdout
    assert o_path.read_bytes() == s_original
    s_sha = hashlib.sha256(s_original).hexdigest()
    o_fail = subprocess.run(a_base+['--apply',s_sha,'--no-backup'],capture_output=True)
    assert o_fail.returncode != 0 and o_path.read_bytes()==s_original
    o_fail = subprocess.run(a_base+['--apply','0'*64,'--writers-stopped','--no-backup'],capture_output=True)
    assert o_fail.returncode != 0 and o_path.read_bytes()==s_original
    subprocess.run(a_base+['--apply',s_sha,'--writers-stopped','--backup',str(o_backup)],check=True)
    assert o_path.read_bytes()==s_second+s_invalid
    assert gzip.decompress(o_backup.read_bytes())==s_first+s_first
    o_path.write_bytes(s_original)
    subprocess.run([sys.executable,str(o_script),str(o_path),'--deduplicate','--apply',s_sha,'--writers-stopped','--no-backup'],check=True)
    assert o_path.read_bytes()==s_first+s_second+s_invalid
    # Více skupin, záměrně zahrnuté nečitelné řádky zůstanou zachovány.
    o_plan_path = Path(s_temp) / 'plan.json'
    o_plan = {'format':'hc-logmanager-cleanup-plan','version':1,'scope':'levels','levels':[1,3],
              'backup':'create','confirmed':{'understand':True,'scope':True,'backup':True}}
    s_info = b'{"app":"other","level":1}\n'
    s_warning = b'{"app":"other","level":2}\n'
    s_source = s_first+s_info+s_warning+s_invalid
    o_path.write_bytes(s_source)
    o_plan_path.write_text(json.dumps(o_plan))
    a_plan = [sys.executable,str(o_script),str(o_path),'--plan',str(o_plan_path)]
    o_preview = subprocess.run(a_plan,capture_output=True,check=True)
    assert b'Would remove: 2' in o_preview.stdout and o_path.read_bytes()==s_source
    s_token = next(s_line.split()[-1].decode() for s_line in o_preview.stdout.splitlines() if s_line.startswith(b'Apply SHA256:'))
    o_fail = subprocess.run(a_plan+['--apply',s_token,'--writers-stopped','--no-backup'],capture_output=True)
    assert o_fail.returncode != 0 and o_path.read_bytes()==s_source
    o_fail = subprocess.run(a_plan+['--apply',s_token,'--backup',str(Path(s_temp)/'fail.gz')],capture_output=True)
    assert o_fail.returncode != 0 and o_path.read_bytes()==s_source
    # Tentýž log, změněný rozsah: potvrzení původního náhledu musí být neplatné.
    o_plan['levels'] = [2]
    o_plan_path.write_text(json.dumps(o_plan))
    o_fail = subprocess.run(a_plan+['--apply',s_token,'--writers-stopped','--backup',str(Path(s_temp)/'fail.gz')],capture_output=True)
    assert o_fail.returncode != 0 and o_path.read_bytes()==s_source
    o_plan['levels'] = [1,3]
    o_plan['confirmed']['backup'] = False
    o_plan_path.write_text(json.dumps(o_plan))
    assert subprocess.run(a_plan,capture_output=True).returncode != 0
    o_plan['confirmed']['backup'] = True
    o_plan_path.write_text(json.dumps(o_plan))
    o_groups_backup = Path(s_temp)/'groups.gz'
    subprocess.run(a_plan+['--apply',s_token,'--writers-stopped','--backup',str(o_groups_backup)],check=True)
    assert o_path.read_bytes()==s_warning+s_invalid
    assert gzip.decompress(o_groups_backup.read_bytes())==s_first+s_info
    # Úplné vyprázdnění zahrnuje i velmi dlouhý neukončený záznam.
    s_full = s_source+b'x'*(3*1024*1024)
    o_path.write_bytes(s_full)
    o_plan['scope'] = 'all'
    o_plan['levels'] = []
    o_plan_path.write_text(json.dumps(o_plan))
    o_preview = subprocess.run(a_plan,capture_output=True,check=True)
    assert b'Would remove: 5' in o_preview.stdout
    s_token = next(s_line.split()[-1].decode() for s_line in o_preview.stdout.splitlines() if s_line.startswith(b'Apply SHA256:'))
    o_full_backup = Path(s_temp)/'full.gz'
    subprocess.run(a_plan+['--apply',s_token,'--writers-stopped','--backup',str(o_full_backup)],check=True)
    assert o_path.read_bytes()==b''
    assert gzip.decompress(o_full_backup.read_bytes())==s_full
print('PASS: preview, write guard, stale hash, selective backup, optional backup, duplicate handling, plan confirmations, scope-bound digest, selected levels, full clear')
