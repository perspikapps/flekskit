<!-- @format -->

# Klicksplit

Token service for the Klicksplit GitHub App. Workflows in tomgrv/perspikapps repositories prove who they are with their GitHub Actions OIDC token and get a short-lived installation token back, so no repository holds the app's private key.

`POST /api/klicksplit/token`, `Authorization: Bearer <OIDC JWT, audience "klicksplit">`, body `{ "owner": "org", "repositories": ["repo"] }` returns `{ "token", "expires_at" }`.

The token is refused unless the JWT is signed by GitHub (JWKS), is unexpired, has the configured audience, and its `repository_owner` is in `KLICKSPLIT_ALLOWED_CALLERS`; the requested `owner` must be in `KLICKSPLIT_ALLOWED_TARGETS`.

## Configuration (`.env`)

| Variable                    | Purpose                                         |
| --------------------------- | ----------------------------------------------- |
| `KLICKSPLIT_APP_ID`         | GitHub App id                                   |
| `KLICKSPLIT_APP_KEY`        | App private key, PEM or base64 of the PEM       |
| `KLICKSPLIT_OIDC_AUDIENCE`  | Expected `aud` (default `klicksplit`)           |
| `KLICKSPLIT_ALLOWED_CALLERS`| Owners that may call (default tomgrv,perspikapps)|
| `KLICKSPLIT_ALLOWED_TARGETS`| Owners tokens may be minted for (same default)  |

Consumers call it through `tomgrv/actions/klicksplit-token`.
