<?php

declare(strict_types=1);

namespace ArrayAccess\RdapClient\Tests\Unit\Protocols;

use ArrayAccess\RdapClient\Client;
use ArrayAccess\RdapClient\Protocols\AbstractRdapProtocol;
use ArrayAccess\RdapClient\Tests\Double\FixtureHttpClient;
use Nyholm\Psr7\Factory\Psr17Factory;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

#[CoversClass(AbstractRdapProtocol::class)]
final class AbstractRdapProtocolTest extends TestCase
{
    /**
     * @return iterable<string, array{string}>
     */
    public static function protocols(): iterable
    {
        foreach ([Client::DOMAIN, Client::IPV4, Client::IPV6, Client::ASN, Client::NS] as $protocol) {
            yield $protocol => [$protocol];
        }
    }

    #[DataProvider('protocols')]
    public function testProtocolIsNamedAfterItsType(string $protocol): void
    {
        $client = new Client(new FixtureHttpClient(), new Psr17Factory());

        self::assertSame($protocol, $client->getProtocol($protocol)->getName());
    }
}
