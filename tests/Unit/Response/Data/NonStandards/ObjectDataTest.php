<?php

declare(strict_types=1);

namespace ArrayAccess\RdapClient\Tests\Unit\Response\Data\NonStandards;

use ArrayAccess\RdapClient\Response\Data\NonStandards\ObjectData;
use ArrayAccess\RdapClient\Response\Data\NonStandards\UnnamedStringData;
use ArrayAccess\RdapClient\Response\Data\Type;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(ObjectData::class)]
final class ObjectDataTest extends TestCase
{
    public function testDataIsKeptUnderItsName(): void
    {
        $object = new ObjectData(new Type('voice'));

        self::assertSame('{"type":"voice"}', json_encode($object));
        self::assertEquals((object) ['type' => 'voice'], $object->getPlainData());
    }

    public function testDataWithoutNameIsKeptUnderItsPosition(): void
    {
        $object = new ObjectData(new Type('voice'), new UnnamedStringData('work'));

        self::assertSame('{"type":"voice","1":"work"}', json_encode($object));
    }
}
