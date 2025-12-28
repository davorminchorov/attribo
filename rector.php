<?php

declare(strict_types=1);

use Rector\Config\RectorConfig;

return RectorConfig::configure()
    ->withPaths([
        __DIR__ . '/AffiliatePortal',
        __DIR__ . '/Attribution',
        __DIR__ . '/Commission',
        __DIR__ . '/Integration',
        __DIR__ . '/MerchantPortal',
        __DIR__ . '/app',
        __DIR__ . '/bootstrap',
        __DIR__ . '/config',
        __DIR__ . '/public',
        __DIR__ . '/resources',
        __DIR__ . '/routes',
        __DIR__ . '/tests',
    ])
    // uncomment to reach your current PHP version
     ->withPhpSets(php85: true)
    ->withTypeCoverageLevel(63)
    ->withDeadCodeLevel(56)
    ->withCodeQualityLevel(78)
    ->withImportNames();
