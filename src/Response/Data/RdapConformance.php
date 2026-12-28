<?php

declare(strict_types=1);

namespace ArrayAccess\RdapClient\Response\Data;

use ArrayAccess\RdapClient\Interfaces\ResponseData\RdapResponseDataConformanceInterface;
use ArrayAccess\RdapClient\Interfaces\ResponseData\RdapResponseDataStringableEmptyNameInterface;
use ArrayAccess\RdapClient\Response\Data\Abstracts\AbstractRdapResponseDataRecursiveNamed;

use function str_starts_with;

class RdapConformance extends AbstractRdapResponseDataRecursiveNamed implements RdapResponseDataConformanceInterface
{
    protected string $name = 'rdapConformance';

    /**
     * @inheritDoc
     * @return bool
     */
    public function rootOnly(): bool
    {
        return true;
    }

    /**
     * @return list<RdapResponseDataStringableEmptyNameInterface>
     */
    public function getHints(): array
    {
        return $this->values->getValues();
    }

    /**
     * @inheritDoc
     * @param string $hint
     * @return bool
     */
    public function containHint(string $hint): bool
    {
        return array_any($this->values->getValues(), fn($hintObject) => $hintObject->getStringData() === $hint);
    }

    /**
     * @inheritDoc
     * @param string $hint
     * @return bool
     */
    public function containPrefixHint(string $hint): bool
    {
        return array_any($this->values->getValues(), fn($hintObject) => str_starts_with($hintObject->getStringData(), $hint));
    }

    /**
     * @return array<array-key, string>
     */
    public function toArray(): array
    {
        $hints = [];
        foreach ($this->getHints() as $hint) {
            $hints[] = $hint->getStringData();
        }
        return $hints;
    }
}
