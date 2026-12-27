<?php

declare(strict_types=1);

namespace ArrayAccess\RdapClient\Tests\Unit\Services;

use ArrayAccess\RdapClient\Exceptions\FileNotFoundException;
use ArrayAccess\RdapClient\Exceptions\InvalidServiceDefinitionException;
use ArrayAccess\RdapClient\Exceptions\InvalidTargetException;
use ArrayAccess\RdapClient\Services\AbstractRdapService;
use ArrayAccess\RdapClient\Services\Ipv6Service;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

#[CoversClass(AbstractRdapService::class)]
final class AbstractRdapServiceTest extends TestCase
{
    private const string BOOTSTRAP = __DIR__ . '/../../Fixtures/iana/ipv6.json';

    public function testFromFileReadsTheBootstrapFile(): void
    {
        $service = Ipv6Service::fromFile(self::BOOTSTRAP);

        self::assertSame('1.0', $service->getVersion());
        self::assertSame(
            'RDAP bootstrap file for IPv6 address allocations',
            $service->getDescription(),
        );
        self::assertSame('2024-11-01T22:00:01+00:00', $service->getPublication()->format(DATE_ATOM));
        self::assertCount(5, $service->getServices());
    }

    public function testPrependFailsOnInvalidTarget(): void
    {
        $service = Ipv6Service::fromFile(self::BOOTSTRAP);

        $this->expectException(InvalidTargetException::class);
        $this->expectExceptionMessageIs('Target 2001:db8::/129 is not valid');

        $service->prepend('https://rdap.example/', '2001:db8::/129');
    }

    public function testInvalidTargetIsStillAnInvalidServiceDefinition(): void
    {
        $service = Ipv6Service::fromFile(self::BOOTSTRAP);

        $this->expectException(InvalidServiceDefinitionException::class);

        $service->prepend('https://rdap.example/', '2001:db8::/129');
    }

    public function testFromFileFailsOnMissingFile(): void
    {
        $this->expectException(FileNotFoundException::class);

        Ipv6Service::fromFile(__DIR__ . '/missing.json');
    }

    public function testFromJsonFailsOnInvalidContent(): void
    {
        $this->expectException(InvalidServiceDefinitionException::class);
        $this->expectExceptionMessageIs('Protocol service URL "JSON" return invalid data');

        Ipv6Service::fromJson('{"version": "1.0"}');
    }

    public function testFromJsonFailsOnInvalidPublicationDate(): void
    {
        $this->expectException(InvalidServiceDefinitionException::class);
        $this->expectExceptionMessageIs('Publication date "yesterday at noon-ish" is not valid');

        Ipv6Service::fromJson('{"version": "1.0", "description": "", "publication": "yesterday at noon-ish", "services": []}');
    }

    /**
     * @return iterable<string, array{mixed}>
     */
    public static function invalidServices(): iterable
    {
        yield 'not a pair' => ['2001:db8::/32'];
        yield 'a target that is not a string' => [[[32], ['https://rdap.example/']]];
        yield 'a URL that is not a string' => [[['2001:db8::/32'], [null]]];
        yield 'a URL that is not HTTP' => [[['2001:db8::/32'], ['ftp://rdap.example/']]];
    }

    #[DataProvider('invalidServices')]
    public function testSetServicesFailsOnInvalidService(mixed $definition): void
    {
        $service = Ipv6Service::fromFile(self::BOOTSTRAP);

        $this->expectException(InvalidServiceDefinitionException::class);
        $this->expectExceptionMessageIs('Service definition is invalid in offset 0');

        $service->setServices([$definition]);
    }
}
