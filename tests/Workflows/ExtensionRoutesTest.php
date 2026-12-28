<?php

use Laravel\Prompts\Key;
use Laravel\Prompts\Prompt;
use Venusian\Installer\Enums\FirstPartyExtension;
use Venusian\Installer\Enums\InstallRoute;
use Venusian\Installer\Enums\PackageSource;
use Venusian\Installer\Tests\Fakes\FakeHost;
use Venusian\Installer\Tests\Fakes\FakeProcessRunner;
use Venusian\Installer\Workflows\Extensions\ExtensionsFlow;

/*
 * The three routes of the extension flow over a described machine: the
 * ready-built packages of Homebrew or apt, PIE, and a clone run through its
 * own installer. FakeHost says what is there and what the tap and the apt
 * repository answer, FakeProcessRunner answers each command. No brew, no apt,
 * no git, no network.
 */

const R_BREW = '/opt/homebrew/bin/brew';
const R_APT = '/usr/bin/apt-get';
const R_GIT = '/usr/bin/git';
const R_PIE = '/usr/local/bin/pie';

/** A Mac whose PHP is Homebrew's php@8.4, or php@8.4-zts with $zts, and a tap that carries $bottles for it. */
function brewMac(array $bottles, bool $zts = false, array $executables = []): FakeHost
{
    $formula = $zts ? 'php@8.4-zts' : 'php@8.4';
    $php = "/opt/homebrew/opt/{$formula}/bin/php";
    $host = new FakeHost(php: $php, os: 'Darwin', loaded: ['kqueue', 'multicurl', 'avkit'], executables: ['brew' => R_BREW, 'pie' => R_PIE, ...$executables], zts: $zts);
    $host->links[$php] = "/opt/homebrew/Cellar/{$formula}/8.4.29/bin/php";

    foreach ($bottles as $extension) {
        $host->pages[PackageSource::brewFormula('php8.4-'.($zts ? 'zts-' : '').$extension)] = 'class Formula';
    }

    return $host;
}

/** An Ubuntu 24.04 machine whose PHP is apt's php8.4, and a repository that carries $packages for it. */
function aptLinux(array $packages, array $files = []): FakeHost
{
    $host = new FakeHost(php: '/usr/bin/php8.4', os: 'Linux', loaded: ['multicurl'], executables: ['apt-get' => R_APT, 'pie' => R_PIE], files: $files);
    $host->pages[PackageSource::aptIndex('noble', 'arm64')] = implode("\n\n", array_map(fn (string $name): string => "Package: php8.4-{$name}\nVersion: 0.12.0", $packages))."\n";

    return $host;
}

/** @param  list<array{string, int, string}>  $rules */
function routeRunner(array $rules = []): FakeProcessRunner
{
    $rules = [
        ...$rules,
        [R_BREW.' --prefix', 0, '/opt/homebrew'],
        ['/etc/os-release', 0, 'noble'],
        ['dpkg --print-architecture', 0, 'arm64'],
        ['id -u', 0, '1000'],
        ['--version', 0, '🥧 PHP Installer for Extensions (PIE) 1.4.4'],
        ['--php-binary', 127, ''],
    ];

    return new FakeProcessRunner(function (array $command) use ($rules): array {
        foreach ($rules as [$text, $exit, $output]) {
            if (str_contains(implode(' ', $command), $text)) {
                return [$exit, $output];
            }
        }

        return [0, ''];
    });
}

/**
 * The toolkit catalog's flow with one extension named, as install:toolkit-ext runs it.
 *
 * @param  list<string>  $keys
 * @return array<string, mixed> The shared bag after the flow.
 */
function runRoute(FakeHost $host, FakeProcessRunner $runner, ?string $only, ?string $via = null, array $keys = [], bool $interactive = true, ?array $catalog = null): array
{
    Prompt::fake($keys);
    $shared = ['interactive' => $interactive, 'output_callback' => null, 'extension_only' => $only, 'via' => $via];
    (new ExtensionsFlow($host, $runner, $catalog ?? FirstPartyExtension::toolkits(), ask: false, preselect: false))->run($shared);

    return $shared;
}

it('names each route, and Homebrew or apt by the operating system', function () {
    expect(InstallRoute::names())->toBe('packages, pie, installer')
        ->and(InstallRoute::PACKAGES->label('Darwin'))->toBe('Homebrew')
        ->and(InstallRoute::PACKAGES->label('Linux'))->toBe('apt')
        ->and(FirstPartyExtension::APPKIT->systemPackage('8.4-zts'))->toBe('php8.4-zts-appkit')
        ->and(FirstPartyExtension::RAVEN->repository())->toBe('https://github.com/php-io-extensions/raven.git')
        ->and(FirstPartyExtension::RAVEN->tagPattern())->toBe('v0.12.*')
        ->and(FirstPartyExtension::APPKIT->installerScript('Darwin'))->toBe('install-macos.sh')
        ->and(FirstPartyExtension::GTK->installerScript('Linux'))->toBe('install-debian-trixie.sh');
});

it('installs the Homebrew bottle for the running PHP in one brew install, then asks that PHP for it', function () {
    $runner = routeRunner();
    $shared = runRoute(brewMac(['appkit']), $runner, 'appkit', via: 'packages');

    expect($runner->commands)->toContain([R_BREW, 'install', 'php-io-extensions/tap/php8.4-appkit'])
        ->and($runner->on_terminal)->toBe([[R_BREW, 'install', 'php-io-extensions/tap/php8.4-appkit']])
        ->and($runner->commands)->toContain(['/opt/homebrew/opt/php@8.4/bin/php', '--ri', 'appkit'])
        ->and(array_filter($runner->commands, fn (array $command): bool => in_array('trust', $command, true)))->toBe([])
        ->and($shared['extension_results'])->toBe(['appkit' => 'installed']);
});

it('trusts the thread-safe PHP formula before installing its bottles', function () {
    $runner = routeRunner();
    runRoute(brewMac(['appkit'], zts: true), $runner, 'appkit', via: 'packages');

    $brew = array_values(array_filter($runner->commands, fn (array $command): bool => $command[0] === R_BREW && $command[1] !== '--prefix'));

    expect($brew)->toBe([
        [R_BREW, 'trust', '--formula', 'shivammathur/php/php@8.4-zts'],
        [R_BREW, 'install', 'php-io-extensions/tap/php8.4-zts-appkit'],
    ]);
});

it('refuses packages for a PHP Homebrew did not install, a series the tap lacks, and an extension it does not carry', function (FakeHost $host, string $note) {
    $shared = runRoute($host, routeRunner(), 'raven', via: 'packages');

    expect($shared['extensions_note'])->toBe($note)
        ->and($shared)->not->toHaveKey('extension_results');
})->with([
    'not a Homebrew PHP' => [fn () => new FakeHost(os: 'Darwin', executables: ['brew' => R_BREW]), 'Cannot install with Homebrew: /opt/php/bin/php is not a Homebrew PHP.'],
    'no Homebrew' => [fn () => new FakeHost(os: 'Darwin'), 'Cannot install with Homebrew: needs Homebrew.'],
    'the tap has no raven' => [fn () => brewMac(['appkit']), 'Cannot install with Homebrew: it has no package of raven for PHP 8.4.'],
]);

it('adds the apt repository the way its README does, then installs the package with sudo', function () {
    $host = aptLinux(['gtk']);
    $runner = routeRunner();
    $shared = runRoute($host, $runner, 'gtk', via: 'packages');

    $keyring = '/etc/apt/keyrings/php-io-extensions.gpg';

    expect($runner->on_terminal)->toBe([
        ['sudo', 'install', '-d', '-m', '0755', '/etc/apt/keyrings'],
        ['sudo', 'curl', '-fsSL', '-o', $keyring, 'https://php-io-extensions.github.io/apt/key.gpg'],
        ['sudo', 'install', '-m', '0644', '/tmp/venusian-installer-1/php-io-extensions.list', '/etc/apt/sources.list.d/php-io-extensions.list'],
        ['sudo', R_APT, 'update'],
        ['sudo', R_APT, 'install', '-y', 'php8.4-gtk'],
    ])
        ->and($host->contents['/tmp/venusian-installer-1/php-io-extensions.list'])->toBe("deb [signed-by={$keyring}] https://php-io-extensions.github.io/apt noble main\n")
        ->and($host->removed)->toBe(['/tmp/venusian-installer-1'])
        ->and($shared['extension_results'])->toBe(['gtk' => 'installed']);
});

it('installs as root on a machine that has the repository, with no sudo and nothing added', function () {
    $runner = routeRunner([['id -u', 0, '0']]);
    runRoute(aptLinux(['qt'], files: ['/etc/apt/sources.list.d/php-io-extensions.list']), $runner, 'qt', via: 'packages');

    expect($runner->on_terminal)->toBe([[R_APT, 'update'], [R_APT, 'install', '-y', 'php8.4-qt']]);
});

it('refuses apt where the repository cannot serve this PHP', function (array $rules, string $note) {
    $shared = runRoute(aptLinux(['gtk']), routeRunner($rules), 'gtk', via: 'packages');

    expect($shared['extensions_note'])->toBe($note);
})->with([
    'another release' => [[['/etc/os-release', 0, 'bookworm']], 'Cannot install with apt: the apt repository publishes for trixie, noble, resolute only.'],
    'not an apt PHP' => [[['dpkg -S', 1, '']], 'Cannot install with apt: /usr/bin/php8.4 is not a PHP apt installed.'],
]);

it('reports a failed brew install for every extension in it', function () {
    $shared = runRoute(brewMac(['appkit']), routeRunner([[R_BREW.' install', 1, '']]), 'appkit', via: 'packages');

    expect($shared['extension_results'])->toBe(['appkit' => 'failed (brew install exit code 1)']);
});

it('installs what the tap carries from Homebrew and builds the rest with PIE', function () {
    $host = brewMac(['appkit']);
    $runner = routeRunner();

    // The list: select appkit (first row) and raven (fourth). Route: packages, the first.
    $shared = runRoute($host, $runner, null, keys: [Key::SPACE, Key::UP, Key::SPACE, Key::ENTER, Key::ENTER]);

    expect(Prompt::strippedContent())->toContain('Homebrew — ready-built appkit; PIE builds raven')
        ->and($runner->commands)->toContain([R_BREW, 'install', 'php-io-extensions/tap/php8.4-appkit'])
        ->and($runner->commands)->toContain(['/opt/homebrew/opt/php@8.4/bin/php', R_PIE, 'install', 'php-io-extensions/raven:^0.12'])
        ->and($shared['extension_results'])->toBe(['appkit' => 'installed', 'raven' => 'installed']);
});

it('asks for the route, naming the ones this machine cannot take, and goes to PIE alone without asking', function () {
    // A Mac with a Homebrew PHP and no git: clone and installer is named as unavailable.
    $shared = runRoute(brewMac(['appkit']), routeRunner(), 'appkit', keys: [Key::DOWN, Key::ENTER]);

    expect(Prompt::strippedContent())->toContain('Not available here: clone and installer (needs git).')
        ->and(Prompt::strippedContent())->toContain('Install them with')
        ->and($shared['install_route'])->toBe('pie');

    // PIE is the only route: nothing is asked.
    $runner = routeRunner();
    $shared = runRoute(new FakeHost(os: 'Darwin', loaded: ['avkit'], executables: ['pie' => R_PIE]), $runner, 'appkit');

    expect($shared['install_route'])->toBe('pie')
        ->and(Prompt::strippedContent())->not->toContain('Install them with')
        ->and($shared['extension_results'])->toBe(['appkit' => 'installed']);
});

it('takes PIE on a run with no terminal and no route named, and ends on a route it does not know', function () {
    $shared = runRoute(brewMac(['appkit']), routeRunner(), 'appkit', interactive: false);

    expect($shared['install_route'])->toBe('pie');

    $shared = runRoute(brewMac(['appkit']), routeRunner(), 'appkit', via: 'snap');

    expect($shared['extensions_note'])->toBe('Unknown route [snap]. Choose one of: packages, pie, installer.');
});

it('clones the extension at its newest tag on the line and runs its installer for this PHP', function () {
    $host = brewMac([], executables: ['git' => R_GIT]);
    $host->files[] = '/tmp/venusian-installer-1/raven/install-macos.sh';
    $refs = "aaa\trefs/tags/v0.12.0\nbbb\trefs/tags/v0.12.10\nccc\trefs/tags/v0.12.9\nddd\trefs/tags/v0.12.x-nightly";
    $runner = routeRunner([['ls-remote', 0, $refs]]);

    $shared = runRoute($host, $runner, 'raven', via: 'installer');

    $php = '/opt/homebrew/opt/php@8.4/bin/php';

    expect($runner->commands)->toContain([R_GIT, 'ls-remote', '--tags', '--refs', 'https://github.com/php-io-extensions/raven.git', 'v0.12.*'])
        ->and($runner->commands)->toContain([R_GIT, 'clone', '--quiet', '--depth', '1', '--branch', 'v0.12.10', 'https://github.com/php-io-extensions/raven.git', '/tmp/venusian-installer-1/raven'])
        ->and($runner->on_terminal)->toBe([['bash', '/tmp/venusian-installer-1/raven/install-macos.sh', $php]])
        ->and($host->removed)->toBe(['/tmp/venusian-installer-1'])
        ->and($shared['extension_results'])->toBe(['raven' => 'installed (v0.12.10)']);
});

it('reports what stopped the clone and installer route, and still cleans up', function (array $rules, bool $script, string $outcome) {
    $host = brewMac([], executables: ['git' => R_GIT]);
    if ($script) {
        $host->files[] = '/tmp/venusian-installer-1/raven/install-macos.sh';
    }

    $shared = runRoute($host, routeRunner($rules), 'raven', via: 'installer');

    expect($shared['extension_results'])->toBe(['raven' => $outcome]);
})->with([
    'no release on the line' => [[['ls-remote', 0, "aaa\trefs/tags/v0.11.3"]], true, 'failed (no v0.12.* release of php-io-extensions/raven)'],
    'the clone fails' => [[['ls-remote', 0, "aaa\trefs/tags/v0.12.1"], ['clone', 128, '']], true, 'failed (git clone exit code 128)'],
    'the tag has no script' => [[['ls-remote', 0, "aaa\trefs/tags/v0.12.1"]], false, 'failed (v0.12.1 has no install-macos.sh)'],
    'the installer fails' => [[['ls-remote', 0, "aaa\trefs/tags/v0.12.1"], ['install-macos.sh', 2, '']], true, 'failed (installer exit code 2)'],
    'this PHP does not load it' => [[['ls-remote', 0, "aaa\trefs/tags/v0.12.1"], ['--ri', 1, '']], true, 'installed by the installer, but /opt/homebrew/opt/php@8.4/bin/php does not load it'],
]);

it('cannot clone without git', function () {
    $shared = runRoute(brewMac([]), routeRunner(), 'raven', via: 'installer');

    expect($shared['extensions_note'])->toBe('Cannot install with clone and installer: needs git.');
});

it('names the extensions left for PIE with the reason when PIE cannot be had after the packages went in', function () {
    $host = brewMac(['appkit']);
    $host->executables = ['brew' => R_BREW];

    // The list: appkit and raven. Route: packages. PIE is missing: decline installing it.
    $shared = runRoute($host, routeRunner(), null, keys: [Key::SPACE, Key::UP, Key::SPACE, Key::ENTER, Key::ENTER, 'n', Key::ENTER]);

    expect($shared['extension_results'])->toBe([
        'appkit' => 'installed',
        'raven' => 'not installed (PIE is not installed, and you declined to install it.)',
    ]);
});
