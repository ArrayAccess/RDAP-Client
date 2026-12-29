<?php

declare(strict_types=1);

namespace ArrayAccess\RdapClient\Exceptions;

use ArrayAccess\RdapClient\Interfaces\RdapExceptionInterface;
use InvalidArgumentException;

class InvalidServiceDefinitionException extends InvalidArgumentException implements RdapExceptionInterface {}
