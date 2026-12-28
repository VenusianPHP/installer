# Directory Update Log

## 2026-12-28

* **Update**: installer **0.12.0** — every pin on the 0.12 line: `venusian/venusian:^0.12`, `venusian/topside:^0.12`, `venusian/build:^0.12`, the extensions, and the adapters under their `jovian/topside-` names. [Package](orientation/package.md), [Enums](components/enums.md)
* **Update**: [Topside flow](core/topside-flow.md) — Topside 0.12 has `topside:install --mode` (toolkit, staged, mapped, panel) where 0.11 had `install:topside --kernel`; `MainKernel` is `PresentationMode`. Toolkit SDKs are offered in toolkit mode only. The first toolkit installed is written to `.env` as `UI_TOOLKITS_DEFAULT_LIBRARY`. avkit is offered with appkit and `jovian/topside-avkit` required once it loads. GTK on macOS installs ext-gtk alone, since `jovian/topside-gtk` 0.12 only suggests ext-appkit.
* **Creation**: [Scrapyard flow](core/scrapyard-flow.md) — `new` offers scrapyard-io/framework last and runs its `scrapyard-io:install` for the adapter picked. `TopsideFlow` and `ScrapyardFlow` are flows of their own that return their `then` however they end. [Node orchestration](core/node-orchestration.md)
* **Update**: [ExtensionsFlow](core/extensions-flow.md) — three routes after the selection: Homebrew or apt packages (asked for per extension, PIE building what they lack), PIE, and a clone run through its own installer; `--via` on `install:ext` and `install:toolkit-ext`. PIE is looked for after the list. [InstallExtensionCommand](components/install-extension-command.md), [Host](components/host.md) (`fetch()`, `realPath()`, `temporaryDirectory()`, `read()`, `write()`)
* **Measured**: a real `venusian new` from the checkout on an M1 Pro (PHP 8.4.29 ZTS from Homebrew) ended with Topside in toolkit mode, appkit installed and named in `.env`, and ScrapyardIO on the ftdi driver; the application it made opens its window. Topside and ScrapyardIO came from local checkouts through a scratch `COMPOSER_HOME`, since the released 0.12.1 and 0.12.2 have neither command. `install:toolkit-ext raven --via=packages` under Homebrew's PHP 8.6 ends `Cannot install with Homebrew: it has no package of raven for PHP 8.6.`; no extension was installed for real by any route.
* **CI**: `tests.yml` runs on branch pushes, pull requests and manual runs, on PHP 8.4, 8.5 and 8.6.

## 2026-11-28

* **Update**: installer **0.11.1** — [InstallSdkCommand and ToolCommands](components/install-sdk-command.md) return: `install:sdk` runs `[...Host::phpCommand(composer), 'global', 'require', 'venusian/build:^0.11', '--no-interaction']`, `bin/venusian` adds the commands of installed `venusian-tool` packages. [Enums](components/enums.md) — `BuildPackage`. [package](orientation/package.md), [application](components/application.md) — version and command list.
* **Update**: [package](orientation/package.md), [enums](components/enums.md), [node orchestration](core/node-orchestration.md), [new application](playbooks/new-application.md) — skeleton pin `venusian/venusian:^0.11.4`: the first release whose `main` runs the main application (`handleApplication($argv)`), which `install:topside` renames.
* **Update**: [ExtensionsFlow](core/extensions-flow.md), [Topside flow](core/topside-flow.md), [Enums](components/enums.md), [install-extension-command](components/install-extension-command.md) — `FirstPartyExtension::GSTREAMER`, `companions()`, `pkgConfigModules()`; `CompanionOfferNode` offers gstreamer with gtk or raven when pkg-config finds GStreamer 1.24.2 and PHP does not load it; `ResolveExtensionState` (the Packagist state check, shared with `ExtensionOfferNode`); `VideoPackage::GSTREAMER`, required by the toolkit step once ext-gstreamer loads and a gtk or raven adapter is in.
* **Rename**: [Topside flow](core/topside-flow.md), [Enums](components/enums.md), [new application](playbooks/new-application.md) — Topside's command is `install:topside` (`TopsidePackage::INSTALL_COMMAND`); `TopsideInstallNode` runs it after `composer require venusian/topside`, from the flow, not from a Composer script.
* **Update**: [Topside flow](core/topside-flow.md), [Node orchestration](core/node-orchestration.md), [new application](playbooks/new-application.md) — `TopsideNamesNode` asks the entry script's and main application's names and what it extends, checked as Topside's `install:surface` checks them; `TopsideInstallNode` runs `install:surface --entry --application --kernel` in place of `vendor:publish --tag=surface-config`. [Enums](components/enums.md) — `SkeletonPackage::ENTRY`, `APPLICATION`; `TopsidePackage::INSTALL_COMMAND` replaces `CONFIG_TAG`; `MainKernel`. [Host](components/host.md) — `exists()`.

## 2026-11-24

* **Update**: bundle retargeted to **0.11.0** — skeleton `venusian/venusian:^0.11.1`, extensions on `^0.11` ([package](orientation/package.md), [enums](components/enums.md), [new application](playbooks/new-application.md), [local development](playbooks/local-development.md)).
* **Creation**: [Topside flow](core/topside-flow.md) — after the PHP extensions, `new` offers venusian/topside (require + `vendor:publish --tag=surface-config`), then the toolkit SDKs (extension through PIE, then `jovian/venusian-{toolkit}`). `status: draft`.
* **Update**: [Node orchestration](core/node-orchestration.md) — `NewApplicationFlow`; composer found through `Host` and run as `Host::phpCommand()` under `PHP_BINARY`; creation through `ProcessRunner`; `composer_command` replaces `composer_binary`.
* **Update**: [ExtensionsFlow](core/extensions-flow.md) — catalogs `core()` / `toolkits()`; `pick` and `then`; php-config matched by prefix, version and thread safety when `--php-binary` prints `NONE` (Homebrew `php@8.4-zts`); the "builds for another PHP" stop removed.
* **Update**: [enums](components/enums.md) — `PCURL` → `MULTICURL`; fb, rasterize, imgdec, posi, ftdi dropped; `RAVEN`; `Toolkit`, `TopsidePackage`, `SkeletonPackage::CONSOLE`; `USER_AGENT` `Venusian Installer`. [Host](components/host.md) — `phpCommand()`, build identity. [install-extension-command](components/install-extension-command.md) — `install:toolkit-ext`. [SummarizeSteps](components/summarize-steps.md) (was SummarizeExtensions). [NewApplicationCommand](components/new-application-command.md) — exit 1 on failure, `warning` callout type. [PackagistReleaseWatcher](components/packagist-release-watcher.md) — composer and re-exec under `PHP_BINARY`, `venusian` in the PATH-miss message. [Application](components/application.md) — 0.11.0, three commands.
* **Deprecation**: [InstallSdkCommand and ToolCommands](components/install-sdk-command.md) — venusian/build decoupled from 0.11.0. [ComposerProjectCreator](components/composer-project-creator.md) — unused by `new`, removed.
* **Note**: concepts touched today are `status: draft` and carry no `verified` entry until a human verifies them.

## 2026-10-08

* **Creation**: [InstallSdkCommand and ToolCommands](components/install-sdk-command.md) — `install:sdk` runs `composer global require venusian/build`; `bin/venusian` adds the commands of every installed `venusian-tool` package (`extra.venusian.commands`), which is how `venusian build` appears. `InstallerPackage::BUILD`. `status: draft`.

## 2026-10-04

* **Update**: [ExtensionsFlow](core/extensions-flow.md) — an extension with no 0.10 tag installs from `0.10.x-dev`; `extension_tokens`.
* **Creation**: [InstallExtensionCommand](components/install-extension-command.md) — `install:ext {ext?}` over all eleven `FirstPartyExtension` cases. `status: draft`.
* **Update**: [ExtensionsFlow](core/extensions-flow.md) — catalog / `ask` / `preselect` / `extension_only`, Packagist release state, non-interactive rules, error containment. [enums](components/enums.md) — eight more cases, `offeredByNew()`, `named()`, `package()`, `line()`. [Host](components/host.md) — `releases()`.
* **Creation**: [ExtensionsFlow](core/extensions-flow.md), [Host](components/host.md), [ChecklistPrompt](components/checklist-prompt.md), [SummarizeExtensions](components/summarize-extensions.md) — the extension step `new` runs after create-project. `status: draft`.
* **Update**: [Node orchestration](core/node-orchestration.md) — fourth node `ExtensionsFlow`; rule "named actions, null stops"; finder returns `create-project`, creation returns `offer-extensions`; new bag keys.
* **Update**: [enums](components/enums.md) — `FirstPartyExtension`, `PiePackage`. [NewApplicationCommand](components/new-application-command.md) — `rtrim` on `name`, success callout carries extension outcomes, `execute()` covered by `NewApplicationCommandTest`. [ProcessRunner](components/process-runner.md) — second caller. [New application](playbooks/new-application.md) — extension step. [Local development](playbooks/local-development.md), [package](orientation/package.md) — 15 files, 81 `it()` cases, 27 source files.
* **Verification**: updated concepts re-checked against the tree; `verification_key` `claude-fable-5-1@6689f865c8b40863d13dc520135c0217579d3224`.

## 2026-09-30

* **Update**: Bundle retargeted to **0.10.0** — skeleton pin `venusian/venusian:^0.10.0` in [package](orientation/package.md), [node orchestration](core/node-orchestration.md), [ComposerProjectCreator](components/composer-project-creator.md), [enums](components/enums.md), [new application](playbooks/new-application.md) (now lists what the skeleton's hooks do).
* **Update**: [Application](components/application.md) — `ApplicationTest` covers `doRun` order and arguments; `bin/venusian` section with `BinaryTest`. [Local development](playbooks/local-development.md) — 9 files, 36 `it()` cases.
* **Update**: Facts from the removed pages folded into their components — `USER_AGENT` literal ([enums](components/enums.md)), update-failure and PATH-miss messages ([PackagistReleaseWatcher](components/packagist-release-watcher.md)), unused constructor arguments and `execute()` returning 0 ([NewApplicationCommand](components/new-application-command.md)), `actions` unwritten ([PrepareSharedBag](components/prepare-shared-bag.md)).
* **Removal**: `traps/stale-branding.md`, `traps/release-watcher-network.md`, `known-gaps.md`.
* **Verification**: every remaining concept re-checked against the tree; `verification_key` `claude-opus-5-5@1ce46f6f838641a45ffe4ab85272ad821b312ecd`.

## 2026-08-23

* **Initialization**: Created OKF v0.2 bundle for `venusian/installer` **0.8.0** — orientation, PocketFlow node orchestration, components (`new` / creator / process runner / release watcher / resolve-directory / prepare-shared-bag / enums / application), new-application and local-development playbooks, stale-branding and release-watcher-network traps, known-gaps. All concepts `status: draft` pending human verification.
* **Note**: Source pin is `SkeletonPackage::VENUSIAN = venusian/venusian:^0.8.2`. `AGENTS.md` at `693b56c` already matches. Do not rewrite the enum to `^0.8.0`.
* **Note**: `PackagistReleaseWatcher` and `InstallerPackage::USER_AGENT` still emit ScrapyardIO / `scrapyard-io` literals. Recorded in `traps/stale-branding.md` (removed 2026-09-30), not presented as intended product copy.
* **Agent verification (framework-auditor)**: Tree-checked at `693b56c0cf3a622988e1f7b8147370aec9ba492f`.
  * `verification_key`: `agent:framework-auditor@693b56c0cf3a622988e1f7b8147370aec9ba492f`
  * `verified`: `{ by: agent:framework-auditor, at: 2026-08-23T17:31:14Z }`
  * Verified concepts set to `status: stable` (OKF v0.2: verified ⇒ stable). No `human:` stamp.
  * Corrections: `trim` vs `rtrim` on `new` name; skip-env `true` and WARN line are source-only; only `USER_AGENT` is Pest-pinned; `.gitattributes` measured list; `CHANGELOG.md` and `docs/` (canvas + mermaid) absent; Pest map 7 files / 33 `it()`; CI PHP 8.4/8.5.
* **Unchanged (measured true)**: package `venusian/installer` `0.8.0`, PHP `^8.4|^8.5|^8.6`, bin `bin/venusian`, ns `Venusian\Installer\`; skeleton `venusian/venusian:^0.8.2`; flow Start → ComposerFinder → ProjectCreation; `actions => []`; enums FULLY UPPERCASE; README `# Laravel Installer`; unused command ctor deps; `execute()` always `0`; Pest v4 (`^4`, resolved `v4.7.8` on the audit machine).
