[English](../en/02_CORE.md) · [Úvod projektu](../../README_CZ.md)

# HC Shared App Core

Hc LogManager vyžaduje [HC Shared App Core](https://apps.nextcloud.com/apps/hc_shared_app_core) (`hc_shared_app_core`) **0.31.7 nebo novější**, veřejný kontrakt `hc-shared-app-core-v1`, API verze 1. Autoritativní deklarace závislosti je [appinfo/hc_shared_app_core.json](../../src/appinfo/hc_shared_app_core.json). Správce instaluje a povoluje Core samostatně; LogManager jej nepřibaluje, nenahrazuje ani automaticky neaktualizuje z GitHubu.

Core poskytuje jednotnou pracovní plochu, dialog nastavení, kartu O aplikaci a společné prvky rozhraní. LogManager samostatně spravuje výběr logu, filtry, exporty, globální nastavení záloh a statistiky. Osobní předvolby jsou uložené k přihlášenému správci; změna barev nebo viditelnosti nemění serverové protokolování ani historické počty. Globální politika záloh platí pro všechny správce a je od osobních předvoleb oddělená.

Pokud závislost chybí nebo je nekompatibilní, nainstalujte/aktualizujte a povolte Core a obnovte aplikaci. Kontrolu verze Core neobcházejte.

[Projekt Core](https://github.com/hacesoft/core) · [Instalace](01_INSTALACE.md)
