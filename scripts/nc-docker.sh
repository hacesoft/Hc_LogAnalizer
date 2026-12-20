#!/bin/sh
# HaCeSOFT – vyhledání dvojice kontejnerů stejné instance Nextcloud.
# Předpony: s řetězec, n číslo, b příznak.
# 2026-12-18 / 1.0.1: automatická detekce a odmítnutí nejednoznačné instance.

# ----------------------------------------------------------------------
# Ověří, že parametr 1 je kontejner s OCC. Vrací stav testu; nic nemění.
hc_has_occ(){
    docker exec "$1" test -f /var/www/html/occ >/dev/null 2>&1
}

# ----------------------------------------------------------------------
# Vrátí ID instance kontejneru z parametru 1. Pouze čte konfiguraci.
hc_instance(){
    docker exec "$1" php -r '$CONFIG=[]; require "/var/www/html/config/config.php"; echo $CONFIG["instanceid"] ?? "";'
}

# ----------------------------------------------------------------------
# Parametr 1: nepovinný název webového kontejneru.
# Nastaví sWeb a sCron, při nejednoznačnosti nebo zastaveném párovém cronu selže.
hc_detect(){
    sWeb=${1:-}; sCron=""
    sRunning=$(docker ps --format '{{.Names}}') || return 1
    sAll=$(docker ps -a --format '{{.Names}}') || return 1
    if [ -n "$sWeb" ]; then
        printf '%s\n' "$sRunning" | grep -Fxq "$sWeb" && hc_has_occ "$sWeb" || { echo "Zadany kontejner nema dostupne OCC: $sWeb" >&2; return 1; }
    elif printf '%s\n' "$sRunning" | grep -Fxq nextcloud-app && hc_has_occ nextcloud-app; then
        sWeb=nextcloud-app
    else
        for sCandidate in $(printf '%s\n' "$sRunning" | grep -i nextcloud || true); do
            case "$sCandidate" in *[Cc][Rr][Oo][Nn]*) continue;; esac
            hc_has_occ "$sCandidate" || continue
            [ -z "$sWeb" ] || { echo "Vice webovych instanci; zadejte nazev kontejneru." >&2; return 1; }
            sWeb=$sCandidate
        done
    fi
    [ -n "$sWeb" ] || { echo "Nextcloud webovy kontejner nenalezen." >&2; return 1; }
    case "$sWeb" in *[Cc][Rr][Oo][Nn]*) echo "Nelze instalovat do CRON jako weboveho kontejneru." >&2; return 1;; esac
    sInstance=$(hc_instance "$sWeb") || return 1
    [ -n "$sInstance" ] || { echo "Nelze overit ID instance Nextcloud." >&2; return 1; }
    # Známá dvojice nebo stejný prefix Compose; zastavený cron nelze synchronizovat.
    sExpected=""
    case "$sWeb" in *-app) sExpected=${sWeb%-app}-cron;; *_app) sExpected=${sWeb%_app}_cron;; esac
    if [ -n "$sExpected" ] && printf '%s\n' "$sAll" | grep -Fxq "$sExpected"; then
        printf '%s\n' "$sRunning" | grep -Fxq "$sExpected" || { echo "Spustte nejprve cron kontejner: $sExpected" >&2; return 1; }
        hc_has_occ "$sExpected" || return 1
        [ "$(hc_instance "$sExpected")" = "$sInstance" ] || { echo "Web a cron patri ruznym instancim." >&2; return 1; }
        sCron=$sExpected
    else
        for sCandidate in $(printf '%s\n' "$sRunning" | grep -Ei 'nextcloud.*cron|cron.*nextcloud' || true); do
            hc_has_occ "$sCandidate" || continue
            [ "$(hc_instance "$sCandidate")" = "$sInstance" ] || continue
            [ -z "$sCron" ] || { echo "Vice cron kontejneru stejne instance." >&2; return 1; }
            sCron=$sCandidate
        done
    fi
}
