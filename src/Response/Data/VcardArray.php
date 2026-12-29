<?php

declare(strict_types=1);

namespace ArrayAccess\RdapClient\Response\Data;

use ArrayAccess\RdapClient\Response\Data\Abstracts\AbstractRdapResponseDataRecursiveArray;
use ArrayAccess\RdapClient\Response\Data\Definitions\VCardDefinition;
use ArrayAccess\RdapClient\Response\Data\Definitions\VCardsDefinitions;

use function is_string;
use function trim;

class VcardArray extends AbstractRdapResponseDataRecursiveArray
{
    /**
     * @var string $name
     */
    protected string $name = 'vcardArray';

    /**
     * @param VCardsDefinitions ...$definitions
     */
    public function __construct(VCardsDefinitions ...$definitions)
    {
        $this->values = ['vcard'];
        foreach ($definitions as $definition) {
            $this->values[] = $definition;
        }
    }

    /**
     * @inheritDoc
     * @return false
     */
    public function rootOnly(): bool
    {
        return false;
    }

    /**
     * Get the text of the first property of a name, such as `fn`, `kind` or `org`
     *
     * @param string $property
     * @return string|null null when the vCard has no such property, or when its value is empty or not a text
     */
    public function getText(string $property): ?string
    {
        foreach ($this->values as $vCard) {
            if (!$vCard instanceof VCardsDefinitions) {
                continue;
            }

            foreach ($vCard->getValues() as $definition) {
                if (!$definition instanceof VCardDefinition) {
                    continue;
                }

                $values = $definition->getValues();
                if (($values[0] ?? null) !== $property) {
                    continue;
                }

                $text = $values[3] ?? null;

                return is_string($text) && trim($text) !== '' ? trim($text) : null;
            }
        }

        return null;
    }
}
