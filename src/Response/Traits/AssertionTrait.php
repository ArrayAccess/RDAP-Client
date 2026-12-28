<?php

declare(strict_types=1);

namespace ArrayAccess\RdapClient\Response\Traits;

use ArrayAccess\RdapClient\Exceptions\InvalidDataTypeException;
use ArrayAccess\RdapClient\Exceptions\MismatchDataBehaviorException;

use function is_a;
use function is_array;
use function is_bool;
use function is_int;
use function is_numeric;
use function is_object;
use function is_string;
use function sprintf;

trait AssertionTrait
{
    /**
     * Get the type of a value, as the messages of the assertions name it
     *
     * @param mixed $item
     * @return string
     */
    private function determineAssertionType(mixed $item): string
    {
        return get_debug_type($item);
    }

    /**
     * Assert that a value is an array
     *
     * @param mixed $item
     * @param string|null $key The key of the value in the response, named in the message
     * @return void
     * @throws InvalidDataTypeException if it is not
     * @phpstan-assert array<array-key, mixed> $item
     */
    private function assertArray(mixed $item, ?string $key = null): void
    {
        if (!is_array($item)) {
            throw new InvalidDataTypeException(
                $key !== null ? sprintf(
                    'Key value of "%s" must be as an array. Type of "%s" given.',
                    $key,
                    $this->determineAssertionType($item),
                ) : sprintf(
                    'Argument must be as an array. Type of "%s" given.',
                    $this->determineAssertionType($item),
                ),
            );
        }
    }

    /**
     * Assert that a value is a string
     *
     * @param mixed $item
     * @param string|null $key The key of the value in the response, named in the message
     * @return void
     * @throws InvalidDataTypeException if it is not
     * @phpstan-assert string $item
     */
    private function assertString(mixed $item, ?string $key = null): void
    {
        if (!is_string($item)) {
            throw new InvalidDataTypeException(
                $key !== null ? sprintf(
                    'Key value of "%s" must be as a string. Type of "%s" given.',
                    $key,
                    $this->determineAssertionType($item),
                ) : sprintf(
                    'Argument must be as a string. Type of "%s" given.',
                    $this->determineAssertionType($item),
                ),
            );
        }
    }

    /**
     * Assert that a value is a number or a numeric string
     *
     * @param mixed $item
     * @param string|null $key The key of the value in the response, named in the message
     * @return void
     * @throws InvalidDataTypeException if it is not
     * @phpstan-assert int|float|numeric-string $item
     */
    private function assertNumeric(mixed $item, ?string $key = null): void
    {
        if (!is_numeric($item)) {
            throw new InvalidDataTypeException(
                $key !== null ? sprintf(
                    'Key value of "%s" must be as a numeric. Type of "%s" given.',
                    $key,
                    $this->determineAssertionType($item),
                ) : sprintf(
                    'Argument must be as a numeric. Type of "%s" given.',
                    $this->determineAssertionType($item),
                ),
            );
        }
    }

    /**
     * Assert that a value is an integer
     *
     * @param mixed $item
     * @param string|null $key The key of the value in the response, named in the message
     * @return void
     * @throws InvalidDataTypeException if it is not
     * @phpstan-assert int $item
     */
    private function assertInteger(mixed $item, ?string $key = null): void
    {
        if (!is_int($item)) {
            throw new InvalidDataTypeException(
                $key !== null ? sprintf(
                    'Key value of "%s" must be as an integer. Type of "%s" given.',
                    $key,
                    $this->determineAssertionType($item),
                ) : sprintf(
                    'Argument must be as an integer. Type of "%s" given.',
                    $this->determineAssertionType($item),
                ),
            );
        }
    }

    /**
     * Assert that a value is a string or an array
     *
     * @param mixed $item
     * @param string|null $key The key of the value in the response, named in the message
     * @return void
     * @throws InvalidDataTypeException if it is not
     * @phpstan-assert string|array<array-key, mixed> $item
     */
    private function assertStringOrArray(mixed $item, ?string $key = null): void
    {
        if (is_string($item) || is_array($item)) {
            return;
        }
        throw new InvalidDataTypeException(
            $key !== null ? sprintf(
                'Key value of "%s" must be as a string or array. Type of "%s" given.',
                $key,
                $this->determineAssertionType($item),
            ) : sprintf(
                'Argument must be as a string or array. Type of "%s" given.',
                $this->determineAssertionType($item),
            ),
        );
    }

    /**
     * Assert that every value of an array is a string
     *
     * @param array<array-key, mixed> $item
     * @param string|null $key The key of the value in the response, named in the message
     * @return void
     * @throws InvalidDataTypeException if it is not
     * @phpstan-assert array<array-key, string> $item
     */
    private function assertArrayStringValue(array $item, ?string $key = null): void
    {
        foreach ($item as $i) {
            if (is_string($i)) {
                continue;
            }
            throw new InvalidDataTypeException(
                $key !== null ? sprintf(
                    'Key value of "%s" must be as an array string. Type of "%s" given.',
                    $key,
                    $this->determineAssertionType($i),
                ) : sprintf(
                    'Argument must be as an array string. Type of "%s" given.',
                    $this->determineAssertionType($i),
                ),
            );
        }
    }

    /**
     * Assert that every value of an array is a boolean
     *
     * @param array<array-key, mixed> $item
     * @param string|null $key The key of the value in the response, named in the message
     * @return void
     * @throws InvalidDataTypeException if it is not
     * @phpstan-assert array<array-key, bool> $item
     */
    private function assertArrayBooleanValue(array $item, ?string $key = null): void
    {
        foreach ($item as $i) {
            if (is_bool($i)) {
                continue;
            }
            throw new InvalidDataTypeException(
                $key !== null ? sprintf(
                    'Key value of "%s" must be as an array boolean. Type of "%s" given.',
                    $key,
                    $this->determineAssertionType($i),
                ) : sprintf(
                    'Argument must be as an array boolean. Type of "%s" given.',
                    $this->determineAssertionType($i),
                ),
            );
        }
    }

    /**
     * Assert that every key of an array is a string
     *
     * @param array<array-key, mixed> $item
     * @param string|null $key The key of the value in the response, named in the message
     * @return void
     * @throws InvalidDataTypeException if it is not
     * @phpstan-assert array<string, mixed> $item
     */
    private function assertArrayStringKey(array $item, ?string $key = null): void
    {
        foreach ($item as $i => $value) {
            if (is_string($i)) {
                continue;
            }
            throw new InvalidDataTypeException(
                $key !== null ? sprintf(
                    'Key offset value of "%s" must be as a string. Type of "%s" given.',
                    $key,
                    $this->determineAssertionType($i),
                ) : sprintf(
                    'Argument key offset in array must be as a string. Type of "%s" given.',
                    $this->determineAssertionType($i),
                ),
            );
        }
    }

    /**
     * Assert that a value is a boolean
     *
     * @param mixed $item
     * @param string|null $key The key of the value in the response, named in the message
     * @return void
     * @throws InvalidDataTypeException if it is not
     * @phpstan-assert bool $item
     */
    private function assertBoolean(mixed $item, ?string $key = null): void
    {
        if (!is_bool($item)) {
            throw new InvalidDataTypeException(
                $key !== null ? sprintf(
                    'Key value of "%s" must be as a boolean. Type of "%s" given.',
                    $key,
                    $this->determineAssertionType($item),
                ) : sprintf(
                    'Argument must be as a boolean. Type of "%s" given.',
                    $this->determineAssertionType($item),
                ),
            );
        }
    }

    /**
     * Assert that a value is an instance of a class
     *
     * @template T of object
     * @param mixed $item
     * @param class-string<T>|T $instance The class, or an object of the class
     * @param string|null $key The key of the value in the response, named in the message
     * @return void
     * @throws InvalidDataTypeException if it is not
     * @phpstan-assert T $item
     */
    private function assertInstanceOf(mixed $item, string|object $instance, ?string $key = null): void
    {
        $instance = is_object($instance) ? $instance::class : $instance;
        if (!is_a($item, $instance)) {
            throw new InvalidDataTypeException(
                $key !== null ? sprintf(
                    'Key values of "%s" must be instance of "%s". "%s" given.',
                    $key,
                    $instance,
                    $this->determineAssertionType($item),
                ) : sprintf(
                    'Argument must be instance of "%s". "%s" given.',
                    $instance,
                    $this->determineAssertionType($item),
                ),
            );
        }
    }

    /**
     * Assert that a value is identical to the expected one
     *
     * @param mixed $item
     * @param mixed $expected
     * @param string|null $key
     * @return void
     * @throws MismatchDataBehaviorException if it is not
     */
    private function assertEqual(mixed $item, mixed $expected, ?string $key = null): void
    {
        if ($item !== $expected) {
            throw new MismatchDataBehaviorException(
                sprintf(
                    'Data is not equal with given value%s',
                    $key !== null
                        ? sprintf(' for key %s', $key)
                        : '',
                ),
            );
        }
    }

    /**
     * Assert that an array has the expected number of values
     *
     * @param array<array-key, mixed> $item
     * @param int $expected
     * @param string|null $key
     * @return void
     * @throws MismatchDataBehaviorException if it is not
     */
    private function assertCount(array $item, int $expected, ?string $key = null): void
    {
        if (($count = count($item)) !== $expected) {
            throw new MismatchDataBehaviorException(
                sprintf(
                    'Array data length must be "%d" and only contain "%d" length%s',
                    $expected,
                    $count,
                    $key !== null
                        ? sprintf(' for key %s', $key)
                        : '',
                ),
            );
        }
    }

    /**
     * Assert that an array has more values than a number
     *
     * @param array<array-key, mixed> $item
     * @param int $expected
     * @param string|null $key
     * @return void
     * @throws MismatchDataBehaviorException if it is not
     */
    private function assertCountGreaterThan(array $item, int $expected, ?string $key = null): void
    {
        if (($count = count($item)) > $expected) {
            return;
        }
        throw new MismatchDataBehaviorException(
            sprintf(
                'Array data length must be greater than "%d" and only contain "%d" length%s',
                $expected,
                $count,
                $key !== null
                    ? sprintf(' for key %s', $key)
                    : '',
            ),
        );
    }

    /**
     * Assert that an array has at least a number of values
     *
     * @param array<array-key, mixed> $item
     * @param int $expected
     * @param string|null $key
     * @return void
     * @throws MismatchDataBehaviorException if it is not
     */
    private function assertCountGreaterOrEqual(array $item, int $expected, ?string $key = null): void
    {
        if (($count = count($item)) >= $expected) {
            return;
        }
        throw new MismatchDataBehaviorException(
            sprintf(
                'Array data length must be greater or equal "%d" and only contain "%d" length%s',
                $expected,
                $count,
                $key !== null
                    ? sprintf(' for key %s', $key)
                    : '',
            ),
        );
    }
}
