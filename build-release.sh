#!/bin/sh
# Předkontrola zdrojů a interní sestavení nepodepsaných ZIPů.
# Předpony s text. 2026-12-18 / 1.0.0: první sestavení.
# 2026-12-18 / 1.0.1: kontrola nového společného Docker helperu.
# 2026-12-20 / 1.0.9: regresní test čištění.
# 2026-12-20 / 1.0.11: regresní test Dashboardu.
# 2026-12-20 / 1.0.15: kontrola veřejné dokumentace.
# 2026-12-21 / 1.0.18: regresní test NTFY.
# 2026-12-21 / 1.0.19: regresní test formátování překladů celé šablony.
set -eu
sRoot=$(CDPATH= cd -- "$(dirname -- "$0")" && pwd)
cd "$sRoot"
python3 scripts/check-project.py
python3 scripts/check-public-docs.py
python3 tests/test-clean.py
find src tests -name '*.php' -type f -exec sh -c 'for sFile do php -l "$sFile" || exit 1; done' sh {} +
php tests/reader.php
php tests/cleanup.php
php tests/dashboard.php
php tests/statistics.php
php tests/background-jobs.php
php tests/notifications.php
php tests/localization.php
node --check src/js/main.js
node tests/background-jobs-ui.cjs
node --check src/js/dashboard.js
sh -n install.sh
sh -n uninstall.sh
sh -n scripts/nc-docker.sh
python3 scripts/build.py
echo "Local checks passed. Signing and publication are separate."
