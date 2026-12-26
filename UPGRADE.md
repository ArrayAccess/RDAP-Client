# Upgrade guide

## From 1.x to 2.0

### The recovered IPv4 blocks moved to a data file

The `ArrayAccess\RdapClient\Services\RecoveredIPv4` class and its `RECOVERED_IPS` constant are removed. The blocks are now in `resources/recovered-ipv4.php`, generated from the IANA registry, and the 1.x list held wrong prefix lengths. `Ipv4Service::addRecoveredIpv4()` and the `$addRecoveredIpv4` constructor argument work as before.

### IP lookups follow the most specific bootstrap entry

`Ipv4Service` and `Ipv6Service` now extend `AbstractIpService`, built on `wikimedia/ip-utils`, and pick the most specific entry that holds the whole target, as RFC 9224 requires, instead of the first one in file order.

A network off its prefix boundary is looked up from that boundary: `194.167.137.5/16` is sent as `194.167.0.0/16`, which registries accept, and the request's `getTarget()` returns the network looked up. `normalize()` returns `null` for an invalid network instead of throwing. A class extending `AbstractIPProtocol` must implement `canonicalize()`.

### `RdapClientInterface` declares `getLogger()`

The protocols send their messages to the PSR-3 logger of their client. A class implementing `RdapClientInterface` must add `getLogger(): Psr\Log\LoggerInterface`, which may return a `Psr\Log\NullLogger`.

### `Client::guessType()` is stricter

`guessType()` relies on `wikimedia/ip-utils`. A target that looks like an IP address without being a valid one, such as `999.1.1.1`, `1.2.3` or `1.2.3.4/33`, and a target with a slash or a colon that is not an IP address, are no longer taken for domains: `guessType()` returns `null`, and `request()` throws. IPv4-mapped IPv6 addresses such as `::ffff:1.2.3.4` are rejected too, as no registry publishes them. A network off its prefix boundary keeps its address, and its protocol brings it back.
