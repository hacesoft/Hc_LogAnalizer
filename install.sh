#!/bin/sh
# HC_INSTALLER_REV=2026-12-18.1
# Hc LogManager – instalace a bezpečná aktualizace vývojové/NAS kopie.
# Předpony: s řetězec, p cesta, n číslo, b příznak.
# 2026-12-18 / 1.0.1: automatický výběr Dockeru, 18 kroků, záloha kódu,
# kontrolní součty, synchronizace CRON, cílená aktualizace a obnova při chybě.
# 2026-12-18 / 1.0.0: první čistá vývojová instalace.
set -eu
pRoot=$(CDPATH= cd -- "$(dirname -- "$0")" && pwd)
sApp=hc_hclogmanager
pTarget=/var/www/html/custom_apps/$sApp
pLock=/tmp/$sApp-install.lock
pLog=$(mktemp)
pLocal=""; pWebStage=""; pCronStage=""; pWebBackup=""; pCronBackup=""; pProbe=""
sWeb=""; sCron=""; sOldVersion=""; sOldEnabled=""
bLock=0; bTransaction=0; bCommit=0; bWebTouched=0; bCronTouched=0
bWebPresent=0; bCronPresent=0; bShared=0
nStep=0; bStep=0
exec 3>&1 4>&2

# ----------------------------------------------------------------------
# Parametr 1: název kroku; zobrazí průběh, podrobnosti ukládá do logu.
hc_step(){
    nStep=$((nStep+1)); bStep=1
    printf '[%02d/18] %s ..... ' "$nStep" "$1" >&3
    exec 1>>"$pLog"
}

# ----------------------------------------------------------------------
# Uzavře krok; bez parametrů, vrací úspěch a obnoví standardní výstup.
hc_ok(){ exec 1>&3; bStep=0; printf 'OK\n' >&3; }

# ----------------------------------------------------------------------
# Parametry: text chyby. Ukončí instalaci, EXIT trap zajistí úklid.
hc_die(){ echo "CHYBA: $*" >&2; exit 1; }

# ----------------------------------------------------------------------
# Parametry předá OCC webové instance pod www-data; vrací stav příkazu.
hc_occ(){ docker exec -u www-data "$sWeb" php /var/www/html/occ "$@"; }

# ----------------------------------------------------------------------
# Parametr 1: ID aplikace. Ověří aktivaci; pouze čte seznam aplikací.
hc_enabled(){ hc_occ app:list --enabled | grep -Fq -- "- $1:"; }

# ----------------------------------------------------------------------
# Parametry 1,2: verze a požadovaná verze. Vrátí úspěch, pokud první není nižší.
hc_at_least(){ docker exec "$sWeb" php -r 'exit(version_compare($argv[1], $argv[2], ">=") ? 0 : 1);' "$1" "$2"; }

# ----------------------------------------------------------------------
# Parametry 1: kontejner, 2: adresář aplikace. Vrátí verzi ze souboru XML.
hc_version(){ docker exec "$1" sed -n 's:.*<version>\([^<]*\)</version>.*:\1:p' "$2/appinfo/info.xml" | head -n 1; }

# ----------------------------------------------------------------------
# Parametr 1: kontejner. Odmítne duplicitní či neplatný živý strom aplikace.
hc_duplicates(){
    docker exec "$1" sh -c '
        set -eu
        sApp=$1
        pRoot=/var/www/html/custom_apps
        [ -d "$pRoot" ] && [ -w "$pRoot" ] || exit 1
        for pCandidate in /var/www/html/apps/"$sApp" "$pRoot"/*; do
            [ -e "$pCandidate" ] || [ -L "$pCandidate" ] || continue
            sDeclared=""
            if [ -f "$pCandidate/appinfo/info.xml" ]; then
                sDeclared=$(sed -n "s:.*<id>\([^<]*\)</id>.*:\1:p" "$pCandidate/appinfo/info.xml" | head -n 1)
            fi
            if [ "$pCandidate" = "$pRoot/$sApp" ]; then
                [ ! -L "$pCandidate" ] && [ "$sDeclared" = "$sApp" ] || { echo "Neplatny cil: $pCandidate"; exit 1; }
            elif [ "$sDeclared" = "$sApp" ] || [ "$pCandidate" = "/var/www/html/apps/$sApp" ]; then
                echo "Duplicitni kopie: $pCandidate; presunte ji mimo adresare aplikaci."; exit 1
            fi
        done
    ' sh "$sApp"
}

# ----------------------------------------------------------------------
# Parametry: kontejner a cesta. Ověří všechny kontrolní součty runtime.
hc_hash(){ docker exec -i "$1" sh -c 'cd "$1" && sha256sum -c -' sh "$2" < "$pLocal/runtime.sha256"; }

# ----------------------------------------------------------------------
# Parametry: kontejner a staging cesta. Připraví a ověří izolovaný runtime.
hc_stage(){
    docker cp "$pLocal/runtime/." "$1:$2/"
    docker exec "$1" chown -R www-data:www-data "$2"
    hc_hash "$1" "$2"
}

# ----------------------------------------------------------------------
# Parametry: kontejner a cesta. Prověří syntaxi každého PHP souboru.
hc_lint(){
    docker exec "$1" sh -c 'find "$1" -type f -name "*.php" -exec sh -c '"'"'for pFile do php -l "$pFile" || exit 1; done'"'"' sh {} +' sh "$2"
}

# ----------------------------------------------------------------------
# Parametr 1: kontejner. Vrátí jedinečnou soukromou zálohu mimo custom_apps.
# Zkopíruje a porovná původní runtime, nikdy jej zatím neodstraňuje.
hc_backup(){
    docker exec "$1" sh -c '
        set -eu
        pTarget=$1
        pData=$(php -r '"'"'$CONFIG=[]; require "/var/www/html/config/config.php"; echo $CONFIG["datadirectory"] ?? "";'"'"')
        case "$pData" in /*) ;; *) exit 1;; esac
        pData=$(cd "$pData" && pwd -P)
        case "$pData" in /var/www/html/apps|/var/www/html/apps/*|/var/www/html/custom_apps|/var/www/html/custom_apps/*) exit 1;; esac
        umask 077
        pBase="$pData/hc-core-deployment-backups"
        mkdir -p "$pBase"
        pDest=$(mktemp -d "$pBase/hc_hclogmanager.$(date +%Y%m%d%H%M%S).XXXXXX")
        cp -a "$pTarget" "$pDest/runtime"
        diff -qr "$pTarget" "$pDest/runtime" >&2
        printf "%s\n" "$pDest"
    ' sh "$pTarget"
}

# ----------------------------------------------------------------------
# Parametry: kontejner, cesta zálohy a transakční značka. Obnoví starou kopii; prázdná cesta
# znamená čistou instalaci. Volá se jen při zahájené transakci.
hc_restore_tree(){
    docker exec "$1" sh -c '
        set -eu
        pTarget=$1; pBackup=$2; pMarker=$3
        [ -f "$pMarker" ] || exit 0
        if [ -n "$pBackup" ]; then [ -d "$pBackup/runtime" ] || exit 1; fi
        rm -rf -- "$pTarget"
        if [ -n "$pBackup" ]; then
            cp -a "$pBackup/runtime" "$pTarget"
            diff -qr "$pBackup/runtime" "$pTarget"
        fi
    ' sh "$pTarget" "$2" "$3"
}

# ----------------------------------------------------------------------
# Parametr 1: kontejner, 2: staging, 3: předchozí existence, 4: záloha.
# Nahradí pouze přesný adresář aplikace po ověření existence zálohy.
hc_place(){
    docker exec "$1" sh -c '
        set -eu
        pTarget=$1; pStage=$2; bPresent=$3; pBackup=$4
        if [ "$bPresent" -eq 1 ]; then
            [ -d "$pBackup/runtime" ] && [ -d "$pTarget" ] && [ ! -L "$pTarget" ]
            diff -qr "$pBackup/runtime" "$pTarget"
            touch "$pStage.touched"
            rm -rf -- "$pTarget"
        else
            [ ! -e "$pTarget" ] && [ ! -L "$pTarget" ]
            touch "$pStage.touched"
        fi
        mv -T "$pStage" "$pTarget"
    ' sh "$pTarget" "$2" "$3" "$4"
}

# ----------------------------------------------------------------------
# Obnoví webovou PHP cache šetrně, bez restartu celého Nextcloudu.
hc_refresh(){
    if docker exec "$sWeb" sh -c 'command -v apache2ctl >/dev/null 2>&1'; then
        docker exec "$sWeb" apache2ctl -k graceful
    elif docker exec "$sWeb" sh -c 'test -r /proc/1/comm && grep -qi php-fpm /proc/1/comm'; then
        docker exec "$sWeb" kill -USR2 1
    else
        echo "Upozorneni: neznamy webovy runtime; nebylo mozne obnovit webovou PHP cache."
    fi
}

# ----------------------------------------------------------------------
# Vrátí původní stav aktivace a původní installed_version bez globálního
# upgradu. Tato aplikace nemá vlastní DB schéma ani migrace.
hc_restore_config(){
    if [ -n "$sOldVersion" ]; then
        hc_occ config:app:set "$sApp" installed_version --value="$sOldVersion" || return 1
    else
        hc_occ config:app:delete "$sApp" installed_version || return 1
    fi
    if [ -n "$sOldEnabled" ]; then
        hc_occ config:app:set "$sApp" enabled --value="$sOldEnabled" || return 1
    else
        hc_occ config:app:delete "$sApp" enabled || return 1
    fi
}

# ----------------------------------------------------------------------
# EXIT handler: zobrazuje chybu, vrací starý kód a stav při neúspěchu,
# maže pouze vlastní dočasné adresáře; zálohy zůstávají.
hc_finish(){
    nStatus=$?
    trap - EXIT HUP INT TERM
    set +e
    if [ "$nStatus" -ne 0 ]; then
        exec 1>&3 2>&4
        [ "$bStep" -eq 0 ] || printf 'CHYBA\n' >&3
        if [ "$bTransaction" -eq 1 ] && [ "$bCommit" -eq 0 ]; then
            echo "Obnovuji predchozi stav aplikace..." >&2
            hc_occ app:disable "$sApp" >>"$pLog" 2>&1 || true
            bRestored=1
            if [ "$bWebTouched" -eq 1 ]; then hc_restore_tree "$sWeb" "$pWebBackup" "$pWebStage.touched" || bRestored=0; fi
            if [ "$bCronTouched" -eq 1 ]; then hc_restore_tree "$sCron" "$pCronBackup" "$pCronStage.touched" || bRestored=0; fi
            if [ "$bRestored" -eq 1 ]; then hc_restore_config || bRestored=0; fi
            hc_refresh || bRestored=0
            if [ "$bRestored" -eq 1 ]; then echo "Predchozi stav aplikace obnoven." >&2
            else echo "CHYBA obnovy; zkontrolujte zalohy: $pWebBackup $pCronBackup" >&2; fi
        fi
        tail -n 60 "$pLog" >&2
        [ -z "$pWebBackup" ] || echo "Zaloha WEB: $pWebBackup" >&2
        [ -z "$pCronBackup" ] || echo "Zaloha CRON: $pCronBackup" >&2
    fi
    [ -z "$pProbe" ] || docker exec "$sWeb" rm -f -- "$pProbe" >/dev/null 2>&1
    [ -z "$pWebStage" ] || docker exec "$sWeb" rm -rf -- "$pWebStage" "$pWebStage.touched" >/dev/null 2>&1
    [ -z "$pCronStage" ] || docker exec "$sCron" rm -rf -- "$pCronStage" "$pCronStage.touched" >/dev/null 2>&1
    [ -z "$pLocal" ] || rm -rf -- "$pLocal"
    [ "$bLock" -eq 0 ] || rmdir "$pLock"
    rm -f -- "$pLog"
    exit "$nStatus"
}
trap hc_finish EXIT
trap 'exit 129' HUP
trap 'exit 130' INT
trap 'exit 143' TERM
exec 2>>"$pLog"

hc_step "Kontrola opravneni a Dockeru"
[ "$#" -le 1 ] || hc_die "Pouziti: sudo sh install.sh [webovy-kontejner]"
[ "$(id -u)" -eq 0 ] || hc_die "Spustte sudo sh install.sh"
command -v docker >/dev/null && command -v sha256sum >/dev/null || hc_die "Chybi Docker nebo sha256sum"
mkdir "$pLock" || hc_die "Jina instalace probiha: $pLock"
bLock=1
. "$pRoot/scripts/nc-docker.sh"
hc_ok

hc_step "Vyhledani kontejneru Nextcloud"
hc_detect "${1:-}" || hc_die "Nepodarilo se bezpecne urcit instanci Nextcloud"
echo "WEB=$sWeb CRON=${sCron:-samostatny kontejner nenalezen}"
hc_ok

hc_step "Kontrola duplicitnich kopii aplikace"
hc_duplicates "$sWeb" || hc_die "Neplatny nebo duplicitni runtime WEB"
if [ -n "$sCron" ]; then hc_duplicates "$sCron" || hc_die "Neplatny nebo duplicitni runtime CRON"; fi
hc_ok

hc_step "Kontrola kompatibility Nextcloud"
sStatus=$(hc_occ status --output=json)
for sCondition in '"installed"[[:space:]]*:[[:space:]]*true' '"maintenance"[[:space:]]*:[[:space:]]*false' '"needsDbUpgrade"[[:space:]]*:[[:space:]]*false' '"versionstring"[[:space:]]*:[[:space:]]*"35\.'; do
    printf '%s\n' "$sStatus" | grep -Eq "$sCondition" || hc_die "Nextcloud neni pripraven nebo neni verze 35: $sStatus"
done
hc_ok

hc_step "Kontrola zdroju, verze a databaze"
pInfo="$pRoot/src/appinfo/info.xml"
sVersion=$(sed -n 's:.*<version>\([^<]*\)</version>.*:\1:p' "$pInfo" | head -n 1)
grep -Fq "<id>$sApp</id>" "$pInfo" && [ -n "$sVersion" ] || hc_die "Neplatna identita zdroju"
grep -Eq '<nextcloud[^>]*min-version="35"[^>]*max-version="35"' "$pInfo" || hc_die "Nespravna kompatibilita zdroju"
for sItem in appinfo css img js l10n lib templates; do [ -d "$pRoot/src/$sItem" ] || hc_die "Chybi $sItem"; done
for sItem in LICENSE CHANGELOG.md src/js/main.js src/css/style.css src/img/app.svg src/appinfo/hc_shared_app_core.json; do
    [ -f "$pRoot/$sItem" ] && [ ! -L "$pRoot/$sItem" ] || hc_die "Chybi nebo neplatny $sItem"
done
[ -z "$(find "$pRoot/src" ! -type f ! -type d -print)" ] || hc_die "Nepovolene typy souboru ve zdroji"
# Vlastní DB schéma neexistuje; stav nativního appconfig pouze čteme.
sOldVersion=$(hc_occ config:app:get "$sApp" installed_version 2>/dev/null || true)
sOldEnabled=$(hc_occ config:app:get "$sApp" enabled 2>/dev/null || true)
if docker exec "$sWeb" test -d "$pTarget"; then
    bWebPresent=1
    sCodeVersion=$(hc_version "$sWeb" "$pTarget")
    [ -n "$sCodeVersion" ] && hc_at_least "$sVersion" "$sCodeVersion" || hc_die "Downgrade runtime nebo neplatna verze"
fi
[ -z "$sOldVersion" ] || hc_at_least "$sVersion" "$sOldVersion" || hc_die "Downgrade neni povolen"
[ "$bWebPresent" -eq 1 ] || [ -z "$sOldVersion" ] || hc_die "Appconfig existuje bez puvodniho runtime; vyzaduje kontrolu"
hc_ok

hc_step "Overeni HC Shared App Core"
sCoreRequired=$(sed -n 's/.*"requiredVersion"[[:space:]]*:[[:space:]]*"\([^"]*\)".*/\1/p' "$pRoot/src/appinfo/hc_shared_app_core.json" | head -n 1)
sCoreVersion=$(hc_occ config:app:get hc_shared_app_core installed_version)
[ -n "$sCoreRequired" ] && [ -n "$sCoreVersion" ] && hc_at_least "$sCoreVersion" "$sCoreRequired" && hc_enabled hc_shared_app_core || hc_die "Aktivni Core >= $sCoreRequired je nutny"
hc_ok

hc_step "Priprava adresare zaloh a aktualniho stavu"
if [ -n "$sCron" ]; then
    pProbe=$(docker exec "$sWeb" mktemp /var/www/html/custom_apps/.hc-logmanager-probe.XXXXXX)
    if docker exec "$sCron" test -f "$pProbe"; then bShared=1; fi
    docker exec "$sWeb" rm -f -- "$pProbe"; pProbe=""
    if [ "$bShared" -eq 0 ] && docker exec "$sCron" test -d "$pTarget"; then
        bCronPresent=1
        sCronVersion=$(hc_version "$sCron" "$pTarget")
        [ -n "$sCronVersion" ] && hc_at_least "$sVersion" "$sCronVersion" || hc_die "Downgrade CRON runtime"
    fi
fi
echo "Puvodni verze: ${sOldVersion:-nova instalace}; sdileny CRON: $bShared"
hc_ok

hc_step "Priprava izolovane instalacni kopie"
pLocal=$(mktemp -d)
mkdir "$pLocal/runtime"
cp -R "$pRoot/src/." "$pLocal/runtime/"
cp "$pRoot/LICENSE" "$pRoot/CHANGELOG.md" "$pLocal/runtime/"
(cd "$pRoot/src" && find . -type f -exec sha256sum {} +) > "$pLocal/runtime.sha256"
(cd "$pRoot" && sha256sum LICENSE CHANGELOG.md) >> "$pLocal/runtime.sha256"
(cd "$pLocal/runtime" && sha256sum -c "$pLocal/runtime.sha256")
pWebStage=$(docker exec "$sWeb" mktemp -d /tmp/hc_hclogmanager.stage.XXXXXX)
hc_stage "$sWeb" "$pWebStage"
if [ -n "$sCron" ] && [ "$bShared" -eq 0 ]; then
    pCronStage=$(docker exec "$sCron" mktemp -d /tmp/hc_hclogmanager.stage.XXXXXX)
    hc_stage "$sCron" "$pCronStage"
fi
hc_ok

hc_step "Kontrola PHP syntaxe nove kopie"
hc_lint "$sWeb" "$pWebStage"
if [ -n "$pCronStage" ]; then hc_lint "$sCron" "$pCronStage"; fi
hc_ok

hc_step "Zaloha puvodni aplikace"
if [ "$bWebPresent" -eq 1 ]; then pWebBackup=$(hc_backup "$sWeb"); [ -n "$pWebBackup" ]; fi
if [ "$bCronPresent" -eq 1 ]; then pCronBackup=$(hc_backup "$sCron"); [ -n "$pCronBackup" ]; fi
hc_ok

hc_step "Pozastaveni predchozi aplikace"
bTransaction=1
if [ -n "$sOldEnabled" ] && [ "$sOldEnabled" != no ]; then hc_occ app:disable "$sApp"; fi
hc_ok

hc_step "Nahrani aplikace do weboveho kontejneru"
bWebTouched=1
hc_place "$sWeb" "$pWebStage" "$bWebPresent" "$pWebBackup"
hc_hash "$sWeb" "$pTarget"
hc_ok

hc_step "Synchronizace s cron kontejnerem"
if [ -n "$pCronStage" ]; then
    bCronTouched=1
    hc_place "$sCron" "$pCronStage" "$bCronPresent" "$pCronBackup"
fi
if [ -n "$sCron" ]; then hc_hash "$sCron" "$pTarget"; fi
hc_ok

hc_step "Obnoveni PHP cache a kontrola databaze"
hc_refresh
# DB tabulky 1.0.14 vytvoří nativní migrace při aktivaci/aktualizaci; žádné globální opravy ani zásah do logu.
hc_ok

hc_step "Zapnuti aplikace a nativni aktualizace"
hc_occ app:enable "$sApp"
sInstalled=$(hc_occ config:app:get "$sApp" installed_version)
if [ "$sInstalled" != "$sVersion" ]; then
    docker exec -u www-data "$sWeb" php -r 'require "/var/www/html/lib/base.php"; if (!\OC::$server->get(\OCP\App\IAppManager::class)->upgradeApp($argv[1])) { throw new \RuntimeException("Application update failed"); }' "$sApp"
fi
hc_ok

hc_step "Overeni aktivni aplikace a instalovane verze"
[ "$(hc_occ config:app:get "$sApp" installed_version)" = "$sVersion" ] || hc_die "Neshoda installed_version"
hc_enabled "$sApp" || hc_die "Aplikace neni aktivni"
[ "$(hc_version "$sWeb" "$pTarget")" = "$sVersion" ] || hc_die "Neshoda verze runtime"
# Zachovat případné původní skupinové omezení (administrátor nadále povinný).
case "$sOldEnabled" in \[*\]) hc_occ config:app:set "$sApp" enabled --value="$sOldEnabled";; esac
hc_ok

hc_step "Zaverecna kontrola souboru a kontejneru"
hc_hash "$sWeb" "$pTarget"
if [ -n "$sCron" ]; then hc_hash "$sCron" "$pTarget"; fi
sStatus=$(hc_occ status --output=json)
printf '%s\n' "$sStatus" | grep -Eq '"maintenance"[[:space:]]*:[[:space:]]*false'
printf '%s\n' "$sStatus" | grep -Eq '"needsDbUpgrade"[[:space:]]*:[[:space:]]*false'
hc_ok

hc_step "Dokonceni instalace a souhrn"
[ "$nStep" -eq 18 ]
bCommit=1
hc_ok
printf '\nAplikace: Hc LogManager (%s)\nVerze: %s -> %s\nWEB: %s\nCRON: %s\n' "$sApp" "${sOldVersion:-nova instalace}" "$sVersion" "$sWeb" "${sCron:-nenalezen}"
[ -z "$pWebBackup" ] || printf 'Zaloha WEB: %s\n' "$pWebBackup"
[ -z "$pCronBackup" ] || printf 'Zaloha CRON: %s\n' "$pCronBackup"
printf '%s\n' 'Instalace dokoncena. Logy zustaly beze zmen.'
