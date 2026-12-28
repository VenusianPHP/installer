<?php

use Venusian\Installer\Enums\FirstPartyExtension;
use Venusian\Installer\Enums\PiePackage;
use Venusian\Installer\Enums\Toolkit;
use Venusian\Installer\Enums\VideoPackage;

it('pins each first-party extension to its 0.12 line on Packagist', function () {
    expect(array_map(fn (FirstPartyExtension $extension): string => $extension->value, FirstPartyExtension::cases()))->toBe([
        'php-io-extensions/epoll:^0.12',
        'php-io-extensions/kqueue:^0.12',
        'php-io-extensions/multicurl:^0.12',
        'php-io-extensions/appkit:^0.12',
        'php-io-extensions/gtk:^0.12',
        'php-io-extensions/qt:^0.12',
        'php-io-extensions/raven:^0.12',
        'php-io-extensions/gstreamer:^0.12',
        'php-io-extensions/avkit:^0.12',
    ]);
});

it('splits the catalog into the core extensions and the ones Topside\'s toolkits run on', function () {
    expect(FirstPartyExtension::core())->toBe([FirstPartyExtension::EPOLL, FirstPartyExtension::KQUEUE, FirstPartyExtension::MULTICURL])
        ->and(FirstPartyExtension::toolkits())->toBe([FirstPartyExtension::APPKIT, FirstPartyExtension::GTK, FirstPartyExtension::QT, FirstPartyExtension::RAVEN]);
});

it('splits a value into its package and release line, and finds a case by name', function () {
    expect(FirstPartyExtension::RAVEN->package())->toBe('php-io-extensions/raven')
        ->and(FirstPartyExtension::RAVEN->line())->toBe('0.12')
        ->and(FirstPartyExtension::RAVEN->developmentToken())->toBe('php-io-extensions/raven:0.12.x-dev')
        ->and(FirstPartyExtension::named('Qt'))->toBe(FirstPartyExtension::QT)
        ->and(FirstPartyExtension::named('qt', FirstPartyExtension::core()))->toBeNull()
        ->and(FirstPartyExtension::named('gd'))->toBeNull();
});

it('names each extension as PHP loads it', function () {
    expect(array_map(fn (FirstPartyExtension $extension): string => $extension->extension(), FirstPartyExtension::cases()))
        ->toBe(['epoll', 'kqueue', 'multicurl', 'appkit', 'gtk', 'qt', 'raven', 'gstreamer', 'avkit']);
});

it('offers gstreamer along with gtk and raven, once pkg-config finds GStreamer 1.24.2, and avkit along with appkit', function () {
    expect(array_map(fn (FirstPartyExtension $extension): array => $extension->companions(), FirstPartyExtension::cases()))->toBe([
        [], [], [], [FirstPartyExtension::AVKIT], [FirstPartyExtension::GSTREAMER], [], [FirstPartyExtension::GSTREAMER], [], [],
    ])
        ->and(FirstPartyExtension::AVKIT->unsupportedOn('Linux'))->toBe('macOS only')
        ->and(FirstPartyExtension::AVKIT->unsupportedOn('Darwin'))->toBeNull()
        ->and(VideoPackage::AVKIT->value)->toBe('jovian/topside-avkit:^0.12')
        ->and(VideoPackage::AVKIT->extension())->toBe(FirstPartyExtension::AVKIT)
        ->and(VideoPackage::AVKIT->toolkits())->toBe([Toolkit::APPKIT])
        ->and(FirstPartyExtension::GSTREAMER->pkgConfigModules())->toBe('gstreamer-1.0 >= 1.24.2 gstreamer-app-1.0 >= 1.24.2 gstreamer-video-1.0 >= 1.24.2 gstreamer-audio-1.0 >= 1.24.2 gstreamer-pbutils-1.0 >= 1.24.2')
        ->and(FirstPartyExtension::RAVEN->pkgConfigModules())->toBeNull()
        ->and(FirstPartyExtension::core())->not->toContain(FirstPartyExtension::GSTREAMER)
        ->and(FirstPartyExtension::toolkits())->not->toContain(FirstPartyExtension::GSTREAMER);
});

it('pins the GStreamer video package to ^0.12, over ext-gstreamer, for gtk and raven', function () {
    expect(VideoPackage::GSTREAMER->value)->toBe('jovian/topside-gstreamer:^0.12')
        ->and(VideoPackage::GSTREAMER->package())->toBe('jovian/topside-gstreamer')
        ->and(VideoPackage::GSTREAMER->key())->toBe('gstreamer')
        ->and(VideoPackage::GSTREAMER->extension())->toBe(FirstPartyExtension::GSTREAMER)
        ->and(VideoPackage::GSTREAMER->toolkits())->toBe([Toolkit::GTK, Toolkit::RAVEN]);
});

it('says why an operating system cannot have an extension', function (FirstPartyExtension $extension, string $family, ?string $reason) {
    expect($extension->unsupportedOn($family))->toBe($reason);
})->with([
    'epoll on Linux' => [FirstPartyExtension::EPOLL, 'Linux', null],
    'epoll on macOS' => [FirstPartyExtension::EPOLL, 'Darwin', 'Linux only'],
    'epoll on Windows' => [FirstPartyExtension::EPOLL, 'Windows', 'Linux only'],
    'kqueue on macOS' => [FirstPartyExtension::KQUEUE, 'Darwin', null],
    'kqueue on Linux' => [FirstPartyExtension::KQUEUE, 'Linux', 'macOS only'],
    'kqueue on BSD' => [FirstPartyExtension::KQUEUE, 'BSD', 'macOS only'],
    'multicurl on Linux' => [FirstPartyExtension::MULTICURL, 'Linux', null],
    'multicurl on macOS' => [FirstPartyExtension::MULTICURL, 'Darwin', null],
    'multicurl on BSD' => [FirstPartyExtension::MULTICURL, 'BSD', null],
    'multicurl on Windows' => [FirstPartyExtension::MULTICURL, 'Windows', 'not on Windows'],
    'appkit on macOS' => [FirstPartyExtension::APPKIT, 'Darwin', null],
    'appkit on Linux' => [FirstPartyExtension::APPKIT, 'Linux', 'macOS only'],
    'gtk on Linux' => [FirstPartyExtension::GTK, 'Linux', null],
    'gtk on macOS' => [FirstPartyExtension::GTK, 'Darwin', null],
    'gtk on BSD' => [FirstPartyExtension::GTK, 'BSD', 'Linux and macOS only'],
    'qt on Windows' => [FirstPartyExtension::QT, 'Windows', 'Linux and macOS only'],
    'raven on Linux' => [FirstPartyExtension::RAVEN, 'Linux', null],
    'raven on macOS' => [FirstPartyExtension::RAVEN, 'Darwin', null],
    'raven on Windows' => [FirstPartyExtension::RAVEN, 'Windows', 'Linux and macOS only'],
    'gstreamer on Linux' => [FirstPartyExtension::GSTREAMER, 'Linux', null],
    'gstreamer on macOS' => [FirstPartyExtension::GSTREAMER, 'Darwin', null],
    'gstreamer on Windows' => [FirstPartyExtension::GSTREAMER, 'Windows', 'Linux and macOS only'],
]);

it('describes each extension in a few words', function () {
    foreach (FirstPartyExtension::cases() as $extension) {
        expect($extension->description())->not->toBe('');
    }
});

it('pins each toolkit adapter to its 0.12 line and names the extension it runs on', function () {
    expect(array_map(fn (Toolkit $toolkit): string => $toolkit->value, Toolkit::cases()))->toBe([
        'jovian/topside-appkit:^0.12',
        'jovian/topside-gtk:^0.12',
        'jovian/topside-qt:^0.12',
        'jovian/topside-raven:^0.12',
    ])
        ->and(Toolkit::QT->package())->toBe('jovian/topside-qt')
        ->and(Toolkit::QT->key())->toBe('qt')
        ->and(array_map(fn (Toolkit $toolkit): FirstPartyExtension => $toolkit->extension(), Toolkit::cases()))->toBe(FirstPartyExtension::toolkits());
});

it('has appkit on macOS only, and the other three there too', function () {
    expect(Toolkit::APPKIT->unsupportedOn('Linux'))->toBe('macOS only')
        ->and(Toolkit::RAVEN->unsupportedOn('Darwin'))->toBeNull();
});

it('exposes every PiePackage case value', function () {
    expect(PiePackage::BINARY->value)->toBe('pie')
        ->and(PiePackage::PHAR_URL->value)->toBe('https://github.com/php/pie/releases/latest/download/pie.phar')
        ->and(PiePackage::INSTALL_DIRECTORY->value)->toBe('.local/bin')
        ->and(PiePackage::VERSION_MARKER->value)->toBe('(PIE)');
});
