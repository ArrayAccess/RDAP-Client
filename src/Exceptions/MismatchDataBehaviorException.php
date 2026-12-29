<?php

declare(strict_types=1);

namespace ArrayAccess\RdapClient\Exceptions;

use ArrayAccess\RdapClient\Interfaces\RdapExceptionInterface;
use RuntimeException;

class MismatchDataBehaviorException extends RuntimeException implements RdapExceptionInterface {}
