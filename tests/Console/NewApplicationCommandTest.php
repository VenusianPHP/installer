<?php

use Laravel\Prompts\Key;
use Laravel\Prompts\Prompt;
use Symfony\Component\Console\Tester\CommandTester;
use Symfony\Component\Filesystem\Filesystem;
use Venusian\Installer\Console\Commands\NewApplicationCommand;
use Venusian\Installer\Tests\Fakes\FakeHost;
use Venusian\Installer\Tests\Fakes\FakeProcessRunner;

/*
 * `new` end to end. The first tests point PATH at a directory that holds a
 * stand-in `composer` (a script that records its arguments and exits) or
 * nothing. The rest describe the machine with FakeHost and answer each
 * command with FakeProcessRunner. No network, no real composer.
 */

beforeEach(function () {
    $this->previousPath = getenv('PATH');
    $this->bin = sys_get_temp_dir().'/venusian-installer-'.bin2hex(random_bytes(6));
    (new Filesystem)->mkdir($this->bin);
    putenv("PATH={$this->bin}");
    Prompt::fake();
});

afterEach(function () {
    putenv("PATH={$this->previousPath}");
    (new Filesystem)->remove($this->bin);
});

function standInComposer(string $bin, int $exit): void
{
    $filesystem = new Filesystem;
    $filesystem->dumpFile("{$bin}/composer", "#!/bin/sh\necho \"\$@\" >> \"{$bin}/composer.calls\"\nexit {$exit}\n");
    $filesystem->chmod("{$bin}/composer", 0755);
}

it('fails, and exits 1, without running create-project when composer is not on PATH', function () {
    $tester = new CommandTester(new NewApplicationCommand);

    $exit = $tester->execute(['name' => "{$this->bin}/app"], ['interactive' => false]);

    expect($exit)->toBe(1)
        ->and(Prompt::strippedContent())->toContain('Installation Failed')
        ->and(Prompt::strippedContent())->toContain('Could not find the composer executable.');
});

it('creates the application and reports that the optional steps are not offered on a non-interactive run', function () {
    standInComposer($this->bin, 0);
    $tester = new CommandTester(new NewApplicationCommand);

    $exit = $tester->execute(['name' => "{$this->bin}/app"], ['interactive' => false]);

    expect($exit)->toBe(0)
        ->and(trim((string) file_get_contents("{$this->bin}/composer.calls")))->toBe("create-project venusian/venusian:^0.12 {$this->bin}/app --remove-vcs --prefer-dist")
        ->and(Prompt::strippedContent())->toContain('Installation Successful!')
        ->and(Prompt::strippedContent())->toContain('Application ready at')
        ->and(Prompt::strippedContent())->toMatch('/PHP extensions: (Not offered: this run is not interactive\.|Nothing to install: )/')
        ->and(Prompt::strippedContent())->toContain('Topside: Not offered: this run is not interactive.')
        ->and(Prompt::strippedContent())->toContain('ScrapyardIO: Not offered: this run is not interactive.')
        ->and(Prompt::strippedContent())->not->toContain('Toolkit SDKs');
});

it('runs a PHP composer under the PHP binary running the installer, not the one its shebang finds', function () {
    // A shebang naming a php that does not exist: only PHP_BINARY can run it.
    (new Filesystem)->dumpFile("{$this->bin}/composer", "#!/nonexistent/php\n<?php file_put_contents(".var_export("{$this->bin}/composer.calls", true).", PHP_BINARY);\n");
    (new Filesystem)->chmod("{$this->bin}/composer", 0755);
    $tester = new CommandTester(new NewApplicationCommand);

    $exit = $tester->execute(['name' => "{$this->bin}/app"], ['interactive' => false]);

    expect($exit)->toBe(0)
        ->and(file_get_contents("{$this->bin}/composer.calls"))->toBe(PHP_BINARY);
});

it('exits 1 and does not reach the extension step when create-project fails', function () {
    standInComposer($this->bin, 3);
    $tester = new CommandTester(new NewApplicationCommand);

    $exit = $tester->execute(['name' => "{$this->bin}/app"], ['interactive' => false]);

    expect($exit)->toBe(1)
        ->and(Prompt::strippedContent())->toContain('Installation Failed')
        ->and(Prompt::strippedContent())->not->toContain('PHP extensions');
});

const APP = '/work/app';
const NEW_PHP = '/opt/php/bin/php';
const NEW_COMPOSER = '/usr/bin/composer';
const NEW_PIE = '/usr/local/bin/pie';

/**
 * A machine with composer and PIE whose PHP already loads the core
 * extensions it can have, so `new` goes straight from the application to
 * Topside. Extensions in $loads_after load once PIE has installed them.
 *
 * @param  list<array{string, int, string}>  $rules  [text in the command line, exit code, stdout]; first match wins.
 * @param  list<string>  $loads_after
 */
function newRunner(array $rules = [], array $loads_after = []): FakeProcessRunner
{
    $installed = [];
    $rules = [...$rules, ['--version', 0, '🥧 PHP Installer for Extensions (PIE) 1.5.1'], ['/opt/php/bin/php-config --php-binary', 0, NEW_PHP], ['--php-binary', 127, '']];

    return new FakeProcessRunner(function (array $command) use ($rules, $loads_after, &$installed): array {
        $line = implode(' ', $command);

        foreach ($rules as [$text, $exit, $output]) {
            if (str_contains($line, $text)) {
                return [$exit, $output];
            }
        }

        if (($command[2] ?? null) === 'install' && $command[1] === NEW_PIE) {
            $installed[] = explode(':', explode('/', $command[3])[1])[0];

            return [0, ''];
        }

        if (($command[1] ?? null) === '--ri') {
            return [in_array($command[2], $loads_after, true) && in_array($command[2], $installed, true) ? 0 : 1, ''];
        }

        return [0, ''];
    });
}

/**
 * ScrapyardIO is the last thing `new` offers, whatever became of the steps before it: $scrapyard
 * answers it, and declines it unless a test says otherwise.
 *
 * @param  list<string>  $keys
 * @param  list<string>  $scrapyard
 * @return array{int, FakeProcessRunner}
 */
function newApp(FakeHost $host, FakeProcessRunner $runner, array $keys, array $scrapyard = ['n', Key::ENTER]): array
{
    Prompt::fake([...$keys, ...$scrapyard]);
    $tester = new CommandTester(new NewApplicationCommand($host, $runner));

    return [$tester->execute(['name' => APP], ['interactive' => true]), $runner];
}

/**
 * Topside: yes, then Enter at its three questions: the entry script, the main
 * application, and how it presents itself, each at its default.
 *
 * @return list<string>
 */
function acceptTopside(): array
{
    return [Key::ENTER, Key::ENTER, Key::ENTER, Key::ENTER];
}

function macHost(array $loaded = ['kqueue', 'multicurl']): FakeHost
{
    return new FakeHost(os: 'Darwin', loaded: $loaded, executables: ['composer' => NEW_COMPOSER, 'pie' => NEW_PIE]);
}

it('requires venusian/topside and runs topside:install with the default names when accepted, then stops when toolkit SDKs are declined', function () {
    // Topside: yes, names at their defaults. Toolkit SDKs: no.
    [$exit, $runner] = newApp(macHost(), newRunner(), [...acceptTopside(), 'n', Key::ENTER]);

    expect($runner->commands)->toContain([NEW_PHP, NEW_COMPOSER, 'require', 'venusian/topside:^0.12', '--no-interaction'])
        ->and($runner->commands)->toContain([NEW_PHP, 'computer', 'topside:install', '--entry=main', '--application=MainApplication', '--mode=toolkit', '--no-interaction'])
        ->and(Prompt::strippedContent())->toMatch('/Topside: installed, main runs[\s│]*App\\\\MainApplication,[\s│]*a[\s│]*WindowedMVCApplication[\s│]*in[\s│]*toolkit[\s│]*mode/')
        ->and(Prompt::strippedContent())->toContain('Toolkit SDKs: Declined.')
        ->and($exit)->toBe(0);
});

it('asks nothing about toolkit SDKs when Topside is declined', function () {
    [$exit, $runner] = newApp(macHost(), newRunner(), ['n', Key::ENTER]);

    expect(array_filter($runner->commands, fn (array $command): bool => in_array('require', $command, true)))->toBe([])
        ->and(Prompt::strippedContent())->toContain('Topside: Declined.')
        ->and(Prompt::strippedContent())->not->toContain('Install toolkit SDKs?')
        ->and($exit)->toBe(0);
});

it('ends the Topside step, and asks nothing more, when composer require fails', function () {
    [$exit] = newApp(macHost(), newRunner([['require venusian/topside', 2, '']]), acceptTopside());

    expect(Prompt::strippedContent())->toMatch('/Topside: composer require venusian\/topside failed \(exit code\s*│\s*│\s*2\)\./')
        ->and(Prompt::strippedContent())->not->toContain('Install toolkit SDKs?')
        ->and($exit)->toBe(0);
});

it('says so when Topside is installed but topside:install fails', function () {
    newApp(macHost(), newRunner([['topside:install', 1, '']]), [...acceptTopside(), 'n', Key::ENTER]);

    expect(Prompt::strippedContent())->toContain('Topside: installed, but topside:install failed (exit code 1)');
});

it('hands topside:install the names typed and the mode picked, and offers no toolkit SDKs outside toolkit mode', function () {
    // Topside: yes. Entry script: erase main, type observatory. Main application: erase
    // MainApplication, type Observatory. Mode: down to staged, which has no toolkit SDKs to offer.
    [$exit, $runner] = newApp(macHost(), newRunner(), [
        Key::ENTER,
        ...array_fill(0, 4, Key::BACKSPACE), 'observatory', Key::ENTER,
        ...array_fill(0, 15, Key::BACKSPACE), 'Observatory', Key::ENTER,
        Key::DOWN, Key::ENTER,
    ]);

    expect($runner->commands)->toContain([NEW_PHP, 'computer', 'topside:install', '--entry=observatory', '--application=Observatory', '--mode=staged', '--no-interaction'])
        ->and(Prompt::strippedContent())->toMatch('/Topside: installed, observatory runs[\s│]*App\\\\Observatory,[\s│]*a[\s│]*WindowStageApplication[\s│]*in[\s│]*staged[\s│]*mode/')
        ->and(Prompt::strippedContent())->toMatch('/'.str_replace(' ', '[\s│]+', preg_quote('Toolkit SDKs: Not offered: they are for an application in toolkit mode.', '/')).'/')
        ->and(Prompt::strippedContent())->not->toContain('Install toolkit SDKs?')
        ->and($exit)->toBe(0);
});

it('asks again for an entry script name the application already has', function () {
    $host = new FakeHost(os: 'Darwin', loaded: ['kqueue', 'multicurl'], executables: ['composer' => NEW_COMPOSER, 'pie' => NEW_PIE], files: [APP.'/computer']);

    // Entry script: erase main, type computer (refused), erase it, type observatory.
    [, $runner] = newApp($host, newRunner(), [
        Key::ENTER,
        ...array_fill(0, 4, Key::BACKSPACE), 'computer', Key::ENTER,
        ...array_fill(0, 8, Key::BACKSPACE), 'observatory', Key::ENTER,
        Key::ENTER, Key::ENTER,
        'n', Key::ENTER,
    ]);

    expect(Prompt::strippedContent())->toContain('[computer] already exists.')
        ->and($runner->commands)->toContain([NEW_PHP, 'computer', 'topside:install', '--entry=observatory', '--application=MainApplication', '--mode=toolkit', '--no-interaction']);
});

it('lists the four toolkits with appkit disabled off macOS, nothing selected, and accepts none', function () {
    $host = new FakeHost(os: 'Linux', loaded: ['epoll', 'multicurl'], executables: ['composer' => NEW_COMPOSER, 'pie' => NEW_PIE]);

    // Topside: yes, names at their defaults. Toolkit SDKs: yes. The list: Enter with nothing selected.
    [$exit, $runner] = newApp($host, newRunner(), [...acceptTopside(), Key::ENTER, Key::ENTER]);

    $frame = Prompt::strippedContent();

    expect($frame)->toContain('– appkit — native macOS windows and controls (macOS only)')
        ->and($frame)->toContain('◻ gtk — GTK 4 windows and controls')
        ->and($frame)->toContain('◻ qt — Qt 6 windows and controls')
        ->and($frame)->toContain('◻ raven — Raven windows and controls')
        ->and($frame)->toContain('Toolkit SDKs: None selected.')
        ->and(array_filter($runner->commands, fn (array $command): bool => ($command[2] ?? null) === 'install'))->toBe([])
        ->and($exit)->toBe(0);
});

it('installs each selected toolkit\'s extension, then its adapter', function () {
    // Topside: yes, names at their defaults. Toolkit SDKs: yes. Select appkit (first row), Down, Down to qt, select, Enter.
    [$exit, $runner] = newApp(macHost(), newRunner(loads_after: ['appkit', 'qt', 'avkit']), [...acceptTopside(), Key::ENTER, Key::SPACE, Key::DOWN, Key::DOWN, Key::SPACE, Key::ENTER, Key::ENTER]);

    $pie = array_values(array_filter($runner->commands, fn (array $command): bool => ($command[2] ?? null) === 'install'));
    $adapters = array_values(array_filter($runner->commands, fn (array $command): bool => str_starts_with($command[3] ?? '', 'jovian/')));

    expect($pie)->toBe([
        [NEW_PHP, NEW_PIE, 'install', 'php-io-extensions/appkit:^0.12', '--with-php-config=/opt/php/bin/php-config'],
        [NEW_PHP, NEW_PIE, 'install', 'php-io-extensions/qt:^0.12', '--with-php-config=/opt/php/bin/php-config'],
        [NEW_PHP, NEW_PIE, 'install', 'php-io-extensions/avkit:^0.12', '--with-php-config=/opt/php/bin/php-config'],
    ])
        ->and($adapters)->toBe([
            [NEW_PHP, NEW_COMPOSER, 'require', 'jovian/topside-appkit:^0.12', '--no-interaction'],
            [NEW_PHP, NEW_COMPOSER, 'require', 'jovian/topside-qt:^0.12', '--no-interaction'],
            [NEW_PHP, NEW_COMPOSER, 'require', 'jovian/topside-avkit:^0.12', '--no-interaction'],
        ])
        ->and(Prompt::strippedContent())->toContain('Toolkit SDKs:')
        ->and($exit)->toBe(0);
});

it('installs ext-gtk alone for GTK on macOS, which Topside 0.12 runs without ext-appkit, and leaves an extension already loaded alone', function () {
    // qt already loads. Select gtk (second row) and qt (third).
    [, $runner] = newApp(macHost(['kqueue', 'multicurl', 'qt']), newRunner([['--ri qt', 0, '']], loads_after: ['gtk', 'appkit']), [...acceptTopside(), Key::ENTER, Key::DOWN, Key::SPACE, Key::DOWN, Key::SPACE, Key::ENTER]);

    $pie = array_values(array_map(fn (array $command): string => $command[3], array_filter($runner->commands, fn (array $command): bool => ($command[2] ?? null) === 'install')));
    $adapters = array_values(array_map(fn (array $command): string => $command[3], array_filter($runner->commands, fn (array $command): bool => str_starts_with($command[3] ?? '', 'jovian/'))));

    expect($pie)->toBe(['php-io-extensions/gtk:^0.12'])
        ->and($adapters)->toBe(['jovian/topside-gtk:^0.12', 'jovian/topside-qt:^0.12']);
});

it('does not require an adapter whose extension failed to build, and still installs the others', function () {
    $runner = newRunner([['install php-io-extensions/raven', 1, '']], loads_after: ['qt']);

    // Select qt (third row) and raven (fourth).
    [$exit] = newApp(macHost(), $runner, [...acceptTopside(), Key::ENTER, Key::DOWN, Key::DOWN, Key::SPACE, Key::DOWN, Key::SPACE, Key::ENTER]);

    $adapters = array_values(array_map(fn (array $command): string => $command[3], array_filter($runner->commands, fn (array $command): bool => str_starts_with($command[3] ?? '', 'jovian/'))));

    expect($adapters)->toBe(['jovian/topside-qt:^0.12'])
        ->and(Prompt::strippedContent())->toContain('not installed: ext-raven (failed (PIE exit code 1))')
        ->and($exit)->toBe(0);
});

it('offers gstreamer with raven, then requires jovian/topside-gstreamer after the raven adapter', function () {
    $host = new FakeHost(os: 'Darwin', loaded: ['kqueue', 'multicurl'], executables: ['composer' => NEW_COMPOSER, 'pie' => NEW_PIE, 'pkg-config' => '/opt/homebrew/bin/pkg-config']);

    // Toolkit SDKs: yes. Select raven (fourth row). gstreamer as well: yes.
    [$exit, $runner] = newApp($host, newRunner(loads_after: ['raven', 'gstreamer']), [...acceptTopside(), Key::ENTER, Key::UP, Key::SPACE, Key::ENTER, Key::ENTER]);

    $pie = array_values(array_map(fn (array $command): string => $command[3], array_filter($runner->commands, fn (array $command): bool => ($command[2] ?? null) === 'install')));
    $jovian = array_values(array_map(fn (array $command): string => $command[3], array_filter($runner->commands, fn (array $command): bool => str_starts_with($command[3] ?? '', 'jovian/'))));

    expect($pie)->toBe(['php-io-extensions/raven:^0.12', 'php-io-extensions/gstreamer:^0.12'])
        ->and($jovian)->toBe(['jovian/topside-raven:^0.12', 'jovian/topside-gstreamer:^0.12'])
        ->and(Prompt::strippedContent())->toMatch('/gstreamer\s+installed/')
        ->and($exit)->toBe(0);
});

it('requires jovian/topside-gstreamer for gtk when this PHP already loads ext-gstreamer, and does not offer it', function () {
    $host = macHost(['kqueue', 'multicurl', 'gstreamer']);

    // Select gtk (second row).
    [, $runner] = newApp($host, newRunner([['--ri gstreamer', 0, '']], loads_after: ['gtk', 'appkit']), [...acceptTopside(), Key::ENTER, Key::DOWN, Key::SPACE, Key::ENTER]);

    $jovian = array_values(array_map(fn (array $command): string => $command[3], array_filter($runner->commands, fn (array $command): bool => str_starts_with($command[3] ?? '', 'jovian/'))));

    expect(Prompt::strippedContent())->not->toContain('Install gstreamer as well?')
        ->and($jovian)->toBe(['jovian/topside-gtk:^0.12', 'jovian/topside-gstreamer:^0.12']);
});

it('reports the GStreamer video package as not installed when ext-gstreamer failed to build', function () {
    $host = new FakeHost(os: 'Linux', loaded: ['epoll', 'multicurl'], executables: ['composer' => NEW_COMPOSER, 'pie' => NEW_PIE, 'pkg-config' => '/usr/bin/pkg-config']);

    // Select raven (fourth row). gstreamer as well: yes; its build fails.
    newApp($host, newRunner([['install php-io-extensions/gstreamer', 1, '']], loads_after: ['raven']), [...acceptTopside(), Key::ENTER, Key::UP, Key::SPACE, Key::ENTER, Key::ENTER]);

    expect(Prompt::strippedContent())->toMatch('/gstreamer  not installed: ext-gstreamer \(failed \(PIE exit\s*│\s*│\s*code 1\)\)/');
});

it('reports an adapter composer could not require', function () {
    $runner = newRunner([['require jovian/topside-raven', 2, '']], loads_after: ['raven']);

    newApp(macHost(), $runner, [...acceptTopside(), Key::ENTER, Key::UP, Key::SPACE, Key::ENTER]);

    expect(Prompt::strippedContent())->toContain('raven  not installed: composer require jovian/topside-raven');
});

it('names the first installed toolkit in the application\'s .env, which Topside leaves unset', function () {
    $host = macHost();
    $host->contents[APP.'/.env'] = "APP_NAME=Venusian\n";

    // Toolkit SDKs: yes. Select qt (third row).
    [$exit] = newApp($host, newRunner(loads_after: ['qt']), [...acceptTopside(), Key::ENTER, Key::DOWN, Key::DOWN, Key::SPACE, Key::ENTER]);

    expect($host->contents[APP.'/.env'])->toBe("APP_NAME=Venusian\n\nUI_TOOLKITS_DEFAULT_LIBRARY=qt\n")
        ->and(Prompt::strippedContent())->toContain('qt (UI_TOOLKITS_DEFAULT_LIBRARY in .env)')
        ->and($exit)->toBe(0);
});

it('leaves a default toolkit the .env already names, and fills an empty one', function (string $env, string $after, string $said) {
    $host = macHost();
    $host->contents[APP.'/.env'] = $env;

    newApp($host, newRunner(loads_after: ['qt']), [...acceptTopside(), Key::ENTER, Key::DOWN, Key::DOWN, Key::SPACE, Key::ENTER]);

    expect($host->contents[APP.'/.env'])->toBe($after)
        ->and(Prompt::strippedContent())->toContain($said);
})->with([
    'named already' => ["UI_TOOLKITS_DEFAULT_LIBRARY=appkit\n", "UI_TOOLKITS_DEFAULT_LIBRARY=appkit\n", 'appkit, as .env already names it'],
    'empty' => ["A=1\nUI_TOOLKITS_DEFAULT_LIBRARY=\nB=2\n", "A=1\nUI_TOOLKITS_DEFAULT_LIBRARY=qt\nB=2\n", 'qt (UI_TOOLKITS_DEFAULT_LIBRARY in .env)'],
]);

function linuxHost(): FakeHost
{
    return new FakeHost(os: 'Linux', loaded: ['epoll', 'multicurl'], executables: ['composer' => NEW_COMPOSER, 'pie' => NEW_PIE]);
}

it('offers ScrapyardIO last, and asks nothing more when it is declined', function () {
    // Topside: no. ScrapyardIO: no, from newApp.
    [$exit, $runner] = newApp(linuxHost(), newRunner(), ['n', Key::ENTER]);

    expect(Prompt::strippedContent())->toContain('Install scrapyard-io/framework?')
        ->and(Prompt::strippedContent())->toContain('ScrapyardIO: Declined.')
        ->and(array_filter($runner->commands, fn (array $command): bool => str_contains(implode(' ', $command), 'scrapyard')))->toBe([])
        ->and($exit)->toBe(0);
});

it('requires scrapyard-io/framework, runs scrapyard-io:install on the terminal for the adapter picked, then requires the adapter', function () {
    // Topside: no. ScrapyardIO: yes. Adapter: down to ftdi.
    [$exit, $runner] = newApp(linuxHost(), newRunner(), ['n', Key::ENTER], ['y', Key::ENTER, Key::DOWN, Key::ENTER]);

    $scrapyard = array_values(array_filter($runner->commands, fn (array $command): bool => str_contains(implode(' ', $command), 'scrapyard')));

    expect($scrapyard)->toBe([
        [NEW_PHP, NEW_COMPOSER, 'require', 'scrapyard-io/framework:^0.12', '--no-interaction'],
        [NEW_PHP, 'computer', 'scrapyard-io:install', '--driver=ftdi'],
        [NEW_PHP, NEW_COMPOSER, 'require', 'microscrap/scrapyard-ftdi:^0.12', '--no-interaction'],
    ])
        ->and($runner->on_terminal)->toContain([NEW_PHP, 'computer', 'scrapyard-io:install', '--driver=ftdi'])
        ->and(Prompt::strippedContent())->toMatch('/'.str_replace(' ', '[\s│]+', preg_quote('ScrapyardIO: installed, on the ftdi driver of microscrap/scrapyard-ftdi', '/')).'/')
        ->and($exit)->toBe(0);
});

it('picks the one adapter a Mac can have without asking, naming the other', function () {
    // Topside: no. ScrapyardIO: yes.
    [$exit, $runner] = newApp(macHost(), newRunner(), ['n', Key::ENTER], ['y', Key::ENTER]);

    expect($runner->commands)->toContain([NEW_PHP, 'computer', 'scrapyard-io:install', '--driver=ftdi'])
        ->and(Prompt::strippedContent())->toContain('Not available here: native (Linux only).')
        ->and(Prompt::strippedContent())->not->toContain('Which adapter drives the hardware?')
        ->and($exit)->toBe(0);
});

it('does not require the adapter when scrapyard-io:install does not finish, and ends the step when the framework cannot be required', function (array $rule, string $said, bool $adapter_required) {
    // Topside: no. ScrapyardIO: yes. Adapter: native, the first.
    [$exit, $runner] = newApp(linuxHost(), newRunner([$rule]), ['n', Key::ENTER], ['y', Key::ENTER, Key::ENTER]);

    expect(Prompt::strippedContent())->toMatch('/'.str_replace(' ', '[\s│]+', preg_quote($said, '/')).'/')
        ->and(in_array([NEW_PHP, NEW_COMPOSER, 'require', 'microscrap/scrapyard-linux:^0.12', '--no-interaction'], $runner->commands, true))->toBe($adapter_required)
        ->and($exit)->toBe(0);
})->with([
    'the command fails' => [['scrapyard-io:install', 1, ''], 'ScrapyardIO: installed, but scrapyard-io:install did not finish (exit code 1), so microscrap/scrapyard-linux is not required', false],
    'the framework cannot be required' => [['scrapyard-io/framework', 2, ''], 'ScrapyardIO: composer require scrapyard-io/framework failed (exit code 2).', false],
    'the adapter cannot be required' => [['microscrap/scrapyard-linux', 2, ''], 'ScrapyardIO: installed, but composer require microscrap/scrapyard-linux failed (exit code 2)', true],
]);
