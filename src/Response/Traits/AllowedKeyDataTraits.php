<?php

declare(strict_types=1);

namespace ArrayAccess\RdapClient\Response\Traits;

use function is_array;
use function property_exists;

trait AllowedKeyDataTraits
{
    /**
     * @return ?array<array-key, string>
     */
    public function getAllowedKeys(): ?array
    {
        if (property_exists($this, 'allowedKeys') && is_array($this->allowedKeys)) {
            return $this->allowedKeys;
        }
        return null;
    }
}
