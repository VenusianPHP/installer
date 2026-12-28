# Venusian Installer

<a href="https://github.com/VenusianPHP/installer/actions"><img src="https://github.com/VenusianPHP/installer/workflows/tests/badge.svg" alt="Build Status"></a>
<a href="https://packagist.org/packages/venusian/installer"><img src="https://img.shields.io/packagist/dt/venusian/installer" alt="Total Downloads"></a>
<a href="https://packagist.org/packages/venusian/installer"><img src="https://img.shields.io/packagist/v/venusian/installer" alt="Latest Stable Version"></a>
<a href="https://packagist.org/packages/venusian/installer"><img src="https://img.shields.io/packagist/l/venusian/installer" alt="License"></a>

## Introduction

The Venusian installer creates new [Venusian PHP](https://venusian.projectsaturnstudios.com) applications from the `venusian/venusian` skeleton.

## Requirements

- PHP 8.4, 8.5 or 8.6
- [Composer](https://getcomposer.org/download/) on your `PATH`
- For the optional PHP extensions, one of: a PHP that Homebrew or apt installed, for the ready-built packages; a C compiler and your PHP's development files (`phpize`, `php-config`), for [PIE](https://github.com/php/pie), which the installer offers to install when it is missing; or git, for a clone run through the extension's own installer.

## Installation

```bash
composer global require venusian/installer
```

Make sure Composer's global `vendor/bin` directory is on your `PATH` so the `venusian` command is available.

## Usage

```bash
venusian new example-app
```

`name` may be a directory name (created under the current directory), `.` for the current directory, or an absolute path. The installer finds `composer` and runs:

```bash
composer create-project venusian/venusian:^0.12 <directory> --remove-vcs --prefer-dist
```

The skeleton's Composer hooks then copy `.env.example` to `.env`, write an `APP_KEY`, create `database/database.sqlite`, and discover packages. Run your first sketch:

```bash
cd example-app
php rocket hello-world
```

`new` exits 0 once the application exists, and 1 when it could not be created.

### One PHP for everything

The installer does all its work with the PHP binary that runs it: Composer, PIE, and the application's own `computer` console are all started with that binary, whatever PHP is first on your `PATH`. Composer then resolves your application's platform requirements for that PHP, and extensions are built for it with its own `php-config`. To set up an application for a PHP other than the one on your `PATH`, run the installer with it:

```bash
/opt/homebrew/opt/php@8.4-zts/bin/php "$(command -v venusian)" new example-app
```

### PHP extensions

Once the application exists, an interactive run offers Venusian's first-party PHP extensions:

| Extension | What it gives the framework | Offered on |
|---|---|---|
| [epoll](https://packagist.org/packages/php-io-extensions/epoll) | event loop waiting on Linux | Linux |
| [kqueue](https://packagist.org/packages/php-io-extensions/kqueue) | event loop waiting on macOS | macOS |
| [multicurl](https://packagist.org/packages/php-io-extensions/multicurl) | HTTP requests that run on the event loop | everywhere but Windows |

The list shows all three. One that belongs to another operating system, or that your PHP already loads, is a disabled row with its reason:

```
 ┌ Extensions to install ───────────────────────────────────────┐
 │   – epoll — event loop waiting on Linux (Linux only)         │
 │ › ◼ kqueue — event loop waiting on macOS                     │
 │   ◼ multicurl — HTTP requests that run on the event loop     │
 └──────────────────────────────────────────────────────────────┘
```

The selected extensions go into the PHP binary that is running the installer, by one of three routes:

| Route | `--via` | What it does | Needs |
|---|---|---|---|
| Homebrew or apt | `packages` | installs ready-built bottles from the [php-io-extensions tap](https://github.com/php-io-extensions/homebrew-tap) on macOS, or packages from the signed [php-io-extensions apt repository](https://github.com/php-io-extensions/apt) on Debian 13 and Ubuntu 24.04 and 26.04, which it adds first when the machine does not have it | a PHP 8.4, 8.5 or 8.6 that Homebrew or apt installed |
| PIE | `pie` | builds each one from Packagist with [PIE](https://github.com/php/pie) | a C compiler and the PHP's development files |
| clone and installer | `installer` | clones each one at its newest 0.12 release and runs the install script it ships for this operating system | git |

The installer works out which routes the machine can take and asks which to use, naming the ones it cannot take with the reason. When PIE is the only one, it asks nothing.

- **Packages are per extension.** The tap and the repository do not carry every extension: neither has raven, and the tap has no gtk or qt. The installer asks them what they carry for your PHP; with packages picked, an extension they lack is built by PIE in the same run, and the list says which.
- **php-config (PIE):** the installer finds the one that belongs to the running PHP, by its `--php-binary`, or by its prefix, version and thread safety when it names no binary (Homebrew's `php@8.4-zts` does that). With none, PIE builds for the PHP running it.
- **PIE missing:** the installer asks before downloading `pie.phar` from the [PIE releases](https://github.com/php/pie/releases) to `~/.local/bin/pie`, then has PIE verify its own release attestation. A copy that fails is removed.
- **sudo:** apt, PIE and an install script ask for your password themselves when they need it.
- **Failures:** a failed install is reported in the closing summary and does not undo the application. The framework runs without these extensions.
- Declining, or a non-interactive run, skips the step.

### Topside and toolkit SDKs

Next, the installer asks whether to install [Venusian Topside](https://github.com/VenusianPHP/topside), the visual output framework. Yes asks three more questions:

- what to call the entry script (`main`)
- what to call the main application class (`MainApplication`)
- how the application presents itself:

| Mode | The main application extends | For |
|---|---|---|
| `toolkit` (the default) | `WindowedMVCApplication` | windows of native widgets, with views, routes and controllers |
| `staged` | `WindowStageApplication` | one window whose whole content the application draws |
| `mapped` | `DisplayApplication` | a display with no window system, mapped into memory |
| `panel` | `DisplayApplication` | a panel wired to the board |

A name the application already has is refused at the prompt. Then, in the application, it runs:

```bash
composer require venusian/topside:^0.12
php computer topside:install --entry=main --application=MainApplication --mode=toolkit --no-interaction
```

with your answers. `topside:install` publishes Topside's config, puts the main application on the mode's kernel, renames the entry script and the class, adds the kernel's shells to `app/Providers/AppShellServiceProvider.php` and sets `main.presentation.mode`. A toolkit application also gets `routes/navigation.php`, a first controller and `resources/welcome.sharp.php`, so the entry script opens a window.

In toolkit mode it then asks whether to install toolkit SDKs. Yes shows the four toolkits Topside draws with, nothing selected; selecting none is fine:

| Toolkit | Extension | Adapter | Offered on |
|---|---|---|---|
| appkit | [appkit](https://packagist.org/packages/php-io-extensions/appkit) | `jovian/topside-appkit` | macOS |
| gtk | [gtk](https://packagist.org/packages/php-io-extensions/gtk) | `jovian/topside-gtk` | Linux, macOS |
| qt | [qt](https://packagist.org/packages/php-io-extensions/qt) | `jovian/topside-qt` | Linux, macOS |
| raven | [raven](https://packagist.org/packages/php-io-extensions/raven) | `jovian/topside-raven` | Linux, macOS |

For each toolkit selected, the installer installs its extension by one of the routes above, skipping one your PHP already loads, then runs `composer require jovian/topside-<toolkit>:^0.12`. Topside picks no toolkit by itself, so the first one installed is written to the application's `.env` as `UI_TOOLKITS_DEFAULT_LIBRARY`, unless the file names one already.

Two extensions are offered along with a toolkit, for video and audio:

| With | Extension | Then requires | Offered when |
|---|---|---|---|
| appkit | [avkit](https://packagist.org/packages/php-io-extensions/avkit) | `jovian/topside-avkit` | your PHP does not load it |
| gtk, raven | [gstreamer](https://packagist.org/packages/php-io-extensions/gstreamer) | `jovian/topside-gstreamer` | `pkg-config` finds GStreamer 1.24.2 or newer and your PHP does not load it |

### ScrapyardIO

Last, the installer asks whether to install [ScrapyardIO](https://github.com/scrapyard-io/framework), the GPIO framework: I2C, SPI, UART, digital pins and PWM. Yes asks which adapter drives the hardware:

| Adapter | Package | Offered on |
|---|---|---|
| `native` | `microscrap/scrapyard-linux` | Linux |
| `ftdi` | `microscrap/scrapyard-ftdi` | Linux, macOS |

A Mac can have only one, so it is not asked. Then, in the application, it runs:

```bash
composer require scrapyard-io/framework:^0.12
php computer scrapyard-io:install --driver=ftdi
composer require microscrap/scrapyard-ftdi:^0.12
```

`scrapyard-io:install` has your terminal: it publishes `config/gpio.php` on the adapter's driver and installs the PHP extensions the adapter needs (posi, gpiod, chardev and drm for `native`; ftdi for `ftdi`), asking which of its own three routes to take. The adapter's package requires those extensions, so it is required only once the command has ended well.

```mermaid
flowchart TD
    A[venusian new name] --> B[Resolve directory]
    B --> C{composer on PATH?}
    C -- no --> E[Installation Failed]
    C -- yes --> D[composer create-project venusian/venusian]
    D -- non-zero --> E
    D -- exit 0 --> G{"Extensions left to install,<br>an interactive run,<br>and the offer accepted?"}
    G -- no --> T
    G -- yes --> K[Select extensions]
    K -- none selected --> T
    K -- some selected --> R{"Which route?<br>packages, PIE,<br>clone and installer"}
    R --> L[Install each extension by that route;<br>with packages, PIE builds what they lack]
    L --> T{"Install venusian/topside?"}
    T -- no, or not interactive --> SY
    T -- yes --> S[Entry script, main application<br>and its presentation mode]
    S --> U[composer require venusian/topside,<br>topside:install]
    U -- require failed, or not toolkit mode --> SY
    U --> V{"Install toolkit SDKs?"}
    V -- no --> SY
    V -- yes --> W[Select toolkits]
    W -- none selected --> SY
    W -- some selected --> G2{"A companion to offer?<br>avkit with appkit,<br>gstreamer with gtk or raven"}
    G2 --> X[Install each toolkit's extension,<br>and the companions accepted]
    X --> Y[composer require jovian/topside-toolkit,<br>for each whose extension loads,<br>then its video package,<br>and name the first toolkit in .env]
    Y --> SY{"Install scrapyard-io/framework?"}
    SY -- no, or not interactive --> F[Installation Successful]
    SY -- yes --> SA[Pick the adapter]
    SA --> SI[composer require scrapyard-io/framework,<br>scrapyard-io:install for the adapter,<br>composer require the adapter]
    SI --> F
```

### Installing extensions later

`venusian install:ext` installs the framework's extensions, and `venusian install:toolkit-ext` the toolkits' extensions, at any time, into the PHP binary running `venusian`:

```bash
venusian install:ext                              # choose epoll, kqueue or multicurl from the list
venusian install:ext multicurl                    # install that one
venusian install:toolkit-ext                      # choose appkit, gtk, qt or raven from the list
venusian install:toolkit-ext qt --via=packages    # install that one, from apt or Homebrew
```

The list shows every extension of the command. A row is disabled, with its reason, when the extension belongs to another operating system (appkit is macOS only), when your PHP already loads it, or when Packagist has neither a 0.12 release nor a `0.12.x-dev` branch of it. An extension with the branch only is installed from it and says so.

`--via` names the route: `packages`, `pie` or `installer`. A route the machine cannot take ends the command with the reason. Without `--via` the command asks, and without a terminal it uses PIE.

These commands install the extension only, not a toolkit's adapter: add that to an application with `composer require jovian/topside-<toolkit>`.

Without a terminal, name the extension: `venusian install:ext multicurl --no-interaction`. Each command exits 0 when everything asked for is installed or there was nothing to install, and 1 otherwise.

### Build tooling

`venusian install:sdk` installs [`venusian/build`](https://github.com/VenusianPHP/build) globally through Composer, run under the PHP binary running `venusian`. The installer picks up any installed package of Composer type `venusian-tool` and adds the commands it declares under `extra.venusian.commands`, so after `install:sdk` the installer has `build`:

```bash
venusian install:sdk
cd example-app
venusian build
```

See venusian/build's README for what `build` does.

### Updates

On each interactive run the installer checks Packagist, at most once a day, for a newer `venusian/installer`. When one exists it offers to run `composer global require` for it and re-runs your command on the new version. Non-interactive runs skip the check; to skip it in an interactive shell:

```bash
VENUSIAN_INSTALLER_NO_UPDATE_CHECK=1 venusian new example-app
```

## Official Documentation

Documentation for installing Venusian can be found on the [Venusian website](https://venusian.projectsaturnstudios.com/docs#creating-a-venusian-php-project).

## Contributing

Thank you for considering contributing to the Installer! The contribution guide can be found in the [Venusian documentation](https://venusian.projectsaturnstudios.com/docs/contributions).

## Code of Conduct

In order to ensure that the Venusian community is welcoming to all, please review and abide by the [Code of Conduct](https://venusian.projectsaturnstudios.com/docs/contributions#code-of-conduct).

## Security Vulnerabilities

Please review [our security policy](SECURITY.md) on how to report security vulnerabilities.

## License

Venusian Installer is open-sourced software licensed under the [MIT license](LICENSE).
