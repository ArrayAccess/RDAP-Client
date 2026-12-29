<?php

declare(strict_types=1);

namespace ArrayAccess\RdapClient\Exceptions;

use ArrayAccess\RdapClient\Interfaces\RdapExceptionInterface;
use InvalidArgumentException;
use Throwable;

class EmptyArgumentException extends InvalidArgumentException implements RdapExceptionInterface
{
    public function __construct(
        string $message = "",
        int $code = 0,
        ?Throwable $previous = null,
    ) {
        if ($message === '') {
            $message = 'Argument could not be empty';
        }
        parent::__construct($message, $code, $previous);
    }
}
