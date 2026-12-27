<?php

declare(strict_types=1);

namespace ArrayAccess\RdapClient\Tests\Unit\Protocols;

use ArrayAccess\RdapClient\Client;
use ArrayAccess\RdapClient\Protocols\AbstractIPProtocol;
use ArrayAccess\RdapClient\Tests\Double\ArrayLogger;
use ArrayAccess\RdapClient\Tests\Double\FixtureHttpClient;
use Nyholm\Psr7\Factory\Psr17Factory;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Psr\Log\LogLevel;

#[CoversClass(AbstractIPProtocol::class)]
final class AbstractIPProtocolTest extends TestCase
{
    /**
     * @return iterable<string, array{string, string}>
     */
    public static function networksOffTheirBoundary(): iterable
    {
        yield 'IPv4' => ['194.167.137.5/16', '194.167.0.0/16'];
        yield 'IPv6' => ['2001:67c:2e8:1::5/48', '2001:67c:2e8::/48'];
    }

    #[DataProvider('networksOffTheirBoundary')]
    public function testNetworkOffItsBoundaryIsLogged(string $target, string $canonical): void
    {
        $logger = new ArrayLogger();
        $client = self::client();
        $client->setLogger($logger);

        self::assertSame($canonical, $client->request($target)?->getTarget());
        self::assertSame(
            [[
                'level' => LogLevel::WARNING,
                'message' => 'Network {target} is off its prefix boundary, looked up as {canonical}',
                'context' => ['target' => $target, 'canonical' => $canonical],
            ]],
            $logger->getRecords(),
        );
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function canonicalTargets(): iterable
    {
        yield 'IPv4 address' => ['193.0.6.139', '193.0.6.139'];
        yield 'IPv4 network' => ['194.167.0.0/16', '194.167.0.0/16'];
        yield 'IPv6 address in another form' => ['2001:067C:02E8::1', '2001:67c:2e8::1'];
        yield 'IPv6 network in another form' => ['2001:067C:02E8::/48', '2001:67c:2e8::/48'];
    }

    #[DataProvider('canonicalTargets')]
    public function testTargetOnItsBoundaryIsNotLogged(string $target, string $canonical): void
    {
        $logger = new ArrayLogger();
        $client = self::client();
        $client->setLogger($logger);

        self::assertSame($canonical, $client->request($target)?->getTarget());
        self::assertSame([], $logger->getRecords());
    }

    public function testLoggerCanBeGivenToTheConstructor(): void
    {
        $logger = new ArrayLogger();

        new Client(new FixtureHttpClient(), new Psr17Factory(), logger: $logger)->ipv4('194.167.137.5/16');

        self::assertCount(1, $logger->getRecords());
    }

    public function testNothingIsLoggedWithoutLogger(): void
    {
        self::assertSame('194.167.0.0/16', self::client()->ipv4('194.167.137.5/16')?->getTarget());
    }

    /**
     * Creates a client whose HTTP client fails on any request
     */
    private static function client(): Client
    {
        return new Client(new FixtureHttpClient(), new Psr17Factory());
    }
}
