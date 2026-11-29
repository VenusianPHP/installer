<?php

use Venusian\Installer\Enums\BuildPackage;
use Venusian\Installer\Enums\InstallerPackage;
use Venusian\Installer\Enums\InstallerReleaseChannel;
use Venusian\Installer\Enums\MainKernel;
use Venusian\Installer\Enums\SkeletonPackage;
use Venusian\Installer\Enums\TopsidePackage;

it('pins SkeletonPackage::VENUSIAN to venusian/venusian:^0.11.4 and names its console, entry script and main application', function () {
    expect(SkeletonPackage::VENUSIAN->value)->toBe('venusian/venusian:^0.11.4')
        ->and(SkeletonPackage::CONSOLE->value)->toBe('computer')
        ->and(SkeletonPackage::ENTRY->value)->toBe('main')
        ->and(SkeletonPackage::APPLICATION->value)->toBe('MainApplication');
});

it('pins Topside to its 0.11 line and names its install command', function () {
    expect(TopsidePackage::COMPOSER->value)->toBe('venusian/topside:^0.11')
        ->and(TopsidePackage::INSTALL_COMMAND->value)->toBe('install:topside');
});

it('pins venusian/build to its 0.11 line and names the Composer type the installer discovers', function () {
    expect(BuildPackage::COMPOSER->value)->toBe('venusian/build:^0.11')
        ->and(BuildPackage::TOOL_TYPE->value)->toBe('venusian-tool');
});

it('names the two kernels install:topside --kernel takes', function () {
    expect(array_column(MainKernel::cases(), 'value'))->toBe(['ApplicationKernel', 'ToolkitApplication']);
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
