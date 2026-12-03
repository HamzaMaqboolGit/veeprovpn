# VEEPRO proxy-provider gate

The preserved source currently contains the `ProxyServer` and `ProxySession`
database tables, but it does not contain a provider SDK, tunnel service, proxy
allocation API, or an authorized provider contract. The original extension
worker deliberately returns `SETUP_REQUIRED` instead of applying an arbitrary
proxy configuration. The Laravel migration keeps that safety behavior.

The Laravel API now exposes read-only connection status and safe disconnect
operations. It does not create a `CONNECTED` session or claim an egress path on
the basis of a database row alone.

Before enabling real connection behavior, provide and verify all of the
following on an authorized test account:

1. Provider name and documented API/protocol.
2. Allocation or authentication endpoint and required request signing.
3. Whether the browser uses HTTP, HTTPS, SOCKS4, or SOCKS5 proxy settings.
4. Credential lifetime, rotation, and whether credentials are per-user or per-server.
5. Health-check and release/disconnect semantics.
6. Bandwidth and connection telemetry fields and their authoritative source.
7. Allowed locations and package entitlement rules.

The implementation must then allocate a provider session server-side, store
only encrypted credentials, return a short-lived authorized configuration to
the extension, verify health before reporting `CONNECTED`, release the
provider session on disconnect/expiry, and record usage from provider
telemetry. Until those tests succeed, the production readiness report must
list proxy connectivity as incomplete.
