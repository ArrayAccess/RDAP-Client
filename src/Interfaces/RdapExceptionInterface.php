<?php

declare(strict_types=1);

namespace ArrayAccess\RdapClient\Interfaces;

use Throwable;

/**
 * Implemented by every exception of the library, to catch them all at once
 */
interface RdapExceptionInterface extends Throwable {}
