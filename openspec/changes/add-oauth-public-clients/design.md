# Design

## Classes

- `expOAuthRedirectUri` (kernel/private/rest/classes/oauth/redirect_uri.php): parsing, validation and matching of
  redirect URIs; no database.
- `expOAuthClientPolicy` (client_policy.php): the rules for public clients (S256 only, response types, consent,
  redemption with the code's redirect URI); no database.
- `expOAuthRefreshRotation` (refresh_rotation.php) with the persistent object `expOAuthRotatedToken`
  (`ezprest_token_rotated`): remember, find, revoke, forget expired.
- `expOAuthServerMetadata` (server_metadata.php) and the controller `expOAuthMetadataController` (route
  `oauthMetadata` of the auth provider; `/.well-known/oauth-authorization-server` is mapped to it in
  `ezpMvcConfiguration::runPreRoutingFilters()`).
- `expOAuthClientRegistration` (kernel/private/oauth/classes/clientregistration.php): shared by oauthadmin/edit and
  `exp:oauth:client`.

## Single-use refresh tokens without locks

The rotated token's hash is the primary key of `ezprest_token_rotated` and is inserted before the new tokens are
issued. Of two requests with the same refresh token the second insert fails on every engine; the request is treated
as reuse. Only the hash is stored (domain-separated SHA-256), never the token.

## Reuse response

Revoking every token of the client and user (not only a token family) is the conservative answer of RFC 9700 section
4.14.2: the server cannot tell the legitimate app from the thief. The user's authorization of the client stays, so
the next sign-in needs no new approval beyond the consent a public client sees anyway.

## Compatibility

- `ezpRestClient::isEndPointValid()` keeps its signature; a client without `redirect_uris` uses `endpoint_uri`.
- A code issued before the update has no stored redirect URI and is checked against the client's list.
- The edit form posts `RedirectURIs`; a form of an earlier design posting `EndPointURI` still works.
