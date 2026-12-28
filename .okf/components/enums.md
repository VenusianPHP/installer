---
type: Module
title: Enums
description: String- and int-backed enums for the skeleton, Topside, venusian/build, the main application's kernel, the first-party extensions, the toolkits, PIE, Packagist identity, and release-channel numbers.
resource: src/Enums
tags: [component, enum]
generated: { by: "claude-code/claude-opus-5-5", at: "2026-11-24T00:00:00Z" }
status: draft
sources:
  - id: skeleton
    resource: src/Enums/SkeletonPackage.php
    title: SkeletonPackage
  - id: topside
    resource: src/Enums/TopsidePackage.php
    title: TopsidePackage
  - id: build
    resource: src/Enums/BuildPackage.php
    title: BuildPackage
  - id: kernel
    resource: src/Enums/PresentationMode.php
    title: PresentationMode
  - id: video
    resource: src/Enums/VideoPackage.php
    title: VideoPackage
  - id: package
    resource: src/Enums/InstallerPackage.php
    title: InstallerPackage
  - id: channel
    resource: src/Enums/InstallerReleaseChannel.php
    title: InstallerReleaseChannel
  - id: extension
    resource: src/Enums/FirstPartyExtension.php
    title: FirstPartyExtension
  - id: toolkit
    resource: src/Enums/Toolkit.php
    title: Toolkit
  - id: pie
    resource: src/Enums/PiePackage.php
    title: PiePackage
  - id: enums-test
    resource: tests/Enums/EnumsTest.php
    title: Pest coverage for the package enums
  - id: extension-test
    resource: tests/Enums/FirstPartyExtensionTest.php
    title: Pest coverage for FirstPartyExtension, Toolkit and PiePackage
---

# Convention

Backed PHP enums under `src/Enums/`. Cases are FULLY UPPERCASE. No class-level constants for these maps.[^enums-test]

# SkeletonPackage (`string`)

| Case | Value |
|------|-------|
| `VENUSIAN` | `venusian/venusian:^0.12` — the create-project token |
| `CONSOLE` | `computer` — the skeleton's console, run as `[php, 'computer', …]` |
| `ENTRY` | `main` — the skeleton's entry script, the entry-script prompt's default |
| `APPLICATION` | `MainApplication` — the skeleton's main application, the class-name prompt's default |

[^skeleton][^enums-test]

# TopsidePackage (`string`)

| Case | Value |
|------|-------|
| `COMPOSER` | `venusian/topside:^0.12` — what `composer require` takes |
| `INSTALL_COMMAND` | `topside:install` — Topside's command that sets the skeleton up for toolkit windows |

[^topside][^enums-test]

# BuildPackage (`string`)

| Case | Value |
|------|-------|
| `COMPOSER` | `venusian/build:^0.12` — what `composer global require` takes |
| `TOOL_TYPE` | `venusian-tool` — the Composer package type whose commands the installer adds |

[^build][^enums-test]

# PresentationMode (`string`)

| Case | Value | `kernel()` |
|------|-------|------------|
| `TOOLKIT` | `toolkit` — the prompt's default | `WindowedMVCApplication` |
| `STAGED` | `staged` | `WindowStageApplication` |
| `MAPPED` | `mapped` | `DisplayApplication` |
| `PANEL` | `panel` | `DisplayApplication` |

What `topside:install --mode` takes; `description()` is the prompt's row.[^kernel][^enums-test]

# FirstPartyExtension (`string`)

Value = the token `pie install` takes: Packagist package + version line.[^extension][^extension-test]

| Case | Value | `unsupportedOn($os_family)` |
|------|-------|-----------------------------|
| `EPOLL` | `php-io-extensions/epoll:^0.12` | `Linux only` unless `Linux` |
| `KQUEUE` | `php-io-extensions/kqueue:^0.12` | `macOS only` unless `Darwin` |
| `MULTICURL` | `php-io-extensions/multicurl:^0.12` | `not on Windows` on `Windows` |
| `APPKIT`, `AVKIT` | `php-io-extensions/{name}:^0.12` | `macOS only` unless `Darwin` |
| `GTK`, `QT`, `RAVEN`, `GSTREAMER` | `php-io-extensions/{name}:^0.12` | `Linux and macOS only` unless `Linux` or `Darwin` |

`extension()` = lowercase case name (each package's `php-ext.extension-name`). `core()` = `[EPOLL, KQUEUE, MULTICURL]` (`new`, `install:ext`). `toolkits()` = `[APPKIT, GTK, QT, RAVEN]` (`install:toolkit-ext`). `named($name, ?$catalog)` = case by extension name, case-insensitive, within the catalog (every case when null), or `null`. `package()` = value without the version line. `line()` = `0.12`. `developmentToken()` = `package:0.12.x-dev`. `description()` = the few words shown in the list. `companions()` = what is offered along with it: `[GSTREAMER]` for `GTK` and `RAVEN`, none for the rest; gstreamer is in neither `core()` nor `toolkits()`. `pkgConfigModules()` = the pkg-config modules a companion is offered only with: GStreamer 1.24.2 for `GSTREAMER`, `null` for the rest. The OS families follow each package's `php-ext.os-families`.

# Toolkit (`string`)

Value = the `composer require` token of the jovian adapter.[^toolkit][^extension-test]

| Case | Value | `extension()` |
|------|-------|---------------|
| `APPKIT` | `jovian/topside-appkit:^0.12` | appkit (`macOS only` elsewhere) |
| `GTK` | `jovian/topside-gtk:^0.12` | gtk |
| `QT` | `jovian/topside-qt:^0.12` | qt |
| `RAVEN` | `jovian/topside-raven:^0.12` | raven |

`key()` = lowercase name. `package()`, `extension()` (the extension its adapter is written over), `description()` and `unsupportedOn()` come from that extension. Each toolkit needs its own extension and no other ([Topside flow](/core/topside-flow.md)).

# VideoPackage (`string`)

Value = the `composer require` token of a jovian video package.[^video][^extension-test]

| Case | Value | `extension()` | `toolkits()` |
|------|-------|---------------|--------------|
| `GSTREAMER` | `jovian/topside-gstreamer:^0.12` | `GSTREAMER` | `GTK`, `RAVEN` |
| `AVKIT` | `jovian/topside-avkit:^0.12` | `AVKIT` | `APPKIT` |

`key()` = lowercase name; `package()` = value without the version line. Each is required after the adapter of a toolkit it plays for, once its extension loads.

# InstallRoute, PackageSource, AptRelease (`string`)

| Enum | Cases | Used by |
|---|---|---|
| `InstallRoute` | `PACKAGES` `packages`, `PIE` `pie`, `INSTALLER` `installer`: what `--via` takes; `label($os)` is Homebrew or apt for packages | `RouteNode` |
| `PackageSource` | the apt repository's URL, key URL, keyring and list paths, the tap, the PHP tap, and the tap's raw formula URL; `aptLine()`, `aptIndex()`, `brewFormula()` | `RouteNode`, `PackageInstallNode` |
| `AptRelease` | `TRIXIE`, `NOBLE`, `RESOLUTE`: the codenames the apt repository publishes for | `RouteNode` |

`FirstPartyExtension` gives each route its names: `systemPackage($series)` (`php8.4-zts-appkit`), `repository()`, `tagPattern()` (`v0.12.*`) and `installerScript($os)` (`install-macos.sh`, `install-debian-trixie.sh`). Tests: `tests/Workflows/ExtensionRoutesTest.php`.

# ScrapyardPackage, ScrapyardAdapter, ToolkitEnvironment (`string`)

| Enum | Cases |
|---|---|
| `ScrapyardPackage` | `COMPOSER` `scrapyard-io/framework:^0.12`, `INSTALL_COMMAND` `scrapyard-io:install` |
| `ScrapyardAdapter` | `NATIVE` `microscrap/scrapyard-linux:^0.12` (`Linux only` elsewhere), `FTDI` `microscrap/scrapyard-ftdi:^0.12` (`not on Windows`); `key()` is the `--driver` name |
| `ToolkitEnvironment` | `DEFAULT_LIBRARY` `UI_TOOLKITS_DEFAULT_LIBRARY`: what the toolkit step writes into `.env` |

See [Scrapyard flow](/core/scrapyard-flow.md) and [Topside flow](/core/topside-flow.md). Tests: `tests/Enums/EnumsTest.php`.

# PiePackage (`string`)

| Case | Value |
|------|-------|
| `BINARY` | `pie` |
| `PHAR_URL` | `https://github.com/php/pie/releases/latest/download/pie.phar` |
| `INSTALL_DIRECTORY` | `.local/bin` (under the home directory) |
| `VERSION_MARKER` | `(PIE)` — text `pie --version` must print |

Used by `PieFinderNode` and `PieInstallNode` ([ExtensionsFlow](/core/extensions-flow.md)).[^pie][^extension-test]

# InstallerPackage (`string`)

| Case | Value |
|------|-------|
| `COMPOSER` | `venusian/installer` |
| `BINARY` | `venusian` |
| `PACKAGIST_P2_URL` | `https://repo.packagist.org/p2/venusian/installer.json` |
| `USER_AGENT` | `Venusian Installer` |
| `CACHE_BODY_FILENAME` | `venusian-installer-version-check.json` |
| `CACHE_LAST_MODIFIED_FILENAME` | `venusian-installer-last-modified` |
| `NO_UPDATE_CHECK_ENV` | `VENUSIAN_INSTALLER_NO_UPDATE_CHECK` |

`USER_AGENT` is the `User-Agent` header on Packagist requests; `exposes every InstallerPackage case value` asserts every case.[^package][^enums-test]

# InstallerReleaseChannel (`int`)

| Case | Value |
|------|-------|
| `CACHE_TTL_SECONDS` | `86400` |
| `HTTP_TIMEOUT_SECONDS` | `3` |

[^channel]

[^skeleton]: SkeletonPackage
[^topside]: TopsidePackage
[^build]: BuildPackage
[^kernel]: PresentationMode
[^video]: VideoPackage
[^package]: InstallerPackage
[^channel]: InstallerReleaseChannel
[^extension]: FirstPartyExtension
[^toolkit]: Toolkit
[^pie]: PiePackage
[^enums-test]: Pest coverage for the package enums
[^extension-test]: Pest coverage for FirstPartyExtension, Toolkit and PiePackage
