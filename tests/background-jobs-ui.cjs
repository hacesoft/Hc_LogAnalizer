/** Regrese ovládání přehledu cronu bez serveru a skutečného prohlížeče.
 * Předpony: a pole, b bool, h prvek, n číslo, o objekt, s text, fn funkce.
 * 2026-12-23 / 1.2.1: bezpečné vykreslení a stránkování.
 * 2026-12-23 / 1.2.2: automatická šířka, ruční úprava a obnovení.
 */
const oAssert=require('node:assert/strict');
const oFs=require('node:fs');
const oVm=require('node:vm');
const oPath=require('node:path');
const sSource=oFs.readFileSync(oPath.join(__dirname,'../src/js/main.js'),'utf8');
const nStart=sSource.indexOf('    function fnBackgroundJobsForm() {');
const nEnd=sSource.indexOf('    async function fnInit()',nStart);
oAssert.ok(nStart>=0 && nEnd>nStart);

// -------------------------------------------------------------------
// Simulovaný textový DOM; žádná funkce umožňující interpretaci HTML.
class Element {
    /** @param {string} sType Druh prvku. */
    constructor(sType) {this.tagName=sType;this.value='';this.children=[];this.textContent='';this.dataset={};this.disabled=false;this.style={};this.attributes={};this.classes=[];this.classList={add:sName=>this.classes.push(sName)};this.clientWidth=1100;this.scrollLeft=0;this.nCapture=null;}
    /** Nastaví popis pro asistivní technologie. */
    setAttribute(sName,sValue) {this.attributes[sName]=sValue;}
    /** Simuluje zaměření úchytu. */
    focus() {}
    /** Simuluje zachycení ukazatele. */
    setPointerCapture(nId) {this.nCapture=nId;}
    /** Ověří zachycení ukazatele. */
    hasPointerCapture(nId) {return this.nCapture===nId;}
    /** Uvolní zachycení ukazatele. */
    releasePointerCapture() {this.nCapture=null;}
    /** @param {...Element} aItems Prvky. */
    append(...aItems) {this.children.push(...aItems);}
    /** @param {...Element} aItems Prvky. */
    replaceChildren(...aItems) {this.children=[...aItems];}
}
class Option extends Element {
    /** @param {string} sLabel Popisek. @param {string} sValue Hodnota. */
    constructor(sLabel,sValue) {super('option');this.textContent=sLabel;this.value=sValue;}
}
const oFields={};
const sTemplate=oFs.readFileSync(oPath.join(__dirname,'../src/templates/main.php'),'utf8');
for (const aId of sTemplate.matchAll(/id="hc-log-(jobs(?:-[a-z-]+)?)"/g)) oFields[aId[1]]=new Element(aId[1]);
const aColumns=['app','class','start','check','reserve','duration'];
for (const sKey of aColumns) oFields['jobs-grip-'+sKey]=new Element('separator');
oFields['jobs-sort'].value='class';oFields['jobs-direction'].value='ASC';
const aRequests=[];
const sBig='113274702148952060';
let bFail=false,oDialog=null,oDialogElement=null,fnResize=null,bDisconnected=false;
const oContext={
    window:{addEventListener:(sName,fnHandler)=>{fnResize=fnHandler;},removeEventListener:()=>{fnResize=null;}},
    ResizeObserver:class {constructor(fnHandler){this.fnHandler=fnHandler;} observe(){} disconnect(){bDisconnected=true;}},
    document:{createElement:sType=>new Element(sType)},Option,URLSearchParams,Date,Number,Math,
    fnEl:sId=>{oAssert.ok(oFields[sId],'missing template element '+sId);return oFields[sId];},
    fnT:sText=>sText,
    fnMenu:()=>{},
    fnFormatLogTime:sTime=>sTime,
    oSettings:{timeFormat:'ISO',timeZone:'utc'},
    oCore:{dialogs:{open:oValue=>{oDialog=oValue;oDialogElement=new Element('dialog');return {element:oDialogElement};}}},
    fnStatsApi:async sPath=>{
        const oQuery=new URLSearchParams(sPath.split('?')[1]);aRequests.push(Object.fromEntries(oQuery));
        if (bFail) throw new Error('Background jobs unavailable.');
        return {total:201,page:Number(oQuery.get('page')),pageSize:100,mode:'cron',lastCron:1798038000,updated:1798038000,
            apps:[{id:'core',name:'Nextcloud'},{id:'hc_hclogmanager',name:'Hc LogManager'}],
            rows:[{id:sBig,class:'OCA\\LogCleaner\\Cron\\Cleanup <img src=x>',app:'',appName:'',ownerState:'unknown',lastRun:0,lastChecked:1798038000,reservedAt:0,duration:0}]};
    }
};
oVm.createContext(oContext);oVm.runInContext(sSource.slice(nStart,nEnd)+'\nfnBackgroundJobsForm().init();',oContext);

// -------------------------------------------------------------------
/** Počká na dokončení mikroúloh simulovaného API. */
const fnTick=()=>new Promise(fnDone=>setImmediate(fnDone));

// -------------------------------------------------------------------
/** Test otevření, filtrování, stránkování a chyby. */
async function fnTest() {
    oFields['jobs-open'].onclick();await fnTick();
    oAssert.equal(oDialog.title,'Cron / background jobs');
    oAssert.ok(oDialogElement.classes.includes('hc-log-jobs-dialog'));
    const fnWidths=()=>aColumns.map(sKey=>parseInt(oFields['jobs-col-'+sKey].style.width,10));
    const hWrap=oFields['jobs-table-wrap'],hGrip=oFields['jobs-grip-class'];
    oAssert.equal(fnWidths().reduce((nSum,nValue)=>nSum+nValue,0),1100);
    hWrap.clientWidth=1300;fnResize();
    oAssert.equal(oFields['jobs-table'].style.width,'1300px');
    const aFit=fnWidths();
    hGrip.onkeydown({key:'ArrowRight',shiftKey:true,preventDefault(){},stopPropagation(){}});
    oAssert.equal(fnWidths()[1],aFit[1]+48);
    oAssert.equal(hGrip.attributes['aria-valuenow'],String(aFit[1]+48));
    const fnPointer=nX=>({button:0,pointerId:1,clientX:nX,preventDefault(){},stopPropagation(){}});
    hGrip.onpointerdown(fnPointer(100));
    hGrip.onpointermove(fnPointer(220));hGrip.onpointerup(fnPointer(220));
    oAssert.equal(fnWidths()[1],aFit[1]+168);
    oAssert.equal(hGrip.nCapture,null);oAssert.equal(hWrap.dataset.resizing,undefined);
    const aManual=fnWidths();hWrap.clientWidth=1150;fnResize();oAssert.deepEqual(fnWidths(),aManual);
    hGrip.onkeydown({key:'Home',preventDefault(){},stopPropagation(){}});oAssert.equal(fnWidths()[1],245);
    hGrip.onkeydown({key:'End',preventDefault(){},stopPropagation(){}});oAssert.equal(fnWidths()[1],1800);
    hWrap.clientWidth=420;hWrap.scrollLeft=40;oFields['jobs-reset-columns'].onclick();
    oAssert.equal(oFields['jobs-table'].style.width,'880px');oAssert.equal(hWrap.scrollLeft,0);
    hWrap.clientWidth=1100;fnResize();oAssert.equal(oFields['jobs-table'].style.width,'1100px');
    oAssert.equal(oFields['jobs-total'].textContent,'201');
    oAssert.equal(oFields['jobs-page'].textContent,'1 / 3');
    const hRow=oFields['jobs-rows'].children[0];
    oAssert.equal(hRow.children[0].dataset.owner,'unknown');
    oAssert.equal(hRow.children[1].children[1].textContent,'ID: '+sBig);
    oAssert.equal(hRow.children[1].children[0].textContent,'OCA\\LogCleaner\\Cron\\Cleanup <img src=x>');
    oAssert.equal(hRow.children[2].children[0].textContent,'No recorded start');
    oFields['jobs-search'].value='LogCleaner';oFields['jobs-app'].value='hc_hclogmanager';oFields['jobs-state'].value='reserved';
    oFields['jobs-sort'].value='lastRun';oFields['jobs-direction'].value='DESC';
    oFields['jobs-form'].onsubmit({preventDefault(){}});await fnTick();
    oAssert.deepEqual(aRequests[1],{search:'LogCleaner',app:'hc_hclogmanager',status:'reserved',sort:'lastRun',direction:'DESC',page:'0'});
    oFields['jobs-search'].value='unsaved';
    oFields['jobs-next'].onclick();await fnTick();
    oAssert.equal(aRequests[2].search,'LogCleaner');oAssert.equal(aRequests[2].page,'1');
    oAssert.equal(oFields['jobs-page'].textContent,'2 / 3');
    oFields['jobs-prev'].onclick();await fnTick();oAssert.equal(aRequests[3].page,'0');
    bFail=true;oFields['jobs-form'].onsubmit({preventDefault(){}});await fnTick();
    oAssert.equal(oFields['jobs-rows'].children.length,0);oAssert.equal(oFields['jobs-status'].textContent,'Background jobs unavailable.');
    oAssert.equal(oFields['jobs-next'].disabled,true);oAssert.equal(oFields['jobs-refresh'].disabled,false);
    hGrip.onkeydown({key:'ArrowRight',preventDefault(){},stopPropagation(){}});
    const aBeforeClose=fnWidths();oDialog.onClose();
    oAssert.ok(bDisconnected);oAssert.equal(fnResize,null);
    bFail=false;oFields['jobs-open'].onclick();await fnTick();oAssert.deepEqual(fnWidths(),aBeforeClose);
    console.log('PASS: background jobs UI dialog, text-only rendering, exact ID, filters, pagination, error recovery, responsive/manual widths, pointer/keyboard, reset and reopen');
}
fnTest().catch(oError=>{console.error(oError);process.exitCode=1;});
