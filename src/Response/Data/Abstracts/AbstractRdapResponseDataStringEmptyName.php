<?php

declare(strict_types=1);

namespace ArrayAccess\RdapClient\Response\Data\Abstracts;

use ArrayAccess\RdapClient\Interfaces\ResponseData\RdapResponseDataStringableEmptyNameInterface;
use ArrayAccess\RdapClient\Response\Traits\AllowedKeyDataTraits;

abstract class AbstractRdapResponseDataStringEmptyName implements RdapResponseDataStringableEmptyNameInterface
{
    use AllowedKeyDataTraits;

    /**
     * Constructor
     *
     * @param string $values The value of the data
     */
    public function __construct(
        protected string $values,
    ) {}

    /**
     * @inheritDoc
     */
    final public function getName(): null
    {
        return null;
    }

    /**
     * @inheritDoc
     */
    public function rootOnly(): bool
    {
        return false;
    }

    /**
     * @inheritDoc
     */
    public function getValues(): string
    {
        return $this->values;
    }

    /**
     * @inheritDoc
     */
    public function getStringData(): string
    {
        return $this->values;
    }

    /**
     * @inheritDoc
     */
    public function jsonSerialize(): string
    {
        return $this->values;
    }

    /**
     * @inheritDoc
     */
    public function __toString(): string
    {
        return $this->values;
    }

    /**
     * @inheritDoc
     */
    public function getPlainData(): string
    {
        return $this->values;
    }
}
