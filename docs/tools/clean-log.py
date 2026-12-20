#!/usr/bin/env python3
"""Offline úklid JSONL logu; předpony s=text, n=číslo, a=kolekce, o=objekt, b=bool.
2026-12-18 / 1.0.0: náhled, volitelná záloha, ověření otisku a atomický zápis.
2026-12-18 / 1.0.4: potvrzený JSON plán, více úrovní, úplné vyprázdnění.
"""
import argparse
import gzip
import hashlib
import json
import os
from pathlib import Path
import stat
import tempfile

MAX_LINE = 2 * 1024 * 1024

# -------------------------------------------------------------------
def fn_identity(o_stat: os.stat_result) -> tuple:
    """Vrátí identitu, metadata a velikost souboru; vstup stat, výstup tuple."""
    return (o_stat.st_dev, o_stat.st_ino, o_stat.st_size, o_stat.st_mtime_ns, o_stat.st_ctime_ns)


# -------------------------------------------------------------------
def fn_scan(h_source, o_args, h_target=None, h_backup=None) -> tuple:
    """Čte log (binární stream), filtr argparse; volitelně zapisuje zachované a zálohu odstraněných řádků.
    Výstup (sha256, počet fyzických řádků, počet odstraněných); neplatné a dlouhé řádky se zachovávají s výjimkou explicitního --empty.
    """
    o_hash = hashlib.sha256()
    n_total = n_removed = 0
    a_seen = set()
    h_source.seek(0)
    while True:
        s_line = h_source.readline(MAX_LINE + 1)
        if not s_line:
            break
        n_total += 1
        o_hash.update(s_line)
        if o_args.empty:
            # Úplné vyprázdnění zahrnuje i nečitelné/rozpracované řádky,
            # celý originál je při zvolené záloze kopírován po blocích.
            n_removed += 1
            if h_backup is not None:
                h_backup.write(s_line)
            while not s_line.endswith(b'\n'):
                s_line = h_source.readline(MAX_LINE + 1)
                if not s_line:
                    break
                o_hash.update(s_line)
                if h_backup is not None:
                    h_backup.write(s_line)
            continue
        if len(s_line) > MAX_LINE or not s_line.endswith(b'\n'):
            # Celou neúplnou/velkou řádku zachovat bez neomezené alokace.
            if h_target is not None: h_target.write(s_line)
            while not s_line.endswith(b'\n'):
                s_line = h_source.readline(MAX_LINE + 1)
                if not s_line: break
                o_hash.update(s_line)
                if h_target is not None: h_target.write(s_line)
            continue
        b_remove = False
        try:
            o_row = json.loads(s_line)
            if isinstance(o_row, dict) and type(o_row.get('level')) is int:
                b_match = ((o_args.level is None or o_row['level'] == o_args.level)
                           and (o_args.levels is None or o_row['level'] in o_args.levels)
                           and (o_args.app is None or o_row.get('app') == o_args.app)
                           and (o_args.reqid is None or o_row.get('reqId') == o_args.reqid)
                           and (o_args.line is None or n_total == o_args.line))
                if o_args.deduplicate:
                    # Přesné duplicity, první výskyt zůstane; pevná mez paměti.
                    s_digest = hashlib.sha256(s_line).digest()
                    b_remove = b_match and s_digest in a_seen
                    if b_match:
                        a_seen.add(s_digest)
                        if len(a_seen) > 250000:
                            raise RuntimeError('Deduplication limit exceeded; source unchanged.')
                else:
                    b_remove = b_match
        except (ValueError, UnicodeError, RecursionError):
            pass
        if b_remove:
            n_removed += 1
            if h_backup is not None: h_backup.write(s_line)
        elif h_target is not None:
            h_target.write(s_line)
    return o_hash.hexdigest(), n_total, n_removed


# -------------------------------------------------------------------
def fn_load_plan(o_path: Path) -> dict:
    """Načte omezený a striktně ověřený plán z UI; nevykonává zápis.
    Parametr o_path: místní cesta k JSON. Výstup: ověřený slovník.
    Neplatný, neúplný nebo nepotvrzený plán vyvolá ValueError.
    """
    with o_path.open('rb') as h_plan:
        s_raw = h_plan.read(16385)
    if len(s_raw) > 16384:
        raise ValueError('Cleanup plan is too large.')
    o_plan = json.loads(s_raw)
    if not isinstance(o_plan, dict) or set(o_plan) != {'format','version','scope','levels','backup','confirmed'}:
        raise ValueError('Invalid cleanup plan structure.')
    if o_plan['format'] != 'hc-logmanager-cleanup-plan' or type(o_plan['version']) is not int or o_plan['version'] != 1:
        raise ValueError('Unsupported cleanup plan.')
    a_levels = o_plan['levels']
    if (not isinstance(a_levels,list) or len(a_levels) > 5 or
        any(type(n_level) is not int or n_level not in range(5) for n_level in a_levels) or
        len(set(a_levels)) != len(a_levels)):
        raise ValueError('Invalid cleanup levels.')
    if o_plan['scope'] not in ('all','levels') or (o_plan['scope'] == 'all' and a_levels) or (o_plan['scope'] == 'levels' and not a_levels):
        raise ValueError('Invalid cleanup scope.')
    if o_plan['backup'] not in ('create','decline'):
        raise ValueError('Invalid backup choice.')
    o_confirmed = o_plan['confirmed']
    if not isinstance(o_confirmed,dict) or set(o_confirmed) != {'understand','scope','backup'} or not all(b_value is True for b_value in o_confirmed.values()):
        raise ValueError('Explicit cleanup confirmations are required.')
    return o_plan


# -------------------------------------------------------------------
def fn_main() -> None:
    """Parsuje volby správce; bez --apply pouze náhled.
    Zápis povolí po výslovném potvrzení zastavení zapisovačů a shodě SHA.
    """
    o_parser = argparse.ArgumentParser(description='Offline cleanup of Nextcloud JSONL logs. STOP ALL writers before apply.')
    o_parser.add_argument('log', type=Path)
    o_parser.add_argument('--all', action='store_true', help='All valid JSONL records; preserve unreadable lines')
    o_parser.add_argument('--empty', action='store_true', help='Remove the entire file contents, including unreadable records')
    o_parser.add_argument('--plan', type=Path, help='Confirmed cleanup plan downloaded from Hc LogManager settings')
    o_parser.add_argument('--levels', type=int, nargs='+', choices=range(5), help='One or more severity levels')
    o_parser.add_argument('--level', type=int, choices=range(5))
    o_parser.add_argument('--app')
    o_parser.add_argument('--reqid')
    o_parser.add_argument('--line', type=int, help='Exact physical line number (one-based)')
    o_parser.add_argument('--deduplicate', action='store_true', help='Remove exact duplicate lines only')
    o_parser.add_argument('--writers-stopped', action='store_true', help='Operator confirms ALL writers and rotation stopped')
    o_parser.add_argument('--apply', metavar='SHA256', help='Apply only to the previewed input (for --plan, use Apply SHA256)')
    o_backup = o_parser.add_mutually_exclusive_group()
    o_backup.add_argument('--backup', type=Path, help='New .gz file of removed records only; recommended')
    o_backup.add_argument('--no-backup', action='store_true', help='Explicitly decline backup')
    o_args = o_parser.parse_args()
    b_selector = any([o_args.all,o_args.empty,o_args.level is not None,o_args.levels is not None,
                      o_args.app,o_args.reqid,o_args.line,o_args.deduplicate])
    o_plan = None
    if o_args.plan:
        if b_selector:
            o_parser.error('--plan cannot be combined with selectors.')
        try:
            o_plan = fn_load_plan(o_args.plan)
        except (OSError,ValueError,TypeError,RecursionError) as o_error:
            o_parser.error(f'Invalid cleanup plan: {o_error}')
        o_args.empty = o_plan['scope'] == 'all'
        o_args.levels = o_plan['levels'] if o_plan['scope'] == 'levels' else None
        if o_args.apply:
            if o_plan['backup'] == 'create' and not o_args.backup:
                o_parser.error('This plan requires --backup.')
            if o_plan['backup'] == 'decline' and not (o_args.no_backup or o_args.backup):
                o_parser.error('Explicit backup choice required.')
    elif not b_selector:
        o_parser.error('Specify a filter, --deduplicate, --all, --empty, or --plan.')
    if (o_args.all or o_args.empty) and any([o_args.all and o_args.empty,o_args.level is not None,
                                           o_args.levels is not None,o_args.app,o_args.reqid,o_args.line,o_args.deduplicate]):
        o_parser.error('--all and --empty cannot be combined with other selectors.')
    if o_args.level is not None and o_args.levels is not None:
        o_parser.error('--level and --levels cannot be combined.')
    if o_args.levels is not None and len(set(o_args.levels)) != len(o_args.levels):
        o_parser.error('--levels must not contain duplicates.')
    if o_args.line is not None and o_args.line < 1:
        o_parser.error('Line number must be positive.')
    if o_args.apply and (not o_args.writers_stopped or not (o_args.backup or o_args.no_backup)):
        o_parser.error('Apply requires --writers-stopped and --backup or --no-backup. Backups are recommended.')
    if o_args.backup and o_args.backup.suffix != '.gz':
        o_parser.error('Backup filename must end in .gz.')
    if o_args.log.is_symlink() or not o_args.log.is_file():
        o_parser.error('Log must be a regular non-symlink file.')
    n_flags = os.O_RDONLY | os.O_NOFOLLOW
    with os.fdopen(os.open(o_args.log, n_flags), 'rb') as h_source:
        o_initial = os.fstat(h_source.fileno())
        if not stat.S_ISREG(o_initial.st_mode) or o_initial.st_nlink != 1:
            raise RuntimeError('Expected regular file with one hardlink.')
        s_sha, n_total, n_removed = fn_scan(h_source,o_args)
        if fn_identity(os.stat(o_args.log,follow_symlinks=False)) != fn_identity(o_initial):
            raise RuntimeError('Log changed during scan. Stop writers and retry.')
        # U plánu otisk váže nejen originál, ale i potvrzený rozsah a volbu
        # zálohy: jiný plán nesmí využít platný otisk stejného souboru.
        s_apply_sha = s_sha
        if o_plan is not None:
            s_canonical = json.dumps(o_plan,sort_keys=True,separators=(',',':'),ensure_ascii=True)
            s_apply_sha = hashlib.sha256((s_sha + '\n' + s_canonical).encode('ascii')).hexdigest()
        print(f'SHA256: {s_sha}\nLines: {n_total}\nWould remove: {n_removed}',flush=True)
        if o_plan is not None:
            print(f'Apply SHA256: {s_apply_sha}',flush=True)
        if not o_args.apply: return
        if s_apply_sha != o_args.apply: raise RuntimeError('Preview checksum mismatch; source unchanged.')
        if n_removed == 0: return
        if o_args.no_backup: print('WARNING: no backup requested.',flush=True)
        s_temp = None
        try:
            with tempfile.NamedTemporaryFile(dir=o_args.log.parent,prefix='.hc-log-',delete=False) as h_target:
                s_temp = h_target.name
                if o_args.backup:
                    # Exkluzivní vytvoření, oprávnění pouze vlastník.
                    n_fd = os.open(o_args.backup,os.O_WRONLY|os.O_CREAT|os.O_EXCL|os.O_NOFOLLOW,0o600)
                    with os.fdopen(n_fd,'wb') as h_raw:
                        with gzip.GzipFile(fileobj=h_raw,mode='wb') as h_archive:
                            a_result = fn_scan(h_source,o_args,h_target,h_archive)
                        h_raw.flush()
                        os.fsync(h_raw.fileno())
                else:
                    a_result = fn_scan(h_source,o_args,h_target)
                if a_result != (s_sha,n_total,n_removed):
                    raise RuntimeError('Log changed during rewrite; source unchanged.')
                os.fchown(h_target.fileno(),o_initial.st_uid,o_initial.st_gid)
                os.fchmod(h_target.fileno(),stat.S_IMODE(o_initial.st_mode))
                h_target.flush(); os.fsync(h_target.fileno())
            if fn_identity(os.stat(o_args.log,follow_symlinks=False)) != fn_identity(o_initial):
                raise RuntimeError('Log changed before replace; source unchanged.')
            os.replace(s_temp,o_args.log)
            s_temp = None
            n_dir = os.open(o_args.log.parent,os.O_RDONLY|os.O_DIRECTORY)
            try: os.fsync(n_dir)
            finally: os.close(n_dir)
            print(f'Removed: {n_removed}')
        finally:
            if s_temp is not None: os.unlink(s_temp)

if __name__ == '__main__':
    fn_main()
