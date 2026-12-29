<?php

declare(strict_types=1);

namespace ArrayAccess\RdapClient\Tests\Unit\Protocols;

use ArrayAccess\RdapClient\Client;
use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\TestCase;

#[CoversNothing]
final class ProtocolNameTest extends TestCase
{
    public function testEachProtocolIsNamedAfterItsType(): void
    {
        $client = new Client();

        foreach (array_keys(Client::PROTOCOLS) as $type) {
            self::assertSame($type, $client->getProtocol($type)->getName());
        }
    }
}
