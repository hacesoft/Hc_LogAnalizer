[Česky](../cz/02_CORE.md) · [Project home](../../README.md)

# HC Shared App Core

Hc LogManager requires [HC Shared App Core](https://apps.nextcloud.com/apps/hc_shared_app_core) (`hc_shared_app_core`) **0.31.7 or newer**, public contract `hc-shared-app-core-v1`, API version 1. The authoritative dependency declaration is [appinfo/hc_shared_app_core.json](../../src/appinfo/hc_shared_app_core.json). The administrator must install and enable Core independently; LogManager does not embed, replace or automatically update it from GitHub.

Core provides the common workspace, settings dialog, About card and related shared UI. LogManager manages its own log selection, filters, exports, administrative backup configuration and statistics. Personal preferences are stored for the signed-in administrator; changing colors or visibility never changes server logging or historic counters. The global backup policy applies to all administrators and is separate from personal preferences.

If the dependency is missing or incompatible, install/update and enable Core and reload the application. Do not disable the Core version guard.

[Core project](https://github.com/hacesoft/core) · [Installation](01_INSTALLATION.md)
