# Test fixtures

The tests never reach the network: they read the files below, recorded
from the real services.

## IANA bootstrap files

Recorded on 2026-12-23 from <https://data.iana.org/rdap/>, unchanged:

| File | Source | Publication |
|---|---|---|
| `iana/asn.json` | <https://data.iana.org/rdap/asn.json> | 2026-06-01 |
| `iana/dns.json` | <https://data.iana.org/rdap/dns.json> | 2026-12-02 |
| `iana/ipv4.json` | <https://data.iana.org/rdap/ipv4.json> | 2019-06-07 |
| `iana/ipv6.json` | <https://data.iana.org/rdap/ipv6.json> | 2024-11-01 |

To refresh them:

```sh
for f in asn dns ipv4 ipv6; do
    curl -sSfo tests/Fixtures/iana/$f.json https://data.iana.org/rdap/$f.json
done
```

A refresh can change which registry serves a block: update the expected
URLs in the tests along with the files.

## RDAP responses

Recorded on 2026-12-23 with `Accept: application/rdap+json`:

| File | Source | Status |
|---|---|---|
| `rdap/ripe-ip-193.0.6.139.json` | <https://rdap.db.ripe.net/ip/193.0.6.139> | 200 |
| `rdap/ripe-ip-2001-67c-2e8--48.json` | <https://rdap.db.ripe.net/ip/2001:67c:2e8::/48> | 200 |
| `rdap/ripe-autnum-3333.json` | <https://rdap.db.ripe.net/autnum/3333> | 200 |
| `rdap/ripe-autnum-2136-not-found.json` | <https://rdap.db.ripe.net/autnum/2136> | 404 |
| `rdap/verisign-domain-example.com.json` | <https://rdap.verisign.com/com/v1/domain/example.com> | 200 |
| `rdap/too-many-requests.json` | error body quoted in issue #2 | 429 |

The RIPE NCC objects list RIPE NCC staff as technical contacts. Their
names and handles are replaced with fictitious ones (`Example Person 1`,
`EXAMPLE1-RIPE`…), the same in every file; nothing else is changed.
The remaining contacts are those of the RIPE NCC as an organization.
