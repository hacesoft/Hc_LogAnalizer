<?php
/** Směrování aplikace. Předpony: žádné. 2026-12-18 / 1.0.0: první verze. 2026-12-18 / 1.0.2: osobní předvolby. 2026-12-18 / 1.0.3: statistika úrovní.
 * 2026-12-20 / 1.0.11: statistika Dashboardu. 2026-12-20 / 1.0.14: historie a politika.
 * 2026-12-21 / 1.0.18: osobní nastavení a test NTFY.
 * 2026-12-21 / 1.0.23: globální plány údržby.
 * 2026-12-22 / 1.0.24: nativní notifikace.
 * 2026-12-23 / 1.2.0: externí logování.
 * 2026-12-23 / 1.2.1: přehled cronu. */
return ['routes' => [
    ['name' => 'backgroundJobs#overview', 'url' => '/api/background-jobs', 'verb' => 'GET'],
    ['name' => 'externalLog#settings', 'url' => '/api/external-logging', 'verb' => 'GET'],
    ['name' => 'externalLog#save', 'url' => '/api/external-logging', 'verb' => 'PUT'],
    ['name' => 'externalLog#test', 'url' => '/api/external-logging/test', 'verb' => 'POST'],
    ['name' => 'externalLog#purge', 'url' => '/api/external-logging/purge', 'verb' => 'POST'],
    ['name' => 'maintenance#plans', 'url' => '/api/maintenance-plans', 'verb' => 'GET'],
    ['name' => 'maintenance#save', 'url' => '/api/maintenance-plans', 'verb' => 'PUT'],
    ['name' => 'maintenance#remove', 'url' => '/api/maintenance-plans/remove', 'verb' => 'POST'],
    ['name' => 'notification#nativeSettings', 'url' => '/api/native-notifications', 'verb' => 'GET'],
    ['name' => 'notification#nativeSave', 'url' => '/api/native-notifications', 'verb' => 'PUT'],
    ['name' => 'notification#nativeTest', 'url' => '/api/native-notifications/test', 'verb' => 'POST'],
    ['name' => 'notification#settings', 'url' => '/api/notifications', 'verb' => 'GET'],
    ['name' => 'notification#save', 'url' => '/api/notifications', 'verb' => 'PUT'],
    ['name' => 'notification#test', 'url' => '/api/notifications/test', 'verb' => 'POST'],
    ['name' => 'statistics#history', 'url' => '/api/statistics', 'verb' => 'GET'],
    ['name' => 'statistics#collect', 'url' => '/api/statistics/collect', 'verb' => 'POST'],
    ['name' => 'statistics#note', 'url' => '/api/statistics/note', 'verb' => 'PUT'],
    ['name' => 'statistics#policy', 'url' => '/api/cleanup-policy', 'verb' => 'GET'],
    ['name' => 'statistics#savePolicy', 'url' => '/api/cleanup-policy', 'verb' => 'PUT'],
    ['name' => 'page#index', 'url' => '/', 'verb' => 'GET'],
    ['name' => 'log#settings', 'url' => '/api/settings', 'verb' => 'GET'],
    ['name' => 'log#saveSettings', 'url' => '/api/settings', 'verb' => 'PUT'],
    ['name' => 'dashboard#summary', 'url' => '/api/dashboard', 'verb' => 'POST'],
    ['name' => 'log#counts', 'url' => '/api/counts', 'verb' => 'POST'],
    ['name' => 'log#cleanup', 'url' => '/api/cleanup', 'verb' => 'POST'],
    ['name' => 'log#page', 'url' => '/api/logs', 'verb' => 'POST'],
]];
