<?php

declare(strict_types=1);

namespace ArrayAccess\RdapClient\Tests\Unit\Response\Data\NonStandards;

use ArrayAccess\RdapClient\Response\Data\NonStandards\CustomNamedData;
use ArrayAccess\RdapClient\Response\Data\NonStandards\CustomUnNamedData;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(CustomNamedData::class)]
#[CoversClass(CustomUnNamedData::class)]
final class CustomNamedDataTest extends TestCase
{
    public function testPlainDataOfAScalarMemberIsTheScalar(): void
    {
        self::assertSame('whois.example', new CustomNamedData('example_server', 'whois.example')->getPlainData());
        self::assertSame(42, new CustomUnNamedData(42)->getPlainData());
    }

    public function testPlainDataOfAnArrayMemberIsTheArray(): void
    {
        self::assertSame(['a', 'b'], new CustomNamedData('example_list', ['a', 'b'])->getPlainData());
    }
}
