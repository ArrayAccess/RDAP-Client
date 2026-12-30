# Upgrade guide

## From 1.x to 2.0

The first part concerns every project that uses the library. The second one concerns only those that extend its classes or implement its interfaces.

- [Using the library](#using-the-library)
- [Extending the library](#extending-the-library)

## Using the library

### PHP 8.4 is required

The library requires PHP 8.4 or later, instead of 8.1.

### Requests go through a PSR-18 client only

`Client` requires a PSR-18 HTTP client as its first argument, and a PSR-17 request factory unless the HTTP client is one: `new Client()` becomes, for instance, `new Client(new Symfony\Component\HttpClient\Psr18Client())`, and the README shows other clients.

The `file_get_contents()` fallback is removed, with `RdapRequestInterface::DEFAULT_STREAM_CONTEXT`, and so is the cache of the IANA bootstrap files in the system temporary directory: give the client a PSR-16 cache to keep them from one client to the next. `Client::fetchWithStream()` is removed too, and `fromURL()` from `RdapServiceInterface` and the services: read a local bootstrap file with `fromFile()`, or pass the content of one to `fromJson()`.

### Finding a request never returns `null`

`Client::request()`, `domain()`, `asn()`, `ipv4()`, `ipv6()` and `nameserver()` declare a `RdapRequestInterface` that is never `null`, as was already the case: a caller can drop its check. So do `RdapProtocolInterface::find()`, and `getFindURL()` with a `string`: a class implementing this interface must declare these return types.

### Remote errors keep their HTTP status

`RdapResponseException` now extends `RdapRemoteRequestException`, and both give the HTTP status, the PSR-7 response and the `Retry-After` header. A `catch (RdapRemoteRequestException)` placed before a `catch (RdapResponseException)` now catches the RDAP error responses too: put the latter first.

An error response that is not RDAP JSON, such as a 500 with an HTML page, throws `RdapRemoteRequestException` with the HTTP status as code, instead of `InvalidDataTypeException` with code 0. So does an IANA bootstrap file answered with an error, instead of `InvalidServiceDefinitionException`, and a redirection the HTTP client did not follow.

A failed request is no longer remembered: the next call to `getResponse()` sends it again, instead of throwing the previous error without its status.

### An invalid target throws `InvalidTargetException`

`Client::request()` throws `ArrayAccess\RdapClient\Exceptions\InvalidTargetException` when it can not guess the type of the target, instead of `EmptyArgumentException`. An empty target still throws `EmptyArgumentException`.

A target that is not valid for its protocol throws `InvalidTargetException` too, still once the response is asked for. A `catch (InvalidServiceDefinitionException)`, which 1.x threw then, still works, as the new exception extends it.

### The exceptions share an interface

Every exception of the library implements `Interfaces\RdapExceptionInterface`. Each keeps its parent, `RuntimeException` or `InvalidArgumentException`.

### `setCacheExpirations()` is static

`AbstractRdapService::setCacheExpirations()` sets a value that every service shares, and can now be called before the first bootstrap file is loaded. Calling it on a service still works.

### Malformed values throw the library's exceptions

An invalid date, an AS number that is not an integer, or a value that is not of the type RFC 9083 gives it throws `InvalidDataTypeException` when `getDefinition()` reads the response, instead of a `TypeError` or PHP's own exception for the date. An invalid publication date in a bootstrap file throws `InvalidServiceDefinitionException`.

### Responses hold more data, closer to what the server sent

Members that 1.x read and then dropped are now kept, so the JSON or the plain data of a definition holds more keys than before:

- the links of every object, which also makes `getRelatedRequest()` find the registrar's server;
- the remarks, the type, the country, the parent handle, the public identifiers, the WHOIS server, the Unicode name, the variants and the network, each with its getter on the definitions concerned;
- every member of `secureDNS`, and the members added by the extensions, such as `cidr0_cidrs`.

The JSON of a definition also changes where 1.x altered it: the parameters of a vCard property keep their names (`{"type":"voice"}` instead of `{"0":"voice"}`), and an object found in a list no longer gets a second object class name, such as `"entity":"entity"`.

A member whose value is `null` is taken as missing.

### `RdapConformance` tells whether it holds a hint

`containHint()` and `containPrefixHint()` returned `true` for any hint. They now return `false` when the response does not hold it.

### `Client::guessType()` is stricter

`guessType()` relies on `wikimedia/ip-utils`. A target that looks like an IP address without being a valid one, such as `999.1.1.1`, `1.2.3` or `1.2.3.4/33`, and a target with a slash or a colon that is not an IP address, are no longer taken for domains: `guessType()` returns `null`, and `request()` throws. IPv4-mapped IPv6 addresses such as `::ffff:1.2.3.4` are rejected too, as no registry publishes them. A network off its prefix boundary keeps its address, and its protocol brings it back.

### IP lookups follow the most specific bootstrap entry

`Ipv4Service` and `Ipv6Service` now extend `AbstractIpService`, built on `wikimedia/ip-utils`, and pick the most specific entry that holds the whole target, as RFC 9224 requires, instead of the first one in file order.

A network off its prefix boundary is looked up from that boundary: `194.167.137.5/16` is sent as `194.167.0.0/16`, which registries accept, and the request's `getTarget()` returns the network looked up. `normalize()` returns `null` for an invalid network instead of throwing.

### The recovered IPv4 blocks moved to a data file

The `ArrayAccess\RdapClient\Services\RecoveredIPv4` class and its `RECOVERED_IPS` constant are removed. The blocks are now in `resources/recovered-ipv4.php`, generated from the IANA registry, and the 1.x list held wrong prefix lengths. `Ipv4Service::addRecoveredIpv4()` and the `$addRecoveredIpv4` constructor argument work as before.

### `Util\CIDR` is removed

The library relies on `wikimedia/ip-utils` instead. `CIDR` computed wrong bounds for a network off its prefix boundary, and did not bring an IPv6 network back to its boundary. Its closest replacements in `Wikimedia\IPUtils` are:

| `ArrayAccess\RdapClient\Util\CIDR`                      | `Wikimedia\IPUtils`                                                  |
|---------------------------------------------------------|----------------------------------------------------------------------|
| `filter()`, `filterIp4()`, `filterIp6()`                | `isValid()`, `isValidIPv4()` or `isValidIPv6()`, then `prettifyIP()` |
| `normalize()`, `normalizeIp4()`, `normalizeIp6()`       | `sanitizeIP()`                                                       |
| `cidrToRange()`, `ip4CidrToRange()`, `ip6cidrToRange()` | `parseRange()`, then `formatHex()` on each bound                     |
| `inRangeCidr()`                                         | `isInRange()`                                                        |
| `inRange()`                                             | `toHex()` on each address, then `strcmp()`                           |

Two of them do not behave the same: `sanitizeIP()` returns an invalid address as is instead of `null`, so check it with `isValid()` first, and the addresses given by `sanitizeIP()` and `formatHex()` are uppercase and not padded with zeros (`2001:DB8:0:0:0:0:0:1`). Pass them to `prettifyIP()` for the compact lowercase form.

## Extending the library

### Client and protocols

#### `RdapClientInterface` declares `getLogger()`

The protocols send their messages to the PSR-3 logger of their client. A class implementing `RdapClientInterface` must add `getLogger(): Psr\Log\LoggerInterface`, which may return a `Psr\Log\NullLogger`.

#### `RdapClientInterface` declares `getProtocol()`

A protocol can use another one of its client. A class implementing `RdapClientInterface` must add `getProtocol(string $protocolType): RdapProtocolInterface`, as `Client` already had, which returns the same protocol each time it is called with a type.

#### `RdapClientInterface` declares `request()`

Code that depends on the interface can now look up a target without knowing the class of the client. A class implementing `RdapClientInterface` must add `request(string|int $target, ?string $protocol = null): RdapRequestInterface`, as `Client` already had.

#### `RdapHttpClientAwareInterface` is merged into `RdapClientInterface`

Every client fetches the bootstrap files and the RDAP responses, so `RdapClientInterface` now declares `getHttpClient()`, `getCache()` and `fetch()`, and `RdapHttpClientAwareInterface` is removed. A class implementing `RdapClientInterface` must add these methods; one implementing `RdapHttpClientAwareInterface` only has to drop it from its `implements` list. Its `fetch()` must throw for any status outside 2xx, instead of returning the body, and its `getHttpClient()` never returns `null`.

#### Protocols must define their name and their service

`AbstractRdapProtocol::$name` is an abstract property: a protocol extending it must define `protected string $name`, which `getName()` returns. `getService()` is abstract, and `$services` is `null` until the protocol loads its service.

#### IP protocols give the canonical form of a target

A class extending `AbstractIPProtocol` must implement `canonicalize()`, which returns the canonical form of an address or a network, or `null` when it is not valid.

#### Each bootstrap service implements `fromJson()`

`AbstractRdapService::fromJson()` is abstract, as it could not build the abstract class itself: a service extending `AbstractRdapService` implements it, usually as `return new static(...self::decodeBootstrap($json, $source));`.

### Responses and their data

#### A response definition fills its own properties in `fill()`

A class extending `AbstractResponseDefinition` no longer gets its properties filled by name: it must override `fill()`, set its own properties there, and hand the other keys to its parent, as `DomainDefinition` does.

#### The response definitions give the remarks, the organization and the URL of the object

`RdapResponseDefinitionInterface` declares `getRemarks(): ?Remarks`, `getRegistrantOrganization(): ?string` and `getSelfURL(): ?string`: a class implementing it without extending `AbstractResponseDefinition` must add these methods.

#### Interfaces declare their return types

`RdapServiceInterface::setVersion()`, `setPublication()`, `prepend()`, `append()` and `remove()` declare `void`, and `RdapResponseDataInterface` declares `getName(): ?string`, `getValues(): mixed` and `getPlainData(): mixed`: a class implementing these interfaces must declare compatible return types. The data without a name declare `getName(): null` instead of `void`, and still return `null`; a class overriding one of these methods must declare `null` too.

#### Response data must define their name, and their parents initialize their values

`$name` is an abstract property of `AbstractRdapResponseDataString`, `AbstractBooleanData`, `AbstractIntegerData`, `AbstractDateData`, `AbstractArrayOrStringData`, `AbstractRdapResponseDataRecursiveArray` and `AbstractRdapResponseDataRecursiveNamed`: a data extending one of them must define `protected string $name`, and `AbstractRdapResponseDataString` no longer derives it from the class name. `AbstractRdapResponseDataRecursiveNamed` declares the constructor its subclasses repeated, which takes strings, and its `getValues()` returns `UnnamedRecursiveArrayEmptyNameData`. `AbstractRdapResponseDataRecursiveEmptyName` takes its values in its constructor.

#### String data hold strings

`AbstractRdapResponseDataString` and `AbstractRdapResponseDataStringEmptyName` declare their constructor, which takes a `string` and no longer a `Stringable`, so their subclasses, such as `Title`, `Handle` or `ObjectClassName`, take a `string` too. Their `getValues()` and `getStringData()` return a `string`, as `RdapResponseDataStringableInterface` now declares, and `isNullable()` is removed, as these data are never `null`. `ObjectClassName` and `AbstractObjectiveClassNameDataDefinition` no longer have a template type.

#### `$allowedKeys` is declared by `AllowedKeyDataTraits`

The response data get `protected ?array $allowedKeys = null` from `AllowedKeyDataTraits`: a data that redefines it must declare it `?array` too, and not `array`. `VCardDefinition` no longer lists `null` among its allowed keys, which are strings.

#### Some data constructors renamed their argument

The constructors of `AbstractArrayOrStringData`, `AbstractBooleanData`, `AbstractIntegerData` and `CustomUnNamedData` call their argument `$values` instead of `$data`. A call passing it by name, as `data: …`, must use `values: …`.

#### Objects found in a list name their expected class in `getExpectedObjectClass()`

A subclass of `AbstractObjectiveClassNameDataDefinition` implements `getExpectedObjectClass()`, which returns the `Response\ObjectClass` used when the response gives no object class name, instead of `getObjectClassName()`, which the parent now implements and which returns the object class name given by the response.

#### `SecureDNS` takes any named data

The constructor of `SecureDNS` takes any `RdapResponseDataNamedInterface`, and calls its argument `$data` instead of `$signed`.

#### `PublicIdsDefinitions` takes named data only

The constructor of `Response\Data\Definitions\PublicIdsDefinitions` takes `RdapResponseDataNamedInterface` data only, as each data is kept under its name.

#### `NamedRecursiveObjectData` is renamed `VCardParameters`

`Response\Data\Definitions\NamedRecursiveObjectData` holds the parameters of a vCard property and is renamed `VCardParameters`. It has no name, as `EmptyObject`, so its `getName()` returns `null` instead of throwing an `Error`.

#### Custom data give their plain value

`CustomNamedData::getPlainData()` and `CustomUnNamedData::getPlainData()` return `mixed` instead of `array`: a scalar is returned as is, where 1.x threw a `TypeError`.
