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
