# RDAP CLIENT

RDAP Client For PHP (Formerly Whois via http protocol)

## Requirements

- php `8.4` or later
- `ext-json`
- `ext-intl` is optional: without it, `symfony/polyfill-intl-idn` converts internationalized domain names
- a [PSR-18](https://www.php-fig.org/psr/psr-18/) HTTP client and a [PSR-17](https://www.php-fig.org/psr/psr-17/) request factory, such as `symfony/http-client` or `guzzlehttp/guzzle` (see [HTTP client and cache](#http-client-and-cache))

### IETF RDAP Reference

- Registration Data Access Protocol (RDAP) Object Tagging **[#RFC8521](https://datatracker.ietf.org/doc/html/rfc8521)**
- Security Services for the Registration Data Access Protocol (RDAP) **[#RFC7481](https://datatracker.ietf.org/doc/html/rfc7481)**
- Registration Data Access Protocol (RDAP) Query Format **[#RFC9082](https://datatracker.ietf.org/doc/html/rfc9082)**
- JSON Responses for the Registration Data Access Protocol (RDAP) **[#RFC9083](https://datatracker.ietf.org/doc/html/rfc9083)**
- Finding the Authoritative Registration Data (RDAP) Service **[#RFC9224](https://datatracker.ietf.org/doc/html/rfc9224)**

Schema Inventory & Analysis of WHOIS object

- Inventory and Analysis of WHOIS Registration Objects **[#RFC7485](https://datatracker.ietf.org/doc/html/rfc7485)**

### IANA RDAP Data

Iana provide data about rdap

- HTTP : [https://data.iana.org/rdap/](https://data.iana.org/rdap/)

- Bootstrap Service Registry for AS Number Space **[#RFC9224](https://datatracker.ietf.org/doc/html/rfc9224)** [https://www.iana.org/assignments/rdap-asn/rdap-asn.xhtml](https://www.iana.org/assignments/rdap-asn/rdap-asn.xhtml)
- Bootstrap Service Registry for Domain Name Space **[#RFC9224](https://datatracker.ietf.org/doc/html/rfc9224)** [https://www.iana.org/assignments/rdap-dns/rdap-dns.xhtml](https://www.iana.org/assignments/rdap-dns/rdap-dns.xhtml)
- Bootstrap Service Registry for IPv4 Address Space **[#RFC9224](https://datatracker.ietf.org/doc/html/rfc9224)** [https://www.iana.org/assignments/rdap-ipv4/rdap-ipv4.xhtml](https://www.iana.org/assignments/rdap-ipv4/rdap-ipv4.xhtml)
- Bootstrap Service Registry for IPv6 Address Space **[#RFC9224](https://datatracker.ietf.org/doc/html/rfc9224)** [https://www.iana.org/assignments/rdap-ipv6/rdap-ipv6.xhtml](https://www.iana.org/assignments/rdap-ipv6/rdap-ipv6.xhtml)
- Bootstrap Service Registry for Provider Object Tags **[#RFC8521](https://datatracker.ietf.org/doc/html/rfc8521)** [https://www.iana.org/assignments/rdap-object-tags/rdap-object-tags.xhtml](https://www.iana.org/assignments/rdap-object-tags/rdap-object-tags.xhtml)
- Recovered IPv4 Pool **[#RFC8521](https://datatracker.ietf.org/doc/html/rfc8521)** [https://www.iana.org/assignments/ipv4-recovered-address-space/ipv4-recovered-address-space.xhtml](https://www.iana.org/assignments/ipv4-recovered-address-space/ipv4-recovered-address-space.xhtml)

For list of predefined recovered IPv4 addresses: **[recovered-ipv4.php](resources/recovered-ipv4.php)**, generated from the IANA registry by `composer update:recovered-ipv4`

### Example Usage


See [Client.php](src/Client.php) for more methods

A target is a bare IP address, IP network, AS number or domain name. Input holding a port or a URL needs its host extracted first, for instance with `Wikimedia\IPUtils::splitHostAndPort()`, which also reads `[2001:db8::1]:443`, or with `parse_url()`:

```php
[$host] = \Wikimedia\IPUtils::splitHostAndPort('example.com:443') ?: ['example.com:443'];
$request = $client->request($host); // example.com
```

```php
use ArrayAccess\RdapClient\Client;
use ArrayAccess\RdapClient\Interfaces\RdapRequestInterface;
use ArrayAccess\RdapClient\Protocols\AsnProtocol;
use ArrayAccess\RdapClient\Protocols\DomainProtocol;
use ArrayAccess\RdapClient\Protocols\IPv4Protocol;
use ArrayAccess\RdapClient\Protocols\IPv6Protocol;
use ArrayAccess\RdapClient\Protocols\NsProtocol;

$client = new Client($httpClient); // any PSR-18 client, see "HTTP client and cache" below
/**
 * @var RdapRequestInterface<string, DomainProtocol> $request
 */
$domainName = 'example.com';
$request = $client->request($domainName);

/**
 * @var RdapRequestInterface<string, IPv4Protocol> $request
 */
$ipv4 = '192.0.47.59'; // iana.org ipv4
$request = $client->request($ipv4);

/**
 * @var RdapRequestInterface<string, IPv6Protocol> $request
 */
$ipv6 = '2404:6800:4003:c01::66'; // google.com
$request = $client->request($ipv6);

/**
 * @var RdapRequestInterface<string, NsProtocol> $request
 * Name server guessing by prefix (ns[0-9]*).domain-name.ext or [^\.]+.(ns[0-9]*.[^\.]+\.)(?:.+).domain-name.ext
 */
$nameserver = 'ns1.google.com'; // google name server
$request = $client->request($nameserver);

/**
 * @var RdapRequestInterface<string, AsnProtocol> $request
 * Autonomous System Number parsed by "^(?ASN?)?(?<as_number>[0-9]+)$"
 */
$asNumber = 'AS15169'; // Google LLC ASN
// or just put the numeric string / integer
$request = $client->request($asNumber);

```

```php
// getting object response
$response = $request->getResponse();
// getting json data
$jsonResponse = $response->getResponseJson();
// getting definition object
$definition = $response->getDefinition();
// if domain > getting related / another whois server request if possible
$alternateRequest = $definition->getRelatedRequest();
// json serialize
$fallbackToJson = json_encode($definition, JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES);
```

```php
// direct call with custom request target
// makes sure the type of RDAP uri target is equal '/domain/GOOGLE.com' as domain-protocol
$newRequest = $request->withRdapSearchURL('https://rdap.markmonitor.com/rdap/domain/GOOGLE.COM');
$response = $newRequest->getResponse();
```


See [Response/Definitions](src/Response/Definitions) for more details about code

### HTTP client and cache

The client sends every request, for the IANA bootstrap files and for the RDAP queries, through the [PSR-18](https://www.php-fig.org/psr/psr-18/) HTTP client it is given, so timeouts, proxies, retries, redirects and logging follow your application's configuration. It also needs a [PSR-17](https://www.php-fig.org/psr/psr-17/) request factory, unless the HTTP client is one.

An optional [PSR-16](https://www.php-fig.org/psr/psr-16/) cache stores the bootstrap files for `AbstractRdapService::cacheExpirations()` seconds. Without it, each client fetches each bootstrap file it needs once.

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

### Logging

The client accepts a [PSR-3](https://www.php-fig.org/psr/psr-3/) logger, in its constructor or through `setLogger()`. The logger gets a warning when a network is off its prefix boundary, such as `194.167.137.5/16`: registries reject it, so it is looked up from its boundary, `194.167.0.0/16`, which the request's `getTarget()` also returns. Writing the messages to a file is the logger's job, for instance with Monolog:

```php
use ArrayAccess\RdapClient\Client;
use Monolog\Handler\StreamHandler;
use Monolog\Logger;

$client = new Client(logger: new Logger('rdap', [new StreamHandler('/path/to/rdap.log')]));
// or, on a client created elsewhere: $client->setLogger($logger);

$request = $client->request('194.167.137.5/16');
$request->getTarget(); // 194.167.0.0/16, and the log holds a warning
```


## Note

The code of data definition contains strict types.
Some of the invalid data will throw an error.

## WHOIS Data Collection

Refer to: _(gist)_ [WHOIS List](https://gist.github.com/ArrayIterator/1a8df2b5c59f50990661f11c050c7c2a) to get the list of whois servers / ip range / sTLD etc.

**Caution!** the gist contains huge data.

## LICENSE

[GPL-3.0-or-later](LICENSE)
