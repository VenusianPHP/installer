---
type: Architecture
title: Scrapyard flow
description: The last step of venusian new — offer scrapyard-io/framework, pick the adapter, require the framework, run its scrapyard-io:install on the terminal, then require the adapter.
resource: src/Workflows/Scrapyard/
tags: [core, pocketflow, flow, scrapyard, gpio]
generated: { by: "claude-code/claude-fable-5-2", at: "2026-12-28T00:00:00Z" }
status: draft
sources:
  - id: nodes
    resource: src/Workflows/Scrapyard/
    title: ScrapyardFlow and its three nodes
  - id: adapter
    resource: src/Enums/ScrapyardAdapter.php
    title: ScrapyardAdapter enum
  - id: command-test
    resource: tests/Console/NewApplicationCommandTest.php
    title: Pest coverage for every path through the step
  - id: command
    resource: ../../scrapyard-io/framework/src/GeneralPurposeIO/Core/Console/ScrapyardInstallCommand.php
    title: ScrapyardIO's scrapyard-io:install
---

# What it is

`ScrapyardFlow`: three nodes run as the last node of [NewApplicationFlow](node-orchestration.md), after `TopsideFlow` returns `offer-scrapyard`. An error inside it becomes `scrapyard_note`.[^nodes]

```
ScrapyardOfferNode ── not interactive / declined: stop
        |  "pick-adapter"
        v
ScrapyardAdapterNode ── no adapter this operating system can have: stop
        |  "install-scrapyard"
        v
ScrapyardInstallNode
```

# Nodes

| Node | Does | Writes |
|---|---|---|
| `ScrapyardOfferNode` | `confirm('Install scrapyard-io/framework?')`, default no | `scrapyard_note` on a stop |
| `ScrapyardAdapterNode` | The `ScrapyardAdapter` cases this OS can have; the others named in a note with their reason. One left → it is the pick, nothing asked (a Mac: ftdi). More → `select('Which adapter drives the hardware?')` | `scrapyard_adapter` (the enum value) |
| `ScrapyardInstallNode` | `[...composer, 'require', 'scrapyard-io/framework:^0.12', '--no-interaction']`, then `[php, 'computer', 'scrapyard-io:install', '--driver={key}']` with the terminal, then `[...composer, 'require', '{adapter}:^0.12', '--no-interaction']` | `scrapyard_result`, or `scrapyard_note` when the framework could not be required |

# Rules

* **The package's own command does the set-up.** `scrapyard-io:install` publishes `config/gpio.php` on the adapter's driver and installs the extensions the adapter's package requires (posi, gpiod, chardev, drm for native; ftdi for ftdi), by its own three routes. Those extensions are not in this installer's catalog.[^command]
* **The command has the terminal** and gets no `--no-interaction`: it asks for the route, and the route may ask for a sudo password.
* **Adapter last.** Its composer.json requires the extensions, so it is required only once the command has exited 0.

# Outcomes

`installed, on the {key} driver of {package}` · `installed, but scrapyard-io:install did not finish (exit code N), so {package} is not required` · `installed, but composer require {package} failed (exit code N)` · note: `composer require scrapyard-io/framework failed (exit code N).`

Every path above has an `it()` in `NewApplicationCommandTest`.[^command-test]

# Related

- [Node orchestration](node-orchestration.md)
- [Topside flow](topside-flow.md)
- [Enums](/components/enums.md) — `ScrapyardPackage`, `ScrapyardAdapter`

[^nodes]: ScrapyardFlow and its three nodes
[^adapter]: ScrapyardAdapter enum
[^command-test]: Pest coverage for every path through the step
[^command]: ScrapyardIO's scrapyard-io:install
