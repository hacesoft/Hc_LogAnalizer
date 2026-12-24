/**
 * Správcovský prohlížeč, filtrování a export bez vkládání logů jako HTML.
 * Předpony: h DOM, o objekt, a pole, s řetězec, n číslo, b bool, fn funkce.
 * 2026-12-18 / 1.0.0: první verze.
 * 2026-12-18 / 1.0.2: výsuvné menu, osobní předvolby, barvy a hledání i ve starších blocích.
 * 2026-12-18 / 1.0.3: samostatná karta nastavení, přehled logu a čistý stav po změně filtru.
 * 2026-12-18 / 1.0.4: čtyři záložky nastavení, celkový počet a potvrzený offline plán čištění.
 * 2026-12-18 / 1.0.5: rychlé kalendářní a klouzavé časové filtry.
 
 * 2026-12-18 / 1.0.6: počty podle filtrů a rozšířené časové předvolby.
 * 2026-12-20 / 1.0.9: volba označených a filtrovaných záznamů pro mazání.
 * 2026-12-20 / 1.0.10: bilance označených záznamů na stránce a v aktivním filtru.
 * 2026-12-20 / 1.0.14: trvalé denní statistiky, poznámky, politika záloh.
 * 2026-12-20 / 1.0.13: kontextové akce nad označenými záznamy.
 * 2026-12-20 / 1.0.17: zobrazení voleb úrovní pouze u příslušného rozsahu mazání.
 * 2026-12-21 / 1.0.18: vlastní karta, ukládání a test NTFY.
 * 2026-12-21 / 1.0.19: srozumitelná chyba při neplatné JSON odpovědi.
 * 2026-12-21 / 1.0.20: osobní maska zobrazení času s místním pásmem nebo UTC.
 * 2026-12-21 / 1.0.21: neutrální ilustrační čas pro náhled formátu.
 * 2026-12-21 / 1.0.22: související aplikace, společný filtr chyb a přímý odkaz.
 * 2026-12-21 / 1.0.23: globální plánovaná údržba.
 * 2026-12-22 / 1.0.24: sdílený formulář nezávislých notifikačních kanálů.
 * 2026-12-23 / 1.2.0: nastavení externího logování.
 * 2026-12-23 / 1.2.1: správcovský přehled cronu.
 * 2026-12-23 / 1.2.2: celoplošný přehled a nastavitelné šířky sloupců. */
// -------------------------------------------------------------------
/** Spustí aplikaci po načtení DOM. @returns {void} */
function fnStartLogManager() {
    'use strict';
    const sApp = 'hc_hclogmanager';
    const hRoot = document.getElementById('hc-logmanager');
    if (!hRoot) return;
    const oCore = window.HcSharedAppCore;
    const fnT = sText => window.t ? window.t(sApp, sText) : sText;
    const fnEl = sId => document.getElementById('hc-log-' + sId);
    const aLevels = ['Debug','Info','Warning','Error','Fatal'];
    const oDefaults = Object.freeze({levelsMask:31,colorRows:true,showCounts:true,timeFormat:'DD.MM.YYYY HH:mm:ss',timeZone:'local',color0:'#dcefd7',color1:'#d6eaf5',color2:'#fff3d4',color3:'#f4d7d9',color4:'#d9c2e9'});
    let oSettings = {...oDefaults}, oSettingsClient = null, bSaving = false;
    let aRows = [], aRelatedApps = [], aRecordIds = [], aHistory = [], sCursor = '', sNext = '', oActive = null, bBusy = false;
    let oCountRequest = null, aLogCounts = null, aActiveCounts = null;
    let oAbout = null;
    const oPeriodLabels = Object.freeze({today:'Today',yesterday:'Yesterday','1h':'Last 1 hour','2h':'Last 2 hours','24h':'Last 24 hours','7d':'Last 7 days','30d':'Last 30 days',all:'All time'});
    let sPeriod = 'all';
    let oCleanupPolicy = {backup:true,limit:5};
    let bStatBusy = false, sNoteDay = '', bPolicyBusy = false;
    const aSettingsTabs = ['display','export','cleanup','maintenance','notifications','native-notifications','external-logging','about'];
    let aMaintenancePlans = [], nMaintenanceLimit = 20, bMaintenanceLoaded = false, bMaintenanceBusy = false, oMaintenanceEdit = null;
    const oMaintenanceActions = Object.freeze({backup:'Backup only',delete:'Delete only',backup_delete:'Backup then delete'});
    const aMaintenanceDays = ['Monday','Tuesday','Wednesday','Thursday','Friday','Saturday','Sunday'];
    const oNotificationForms = {};
    const oSelected = new Set();
    const oApps = new Set(['PHP','core','cron','index','no app in context','updater']);

    // -------------------------------------------------------------------
    /** Zobrazí text stavu. @param {string} sText Zpráva. @returns {void} */
    function fnStatus(sText) {
        fnEl('status-text').textContent = sText;
    }


    // -------------------------------------------------------------------
    /**
     * Vypočte přesný interval podle místního času prohlížeče.
     * Kalendářní dny respektují přechod letního času; 24 h / 7 / 30 dní
     * jsou pevné délky, nikoli zaokrouhlení na kalendářní dny.
     * @param {string} sChoice Identifikátor předvolby.
     * @param {Date} oNow Okamžik potvrzení filtru.
     * @returns {{since: number|null, until: number|null}} Hranice v Unix sekundách.
     */
    function fnPeriodRange(sChoice,oNow=new Date()) {
        if (sChoice === 'today' || sChoice === 'yesterday') {
            const nOffset = sChoice === 'yesterday' ? -1 : 0;
            const oStart = new Date(oNow.getFullYear(),oNow.getMonth(),oNow.getDate()+nOffset);
            const oEnd = new Date(oNow.getFullYear(),oNow.getMonth(),oNow.getDate()+nOffset+1);
            return {since:Math.floor(oStart.getTime()/1000),until:Math.floor(oEnd.getTime()/1000)};
        }
        const nHours = {'1h':1,'2h':2,'24h':24,'7d':168,'30d':720}[sChoice];
        if (nHours) {
            const nNow = Math.ceil(oNow.getTime()/1000);
            return {since:nNow-nHours*3600,until:nNow};
        }
        return {since:null,until:null};
    }


    // -------------------------------------------------------------------
    /** Přečte filtry, časové hranice zmrazí pro stránkování a export. @returns {object} Aktuální hodnoty formuláře. */
    function fnFilters() {
        const sFrom = fnEl('from').value;
        const sTo = fnEl('to').value;
        if (sFrom || sTo) sPeriod = 'custom';
        else if (sPeriod === 'custom') sPeriod = 'all';
        const sLevel = fnEl('level').value;
        return {query:fnEl('query').value.trim(),app:fnEl('app').value.trim(),level:sLevel,
            levels:sLevel === 'errors' ? [3,4] : fnVisibleLevels(),from:sFrom,to:sTo,hc:fnEl('hc').checked,
            period:sPeriod,...fnPeriodRange(sPeriod)};
    }


    // -------------------------------------------------------------------
    /**
     * Aktualizuje zvýraznění a dostupnost rychlých časových tlačítek.
     * @returns {void}
     */
    function fnPeriodControls() {
        for (const sChoice of Object.keys(oPeriodLabels)) {
            const hButton = fnEl('period-'+sChoice);
            hButton.disabled = bBusy || bSaving;
            hButton.setAttribute('aria-pressed',String(sPeriod === sChoice));
        }
    }


    // -------------------------------------------------------------------
    /**
     * Aplikuje vybranou časovou předvolbu bez dalšího potvrzení.
     * Ostatní filtry z formuláře ponechá, ruční data vyprázdní.
     * @param {string} sChoice Identifikátor předvolby.
     * @returns {void}
     */
    function fnSelectPeriod(sChoice) {
        if (bBusy || bSaving || !Object.hasOwn(oPeriodLabels,sChoice)) return;
        sPeriod = sChoice;
        fnEl('from').value = '';
        fnEl('to').value = '';
        fnPeriodControls();
        fnMenu(false);
        fnLoad();
    }


    // -------------------------------------------------------------------
    /** Ruční výběr od/do zruší rychlou předvolbu; aplikuje jej běžné tlačítko Použít. @returns {void} */
    function fnManualPeriod() {
        sPeriod = fnEl('from').value || fnEl('to').value ? 'custom' : 'all';
        fnPeriodControls();
    }


    // -------------------------------------------------------------------
    /** Vrátí seznam povolených úrovní z uložené masky. @returns {number[]} Úrovně. */
    function fnVisibleLevels() {
        return aLevels.map((sLevel,nLevel)=>nLevel).filter(nLevel=>(oSettings.levelsMask & (1 << nLevel)) !== 0);
    }


    // -------------------------------------------------------------------
    /** Otevře nebo zavře levé menu. @param {boolean} bOpen Viditelnost. @param {boolean} bFocus Obnovit fokus. @returns {void} */
    function fnMenu(bOpen,bFocus=true) {
        fnEl('menu').hidden = !bOpen;
        fnEl('backdrop').hidden = !bOpen;
        const hToggle = fnEl('menu-toggle');
        hToggle.setAttribute('aria-expanded',String(bOpen));
        hToggle.textContent = bOpen ? '‹' : '›';
        const sLabel = fnT(bOpen ? 'Close menu' : 'Menu');
        hToggle.setAttribute('aria-label',sLabel);
        hToggle.title = sLabel;
        hRoot.querySelector('.hc-log-main').inert = bOpen;
        if (bFocus && !bOpen) hToggle.focus();
        if (bFocus && bOpen) fnEl('menu-close').focus();
    }


    // -------------------------------------------------------------------
    /** Promítne předvolby do formuláře a nabídky filtrů. @returns {void} */
    function fnSettingsControls() {
        const aVisible = fnVisibleLevels();
        for (let nLevel=0;nLevel<5;nLevel++) {
            fnEl('show-'+nLevel).checked = aVisible.includes(nLevel);
            fnEl('color-'+nLevel).value = oSettings['color'+nLevel];
            fnEl('hex-'+nLevel).value = oSettings['color'+nLevel];
            fnPreviewColor(nLevel,false);
        }
        fnEl('color-rows').checked = oSettings.colorRows;
        fnEl('show-counts').checked = oSettings.showCounts;
        fnEl('time-format').value = oSettings.timeFormat;
        fnEl('time-zone').value = oSettings.timeZone;
        fnPreviewTime();
        for (const hOption of fnEl('level').options) {
            hOption.disabled = hOption.value !== '' && hOption.value !== 'errors' && !aVisible.includes(Number(hOption.value));
        }
        if (fnEl('level').value !== '' && fnEl('level').value !== 'errors' && !aVisible.includes(Number(fnEl('level').value))) fnEl('level').value = '';
    }


    // -------------------------------------------------------------------
    /** Ověří serverovou odpověď před použitím barev a formátu času. @param {object} oValues Hodnoty. @returns {object} Bezpečné předvolby. */
    function fnNormalizeSettings(oValues) {
        const oResult = {...oDefaults};
        if (Number.isInteger(oValues?.levelsMask) && oValues.levelsMask >= 1 && oValues.levelsMask <= 31) oResult.levelsMask = oValues.levelsMask;
        if (typeof oValues?.colorRows === 'boolean') oResult.colorRows = oValues.colorRows;
        if (typeof oValues?.showCounts === 'boolean') oResult.showCounts = oValues.showCounts;
        if (fnValidTimeFormat(oValues?.timeFormat)) oResult.timeFormat = oValues.timeFormat;
        if (['local','utc'].includes(oValues?.timeZone)) oResult.timeZone = oValues.timeZone;
        for (let nLevel=0;nLevel<5;nLevel++) {
            const sKey = 'color'+nLevel;
            if (typeof oValues?.[sKey] === 'string' && /^#[0-9a-f]{6}$/i.test(oValues[sKey])) oResult[sKey] = oValues[sKey];
        }
        return oResult;
    }


    // -------------------------------------------------------------------
    /**
     * Ověří masku shodnými pravidly jako server (nejvýše 64 ASCII znaků).
     * @param {unknown} oMask Maska.
     * @returns {boolean} Platnost masky.
     */
    function fnValidTimeFormat(oMask) {
        if (typeof oMask !== 'string' || oMask.length > 64 || /[^\x20-\x7e]/.test(oMask)) return false;
        return oMask === 'ISO' || (/^(?:YYYY|YY|MM|DD|HH|mm|ss|SSS|Z|T|[ .,:_\/()\-])+$/.test(oMask)
            && /YYYY|YY|MM|DD|HH|mm|ss|SSS|Z/.test(oMask));
    }


    // -------------------------------------------------------------------
    /**
     * Doplní časovou část nulami zleva.
     * @param {number} nValue Hodnota.
     * @param {number} nWidth Počet znaků.
     * @returns {string} Zarovnaná část.
     */
    function fnPadTime(nValue,nWidth=2) {
        return String(nValue).padStart(nWidth,'0');
    }


    // -------------------------------------------------------------------
    /**
     * Zformátuje jednoznačný ISO čas záznamu, nikdy nemění zdrojový objekt.
     * Neplatný čas nebo čas bez zóny zobrazí beze změny.
     * @param {unknown} oTimestamp Původní čas.
     * @param {string} sMask Maska.
     * @param {string} sZone local nebo utc.
     * @returns {string} Zobrazený čas.
     */
    function fnFormatLogTime(oTimestamp,sMask,sZone) {
        const sRaw = fnText(oTimestamp);
        if (sMask === 'ISO' || !fnValidTimeFormat(sMask) || typeof oTimestamp !== 'string') return sRaw;
        const aParts = sRaw.match(/^(\d{4})-(\d{2})-(\d{2})T(\d{2}):(\d{2}):(\d{2})(?:\.\d+)?(?:Z|[+-]\d{2}:?\d{2})$/);
        if (!aParts || aParts[0] !== sRaw) return sRaw;
        const [nYear,nMonth,nDay,nHour,nMinute,nSecond] = aParts.slice(1).map(Number);
        const bLeap = nYear % 4 === 0 && (nYear % 100 !== 0 || nYear % 400 === 0);
        const aMonthDays = [31,bLeap?29:28,31,30,31,30,31,31,30,31,30,31];
        if (nMonth < 1 || nMonth > 12 || nDay < 1 || nDay > aMonthDays[nMonth-1] || nHour > 23 || nMinute > 59 || nSecond > 59) return sRaw;
        const oDate = new Date(sRaw);
        if (!Number.isFinite(oDate.getTime())) return sRaw;
        const bUtc = sZone === 'utc';
        const nOffset = bUtc ? 0 : -oDate.getTimezoneOffset();
        const nAbsOffset = Math.abs(nOffset);
        const sOffset = (nOffset < 0 ? '-' : '+') + fnPadTime(Math.floor(nAbsOffset/60)) + ':' + fnPadTime(nAbsOffset%60);
        const nDisplayYear = bUtc ? oDate.getUTCFullYear() : oDate.getFullYear();
        const oTokens = {
            YYYY:fnPadTime(nDisplayYear,4), YY:fnPadTime(nDisplayYear%100),
            MM:fnPadTime((bUtc ? oDate.getUTCMonth() : oDate.getMonth())+1),
            DD:fnPadTime(bUtc ? oDate.getUTCDate() : oDate.getDate()),
            HH:fnPadTime(bUtc ? oDate.getUTCHours() : oDate.getHours()),
            mm:fnPadTime(bUtc ? oDate.getUTCMinutes() : oDate.getMinutes()),
            ss:fnPadTime(bUtc ? oDate.getUTCSeconds() : oDate.getSeconds()),
            SSS:fnPadTime(bUtc ? oDate.getUTCMilliseconds() : oDate.getMilliseconds(),3),
            Z:sOffset,
        };
        return sMask.replace(/YYYY|YY|MM|DD|HH|mm|ss|SSS|Z/g,sToken=>oTokens[sToken]);
    }


    // -------------------------------------------------------------------
    /**
     * Aktualizuje ukázku a označí neplatnou masku ve formuláři.
     * @returns {boolean} Zda lze nastavení uložit.
     */
    function fnPreviewTime() {
        const hMask = fnEl('time-format');
        const hZone = fnEl('time-zone');
        const bValid = fnValidTimeFormat(hMask.value) && ['local','utc'].includes(hZone.value);
        hMask.setAttribute('aria-invalid',String(!bValid));
        hZone.disabled = hMask.value === 'ISO';
        fnEl('time-preview').textContent = bValid
            ? fnFormatLogTime('2025-01-15T12:34:56.789+00:00',hMask.value,hZone.value)
            : fnT('Invalid date and time format.');
        return bValid;
    }


    // -------------------------------------------------------------------
    /**
     * Synchronizuje nativní volič s hexadecimálním vstupem a kontrastním náhledem.
     * @param {number} nLevel Index úrovně. @param {boolean} bPicker Změna z voliče.
     * @returns {boolean} Zda je aktuální barva platná.
     */
    function fnPreviewColor(nLevel,bPicker) {
        const hPicker = fnEl('color-'+nLevel);
        const hHex = fnEl('hex-'+nLevel);
        if (bPicker) hHex.value = hPicker.value;
        const sColor = hHex.value.trim();
        const bValid = /^#[0-9a-f]{6}$/i.test(sColor);
        hHex.setAttribute('aria-invalid',String(!bValid));
        if (!bValid) return false;
        hPicker.value = sColor;
        const hPreview = fnEl('preview-'+nLevel);
        hPreview.style.backgroundColor = sColor;
        hPreview.style.color = fnContrast(sColor);
        return true;
    }


    // -------------------------------------------------------------------
    /**
     * Přepne viditelnou záložku a připojí nebo uvolní sdílený About.
     * @param {string} sTab Identifikátor záložky.
     * @returns {void}
     */
    function fnSelectSettingsTab(sTab) {
        if (!aSettingsTabs.includes(sTab)) return;
        for (const sName of aSettingsTabs) {
            const bActive = sName === sTab;
            const hTab = fnEl('tab-'+sName);
            hTab.setAttribute('aria-selected',String(bActive));
            hTab.tabIndex = bActive ? 0 : -1;
            fnEl('panel-'+sName).hidden = !bActive;
        }
        if (sTab === 'notifications' || sTab === 'native-notifications') oNotificationForms[sTab].load();
        if (sTab === 'external-logging') oExternalLoggingForm.load();
        if (sTab === 'maintenance' && fnEl('maintenance-form').hidden) fnLoadMaintenance();
        if (sTab === 'about' && !oAbout) {
            oAbout = oCore.about.mount(fnEl('about-host'),{app:{id:sApp},heading:false});
        } else if (sTab !== 'about' && oAbout) {
            oAbout.destroy?.();
            oAbout = null;
            fnEl('about-host').replaceChildren();
        }
    }


    // -------------------------------------------------------------------
    /**
     * Umožní klávesnicí přecházet mezi záložkami nastavení.
     * @param {KeyboardEvent} oEvent Událost klávesy.
     * @returns {void}
     */
    function fnSettingsTabKey(oEvent) {
        const sTab = oEvent.target.id.replace('hc-log-tab-','');
        const nCurrent = aSettingsTabs.indexOf(sTab);
        if (nCurrent < 0) return;
        let nNext = nCurrent;
        if (oEvent.key === 'ArrowRight') nNext = (nCurrent+1)%aSettingsTabs.length;
        else if (oEvent.key === 'ArrowLeft') nNext = (nCurrent+aSettingsTabs.length-1)%aSettingsTabs.length;
        else if (oEvent.key === 'Home') nNext = 0;
        else if (oEvent.key === 'End') nNext = aSettingsTabs.length-1;
        else return;
        oEvent.preventDefault();
        fnSelectSettingsTab(aSettingsTabs[nNext]);
        fnEl('tab-'+aSettingsTabs[nNext]).focus();
    }


    // -------------------------------------------------------------------
    /**
     * Otevře nastavení ve společném Core dialogu, případně na konkrétní záložce.
     * @param {string} sTab Záložka při otevření.
     * @returns {void}
     */
    function fnOpenSettings(sTab='display') {
        fnMenu(false,sTab==='display');
        if (!bSaving) fnSettingsControls();
        fnResetCleanup();
        fnSelectSettingsTab(sTab);
        const hSettings = fnEl('settings');
        oCore.dialogs.open({
            title:fnT('Settings'),
            content:hSettings,
            size:'large',
            closeLabel:fnT('Close'),
            onClose:()=>{
                fnEl('settings-host').append(hSettings);
                fnSelectSettingsTab('display');
                fnResetCleanup();
            }
        });
        fnButtons();
    }


    // -------------------------------------------------------------------
    /** Zapíše předvolby přes Core; při změně viditelnosti načte seznam, jinak přebarví stávající řádky. @param {boolean} bReset Výchozí předvolby. @returns {Promise<void>} Stav zápisu. */
    async function fnSaveSettings(bReset=false) {
        if (bBusy || bSaving) return;
        const oValues = {...oDefaults};
        if (!bReset) {
            oValues.levelsMask = 0;
            oValues.colorRows = fnEl('color-rows').checked;
            oValues.showCounts = fnEl('show-counts').checked;
            if (!fnPreviewTime()) {
                fnEl('settings-status').textContent = fnT('Invalid date and time format.');
                fnEl('time-format').focus();
                return;
            }
            oValues.timeFormat = fnEl('time-format').value;
            oValues.timeZone = fnEl('time-zone').value;
            for (let nLevel=0;nLevel<5;nLevel++) {
                if (fnEl('show-'+nLevel).checked) oValues.levelsMask |= (1 << nLevel);
                if (!fnPreviewColor(nLevel,false)) {
                    fnEl('settings-status').textContent = fnT('Invalid display settings.');
                    fnEl('hex-'+nLevel).focus();
                    return;
                }
                oValues['color'+nLevel] = fnEl('color-'+nLevel).value;
            }
        }
        if (!oValues.levelsMask) {
            fnEl('settings-status').textContent = fnT('Select at least one level.');
            return;
        }
        bSaving = true; fnButtons();
        const oPrevious = oSettings;
        let bSaved = false;
        try {
            oSettings = fnNormalizeSettings(await oSettingsClient.save(oValues));
            fnSettingsControls();
            fnEl('settings-status').textContent = fnT('Settings saved.');
            bSaved = true;
        } catch {
            fnEl('settings-status').textContent = fnT('Could not save settings.');
        } finally {
            bSaving = false; fnButtons();
        }
        if (bSaved) {
            fnCountControls();
            if (oPrevious.showCounts !== oSettings.showCounts) fnLoadCounts();
            if (oPrevious.levelsMask !== oSettings.levelsMask) await fnLoad();
            else fnRender();
        }
    }


    // -------------------------------------------------------------------
    /** Vybere černou nebo bílou s vyšším kontrastem vůči zadanému RGB pozadí. @param {string} sColor Barva #RRGGBB. @returns {string} Barva textu. */
    function fnContrast(sColor) {
        const aRgb = [1,3,5].map(nOffset=>{
            const nSrgb = parseInt(sColor.slice(nOffset,nOffset+2),16)/255;
            return nSrgb <= 0.04045 ? nSrgb/12.92 : ((nSrgb+0.055)/1.055)**2.4;
        });
        const nLuminance = 0.2126*aRgb[0]+0.7152*aRgb[1]+0.0722*aRgb[2];
        return nLuminance > 0.179 ? '#000000' : '#ffffff';
    }


    // -------------------------------------------------------------------
    /** Promítne úroveň a barvu do řádku, nepracuje s obsahem logu. @param {HTMLElement} hRow Řádek. @param {number} nLevel Úroveň. @returns {void} */
    function fnColorRow(hRow,nLevel) {
        if (!Number.isInteger(nLevel) || nLevel < 0 || nLevel > 4) return;
        const sColor = oSettings['color'+nLevel];
        hRow.style.setProperty('--hc-log-row-accent',sColor);
        hRow.style.setProperty('--hc-log-accent-fg',fnContrast(sColor));
        if (oSettings.colorRows) {
            hRow.style.setProperty('--hc-log-row-bg',sColor);
            hRow.style.setProperty('--hc-log-row-fg',fnContrast(sColor));
        }
    }


    // -------------------------------------------------------------------
    /** Promítne osobní barvy, viditelnost a stav filtrů do přehledu. @returns {void} */
    function fnCountControls() {
        fnEl('counts').hidden = !oSettings.showCounts;
        const hTotal = fnEl('count-total');
        hTotal.disabled = bBusy || bSaving;
        hTotal.setAttribute('aria-pressed',String(oActive?.level === ''));
        for (let nLevel=0;nLevel<5;nLevel++) {
            const hCount = fnEl('count-'+nLevel);
            const sColor = oSettings['color'+nLevel];
            hCount.style.setProperty('--hc-log-count-bg',sColor);
            hCount.style.setProperty('--hc-log-count-fg',fnContrast(sColor));
            hCount.disabled = bBusy || bSaving || !fnVisibleLevels().includes(nLevel);
            hCount.setAttribute('aria-pressed',String(oActive?.level === String(nLevel) || (oActive?.level === 'errors' && nLevel >= 3)));
        }
    }


    // -------------------------------------------------------------------
    /**
     * Asynchronně sečte celý snímek logu po omezených blocích. Starší požadavek
     * ruší při obnově nebo vypnutí; neúplné počty nikdy nevydává za konečné.
     * @returns {Promise<void>} Stav načtení.
     */
    async function fnLoadCounts() {
        oCountRequest?.abort();
        oCountRequest = null;
        aLogCounts = null;
        aActiveCounts = null;
        fnCountControls();
        fnCleanupControls();
        fnSelectionBalance();
        if (!oSettings.showCounts || !oActive) return;
        const oFilters = {...oActive};
        const sLabel = Object.hasOwn(oPeriodLabels,oFilters.period) ? fnT(oPeriodLabels[oFilters.period]) : [oFilters.from,oFilters.to].filter(Boolean).join(' – ') + ' UTC';
        const sBounds = oFilters.since !== null ? ' · ' + new Date(oFilters.since*1000).toLocaleString() + ' – ' + new Date(oFilters.until*1000).toLocaleString() : '';
        fnEl('counts-range').textContent = sLabel + sBounds;
        const bWholeLog = !oFilters.query && !oFilters.app && !oFilters.hc && !oFilters.from && !oFilters.to && oFilters.since === null;
        const oRequest = new AbortController();
        oCountRequest = oRequest;
        const aCounts = [0,0,0,0,0];
        let nSkipped = 0, sPage = '';
        for (let nLevel=0;nLevel<5;nLevel++) fnEl('count-value-'+nLevel).textContent = '–';
        fnEl('count-value-total').textContent = '–';
        fnEl('counts-status').textContent = fnT('Counting log records…');
        try {
            do {
                const oResponse = await fetch(OC.generateUrl('/apps/' + sApp + '/api/counts'),{
                    method:'POST',credentials:'same-origin',cache:'no-store',signal:oRequest.signal,
                    headers:{'Content-Type':'application/json',requesttoken:OC.requestToken},
                    body:JSON.stringify({cursor:sPage,filters:oFilters})
                });
                if (!oResponse.ok) throw new Error('Counts HTTP error');
                const oData = await oResponse.json();
                if (oRequest.signal.aborted) return;
                if (!Array.isArray(oData.counts) || oData.counts.length !== 5 ||
                    !oData.counts.every(nCount=>Number.isSafeInteger(nCount) && nCount>=0) ||
                    !Number.isSafeInteger(oData.skipped) || oData.skipped<0 ||
                    typeof oData.next !== 'string' || (oData.next && oData.next === sPage)) throw new Error('Invalid counts');
                for (let nLevel=0;nLevel<5;nLevel++) aCounts[nLevel] += oData.counts[nLevel];
                nSkipped += oData.skipped;
                sPage = oData.next;
                if (sPage && oData.size > 0) fnEl('counts-status').textContent = fnT('Counting log records…') + ' ' + Math.floor(100*oData.scanned/oData.size) + '%';
            } while (sPage);
            aLogCounts = bWholeLog ? aCounts : null;
            aActiveCounts = aCounts;
            for (let nLevel=0;nLevel<5;nLevel++) fnEl('count-value-'+nLevel).textContent = aCounts[nLevel].toLocaleString();
            fnEl('count-value-total').textContent = aCounts.reduce((nSum,nCount)=>nSum+nCount,0).toLocaleString();
            fnCleanupControls();
            fnSelectionBalance();
            fnEl('counts-status').textContent = fnT('Skipped incomplete or unreadable records') + ': ' + nSkipped;
        } catch {
            if (!oRequest.signal.aborted) fnEl('counts-status').textContent = fnT('Could not load counts.');
        } finally {
            if (oCountRequest === oRequest) oCountRequest = null;
        }
    }


    // -------------------------------------------------------------------
    /**
     * Sečte jen úrovně odpovídající aktivnímu filtru a osobní viditelnosti.
     * Počty pocházejí z dokončeného snímku, nikoli pouze z otevřené stránky.
     * @returns {number|null} Počet čitelných filtrovaných záznamů, nebo null bez dokončeného snímku.
     */
    function fnActiveTotal() {
        if (!aActiveCounts || !oActive) return null;
        return aActiveCounts.reduce((nSum,nCount,nLevel)=>nSum+
            (oActive.levels.includes(nLevel) && (oActive.level === '' || oActive.level === String(nLevel) || (oActive.level === 'errors' && nLevel >= 3)) ? nCount : 0),0);
    }


    // -------------------------------------------------------------------
    /**
     * Doplní do informačního řádku živou bilanci zaškrtnutých řádků.
     * Výběr je pouze na otevřené stránce; jmenovatel aktivního filtru se načítá asynchronně.
     * @returns {void}
     */
    function fnSelectionBalance() {
        const hBalance = fnEl('selection-balance');
        hBalance.hidden = !oActive;
        if (!oActive) {
            hBalance.textContent = '';
            return;
        }
        const sSelected = oSelected.size.toLocaleString();
        let sBalance = ' · ' + fnT('Selected on page') + ': ' + sSelected + ' / ' + aRows.length.toLocaleString();
        if (oSettings.showCounts) {
            const nTotal = fnActiveTotal();
            // Při změně živého logu mohou snímky nesouhlasit. Nepředstíráme známý jmenovatel.
            const sTotal = nTotal !== null && nTotal >= aRows.length ? nTotal.toLocaleString() : '–';
            sBalance += ' · ' + fnT('Selected out of filtered records') + ': ' + sSelected + ' / ' + sTotal;
        }
        if (hBalance.textContent !== sBalance) hBalance.textContent = sBalance;
    }


    // -------------------------------------------------------------------
    /** Zobrazí aktivní podmínky, které skutečně řídí zobrazená data. @returns {void} */
    function fnFilterIndicator() {
        if (!oActive) {
            fnEl('filter-indicator').textContent = '';
            fnEl('filter-indicator').title = '';
            return;
        }
        const aLabels = [];
        if (oActive.level === 'errors') aLabels.push(fnT('Errors and critical records'));
        else if (oActive.level !== '') aLabels.push(fnT(aLevels[Number(oActive.level)]));
        else if (oActive.levels.length !== 5) aLabels.push(...oActive.levels.map(nLevel=>fnT(aLevels[nLevel])));
        if (oActive.app) aLabels.push(oActive.app);
        if (oActive.hc) aLabels.push(fnT('HaCeSOFT only'));
        if (oActive.query) aLabels.push(fnT('Search'));
        if (oActive.period !== 'all' && Object.hasOwn(oPeriodLabels,oActive.period)) {
            aLabels.push(fnT(oPeriodLabels[oActive.period]));
        } else if (oActive.from || oActive.to) {
            aLabels.push([oActive.from,oActive.to].filter(Boolean).join(' – '));
        }
        const sText = aLabels.length ? fnT('Active filters') + ': ' + aLabels.join(' · ') : fnT('No filters');
        fnEl('filter-indicator').textContent = sText;
        fnEl('filter-indicator').title = sText;
    }


    // -------------------------------------------------------------------
    /**
     * Načte stránku z API. @param {object} oFilters Filtry.
     * @param {string} sPage Kurzor. @returns {Promise<object>} Stránka.
     */
    async function fnFetch(oFilters,sPage) {
        const oResponse = await fetch(OC.generateUrl('/apps/' + sApp + '/api/logs'), {
            method:'POST',credentials:'same-origin',cache:'no-store',
            headers:{'Content-Type':'application/json',requesttoken:OC.requestToken},
            body:JSON.stringify({filters:oFilters,cursor:sPage})
        });
        const oData = await oResponse.json().catch(() => null);
        if (!oResponse.ok || !oData || !Array.isArray(oData.rows)) {
            throw new Error(fnT(typeof oData?.error === 'string' ? oData.error : 'Could not load log.') + ' (HTTP ' + oResponse.status + ')');
        }
        return oData;
    }


    // -------------------------------------------------------------------
    /**
     * Zobrazí kontextové akce pouze při označeném záznamu. Mazání je
     * dostupné výhradně pro stránku s platnými identifikátory záznamů.
     * @returns {void}
     */
    function fnQuickControls() {
        const bSelected = oSelected.size>0;
        const bLocked = bBusy || bSaving || !bSelected;
        fnEl('quick-actions').hidden = !bSelected;
        fnEl('quick-delete').disabled = bLocked || aRecordIds.length !== aRows.length;
        fnEl('quick-export').disabled = bLocked;
        fnEl('quick-invert').disabled = bLocked;
        const sFormat = fnEl('format').value;
        fnEl('quick-export').textContent = fnT('Export') + ' (' + sFormat + ')';
        fnEl('quick-export').title = fnT('Backup / export selected') + ' · ' + sFormat;
    }


    // -------------------------------------------------------------------
    /** Aktualizuje ovládání podle načítání a výběru. @returns {void} */
    function fnButtons() {
        for (const sId of ['apply','refresh','reset','export-all','next','prev','export-selected','copy']) {
            const hButton = fnEl(sId);
            if (hButton) hButton.disabled = bBusy || bSaving;
        }
        fnEl('next').disabled = bBusy || bSaving || !sNext;
        fnEl('prev').disabled = bBusy || bSaving || !aHistory.length;
        fnEl('export-selected').disabled = bBusy || bSaving || !oSelected.size;
        fnEl('export-all').disabled = bBusy || bSaving || !oActive;
        fnEl('copy').disabled = bBusy || bSaving || !oSelected.size;
        fnEl('all').checked = aRows.length > 0 && oSelected.size === aRows.length;
        fnEl('all').indeterminate = oSelected.size > 0 && oSelected.size < aRows.length;
        fnEl('all').disabled = bBusy || bSaving || !aRows.length;
        fnEl('selection').textContent = fnT('Selected records') + ': ' + oSelected.size;
        fnSelectionBalance();
        fnQuickControls();
        for (const hCheck of fnEl('rows').querySelectorAll('input[type=checkbox]')) hCheck.disabled = bBusy || bSaving;
        for (const hControl of fnEl('panel-display').querySelectorAll('input,button')) hControl.disabled = bBusy || bSaving;
        fnCleanupControls();
        for (const sId of ['query','app','level','from','to','hc','format']) fnEl(sId).disabled = bBusy || bSaving;
        fnCountControls();
        fnPeriodControls();
    }


    // -------------------------------------------------------------------
    /** Převádí hodnotu logu na text. @param {*} oValue Hodnota. @returns {string} Text. */
    function fnText(oValue) {
        if (oValue === null || oValue === undefined) return '';
        return typeof oValue === 'string' ? oValue : JSON.stringify(oValue);
    }


    // -------------------------------------------------------------------
    /** Otevře úplný JSON ve sdíleném dialogu. @param {object} oRecord Záznam. @returns {void} */
    function fnDetail(oRecord) {
        const hPre = document.createElement('pre');
        hPre.className = 'hc-log-json';
        hPre.textContent = JSON.stringify(oRecord,null,2);
        oCore.dialogs.open({title:fnT('Details'),content:hPre,size:'large',closeLabel:fnT('Close')});
    }


    // -------------------------------------------------------------------
    /** Vykreslí bezpečně všechny řádky aktuální stránky. @returns {void} */
    function fnRender() {
        const hBody = fnEl('rows');
        hBody.replaceChildren();
        aRows.forEach((oRecord,nIndex) => {
            const hRow = hBody.insertRow();
            const hCheck = document.createElement('input');
            hCheck.type = 'checkbox';
            hCheck.setAttribute('aria-label',fnT('Select record'));
            hCheck.checked = oSelected.has(nIndex);
            hCheck.disabled = bBusy || bSaving;
            hCheck.addEventListener('change',() => {
                if (hCheck.checked) oSelected.add(nIndex); else oSelected.delete(nIndex);
                fnButtons();
            });
            hRow.insertCell().append(hCheck);
            const hTime = hRow.insertCell();
            hTime.textContent = fnFormatLogTime(oRecord.time,oSettings.timeFormat,oSettings.timeZone);
            hTime.title = fnText(oRecord.time);
            const hLevel = document.createElement('span');
            const nLevel = Number(oRecord.level);
            fnColorRow(hRow,nLevel);
            hLevel.className = 'hc-log-level hc-log-level-' + (Number.isInteger(nLevel) && nLevel >= 0 && nLevel <= 4 ? nLevel : 0);
            hLevel.textContent = aLevels[nLevel] ? fnT(aLevels[nLevel]) : String(nLevel);
            hRow.insertCell().append(hLevel);
            const hApp = hRow.insertCell();
            hApp.textContent = fnText(oRecord.app);
            const aRelated = (aRelatedApps[nIndex] ?? []).filter(sId => typeof sId === 'string' && sId !== fnText(oRecord.app).toLowerCase());
            if (aRelated.length) {
                const hRelated = document.createElement('small');
                hRelated.className = 'hc-log-related-apps';
                hRelated.title = fnT('Related HaCeSOFT apps');
                hRelated.textContent = aRelated.join(', ');
                hApp.append(hRelated);
            }
            hRow.insertCell().textContent = fnText(oRecord.message).slice(0,400);
            const hDetail = document.createElement('button');
            hDetail.type = 'button';
            hDetail.textContent = fnT('Open');
            hDetail.addEventListener('click',() => fnDetail(oRecord));
            hRow.insertCell().append(hDetail);
        });
        fnButtons();
    }


    // -------------------------------------------------------------------
    /**
     * Načte stránku a změní historii až po úspěchu.
     * @param {string} sPage Kurzor. @param {string} sMode Směr.
     * @param {object|null} oOverride Dříve aplikované filtry pro rychlou změnu úrovně.
     * @returns {Promise<void>}
     */
    async function fnLoad(sPage='',sMode='refresh',oOverride=null) {
        if (bBusy || bSaving) return;
        bBusy = true;
        const oFilters = sMode === 'refresh' ? (oOverride ?? fnFilters()) : oActive;
        if (sMode === 'refresh') {
            aRows = []; aRelatedApps = []; aRecordIds = []; oSelected.clear(); aHistory = []; sCursor = ''; sNext = ''; oActive = null;
            fnFilterIndicator();
            oCountRequest?.abort();
            aLogCounts = null;
            aActiveCounts = null;
            for (let nLevel=0;nLevel<5;nLevel++) fnEl('count-value-'+nLevel).textContent = '–';
            fnEl('count-value-total').textContent = '–';
            fnEl('counts-range').textContent = '';
            fnEl('counts-status').textContent = '';
            fnRender();
        }
        fnEl('empty').hidden = true;
        fnButtons(); fnStatus(fnT('Loading…'));
        try {
            let oData, nScans = 0, nSkipped = 0;
            // Při řídké shodě může osm MiB logu neobsahovat žádný výsledek.
            // Postupujeme do starších bloků, ale na jednu akci nejvýše 24 požadavků.
            do {
                oData = await fnFetch(oFilters,sPage);
                nSkipped += oData.skipped;
                for (const sAppId of oData.apps || []) if (typeof sAppId === 'string') oApps.add(sAppId);
                nScans++;
                if (oData.rows.length || !oData.next || nScans >= 24) break;
                if (oData.next === sPage) throw new Error(fnT('Log changed. Refresh the list.'));
                sPage = oData.next;
                fnStatus(fnT('Searching older records…'));
            } while (true);
            if (sMode === 'refresh') aHistory = [];
            if (sMode === 'next') aHistory.push(sCursor);
            if (sMode === 'prev') aHistory.pop();
            sCursor = sPage; sNext = oData.next; oActive = oFilters;
            fnFilterIndicator();
            if (sMode === 'refresh') fnLoadCounts();
            if (Array.isArray(oData.apps)) for (const sId of oData.apps) if (typeof sId === 'string') oApps.add(sId);
            for (const oRow of oData.rows) if (typeof oRow.app === 'string') oApps.add(oRow.app);
            aRelatedApps = Array.isArray(oData.relatedApps) && oData.relatedApps.length === oData.rows.length
                ? oData.relatedApps.map(aIds => Array.isArray(aIds) ? aIds.filter(sId => typeof sId === 'string') : []) : [];
            for (const aIds of aRelatedApps) for (const sId of aIds) oApps.add(sId);
            fnEl('apps').replaceChildren(...Array.from(oApps).sort().map(sAppId => {
                const hOption = document.createElement('option'); hOption.value = sAppId; return hOption;
            }));
            aRows = oData.rows; aRecordIds = Array.isArray(oData.recordIds) && oData.recordIds.length === aRows.length ? oData.recordIds : []; oSelected.clear();
            fnRender();
            fnEl('empty').hidden = aRows.length !== 0;
            if (!aRows.length) {
                fnEl('empty').textContent = fnT(sNext ? 'No matches in scanned portion. Continue with older records.' : (sMode === 'refresh' ? 'No matching records in log.' : 'No more matching records.'));
            }
            fnEl('table-wrap').scrollTop = 0;
            fnStatus(fnT('Records on page') + ': ' + aRows.length + ' · ' + fnT('Log size') + ': ' +
                (oData.size/1048576).toFixed(2) + ' MB · ' + fnT('Skipped incomplete or unreadable records') + ': ' + nSkipped +
                (!aRows.length ? ' · ' + fnT(sNext ? 'No matches in scanned portion. Continue with older records.' : (sMode === 'refresh' ? 'No matching records in log.' : 'No more matching records.')) : '') +
                (sNext ? '' : ' · ' + fnT('End of log')));
        } catch (oError) {
            fnStatus(oError.message);
        } finally { bBusy = false; fnButtons(); }
    }


    // -------------------------------------------------------------------
    /**
     * Obrátí označení pouze na právě zobrazené stránce. Zachová posun tabulky,
     * aktualizuje checkboxy i bilanci bez opětovného načtení.
     * @returns {void}
     */
    function fnInvertSelection() {
        if (bBusy || bSaving || !oSelected.size) return;
        const aChecks = fnEl('rows').querySelectorAll('input[type=checkbox]');
        for (let nIndex=0;nIndex<aRows.length;nIndex++) {
            if (oSelected.has(nIndex)) oSelected.delete(nIndex);
            else oSelected.add(nIndex);
            aChecks[nIndex].checked = oSelected.has(nIndex);
        }
        fnButtons();
        if (!oSelected.size) fnEl('all').focus();
    }


    // -------------------------------------------------------------------
    /**
     * Otevře potvrzení mazání s předvolenými označenými řádky.
     * Neprovádí samotné mazání, zachová výběr a vyžádá nová potvrzení.
     * @returns {void}
     */
    function fnQuickDelete() {
        if (bBusy || bSaving || !oSelected.size || aRecordIds.length !== aRows.length) return;
        fnOpenSettings('cleanup');
    }


    // -------------------------------------------------------------------
    /** Vrátí vybrané řádky. @returns {object[]} Záznamy v pořadí stránky. */
    function fnSelection() {
        return aRows.filter((oRecord,nIndex) => oSelected.has(nIndex));
    }


    // -------------------------------------------------------------------
    /**
     * Vytvoří CSV buňku s ochranou před tabulkovými vzorci.
     * @param {*} oValue Hodnota. @returns {string} CSV buňka.
     */
    function fnCsvCell(oValue) {
        let sValue = fnText(oValue);
        if (/^[\s\uFEFF]*[=+@-]|^[\t\r\n]/.test(sValue)) sValue = "'" + sValue;
        return '"' + sValue.replaceAll('"','""') + '"';
    }


    // -------------------------------------------------------------------
    /**
     * Uloží export obsahující i výjimky a trasování. @param {object[]} aRecords Záznamy.
     * @param {string} sFormat Formát. @returns {void}
     */
    function fnDownload(aRecords,sFormat) {
        let sOutput, sMime;
        if (sFormat === 'CSV') {
            sMime = 'text/csv;charset=utf-8';
            const aKeys = ['time','level','app','user','remoteAddr','reqId','method','url','message','exception','record'];
            sOutput = '\uFEFF' + aKeys.join(',') + '\r\n' + aRecords.map(oRecord =>
                aKeys.map(sKey => fnCsvCell(sKey === 'record' ? oRecord : oRecord[sKey])).join(',')).join('\r\n');
        } else if (sFormat === 'TXT') {
            sMime = 'text/plain;charset=utf-8';
            sOutput = aRecords.map(oRecord => fnText(oRecord.time) + ' | ' + fnText(oRecord.app) + '\n' +
                JSON.stringify(oRecord,null,2)).join('\n\n');
        } else {
            sMime = 'application/json;charset=utf-8';
            sOutput = JSON.stringify(aRecords,null,2);
        }
        fnDownloadFile(sOutput,sMime,'nextcloud-log-' + new Date().toISOString().replaceAll(':','-') + '.' + sFormat.toLowerCase());
    }


    // -------------------------------------------------------------------
    /**
     * Nabídne místní stažení souboru bez přenosu na server.
     * @param {string} sContent Obsah. @param {string} sMime MIME. @param {string} sName Název souboru.
     * @returns {void}
     */
    function fnDownloadFile(sContent,sMime,sName) {
        const oBlob = new Blob([sContent],{type:sMime});
        const sUrl = URL.createObjectURL(oBlob);
        const hLink = document.createElement('a');
        hLink.href = sUrl;
        hLink.download = sName;
        document.body.append(hLink);
        hLink.click();
        hLink.remove();
        setTimeout(() => URL.revokeObjectURL(sUrl),2000);
    }


    // -------------------------------------------------------------------
    /**
     * Exportuje pouze označené záznamy v aktuálně zvoleném formátu.
     * Společná obsluha pro kontextové tlačítko a nastavení; bez změny logu.
     * @param {boolean} bQuick Rychlý export zachová informační řádek a zobrazí oznámení.
     * @returns {void}
     */
    function fnExportSelected(bQuick=false) {
        if (bBusy || bSaving || !oSelected.size) return;
        const aSelection = fnSelection();
        fnDownload(aSelection,fnEl('format').value);
        const sStatus = fnT('Exported records') + ': ' + aSelection.length;
        if (bQuick) {
            fnEl('export-status').textContent = sStatus;
            oCore.notifications.success(sStatus);
        } else fnExportStatus(sStatus);
    }


    // -------------------------------------------------------------------
    /** Zobrazí průběh exportu také uvnitř nastavení. @param {string} sStatus Stav. @returns {void} */
    function fnExportStatus(sStatus) {
        fnEl('export-status').textContent = sStatus;
        fnStatus(sStatus);
    }


    // -------------------------------------------------------------------
    /**
     * Exportuje celé aktuální filtrování po stránkách, s pevným stropem a bez neohlášeného ořezu.
     * @returns {Promise<void>} Stav exportu.
     */
    async function fnExportAll() {
        if (bBusy || bSaving || !oActive) return;
        bBusy = true; fnButtons();
        const oFilters = oActive;
        const sFormat = fnEl('format').value;
        const aExport = [];
        let sPage = '', nBytes = 0, nPages = 0, nSkipped = 0;
        try {
            do {
                const oData = await fnFetch(oFilters,sPage);
                for (const oRecord of oData.rows) {
                    nBytes += new TextEncoder().encode(JSON.stringify(oRecord)).length;
                    if (nBytes > 16*1048576 || aExport.length >= 10000) throw new Error(fnT('Export limit reached. Narrow the filters.'));
                    aExport.push(oRecord);
                }
                nSkipped += oData.skipped;
                if (oData.next && oData.next === sPage) throw new Error(fnT('Log changed. Refresh the list.'));
                sPage = oData.next;
                if (++nPages >= 250 && sPage) throw new Error(fnT('Export limit reached. Narrow the filters.'));
                fnExportStatus(fnT('Exporting') + ': ' + aExport.length);
            } while (sPage);
            fnDownload(aExport,sFormat);
            fnExportStatus(fnT('Exported records') + ': ' + aExport.length + ' · ' +
                fnT('Skipped incomplete or unreadable records') + ': ' + nSkipped);
        } catch (oError) { fnExportStatus(oError.message); }
        finally { bBusy = false; fnButtons(); }
    }


    // -------------------------------------------------------------------
    /** Vrátí zvolenou skupinu úrovní pro offline čištění. @returns {number[]} Vybrané úrovně. */
    function fnCleanupLevels() {
        return aLevels.map((sLevel,nLevel)=>nLevel).filter(nLevel=>fnEl('delete-level-'+nLevel).checked);
    }


    // -------------------------------------------------------------------
    /** Zruší výslovná potvrzení při změně rozsahu nebo volby zálohy. @returns {void} */
    function fnClearCleanupConfirmations() {
        for (const sId of ['cleanup-understand','cleanup-confirm','cleanup-backup-confirm']) fnEl(sId).checked = false;
        fnEl('cleanup-status').textContent = '';
    }


    // -------------------------------------------------------------------
    /** Obnoví bezpečný výchozí stav formuláře při každém otevření a zavření nastavení. @returns {void} */
    function fnResetCleanup() {
        fnEl('cleanup-selected').checked = true;
        if (oSelected.size && aRecordIds.length === aRows.length) fnEl('cleanup-records').checked = true;
        else if (fnHasCleanupFilter()) fnEl('cleanup-filtered').checked = true;
        fnEl('cleanup-backup').checked = oCleanupPolicy.backup;
        fnEl('cleanup-no-backup').checked = !oCleanupPolicy.backup;
        for (let nLevel=0;nLevel<5;nLevel++) fnEl('delete-level-'+nLevel).checked = false;
        fnClearCleanupConfirmations();
        fnCleanupControls();
    }


    // -------------------------------------------------------------------
    /** Ověří, že je aktivní skutečný filtr a nikoli neomezený výběr. @returns {boolean} Platný rozsah. */
    function fnHasCleanupFilter() {
        return Boolean(oActive && (oActive.level !== '' || oActive.levels.length !== 5 || oActive.query || oActive.app || oActive.hc || oActive.from || oActive.to || oActive.since !== null));
    }


    // -------------------------------------------------------------------
    /** Popíše přesné aplikované podmínky, které budou použity pro mazání. @returns {string} Popis. */
    function fnCleanupFilterSummary() {
        if (!fnHasCleanupFilter()) return fnT('No filters');
        const aLabels = [fnEl('filter-indicator').textContent];
        if (oActive.query) aLabels.push(fnT('Search') + ': ' + oActive.query);
        if (oActive.since !== null) aLabels.push(new Date(oActive.since * 1000).toLocaleString() + ' – ' + new Date(oActive.until * 1000).toLocaleString());
        else if (oActive.from || oActive.to) aLabels.push(fnT('From (UTC)') + ': ' + (oActive.from || '–') + ' · ' + fnT('To (UTC)') + ': ' + (oActive.to || '–'));
        return aLabels.join(' · ');
    }


    // -------------------------------------------------------------------
    /** Aktualizuje dostupnost všech rozsahů a potvrzení; volby úrovní zobrazí jen pro příslušný rozsah, aniž by měnil výběr. @returns {void} */
    function fnCleanupControls() {
        const bLocked = bBusy || bSaving || bPolicyBusy;
        for (const sId of ['policy-backup','policy-limit','policy-save']) fnEl(sId).disabled = bLocked;
        const bLevels = fnEl('cleanup-selected').checked;
        fnEl('cleanup-levels').hidden = !bLevels;
        const bRecords = fnEl('cleanup-records').checked;
        const bFiltered = fnEl('cleanup-filtered').checked;
        const bAll = fnEl('cleanup-all').checked;
        const aSelected = fnCleanupLevels();
        const bHasRecords = oSelected.size > 0 && aRecordIds.length === aRows.length;
        const bHasFilter = fnHasCleanupFilter();
        fnEl('cleanup-records').disabled = bLocked || !bHasRecords;
        fnEl('cleanup-filtered').disabled = bLocked || !bHasFilter;
        for (let nLevel=0;nLevel<5;nLevel++) fnEl('delete-level-'+nLevel).disabled = bLocked || !bLevels;
        for (const sId of ['cleanup-selected','cleanup-all','cleanup-backup','cleanup-no-backup','cleanup-understand','cleanup-confirm','cleanup-backup-confirm']) fnEl(sId).disabled = bLocked;
        const bScope = bAll || (bLevels && aSelected.length > 0) || (bRecords && bHasRecords) || (bFiltered && bHasFilter);
        const bBackup = fnEl('cleanup-backup').checked || fnEl('cleanup-no-backup').checked;
        const bConfirmed = ['cleanup-understand','cleanup-confirm','cleanup-backup-confirm'].every(sId=>fnEl(sId).checked);
        fnEl('cleanup-plan').disabled = bLocked || !bScope || !bBackup || !bConfirmed;
        let nEstimate = null;
        if (bRecords) nEstimate = oSelected.size;
        else if (bFiltered) nEstimate = fnActiveTotal();
        else if (aLogCounts && (bAll || bLevels)) nEstimate = aLogCounts.reduce((nSum,nCount,nLevel)=>nSum+((bAll || aSelected.includes(nLevel)) ? nCount : 0),0);
        fnEl('cleanup-estimate').textContent = nEstimate === null ? '' : fnT('Readable records in scope (last snapshot)') + ': ' + nEstimate.toLocaleString();
        fnEl('cleanup-filter-summary').textContent = bFiltered ? fnCleanupFilterSummary() : '';
    }


    // -------------------------------------------------------------------
    /** Odešle potvrzený rozsah, ověří výsledek a obnoví seznam i počty. @returns {Promise<void>} Stav operace. */
    async function fnPrepareCleanup() {
        fnCleanupControls();
        if (fnEl('cleanup-plan').disabled) return;
        const sScope = fnEl('cleanup-all').checked ? 'all' : fnEl('cleanup-records').checked ? 'selected' : fnEl('cleanup-filtered').checked ? 'filtered' : 'levels';
        const oPlan = {
            scope:sScope,
            levels:sScope === 'levels' ? fnCleanupLevels() : [],
            recordIds:sScope === 'selected' ? [...oSelected].map(nIndex=>aRecordIds[nIndex]) : [],
            filters:sScope === 'filtered' ? {...oActive} : {},
            backup:fnEl('cleanup-backup').checked ? 'create' : 'decline',
            confirmed:{understand:true,scope:true,backup:true}
        };
        bBusy = true; fnButtons();
        fnEl('cleanup-status').textContent = fnT('Loading…');
        try {
            const oResponse = await fetch(OC.generateUrl('/apps/' + sApp + '/api/cleanup'), {
                method:'POST',credentials:'same-origin',cache:'no-store',
                headers:{'Content-Type':'application/json',requesttoken:OC.requestToken},body:JSON.stringify(oPlan)
            });
            const oData = await oResponse.json();
            const sRecovery = oData.recovery ? ' · ' + fnT('Recovery file') + ': ' + oData.recovery + ' · ' + fnT('Snapshot bytes') + ': ' + oData.snapshotBytes : '';
            if (oData.status === 'interrupted') throw new Error(fnT('Cleanup interrupted. A new log may have been created. Check the recovery file.') + sRecovery);
            if (!oResponse.ok || oData.status !== 'ok' || !Number.isSafeInteger(oData.removed) || oData.removed < 0) throw new Error(fnT(oData.error || 'Could not clean log.'));
            fnClearCleanupConfirmations();
            fnEl('cleanup-status').textContent = fnT('Removed records') + ': ' + oData.removed + (oData.skipped ? ' · ' + fnT('Preserved unreadable records') + ': ' + oData.skipped : '') + (oData.backup ? ' · ' + fnT('Backup') + ': ' + oData.backup : '') + sRecovery + (oData.retentionWarning ? ' · ' + fnT('Backup retention needs review.') : '');
        } catch (oError) {
            fnClearCleanupConfirmations();
            fnEl('cleanup-status').textContent = oError.message;
        } finally { bBusy = false; fnButtons(); }
        await fnLoad('', 'refresh', oActive);
    }


    // -------------------------------------------------------------------
    /**
     * Použije rychlý filtr úrovně; Celkem vrátí všechny povolené úrovně.
     * Ostatní právě aktivní filtry se nemění.
     * @param {string} sLevel Úroveň nebo prázdný řetězec.
     * @returns {void}
     */
    function fnQuickFilter(sLevel) {
        if (bBusy || bSaving) return;
        if (oActive) {
            for (const sId of ['query','app','from','to']) fnEl(sId).value = oActive[sId];
            fnEl('hc').checked = oActive.hc;
            sPeriod = oActive.period;
        }
        fnEl('level').value = sLevel;
        // Rychlá úroveň nemění již aplikovaný časový interval.
        const oFilters = oActive ? {...oActive,level:sLevel,levels:sLevel === 'errors' ? [3,4] : fnVisibleLevels()} : null;
        fnLoad('','refresh',oFilters);
    }


    // -------------------------------------------------------------------
    /** Volá výhradně interní API s CSRF. @param {string} sPath Koncový bod. @param {string} sMethod Metoda. @param {object|null} oBody Data. @returns {Promise<object>} Výsledek. */
    async function fnStatsApi(sPath,sMethod='GET',oBody=null) {
        const oOptions={method:sMethod,credentials:'same-origin',headers:{requesttoken:OC.requestToken,'Content-Type':'application/json'}};
        if (oBody!==null) oOptions.body=JSON.stringify(oBody);
        const [sEndpoint,sQuery]=sPath.split('?',2);
        const oResponse=await fetch(OC.generateUrl('/apps/'+sApp+'/api/'+sEndpoint)+(sQuery?'?'+sQuery:''),oOptions);
        const sFallback = (sEndpoint.startsWith('notifications') || sEndpoint.startsWith('native-notifications')) ? 'Notifications unavailable.' : sEndpoint.startsWith('maintenance-plans') ? 'Maintenance unavailable.' : sEndpoint.startsWith('external-logging') ? 'External logging unavailable.' : sEndpoint==='background-jobs' ? 'Background jobs unavailable.' : 'Statistics unavailable.';
        const oData = await oResponse.json().catch(() => null);
        if (!oData || typeof oData !== 'object' || Array.isArray(oData)) {
            throw new Error(fnT(sFallback) + ' (HTTP ' + oResponse.status + ')');
        }
        if (!oResponse.ok) throw new Error(fnT(typeof oData.error === 'string' ? oData.error : sFallback) + ' (HTTP ' + oResponse.status + ')');
        return oData;
    }


    // -------------------------------------------------------------------
    /**
     * Zformátuje stavový čas v pásmu zvoleném správcem.
     * @param {number} nTime Unix sekundy.
     * @param {string} sZone IANA pásmo.
     * @returns {string} Lokální datum/čas nebo pomlčka.
     */
    function fnNtfyDate(nTime,sZone) {
        if (!nTime) return '–';
        return new Intl.DateTimeFormat(undefined,{dateStyle:'short',timeStyle:'short',timeZone:sZone}).format(new Date(nTime*1000));
    }


    // -------------------------------------------------------------------
    /**
     * Vytvoří formulář s odděleným načteným profilem a stavem pro jeden kanál.
     * @param {string} sChannel Prefix ovládacích prvků.
     * @param {string} sEndpoint Adresa interního API.
     * @returns {object} Inicializace a načtení.
     */
    function fnNotificationForm(sChannel,sEndpoint) {
        const bExternal = sChannel === 'ntfy';
        const fnField = sId => fnEl(sChannel+'-'+sId);
        let oProfile = null, bProfileLoaded = false, bProfileBusy = false, bProfileDirty = false;

        // -------------------------------------------------------------------
        /**
         * Přepočítá hranici alarmu a viditelnost relevantních ovládacích prvků.
         * @returns {void}
         */
        function fnControls() {
            const aSelected = aLevels.filter((sLevel,nLevel)=>fnField('level-'+nLevel).checked);
            fnField('all').checked = aSelected.length === 5;
            fnField('all').indeterminate = aSelected.length > 0 && aSelected.length < 5;
            const bPrivate = bExternal && fnField('server').value === 'private';
            const sMode = fnField('mode').value;
            const bAlarm = fnField('alarm').checked;
            if (bExternal) {
                fnField('private').hidden = !bPrivate;
                fnField('url').disabled = !bPrivate;
            }
            fnField('batching').hidden = sMode === 'daily';
            fnField('schedule').hidden = sMode === 'batch' && !bAlarm;
            fnField('alarm-options').hidden = !bAlarm;
            fnField('after-row').hidden = sMode === 'batch';
            const nBase = Number(fnField('baseline').value);
            const nIncrease = Number(fnField('increase').value);
            const nMinimum = Number(fnField('minimum').value);
            fnField('threshold').textContent = String(nBase === 0 ? nMinimum : Math.max(nMinimum,Math.ceil(nBase*(100+nIncrease)/100)));
            fnField('fields').disabled = bProfileBusy;
            for (const hField of fnField('fields').querySelectorAll('input,select')) {
                hField.disabled = !bProfileLoaded || (hField.id === 'hc-log-ntfy-url' && !bPrivate);
            }
            fnField('test').disabled = !bProfileLoaded || bProfileBusy || bProfileDirty || (bExternal && (!oProfile?.saved
                || !oProfile.settings.topic || (oProfile.settings.server === 'private' && !oProfile.settings.url)));
            fnField('save').disabled = !bProfileLoaded || bProfileBusy;
            fnField('refresh').disabled = bProfileBusy;
        }


        // -------------------------------------------------------------------
        /**
         * Zobrazí uložený profil bez tokenu a přehled stavu doručování.
         * @param {object} oData Projekce API.
         * @returns {void}
         */
        function fnDisplay(oData) {
            oProfile = oData;
            const oValues = oData.settings;
            const oChecks = {enabled:'enabled',alarm:'alarm',after:'dailyAfterAlarm'};
            if (bExternal) oChecks.local = 'allowLocal';
            for (const [sId,sKey] of Object.entries(oChecks)) fnField(sId).checked = oValues[sKey];
            const oFields = {mode:'mode',quiet:'quietMinutes',max:'maxMinutes',
                time:'dailyTime',zone:'timezone',baseline:'baseline',increase:'increase',minimum:'minimum'};
            if (bExternal) Object.assign(oFields,{server:'server',url:'url',topic:'topic'});
            for (const [sId,sKey] of Object.entries(oFields)) fnField(sId).value = oValues[sKey];
            if (!oData.saved) fnField('zone').value = Intl.DateTimeFormat().resolvedOptions().timeZone || 'UTC';
            for (let nLevel=0;nLevel<5;nLevel++) fnField('level-'+nLevel).checked = oValues.levels.includes(nLevel);
            if (bExternal) {
                fnField('token').value = '';
                fnField('token').placeholder = oData.hasToken ? '••••••••' : '';
                fnField('remove').checked = false;
                fnField('remove-row').hidden = !oData.hasToken;
            }
            fnField('state').hidden = !oValues.enabled;
            fnField('pending').textContent = String(oData.pending);
            fnField('pending-row').hidden = oValues.mode === 'daily';
            fnField('window-row').hidden = oValues.mode === 'batch' && !oValues.alarm;
            fnField('window').textContent = String(oData.windowCount ?? 0);
            fnField('last').textContent = fnNtfyDate(oData.lastSent,oValues.timezone);
            fnField('next-row').hidden = oValues.mode === 'batch' && !oValues.alarm;
            fnField('next').textContent = fnNtfyDate(oData.nextDaily,oValues.timezone);
            fnField('retry-row').hidden = !oData.retryAt;
            fnField('retry').textContent = fnNtfyDate(oData.retryAt,oValues.timezone);
            fnField('gap').hidden = !oValues.enabled || !oData.gap;
            const oStatuses = {ready:'Notifications ready.',sent:bExternal?'Notification accepted by server.':'Notification sent to Nextcloud.',failed:'Notification failed; retry scheduled.',
                sending:'Notification delivery pending.',collection:'Waiting for statistics collection.'};
            fnField('status').textContent = oValues.enabled ? fnT(oStatuses[oData.status] || 'Notifications ready.') : fnT('Automatic notifications disabled.');
            bProfileDirty = false;
            bProfileLoaded = true;
            fnControls();
        }


        // -------------------------------------------------------------------
        /**
         * Načte profil na vyžádání, bez automatického přepsání neuloženého formuláře.
         * @param {boolean} bForce Výslovné obnovení.
         * @returns {Promise<void>}
         */
        async function fnLoad(bForce=false) {
            if (bProfileBusy || (bProfileDirty && !bForce)) return;
            bProfileBusy = true;
            fnControls();
            try {
                fnDisplay(await fnStatsApi(sEndpoint));
            } catch (oError) {
                fnField('status').textContent = oError.message;
            } finally {
                bProfileBusy = false;
                fnControls();
            }
        }


        // -------------------------------------------------------------------
        /**
         * Označí změněné nastavení a vyžádá uložení před testovacím odesláním.
         * @returns {void}
         */
        function fnChanged() {
            if (!bProfileLoaded || bProfileBusy) return;
            bProfileDirty = true;
            fnControls();
        }


        // -------------------------------------------------------------------
        /**
         * Uloží celý validovaný profil přes interní API, nikoli do prohlížeče.
         * @returns {Promise<void>}
         */
        async function fnSave() {
            if (!bProfileLoaded || bProfileBusy) return;
            const oValues = {
                enabled:fnField('enabled').checked,
                levels:aLevels.map((sLevel,nLevel)=>nLevel).filter(nLevel=>fnField('level-'+nLevel).checked),
                mode:fnField('mode').value,quietMinutes:Number(fnField('quiet').value),maxMinutes:Number(fnField('max').value),
                dailyTime:fnField('time').value,timezone:fnField('zone').value.trim(),alarm:fnField('alarm').checked,
                baseline:Number(fnField('baseline').value),increase:Number(fnField('increase').value),
                minimum:Number(fnField('minimum').value),dailyAfterAlarm:fnField('after').checked
            };
            if (bExternal) Object.assign(oValues,{server:fnField('server').value,url:fnField('url').value.trim(),
                topic:fnField('topic').value.trim(),allowLocal:fnField('local').checked});
            if (oValues.quietMinutes > oValues.maxMinutes || (oValues.enabled && (!oValues.levels.length
                || (bExternal && (!oValues.topic || (oValues.server === 'private' && !oValues.url)))))) {
                fnField('status').textContent = fnT('Invalid notification settings.');
                return;
            }
            try {
                new Intl.DateTimeFormat(undefined,{timeZone:oValues.timezone});
            } catch {
                fnField('status').textContent = fnT('Invalid notification settings.');
                return;
            }
            bProfileBusy = true;
            fnControls();
            try {
                const oBody = {values:oValues};
                if (bExternal) Object.assign(oBody,{token:fnField('token').value,removeToken:fnField('remove').checked});
                const oData = await fnStatsApi(sEndpoint,'PUT',oBody);
                fnDisplay(oData);
                fnField('status').textContent = fnT('Settings saved.');
            } catch (oError) {
                fnField('status').textContent = oError.message;
            } finally {
                bProfileBusy = false;
                fnControls();
            }
        }


        // -------------------------------------------------------------------
        /**
         * Odešle test výhradně na uložený cíl; nevkládá logová data do requestu.
         * @returns {Promise<void>}
         */
        async function fnTest() {
            if (fnField('test').disabled) return;
            bProfileBusy = true;
            fnControls();
            try {
                const oData = await fnStatsApi(sEndpoint+'/test','POST',{});
                fnField('status').textContent = fnT(bExternal ? (oData.ok?'Test accepted by NTFY server.':'Test failed. Check the server, topic and token.') : (oData.ok?'Test sent to Nextcloud. Check your notification bell.':'Test failed. Check that the Nextcloud Notifications app is enabled.'));
            } catch (oError) {
                fnField('status').textContent = oError.message;
            } finally {
                bProfileBusy = false;
                fnControls();
            }
        }


        // -------------------------------------------------------------------
        /**
         * Připojí události formuláře kanálu jednou při inicializaci hlavního rozhraní.
         * @returns {void}
         */
        function fnInit() {
            fnField('form').addEventListener('submit',oEvent=>{oEvent.preventDefault();fnSave();});
            fnField('form').addEventListener('input',oEvent=>{if(oEvent.target!==fnField('all')) fnChanged();});
            fnField('all').addEventListener('change',()=>{
                for (let nLevel=0;nLevel<5;nLevel++) fnField('level-'+nLevel).checked = fnField('all').checked;
                fnChanged();
            });
            if (bExternal) {
                fnField('remove').addEventListener('change',()=>{
                    if (fnField('remove').checked) fnField('token').value = '';
                    fnChanged();
                });
                fnField('token').addEventListener('input',()=>{
                    if (fnField('token').value) fnField('remove').checked = false;
                });
            }
            fnField('test').onclick = fnTest;
            fnField('refresh').onclick = ()=>fnLoad(true);
        }


        return {init:fnInit,load:fnLoad};
    }


    // -------------------------------------------------------------------
    /**
     * Vykreslí čas plánu v jeho pásmu; nikdy nevyhodnotí uživatelský text jako HTML.
     * @param {number} nTime Unix sekundy.
     * @param {string} sZone Pásmo plánu.
     * @returns {string} Čas nebo pomlčka.
     */
    function fnMaintenanceDate(nTime,sZone) {
        try { return fnNtfyDate(nTime,sZone); }
        catch { return '–'; }
    }


    // -------------------------------------------------------------------
    /**
     * Bezpečně vloží dvojici popisek/hodnota do karty.
     * @param {HTMLElement} hParent Rodič.
     * @param {string} sLabel Lokalizační klíč.
     * @param {string|number} mValue Zobrazená hodnota.
     * @returns {void}
     */
    function fnMaintenanceLine(hParent,sLabel,mValue) {
        const hLine = document.createElement('div'), hLabel = document.createElement('span'), hValue = document.createElement('strong');
        hLabel.textContent = fnT(sLabel);
        hValue.textContent = mValue === null || mValue === undefined ? '–' : String(mValue);
        hLine.append(hLabel,hValue);
        hParent.append(hLine);
    }


    // -------------------------------------------------------------------
    /**
     * Vykreslí seznam plánů včetně příštího termínu a výsledku posledního běhu.
     * @returns {void}
     */
    function fnRenderMaintenance() {
        const hList = fnEl('maintenance-list');
        hList.replaceChildren();
        fnEl('maintenance-count').textContent = bMaintenanceLoaded ? aMaintenancePlans.length + ' / ' + nMaintenanceLimit : '';
        if (bMaintenanceLoaded && !aMaintenancePlans.length) {
            const hEmpty = document.createElement('p');
            hEmpty.className = 'hc-log-muted';
            hEmpty.textContent = fnT('No maintenance plans.');
            hList.append(hEmpty);
        }
        for (const oPlan of aMaintenancePlans) {
            const oValues = oPlan.values;
            const hCard = document.createElement('article');
            hCard.className = 'hc-log-maintenance-card';
            const hHead = document.createElement('div'), hName = document.createElement('strong'), hState = document.createElement('span');
            hHead.className = 'hc-log-maintenance-head';
            hName.textContent = oValues.name;
            hState.textContent = fnT(oValues.enabled ? 'Plan enabled' : 'Plan paused');
            hState.className = 'hc-log-maintenance-state' + (oValues.enabled ? ' is-active' : '');
            hHead.append(hName,hState);
            const hLevels = document.createElement('div');
            hLevels.className = 'hc-log-maintenance-chips';
            for (const nLevel of oValues.levels) {
                const hChip = document.createElement('span');
                hChip.textContent = fnT(aLevels[nLevel]);
                hChip.style.backgroundColor = oSettings['color'+nLevel];
                hChip.style.color = fnContrast(oSettings['color'+nLevel]);
                hLevels.append(hChip);
            }
            const hDescription = document.createElement('div');
            hDescription.className = 'hc-log-maintenance-details';
            fnMaintenanceLine(hDescription,'Action',fnT(oMaintenanceActions[oValues.action]));
            const sFrequency = oValues.frequency === 'daily' ? fnT('Daily') : fnT('Weekly') + ' · ' + fnT(aMaintenanceDays[oValues.weekday-1]);
            fnMaintenanceLine(hDescription,'Frequency',sFrequency+' · '+oValues.time+' ('+oValues.timezone+')');
            fnMaintenanceLine(hDescription,'Next run',fnMaintenanceDate(oPlan.next,oValues.timezone));
            if (oPlan.last) {
                const oLast = oPlan.last;
                const oStatuses = {running:'Running',ok:'Completed',failed:'Failed',interrupted:'Interrupted'};
                fnMaintenanceLine(hDescription,'Last run',fnMaintenanceDate(oLast.started,oValues.timezone) + ' · ' + fnT(oStatuses[oLast.status] ?? 'Failed'));
                if (oLast.matched !== null && oLast.matched !== undefined) fnMaintenanceLine(hDescription,'Matching records',oLast.matched);
                if (oLast.removed !== null && oLast.removed !== undefined) fnMaintenanceLine(hDescription,'Removed records',oLast.removed);
                if (oLast.skipped !== null && oLast.skipped !== undefined) fnMaintenanceLine(hDescription,'Skipped records',oLast.skipped);
                if (oLast.backup) fnMaintenanceLine(hDescription,'Backup',oLast.backup);
                if (oLast.recovery) fnMaintenanceLine(hDescription,'Recovery file',oLast.recovery);
                if (oLast.error || oLast.warning) {
                    const hWarning = document.createElement('p');
                    hWarning.className = 'hc-log-cleanup-warning';
                    hWarning.textContent = fnT(oLast.error || 'Maintenance run needs review.');
                    hDescription.append(hWarning);
                }
            } else fnMaintenanceLine(hDescription,'Last run','–');
            const hActions = document.createElement('div');
            hActions.className = 'hc-log-maintenance-actions';
            const hEdit = document.createElement('button'), hDelete = document.createElement('button');
            hEdit.type = hDelete.type = 'button';
            hEdit.textContent = fnT('Edit plan'); hDelete.textContent = fnT('Remove plan');
            hEdit.disabled = hDelete.disabled = bMaintenanceBusy || !fnEl('maintenance-form').hidden;
            hEdit.onclick = () => fnEditMaintenance(oPlan);
            hDelete.onclick = () => fnRemoveMaintenance(oPlan);
            hActions.append(hEdit,hDelete);
            hCard.append(hHead,hLevels,hDescription,hActions);
            hList.append(hCard);
        }
    }


    // -------------------------------------------------------------------
    /**
     * Aktualizuje dostupnost a povinné potvrzení podle zvolené akce.
     * @returns {void}
     */
    function fnMaintenanceControls() {
        const bOpen = !fnEl('maintenance-form').hidden;
        const bConfirm = fnEl('maintenance-enabled').checked && fnEl('maintenance-action').value !== 'backup';
        fnEl('maintenance-weekday-row').hidden = fnEl('maintenance-frequency').value !== 'weekly';
        fnEl('maintenance-confirmation').hidden = !bConfirm;
        if (!bConfirm) fnEl('maintenance-confirm').checked = false;
        fnEl('maintenance-fields').disabled = bMaintenanceBusy;
        fnEl('maintenance-save').disabled = bMaintenanceBusy || (bConfirm && !fnEl('maintenance-confirm').checked);
        fnEl('maintenance-add').disabled = bMaintenanceBusy || !bMaintenanceLoaded || bOpen || aMaintenancePlans.length >= nMaintenanceLimit;
        fnEl('maintenance-refresh').disabled = bMaintenanceBusy || bOpen;
    }


    // -------------------------------------------------------------------
    /**
     * Zpracuje odpověď seznamu a odmítne neúplný výsledek.
     * @param {object} oData Odpověď API.
     * @returns {void}
     */
    function fnAcceptMaintenance(oData) {
        if (!Array.isArray(oData.plans) || !Number.isInteger(oData.limit) || oData.limit < 1 ||
            oData.plans.length > oData.limit || oData.plans.some(oPlan => !oPlan?.values || !Array.isArray(oPlan.values.levels) ||
            !Object.hasOwn(oMaintenanceActions,oPlan.values.action))) throw new Error(fnT('Maintenance unavailable.'));
        aMaintenancePlans = oData.plans;
        nMaintenanceLimit = oData.limit;
        bMaintenanceLoaded = true;
    }


    // -------------------------------------------------------------------
    /**
     * Načte uložené plány. Rozpracovaný formulář nikdy nepřepisuje.
     * @returns {Promise<void>}
     */
    async function fnLoadMaintenance() {
        if (bMaintenanceBusy || !fnEl('maintenance-form').hidden) return;
        bMaintenanceBusy = true; fnMaintenanceControls(); fnRenderMaintenance();
        try {
            fnAcceptMaintenance(await fnStatsApi('maintenance-plans'));
            fnEl('maintenance-status').textContent = '';
        } catch (oError) {
            bMaintenanceLoaded = false; aMaintenancePlans = [];
            fnEl('maintenance-status').textContent = oError.message;
        } finally { bMaintenanceBusy = false; fnMaintenanceControls(); fnRenderMaintenance(); }
    }


    // -------------------------------------------------------------------
    /**
     * Otevře čistý nový nebo existující plán.
     * @param {object|null} oPlan Existující plán.
     * @returns {void}
     */
    function fnEditMaintenance(oPlan=null) {
        if (bMaintenanceBusy || !bMaintenanceLoaded || !fnEl('maintenance-form').hidden) return;
        oMaintenanceEdit = oPlan;
        const oValues = oPlan?.values ?? {name:'',enabled:false,levels:[],action:'backup',frequency:'weekly',weekday:1,time:'03:00',
            timezone:Intl.DateTimeFormat().resolvedOptions().timeZone || 'UTC'};
        fnEl('maintenance-edit-title').textContent = fnT(oPlan ? 'Edit plan' : 'Add plan');
        for (const sKey of ['name','action','frequency','weekday','time','timezone']) fnEl('maintenance-'+sKey).value = String(oValues[sKey]);
        fnEl('maintenance-enabled').checked = oValues.enabled;
        for (let nLevel=0;nLevel<5;++nLevel) fnEl('maintenance-level-'+nLevel).checked = oValues.levels.includes(nLevel);
        fnEl('maintenance-confirm').checked = false;
        fnEl('maintenance-status').textContent = '';
        fnEl('maintenance-form').hidden = false;
        fnMaintenanceControls(); fnRenderMaintenance(); fnEl('maintenance-name').focus();
    }


    // -------------------------------------------------------------------
    /**
     * Zavře formulář bez změny uložených dat.
     * @returns {void}
     */
    function fnCloseMaintenance() {
        oMaintenanceEdit = null;
        fnEl('maintenance-form').hidden = true;
        fnEl('maintenance-confirm').checked = false;
        fnMaintenanceControls(); fnRenderMaintenance();
    }


    // -------------------------------------------------------------------
    /**
     * Uloží pouze konfiguraci; server provede první běh až v příštím termínu.
     * @param {Event} oEvent Odeslání formuláře.
     * @returns {Promise<void>}
     */
    async function fnSaveMaintenance(oEvent) {
        oEvent.preventDefault();
        if (bMaintenanceBusy || fnEl('maintenance-form').hidden) return;
        const aSelected = aLevels.map((sLevel,nLevel)=>nLevel).filter(nLevel=>fnEl('maintenance-level-'+nLevel).checked);
        const oValues = {name:fnEl('maintenance-name').value.trim(),enabled:fnEl('maintenance-enabled').checked,levels:aSelected,
            action:fnEl('maintenance-action').value,frequency:fnEl('maintenance-frequency').value,weekday:Number(fnEl('maintenance-weekday').value),
            time:fnEl('maintenance-time').value,timezone:fnEl('maintenance-timezone').value.trim()};
        if (!aSelected.length) { fnEl('maintenance-status').textContent = fnT('Select at least one level.'); return; }
        if (!oValues.name || !oValues.time || !oValues.timezone || (oValues.enabled && oValues.action !== 'backup' && !fnEl('maintenance-confirm').checked)) {
            fnEl('maintenance-status').textContent = fnT('Invalid maintenance plan.'); return;
        }
        bMaintenanceBusy = true; fnMaintenanceControls(); fnRenderMaintenance();
        try {
            fnAcceptMaintenance(await fnStatsApi('maintenance-plans','PUT',{id:oMaintenanceEdit?.id ?? '',revision:oMaintenanceEdit?.revision ?? 0,
                values:oValues,confirmed:fnEl('maintenance-confirm').checked}));
            fnCloseMaintenance();
            fnEl('maintenance-status').textContent = fnT('Settings saved.');
        } catch (oError) { fnEl('maintenance-status').textContent = oError.message; }
        finally { bMaintenanceBusy = false; fnMaintenanceControls(); fnRenderMaintenance(); }
    }


    // -------------------------------------------------------------------
    /**
     * Odstraní jen plán po potvrzení, nikdy jeho log nebo zálohy.
     * @param {object} oPlan Plán.
     * @returns {Promise<void>}
     */
    async function fnRemoveMaintenance(oPlan) {
        if (bMaintenanceBusy || !fnEl('maintenance-form').hidden || !window.confirm(fnT('Remove this plan? Existing backups remain.'))) return;
        bMaintenanceBusy = true; fnMaintenanceControls(); fnRenderMaintenance();
        try {
            fnAcceptMaintenance(await fnStatsApi('maintenance-plans/remove','POST',{id:oPlan.id,revision:oPlan.revision}));
            fnEl('maintenance-status').textContent = fnT('Settings saved.');
        } catch (oError) { fnEl('maintenance-status').textContent = oError.message; }
        finally { bMaintenanceBusy = false; fnMaintenanceControls(); fnRenderMaintenance(); }
    }


    // -------------------------------------------------------------------
    /**
     * Napojí formulář a resetuje potvrzení při každé změně parametrů.
     * @returns {void}
     */
    function fnInitMaintenance() {
        fnEl('maintenance-add').onclick = () => fnEditMaintenance();
        fnEl('maintenance-refresh').onclick = fnLoadMaintenance;
        fnEl('maintenance-cancel').onclick = fnCloseMaintenance;
        fnEl('maintenance-form').onsubmit = fnSaveMaintenance;
        fnEl('maintenance-form').addEventListener('input',oEvent => {
            if (oEvent.target !== fnEl('maintenance-confirm')) fnEl('maintenance-confirm').checked = false;
            fnMaintenanceControls();
        });
        fnMaintenanceControls();
    }


    // -------------------------------------------------------------------
    /** Načte globální předvolbu bez přepisování již zvolené operace. @returns {Promise<void>} Stav načtení. */
    async function fnLoadPolicy() {
        try {
            const oPolicy=await fnStatsApi('cleanup-policy');
            if(typeof oPolicy.backup!=='boolean' || !Number.isInteger(oPolicy.limit)) throw new Error('Invalid policy');
            oCleanupPolicy=oPolicy;
            fnEl('policy-backup').checked=oCleanupPolicy.backup;
            fnEl('policy-limit').value=oCleanupPolicy.limit;
            fnEl('cleanup-backup').checked=oCleanupPolicy.backup;
            fnEl('cleanup-no-backup').checked=!oCleanupPolicy.backup;
            fnCleanupControls();
        } catch { fnEl('policy-status').textContent=fnT('Statistics unavailable.'); }
    }


    // -------------------------------------------------------------------
    /** Uloží globální nastavení, nikoli osobní předvolbu. @returns {Promise<void>} Stav. */
    async function fnSavePolicy() {
        if (bBusy || bSaving || bPolicyBusy) return;
        const nLimit=Number(fnEl('policy-limit').value);
        if (!Number.isInteger(nLimit) || nLimit<1 || nLimit>100) {fnEl('policy-status').textContent=fnT('Invalid filter.');return;}
        bPolicyBusy=true;fnCleanupControls();
        try {
            oCleanupPolicy=await fnStatsApi('cleanup-policy','PUT',{backup:fnEl('policy-backup').checked,limit:nLimit});
            fnEl('cleanup-backup').checked=oCleanupPolicy.backup;
            fnEl('cleanup-no-backup').checked=!oCleanupPolicy.backup;
            fnClearCleanupConfirmations();
            fnEl('policy-status').textContent=fnT('Settings saved.')+(oCleanupPolicy.retentionWarning?' · '+fnT('Backup retention needs review.'):'');
        } catch (oError) {fnEl('policy-status').textContent=oError.message;}
        finally {bPolicyBusy=false;fnCleanupControls();}
    }


    // -------------------------------------------------------------------
    /** Otevře samostatnou kartu historie přes společný Core dialog. @returns {void} */
    function fnOpenStatistics() {
        fnMenu(false);
        const hStats=fnEl('statistics');
        if (!fnEl('stat-from').value) {
            const oToday=new Date();
            const oFrom=new Date(oToday.getTime()-29*86400000);
            fnEl('stat-from').value=oFrom.toISOString().slice(0,10);
            fnEl('stat-to').value=oToday.toISOString().slice(0,10);
        }
        oCore.dialogs.open({title:fnT('Statistics'),content:hStats,size:'large',closeLabel:fnT('Close'),onClose:()=>fnEl('statistics-host').append(hStats)});
        fnLoadStatistics(true);
    }


    // -------------------------------------------------------------------
    /** Vrátí součet úrovní. @param {number[]} aCounts Počty. @returns {number} Celkem. */
    function fnStatTotal(aCounts) {return aCounts.reduce((nSum,nCount)=>nSum+Number(nCount),0);}


    // -------------------------------------------------------------------
    /** Přeloží známý typ automatické události; název a verzi ponechá. @param {string} sEvent Identifikovaný text. @returns {string} Popisek. */
    function fnStatEventLabel(sEvent) {
        if(sEvent.startsWith('Observed version: ')) return fnT('Observed version change:')+' '+sEvent.slice(18);
        if(sEvent.startsWith('App: ')) return fnT('Application')+': '+sEvent.slice(5);
        if(sEvent==='Maintenance: enabled') return fnT('Maintenance enabled');
        if(sEvent==='Maintenance: disabled') return fnT('Maintenance disabled');
        if(sEvent.endsWith(' (start)')) return fnT('Upgrade started')+' · '+sEvent.slice(0,-8);
        return sEvent;
    }


    // -------------------------------------------------------------------
    /** Zobrazí souhrn, denní sloupcový graf a tabulku. Všechen text je vkládán bezpečně. @param {object} oData Historie. @param {string} sFrom První den. @param {string} sTo Poslední den. @returns {void} */
    function fnRenderStatistics(oData,sFrom,sTo) {
        const aDays=[];
        const nFrom=Date.parse(sFrom+'T00:00:00Z'), nTo=Date.parse(sTo+'T00:00:00Z');
        const sStarted=oData.started?new Date(oData.started*1000).toISOString().slice(0,10):'';
        for (let nTime=nFrom;nTime<=nTo;nTime+=86400000) {
            const sDay=new Date(nTime).toISOString().slice(0,10);
            const oDay=oData.days?.[sDay];
            const bKnown=Boolean(oDay?.counts?.some(nCount=>nCount>0)) || Boolean(sStarted && sDay>=sStarted && sDay<=new Date().toISOString().slice(0,10));
            aDays.push({...oDay,day:sDay,counts:oDay?.counts??[0,0,0,0,0],note:oDay?.note??'',events:oDay?.events??[],known:bKnown});
        }
        const aTotals=[0,0,0,0,0];
        for (const oDay of aDays) oDay.counts.forEach((nCount,nLevel)=>aTotals[nLevel]+=Number(nCount));
        const hTotals=fnEl('stat-totals'); hTotals.replaceChildren();
        [fnT('Total'),...aLevels.map(sLevel=>fnT(sLevel))].forEach((sLabel,nIndex)=>{
            const hItem=document.createElement('span');
            hItem.className='hc-log-stat-total';
            if(nIndex) hItem.style.borderColor=oSettings['color'+(nIndex-1)];
            hItem.textContent=sLabel+': '+(nIndex?aTotals[nIndex-1]:fnStatTotal(aTotals)).toLocaleString();
            hTotals.append(hItem);
        });
        const hChart=fnEl('stat-chart'); hChart.replaceChildren();
        const nMax=Math.max(1,...aDays.map(oDay=>fnStatTotal(oDay.counts)));
        fnEl('stat-axis-from').textContent=sFrom;
        fnEl('stat-axis-to').textContent=sTo;
        fnEl('stat-axis-max').textContent=fnT('Total')+' ↑ '+nMax.toLocaleString();
        const hBody=fnEl('stat-rows');hBody.replaceChildren();
        for (const oDay of aDays) {
            const hColumn=document.createElement('div');hColumn.className='hc-log-stat-column';
            hColumn.title=oDay.day+' · '+(oDay.known?fnStatTotal(oDay.counts).toLocaleString():'–');
            if(oDay.known) for(let nLevel=4;nLevel>=0;nLevel--) {
                const hSegment=document.createElement('div');hSegment.style.height=(oDay.counts[nLevel]/nMax*100)+'%';hSegment.style.background=oSettings['color'+nLevel];hColumn.append(hSegment);
            }
            else hColumn.classList.add('hc-log-stat-unknown');
            hChart.append(hColumn);
        }
        for(const oDay of aDays.slice().reverse()) {
            const hRow=hBody.insertRow();
            hRow.insertCell().textContent=oDay.day;
            for(const nCount of [...oDay.counts,fnStatTotal(oDay.counts)]) hRow.insertCell().textContent=oDay.known?Number(nCount).toLocaleString():'–';
            const hNote=hRow.insertCell();
            if(oDay.note) {const hText=document.createElement('div');hText.className='hc-log-stat-note';hText.textContent=oDay.note;hNote.append(hText);}
            for(const sEvent of oDay.events) {const hEvent=document.createElement('div');hEvent.className='hc-log-stat-event';hEvent.textContent=fnT('Detected:')+' '+fnStatEventLabel(sEvent);hNote.append(hEvent);}
            const hButton=document.createElement('button');hButton.type='button';hButton.textContent=fnT('Edit note');hButton.onclick=()=>fnEditNote(oDay);hNote.append(hButton);
        }
        hChart.setAttribute('aria-label',fnT('Daily log counts')+' · '+sFrom+' – '+sTo);
    }


    // -------------------------------------------------------------------
    /** Importuje novou dávku na vyžádání, historii načte i při nedostupném logu. @param {boolean} bCollect Import. @returns {Promise<void>} Stav. */
    async function fnLoadStatistics(bCollect) {
        if(bStatBusy) return;
        const sFrom=fnEl('stat-from').value,sTo=fnEl('stat-to').value;
        if(!sFrom || !sTo || sFrom>sTo || Date.parse(sTo)-Date.parse(sFrom)>366*86400000) {fnEl('stat-status').textContent=fnT('Invalid filter.');return;}
        bStatBusy=true;
        for(const sId of ['stat-load','stat-collect','stat-note-save','stat-from','stat-to']) fnEl(sId).disabled=true;
        fnEl('stat-status').textContent=fnT('Loading…');
        let sWarning='';
        try {
            if(bCollect) try {await fnStatsApi('statistics/collect','POST',{});} catch {sWarning=fnT('Statistics unavailable.');}
            const oData=await fnStatsApi('statistics?'+new URLSearchParams({from:sFrom,to:sTo}));
            fnRenderStatistics(oData,sFrom,sTo);
            if(sNoteDay && (sNoteDay<sFrom || sNoteDay>sTo)) fnEl('stat-note-edit').hidden=true;
            const aStatus=[oData.updated?fnT('Last updated')+': '+new Date(oData.updated*1000).toLocaleString():fnT('No collected history yet.')];
            if(oData.gap) aStatus.push(fnT('Possible gap: log changed or rotated before collection.')+(oData.gapAt?' '+new Date(oData.gapAt*1000).toLocaleString():''));
            if(oData.remaining) aStatus.push(fnT('Bytes awaiting collection')+': '+Number(oData.remaining).toLocaleString());
            if(oData.skipped) aStatus.push(fnT('Skipped records')+': '+Number(oData.skipped).toLocaleString());
            if(sWarning) aStatus.push(sWarning);
            fnEl('stat-status').textContent=aStatus.join(' · ');
        } catch(oError) {fnEl('stat-status').textContent=oError.message;}
        finally {bStatBusy=false;for(const sId of ['stat-load','stat-collect','stat-note-save','stat-from','stat-to']) fnEl(sId).disabled=false;}
    }


    // -------------------------------------------------------------------
    /** Otevře editor konkrétního dne. @param {object} oDay Den. @returns {void} */
    function fnEditNote(oDay) {
        if(bStatBusy) return;
        sNoteDay=oDay.day;
        fnEl('stat-note-day').textContent=sNoteDay;
        fnEl('stat-note').value=oDay.note;
        fnEl('stat-note-status').textContent='';
        fnEl('stat-note-edit').hidden=false;
        fnEl('stat-note').focus();
    }


    // -------------------------------------------------------------------
    /** Uloží ruční poznámku, automatické události ponechá beze změny. @returns {Promise<void>} Stav. */
    async function fnSaveNote() {
        if(bStatBusy || !sNoteDay) return;
        bStatBusy=true;fnEl('stat-note-save').disabled=true;
        try {
            await fnStatsApi('statistics/note','PUT',{day:sNoteDay,note:fnEl('stat-note').value});
            fnEl('stat-note-edit').hidden=true;
        } catch(oError) {fnEl('stat-note-status').textContent=oError.message;return;}
        finally {bStatBusy=false;fnEl('stat-note-save').disabled=false;}
        await fnLoadStatistics(false);
    }


    // -------------------------------------------------------------------
    /** Inicializuje rozhraní a registruje sdílené Core. @returns {Promise<void>} Stav inicializace. */
    // -------------------------------------------------------------------
    /**
     * Samostatný globální profil externích logů a jeho stav.
     * @returns {object} Inicializace a načtení.
     */
    function fnExternalLoggingForm() {
        const fnField = sName => fnEl('forward-'+sName);
        const aText = ['transport','host','source','apps','url','header'];
        const aBool = ['enabled','allowLocal','allowHttp'];
        let oLoaded=null, bBusy=false, bDirty=false;
        const oResults={ready:'Ready',sending:'Sending',accepted:'HTTP accepted',sent:'Written to socket',failed:'Transfer failed',oversized:'UDP message too large'};

        // -------------------------------------------------------------------
        /** Nastaví dostupnost akcí a příslušné vstupy. */
        function fnControls() {
            const bGelf=fnField('transport').value==='gelf';
            fnField('syslog').hidden=bGelf;fnField('gelf').hidden=!bGelf;
            fnField('url').disabled=!bGelf;fnField('secret').disabled=!bGelf;
            fnField('remove-row').hidden=!bGelf || !oLoaded?.hasSecret;
            fnField('move-row').hidden=!oLoaded || oLoaded.settings.enabled || !oLoaded.status.pending || fnField('enabled').checked;
            fnField('fields').disabled=bBusy || !oLoaded;
            fnField('test').disabled=bBusy || bDirty || !oLoaded || !(bGelf?oLoaded.settings.url:oLoaded.settings.host);
            fnField('purge').disabled=bBusy || bDirty || !oLoaded || oLoaded.settings.enabled || !oLoaded.status.pending;
            fnField('save').disabled=bBusy || !oLoaded || !bDirty || (fnField('enabled').checked && !fnField('confirm').checked);
            fnField('refresh').disabled=bBusy;
            const nSelected=aLevels.filter((sLevel,nLevel)=>fnField('level-'+nLevel).checked).length;
            fnField('all').checked=nSelected===5;fnField('all').indeterminate=nSelected>0 && nSelected<5;
        }

        // -------------------------------------------------------------------
        /** Zobrazí uložený profil bez citlivého textu. @param {object} oData Odpověď. */
        function fnAccept(oData) {
            oLoaded=oData;bDirty=false;
            for (const sKey of aText) fnField(sKey).value=oData.settings[sKey];
            for (const sKey of aBool) fnField(sKey).checked=oData.settings[sKey];
            for (const sKey of ['port','facility']) fnField(sKey).value=String(oData.settings[sKey]);
            for (let nLevel=0;nLevel<5;++nLevel) fnField('level-'+nLevel).checked=oData.settings.levels.includes(nLevel);
            fnField('secret').value='';fnField('remove').checked=false;fnField('confirm').checked=false;fnField('move').checked=false;
            const oState=oData.status;
            for (const sKey of ['pending','sent','skipped','discarded']) fnField(sKey).textContent=Number(oState[sKey]).toLocaleString();
            fnField('size').textContent=(oState.bytes/1048576).toFixed(2)+' MiB';
            fnField('last').textContent=fnNtfyDate(oState.lastSent,Intl.DateTimeFormat().resolvedOptions().timeZone);
            fnField('retry').textContent=fnNtfyDate(oState.retryAt,Intl.DateTimeFormat().resolvedOptions().timeZone);
            fnField('result').textContent=fnT(oResults[oState.lastResult] || 'Transfer failed');
            fnField('gap').hidden=!oState.gap;fnField('blocked').hidden=!oState.blocked;fnField('state').hidden=false;
        }

        // -------------------------------------------------------------------
        /** Provede API operaci a obnoví stav. @param {string} sSuffix Cesta. @param {string} sMethod Metoda. @param {object|null} oBody Data. */
        async function fnAction(sSuffix='',sMethod='GET',oBody=null) {
            if (bBusy) return;
            bBusy=true;fnControls();
            try {
                const oData=await fnStatsApi('external-logging'+sSuffix,sMethod,oBody);
                fnAccept(oData);
                fnField('status').textContent=sSuffix==='/test'?fnT(oResults[oData.testResult] || 'Transfer failed'):sMethod==='GET'?'':fnT('Settings saved.');
            } catch (oError) {fnField('status').textContent=oError.message;}
            finally {bBusy=false;fnControls();}
        }

        // -------------------------------------------------------------------
        /** Načte profil, při přepnutí karty nezahazuje rozepsanou změnu. */
        function fnLoad() {if (!bDirty) fnAction();}

        // -------------------------------------------------------------------
        /** Zpracuje formulář a explicitní souhlas. @param {Event} oEvent Událost. */
        function fnSave(oEvent) {
            oEvent.preventDefault();
            const oValues={};
            for (const sKey of aText) oValues[sKey]=fnField(sKey).value.trim();
            for (const sKey of aBool) oValues[sKey]=fnField(sKey).checked;
            for (const sKey of ['port','facility']) oValues[sKey]=Number(fnField(sKey).value);
            oValues.levels=aLevels.map((sLevel,nLevel)=>nLevel).filter(nLevel=>fnField('level-'+nLevel).checked);
            if (oValues.transport!=='gelf') {oValues.url='';oValues.header='';oValues.allowLocal=false;oValues.allowHttp=false;}
            else {oValues.host='';}
            fnAction('','PUT',{values:oValues,secret:oValues.transport==='gelf'?fnField('secret').value:'',removeSecret:oValues.transport!=='gelf'||fnField('remove').checked,confirmed:fnField('confirm').checked,movePending:!fnField('move-row').hidden && fnField('move').checked});
        }

        // -------------------------------------------------------------------
        /** Připojí události a načte pouze při otevření karty. */
        function fnInitForward() {
            fnField('form').onsubmit=fnSave;
            fnField('form').addEventListener('input',oEvent=>{
                if (oEvent.target===fnField('all')) for (let nLevel=0;nLevel<5;++nLevel) fnField('level-'+nLevel).checked=fnField('all').checked;
                if (oEvent.target!==fnField('confirm') && oEvent.target!==fnField('move')) {bDirty=true;fnField('confirm').checked=false;fnField('move').checked=false;}
                fnControls();
            });
            fnField('refresh').onclick=()=>{if (!bDirty || window.confirm(fnT('Discard unsaved changes?'))) fnAction();};
            fnField('test').onclick=()=>fnAction('/test','POST',{});
            fnField('purge').onclick=()=>{if (window.confirm(fnT('Discard pending queue? Original log entries are not deleted.'))) fnAction('/purge','POST',{confirmed:true});};
        }
        return {load:fnLoad,init:fnInitForward};
    }
    const oExternalLoggingForm=fnExternalLoggingForm();


    // -------------------------------------------------------------------
    /**
     * Připojí pouze čtecí dialog registrovaných úloh s nezávislými filtry.
     * @returns {object} Inicializace a otevření.
     */
    function fnBackgroundJobsForm() {
        const fnField=sName=>fnEl('jobs-'+sName);
        const oOwnerLabels={core:'Nextcloud core',enabled:'App enabled',disabled:'App disabled',unknown:'Unidentified application'};
        let oApplied=null,nPage=0,nPages=1,bBusy=false;
        const aColumns=['app','class','start','check','reserve','duration'];
        const aMin=[160,245,125,125,125,100],aWeights=[.18,.40,.12,.12,.12,.06];
        const nMax=1800,nMinTotal=aMin.reduce((nSum,nWidth)=>nSum+nWidth,0);
        let aWidths=null,bManual=false,nLastFit=0,oObserver=null,oDrag=null,bOpen=false;


        // -------------------------------------------------------------------
        /** Nastaví skutečné šířky a přístupné hodnoty úchytů. @param {number[]} aValues Šířky v pixelech. */
        function fnApplyWidths(aValues) {
            aWidths=aValues.map((nWidth,nIndex)=>Math.max(aMin[nIndex],Math.min(nMax,Math.round(nWidth))));
            for (const [nIndex,sKey] of aColumns.entries()) {
                fnField('col-'+sKey).style.width=aWidths[nIndex]+'px';
                const hGrip=fnField('grip-'+sKey);
                hGrip.setAttribute('aria-valuemin',String(aMin[nIndex]));
                hGrip.setAttribute('aria-valuemax',String(nMax));
                hGrip.setAttribute('aria-valuenow',String(aWidths[nIndex]));
            }
            fnField('table').style.width=aWidths.reduce((nSum,nWidth)=>nSum+nWidth,0)+'px';
        }


        // -------------------------------------------------------------------
        /** Rozdělí dostupnou šířku, ruční nastavení nemění. @param {boolean} bForce Přepočítat i beze změny prostoru. */
        function fnFitColumns(bForce=false) {
            if (bManual) return;
            const nWidth=fnField('table-wrap').clientWidth;
            if (nWidth<=0||(!bForce&&nLastFit===nWidth)) return;
            nLastFit=nWidth;
            const nExtra=Math.max(0,nWidth-nMinTotal);
            const aValues=aMin.map((nMin,nIndex)=>nMin+Math.floor(nExtra*aWeights[nIndex]));
            aValues[aValues.length-1]+=Math.max(0,nWidth-aValues.reduce((nSum,nValue)=>nSum+nValue,0));
            fnApplyWidths(aValues);
        }


        // -------------------------------------------------------------------
        /** Upraví pouze jeden sloupec, ostatní ponechá čitelné. @param {number} nIndex Index. @param {number} nWidth Šířka. */
        function fnResizeColumn(nIndex,nWidth) {
            if (!aWidths) fnFitColumns(true);
            if (!aWidths) return;
            bManual=true;
            const aValues=[...aWidths];aValues[nIndex]=nWidth;fnApplyWidths(aValues);
        }


        // -------------------------------------------------------------------
        /** Ukončí přetahování včetně zrušeného dotyku či zavření dialogu. */
        function fnEndDrag() {
            if (!oDrag) return;
            const {hGrip,nPointerId}=oDrag;oDrag=null;
            delete fnField('table-wrap').dataset.resizing;
            delete hGrip.dataset.dragging;
            if (hGrip.hasPointerCapture(nPointerId)) hGrip.releasePointerCapture(nPointerId);
        }


        // -------------------------------------------------------------------
        /** Připojí myš, dotyk a klávesnici k jednotlivým oddělovačům. */
        function fnInitColumns() {
            for (const [nIndex,sKey] of aColumns.entries()) {
                const hGrip=fnField('grip-'+sKey);
                hGrip.onpointerdown=oEvent=>{
                    if (oEvent.button!==0||oDrag) return;
                    if (!aWidths) fnFitColumns(true);
                    if (!aWidths) return;
                    oEvent.preventDefault();oEvent.stopPropagation();hGrip.focus({preventScroll:true});
                    hGrip.setPointerCapture(oEvent.pointerId);
                    oDrag={hGrip,nPointerId:oEvent.pointerId,nStartX:oEvent.clientX,nStartWidth:aWidths[nIndex]};
                    hGrip.dataset.dragging='true';fnField('table-wrap').dataset.resizing='true';
                };
                hGrip.onpointermove=oEvent=>{
                    if (!oDrag||oDrag.nPointerId!==oEvent.pointerId||oDrag.hGrip!==hGrip) return;
                    fnResizeColumn(nIndex,oDrag.nStartWidth+oEvent.clientX-oDrag.nStartX);
                };
                hGrip.onpointerup=hGrip.onpointercancel=hGrip.onlostpointercapture=oEvent=>{
                    if (oDrag&&oDrag.nPointerId===oEvent.pointerId&&oDrag.hGrip===hGrip) fnEndDrag();
                };
                hGrip.onkeydown=oEvent=>{
                    if (!['ArrowLeft','ArrowRight','Home','End'].includes(oEvent.key)) return;
                    if (!aWidths) fnFitColumns(true);
                    if (!aWidths) return;
                    oEvent.preventDefault();oEvent.stopPropagation();
                    const nStep=oEvent.shiftKey?48:16;
                    const nWidth=oEvent.key==='Home'?aMin[nIndex]:oEvent.key==='End'?nMax:aWidths[nIndex]+(oEvent.key==='ArrowRight'?nStep:-nStep);
                    fnResizeColumn(nIndex,nWidth);
                };
            }
            fnField('reset-columns').onclick=()=>{
                fnEndDrag();bManual=false;fnFitColumns(true);fnField('table-wrap').scrollLeft=0;
            };
        }


        // -------------------------------------------------------------------
        /** Zobrazí datum ve formátu správce, nula není datum. @param {number} nTime Unix sekundy. @returns {string} Datum. */
        function fnJobDate(nTime) {
            if (!(nTime>0)) return '–';
            const oDate=new Date(nTime*1000);
            if (!Number.isFinite(oDate.getTime())) return '–';
            return fnFormatLogTime(oDate.toISOString(),oSettings.timeFormat,oSettings.timeZone);
        }

        // -------------------------------------------------------------------
        /** Vytvoří buňku výhradně z textu API. @param {HTMLElement} hRow Řádek. @param {string} sValue Hodnota. @param {string} sSecond Druhý řádek. @returns {HTMLElement} Buňka. */
        function fnCell(hRow,sValue,sSecond='') {
            const hCell=document.createElement('td');
            const hText=document.createElement('span');hText.textContent=sValue;hCell.append(hText);
            if (sSecond) {const hSmall=document.createElement('small');hSmall.textContent=sSecond;hCell.append(hSmall);}
            hRow.append(hCell);return hCell;
        }

        // -------------------------------------------------------------------
        /** Aktualizuje ovládání a stránkování. */
        function fnControls() {
            for (const sKey of ['search','app','state','sort','direction','refresh']) fnField(sKey).disabled=bBusy;
            fnField('prev').disabled=bBusy||!oApplied||nPage<=0;
            fnField('next').disabled=bBusy||!oApplied||nPage+1>=nPages;
        }

        // -------------------------------------------------------------------
        /** Zobrazí živý stav registru bez interpretace rezervace jako skutečného běhu. @param {object} oData Výsledek. */
        function fnRender(oData) {
            nPage=oData.page;nPages=Math.max(1,Math.ceil(oData.total/oData.pageSize));
            fnField('mode').textContent=({cron:'Cron',ajax:'AJAX',webcron:'Webcron'})[oData.mode]||'–';
            fnField('last-cron').textContent=fnJobDate(oData.lastCron);
            fnField('total').textContent=Number(oData.total).toLocaleString();
            fnField('page').textContent=(nPage+1)+' / '+nPages;
            const hApp=fnField('app');const sSelected=hApp.value;
            hApp.replaceChildren(new Option(fnT('All applications'),''));
            for (const oApp of oData.apps) hApp.append(new Option(oApp.id==='core'?fnT('Nextcloud core'):oApp.name+' ('+oApp.id+')',oApp.id));
            if (sSelected && !oData.apps.some(oApp=>oApp.id===sSelected)) hApp.append(new Option(sSelected,sSelected));
            hApp.value=sSelected;
            const hRows=fnField('rows');hRows.replaceChildren();
            for (const oJob of oData.rows) {
                const hRow=document.createElement('tr');
                const sOwner=fnT(oOwnerLabels[oJob.ownerState]||'Unidentified application');
                const sApp=oJob.appName?(oJob.app==='core'?fnT('Nextcloud core'):oJob.appName):sOwner;
                const hOwner=fnCell(hRow,sApp,oJob.app && oJob.ownerState!=='core'?oJob.app+' · '+sOwner:'');
                hOwner.dataset.owner=oJob.ownerState;
                fnCell(hRow,oJob.class,'ID: '+oJob.id);
                fnCell(hRow,oJob.lastRun>0?fnJobDate(oJob.lastRun):fnT('No recorded start'));
                fnCell(hRow,fnJobDate(oJob.lastChecked));
                fnCell(hRow,fnJobDate(oJob.reservedAt));
                fnCell(hRow,oJob.lastRun>0?Number(oJob.duration).toLocaleString()+' s':'–');
                hRows.append(hRow);
            }
            fnField('status').textContent=oData.rows.length?fnT('Updated')+': '+fnJobDate(oData.updated):fnT('No matching jobs.');
        }

        // -------------------------------------------------------------------
        /** Načte stránku se zmrazenými filtry a ošetří chybu bez skrytého zastaralého přehledu. @param {number} nWanted Stránka. @param {boolean} bApply Přečíst nové filtry. */
        async function fnLoadJobs(nWanted=0,bApply=true) {
            if (bBusy) return;
            if (bApply||!oApplied) oApplied={search:fnField('search').value.trim(),app:fnField('app').value,status:fnField('state').value,sort:fnField('sort').value,direction:fnField('direction').value};
            bBusy=true;fnControls();fnField('status').textContent=fnT('Loading…');
            try {
                const oData=await fnStatsApi('background-jobs?'+new URLSearchParams({...oApplied,page:String(nWanted)}));
                fnRender(oData);
            } catch (oError) {
                fnField('rows').replaceChildren();fnField('total').textContent='–';fnField('mode').textContent='–';fnField('last-cron').textContent='–';
                fnField('page').textContent='';nPage=0;nPages=1;oApplied=null;
                fnField('status').textContent=oError.message;
            } finally {bBusy=false;fnControls();}
        }

        // -------------------------------------------------------------------
        /** Otevře samostatnou kartu, načítá pouze metadata. */
        function fnOpenJobs() {
            if (bOpen) return;
            fnMenu(false);
            const hJobs=fnEl('jobs');
            const oDialog=oCore.dialogs.open({
                title:fnT('Cron / background jobs'),content:hJobs,size:'large',closeLabel:fnT('Close'),
                onClose:()=>{
                    fnEndDrag();
                    if (oObserver) {oObserver.disconnect();oObserver=null;}
                    window.removeEventListener('resize',fnFitColumnsOnResize);
                    bOpen=false;fnEl('jobs-host').append(hJobs);
                }
            });
            bOpen=true;oDialog.element.classList.add('hc-log-jobs-dialog');
            fnFitColumns(true);
            if (typeof ResizeObserver==='function') {
                oObserver=new ResizeObserver(fnFitColumnsOnResize);oObserver.observe(fnField('table-wrap'));
            }
            window.addEventListener('resize',fnFitColumnsOnResize);
            fnLoadJobs(0,true);
        }

        // -------------------------------------------------------------------
        /** Přepočítá automatické šířky při změně velikosti prostoru. */
        function fnFitColumnsOnResize() {fnFitColumns();}


        // -------------------------------------------------------------------
        /** Připojí události filtrování, stránkování a otevření. */
        function fnInitJobs() {
            fnInitColumns();fnField('open').onclick=fnOpenJobs;
            fnField('form').onsubmit=oEvent=>{oEvent.preventDefault();fnLoadJobs(0,true);};
            fnField('prev').onclick=()=>fnLoadJobs(nPage-1,false);
            fnField('next').onclick=()=>fnLoadJobs(nPage+1,false);
        }
        return {init:fnInitJobs};
    }

    async function fnInit() {
        try {
            if (!oCore) throw new Error('Core unavailable');
            oCore.assertCompatible(hRoot.dataset.coreVersion);
            if (Number(oCore.apiVersion) !== 1) throw new Error('Core incompatible');
            oCore.about.register({id:sApp,name:'Hc LogManager',version:hRoot.dataset.version});
        } catch {
            fnEl('start').textContent = fnT('Install and enable a compatible HC Shared App Core first.') + ' ' + hRoot.dataset.coreVersion;
            return;
        }
        try {
            oSettingsClient = oCore.settings.create(OC.generateUrl('/apps/' + sApp + '/api/settings'),sApp);
            oSettings = fnNormalizeSettings(await oSettingsClient.load());
        } catch {
            fnEl('settings-status').textContent = fnT('Could not load settings.');
        }
        fnSettingsControls();
        if (new URLSearchParams(window.location.search).get('level') === 'errors') fnEl('level').value = 'errors';
        fnEl('content').hidden=false;
        fnMenu(false,false);
        fnEl('menu-toggle').onclick=()=>fnMenu(fnEl('menu').hidden);
        fnEl('backdrop').onclick=()=>fnMenu(false);
        fnEl('menu-close').onclick=()=>fnMenu(false);
        fnEl('settings-open').onclick=()=>fnOpenSettings();
        fnEl('statistics-open').onclick=fnOpenStatistics;
        fnBackgroundJobsForm().init();
        fnEl('stat-load').onclick=()=>fnLoadStatistics(false);
        fnEl('stat-collect').onclick=()=>fnLoadStatistics(true);
        fnEl('stat-note-save').onclick=fnSaveNote;
        fnEl('stat-note-close').onclick=()=>{fnEl('stat-note-edit').hidden=true;};
        oNotificationForms.notifications = fnNotificationForm('ntfy','notifications');
        oNotificationForms['native-notifications'] = fnNotificationForm('native','native-notifications');
        for (const oForm of Object.values(oNotificationForms)) oForm.init();
        fnInitMaintenance();
        oExternalLoggingForm.init();
        fnEl('policy-save').onclick=fnSavePolicy;
        await fnLoadPolicy();
        hRoot.addEventListener('keydown',oEvent=>{
            if(oEvent.key==='Escape' && !fnEl('menu').hidden) fnMenu(false);
        });
        fnEl('save-settings').onclick=()=>fnSaveSettings();
        fnEl('default-settings').onclick=()=>fnSaveSettings(true);
        fnEl('time-format').addEventListener('input',fnPreviewTime);
        fnEl('time-zone').addEventListener('change',fnPreviewTime);
        for (const sTab of aSettingsTabs) {
            fnEl('tab-'+sTab).onclick=()=>fnSelectSettingsTab(sTab);
            fnEl('tab-'+sTab).addEventListener('keydown',fnSettingsTabKey);
        }
        for (const sId of ['cleanup-selected','cleanup-records','cleanup-filtered','cleanup-all','cleanup-backup','cleanup-no-backup',...aLevels.map((sLevel,nLevel)=>'delete-level-'+nLevel)]) {
            fnEl(sId).addEventListener('change',()=>{
                fnClearCleanupConfirmations();
                fnCleanupControls();
            });
        }
        for (const sId of ['cleanup-understand','cleanup-confirm','cleanup-backup-confirm']) {
            fnEl(sId).addEventListener('change',fnCleanupControls);
        }
        fnEl('cleanup-plan').onclick=fnPrepareCleanup;
        fnResetCleanup();
        fnEl('refresh').onclick=()=>{fnMenu(false); fnLoad();};
        fnEl('reset').onclick=()=>{
            for(const sId of ['query','app','level','from','to']) fnEl(sId).value='';
            fnEl('hc').checked=false;
            sPeriod = 'all';
            fnMenu(false);
            fnLoad();
        };
        for (const sChoice of Object.keys(oPeriodLabels)) fnEl('period-'+sChoice).onclick=()=>fnSelectPeriod(sChoice);
        for (const sId of ['from','to']) fnEl(sId).addEventListener('input',fnManualPeriod);
        fnEl('next').onclick=()=>fnLoad(sNext,'next');
        fnEl('prev').onclick=()=>fnLoad(aHistory[aHistory.length-1],'prev');
        fnEl('all').onchange=()=>{
            oSelected.clear();
            if(fnEl('all').checked) aRows.forEach((oRecord,nIndex)=>oSelected.add(nIndex));
            fnRender();
        };
        fnEl('export-all').onclick=fnExportAll;
        fnEl('export-selected').onclick=()=>fnExportSelected();
        fnEl('quick-export').onclick=()=>fnExportSelected(true);
        fnEl('quick-delete').onclick=fnQuickDelete;
        fnEl('quick-invert').onclick=fnInvertSelection;
        fnEl('format').addEventListener('change',fnQuickControls);
        fnEl('copy').onclick=async()=>{
            try { await navigator.clipboard.writeText(JSON.stringify(fnSelection(),null,2)); oCore.notifications.success(fnT('Copied')); fnExportStatus(fnT('Copied')); }
            catch { fnExportStatus(fnT('Could not copy.')); }
        };
        for (const sId of ['query','app']) fnEl(sId).addEventListener('keydown',oEvent=>{if(oEvent.key==='Enter'){fnMenu(false); fnLoad();}});
        for (let nLevel=0;nLevel<5;nLevel++) {
            fnEl('color-'+nLevel).addEventListener('input',()=>fnPreviewColor(nLevel,true));
            fnEl('hex-'+nLevel).addEventListener('input',()=>fnPreviewColor(nLevel,false));
            fnEl('count-'+nLevel).onclick=()=>fnQuickFilter(oActive?.level === String(nLevel) ? '' : String(nLevel));
        }
        fnEl('count-total').onclick=()=>fnQuickFilter('');
        fnLoad();
    }
    fnInit();
}
if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', fnStartLogManager, {once:true});
else fnStartLogManager();
