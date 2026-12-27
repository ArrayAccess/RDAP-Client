<?php

declare(strict_types=1);

namespace ArrayAccess\RdapClient\Response\Data\NonStandards;

use ArrayAccess\RdapClient\Interfaces\ResponseData\RdapResponseDataInterface;
use ArrayAccess\RdapClient\Response\Traits\AllowedKeyDataTraits;
use ArrayAccess\RdapClient\Response\Traits\PlainDataTraits;

use function is_array;

class CustomUnNamedData implements RdapResponseDataInterface
{
    use AllowedKeyDataTraits;
    use PlainDataTraits;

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
        if (is_array($this->values)) {
            return self::plainDataOf($this->values);
        }

        return $this->values instanceof RdapResponseDataInterface
            ? $this->values->getPlainData()
            : $this->values;
    }
}
