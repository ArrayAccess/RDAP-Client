<?php

declare(strict_types=1);

use ShipMonk\ComposerDependencyAnalyser\Config\Configuration;
use ShipMonk\ComposerDependencyAnalyser\Config\ErrorType;

// idn_to_ascii() comes from ext-intl when it is loaded, and from symfony/polyfill-intl-idn otherwise,
// so each ignored error only occurs in one of the two setups
return new Configuration()
    ->disableReportingUnmatchedIgnores()
    ->ignoreErrorsOnExtension('ext-intl', [ErrorType::SHADOW_DEPENDENCY])
    ->ignoreErrorsOnPackage('symfony/polyfill-intl-idn', [ErrorType::UNUSED_DEPENDENCY]);
