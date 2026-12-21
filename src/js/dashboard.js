/**
 * Informační widget: cesta, velikost, celkový počet a struktura aktivního logu.
 * Předpony: h DOM, s řetězec, a pole, o objekt, n číslo, b bool, fn funkce.
 * 2026-12-20 / 1.0.11: první verze, omezené asynchronní čtení.
 * 2026-12-20 / 1.0.12: kompaktní karta, prostá cesta a odkaz do aplikace.
 * 2026-12-21 / 1.0.22: klikací karta chyb s přímým filtrem.
 */
(function () {
    'use strict';
    const sApp = 'hc_hclogmanager';
    const aLevels = ['Debug','Info','Warning','Error','Fatal'];
    const aDefaultColors = ['#dcefd7','#d6eaf5','#fff3d4','#f4d7d9','#d9c2e9'];
    const fnT = sText => window.t ? window.t(sApp,sText) : sText;


    // -------------------------------------------------------------------
    /**
     * Vytvoří textový DOM prvek bez vkládání nedůvěryhodného HTML.
     * @param {string} sTag Název prvku. @param {string} sClass Třída.
     * @param {string} sText Textový obsah. @returns {HTMLElement} Prvek.
     */
    function fnElement(sTag,sClass='',sText='') {
        const hElement = document.createElement(sTag);
        hElement.className = sClass;
        hElement.textContent = sText;
        return hElement;
    }


    // -------------------------------------------------------------------
    /**
     * Zobrazí přesnou konfigurovanou cestu bez přidávání řádků a stromových znaků.
     * @param {HTMLElement} hPath Textový prvek. @param {string} sPath Absolutní cesta.
     * @returns {void}
     */
    function fnPath(hPath,sPath) {
        hPath.textContent = sPath;
        hPath.title = sPath;
    }

    // -------------------------------------------------------------------
    /**
     * Ověří dílčí statistiku a návaznost snímku; brání smyčce i neúplným součtům.
     * @param {object} oData JSON odpověď. @param {string} sCursor Aktuální kurzor.
     * @param {number|null} nSize Dříve potvrzená velikost. @param {number} nScanned Předchozí pozice.
     * @param {string} sPath Dříve potvrzená cesta. @returns {boolean} Platnost.
     */
    function fnValid(oData,sCursor,nSize,nScanned,sPath) {
        return typeof oData?.path === 'string' && oData.path.startsWith('/') &&
            Array.isArray(oData.counts) && oData.counts.length === 5 &&
            oData.counts.every(nCount=>Number.isSafeInteger(nCount) && nCount>=0) &&
            Number.isSafeInteger(oData.skipped) && oData.skipped>=0 &&
            Number.isSafeInteger(oData.size) && oData.size>=0 &&
            Number.isSafeInteger(oData.scanned) && oData.scanned>=0 && oData.scanned<=oData.size &&
            (nSize === null || (nSize === oData.size && sPath === oData.path)) &&
            typeof oData.next === 'string' &&
            (oData.next ? oData.next !== sCursor && oData.scanned>nScanned && oData.scanned<oData.size : oData.scanned===oData.size);
    }


    // -------------------------------------------------------------------
    /**
     * Namontuje kartu a obsluhu ruční aktualizace do nativního Dashboardu.
     * @param {HTMLElement} hHost Hostitel přidělený Nextcloudem.
     * @returns {void}
     */
    function fnMount(hHost) {
        const hRoot = fnElement('section','hc-log-widget');
        const hPathBox = fnElement('div','hc-log-widget-path-box');
        const hPath = fnElement('span','hc-log-widget-path');
        hPathBox.append(hPath);
        hPathBox.hidden = true;
        const hSize = fnElement('div','hc-log-widget-muted');
        const hTotals = fnElement('div','hc-log-widget-totals');
        const hTotal = fnElement('strong','hc-log-widget-number','–');
        const hErrors = fnElement('strong','hc-log-widget-number','–');
        const hTotalBox = fnElement('div','hc-log-widget-total');
        hTotalBox.append(fnElement('span','hc-log-widget-label',fnT('Total records')),hTotal);
        const hErrorBox = fnElement('a','hc-log-widget-total hc-log-widget-error-total');
        hErrorBox.href = OC.generateUrl('/apps/' + sApp + '/') + '?level=errors';
        hErrorBox.target = '_blank';
        hErrorBox.rel = 'noopener noreferrer';
        hErrorBox.title = fnT('Open log manager') + ' – ' + fnT('Errors and critical records');
        hErrorBox.append(fnElement('span','hc-log-widget-label',fnT('Errors and critical records')),hErrors);
        hTotals.append(hTotalBox,hErrorBox);
        const hLevels = fnElement('div','hc-log-widget-levels');
        hLevels.setAttribute('role','list');
        const aValues = [], aDots = [];
        aLevels.forEach((sLevel,nLevel)=>{
            const hRow = fnElement('div','hc-log-widget-level-row');
            hRow.setAttribute('role','listitem');
            const hLabel = fnElement('span','hc-log-widget-level-label');
            const hDot = fnElement('span','hc-log-widget-dot');
            hDot.setAttribute('aria-hidden','true');
            hDot.style.backgroundColor = aDefaultColors[nLevel];
            const hValue = fnElement('span','hc-log-widget-level-value','–');
            hLabel.append(hDot,fnElement('span','',fnT(sLevel)));
            hRow.append(hLabel,hValue);
            hLevels.append(hRow);
            aValues.push(hValue);
            aDots.push(hDot);
        });
        const hStatus = fnElement('div','hc-log-widget-muted hc-log-widget-status');
        hStatus.setAttribute('role','status');
        hStatus.setAttribute('aria-live','polite');
        const hFooter = fnElement('div','hc-log-widget-footer');
        const hUpdated = fnElement('span','hc-log-widget-muted');
        const hRefresh = fnElement('button','hc-log-widget-refresh',fnT('Refresh'));
        hRefresh.type = 'button';
        const hOpen = fnElement('a','hc-log-widget-open',fnT('Open log manager'));
        hOpen.href = OC.generateUrl('/apps/' + sApp + '/');
        hOpen.target = '_blank';
        hOpen.rel = 'noopener noreferrer';
        const hActions = fnElement('div','hc-log-widget-actions');
        hActions.append(hRefresh,hOpen);
        hFooter.append(hUpdated,hActions);
        hRoot.append(hPathBox,hSize,hTotals,hLevels,hStatus,hFooter);
        hHost.classList.add('hc-log-widget-host');
        hHost.replaceChildren(hRoot);
        let bBusy = false;


        // -------------------------------------------------------------------
        /**
         * Načte statistiku postupně do konce stejného snímku.
         * Nepoužívá trvalý časovač; další blok nevyžaduje po odpojení widgetu.
         * @returns {Promise<void>} Stav načtení.
         */
        async function fnLoad() {
            if (bBusy) return;
            bBusy = true;
            hRefresh.disabled = true;
            hRoot.setAttribute('aria-busy','true');
            hTotal.textContent = hErrors.textContent = '–';
            aValues.forEach(hValue=>{hValue.textContent='–';});
            hPath.textContent = '';
            hPath.removeAttribute('title');
            hPathBox.hidden = true;
            hSize.textContent = '';
            hUpdated.textContent = '';
            hStatus.removeAttribute('title');
            hStatus.textContent = fnT('Counting log records…');
            let sCursor = '', sPath = '', nSize = null, nScanned = 0, nSkipped = 0;
            const aCounts = [0,0,0,0,0];
            try {
                do {
                    const oResponse = await fetch(OC.generateUrl('/apps/' + sApp + '/api/dashboard'),{
                        method:'POST',credentials:'same-origin',cache:'no-store',
                        headers:{'Content-Type':'application/json',requesttoken:OC.requestToken},
                        body:JSON.stringify({cursor:sCursor})
                    });
                    if (!hRoot.isConnected) return;
                    const oData = await oResponse.json();
                    if (!oResponse.ok) throw new Error(typeof oData?.error === 'string' ? fnT(oData.error) : fnT('Could not load counts.'));
                    if (!fnValid(oData,sCursor,nSize,nScanned,sPath)) throw new Error(fnT('Could not load counts.'));
                    if (nSize === null) {
                        nSize = oData.size;
                        sPath = oData.path;
                        fnPath(hPath,sPath);
                        hPathBox.hidden = false;
                        hSize.textContent = fnT('Log size') + ': ' + (nSize/1048576).toLocaleString(undefined,{minimumFractionDigits:2,maximumFractionDigits:2}) + ' MB';
                        if (Array.isArray(oData.colors) && oData.colors.length === 5 &&
                            oData.colors.every(sColor=>typeof sColor === 'string' && /^#[0-9a-f]{6}$/i.test(sColor))) {
                            aDots.forEach((hDot,nLevel)=>{hDot.style.backgroundColor=oData.colors[nLevel];});
                        }
                    }
                    aCounts.forEach((nCount,nLevel)=>{aCounts[nLevel]=nCount+oData.counts[nLevel];});
                    nSkipped += oData.skipped;
                    nScanned = oData.scanned;
                    sCursor = oData.next;
                    if (sCursor) hStatus.textContent = fnT('Counting log records…') + ' ' + Math.floor(100*nScanned/nSize) + '%';
                } while (sCursor && hRoot.isConnected);
                if (!hRoot.isConnected) return;
                const nTotal = aCounts.reduce((nSum,nCount)=>nSum+nCount,0);
                hTotal.textContent = nTotal.toLocaleString();
                hErrors.textContent = (aCounts[3]+aCounts[4]).toLocaleString();
                aValues.forEach((hValue,nLevel)=>{hValue.textContent=aCounts[nLevel].toLocaleString();});
                hStatus.title = fnT('Skipped incomplete or unreadable records') + ': ' + nSkipped.toLocaleString();
                hStatus.textContent = fnT('Skipped records') + ': ' + nSkipped.toLocaleString();
                hUpdated.textContent = fnT('Last updated') + ': ' + new Date().toLocaleString();
            } catch (oError) {
                if (hRoot.isConnected) hStatus.textContent = oError.message || fnT('Could not load counts.');
            } finally {
                bBusy = false;
                hRoot.removeAttribute('aria-busy');
                hRefresh.disabled = false;
            }
        }

        hRefresh.addEventListener('click',fnLoad);
        fnLoad();
    }


    // -------------------------------------------------------------------
    /**
     * Registruje vlastní DOM widget přes veřejné API Dashboardu.
     * @returns {void}
     */
    function fnRegister() {
        window.OCA?.Dashboard?.register(sApp,fnMount);
    }

    if (window.OCA?.Dashboard) fnRegister();
    else if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded',fnRegister,{once:true});
})();
