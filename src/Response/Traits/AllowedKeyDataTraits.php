<?php

declare(strict_types=1);

namespace ArrayAccess\RdapClient\Response\Traits;

trait AllowedKeyDataTraits
{
    /**
     * @var array<string>|null $allowedKeys The keys the data may hold, or null when any key is allowed
     */
    protected ?array $allowedKeys = null;

    /**
     * Get the keys the data may hold
     *
     * @return array<string>|null null when any key is allowed
     */
    public function getAllowedKeys(): ?array
    {
        return $this->allowedKeys;
    }
}
