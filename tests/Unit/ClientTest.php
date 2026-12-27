<?php

declare(strict_types=1);

namespace ArrayAccess\RdapClient\Tests\Unit;

use ArrayAccess\RdapClient\Client;
use ArrayAccess\RdapClient\Exceptions\InvalidServiceDefinitionException;
use ArrayAccess\RdapClient\Exceptions\InvalidTargetException;
use ArrayAccess\RdapClient\Exceptions\UnsupportedProtocolException;
use ArrayAccess\RdapClient\Interfaces\RdapProtocolInterface;
use ArrayAccess\RdapClient\Protocols\AsnProtocol;
use ArrayAccess\RdapClient\Protocols\DomainProtocol;
use ArrayAccess\RdapClient\Protocols\IPv4Protocol;
use ArrayAccess\RdapClient\Protocols\IPv6Protocol;
use ArrayAccess\RdapClient\Protocols\NsProtocol;
use ArrayAccess\RdapClient\Tests\Double\FixtureHttpClient;
use InvalidArgumentException;
use Nyholm\Psr7\Factory\Psr17Factory;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestFactoryInterface;

#[CoversClass(Client::class)]
final class ClientTest extends TestCase
{
    /**
     * @return iterable<string, array{string, ?array{string, string}}>
     */
    public static function targets(): iterable
    {
        yield 'IPv4' => ['193.0.6.139', ['ipv4', '193.0.6.139']];
        yield 'surrounding spaces' => [' 193.0.6.139 ', ['ipv4', '193.0.6.139']];
        yield 'IPv4 with leading zeros' => ['193.000.006.139', ['ipv4', '193.0.6.139']];
        yield 'IPv4 prefix' => ['194.167.0.0/16', ['ipv4', '194.167.0.0/16']];
        yield 'IPv4 prefix off its boundary' => ['194.167.137.5/16', ['ipv4', '194.167.137.5/16']];
        yield 'IPv4 byte over 255' => ['999.1.1.1', null];
        yield 'IPv4 with three bytes' => ['1.2.3', null];
        yield 'IPv4 with five bytes' => ['1.2.3.4.5', null];
        yield 'IPv4 prefix over 32' => ['1.2.3.4/33', null];
        yield 'IPv4 prefix with a byte over 255' => ['300.1.1.1/8', null];
        yield 'IPv6' => ['2001:67c:2e8::1', ['ipv6', '2001:67c:2e8::1']];
        yield 'IPv6 with leading zeros' => ['2001:067C:02E8::1', ['ipv6', '2001:67c:2e8::1']];
        yield 'IPv6 prefix' => ['2001:67c:2e8::/48', ['ipv6', '2001:67c:2e8::/48']];
        yield 'IPv6 prefix with leading zeros' => ['2001:067C:02E8::/48', ['ipv6', '2001:67c:2e8::/48']];
        yield 'IPv6 prefix over 128' => ['2001:db8::/129', null];
        yield 'IPv6 with too many groups' => ['1:2:3:4:5:6:7:8:9', null];
        yield 'IPv4-mapped IPv6' => ['::ffff:1.2.3.4', null];
        yield 'AS prefix' => ['AS3333', ['asn', '3333']];
        yield 'lower-case AS prefix' => ['as3333', ['asn', '3333']];
        yield 'ASN prefix' => ['ASN3333', ['asn', '3333']];
        yield 'number' => ['3333', ['asn', '3333']];
        yield 'zero' => ['0', null];
        yield 'largest AS number' => ['AS4294967295', ['asn', '4294967295']];
        yield 'AS number over 32 bits' => ['AS4294967296', null];
        yield 'domain' => ['example.com', ['domain', 'example.com']];
        yield 'upper-case domain' => ['EXAMPLE.COM', ['domain', 'example.com']];
        yield 'internationalized domain' => ['café.fr', ['domain', 'xn--caf-dma.fr']];
        yield 'nameserver' => ['ns1.example.com', ['ns', 'ns1.example.com']];
        yield 'nameserver below a label' => ['a.ns.example.com', ['ns', 'a.ns.example.com']];
        yield 'domain named ns' => ['ns.example', ['domain', 'ns.example']];
        yield 'numeric top-level domain' => ['example.123', null];
        yield 'domain with a slash' => ['example.com/path', null];
        yield 'single label' => ['localhost', null];
        yield 'empty label' => ['a..com', null];
        yield 'empty' => ['', null];
    }

    /**
     * @param ?array{string, string} $expected
     */
    #[DataProvider('targets')]
    public function testGuessType(string $target, ?array $expected): void
    {
        self::assertSame($expected, self::client()->guessType($target));
    }

    /**
     * @return iterable<string, array{string, class-string<RdapProtocolInterface>}>
     */
    public static function protocols(): iterable
    {
        yield 'ipv4' => ['ipv4', IPv4Protocol::class];
        yield 'ipv6' => ['ipv6', IPv6Protocol::class];
        yield 'asn' => ['asn', AsnProtocol::class];
        yield 'domain' => ['domain', DomainProtocol::class];
        yield 'ns' => ['ns', NsProtocol::class];
        yield 'alias' => ['ipv46', IPv6Protocol::class];
        yield 'upper case' => ['IPV4', IPv4Protocol::class];
    }

    /**
     * @param class-string<RdapProtocolInterface> $expected
     */
    #[DataProvider('protocols')]
    public function testGetProtocol(string $type, string $expected): void
    {
        $client = self::client();

        self::assertTrue($client->hasProtocol(strtolower($type)));
        self::assertInstanceOf($expected, $client->getProtocol($type));
        self::assertSame($client->getProtocol($type), $client->getProtocol($type));
    }

    public function testConstructorFailsWithoutRequestFactory(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessageIs('A PSR-17 request factory is required when the PSR-18 HTTP client is not one');

        new Client(self::createStub(ClientInterface::class));
    }

    public function testHttpClientThatIsARequestFactoryIsUsedAsOne(): void
    {
        $httpClient = self::createStubForIntersectionOfInterfaces([ClientInterface::class, RequestFactoryInterface::class]);

        $client = new Client($httpClient);

        self::assertSame($httpClient, $client->getHttpClient());
        self::assertSame($httpClient, $client->getRequestFactory());
    }

    public function testRequestFailsOnTargetItCanNotGuess(): void
    {
        $this->expectException(InvalidTargetException::class);
        $this->expectExceptionMessageIs('Target 999.1.1.1 is not valid');

        self::client()->request('999.1.1.1');
    }

    public function testGetProtocolFailsOnUnknownType(): void
    {
        $client = self::client();

        self::assertFalse($client->hasProtocol('whois'));
        $this->expectException(UnsupportedProtocolException::class);
        $this->expectExceptionMessageIs('Protocol type "whois" is not supported.');

        $client->getProtocol('whois');
    }

    public function testSetProtocolReplacesTheProtocolOfItsType(): void
    {
        $client = self::client();
        $protocol = new IPv4Protocol($client);

        $client->setProtocol($protocol);

        self::assertSame($protocol, $client->getProtocol('ipv4'));
    }

    public function testSetProtocolFailsOnUnknownProtocol(): void
    {
        $protocol = self::createStub(RdapProtocolInterface::class);

        $this->expectException(InvalidServiceDefinitionException::class);

        self::client()->setProtocol($protocol);
    }

    /**
     * Creates a client whose HTTP client fails on any request
     */
    private static function client(): Client
    {
        return new Client(new FixtureHttpClient(), new Psr17Factory());
    }
}
