<?php

declare(strict_types=1);

namespace ArrayAccess\RdapClient\Tests\Integration;

use ArrayAccess\RdapClient\Client;
use ArrayAccess\RdapClient\Exceptions\InvalidDataTypeException;
use ArrayAccess\RdapClient\Interfaces\RdapResponseDefinitionInterface;
use ArrayAccess\RdapClient\Response\Definitions\DomainDefinition;
use ArrayAccess\RdapClient\Response\Definitions\IpDefinition;
use ArrayAccess\RdapClient\Tests\Double\FixtureHttpClient;
use Nyholm\Psr7\Factory\Psr17Factory;
use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

#[CoversNothing]
final class ClientTest extends TestCase
{
    #[DataProvider('provideRecordedResponses')]
    public function testRecordedResponseIsRead(string $target, string $url, string $file, ?string $handle): void
    {
        $definition = $this->lookupFile($target, $url, $file);

        self::assertSame($handle, $definition->getHandle()?->getPlainData());
        self::assertFalse($definition->isError());
    }

    /**
     * @return iterable<string, array{string, string, string, string|null}>
     */
    public static function provideRecordedResponses(): iterable
    {
        yield 'IPv4 address' => [
            '193.0.6.139',
            'https://rdap.db.ripe.net/ip/193.0.6.139',
            'rdap/ripe-ip-193.0.6.139.json',
            '193.0.0.0 - 193.0.7.255',
        ];

        yield 'IPv6 network' => [
            '2001:67c:2e8::/48',
            'https://rdap.db.ripe.net/ip/2001:67c:2e8::/48',
            'rdap/ripe-ip-2001-67c-2e8--48.json',
            '2001:67c:2e8::/48',
        ];

        yield 'AS number' => [
            'AS3333',
            'https://rdap.db.ripe.net/autnum/3333',
            'rdap/ripe-autnum-3333.json',
            'AS3333',
        ];

        yield 'domain' => [
            'example.com',
            'https://rdap.verisign.com/com/v1/domain/example.com',
            'rdap/verisign-domain-example.com.json',
            '2336799_DOMAIN_COM-VRSN',
        ];

        yield 'internationalized domain' => [
            'xn--mnchen-3ya.org',
            'https://rdap.publicinterestregistry.org/rdap/domain/xn--mnchen-3ya.org',
            'rdap/pir-domain-xn--mnchen-3ya.org.json',
            null,
        ];
    }

    public function testLinksAreRead(): void
    {
        $links = $this->lookupFile(
            'example.com',
            'https://rdap.verisign.com/com/v1/domain/example.com',
            'rdap/verisign-domain-example.com.json'
        )->getLinks()?->getLinks() ?? [];

        self::assertCount(1, $links);
        self::assertSame('self', $links[0]->getRel()?->getPlainData());
        self::assertSame('https://rdap.verisign.com/com/v1/domain/example.com', $links[0]->getHref()?->getPlainData());
    }

    public function testRelatedRequestIsFound(): void
    {
        $request = $this->lookupFile(
            'xn--mnchen-3ya.org',
            'https://rdap.publicinterestregistry.org/rdap/domain/xn--mnchen-3ya.org',
            'rdap/pir-domain-xn--mnchen-3ya.org.json'
        )->getRelatedRequest();

        self::assertSame('https://rdap.cronon.net/domain/xn--mnchen-3ya.org', $request?->getRdapSearchURL());
    }

    public function testRelatedLinkWithoutPathIsSkipped(): void
    {
        $link = ['rel' => 'related', 'href' => 'https://rdap.example', 'type' => 'application/rdap+json'];

        self::assertNull($this->lookupDomain(['links' => [$link]])->getRelatedRequest());
    }

    public function testMalformedLinkDoesNotRejectTheResponse(): void
    {
        $definition = $this->lookupDomain(['links' => [
            'not a link',
            ['href' => 'https://example.com/', 'hreflang' => 'en', 'title' => null, 'media' => 1, 'extension' => [1]],
        ]]);

        self::assertSame(
            '{"objectClassName":"domain","links":[{"href":"https://example.com/","hreflang":["en"]}]}',
            (string) $definition
        );
    }

    public function testVcardParametersKeepTheirNames(): void
    {
        $card = ['vcard', [['tel', ['type' => 'voice'], 'uri', 'tel:+1.2025550100']]];
        $entities = $this->lookupDomain(['entities' => [['vcardArray' => $card]]])->getEntities();

        self::assertStringContainsString('["tel",{"type":"voice"},"uri","tel:+1.2025550100"]', (string) json_encode(
            $entities,
            JSON_UNESCAPED_SLASHES
        ));
        self::assertStringContainsString('["tel",{"type":"voice"},"uri","tel:+1.2025550100"]', (string) json_encode(
            $entities?->getPlainData(),
            JSON_UNESCAPED_SLASHES
        ));
    }

    public function testPlainDataOfAScalarExtension(): void
    {
        $definition = $this->lookupDomain(['rdapConformance' => ['example'], 'example_level' => 3]);

        self::assertSame(['example_level' => 3], $definition->getRdapConformanceData()?->getPlainData());
    }

    public function testListedObjectHasASingleObjectClassName(): void
    {
        self::assertSame(
            '{"objectClassName":"domain","entities":[{"handle":"A","objectClassName":"entity"}]}',
            (string) $this->lookupDomain(['entities' => [['handle' => 'A']]])
        );
    }

    public function testExtensionMemberIsReadBeforeTheConformance(): void
    {
        $definition = $this->lookupFile(
            '193.0.6.139',
            'https://rdap.db.ripe.net/ip/193.0.6.139',
            'rdap/ripe-ip-193.0.6.139.json'
        );

        self::assertSame(
            ['v4prefix' => '193.0.0.0', 'length' => 21],
            $definition->getRdapConformanceData()?->getPlainData()['cidr0_cidrs'][0] ?? null
        );
    }

    public function testExtensionMemberOfANestedObjectStaysInIt(): void
    {
        $definition = $this->lookupDomain([
            'rdapConformance' => ['example'],
            'entities' => [['objectClassName' => 'entity', 'example_level' => 3, 'example_tags' => ['a']]],
        ]);

        self::assertNull($definition->getRdapConformanceData());
        self::assertSame(
            '[{"objectClassName":"entity","example_level":3,"example_tags":["a"]}]',
            json_encode($definition->getEntities())
        );
    }

    public function testConformanceTellsWhenItLacksAHint(): void
    {
        $conformance = $this->lookupDomain(['rdapConformance' => ['rdap_level_0', 'cidr0']])->getRdapConformance();

        self::assertTrue($conformance?->containHint('cidr0'));
        self::assertFalse($conformance->containHint('redacted'));
        self::assertTrue($conformance->containPrefixHint('rdap_level'));
        self::assertFalse($conformance->containPrefixHint('redacted'));
    }

    public function testNullMemberIsMissing(): void
    {
        self::assertSame(
            '{"objectClassName":"domain","entities":[{"objectClassName":"entity"}]}',
            (string) $this->lookupDomain([
                'port43' => null,
                'lang' => null,
                'entities' => [['objectClassName' => 'entity', 'handle' => null]],
            ])
        );
    }

    public function testRootMemberRepeatedInANestedObjectIsKept(): void
    {
        $network = ['handle' => 'A', 'notices' => [['title' => 'Terms']], 'rdapConformance' => ['rdap_level_0']];

        self::assertStringContainsString(
            (string) json_encode($network),
            (string) $this->lookupDomain(['entities' => [['networks' => [$network]]]])
        );
    }

    public function testEveryMemberOfSecureDnsIsRead(): void
    {
        $record = ['keyTag' => 1, 'algorithm' => 13, 'digestType' => 2, 'digest' => 'AB'];
        $secureDNS = [
            'zoneSigned' => true,
            'delegationSigned' => true,
            'maxSigLife' => 604800,
            'dsData' => [$record],
            'keyData' => [['flags' => 257]],
        ];

        self::assertSame(
            json_encode(['objectClassName' => 'domain', 'secureDNS' => $secureDNS]),
            (string) $this->lookupDomain(['secureDNS' => $secureDNS])
        );
    }

    public function testMalformedDsRecordDoesNotRejectTheResponse(): void
    {
        $records = [['keyTag' => '1'], 'record', ['keyTag' => 1, 'events' => null]];

        self::assertSame(
            '{"objectClassName":"domain","secureDNS":{"delegationSigned":true,"dsData":[{"keyTag":1}]}}',
            (string) $this->lookupDomain(['secureDNS' => ['delegationSigned' => true, 'dsData' => $records]])
        );
    }

    /**
     * @param array<string, mixed> $response
     */
    #[DataProvider('provideMalformedResponses')]
    public function testMalformedValueIsRejected(array $response): void
    {
        $this->expectException(InvalidDataTypeException::class);

        $this->lookupDomain($response);
    }

    /**
     * @return iterable<string, array{array<string, mixed>}>
     */
    public static function provideMalformedResponses(): iterable
    {
        yield 'IP addresses' => [['nameservers' => [['ipAddresses' => ['v4' => '192.0.2.1']]]]];
        yield 'public identifier' => [['publicIds' => ['1']]];
        yield 'vCard type' => [['entities' => [['vcardArray' => ['vcard', [['fn', [], 1, 'Example']]]]]]];
        yield 'date' => [['events' => [['eventDate' => 'not a date']]]];
        yield 'AS number' => [['startAutnum' => 3333.5]];
    }

    public function testEmptyObjectsAreKept(): void
    {
        self::assertSame(
            '{"objectClassName":"domain","notices":[[]]}',
            (string) $this->lookupDomain(['notices' => [[]]])
        );
    }

    public function testMembersOfAnIpNetworkAreGiven(): void
    {
        $definition = $this->lookupFile(
            '193.0.6.139',
            'https://rdap.db.ripe.net/ip/193.0.6.139',
            'rdap/ripe-ip-193.0.6.139.json'
        );

        self::assertInstanceOf(IpDefinition::class, $definition);
        self::assertSame('ASSIGNED PA', $definition->getType()?->getPlainData());
        self::assertSame('NL', $definition->getCountry()?->getPlainData());
        self::assertSame('193.0.0.0 - 193.0.23.255', $definition->getParentHandle()?->getPlainData());
        self::assertNotEmpty($definition->getRemarks()?->getValues());
    }

    public function testMembersOfADomainAreGiven(): void
    {
        $definition = $this->lookupDomain([
            'publicIds' => [['type' => 'Registrar ID', 'identifier' => '1']],
            'port43' => 'whois.example.com',
        ]);

        self::assertInstanceOf(DomainDefinition::class, $definition);
        self::assertSame('whois.example.com', $definition->getPort43()?->getPlainData());
        self::assertSame(
            '[{"type":"Registrar ID","identifier":"1"}]',
            json_encode($definition->getPublicIds())
        );
    }

    public function testReverseDnsDomainIsServedByTheRegistryOfItsNetwork(): void
    {
        $definition = $this->lookupFile(
            '8.8.8.in-addr.arpa',
            'https://rdap.arin.net/registry/domain/8.8.8.in-addr.arpa',
            'rdap/arin-domain-8.8.8.in-addr.arpa.json'
        );

        self::assertSame('8.8.8.in-addr.arpa.', $definition->getHandle()?->getPlainData());
    }

    #[DataProvider('provideReverseDomains')]
    public function testServerOfAReverseDnsDomain(string $domain, string $url): void
    {
        $http = (new FixtureHttpClient())->withBootstrapFiles();

        self::assertSame(
            $url . $domain,
            (new Client($http, new Psr17Factory()))->getProtocol(Client::DOMAIN)->getFindURL($domain)
        );
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function provideReverseDomains(): iterable
    {
        yield 'IPv4' => ['6.0.193.in-addr.arpa', 'https://rdap.db.ripe.net/domain/'];
        yield 'IPv6' => ['8.e.2.0.c.7.6.0.1.0.0.2.ip6.arpa', 'https://rdap.db.ripe.net/domain/'];
    }

    private function lookupFile(string $target, string $url, string $file): RdapResponseDefinitionInterface
    {
        return $this->lookup($target, (new FixtureHttpClient())->withBootstrapFiles()->withFile($url, $file));
    }

    /**
     * @param array<string, mixed> $response
     */
    private function lookupDomain(array $response): RdapResponseDefinitionInterface
    {
        return $this->lookup('example.com', (new FixtureHttpClient())->withBootstrapFiles()->withBody(
            'https://rdap.verisign.com/com/v1/domain/example.com',
            json_encode(['objectClassName' => 'domain', ...$response], JSON_THROW_ON_ERROR),
        ));
    }

    private function lookup(string $target, FixtureHttpClient $http): RdapResponseDefinitionInterface
    {
        $request = (new Client($http, new Psr17Factory()))->request($target);
        self::assertNotNull($request);

        return $request->getResponse()->getDefinition();
    }
}
