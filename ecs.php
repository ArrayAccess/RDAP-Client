<?php

declare(strict_types=1);

use PhpCsFixer\Fixer\Import\NoUnusedImportsFixer;
use PhpCsFixer\Fixer\Strict\DeclareStrictTypesFixer;
use PhpCsFixer\Fixer\Strict\StrictComparisonFixer;
use Symplify\EasyCodingStandard\Config\ECSConfig;

return ECSConfig::configure()
    ->withPaths([__DIR__ . '/src', __DIR__ . '/tests', __DIR__ . '/tools', __DIR__ . '/resources'])
    ->withRootFiles()
    ->withPreparedSets(perCs: true)
    ->withRules([
        DeclareStrictTypesFixer::class,
        NoUnusedImportsFixer::class,
        StrictComparisonFixer::class,
    ]);
