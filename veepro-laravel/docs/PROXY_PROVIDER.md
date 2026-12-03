# VEEPRO proxy-provider gate

The preserved source contains `ProxyServer` and `ProxySession` tables but no
provider SDK or authoritative egress/usage API. Laravel now provides a guarded
allocation endpoint: it checks package server entitlements, performs a real
HTTP CONNECT/SOCKS handshake against the stored endpoint, creates a
`CONNECTED` session only after that handshake succeeds, and returns the decrypted
short-lived proxy configuration only to an authenticated extension client. The
MV3 worker applies the configuration and supplies credentials in memory.

The API exposes connection status, allocation, and safe disconnect operations.
It deliberately does not claim `CONNECTED` or verified egress based only on the
handshake; a provider-specific health/egress confirmation is still required.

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
