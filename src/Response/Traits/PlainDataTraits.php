<?php

declare(strict_types=1);

namespace ArrayAccess\RdapClient\Response\Traits;

use ArrayAccess\RdapClient\Interfaces\ResponseData\RdapResponseDataInterface;

trait PlainDataTraits
{
    /**
     * Get the plain data of nested values, each data under its name, or appended when it has none
     *
     * @param array<array-key, mixed> $values
     * @return array<array-key, mixed>
     */
    protected static function plainDataOf(array $values): array
    {
        $plainData = [];
        foreach ($values as $key => $value) {
            if (!$value instanceof RdapResponseDataInterface) {
                $plainData[$key] = $value;
                continue;
            }

            $name = $value->getName();
            if ($name === null) {
                $plainData[] = $value->getPlainData();
                continue;
            }

            $plainData[$name] = $value->getPlainData();
        }

        return $plainData;
    }
}
