<?php

declare(strict_types=1);

namespace ArrayAccess\RdapClient\Tests\Unit\Exceptions;

use ArrayAccess\RdapClient\Interfaces\RdapExceptionInterface;
use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

#[CoversNothing]
final class RdapExceptionInterfaceTest extends TestCase
{
    #[DataProvider('provideExceptions')]
    public function testEveryExceptionImplementsIt(string $class): void
    {
        self::assertTrue(is_a($class, RdapExceptionInterface::class, true));
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function provideExceptions(): iterable
    {
        $files = glob(__DIR__ . '/../../../src/Exceptions/*.php');

        foreach ($files === false ? [] : $files as $file) {
            $name = basename($file, '.php');

            yield $name => ['ArrayAccess\\RdapClient\\Exceptions\\' . $name];
        }
    }
}
