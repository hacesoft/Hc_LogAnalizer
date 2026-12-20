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
 * 2026-12-20 / 1.0.17: kompaktní dvousloupcová karta mazání. */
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
    <div id="hc-log-settings-host" hidden>
        <section id="hc-log-settings" class="hc-log-settings-card">
            <div class="hc-log-settings-tabs" role="tablist" aria-label="<?php p($l->t('Settings')); ?>">
                <?php foreach (['display'=>'Display','export'=>'Backup and export','cleanup'=>'Delete log','about'=>'About'] as $sTab => $sLabel): ?>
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
            <div id="hc-log-panel-about" class="hc-log-settings-panel" role="tabpanel" aria-labelledby="hc-log-tab-about" hidden><div id="hc-log-about-host"></div></div>
        </section>
    </div>
</div>
