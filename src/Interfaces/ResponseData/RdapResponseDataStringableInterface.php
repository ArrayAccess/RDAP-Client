<?php

declare(strict_types=1);

namespace ArrayAccess\RdapClient\Interfaces\ResponseData;

use Stringable;

interface RdapResponseDataStringableInterface extends RdapResponseDataInterface, Stringable
{
    /**
     * Get values
     *
     * @return string
     */
    public function getValues(): string;

    /**
     * Get string data
     *
     * @return string
     */
    public function getStringData(): string;
}
