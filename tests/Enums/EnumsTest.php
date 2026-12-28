<?php

use Venusian\Installer\Enums\BuildPackage;
use Venusian\Installer\Enums\InstallerPackage;
use Venusian\Installer\Enums\InstallerReleaseChannel;
use Venusian\Installer\Enums\PresentationMode;
use Venusian\Installer\Enums\SkeletonPackage;
use Venusian\Installer\Enums\TopsidePackage;

it('pins SkeletonPackage::VENUSIAN to venusian/venusian:^0.12 and names its console, entry script and main application', function () {
    expect(SkeletonPackage::VENUSIAN->value)->toBe('venusian/venusian:^0.12')
        ->and(SkeletonPackage::CONSOLE->value)->toBe('computer')
        ->and(SkeletonPackage::ENTRY->value)->toBe('main')
        ->and(SkeletonPackage::APPLICATION->value)->toBe('MainApplication');
});

it('pins Topside to its 0.12 line and names its install command', function () {
    expect(TopsidePackage::COMPOSER->value)->toBe('venusian/topside:^0.12')
        ->and(TopsidePackage::INSTALL_COMMAND->value)->toBe('topside:install');
});

it('pins venusian/build to its 0.12 line and names the Composer type the installer discovers', function () {
    expect(BuildPackage::COMPOSER->value)->toBe('venusian/build:^0.12')
        ->and(BuildPackage::TOOL_TYPE->value)->toBe('venusian-tool');
});

it('names the four presentation modes topside:install --mode takes, and the kernel each sets', function () {
    expect(array_column(PresentationMode::cases(), 'value'))->toBe(['toolkit', 'staged', 'mapped', 'panel'])
        ->and(array_map(fn (PresentationMode $mode): string => $mode->kernel(), PresentationMode::cases()))
        ->toBe(['WindowedMVCApplication', 'WindowStageApplication', 'DisplayApplication', 'DisplayApplication']);
});

it('exposes every InstallerPackage case value', function () {
    expect(array_map(fn (InstallerPackage $case): string => $case->value, InstallerPackage::cases()))->toBe([
        'venusian/installer',
        'venusian',
        'https://repo.packagist.org/p2/venusian/installer.json',
        'Venusian Installer',
        'venusian-installer-version-check.json',
        'venusian-installer-last-modified',
        'VENUSIAN_INSTALLER_NO_UPDATE_CHECK',
    ]);
});

it('exposes InstallerReleaseChannel integer cases', function () {
    expect(InstallerReleaseChannel::CACHE_TTL_SECONDS->value)->toBe(86400)
        ->and(InstallerReleaseChannel::HTTP_TIMEOUT_SECONDS->value)->toBe(3);
});

it('pins ScrapyardIO and its adapters to their 0.12 line, each adapter with its driver name', function () {
    expect(\Venusian\Installer\Enums\ScrapyardPackage::COMPOSER->value)->toBe('scrapyard-io/framework:^0.12')
        ->and(\Venusian\Installer\Enums\ScrapyardPackage::INSTALL_COMMAND->value)->toBe('scrapyard-io:install')
        ->and(\Venusian\Installer\Enums\ScrapyardAdapter::NATIVE->value)->toBe('microscrap/scrapyard-linux:^0.12')
        ->and(\Venusian\Installer\Enums\ScrapyardAdapter::FTDI->value)->toBe('microscrap/scrapyard-ftdi:^0.12')
        ->and(\Venusian\Installer\Enums\ScrapyardAdapter::NATIVE->key())->toBe('native')
        ->and(\Venusian\Installer\Enums\ScrapyardAdapter::FTDI->package())->toBe('microscrap/scrapyard-ftdi')
        ->and(\Venusian\Installer\Enums\ScrapyardAdapter::NATIVE->unsupportedOn('Darwin'))->toBe('Linux only')
        ->and(\Venusian\Installer\Enums\ScrapyardAdapter::FTDI->unsupportedOn('Darwin'))->toBeNull()
        ->and(\Venusian\Installer\Enums\ScrapyardAdapter::FTDI->unsupportedOn('Windows'))->toBe('not on Windows')
        ->and(\Venusian\Installer\Enums\ToolkitEnvironment::DEFAULT_LIBRARY->value)->toBe('UI_TOOLKITS_DEFAULT_LIBRARY');
});
