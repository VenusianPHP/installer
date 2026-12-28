# Agent guidelines — venusian/installer

## Knowledge Bundle (OKF)

This package ships an Open Knowledge Format bundle at [`.okf/`](.okf/) (excluded from Composer dist via `.gitattributes` `export-ignore`).

Before changing installer code or advising on `venusian new`:

1. Read [`.okf/index.md`](.okf/index.md) first (progressive disclosure).
2. Open only the linked concepts needed for the task.
3. Prefer `status: stable` concepts; treat `deprecated` as historical only.
4. When you learn something durable about **this package**, update the affected `.okf` concept(s) and append `.okf/log.md`. A concept re-checked against the tree may carry `verified` + `verification_key` (`<agent>@<commit>`) and `status: stable`; a concept an agent creates stays `status: draft` until a human verifies it.
5. Keep the `.okf` bundle at the **package root** only — do not nest extra `.okf` folders under `src/` or `tests/`.
6. Framework, skeleton, and probe knowledge belongs in those packages' own `.okf` bundles, not here.
7. The README carries a mermaid overview of the `new` flow; keep it in step with [.okf/core/node-orchestration.md](.okf/core/node-orchestration.md).

## Package rules (quick) — 0.12.0

- Composer: `venusian/installer` **0.12.0**. PHP `^8.4|^8.5|^8.6`. Global Composer CLI; bin is `bin/venusian` (Symfony Console app) with `new`, `install:ext`, `install:toolkit-ext`, `install:sdk`.
- `bin/venusian` passes the version to `Application`; it must equal `composer.json` `version` (`tests/BinaryTest.php` enforces it).
- From a checkout: `composer install` then `php bin/venusian` shows the command list.
- **One PHP binary.** Every process runs under `PHP_BINARY`: composer through `Host::phpCommand()` (`[PHP_BINARY, $path]` for a PHP script or phar), PIE, `php --ri`, the skeleton's `computer`, and the release watcher's update and re-exec. Never run a PHP script by its shebang.
- Orchestration uses `projectsaturnstudios/pocketflow-php`: `new` runs `NewApplicationFlow` = Start → ComposerFinder → ProjectCreation → `ExtensionsFlow` → `TopsideFlow` → `ScrapyardFlow`. See [.okf/core/node-orchestration.md](.okf/core/node-orchestration.md), [.okf/core/extensions-flow.md](.okf/core/extensions-flow.md), [.okf/core/topside-flow.md](.okf/core/topside-flow.md) and [.okf/core/scrapyard-flow.md](.okf/core/scrapyard-flow.md).
- Every flow transition has a **named action**. PocketFlow reads a `null` return as `default`, so a node stops the flow by returning `null` and no node has a `default` successor. A nested flow returns its last node's action; the three optional flows each take `then:` and return it however they end, an error included, so the flow around them goes on.
- `ExtensionsFlow` (`src/Workflows/Extensions/`) installs `FirstPartyExtension` cases: Offer → Select → CompanionOffer → Route, then by the route picked (`InstallRoute`): `PackageInstallNode` (Homebrew bottles or apt packages, the extensions they lack going on to PIE), PhpConfigFinder → PieFinder → (PieInstall) → `ExtensionInstallNode`, or `InstallerNode` (a clone of the newest tag on the line, run through its own install script). `--via` or the bag's `via` names the route; with no terminal and none named it is PIE. It reaches the machine only through `Host` and `ProcessRunner`; tests swap both (`tests/Fakes/`).
- `new` and `install:ext {ext?}` offer `FirstPartyExtension::core()` (epoll, kqueue, multicurl); `install:toolkit-ext {ext?}` offers `toolkits()` (appkit, gtk, qt, raven). Companions are avkit with appkit and gstreamer with gtk or raven (when pkg-config finds GStreamer 1.24.2).
- Packages are asked for per extension: `RouteNode` reads the tap's formula file or the apt repository's signed `Packages` list for the running PHP's series. Never a list of what they carry in this repository.
- `new` creates `venusian/venusian:^0.12` via Composer (`--remove-vcs --prefer-dist`), then optionally asks the entry script's and main application's names and the presentation mode (`PresentationMode`: toolkit, staged, mapped, panel), requires `venusian/topside:^0.12` and runs `php computer topside:install --entry= --application= --mode= --no-interaction`. It exits 0 once the application exists, 1 otherwise.
- The toolkit SDK step is offered in toolkit mode only. It installs each selected `Toolkit`'s extension, then `composer require jovian/topside-{toolkit}:^0.12` only once they load, then each `VideoPackage` whose extension loads, and writes the first installed toolkit to the application's `.env` as `UI_TOOLKITS_DEFAULT_LIBRARY` unless the file names one.
- The ScrapyardIO step requires `scrapyard-io/framework:^0.12`, runs `php computer scrapyard-io:install --driver=` on the terminal for the `ScrapyardAdapter` picked (native on Linux; ftdi on Linux and macOS), then requires the adapter's package. That command installs the adapter's extensions itself; the installer's catalog does not hold them.
- CLI option / package maps live in **string-backed enums** under `src/Enums/` (FULLY UPPERCASE cases), not class constants.
- `install:sdk` runs `[...Host::phpCommand(composer), 'global', 'require', BuildPackage::COMPOSER, '--no-interaction']` (`venusian/build:^0.12`). `bin/venusian` then adds the commands that `ToolCommands::fromInstalled()` finds: each installed package of Composer type `BuildPackage::TOOL_TYPE` (`venusian-tool`) declares command classes under `extra.venusian.commands`, added when the class exists and extends Symfony's `Command`.
- Tests: Pest v5 (v4 does not install under PHP 8.6), no network, no real `composer`, `pie`, `brew`, `apt-get` or `git`. `tests/BinaryTest.php` runs `bin/venusian` locally with the update check off; `tests/Console/NewApplicationCommandTest.php` runs `new` against a stand-in `composer` on a private `PATH`, and with `FakeHost` / `FakeProcessRunner`. Prompts are driven with `Prompt::fake()`: a prompt with no key left waits for ever, so a test answers every question its run reaches (`newApp()` declines ScrapyardIO, the last one, unless told otherwise).
