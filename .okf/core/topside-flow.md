---
type: Architecture
title: Topside flow
description: The steps of venusian new after the PHP extensions — offer venusian/topside, ask the entry script's and main application's names and the presentation mode, require it and run its topside:install, then offer the toolkit SDKs (extension through PIE, then the jovian/topside- adapter).
resource: src/Workflows/Topside/
tags: [core, pocketflow, flow, topside, toolkits]
generated: { by: "claude-code/claude-opus-5-5", at: "2026-11-28T00:00:00Z" }
status: draft
sources:
  - id: nodes
    resource: src/Workflows/Topside/
    title: The six nodes
  - id: toolkit
    resource: src/Enums/Toolkit.php
    title: Toolkit enum
  - id: topside
    resource: src/Enums/TopsidePackage.php
    title: TopsidePackage enum
  - id: command-test
    resource: tests/Console/NewApplicationCommandTest.php
    title: Pest coverage for every path through the step
  - id: kernel
    resource: src/Enums/PresentationMode.php
    title: PresentationMode enum
  - id: video
    resource: src/Enums/VideoPackage.php
    title: VideoPackage enum
  - id: install-surface
    resource: ../topside/src/Surface/Core/Console/TopsideInstallCommand.php
    title: Topside's topside:install, which sets the skeleton up for a presentation mode
  - id: gtk-adapter
    resource: ../../jovian/topside-gtk/composer.json
    title: The GTK adapter refuses to start on macOS without ext-appkit
---

# What it is

`TopsideFlow`: six nodes run as one node of [NewApplicationFlow](node-orchestration.md), after `ExtensionsFlow` returns `offer-topside`. It returns its `then` (`offer-scrapyard` in `new`) however it ends; an error inside it becomes `topside_note`, or `toolkits_note` once Topside is in.[^nodes]

```
TopsideOfferNode ── not interactive / declined: stop
        |  "name-topside"
        v
TopsideNamesNode
        |  "install-topside"
        v
TopsideInstallNode ── composer require failed, or a mode other than toolkit: stop
        |  "offer-toolkits"
        v
ToolkitOfferNode ── not interactive / declined: stop
        |  "select-toolkits"
        v
ToolkitSelectNode ── none selected: stop (a valid answer)
        |  "install-toolkits"
        v
ToolkitInstallNode
```

# Nodes

| Node | Does | Writes |
|---|---|---|
| `TopsideOfferNode` | `confirm('Install venusian/topside?')` | `topside_note` on a stop |
| `TopsideNamesNode` | `text()` for the entry script (default `main`) and the main application (default `MainApplication`), each checked as `topside:install` checks it: a name the app already has is refused through `Host::exists()`; `select()` of the `PresentationMode` cases (toolkit, staged, mapped, panel; default toolkit) | `topside_names` (`entry`, `application`, `mode`) |
| `TopsideInstallNode` | `[...composer, 'require', 'venusian/topside:^0.12', '--no-interaction']` in the app directory, then `[php, 'computer', 'topside:install', '--entry=…', '--application=…', '--mode=…', '--no-interaction']` there; a mode other than toolkit then sets `toolkits_note` (`Not offered: they are for an application in toolkit mode.`) and stops | `topside_result`: `installed, {entry} runs App\{application}, a {kernel} in {mode} mode` or `installed, but topside:install failed (exit code N)`; `topside_note` when the require fails |
| `ToolkitOfferNode` | `confirm('Install toolkit SDKs?')` | `toolkits_note` on a stop |
| `ToolkitSelectNode` | [ChecklistPrompt](/components/checklist-prompt.md) of the four `Toolkit` cases, nothing selected; a row the OS cannot have is disabled with its reason (appkit: `macOS only`; gtk, qt, raven: `Linux and macOS only`) | `toolkits_selected`, or `toolkits_note = 'None selected.'` |
| `ToolkitInstallNode` | Runs `ExtensionsFlow(catalog: the selection's extensions, ask: false, pick: false)` on a bag of its own, which offers gstreamer with gtk or raven and avkit with appkit, and asks for the route ([ExtensionsFlow](extensions-flow.md)); then per toolkit, `[php, '--ri', ext]` for each extension it needs; all load → `[...composer, 'require', 'jovian/topside-{key}:^0.12', '--no-interaction']`. Then per `VideoPackage`: a toolkit it plays for installed and `[php, '--ri', 'gstreamer']` answers → `[...composer, 'require', 'jovian/topside-gstreamer:^0.12', '--no-interaction']` | `toolkit_results` (toolkit or video package key → outcome) |

`topside:install` (Topside 0.12; 0.11 had `install:topside` with a kernel option) publishes Topside's config (the `surface-config` tag), puts the main application on the mode's kernel, renames the entry script and main application, adds the kernel's shells to the shell provider, sets `main.presentation.mode`, and for toolkit mode writes `routes/navigation.php`, a first controller and `resources/welcome.sharp.php`; it changes nothing when a step fails, and is listed only until it has run.

# Rules

* **Extensions first, adapter second.** Each adapter's composer.json requires its `ext-*`, so Composer refuses it until the extension loads. An adapter is required only once `php --ri` answers for every extension it needs.
* **One extension per toolkit.** Topside 0.12's gtk, qt and raven adapters only suggest ext-appkit on macOS (`composer.json` `suggest`; `extension_loaded('appkit')` where they use it), so GTK on a Mac installs ext-gtk alone. 0.11's GTK adapter refused to start there without it.[^gtk-adapter]
* **Already loaded** extensions are left alone: the extension flow marks them `installed` and selects only the rest.
* **One require per toolkit**, so one adapter Composer cannot resolve does not stop the others.
* **Names before the require.** The names are asked, and checked, before `composer require`, so the run after it has nothing left to refuse in a fresh skeleton.
* **Video after toolkits.** A `VideoPackage` is required once its extension loads, whether this run installed it or PHP already loaded it, and only when the adapter of a toolkit it plays for went in: jovian/topside-gstreamer for gtk or raven, jovian/topside-avkit for appkit.
* **The default toolkit.** Topside's `ui-toolkits.default` reads `UI_TOOLKITS_DEFAULT_LIBRARY` and picks none by itself, so the first toolkit installed is written to the application's `.env` through `Host::read()` and `Host::write()`: appended, or filled in when the line is there and empty; a value already there is left and named. The `default` row of `toolkit_results` says which.[^video]
* **Own bag for the extensions**: the toolkit step's extension run never overwrites the `extension_results` the summary shows for epoll/kqueue/multicurl.

# Outcomes (`toolkit_results`)

`installed` · `not installed: ext-{name} ({extension outcome or the extension flow's note})` · `not installed: composer require jovian/topside-{key} failed (exit code N)`. The `gstreamer` and `avkit` rows say the same; it is there only when its package was required or its extension's build was tried in this run.

Every path above has an `it()` in `NewApplicationCommandTest`.[^command-test]

# Packagist, 2026-12-27

`venusian/topside` 0.12.1, `jovian/topside-appkit` 0.12.0, `-gtk` 0.12.1, `-qt` 0.12.1, `-raven` 0.12.2, `-avkit` 0.12.1 and `-gstreamer` 0.12.1 are published. `topside:install` is not in Topside 0.12.1: until a release carries it, the step ends `installed, but topside:install failed`.

# Related

- [Node orchestration](node-orchestration.md)
- [ExtensionsFlow](extensions-flow.md)
- [Enums](/components/enums.md) — `Toolkit`, `TopsidePackage`, `PresentationMode`

[^nodes]: The six nodes
[^toolkit]: Toolkit enum
[^topside]: TopsidePackage enum
[^command-test]: Pest coverage for every path through the step
[^kernel]: PresentationMode enum
[^video]: VideoPackage enum
[^install-surface]: Topside's topside:install, which sets the skeleton up for toolkit windows
[^gtk-adapter]: The GTK adapter refuses to start on macOS without ext-appkit
