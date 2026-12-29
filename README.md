# RDAP Client

RDAP Client For PHP (Formerly Whois via http protocol)

## Requirements

- php `8.4` or later
- `ext-json`
- `ext-intl` is optional: without it, `symfony/polyfill-intl-idn` converts internationalized domain names
- a [PSR-18](https://www.php-fig.org/psr/psr-18/) HTTP client and a [PSR-17](https://www.php-fig.org/psr/psr-17/) request factory, such as `symfony/http-client` or `guzzlehttp/guzzle` (see [HTTP client and cache](#http-client-and-cache))

## Installation

```shell
composer require arrayaccess/rdap-client symfony/http-client nyholm/psr7
```

The last two are the HTTP client and its request factory: replace them with those your application already has.

Coming from 1.x? See the [upgrade guide](UPGRADE.md).

## Usage

### Looking up a target

```php
use ArrayAccess\RdapClient\Client;
use Symfony\Component\HttpClient\Psr18Client;

// any PSR-18 client, see "HTTP client and cache" below
$client = new Client(new Psr18Client());

// the type of the target is guessed
$request = $client->request('example.com');

// or given by the method
$request = $client->domain('example.com');
$request = $client->ipv4('192.0.47.59');
$request = $client->ipv6('2001:67c:2e8::/48');
$request = $client->asn('AS15169'); // or 15169
$request = $client->nameserver('ns1.google.com');
```

`request()` takes a name for a nameserver when its first or second label is `ns`, followed or not by digits, as in `ns1.google.com` or `a.ns.example.com`. Use `domain()` or `nameserver()` to decide yourself.

A reverse DNS domain, such as `8.8.8.in-addr.arpa`, is looked up at the registry of its IP network.

A target is a bare IP address, IP network, AS number or domain name. Input holding a port or a URL needs its host extracted first, for instance with `Wikimedia\IPUtils::splitHostAndPort()`, which also reads `[2001:db8::1]:443`, or with `parse_url()`:

```php
[$host] = \Wikimedia\IPUtils::splitHostAndPort('example.com:443') ?: ['example.com:443'];
$request = $client->request($host); // example.com
```

### Reading a response

The request is sent by `getResponse()`, and `getDefinition()` gives the members of the response. Each getter returns `null` when the server did not send the member, and `getPlainData()` turns the data into plain PHP values: scalars and arrays, and a `stdClass` for the parameters of a vCard property. Each definition has its class, such as `DomainDefinition`:

```php
use ArrayAccess\RdapClient\Response\Definitions\DomainDefinition;

$response = $client->domain('example.com')->getResponse();
$definition = $response->getDefinition();

$definition->getHandle()?->getPlainData(); // 2336799_DOMAIN_COM-VRSN
$definition->getStatus()?->getPlainData(); // ['client delete prohibited', …]

foreach ($definition->getEvents()?->getValues() ?? [] as $event) {
    echo $event->getAction()?->getPlainData(), ': ', $event->getDate()?->getPlainData(), PHP_EOL;
    // registration: 1995-08-14T04:00:00.000Z
}

foreach ($definition->getLinks()?->getLinks() ?? [] as $link) {
    echo $link->getRel()?->getPlainData(), ': ', $link->getHref()?->getPlainData(), PHP_EOL;
}

// the registrar, the contacts…, with their roles and their vCard (RFC 7095)
foreach ($definition->getEntities()?->getEntities() ?? [] as $entity) {
    echo implode(', ', $entity->getRoles()?->getPlainData() ?? []), ': '; // registrar
    echo $entity->getVcardArray()?->getText('fn'), PHP_EOL; // RESERVED-Internet Assigned Numbers Authority
}

// some members belong to one type of object
if ($definition instanceof DomainDefinition) {
    $definition->getNameservers()?->getPlainData();
    $definition->getSecureDNS()?->getPlainData();
}
```

| Definition         | Getters of its own                                                                                                                    |
|--------------------|---------------------------------------------------------------------------------------------------------------------------------------|
| `DomainDefinition` | `getLdhName()`, `getUnicodeName()`, `getNameservers()`, `getSecureDNS()`, `getPublicIds()`, `getVariants()`, `getNetwork()`, `getPort43()` |
| `IpDefinition`     | `getStartAddress()`, `getEndAddress()`, `getIpVersion()`, `getType()`, `getCountry()`, `getParentHandle()`, `getPort43()`             |
| `AsnDefinition`    | `getStartAutnum()`, `getEndAutnum()`, `getType()`, `getCountry()`, `getPort43()`                                                      |
| `NsDefinition`     | `getLdhName()`, `getUnicodeName()`, `getIpAddresses()`, `getPort43()`                                                                 |

The members of an extension, such as `cidr0_cidrs`, are in `getRdapConformanceData()`:

```php
$definition = $client->ipv4('193.0.6.139')->getResponse()->getDefinition();
$definition->getRdapConformanceData()?->getPlainData()['cidr0_cidrs'] ?? null;
// [['v4prefix' => '193.0.0.0', 'length' => 21]]
```

`getRegistrantOrganization()` names the organization that holds the object, and `getSelfURL()` gives the URL of the object at the server that answered, for instance once the HTTP client has followed a redirection from one registry to another:

```php
$definition = $client->ipv4('129.175.0.0/16')->getResponse()->getDefinition();
$definition->getRegistrantOrganization(); // UNIVERSITE PARIS-SACLAY
$definition->getSelfURL(); // https://rdap.db.ripe.net/ip/129.175.0.0/16, though the IANA lists ARIN
```

Both return `null` when the server does not tell: many networks assigned by a provider name no organization.

A definition can be encoded to JSON, with its dates in UTC. `$response->getResponseJson()` gives the response as the server sent it, members the library does not know included.

### Asking another server

The registry of a domain often links to the server of the registrar, which holds more data:

```php
$definition = $client->domain('google.com')->getResponse()->getDefinition();
$related = $definition->getRelatedRequest();
$response = $related?->getResponse();
```

`withRdapSearchURL()` sends the request to a URL of your choice, whose path must match the type of the target, here `/domain/`:

```php
$response = $client->domain('google.com')
    ->withRdapSearchURL('https://rdap.markmonitor.com/rdap/domain/GOOGLE.COM')
    ->getResponse();
```

### HTTP client and cache

The client sends every request, for the IANA bootstrap files and for the RDAP queries, through the [PSR-18](https://www.php-fig.org/psr/psr-18/) HTTP client it is given, so timeouts, proxies, retries, redirects and logging follow your application's configuration. It also needs a [PSR-17](https://www.php-fig.org/psr/psr-17/) request factory, unless the HTTP client is one.

An optional [PSR-16](https://www.php-fig.org/psr/psr-16/) cache stores the bootstrap files for one hour, or for the number of seconds, up to 7 days, given to `AbstractRdapService::setCacheExpirations()` before the first request. Without it, each protocol of a client fetches its bootstrap file once.

```php
use ArrayAccess\RdapClient\Client;
use Symfony\Component\Cache\Adapter\FilesystemAdapter;
use Symfony\Component\Cache\Psr16Cache;
use Symfony\Component\HttpClient\HttpClient;
use Symfony\Component\HttpClient\Psr18Client;

// Psr18Client is also a request factory, so the second argument can be omitted
$httpClient = new Psr18Client(HttpClient::create(['timeout' => 5]));
$cache = new Psr16Cache(new FilesystemAdapter());
$client = new Client($httpClient, null, $cache);

// Guzzle, with its PSR-17 factory
$client = new Client(new \GuzzleHttp\Client(['timeout' => 5]), new \GuzzleHttp\Psr7\HttpFactory());

// whatever PSR-18 client is installed, found by php-http/discovery, which you require yourself
$client = new Client(new \Http\Discovery\Psr18Client());
```

### Errors

A server that answers with an error, or that can not be reached, throws a `RdapRemoteRequestException`. When the answer is an RDAP error response (RFC 9083 section 6), such as a 404 for an object the registry does not hold, the exception is a `RdapResponseException`, which extends it and gives the decoded payload through `getResponse()`.

Both exceptions give the HTTP status through `getStatusCode()`, 0 when the server could not be reached, and the PSR-7 response through `getHttpResponse()`. A `Retry-After` header, sent with a 429 or a 503, is read by `getRetryAt()`, the moment it points to, and `getRetryAfter()`, the seconds left before that moment. A failed request is sent again by the next call to `getResponse()`:

```php
use ArrayAccess\RdapClient\Exceptions\RdapRemoteRequestException;

try {
    $response = $request->getResponse();
} catch (RdapRemoteRequestException $exception) {
    $retryAfter = $exception->getRetryAfter();
    if ($retryAfter === null) {
        throw $exception;
    }
    sleep($retryAfter);
    $response = $request->getResponse();
}
```

The other exceptions tell what is wrong before or after the request. They all implement `RdapExceptionInterface`, as the two above, so one `catch` is enough when a failed lookup must not stop your application:

| Exception                     | Thrown by                               | When                                                          |
|-------------------------------|-----------------------------------------|---------------------------------------------------------------|
| `EmptyArgumentException`      | any method that takes a target          | the target is empty                                           |
| `InvalidTargetException`      | `request()`, `getResponse()`            | the type of the target can not be guessed, or it is not valid |
| `RdapServerNotFoundException` | `getResponse()`                         | the IANA lists no RDAP server for the target                  |
| `InvalidDataTypeException`    | `getResponse()`, then `getDefinition()` | the answer is not RDAP JSON, or a member is not of its type   |

### Logging

The client accepts a [PSR-3](https://www.php-fig.org/psr/psr-3/) logger, in its constructor or through `setLogger()`. The logger gets a warning when a network is off its prefix boundary, such as `194.167.137.5/16`: registries reject it, so it is looked up from its boundary, `194.167.0.0/16`, which the request's `getTarget()` also returns. Writing the messages to a file is the logger's job, for instance with Monolog:

```php
use ArrayAccess\RdapClient\Client;
use Monolog\Handler\StreamHandler;
use Monolog\Logger;
use Monolog\Processor\PsrLogMessageProcessor;

// the processor puts the values in the messages
$logger = new Logger('rdap', [new StreamHandler('/path/to/rdap.log')], [new PsrLogMessageProcessor()]);
$client = new Client($httpClient, logger: $logger);
// or, on a client created elsewhere: $client->setLogger($logger);

$request = $client->request('194.167.137.5/16');
$request->getTarget(); // 194.167.0.0/16, and the log holds a warning
```

## References

### IETF RDAP Reference

- Registration Data Access Protocol (RDAP) Object Tagging **[#RFC8521](https://datatracker.ietf.org/doc/html/rfc8521)**
- Security Services for the Registration Data Access Protocol (RDAP) **[#RFC7481](https://datatracker.ietf.org/doc/html/rfc7481)**
- Registration Data Access Protocol (RDAP) Query Format **[#RFC9082](https://datatracker.ietf.org/doc/html/rfc9082)**
- JSON Responses for the Registration Data Access Protocol (RDAP) **[#RFC9083](https://datatracker.ietf.org/doc/html/rfc9083)**
- Finding the Authoritative Registration Data (RDAP) Service **[#RFC9224](https://datatracker.ietf.org/doc/html/rfc9224)**

Schema Inventory & Analysis of WHOIS object

- Inventory and Analysis of WHOIS Registration Objects **[#RFC7485](https://datatracker.ietf.org/doc/html/rfc7485)**

### IANA RDAP Data

The IANA publishes the bootstrap files at <https://data.iana.org/rdap/>:

- Bootstrap Service Registry for AS Number Space **[#RFC9224](https://datatracker.ietf.org/doc/html/rfc9224)** [https://www.iana.org/assignments/rdap-asn/rdap-asn.xhtml](https://www.iana.org/assignments/rdap-asn/rdap-asn.xhtml)
- Bootstrap Service Registry for Domain Name Space **[#RFC9224](https://datatracker.ietf.org/doc/html/rfc9224)** [https://www.iana.org/assignments/rdap-dns/rdap-dns.xhtml](https://www.iana.org/assignments/rdap-dns/rdap-dns.xhtml)
- Bootstrap Service Registry for IPv4 Address Space **[#RFC9224](https://datatracker.ietf.org/doc/html/rfc9224)** [https://www.iana.org/assignments/rdap-ipv4/rdap-ipv4.xhtml](https://www.iana.org/assignments/rdap-ipv4/rdap-ipv4.xhtml)
- Bootstrap Service Registry for IPv6 Address Space **[#RFC9224](https://datatracker.ietf.org/doc/html/rfc9224)** [https://www.iana.org/assignments/rdap-ipv6/rdap-ipv6.xhtml](https://www.iana.org/assignments/rdap-ipv6/rdap-ipv6.xhtml)
- Bootstrap Service Registry for Provider Object Tags **[#RFC8521](https://datatracker.ietf.org/doc/html/rfc8521)** [https://www.iana.org/assignments/rdap-object-tags/rdap-object-tags.xhtml](https://www.iana.org/assignments/rdap-object-tags/rdap-object-tags.xhtml)
- Recovered IPv4 Pool [https://www.iana.org/assignments/ipv4-recovered-address-space/ipv4-recovered-address-space.xhtml](https://www.iana.org/assignments/ipv4-recovered-address-space/ipv4-recovered-address-space.xhtml)

For list of predefined recovered IPv4 addresses: **[recovered-ipv4.php](resources/recovered-ipv4.php)**, generated from the IANA registry by `composer update:recovered-ipv4`

## WHOIS data collection

Refer to: _(gist)_ [WHOIS List](https://gist.github.com/ArrayIterator/1a8df2b5c59f50990661f11c050c7c2a) to get the list of whois servers / ip range / sTLD etc.

**Caution!** the gist contains huge data.

## License

[GPL-3.0-or-later](LICENSE)
