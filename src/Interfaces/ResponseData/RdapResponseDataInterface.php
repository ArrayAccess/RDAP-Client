<?php

declare(strict_types=1);

namespace ArrayAccess\RdapClient\Interfaces\ResponseData;

use JsonSerializable;

interface RdapResponseDataInterface extends JsonSerializable
{
    /**
     * Determine if the data is root only
     * @return bool
     */
    public function rootOnly(): bool;

    /**
     * @return array<array-key, string>|null
     */
    public function getAllowedKeys(): ?array;

    /**
     * Get name
     *
     * @return string|null null when the data has no name
     */
    public function getName(): ?string;

    /**
     * Get values of the data
     *
     * @return mixed
     */
    public function getValues(): mixed;

    /**
     * Get plain data
     *
     * @return mixed
     */
    public function getPlainData(): mixed;
}
