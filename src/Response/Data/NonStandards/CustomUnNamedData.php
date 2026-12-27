<?php

declare(strict_types=1);

namespace ArrayAccess\RdapClient\Response\Data\NonStandards;

use ArrayAccess\RdapClient\Interfaces\ResponseData\RdapResponseDataInterface;
use ArrayAccess\RdapClient\Response\Traits\AllowedKeyDataTraits;

use function is_array;

class CustomUnNamedData implements RdapResponseDataInterface
{
    use AllowedKeyDataTraits;

    /**
     * @inheritDoc
     * @return false
     */
    public function rootOnly(): bool
    {
        return false;
    }

    /**
     * @param mixed $values
     */
    public function __construct(
        protected mixed $values,
    ) {}

    /**
     * @inheritDoc
     * @return null
     */
    public function getName(): null
    {
        return null;
    }

    /***
     * @return mixed
     */
    public function getValues(): mixed
    {
        return $this->values;
    }

    /**
     * @return mixed
     */
    public function jsonSerialize(): mixed
    {
        return $this->values;
    }

    /**
     * @return array<array-key, mixed>
     */
    public function getPlainData(): array
    {
        /** @noinspection DuplicatedCode */
        if (is_array($this->values)) {
            $values = [];
            foreach ($this->values as $key => $value) {
                if ($value instanceof RdapResponseDataInterface) {
                    $name = $value->getName();
                    if ($name === null) {
                        $values[] = $value->getPlainData();
                        continue;
                    }
                    $values[$name] = $value->getPlainData();
                    continue;
                }
                $values[$key] = $value;
            }
            return $values;
        }
        return $this->values instanceof RdapResponseDataInterface
            ? $this->values->getPlainData()
            : $this->values;
    }
}
