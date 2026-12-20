[Česky](../cz/VYVOJ_A_VYDANI.md) · [Project home](../../README.md)

# Development and official release

## Source layout and local checks

The stable app ID is `hc_hclogmanager`. The app version, Nextcloud/PHP compatibility and public project links are declared in [appinfo/info.xml](../../src/appinfo/info.xml). Runtime sources live under `src/`: app metadata and routes, PHP services/controllers, native migrations and background job, templates, stable JS/CSS assets, icon and eleven localization catalogs. Shared Core is an external dependency, not vendored.

The repository root contains bilingual documentation, changelogs, LICENSE, development installer, build script and regression tests. The standalone offline tool is in [docs/tools](../tools/). No release signing key, certificate secrets, access token, actual log data or database dump belongs in the source repository.

Local prerequisites: PHP 8.3+ with mbstring, Python 3, Node.js and POSIX shell. Run from a clean checkout:

```sh
sh build-release.sh
```

This checks metadata, localization catalogs, public documentation links, PHP/JS/shell syntax, reader, cleanup, dashboard, statistics and offline-tool regressions, and creates unsigned local build artifacts in `release/`. GitHub CI runs the same check. Local simulations do not prove native migrations, actual scheduler behavior or safe concurrent writes. Test a clean Nextcloud 35 installation and an upgrade from the previous version, verify the migrations, admin-only access, Core availability, statistics and backup policy on an isolated instance before release. In particular test the local filesystem's actual hardlink and concurrent-writer behavior before recommending live cleanup.

## Release artifacts and signature

Keep source and runtime distinct:

- The verified public source ZIP is the GitHub project source, including documentation, tests, build files and license. It is not an installable signed app.
- A runtime archive contains one top-level `hc_hclogmanager/` folder, with `appinfo/info.xml`, required PHP and runtime assets at the expected relative paths, including native migrations. Exclude source-only docs/tests/workflows and secrets.
- The official Nextcloud package is the final signed runtime TAR.GZ. A matching checksum and detached package signature must refer to the identical bytes. Local build artifacts are unsigned and not an official release.

The release manager first obtains an app-specific Nextcloud signing certificate using the unchanged app ID `hc_hclogmanager`. Keep the corresponding private key securely outside the source tree; share only the certificate request when requesting a certificate. Official documentation: [Code signing](https://docs.nextcloud.com/server/stable/developer_manual/app_publishing_maintenance/code_signing.html) and [Release process](https://docs.nextcloud.com/server/stable/developer_manual/app_publishing_maintenance/release_process.html).

Finish all runtime modifications **before** signing with Nextcloud's `occ integrity:sign-app`. Verify the resulting `appinfo/signature.json`, archive the exact signed folder and verify that the final TAR.GZ and detached SHA-512 signature match. Upload that unchanged TAR.GZ to a public GitHub Release, retain its checksum, and submit its public direct download URL and package signature through the Nextcloud App Store's release form for the app. Do not repack or edit the archive after signing. The App Store registration, certificate issuance and submission are release-manager actions; this repository does not sign or publish automatically.

Use the same app ID, version and AGPL-3.0-or-later license in GitHub and App Store metadata. Confirm that documentation URLs and any declared screenshots are actually public, that the published Core meets the requirement, and that the signed app is compatible with Nextcloud 35. Do not announce a release as available until the Store listing and download have been verified.

[App metadata reference](https://docs.nextcloud.com/server/stable/developer_manual/app_development/info.html) · [Screenshot guidance](APPSTORE_SCREENSHOTS.md) · [API](API.md)
