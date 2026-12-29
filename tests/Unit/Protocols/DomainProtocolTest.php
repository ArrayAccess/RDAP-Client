<?php

declare(strict_types=1);

namespace ArrayAccess\RdapClient\Tests\Unit\Protocols;

use ArrayAccess\RdapClient\Client;
use ArrayAccess\RdapClient\Exceptions\RdapServerNotFoundException;
use ArrayAccess\RdapClient\Protocols\DomainProtocol;
use ArrayAccess\RdapClient\Protocols\IPv4Protocol;
use ArrayAccess\RdapClient\Services\Ipv4Service;
use ArrayAccess\RdapClient\Tests\Double\FixtureHttpClient;
use Nyholm\Psr7\Factory\Psr17Factory;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

#[CoversClass(DomainProtocol::class)]
final class DomainProtocolTest extends TestCase
{
    private DomainProtocol $protocol;

    protected function setUp(): void
    {
        $this->protocol = new DomainProtocol(
            new Client(new FixtureHttpClient()->withBootstrapFiles(), new Psr17Factory()),
        );
    }

    #[DataProvider('provideDomains')]
    public function testDomainIsAskedToItsRegistry(string $domain, string $url): void
    {
        self::assertSame($url, $this->protocol->getFindURL($domain));
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function provideDomains(): iterable
    {
        yield 'domain' => ['example.com', 'https://rdap.verisign.com/com/v1/domain/example.com'];
        yield 'IPv4 reverse domain' => [
            '6.0.193.in-addr.arpa',
            'https://rdap.db.ripe.net/domain/6.0.193.in-addr.arpa',
        ];
        yield 'IPv6 reverse domain' => [
            '8.e.2.0.c.7.6.0.1.0.0.2.ip6.arpa',
            'https://rdap.db.ripe.net/domain/8.e.2.0.c.7.6.0.1.0.0.2.ip6.arpa',
        ];
    }

    public function testReverseDomainUsesTheServiceGivenToTheClient(): void
    {
        $client = new Client(new FixtureHttpClient()->withBootstrapFiles(), new Psr17Factory());
        $client->setProtocol(new IPv4Protocol($client, new Ipv4Service(
            '1.0',
            'Private networks',
            '2026-12-29T00:00:00Z',
            [[['10.0.0.0/8'], ['https://rdap.example.com/']]],
        )));

        self::assertSame(
            'https://rdap.example.com/domain/1.10.in-addr.arpa',
            $client->getProtocol(Client::DOMAIN)->getFindURL('1.10.in-addr.arpa'),
        );
    }

    #[DataProvider('provideDomainsWithoutRegistry')]
    public function testReverseDomainOfNoRegistryIsNotFound(string $domain): void
    {
        $this->expectException(RdapServerNotFoundException::class);

        $this->protocol->getFindURL($domain);
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function provideDomainsWithoutRegistry(): iterable
    {
        yield 'private network' => ['10.in-addr.arpa'];
        yield 'network shared by several registries' => ['2.ip6.arpa'];
        yield 'whole zone' => ['in-addr.arpa'];
    }
}
