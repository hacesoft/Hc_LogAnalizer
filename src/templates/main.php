<?php
/** Rozhraní správce. Předpony: n číslo, s řetězec, a pole.
 * 2026-12-18 / 1.0.0: první verze.
 * 2026-12-18 / 1.0.2: celoplošný seznam, výsuvné menu a osobní předvolby.
 * 2026-12-18 / 1.0.3: boční ouško, samostatné nastavení, přehled počtů úrovní.
 * 2026-12-18 / 1.0.4: čtyři karty nastavení, kompaktní rychlé filtry, plán čištění.
 * 2026-12-18 / 1.0.5: rychlé časové předvolby. 
 * 2026-12-18 / 1.0.6: počty podle filtrů a rozšířené časové předvolby.
 * 2026-12-18 / 1.0.8: časový rozsah nad kartami a hodinové volby nahoře. 
 * 2026-12-20 / 1.0.9: mazání označených a filtrovaných záznamů.
 * 2026-12-20 / 1.0.10: bilance výběru ve stávajícím informačním řádku.
 * 2026-12-20 / 1.0.13: kontextová rychlá tlačítka.
 * 2026-12-20 / 1.0.14: denní historie a politika záloh.
 * 2026-12-20 / 1.0.17: kompaktní dvousloupcová karta mazání.
 * 2026-12-21 / 1.0.18: samostatná osobní karta NTFY.
 * 2026-12-21 / 1.0.19: popisek bez chybného formátovacího znaku procenta.
 * 2026-12-21 / 1.0.20: osobní formát data a času s ukázkou.
 * 2026-12-21 / 1.0.22: společná volba chyb i kritických.
 * 2026-12-21 / 1.0.23: karta plánů údržby.
 * 2026-12-22 / 1.0.24: volitelné nativní notifikace.
 * 2026-12-23 / 1.2.0: nastavení externího logování.
 * 2026-12-23 / 1.2.1: správcovský přehled cronu.
 * 2026-12-23 / 1.2.2: celoplošný dialog a nastavitelné šířky sloupců. */
declare(strict_types=1);
use OCP\Util;
if ($_['coreEnabled']) {
    Util::addStyle('hc_shared_app_core', 'workspace');
    Util::addScript('hc_shared_app_core', 'hc_shared_app_core');
}
Util::addStyle('hc_hclogmanager', 'style');
Util::addScript('hc_hclogmanager', 'main');
$aLevels = ['Debug','Info','Warning','Error','Fatal'];
?>
<div id="hc-logmanager" class="hc-shared-app-core-layout" data-version="<?php p($_['version']); ?>" data-core-version="<?php p($_['coreVersion']); ?>">
    <header class="hc-log-header hc-shared-app-core-layout__header">
        <img src="<?php p(image_path('hc_hclogmanager','app.svg')); ?>" alt="" width="32" height="32">
        <div class="hc-log-title"><h2>Hc LogManager</h2><small><?php p($_['version']); ?></small></div>
        <span id="hc-log-filter-indicator" class="hc-log-filter-indicator" role="status"></span>
    </header>
    <div id="hc-log-start" role="alert"></div>
    <div id="hc-log-content" class="hc-log-workspace" hidden>
        <button type="button" tabindex="-1" id="hc-log-backdrop" class="hc-log-backdrop" aria-label="<?php p($l->t('Close menu')); ?>" hidden></button>
        <button id="hc-log-menu-toggle" type="button" class="hc-log-menu-toggle" aria-controls="hc-log-menu" aria-expanded="false" aria-label="<?php p($l->t('Menu')); ?>" title="<?php p($l->t('Menu')); ?>">›</button>
        <aside id="hc-log-menu" class="hc-log-menu" aria-label="<?php p($l->t('Menu')); ?>" hidden>
            <div class="hc-log-menu-head">
                <strong><?php p($l->t('Menu')); ?></strong>
                <button id="hc-log-menu-close" type="button" aria-label="<?php p($l->t('Close menu')); ?>">×</button>
            </div>
            <div class="hc-log-menu-scroll">
                <details open class="hc-log-section">
                    <summary><?php p($l->t('Filters')); ?></summary>
                    <div class="hc-log-fields">
                        <label><?php p($l->t('Search')); ?><input id="hc-log-query" type="search" maxlength="500" placeholder="<?php p($l->t('Message, request ID, user…')); ?>"></label>
                        <label><?php p($l->t('Level')); ?>
                            <select id="hc-log-level"><option value=""><?php p($l->t('All enabled levels')); ?></option>
                                <option value="errors"><?php p($l->t('Errors and critical records')); ?></option>
                                <?php foreach ($aLevels as $nLevel => $sLevel): ?>
                                    <option value="<?php p($nLevel); ?>"><?php p($l->t($sLevel)); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </label>
                        <label><?php p($l->t('Application')); ?><input id="hc-log-app" type="text" maxlength="500" list="hc-log-apps" placeholder="<?php p($l->t('All applications')); ?>"><datalist id="hc-log-apps"></datalist></label>
                        <div class="hc-log-period-fields">
                            <span id="hc-log-period-label"><?php p($l->t('Quick time filters (local time)')); ?></span>
                            <div class="hc-log-period-grid" role="group" aria-labelledby="hc-log-period-label">
                                <?php foreach (['1h'=>'Last 1 hour','2h'=>'Last 2 hours','today'=>'Today','yesterday'=>'Yesterday','24h'=>'Last 24 hours','7d'=>'Last 7 days','30d'=>'Last 30 days','all'=>'All time'] as $sPeriod => $sLabel): ?>
                                    <button type="button" id="hc-log-period-<?php p($sPeriod); ?>" aria-pressed="<?php p($sPeriod === 'all' ? 'true' : 'false'); ?>"><?php p($l->t($sLabel)); ?></button>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        <div class="hc-log-date-fields">
                            <label><?php p($l->t('From (UTC)')); ?><input id="hc-log-from" type="date"></label>
                            <label><?php p($l->t('To (UTC)')); ?><input id="hc-log-to" type="date"></label>
                        </div>
                        <label class="hc-log-checkbox"><input id="hc-log-hc" type="checkbox"><?php p($l->t('HaCeSOFT only')); ?></label>
                        <p class="hc-log-muted"><?php p($l->t('Filters are combined.')); ?></p>
                        <button type="button" class="primary" id="hc-log-refresh"><?php p($l->t('Apply / refresh')); ?></button>
                        <button type="button" id="hc-log-reset"><?php p($l->t('Reset')); ?></button>
                    </div>
                </details>
            </div>
            <footer class="hc-log-menu-footer">
                <button id="hc-log-statistics-open" type="button"><?php p($l->t('Statistics')); ?></button>
                <button id="hc-log-jobs-open" type="button"><?php p($l->t('Cron / background jobs')); ?></button>
                <button id="hc-log-settings-open" type="button"><?php p($l->t('Settings')); ?></button>
            </footer>
        </aside>
        <main class="hc-log-main">
            <div class="hc-log-toolbar">
                <div class="hc-log-toolbar-layout">
                    <div id="hc-log-quick-actions" class="hc-log-quick-actions" role="group" aria-label="<?php p($l->t('Selection actions')); ?>" hidden>
                        <button type="button" id="hc-log-quick-delete" class="hc-log-quick-danger" title="<?php p($l->t('Selected records on this page')); ?>" disabled><?php p($l->t('Delete')); ?></button>
                        <button type="button" id="hc-log-quick-export" title="<?php p($l->t('Backup / export selected')); ?>" disabled><?php p($l->t('Export')); ?></button>
                        <button type="button" id="hc-log-quick-invert" title="<?php p($l->t('Invert selection on this page')); ?>" disabled><?php p($l->t('Invert selection')); ?></button>
                    </div>
                    <section id="hc-log-counts" class="hc-log-counts" hidden>
                        <div class="hc-log-counts-head">
                            <strong><?php p($l->t('Counts in selected range')); ?></strong>
                            <span id="hc-log-counts-status" role="status" aria-live="polite"></span>
                        </div>
                        <div class="hc-log-counts-range-row">
                            <span id="hc-log-counts-range" class="hc-log-muted"></span>
                        </div>
                        <div class="hc-log-counts-grid">
                            <button type="button" id="hc-log-count-total" class="hc-log-count hc-log-count-total" aria-pressed="false" title="<?php p($l->t('All enabled levels')); ?>">
                                <span><?php p($l->t('Total')); ?></span><strong id="hc-log-count-value-total">–</strong>
                            </button>
                            <?php foreach ($aLevels as $nLevel => $sLevel): ?>
                                <button type="button" id="hc-log-count-<?php p($nLevel); ?>" class="hc-log-count" aria-pressed="false">
                                    <span><?php p($l->t($sLevel)); ?></span><strong id="hc-log-count-value-<?php p($nLevel); ?>">–</strong>
                                </button>
                            <?php endforeach; ?>
                        </div>
                    </section>
                </div>
            </div>
            <div id="hc-log-status" role="status" aria-live="polite"><span id="hc-log-status-text"></span><span id="hc-log-selection-balance" hidden></span></div>
            <div id="hc-log-empty" class="hc-log-empty" hidden><?php p($l->t('No matching records in log.')); ?></div>
            <div class="hc-log-table-wrap hc-shared-app-core-scroll-area" id="hc-log-table-wrap">
                <table class="hc-log-table">
                    <thead><tr>
                        <th><input type="checkbox" id="hc-log-all" aria-label="<?php p($l->t('Select page')); ?>"></th>
                        <th><?php p($l->t('Time')); ?></th><th><?php p($l->t('Level')); ?></th>
                        <th><?php p($l->t('Application')); ?></th><th><?php p($l->t('Message')); ?></th>
                        <th><?php p($l->t('Details')); ?></th>
                    </tr></thead>
                    <tbody id="hc-log-rows"></tbody>
                </table>
            </div>
            <footer class="hc-log-pagination">
                <button type="button" id="hc-log-prev"><?php p($l->t('Previous page')); ?></button>
                <button type="button" id="hc-log-next"><?php p($l->t('Older records')); ?></button>
            </footer>
        </main>
    </div>
    <div id="hc-log-statistics-host" hidden>
        <section id="hc-log-statistics" class="hc-log-statistics">
            <div class="hc-log-stat-controls">
                <label><?php p($l->t('From (UTC)')); ?> <input id="hc-log-stat-from" type="date"></label>
                <label><?php p($l->t('To (UTC)')); ?> <input id="hc-log-stat-to" type="date"></label>
                <button type="button" id="hc-log-stat-load"><?php p($l->t('Apply / refresh')); ?></button>
                <button type="button" id="hc-log-stat-collect" class="primary"><?php p($l->t('Collect log now')); ?></button>
            </div>
            <p class="hc-log-muted"><?php p($l->t('Daily history (UTC) · collected records survive log deletion.')); ?></p>
            <p id="hc-log-stat-status" role="status" aria-live="polite"></p>
            <div id="hc-log-stat-totals" class="hc-log-stat-totals"></div>
            <div id="hc-log-stat-chart" class="hc-log-stat-chart" role="img" aria-label="<?php p($l->t('Daily log counts')); ?>"></div>
            <div class="hc-log-stat-chart-axis"><span id="hc-log-stat-axis-from"></span><span id="hc-log-stat-axis-max"></span><span id="hc-log-stat-axis-to"></span></div>
            <div class="hc-log-stat-table-wrap">
                <table class="hc-log-stat-table">
                    <thead><tr><th><?php p($l->t('Date')); ?></th><?php foreach ($aLevels as $sLevel): ?><th><?php p($l->t($sLevel)); ?></th><?php endforeach; ?><th><?php p($l->t('Total')); ?></th><th><?php p($l->t('Notes and detected events')); ?></th></tr></thead>
                    <tbody id="hc-log-stat-rows"></tbody>
                </table>
            </div>
            <div id="hc-log-stat-note-edit" class="hc-log-stat-note-editor" hidden>
                <label for="hc-log-stat-note"><?php p($l->t('Daily note')); ?> · <strong id="hc-log-stat-note-day"></strong></label>
                <textarea id="hc-log-stat-note" maxlength="2000" rows="3"></textarea>
                <div><button type="button" id="hc-log-stat-note-save" class="primary"><?php p($l->t('Save note')); ?></button> <button type="button" id="hc-log-stat-note-close"><?php p($l->t('Close')); ?></button></div>
                <p id="hc-log-stat-note-status" role="status"></p>
            </div>
        </section>
    </div>
    <div id="hc-log-jobs-host" hidden>
        <section id="hc-log-jobs" class="hc-log-jobs">
            <div class="hc-log-jobs-summary">
                <div><span><?php p($l->t('Scheduler mode')); ?></span><strong id="hc-log-jobs-mode">–</strong></div>
                <div><span><?php p($l->t('Last scheduler activity')); ?></span><strong id="hc-log-jobs-last-cron">–</strong></div>
                <div><span><?php p($l->t('Matching jobs')); ?></span><strong id="hc-log-jobs-total">–</strong></div>
            </div>
            <form id="hc-log-jobs-form" class="hc-log-jobs-filters">
                <label><?php p($l->t('Search')); ?><input id="hc-log-jobs-search" type="search" maxlength="256" placeholder="<?php p($l->t('Job class or exact ID')); ?>"></label>
                <label><?php p($l->t('Application')); ?><select id="hc-log-jobs-app"><option value=""><?php p($l->t('All applications')); ?></option></select></label>
                <label><?php p($l->t('Job state')); ?><select id="hc-log-jobs-state">
                    <option value=""><?php p($l->t('All jobs')); ?></option>
                    <option value="never"><?php p($l->t('No recorded start')); ?></option>
                    <option value="started"><?php p($l->t('Previously started')); ?></option>
                    <option value="reserved"><?php p($l->t('Reserved jobs')); ?></option>
                </select></label>
                <label><?php p($l->t('Sort by')); ?><select id="hc-log-jobs-sort">
                    <option value="class"><?php p($l->t('Job class')); ?></option>
                    <option value="lastRun"><?php p($l->t('Last start')); ?></option>
                    <option value="duration"><?php p($l->t('Recorded duration')); ?></option>
                    <option value="reserved"><?php p($l->t('Reservation')); ?></option>
                    <option value="id">ID</option>
                </select></label>
                <label><?php p($l->t('Sort direction')); ?><select id="hc-log-jobs-direction">
                    <option value="ASC"><?php p($l->t('Ascending')); ?></option>
                    <option value="DESC"><?php p($l->t('Descending')); ?></option>
                </select></label>
                <button type="submit" class="primary" id="hc-log-jobs-refresh"><?php p($l->t('Apply / refresh')); ?></button>
            </form>
            <p class="hc-log-muted"><?php p($l->t('Read-only registry. A recorded start does not prove success; a reservation does not prove that the job is running.')); ?></p>
            <div class="hc-log-jobs-table-toolbar">
                <p id="hc-log-jobs-status" role="status" aria-live="polite"></p>
                <button type="button" id="hc-log-jobs-reset-columns"><?php p($l->t('Reset column widths')); ?></button>
            </div>
            <div id="hc-log-jobs-table-wrap" class="hc-log-jobs-table-wrap" tabindex="0" role="region" aria-label="<?php p($l->t('Cron / background jobs')); ?>">
                <table id="hc-log-jobs-table" class="hc-log-jobs-table">
                    <colgroup>
                        <col id="hc-log-jobs-col-app"><col id="hc-log-jobs-col-class"><col id="hc-log-jobs-col-start"><col id="hc-log-jobs-col-check"><col id="hc-log-jobs-col-reserve"><col id="hc-log-jobs-col-duration">
                    </colgroup>
                    <thead><tr>
                        <?php foreach (['app'=>'Application','class'=>'Job class','start'=>'Last start','check'=>'Scheduler timestamp','reserve'=>'Reservation','duration'=>'Recorded duration'] as $sColumn=>$sColumnLabel): ?>
                            <th scope="col">
                                <span><?php p($l->t($sColumnLabel)); ?><?php if ($sColumn === 'class') { ?> / ID<?php } ?></span>
                                <span class="hc-log-jobs-column-grip" id="hc-log-jobs-grip-<?php p($sColumn); ?>" role="separator" aria-orientation="vertical" aria-label="<?php p($l->t('Resize column') . ': ' . $l->t($sColumnLabel)); ?>" title="<?php p($l->t('Drag or use arrow keys to resize column')); ?>" tabindex="0"></span>
                            </th>
                        <?php endforeach; ?>
                    </tr></thead>
                    <tbody id="hc-log-jobs-rows"></tbody>
                </table>
            </div>
            <div class="hc-log-jobs-pagination">
                <button type="button" id="hc-log-jobs-prev" disabled><?php p($l->t('Previous page')); ?></button>
                <span id="hc-log-jobs-page"></span>
                <button type="button" id="hc-log-jobs-next" disabled><?php p($l->t('Next page')); ?></button>
            </div>
        </section>
    </div>
    <div id="hc-log-settings-host" hidden>
        <section id="hc-log-settings" class="hc-log-settings-card">
            <div class="hc-log-settings-tabs" role="tablist" aria-label="<?php p($l->t('Settings')); ?>">
                <?php foreach (['display'=>'Display','export'=>'Backup and export','cleanup'=>'Delete log','maintenance'=>'Maintenance plans','notifications'=>'NTFY notifications','native-notifications'=>'Nextcloud notifications','external-logging'=>'External logging','about'=>'About'] as $sTab => $sLabel): ?>
                    <button type="button" id="hc-log-tab-<?php p($sTab); ?>" role="tab" aria-controls="hc-log-panel-<?php p($sTab); ?>" aria-selected="<?php p($sTab === 'display' ? 'true' : 'false'); ?>" tabindex="<?php p($sTab === 'display' ? '0' : '-1'); ?>"><?php p($l->t($sLabel)); ?></button>
                <?php endforeach; ?>
            </div>
            <div id="hc-log-panel-display" class="hc-log-settings-panel" role="tabpanel" aria-labelledby="hc-log-tab-display">
                <h3><?php p($l->t('Visible levels and colors')); ?></h3>
                <?php foreach ($aLevels as $nLevel => $sLevel): ?>
                    <div class="hc-log-level-setting">
                        <label class="hc-log-checkbox"><input id="hc-log-show-<?php p($nLevel); ?>" type="checkbox" checked><span id="hc-log-preview-<?php p($nLevel); ?>" class="hc-log-color-preview"><?php p($l->t($sLevel)); ?></span></label>
                        <input id="hc-log-color-<?php p($nLevel); ?>" type="color" aria-label="<?php p($l->t('Color') . ': ' . $l->t($sLevel)); ?>" title="<?php p($l->t('Color') . ': ' . $l->t($sLevel)); ?>">
                        <input id="hc-log-hex-<?php p($nLevel); ?>" type="text" maxlength="7" spellcheck="false" aria-label="<?php p($l->t('Color') . ': ' . $l->t($sLevel) . ' #RRGGBB'); ?>">
                    </div>
                <?php endforeach; ?>
                <label class="hc-log-checkbox"><input id="hc-log-color-rows" type="checkbox" checked><?php p($l->t('Color entire rows')); ?></label>
                <label class="hc-log-checkbox"><input id="hc-log-show-counts" type="checkbox" checked><?php p($l->t('Show level counts')); ?></label>
                <fieldset class="hc-log-time-settings">
                    <legend><?php p($l->t('Date and time format')); ?></legend>
                    <div class="hc-log-time-fields">
                        <label for="hc-log-time-format"><?php p($l->t('Format mask')); ?>
                            <input type="text" id="hc-log-time-format" maxlength="64" spellcheck="false" autocomplete="off" list="hc-log-time-presets" aria-describedby="hc-log-time-help hc-log-time-preview">
                            <datalist id="hc-log-time-presets">
                                <option value="DD.MM.YYYY HH:mm:ss"></option>
                                <option value="YYYY-MM-DD HH:mm:ss"></option>
                                <option value="DD/MM/YYYY HH:mm:ss"></option>
                                <option value="HH:mm:ss"></option>
                                <option value="YYYY-MM-DD HH:mm:ss Z"></option>
                                <option value="ISO"></option>
                            </datalist>
                        </label>
                        <label for="hc-log-time-zone"><?php p($l->t('Time zone')); ?>
                            <select id="hc-log-time-zone">
                                <option value="local"><?php p($l->t('Local time (browser)')); ?></option>
                                <option value="utc">UTC</option>
                            </select>
                        </label>
                    </div>
                    <div class="hc-log-time-preview"><span><?php p($l->t('Preview')); ?>:</span> <output id="hc-log-time-preview" aria-live="polite"></output></div>
                    <p class="hc-log-muted" id="hc-log-time-help"><?php p($l->t('YYYY/YY year; MM month; DD day; HH hours; mm minutes; ss seconds; SSS milliseconds; Z offset. ISO shows the original log timestamp.')); ?></p>
                </fieldset>
                <p class="hc-log-muted"><?php p($l->t('These settings only affect the display and export filters, not Nextcloud logging.')); ?></p>
                <div class="hc-log-settings-actions">
                    <button type="button" id="hc-log-save-settings" class="primary"><?php p($l->t('Save settings')); ?></button>
                    <button type="button" id="hc-log-default-settings"><?php p($l->t('Restore defaults')); ?></button>
                </div>
                <p id="hc-log-settings-status" class="hc-log-muted" role="status" aria-live="polite"></p>
            </div>
            <div id="hc-log-panel-export" class="hc-log-settings-panel" role="tabpanel" aria-labelledby="hc-log-tab-export" hidden>
                <span id="hc-log-selection" class="hc-log-muted" aria-live="polite"></span>
                <label><?php p($l->t('Export format')); ?>
                    <select id="hc-log-format"><option>JSON</option><option>TXT</option><option>CSV</option></select>
                </label>
                <button type="button" id="hc-log-export-selected"><?php p($l->t('Backup / export selected')); ?></button>
                <button type="button" id="hc-log-export-all"><?php p($l->t('Backup / export filtered')); ?></button>
                <button type="button" id="hc-log-copy"><?php p($l->t('Copy selected JSON')); ?></button>
                <p id="hc-log-export-status" class="hc-log-muted" role="status" aria-live="polite"></p>
            </div>
            <div id="hc-log-panel-cleanup" class="hc-log-settings-panel" role="tabpanel" aria-labelledby="hc-log-tab-cleanup" hidden>
                <p class="hc-log-cleanup-warning"><?php p($l->t('Experimental live cleanup: concurrent writes may remain in the private recovery file. Check it before removing it.')); ?></p>
                <div class="hc-log-cleanup-columns">
                    <fieldset class="hc-log-cleanup-fieldset">
                        <legend><?php p($l->t('Delete log')); ?></legend>
                        <label class="hc-log-checkbox"><input type="radio" name="hc-log-cleanup-scope" id="hc-log-cleanup-selected" checked><?php p($l->t('Selected levels only')); ?> · <?php p($l->t('All time')); ?> · <?php p($l->t('All applications')); ?></label>
                        <div class="hc-log-cleanup-levels" id="hc-log-cleanup-levels">
                            <?php foreach ($aLevels as $nLevel => $sLevel): ?>
                                <label class="hc-log-checkbox"><input type="checkbox" id="hc-log-delete-level-<?php p($nLevel); ?>"><?php p($l->t($sLevel)); ?></label>
                            <?php endforeach; ?>
                        </div>
                        <label class="hc-log-checkbox"><input type="radio" name="hc-log-cleanup-scope" id="hc-log-cleanup-records"><?php p($l->t('Selected records on this page')); ?></label>
                        <label class="hc-log-checkbox"><input type="radio" name="hc-log-cleanup-scope" id="hc-log-cleanup-filtered"><?php p($l->t('All records matching active filters')); ?></label>
                        <p id="hc-log-cleanup-filter-summary" class="hc-log-muted"></p>
                        <label class="hc-log-checkbox"><input type="radio" name="hc-log-cleanup-scope" id="hc-log-cleanup-all"><?php p($l->t('Entire log, including unreadable records')); ?></label>
                        <p id="hc-log-cleanup-estimate" class="hc-log-muted" role="status"></p>
                    </fieldset>
                    <fieldset class="hc-log-cleanup-fieldset">
                        <legend><?php p($l->t('Backup')); ?></legend>
                        <label class="hc-log-checkbox"><input type="radio" name="hc-log-cleanup-backup" id="hc-log-cleanup-backup" checked><?php p($l->t('Create a backup of removed records')); ?></label>
                        <label class="hc-log-checkbox"><input type="radio" name="hc-log-cleanup-backup" id="hc-log-cleanup-no-backup"><?php p($l->t('Do not create a separate backup')); ?></label>
                        <fieldset class="hc-log-policy">
                            <legend><?php p($l->t('Global backup settings')); ?></legend>
                            <label class="hc-log-checkbox"><input type="checkbox" id="hc-log-policy-backup" checked><?php p($l->t('Back up deleted records by default')); ?></label>
                            <div class="hc-log-policy-controls">
                                <label><?php p($l->t('Maximum number of backups')); ?> <input type="number" id="hc-log-policy-limit" min="1" max="100" step="1" value="5"></label>
                                <button type="button" id="hc-log-policy-save"><?php p($l->t('Save settings')); ?></button>
                            </div>
                            <p id="hc-log-policy-status" role="status"></p>
                            <p class="hc-log-muted"><?php p($l->t('Oldest managed backups are removed automatically. Recovery files are protected for at least 24 hours; changed or interrupted files require review.')); ?></p>
                        </fieldset>
                    </fieldset>
                </div>
                <div class="hc-log-cleanup-actions">
                    <div class="hc-log-cleanup-confirmations">
                        <label class="hc-log-checkbox"><input type="checkbox" id="hc-log-cleanup-understand"><?php p($l->t('I understand the risks of live cleanup.')); ?></label>
                        <label class="hc-log-checkbox"><input type="checkbox" id="hc-log-cleanup-confirm"><?php p($l->t('I really want to delete the selected scope.')); ?></label>
                        <label class="hc-log-checkbox"><input type="checkbox" id="hc-log-cleanup-backup-confirm"><?php p($l->t('I have verified my backup choice.')); ?></label>
                    </div>
                    <button type="button" id="hc-log-cleanup-plan" class="hc-log-danger" disabled><?php p($l->t('Delete log')); ?></button>
                </div>
                <p id="hc-log-cleanup-status" role="status" aria-live="polite"></p>
            </div>
            <div id="hc-log-panel-maintenance" class="hc-log-settings-panel" role="tabpanel" aria-labelledby="hc-log-tab-maintenance" hidden>
                <p class="hc-log-muted"><?php p($l->t('Global plans for all administrators. Runs via Nextcloud cron; times are approximate.')); ?></p>
                <div class="hc-log-maintenance-actions">
                    <button type="button" class="primary" id="hc-log-maintenance-add" disabled><?php p($l->t('Add plan')); ?></button>
                    <button type="button" id="hc-log-maintenance-refresh"><?php p($l->t('Refresh')); ?></button>
                    <span id="hc-log-maintenance-count" class="hc-log-muted"></span>
                </div>
                <p id="hc-log-maintenance-status" role="status" aria-live="polite"></p>
                <form id="hc-log-maintenance-form" hidden>
                    <fieldset id="hc-log-maintenance-fields" class="hc-log-maintenance-fields">
                        <legend id="hc-log-maintenance-edit-title"><?php p($l->t('Add plan')); ?></legend>
                        <label><?php p($l->t('Plan name')); ?><input type="text" id="hc-log-maintenance-name" maxlength="80" required></label>
                        <label class="hc-log-checkbox"><input type="checkbox" id="hc-log-maintenance-enabled"><?php p($l->t('Enable plan')); ?></label>
                        <fieldset>
                            <legend><?php p($l->t('Selected levels only')); ?></legend>
                            <div class="hc-log-maintenance-levels">
                                <?php foreach ($aLevels as $nLevel => $sLevel): ?>
                                    <label class="hc-log-checkbox"><input type="checkbox" id="hc-log-maintenance-level-<?php p($nLevel); ?>"><?php p($l->t($sLevel)); ?></label>
                                <?php endforeach; ?>
                            </div>
                        </fieldset>
                        <div class="hc-log-maintenance-grid">
                            <label><?php p($l->t('Action')); ?>
                                <select id="hc-log-maintenance-action">
                                    <option value="backup"><?php p($l->t('Backup only')); ?></option>
                                    <option value="delete"><?php p($l->t('Delete only')); ?></option>
                                    <option value="backup_delete"><?php p($l->t('Backup then delete')); ?></option>
                                </select>
                            </label>
                            <label><?php p($l->t('Frequency')); ?>
                                <select id="hc-log-maintenance-frequency">
                                    <option value="daily"><?php p($l->t('Daily')); ?></option>
                                    <option value="weekly"><?php p($l->t('Weekly')); ?></option>
                                </select>
                            </label>
                            <label id="hc-log-maintenance-weekday-row"><?php p($l->t('Day of week')); ?>
                                <select id="hc-log-maintenance-weekday">
                                    <?php foreach (['Monday','Tuesday','Wednesday','Thursday','Friday','Saturday','Sunday'] as $nDay => $sDay): ?>
                                        <option value="<?php p($nDay+1); ?>"><?php p($l->t($sDay)); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </label>
                            <label><?php p($l->t('Time')); ?><input type="time" id="hc-log-maintenance-time" value="03:00" required></label>
                            <label class="hc-log-maintenance-zone"><?php p($l->t('Time zone')); ?>
                                <input type="text" id="hc-log-maintenance-timezone" list="hc-log-maintenance-zones" maxlength="80" required value="UTC">
                                <datalist id="hc-log-maintenance-zones">
                                    <?php foreach (\DateTimeZone::listIdentifiers(\DateTimeZone::ALL_WITH_BC) as $sZone): ?><option value="<?php p($sZone); ?>"></option><?php endforeach; ?>
                                </datalist>
                            </label>
                        </div>
                        <p class="hc-log-muted"><?php p($l->t('Selected levels across the entire active log; unreadable records are preserved. Managed backup retention applies.')); ?></p>
                        <div id="hc-log-maintenance-confirmation" hidden>
                            <p class="hc-log-cleanup-warning"><?php p($l->t('Experimental live cleanup: concurrent writes may remain in the private recovery file. Check it before removing it.')); ?></p>
                            <label class="hc-log-checkbox"><input type="checkbox" id="hc-log-maintenance-confirm"><?php p($l->t('I authorize this plan to automatically delete the selected levels with the chosen backup option.')); ?></label>
                        </div>
                        <div class="hc-log-maintenance-actions">
                            <button type="submit" class="primary" id="hc-log-maintenance-save"><?php p($l->t('Save settings')); ?></button>
                            <button type="button" id="hc-log-maintenance-cancel"><?php p($l->t('Cancel')); ?></button>
                        </div>
                    </fieldset>
                </form>
                <div id="hc-log-maintenance-list" class="hc-log-maintenance-list"></div>
            </div>
            <?php foreach (['ntfy'=>'notifications','native'=>'native-notifications'] as $sChannel => $sNotificationTab): ?>
            <div id="hc-log-panel-<?php p($sNotificationTab); ?>" class="hc-log-settings-panel" role="tabpanel" aria-labelledby="hc-log-tab-<?php p($sNotificationTab); ?>" hidden>
                <form id="hc-log-<?php p($sChannel); ?>-form" class="hc-log-ntfy-form">
                    <fieldset id="hc-log-<?php p($sChannel); ?>-fields" class="hc-log-ntfy-fields" disabled>
                        <legend><?php p($l->t($sChannel === 'ntfy' ? 'NTFY notifications' : 'Nextcloud notifications')); ?></legend>
                        <label class="hc-log-checkbox"><input type="checkbox" id="hc-log-<?php p($sChannel); ?>-enabled"><?php p($l->t('Enable automatic notifications')); ?></label>
                        <p class="hc-log-muted"><?php p($l->t('Personal settings for this administrator. Only severity counts are sent, never log details.')); ?></p>
                        <?php if ($sChannel === 'native'): ?>
                            <p class="hc-log-muted"><?php p($l->t('Notifications appear in your Nextcloud notification bell. No external server or token is needed.')); ?></p>
                        <?php endif; ?>
                        <div class="hc-log-ntfy-grid">
                            <?php if ($sChannel === 'ntfy'): ?>
                            <fieldset>
                                <legend><?php p($l->t('Notification destination')); ?></legend>
                                <label><?php p($l->t('Server')); ?>
                                    <select id="hc-log-<?php p($sChannel); ?>-server">
                                        <option value="public"><?php p($l->t('Public server')); ?> (ntfy.sh)</option>
                                        <option value="private"><?php p($l->t('Private server')); ?></option>
                                    </select>
                                </label>
                                <div id="hc-log-<?php p($sChannel); ?>-private" hidden>
                                    <label><?php p($l->t('Private server URL')); ?><input type="url" id="hc-log-<?php p($sChannel); ?>-url" placeholder="https://ntfy.example.org" maxlength="512"></label>
                                    <label class="hc-log-checkbox"><input type="checkbox" id="hc-log-<?php p($sChannel); ?>-local"><?php p($l->t('Allow local network destination')); ?></label>
                                </div>
                                <label><?php p($l->t('Topic')); ?><input type="text" id="hc-log-<?php p($sChannel); ?>-topic" maxlength="64" autocomplete="off" spellcheck="false"></label>
                                <label><?php p($l->t('Access token (optional)')); ?><input id="hc-log-<?php p($sChannel); ?>-token" type="password" maxlength="512" autocomplete="new-password"></label>
                                <label id="hc-log-<?php p($sChannel); ?>-remove-row" class="hc-log-checkbox" hidden><input type="checkbox" id="hc-log-<?php p($sChannel); ?>-remove"><?php p($l->t('Remove saved token')); ?></label>
                                <p class="hc-log-muted"><?php p($l->t('Use a hard-to-guess or protected topic. Tokens require HTTPS.')); ?></p>
                            </fieldset>
                            <?php endif; ?>
                            <fieldset>
                                <legend><?php p($l->t('Notification levels')); ?></legend>
                                <label class="hc-log-checkbox"><input type="checkbox" id="hc-log-<?php p($sChannel); ?>-all"><?php p($l->t('All levels')); ?></label>
                                <?php foreach ($aLevels as $nLevel => $sLevel): ?>
                                    <label class="hc-log-checkbox"><input type="checkbox" id="hc-log-<?php p($sChannel); ?>-level-<?php p($nLevel); ?>"><?php p($l->t($sLevel)); ?></label>
                                <?php endforeach; ?>
                                <label><?php p($l->t('Delivery mode')); ?>
                                    <select id="hc-log-<?php p($sChannel); ?>-mode">
                                        <option value="batch"><?php p($l->t('Batched notifications')); ?></option>
                                        <option value="daily"><?php p($l->t('Daily report')); ?></option>
                                        <option value="both"><?php p($l->t('Batches and daily report')); ?></option>
                                    </select>
                                </label>
                            </fieldset>
                            <fieldset id="hc-log-<?php p($sChannel); ?>-batching">
                                <legend><?php p($l->t('Batched notifications')); ?></legend>
                                <label><?php p($l->t('Quiet time (minutes)')); ?><input type="number" id="hc-log-<?php p($sChannel); ?>-quiet" min="0" max="1440" step="1"></label>
                                <label><?php p($l->t('Maximum wait (minutes)')); ?><input type="number" id="hc-log-<?php p($sChannel); ?>-max" min="1" max="1440" step="1"></label>
                                <p class="hc-log-muted"><?php p($l->t('New entries restart the quiet time, but never extend the maximum wait.')); ?></p>
                            </fieldset>
                            <fieldset id="hc-log-<?php p($sChannel); ?>-schedule">
                                <legend><?php p($l->t('Daily reporting window')); ?></legend>
                                <label><?php p($l->t('Daily time')); ?><input type="time" id="hc-log-<?php p($sChannel); ?>-time" required></label>
                                <label><?php p($l->t('Time zone')); ?><input type="text" id="hc-log-<?php p($sChannel); ?>-zone" maxlength="80" placeholder="Europe/Prague" required spellcheck="false"></label>
                                <p class="hc-log-muted"><?php p($l->t('Delivery runs via Nextcloud cron; times are approximate.')); ?></p>
                            </fieldset>
                            <fieldset class="hc-log-ntfy-alarm">
                                <legend><?php p($l->t('Log volume alarm')); ?></legend>
                                <label class="hc-log-checkbox"><input type="checkbox" id="hc-log-<?php p($sChannel); ?>-alarm"><?php p($l->t('Send an immediate alarm above the daily limit')); ?></label>
                                <div id="hc-log-<?php p($sChannel); ?>-alarm-options" class="hc-log-ntfy-alarm-options" hidden>
                                    <label><?php p($l->t('Normal daily count')); ?><input type="number" id="hc-log-<?php p($sChannel); ?>-baseline" min="0" max="100000000" step="1"></label>
                                    <label><?php p($l->t('Percentage increase')); ?><input type="number" id="hc-log-<?php p($sChannel); ?>-increase" min="0" max="10000" step="1"></label>
                                    <label><?php p($l->t('Minimum alarm count')); ?><input type="number" id="hc-log-<?php p($sChannel); ?>-minimum" min="1" max="100000000" step="1"></label>
                                    <p class="hc-log-ntfy-threshold"><?php p($l->t('Alarm at')); ?>: <strong id="hc-log-<?php p($sChannel); ?>-threshold">–</strong></p>
                                    <label id="hc-log-<?php p($sChannel); ?>-after-row" class="hc-log-checkbox hc-log-ntfy-wide"><input type="checkbox" id="hc-log-<?php p($sChannel); ?>-after"><?php p($l->t('Also send the daily report after an alarm')); ?></label>
                                </div>
                            </fieldset>
                        </div>
                        <p class="hc-log-muted"><?php p($l->t('Changing settings starts a new monitoring period. Save before testing.')); ?></p>
                        <div class="hc-log-ntfy-actions">
                            <button type="submit" class="primary" id="hc-log-<?php p($sChannel); ?>-save"><?php p($l->t('Save settings')); ?></button>
                            <button type="button" id="hc-log-<?php p($sChannel); ?>-test" disabled><?php p($l->t('Send test notification')); ?></button>
                            <button type="button" id="hc-log-<?php p($sChannel); ?>-refresh"><?php p($l->t('Apply / refresh')); ?></button>
                        </div>
                    </fieldset>
                </form>
                <p id="hc-log-<?php p($sChannel); ?>-status" role="status" aria-live="polite"></p>
                <div id="hc-log-<?php p($sChannel); ?>-state" class="hc-log-ntfy-state" hidden>
                    <div id="hc-log-<?php p($sChannel); ?>-pending-row"><span><?php p($l->t('Pending entries')); ?></span><strong id="hc-log-<?php p($sChannel); ?>-pending">0</strong></div>
                    <div id="hc-log-<?php p($sChannel); ?>-window-row"><span><?php p($l->t('Entries in current period')); ?></span><strong id="hc-log-<?php p($sChannel); ?>-window">0</strong></div>
                    <div><span><?php p($l->t('Last notification')); ?></span><strong id="hc-log-<?php p($sChannel); ?>-last">–</strong></div>
                    <div id="hc-log-<?php p($sChannel); ?>-next-row"><span><?php p($l->t('Next daily time')); ?></span><strong id="hc-log-<?php p($sChannel); ?>-next">–</strong></div>
                    <div id="hc-log-<?php p($sChannel); ?>-retry-row" hidden><span><?php p($l->t('Next retry')); ?></span><strong id="hc-log-<?php p($sChannel); ?>-retry">–</strong></div>
                </div>
                <p id="hc-log-<?php p($sChannel); ?>-gap" class="hc-log-muted" hidden><?php p($l->t('A log collection gap was detected; counts may be incomplete.')); ?></p>
            </div>
            <?php endforeach; ?>
            <div id="hc-log-panel-external-logging" class="hc-log-settings-panel" role="tabpanel" aria-labelledby="hc-log-tab-external-logging" hidden>
                <form id="hc-log-forward-form" class="hc-log-ntfy-form">
                    <fieldset id="hc-log-forward-fields" class="hc-log-ntfy-fields" disabled>
                        <legend><?php p($l->t('External logging')); ?></legend>
                        <label class="hc-log-checkbox"><input type="checkbox" id="hc-log-forward-enabled"><?php p($l->t('Enable external logging')); ?></label>
                        <p class="hc-log-muted"><?php p($l->t('Global administrator setting. Full individual records may contain sensitive data. Use a trusted server.')); ?></p>
                        <div class="hc-log-ntfy-grid">
                            <fieldset>
                                <legend><?php p($l->t('Server')); ?></legend>
                                <label><?php p($l->t('Transport')); ?>
                                    <select id="hc-log-forward-transport">
                                        <option value="udp4">Syslog RFC5424 – UDP (IPv4)</option>
                                        <option value="tcp">Syslog RFC5424 – TCP</option>
                                        <option value="tls">Syslog RFC5424 – TLS</option>
                                        <option value="gelf">Graylog GELF HTTP(S)</option>
                                    </select>
                                </label>
                                <div id="hc-log-forward-syslog">
                                    <label><?php p($l->t('Hostname / IP address')); ?><input id="hc-log-forward-host" type="text" maxlength="253" placeholder="graylog.example.org" spellcheck="false"></label>
                                    <label><?php p($l->t('Port')); ?><input id="hc-log-forward-port" type="number" min="1" max="65535" step="1"></label>
                                    <label><?php p($l->t('Syslog facility')); ?><select id="hc-log-forward-facility">
                                        <?php foreach (['kern','user','mail','daemon','auth','syslog','lpr','news','uucp','clock','authpriv','ftp','ntp','audit','alert','clock2','local0','local1','local2','local3','local4','local5','local6','local7'] as $nFacility=>$sFacility): ?>
                                            <option value="<?php p($nFacility); ?>"><?php p($sFacility); ?> (<?php p($nFacility); ?>)</option>
                                        <?php endforeach; ?>
                                    </select></label>
                                </div>
                                <div id="hc-log-forward-gelf" hidden>
                                    <label>GELF URL<input id="hc-log-forward-url" type="url" maxlength="512" placeholder="https://graylog.example.org/gelf"></label>
                                    <label class="hc-log-checkbox"><input type="checkbox" id="hc-log-forward-allowLocal"><?php p($l->t('Allow local network destination')); ?></label>
                                    <label class="hc-log-checkbox"><input type="checkbox" id="hc-log-forward-allowHttp"><?php p($l->t('Allow unencrypted HTTP')); ?></label>
                                    <label><?php p($l->t('Authorization header (optional)')); ?><input id="hc-log-forward-header" type="text" placeholder="Authorization" maxlength="64"></label>
                                    <label><?php p($l->t('Header value (optional)')); ?><input id="hc-log-forward-secret" type="password" maxlength="1024" autocomplete="new-password"></label>
                                    <label id="hc-log-forward-remove-row" class="hc-log-checkbox" hidden><input type="checkbox" id="hc-log-forward-remove"><?php p($l->t('Remove saved token')); ?></label>
                                </div>
                                <label><?php p($l->t('Source name')); ?><input id="hc-log-forward-source" type="text" maxlength="128" spellcheck="false" required></label>
                            </fieldset>
                            <fieldset>
                                <legend><?php p($l->t('Filters')); ?></legend>
                                <label class="hc-log-checkbox"><input type="checkbox" id="hc-log-forward-all"><?php p($l->t('All levels')); ?></label>
                                <?php foreach ($aLevels as $nLevel=>$sLevel): ?>
                                    <label class="hc-log-checkbox"><input type="checkbox" id="hc-log-forward-level-<?php p($nLevel); ?>"><?php p($l->t($sLevel)); ?></label>
                                <?php endforeach; ?>
                                <label><?php p($l->t('Applications (comma separated, empty = all)')); ?><input id="hc-log-forward-apps" type="text" maxlength="2048" placeholder="hc_hclogmanager, core"></label>
                                <p class="hc-log-muted"><?php p($l->t('Every matching new entry is forwarded separately. No duplicate suppression.')); ?></p>
                                <p class="hc-log-muted"><?php p($l->t('UDP and TCP do not confirm receipt. Prefer TLS or HTTPS for sensitive logs.')); ?></p>
                            </fieldset>
                        </div>
                        <label class="hc-log-checkbox"><input type="checkbox" id="hc-log-forward-confirm"><?php p($l->t('I authorize forwarding detailed logs to this destination.')); ?></label>
                        <label id="hc-log-forward-move-row" class="hc-log-checkbox" hidden><input type="checkbox" id="hc-log-forward-move"><?php p($l->t('I authorize moving pending entries to the new destination.')); ?></label>
                        <div class="hc-log-ntfy-actions">
                            <button type="submit" class="primary" id="hc-log-forward-save"><?php p($l->t('Save settings')); ?></button>
                            <button type="button" id="hc-log-forward-test" disabled><?php p($l->t('Send test message')); ?></button>
                            <button type="button" id="hc-log-forward-purge" disabled><?php p($l->t('Discard pending queue')); ?></button>
                        </div>
                    </fieldset>
                </form>
                <button type="button" id="hc-log-forward-refresh"><?php p($l->t('Refresh')); ?></button>
                <p id="hc-log-forward-status" role="status" aria-live="polite"></p>
                <div id="hc-log-forward-state" class="hc-log-ntfy-state" hidden>
                    <?php foreach (['pending'=>'Pending entries','size'=>'Queue size','sent'=>'Transferred entries','skipped'=>'Skipped invalid entries','discarded'=>'Discarded entries','last'=>'Last transfer','retry'=>'Next retry','result'=>'Transfer status'] as $sField=>$sTitle): ?>
                        <div><span><?php p($l->t($sTitle)); ?></span><strong id="hc-log-forward-<?php p($sField); ?>">–</strong></div>
                    <?php endforeach; ?>
                </div>
                <p id="hc-log-forward-gap" class="hc-log-muted" hidden><?php p($l->t('A log collection gap was detected; counts may be incomplete.')); ?></p>
                <p id="hc-log-forward-blocked" class="hc-log-muted" hidden><?php p($l->t('Queue limit reached. Log collection and cleanup may be delayed.')); ?></p>
            </div>
            <div id="hc-log-panel-about" class="hc-log-settings-panel" role="tabpanel" aria-labelledby="hc-log-tab-about" hidden><div id="hc-log-about-host"></div></div>
        </section>
    </div>
</div>
