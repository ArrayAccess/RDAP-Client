<?php

declare(strict_types=1);

namespace ArrayAccess\RdapClient\Exceptions;

use ArrayAccess\RdapClient\Interfaces\RdapExceptionInterface;
use RuntimeException;

class MismatchProtocolBehaviorException extends RuntimeException implements RdapExceptionInterface {}
