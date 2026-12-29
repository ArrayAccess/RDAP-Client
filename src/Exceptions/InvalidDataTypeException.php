<?php

declare(strict_types=1);

namespace ArrayAccess\RdapClient\Exceptions;

use ArrayAccess\RdapClient\Interfaces\RdapExceptionInterface;
use InvalidArgumentException;

class InvalidDataTypeException extends InvalidArgumentException implements RdapExceptionInterface {}
