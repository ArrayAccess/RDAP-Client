# Upgrade guide

## From 1.x to 2.0

### The recovered IPv4 blocks moved to a data file

The `ArrayAccess\RdapClient\Services\RecoveredIPv4` class and its `RECOVERED_IPS` constant are removed. The blocks are now in `resources/recovered-ipv4.php`, generated from the IANA registry, and the 1.x list held wrong prefix lengths. `Ipv4Service::addRecoveredIpv4()` and the `$addRecoveredIpv4` constructor argument work as before.
