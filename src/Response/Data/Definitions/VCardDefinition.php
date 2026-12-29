<?php
declare(strict_types=1);

namespace ArrayAccess\RdapClient\Response\Data\Definitions;

use ArrayAccess\RdapClient\Interfaces\ResponseData\RdapResponseDataInterface;
use ArrayAccess\RdapClient\Response\Data\Abstracts\AbstractRdapResponseDataRecursiveArrayEmptyName;
use ArrayAccess\RdapClient\Response\Data\NonStandards\EmptyObject;
use IteratorAggregate;
use Stringable;
use function array_map;
use function array_values;

/**
 * @template-implements IteratorAggregate<array{
 *     0: string,
 *     1: NamedRecursiveObjectData|EmptyObject,
 *     2: string,
 *     3: string|array<array-key, mixed>,
 *     4: string|array<array-key, mixed>
 * }>
 */
class VCardDefinition extends AbstractRdapResponseDataRecursiveArrayEmptyName implements IteratorAggregate
{
    /**
     * @var array<array-key, string|null> $allowedKeys
     */
    protected array $allowedKeys = [
        'type',
        'label',
        'identifier',
        null
    ];

    /**
     * @param string|Stringable $name
     * @param NamedRecursiveObjectData|EmptyObject $attribute
     * @param string|Stringable $typeValue
     * @param string|Stringable|array<array-key, mixed> $value
     * @param string|Stringable|array<array-key, mixed> $values
     */
    public function __construct(
        string|Stringable $name,
        NamedRecursiveObjectData|EmptyObject $attribute,
        string|Stringable $typeValue,
        string|Stringable|array $value,
        string|Stringable|array ...$values
    ) {
        $this->values = [(string) $name];
        $this->values[] = $attribute;
        $this->values[] = (string) $typeValue;
        $this->values[] = $value instanceof Stringable ? (string) $value : $value;
        foreach ($values as $value) {
            $this->values[] = $value instanceof Stringable ? (string) $value : $value;
        }
    }

    /**
     * Get the plain data, whose items are told apart by their position
     *
     * @return array<array-key, mixed>
     */
    public function getPlainData(): array
    {
        return array_map(
            static fn (mixed $value): mixed => $value instanceof RdapResponseDataInterface
                ? $value->getPlainData()
                : $value,
            array_values($this->values)
        );
    }
}
