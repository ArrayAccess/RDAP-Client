<?php

declare(strict_types=1);

namespace ArrayAccess\RdapClient\Tests\Integration;

use ArrayAccess\RdapClient\Client;
use ArrayAccess\RdapClient\Exceptions\InvalidDataTypeException;
use ArrayAccess\RdapClient\Exceptions\InvalidTargetException;
use ArrayAccess\RdapClient\Exceptions\MismatchProtocolBehaviorException;
use ArrayAccess\RdapClient\Exceptions\RdapRemoteRequestException;
use ArrayAccess\RdapClient\Exceptions\RdapResponseException;
use ArrayAccess\RdapClient\Interfaces\RdapResponseInterface;
use ArrayAccess\RdapClient\Response\AsnResponse;
use ArrayAccess\RdapClient\Response\Data\Definitions\PublicIdsDefinitions;
use ArrayAccess\RdapClient\Response\Data\EventDate;
use ArrayAccess\RdapClient\Response\Definitions\AsnDefinition;
use ArrayAccess\RdapClient\Response\Definitions\DomainDefinition;
use ArrayAccess\RdapClient\Response\DomainResponse;
use ArrayAccess\RdapClient\Response\Ipv4Response;
use ArrayAccess\RdapClient\Response\Ipv6Response;
use ArrayAccess\RdapClient\Services\AbstractRdapService;
use ArrayAccess\RdapClient\Tests\Double\ArrayCache;
use ArrayAccess\RdapClient\Tests\Double\FixtureHttpClient;
use Nyholm\Psr7\Factory\Psr17Factory;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Psr\Http\Client\ClientExceptionInterface;

#[CoversClass(Client::class)]
final class ClientTest extends TestCase
{
    private FixtureHttpClient $http;

    protected function setUp(): void
    {
        $this->http = (new FixtureHttpClient())->withBootstrapFiles();
    }

    public function testIpv4Lookup(): void
    {
        $this->http->withFile('https://rdap.db.ripe.net/ip/193.0.6.139', 'rdap/ripe-ip-193.0.6.139.json');

        $response = $this->lookup('193.0.6.139');

        self::assertInstanceOf(Ipv4Response::class, $response);
        $definition = $response->getDefinition();
        self::assertSame('193.0.0.0 - 193.0.7.255', $definition->getHandle()?->getPlainData());
        self::assertSame('RIPE-NCC', $definition->getName()?->getPlainData());
        self::assertSame('193.0.0.0', $definition->getStartAddress()?->getPlainData());
        self::assertSame('193.0.7.255', $definition->getEndAddress()?->getPlainData());
        self::assertSame('ASSIGNED PA', $definition->getType()?->getPlainData());
        self::assertSame('NL', $definition->getCountry()?->getPlainData());
        self::assertSame('193.0.0.0 - 193.0.23.255', $definition->getParentHandle()?->getPlainData());
        self::assertCount(1, $definition->getRemarks()?->getValues() ?? []);
        self::assertFalse($definition->isError());
        self::assertSame(
            ['https://data.iana.org/rdap/ipv4.json', 'https://rdap.db.ripe.net/ip/193.0.6.139'],
            $this->http->getRequestedUrls(),
        );
    }

    public function testIpv6PrefixLookup(): void
    {
        $this->http->withFile('https://rdap.db.ripe.net/ip/2001:67c:2e8::/48', 'rdap/ripe-ip-2001-67c-2e8--48.json');

        $response = $this->lookup('2001:67c:2e8::/48');

        self::assertInstanceOf(Ipv6Response::class, $response);
        self::assertSame('2001:67c:2e8::/48', $response->getDefinition()->getHandle()?->getPlainData());
        self::assertSame('RIPE-NCC-NET', $response->getDefinition()->getName()?->getPlainData());
    }

    public function testPrefixOffItsBoundaryIsLookedUpFromItsBoundary(): void
    {
        $this->http->withFile('https://rdap.db.ripe.net/ip/2001:67c:2e8::/48', 'rdap/ripe-ip-2001-67c-2e8--48.json');

        $request = new Client($this->http, new Psr17Factory())->ipv6('2001:67c:2e8:1::5/48');

        self::assertSame('2001:67c:2e8::/48', $request->getTarget());
        self::assertSame('RIPE-NCC-NET', $request->getResponse()->getDefinition()->getName()?->getPlainData());
    }

    public function testInvalidTargetFailsBeforeAnyRdapRequest(): void
    {
        $request = new Client($this->http, new Psr17Factory())->ipv4('999.1.1.1');

        try {
            $request->getResponse();
            self::fail('An invalid target must throw');
        } catch (InvalidTargetException $exception) {
            self::assertSame('Target 999.1.1.1 is not valid', $exception->getMessage());
            self::assertSame(['https://data.iana.org/rdap/ipv4.json'], $this->http->getRequestedUrls());
        }
    }

    public function testAsnLookup(): void
    {
        $this->http->withFile('https://rdap.db.ripe.net/autnum/3333', 'rdap/ripe-autnum-3333.json');

        $response = $this->lookup('AS3333');

        self::assertInstanceOf(AsnResponse::class, $response);
        self::assertSame('AS3333', $response->getDefinition()->getHandle()?->getPlainData());
        self::assertSame('RIPE-NCC-AS', $response->getDefinition()->getName()?->getPlainData());
    }

    public function testAsNumberGivenAsStringIsRead(): void
    {
        $this->withAutnum('"3333"');

        $definition = $this->lookup('AS3333')->getDefinition();

        self::assertInstanceOf(AsnDefinition::class, $definition);
        self::assertSame(3333, $definition->getStartAutnum()?->getPlainData());
    }

    public function testAsNumberThatIsNotAnIntegerFails(): void
    {
        $this->withAutnum('3333.5');

        $this->expectException(InvalidDataTypeException::class);

        $this->lookup('AS3333')->getDefinition();
    }

    public function testDomainLookup(): void
    {
        $this->http->withFile(
            'https://rdap.verisign.com/com/v1/domain/example.com',
            'rdap/verisign-domain-example.com.json',
        );

        $response = $this->lookup('example.com');

        self::assertInstanceOf(DomainResponse::class, $response);
        self::assertSame('2336799_DOMAIN_COM-VRSN', $response->getDefinition()->getHandle()?->getPlainData());
        self::assertSame('domain', $response->getDefinition()->getObjectClassName()?->getPlainData());
        self::assertStringContainsString('["tel",{"type":"voice"},"uri",""]', (string) $response->getDefinition());
    }

    public function testRdapErrorResponseKeepsItsCode(): void
    {
        $this->http->withFile('https://rdap.db.ripe.net/autnum/2136', 'rdap/ripe-autnum-2136-not-found.json', 404);

        try {
            $this->lookup('AS2136');
            self::fail('An RDAP error response must throw');
        } catch (RdapResponseException $exception) {
            self::assertSame(404, $exception->getCode());
            self::assertSame('Not Found - Requested object not found', $exception->getMessage());
            self::assertSame(404, $exception->getResponse()['errorCode'] ?? null);
            self::assertSame(404, $exception->getStatusCode());
            self::assertNull($exception->getRetryAfter());
        }
    }

    public function testTooManyRequestsKeepsItsCodeAndRetryAfter(): void
    {
        $this->http->withFile(
            'https://rdap.db.ripe.net/ip/193.0.6.139',
            'rdap/too-many-requests.json',
            429,
            ['Retry-After' => '120'],
        );

        try {
            $this->lookup('193.0.6.139');
            self::fail('A 429 response must throw');
        } catch (RdapResponseException $exception) {
            self::assertSame(429, $exception->getCode());
            self::assertSame(
                'Error in processing request - Server is busy now, please try again later. Too Many Requests',
                $exception->getMessage(),
            );
            self::assertSame(429, $exception->getStatusCode());
            self::assertGreaterThanOrEqual(119, $exception->getRetryAfter());
            self::assertLessThanOrEqual(120, $exception->getRetryAfter());
        }
    }

    public function testErrorResponseThatIsNotRdapKeepsItsStatus(): void
    {
        $url = 'https://rdap.db.ripe.net/ip/193.0.6.139';
        $this->http->withBody($url, '<html><body>Internal error</body></html>', 500);

        try {
            $this->lookup('193.0.6.139');
            self::fail('A 500 response must throw');
        } catch (RdapRemoteRequestException $exception) {
            self::assertNotInstanceOf(RdapResponseException::class, $exception);
            self::assertSame(500, $exception->getCode());
            self::assertSame(500, $exception->getStatusCode());
            self::assertSame(sprintf('%s answered 500 Internal Server Error', $url), $exception->getMessage());
        }
    }

    public function testEmptyErrorResponseKeepsItsStatus(): void
    {
        $url = 'https://rdap.verisign.com/com/v1/domain/not-registered.com';
        $this->http->withBody($url, '', 404);

        $this->expectException(RdapRemoteRequestException::class);
        $this->expectExceptionCode(404);
        $this->expectExceptionMessageIs(sprintf('%s answered 404 Not Found', $url));

        $this->lookup('not-registered.com');
    }

    public function testEmptySuccessfulResponseFails(): void
    {
        $url = 'https://rdap.verisign.com/com/v1/domain/example.com';
        $this->http->withBody($url, '');

        $this->expectException(RdapRemoteRequestException::class);
        $this->expectExceptionCode(200);
        $this->expectExceptionMessageIs(sprintf('Could not get RDAP response from %s', $url));

        $this->lookup('example.com');
    }

    public function testRedirectionTheHttpClientDidNotFollowFails(): void
    {
        $url = 'https://rdap.arin.net/registry/ip/137.59.0.1';
        $this->http->withBody($url, '', 303, ['Location' => 'https://rdap.apnic.net/ip/137.59.0.1']);

        $this->expectException(RdapRemoteRequestException::class);
        $this->expectExceptionCode(303);
        $this->expectExceptionMessageIs(
            sprintf('%s answered 303 See Other, a redirection the HTTP client did not follow', $url),
        );

        $this->lookup('137.59.0.1');
    }

    public function testBootstrapFileErrorKeepsItsStatus(): void
    {
        $url = 'https://data.iana.org/rdap/ipv4.json';
        $this->http->withBody($url, '<html><body>Service Unavailable</body></html>', 503, ['Retry-After' => '60']);

        try {
            $this->lookup('193.0.6.139');
            self::fail('A 503 bootstrap file must throw');
        } catch (RdapRemoteRequestException $exception) {
            self::assertSame(503, $exception->getStatusCode());
            self::assertSame(sprintf('%s answered 503 Service Unavailable', $url), $exception->getMessage());
            self::assertNotNull($exception->getRetryAfter());
        }
    }

    public function testUnreachableServerHasNoStatus(): void
    {
        $url = 'https://rdap.db.ripe.net/ip/193.0.6.139';
        $this->http->withNetworkError($url, 'Could not resolve host: rdap.db.ripe.net');

        try {
            $this->lookup('193.0.6.139');
            self::fail('An unreachable server must throw');
        } catch (RdapRemoteRequestException $exception) {
            self::assertSame('Could not resolve host: rdap.db.ripe.net', $exception->getMessage());
            self::assertSame(0, $exception->getStatusCode());
            self::assertNull($exception->getHttpResponse());
            self::assertInstanceOf(ClientExceptionInterface::class, $exception->getPrevious());
        }
    }

    public function testFailedRequestIsSentAgain(): void
    {
        $url = 'https://rdap.db.ripe.net/ip/193.0.6.139';
        $this->http->withFile($url, 'rdap/too-many-requests.json', 429);
        $request = new Client($this->http, new Psr17Factory())->request('193.0.6.139');

        try {
            $request->getResponse();
            self::fail('A 429 response must throw');
        } catch (RdapResponseException) {
            self::assertSame(429, $request->getErrorCode());
        }

        $this->http->withFile($url, 'rdap/ripe-ip-193.0.6.139.json');

        self::assertInstanceOf(Ipv4Response::class, $request->getResponse());
        self::assertSame(0, $request->getErrorCode());
        self::assertNull($request->getErrorMessage());
        self::assertSame(['https://data.iana.org/rdap/ipv4.json', $url, $url], $this->http->getRequestedUrls());
    }

    public function testBootstrapFileIsReadFromTheCache(): void
    {
        $cache = new ArrayCache();
        $this->http->withFile('https://rdap.db.ripe.net/ip/193.0.6.139', 'rdap/ripe-ip-193.0.6.139.json');
        $this->lookup('193.0.6.139', $cache);

        $http = (new FixtureHttpClient())
            ->withFile('https://rdap.db.ripe.net/ip/193.0.6.139', 'rdap/ripe-ip-193.0.6.139.json');
        $client = new Client($http, new Psr17Factory(), $cache);
        $client->request('193.0.6.139')->getResponse();

        self::assertSame(['https://rdap.db.ripe.net/ip/193.0.6.139'], $http->getRequestedUrls());
    }

    public function testBootstrapFileIsCachedForTheChosenTime(): void
    {
        $default = AbstractRdapService::cacheExpirations();
        $cache = new ArrayCache();
        $this->http->withFile('https://rdap.db.ripe.net/ip/193.0.6.139', 'rdap/ripe-ip-193.0.6.139.json');

        try {
            AbstractRdapService::setCacheExpirations(86400);
            $this->lookup('193.0.6.139', $cache);
        } finally {
            AbstractRdapService::setCacheExpirations($default);
        }

        self::assertSame(
            ['rdap-client.bootstrap.' . md5('https://data.iana.org/rdap/ipv4.json') => 86400],
            $cache->getTtls(),
        );
    }

    public function testInvalidCachedBootstrapFileIsFetchedAgain(): void
    {
        $cache = new ArrayCache();
        $cache->set('rdap-client.bootstrap.' . md5('https://data.iana.org/rdap/ipv4.json'), '{}');
        $this->http->withFile('https://rdap.db.ripe.net/ip/193.0.6.139', 'rdap/ripe-ip-193.0.6.139.json');

        $this->lookup('193.0.6.139', $cache);

        self::assertSame(
            ['https://data.iana.org/rdap/ipv4.json', 'https://rdap.db.ripe.net/ip/193.0.6.139'],
            $this->http->getRequestedUrls(),
        );
    }

    #[DataProvider('provideRecordedResponses')]
    public function testEveryMemberOfTheResponseIsRestored(string $target, string $url, string $fixture): void
    {
        $this->http->withFile($url, $fixture);
        $body = file_get_contents(__DIR__ . '/../Fixtures/' . $fixture);
        self::assertIsString($body);
        $expected = json_decode($body, true);
        self::assertIsArray($expected);
        array_walk_recursive($expected, static function (mixed &$value, int|string $key): void {
            if ($key === 'eventDate' && is_string($value)) {
                $value = new EventDate($value)->getPlainData();
            }
        });

        $definition = $this->lookup($target)->getDefinition();

        self::assertEquals($expected, json_decode((string) $definition, true));
    }

    /**
     * @return iterable<string, array{string, string, string}>
     */
    public static function provideRecordedResponses(): iterable
    {
        yield 'IPv4 address' => [
            '193.0.6.139',
            'https://rdap.db.ripe.net/ip/193.0.6.139',
            'rdap/ripe-ip-193.0.6.139.json',
        ];

        yield 'IPv6 network' => [
            '2001:67c:2e8::/48',
            'https://rdap.db.ripe.net/ip/2001:67c:2e8::/48',
            'rdap/ripe-ip-2001-67c-2e8--48.json',
        ];

        yield 'AS number' => [
            'AS3333',
            'https://rdap.db.ripe.net/autnum/3333',
            'rdap/ripe-autnum-3333.json',
        ];

        yield 'domain' => [
            'example.com',
            'https://rdap.verisign.com/com/v1/domain/example.com',
            'rdap/verisign-domain-example.com.json',
        ];

        yield 'internationalized domain' => [
            'xn--mnchen-3ya.org',
            'https://rdap.publicinterestregistry.org/rdap/domain/xn--mnchen-3ya.org',
            'rdap/pir-domain-xn--mnchen-3ya.org.json',
        ];

        yield 'reverse DNS domain' => [
            '8.8.8.in-addr.arpa',
            'https://rdap.arin.net/registry/domain/8.8.8.in-addr.arpa',
            'rdap/arin-domain-8.8.8.in-addr.arpa.json',
        ];
    }

    public function testVariantsAreRead(): void
    {
        $response = [
            'objectClassName' => 'domain',
            'unicodeName' => 'fóo.example',
            'variants' => [
                [
                    'relation' => ['registered', 'conjoined'],
                    'variantNames' => [['ldhName' => 'xn--fo-cka.example', 'unicodeName' => 'fõo.example']],
                ],
                [
                    'relation' => ['unregistered'],
                    'idnTable' => '.EXAMPLE Swedish',
                    'variantNames' => [['ldhName' => 'xn--fo-8ja.example', 'unicodeName' => 'fôo.example']],
                ],
            ],
        ];
        $this->withDomain($response);

        $definition = $this->lookup('example.com')->getDefinition();

        self::assertInstanceOf(DomainDefinition::class, $definition);
        self::assertSame('fóo.example', $definition->getUnicodeName()?->getPlainData());
        self::assertCount(2, $definition->getVariants()?->getValues() ?? []);
        self::assertEquals($response, json_decode((string) $definition, true));
    }

    public function testRootMembersRepeatedInNestedObjectAreAccepted(): void
    {
        $network = [
            'objectClassName' => 'ip network',
            'rdapConformance' => ['rdap_level_0'],
            'notices' => [['title' => 'Terms and Conditions']],
        ];
        $response = [
            'objectClassName' => 'domain',
            'entities' => [['objectClassName' => 'entity', 'networks' => [$network]]],
        ];
        $this->withDomain($response);

        self::assertEquals($response, json_decode((string) $this->lookup('example.com')->getDefinition(), true));
    }

    public function testNullMemberIsTakenAsMissing(): void
    {
        $this->withDomain([
            'port43' => null,
            'secureDNS' => ['delegationSigned' => true, 'dsData' => [['keyTag' => 2371, 'events' => null]]],
        ]);

        self::assertEquals(
            ['objectClassName' => 'domain', 'secureDNS' => ['delegationSigned' => true, 'dsData' => [['keyTag' => 2371]]]],
            json_decode((string) $this->lookup('example.com')->getDefinition(), true),
        );
    }

    public function testExtensionOfNestedObjectStaysInIt(): void
    {
        $response = [
            'objectClassName' => 'domain',
            'entities' => [['objectClassName' => 'entity', 'cidr0_cidrs' => [['v4prefix' => '192.0.2.0', 'length' => 24]]]],
            'rdapConformance' => ['rdap_level_0', 'cidr0'],
        ];
        $this->withDomain($response);

        self::assertEquals($response, json_decode((string) $this->lookup('example.com')->getDefinition(), true));
    }

    public function testLinksAreRead(): void
    {
        $this->http->withFile(
            'https://rdap.verisign.com/com/v1/domain/example.com',
            'rdap/verisign-domain-example.com.json',
        );

        $links = $this->lookup('example.com')->getDefinition()->getLinks()?->getLinks() ?? [];

        self::assertCount(1, $links);
        self::assertSame('self', $links[0]->getRel()?->getPlainData());
        self::assertSame('https://rdap.verisign.com/com/v1/domain/example.com', $links[0]->getHref()?->getPlainData());
    }

    /**
     * @param list<array<string, mixed>> $entities
     */
    #[DataProvider('provideRegistrants')]
    public function testRegistrantOrganization(array $entities, ?string $expected): void
    {
        $this->withDomain(['entities' => $entities]);

        self::assertSame($expected, $this->lookup('example.com')->getDefinition()->getRegistrantOrganization());
    }

    /**
     * @return iterable<string, array{list<array<string, mixed>>, string|null}>
     */
    public static function provideRegistrants(): iterable
    {
        $entity = static fn(string $role, array $properties): array => [
            'objectClassName' => 'entity',
            'roles' => [$role],
            'vcardArray' => ['vcard', array_map(
                static fn(string $name, string|array $value): array => [$name, [], 'text', $value],
                array_keys($properties),
                $properties,
            )],
        ];
        $maintainer = $entity('registrant', ['fn' => 'EXAMPLE-MNT', 'kind' => 'individual', 'org' => 'ORG-EX1-RIPE']);

        yield 'organization' => [[$entity('registrant', ['fn' => 'Example', 'kind' => 'org'])], 'Example'];
        yield 'organization listed after a maintainer' => [
            [$maintainer, $entity('registrant', ['fn' => 'Example', 'kind' => 'org'])],
            'Example',
        ];
        yield 'maintainer of the RIPE NCC only' => [[$maintainer], null];
        yield 'vCard without a kind' => [[$entity('registrant', ['fn' => '', 'org' => 'Example'])], 'Example'];
        yield 'organization given in parts' => [[$entity('registrant', ['org' => ['Example', 'Unit']])], null];
        yield 'empty name' => [[$entity('registrant', ['fn' => ' ', 'kind' => 'org'])], null];
        yield 'other role' => [[$entity('registrar', ['fn' => 'Example', 'kind' => 'org'])], null];
        yield 'no vCard' => [[['objectClassName' => 'entity', 'roles' => ['registrant']]], null];
        yield 'no entity' => [[], null];
    }

    public function testRegistrantOrganizationOfRecordedNetwork(): void
    {
        $this->http->withFile('https://rdap.db.ripe.net/ip/193.0.6.139', 'rdap/ripe-ip-193.0.6.139.json');

        self::assertSame(
            'Reseaux IP Europeens Network Coordination Centre (RIPE NCC)',
            $this->lookup('193.0.6.139')->getDefinition()->getRegistrantOrganization(),
        );
    }

    public function testSelfUrlTellsWhichServerAnswered(): void
    {
        // the ARIN redirects to the RIPE NCC, and the HTTP client follows
        $this->http->withFile('https://rdap.arin.net/registry/ip/129.175.0.0/16', 'rdap/ripe-ip-193.0.6.139.json');

        self::assertSame(
            'https://rdap.db.ripe.net/ip/193.0.6.139',
            $this->lookup('129.175.0.0/16')->getDefinition()->getSelfURL(),
        );
    }

    public function testUrlWithoutSearchPathFails(): void
    {
        $request = new Client($this->http, new Psr17Factory())->request('example.com');

        $this->expectException(MismatchProtocolBehaviorException::class);

        $request->withRdapSearchURL('example.com');
    }

    public function testMissingSelfLinkGivesNoUrl(): void
    {
        $this->withDomain(['links' => [['rel' => 'related', 'href' => 'https://example.com/']]]);

        self::assertNull($this->lookup('example.com')->getDefinition()->getSelfURL());
    }

    public function testLinkLanguageGivenAsStringIsRead(): void
    {
        $this->withDomain(['links' => [['href' => 'https://example.com/', 'hreflang' => 'en']]]);

        self::assertSame(
            '{"objectClassName":"domain","links":[{"href":"https://example.com/","hreflang":["en"]}]}',
            (string) $this->lookup('example.com')->getDefinition(),
        );
    }

    public function testPublicIdentifiersAndWhoisServerOfDomainAreRead(): void
    {
        $response = [
            'objectClassName' => 'domain',
            'port43' => 'whois.example.com',
            'publicIds' => [['type' => 'ENS_Auth ID', 'identifier' => '1234567890']],
        ];
        $this->withDomain($response);

        self::assertEquals(
            $response,
            json_decode((string) $this->lookup('example.com')->getDefinition(), true),
        );
    }

    public function testEveryMemberOfSecureDnsIsRead(): void
    {
        $secureDns = [
            'zoneSigned' => true,
            'delegationSigned' => true,
            'maxSigLife' => 604800,
            'dsData' => [['keyTag' => 2371, 'algorithm' => 13, 'digestType' => 2, 'digest' => 'C988EC42']],
            'keyData' => [['flags' => 257, 'protocol' => 3, 'algorithm' => 13, 'publicKey' => 'mdsswUyr']],
        ];
        $this->withDomain(['secureDNS' => $secureDns]);

        self::assertSame(
            ['objectClassName' => 'domain', 'secureDNS' => $secureDns],
            json_decode((string) $this->lookup('example.com')->getDefinition(), true),
        );
    }

    /**
     * @param array<string, mixed> $response
     */
    #[DataProvider('provideMalformedResponses')]
    public function testMalformedResponseFails(array $response, string $message): void
    {
        $this->withDomain($response);

        $this->expectException(InvalidDataTypeException::class);
        $this->expectExceptionMessageIs($message);

        $this->lookup('example.com')->getDefinition();
    }

    /**
     * @return iterable<string, array{array<string, mixed>, string}>
     */
    public static function provideMalformedResponses(): iterable
    {
        yield 'language of a link' => [
            ['links' => [['href' => 'https://example.com/', 'hreflang' => 1]]],
            'Key value of "hreflang" must be as an array. Type of "int" given.',
        ];

        yield 'IP addresses' => [
            ['nameservers' => [['ipAddresses' => ['v4' => '192.0.2.1']]]],
            'Key value of "v4" must be as an array. Type of "string" given.',
        ];

        yield 'public identifier' => [
            ['publicIds' => ['IANA Registrar ID']],
            sprintf('Key value of "%s" must be as an array. Type of "string" given.', PublicIdsDefinitions::class),
        ];

        yield 'type of a vCard property' => [
            ['entities' => [['vcardArray' => ['vcard', [['fn', [], 1, 'Example']]]]]],
            'Argument must be as a string. Type of "int" given.',
        ];
    }

    private function withAutnum(string $number): void
    {
        $body = file_get_contents(__DIR__ . '/../Fixtures/rdap/ripe-autnum-3333.json');
        self::assertIsString($body);
        $this->http->withBody(
            'https://rdap.db.ripe.net/autnum/3333',
            str_replace('"startAutnum" : 3333', '"startAutnum" : ' . $number, $body),
        );
    }

    /**
     * @param array<string, mixed> $response
     */
    private function withDomain(array $response): void
    {
        $this->http->withBody(
            'https://rdap.verisign.com/com/v1/domain/example.com',
            json_encode(['objectClassName' => 'domain', ...$response], JSON_THROW_ON_ERROR),
        );
    }

    private function lookup(string $target, ?ArrayCache $cache = null): RdapResponseInterface
    {
        $request = new Client($this->http, new Psr17Factory(), $cache)->request($target);

        return $request->getResponse();
    }
}
