[Česky](../cz/VYVOJ_A_VYDANI.md) · [Project home](../../README.md)

# Development and contributions

## Project structure

The app ID is `hc_hclogmanager`. The app version, platform requirements and project links are declared in [appinfo/info.xml](../../src/appinfo/info.xml).

| Directory | Contents |
|---|---|
| `src/` | App metadata, PHP code, migrations, background jobs, templates, JS/CSS and eleven translation catalogs |
| `tests/` | Regression tests |
| `scripts/` | Local build and validation tools |
| `docs/` | Documentation and [offline log cleanup tool](../tools/) |

HC Shared App Core is a separate dependency; see [Core integration](02_CORE.md).

## Local development and tests

Requirements: PHP 8.3+ with mbstring, Python 3, Node.js and POSIX shell. Clone the public repository, then run from the project directory:

```sh
sh build-release.sh
```

The script verifies metadata, localization, documentation links and syntax, and runs the PHP and offline-tool regression tests. GitHub CI runs the same checks. Local build artifacts in `release/` are intended for development; install the official application through Nextcloud's app catalog.

Test changes on an isolated Nextcloud installation using synthetic records. For changes affecting storage, verify a clean installation and an upgrade from the previous version, administrator permissions, background jobs and existing data. Test file replacement, filesystem support and concurrent writers before changing cleanup behavior. Unit tests do not substitute for those integration tests.

The app catalog imports release notes from the top-level `CHANGELOG.md` and language-specific files such as `CHANGELOG.en.md` and `CHANGELOG.cs.md` inside the application archive. Each version must have a nonempty section headed by `## X.Y.Z`, exactly matching `appinfo/info.xml`. Keep the notes public, update both languages and verify that the final app archive retains the localized files.

### Optional Docker test installation

On a disposable Docker-based Nextcloud instance, inspect the installer and back up the test environment first. From the project root:

```sh
sudo sh install.sh
```

The installer detects the Nextcloud web/cron containers; an explicit web container name may be supplied. It stages the source, checks requirements, backs up the old app code, verifies the copy and invokes the targeted app update without intentionally modifying log contents, maintenance mode or running a global Nextcloud upgrade. The accompanying `uninstall.sh` disables the application and preserves files and data. Neither script is required for normal App Store installation.

## Reporting issues and contributing

When reporting an issue, describe the app version, Nextcloud/PHP version, expected behavior, actual behavior and steps to reproduce it. Use fabricated or redacted log records and screenshots that do not disclose accounts, credentials, private paths or infrastructure. Keep tests and the Czech and English guides consistent with changes.

[Report an issue](https://github.com/hacesoft/Hc_LogAnalizer/issues) · [User guide](USER_GUIDE.md) · [API](API.md)
