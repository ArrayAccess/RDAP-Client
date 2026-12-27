<?php

declare(strict_types=1);

namespace ArrayAccess\RdapClient\Response\Data\Abstracts;

use ArrayAccess\RdapClient\Interfaces\ResponseData\RdapResponseDataInterface;
use ArrayAccess\RdapClient\Interfaces\ResponseData\RdapResponseDataRecursiveNamedInterface;
use ArrayAccess\RdapClient\Response\Data\Definitions\UnnamedRecursiveArrayEmptyNameData;
use ArrayAccess\RdapClient\Response\Traits\AllowedKeyDataTraits;
use Stringable;

abstract class AbstractRdapResponseDataRecursiveNamed implements RdapResponseDataRecursiveNamedInterface
{
    use AllowedKeyDataTraits;

    /**
     * @var string $name The name of the data, which each data defines
     */
    abstract protected string $name { get; }

    /**
     * @var UnnamedRecursiveArrayEmptyNameData $values The strings of the data
     */
    protected UnnamedRecursiveArrayEmptyNameData $values;

    /**
     * Constructor
     *
     * @param string|Stringable ...$data The strings of the data, or data without a name
     */
    public function __construct(string|Stringable ...$data)
    {
        $this->values = new UnnamedRecursiveArrayEmptyNameData(...$data);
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
    public function getName(): string
    {
        return $this->name;
    }

    /**
     * @inheritDoc
     */
    public function getValues(): UnnamedRecursiveArrayEmptyNameData
    {
        return $this->values;
    }

    /**
     * @return RdapResponseDataInterface
     */
    public function jsonSerialize(): RdapResponseDataInterface
    {
        return $this->getValues();
    }

    /**
     * @inheritDoc
     */
    public function getPlainData(): mixed
    {
        return $this->getValues()->getPlainData();
    }
}
