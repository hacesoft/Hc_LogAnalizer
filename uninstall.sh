#!/bin/sh
# Hc LogManager – bezpečné deaktivování, bez odstranění dat a souborů.
# Předpony: p cesta, s řetězec.
# 2026-12-18 / 1.0.1: shodná automatická detekce Dockeru jako install.sh.
# 2026-12-18 / 1.0.0: deaktivace bez mazání.
set -eu
pRoot=$(CDPATH= cd -- "$(dirname -- "$0")" && pwd)
[ "$#" -le 1 ] || { echo "Pouziti: sudo sh uninstall.sh [webovy-kontejner]" >&2; exit 1; }
[ "$(id -u)" -eq 0 ] || { echo "Spustte sudo sh uninstall.sh" >&2; exit 1; }
. "$pRoot/scripts/nc-docker.sh"
hc_detect "${1:-}"
docker exec -u www-data "$sWeb" php /var/www/html/occ app:disable hc_hclogmanager
echo "Aplikace deaktivovana. Soubory a logy zustaly beze zmen."
