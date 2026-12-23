<?php

declare(strict_types=1);

namespace ArrayAccess\RdapClient\Tests\Unit\Services;

use ArrayAccess\RdapClient\Services\DomainService;
use ArrayAccess\RdapClient\Services\NsService;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

#[CoversClass(DomainService::class)]
#[CoversClass(NsService::class)]
final class DomainServiceTest extends TestCase
{
    private const string BOOTSTRAP = __DIR__ . '/../../Fixtures/iana/dns.json';

    /**
     * @return iterable<string, array{string, ?string}>
     */
    public static function targets(): iterable
    {
        yield 'domain' => ['example.com', 'https://rdap.verisign.com/com/v1/'];
        yield 'upper case' => ['EXAMPLE.COM', 'https://rdap.verisign.com/com/v1/'];
        yield 'subdomain' => ['www.example.com', 'https://rdap.verisign.com/com/v1/'];
        yield 'country code' => ['nic.fr', 'https://rdap.nic.fr/'];
        yield 'internationalized name' => ['café.fr', 'https://rdap.nic.fr/'];
        yield 'internationalized TLD' => ['例子.台灣', 'https://ccrdap.twnic.tw/taiwan/'];
        yield 'unknown TLD' => ['example.invalid', null];
        yield 'empty label' => ['a..com', null];
        yield 'label over 63 characters' => [str_repeat('a', 64) . '.com', null];
        yield 'empty' => ['', null];
    }

    #[DataProvider('targets')]
    public function testGetRdapUrl(string $target, ?string $expected): void
    {
        self::assertSame($expected, DomainService::fromFile(self::BOOTSTRAP)->getRdapURL($target));
    }

    public function testNameserverUsesTheDomainBootstrap(): void
    {
        self::assertSame(
            'https://rdap.verisign.com/net/v1/',
            NsService::fromFile(self::BOOTSTRAP)->getRdapURL('a.iana-servers.net'),
        );
    }
}
