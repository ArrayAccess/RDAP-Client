<?php

declare(strict_types=1);

namespace ArrayAccess\RdapClient\Tests\Unit\Response\Data\Abstracts;

use ArrayAccess\RdapClient\Response\Data\Abstracts\AbstractObjectiveClassNameDataDefinition;
use ArrayAccess\RdapClient\Response\Data\Definitions\EntityDefinitionObjectClassName;
use ArrayAccess\RdapClient\Response\Data\Handle;
use ArrayAccess\RdapClient\Response\Data\ObjectClassName;
use ArrayAccess\RdapClient\Response\ObjectClass;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(AbstractObjectiveClassNameDataDefinition::class)]
final class AbstractObjectiveClassNameDataDefinitionTest extends TestCase
{
    public function testMissingObjectClassNameIsTheExpectedOne(): void
    {
        $entity = new EntityDefinitionObjectClassName(new Handle('XXXX'));

        self::assertSame(ObjectClass::Entity, $entity->getObjectClassName()->getObjectClass());
        self::assertSame('{"objectClassName":"entity","handle":"XXXX"}', json_encode($entity));
        self::assertSame(['objectClassName' => 'entity', 'handle' => 'XXXX'], $entity->getPlainData());
    }

    public function testObjectClassNameOfTheResponseIsKept(): void
    {
        $entity = new EntityDefinitionObjectClassName(new Handle('XXXX'), new ObjectClassName('domain'));

        self::assertSame(ObjectClass::Domain, $entity->getObjectClassName()->getObjectClass());
        self::assertSame('{"objectClassName":"domain","handle":"XXXX"}', json_encode($entity));
    }

    public function testObjectClassNameOutsideRfc9083HasNoObjectClass(): void
    {
        $entity = new EntityDefinitionObjectClassName(new ObjectClassName('registrar'));

        self::assertSame('registrar', $entity->getObjectClassName()->getValues());
        self::assertNull($entity->getObjectClassName()->getObjectClass());
    }
}
