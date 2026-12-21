# OpenID Connect: Personen an anderen Anwendungen anmelden

**Was das ist.** Der OAuth-2-Server von Exponential ist auch ein **OpenID-Connect-1.0-Provider**. Eine andere
Anwendung (eine WordPress-, Laravel-, Drupal- oder Joomla-Site, eine Single-Page-Anwendung, eine Mobil-App) meldet ihre
Nutzer mit deren Exponential-Konto über jede übliche OpenID-Connect-Client-Bibliothek an: Sie liest das
Discovery-Dokument, schickt die Person mit dem Scope `openid` zu `oauth/authorize`, erhält mit ihren Token ein
signiertes **ID-Token**, prüft es gegen die veröffentlichten Schlüssel (**JWKS**), liest Name und E-Mail-Adresse am
**Userinfo**-Endpunkt und meldet die Person am **End-Session**-Endpunkt wieder ab.

**Wann lesen.** Wenn Sie eine Anwendung an eine Exponential-Site als deren Anmeldung anbinden („Anmelden mit ...“),
und wenn Sie eine Site betreiben, die solche Anwendungen nutzen.

**Seit** Exponential 6.0.15. Die Datenbank braucht den Schritt `6.0.15-oauth-openid-connect` (`./console exp:upgrade`),
die Signaturschlüssel brauchen den Geheimnisspeicher (Setup > Geheimnisse, Tabelle `exp_secret`).

## Inhalt

1. [Was unterstützt wird](#was-unterstützt-wird)
2. [Eine Anwendung anbinden](#eine-anwendung-anbinden)
3. [Discovery](#discovery)
4. [Anmelden](#anmelden)
5. [Das ID-Token](#das-id-token)
6. [Userinfo](#userinfo)
7. [Abmelden](#abmelden)
8. [Signaturschlüssel und Rotation](#signaturschlüssel-und-rotation)
9. [Fehler](#fehler)
10. [Einstellungen](#einstellungen)
11. [Sicherheitshinweise](#sicherheitshinweise)
12. [Verwandte Seiten](#verwandte-seiten)

## Was unterstützt wird

| Teil | Unterstützt |
|---|---|
| Ablauf | Autorisierungscode (`response_type=code`) mit PKCE (S256); für öffentliche Clients Pflicht |
| Scopes | `openid`, `profile`, `email`; andere Scopes werden nicht gewährt |
| ID-Token | signiert mit RS256 (Standard) oder ES256; `iss`, `sub`, `aud`, `exp`, `iat`, `auth_time`, `nonce`, `at_hash` und die Claims der Scopes |
| Subjekt | `public`: ein stabiles, undurchsichtiges `sub` je Person (nie das Login, die E-Mail-Adresse oder eine Objekt-ID) |
| Anfrageparameter | `nonce`, `prompt` (`none`, `login`, `consent`, `select_account`), `max_age`, `state` |
| Endpunkte | Discovery, JWKS, Userinfo (GET und POST), End Session (vom Client ausgelöste Abmeldung), Token-Widerruf (RFC 7009) |
| Client-Authentifizierung | `client_secret_basic`, `client_secret_post`, `none` (öffentliche Clients) |
| Nicht unterstützt | Implicit- und Hybrid-Ablauf, Request-Objekte, der Parameter `claims`, paarweise Subjekte, Front- und Back-Channel-Logout, dynamische Client-Registrierung |

## Eine Anwendung anbinden

Registrieren Sie die Anwendung als OAuth-Client, unter Setup > oAuth admin oder auf der Konsole:

```bash
# eine serverseitige Anwendung (WordPress, Laravel ...): ein vertraulicher Client mit Geheimnis
./console exp:oauth:client create --name="Community-Forum" \
    --redirect-uri=https://forum.example.com/openid-connect-authorize
# eine Single-Page- oder Mobil-Anwendung: ein öffentlicher Client, nur PKCE
./console exp:oauth:client create --name="Example App" --public --client-id=example-app \
    --redirect-uri=com.example.app:/oauth/callback
```

Die Anwendung bekommt drei Werte: den **Issuer** (`https://www.example.com`, die Adresse der Site), die **Client-ID**
und, bei einem vertraulichen Client, das **Client-Geheimnis**. Eine Bibliothek mit Discovery braucht nichts weiter.

Wer sich anmeldet, braucht die Richtlinie `oauth/authorize` (siehe [die Richtlinie oauth/authorize](../bc/6.0/oauth-autorisierungsrichtlinie.md)).
Die zweistufige Anmeldung gilt wie bei jeder Anmeldung im Web: Die Person meldet sich im Anmeldeformular der Site an,
das den zweiten Schritt verlangt, wo das Konto ihn braucht. Der Token-Endpunkt selbst verlangt ihn nie.

## Discovery

```
GET https://www.example.com/.well-known/openid-configuration
```

Dasselbe Dokument steht unter `/.well-known/oauth-authorization-server` (RFC 8414) und unterhalb des API-Präfixes unter
`/api/auth/v1/oauth/openid-configuration` für Hosts, die `/.well-known` nicht an die Site weitergeben. Sein
OpenID-Connect-Teil:

```json
{
  "issuer": "https://www.example.com",
  "authorization_endpoint": "https://www.example.com/oauth/authorize",
  "token_endpoint": "https://www.example.com/api/auth/v1/oauth/token",
  "userinfo_endpoint": "https://www.example.com/api/auth/v1/oauth/userinfo",
  "jwks_uri": "https://www.example.com/api/auth/v1/oauth/jwks",
  "end_session_endpoint": "https://www.example.com/oauth/logout",
  "revocation_endpoint": "https://www.example.com/api/auth/v1/oauth/revoke",
  "scopes_supported": ["openid", "profile", "email"],
  "response_types_supported": ["code"],
  "subject_types_supported": ["public"],
  "id_token_signing_alg_values_supported": ["RS256"],
  "token_endpoint_auth_methods_supported": ["client_secret_basic", "client_secret_post", "none"],
  "code_challenge_methods_supported": ["S256"],
  "prompt_values_supported": ["none", "login", "consent", "select_account"]
}
```

Der Issuer ist `rest.ini [OAuthSettings] Issuer`, sonst `site.ini [SiteSettings] SiteURL` mit `https://`; nie der Host
der Anfrage.

## Anmelden

```
GET https://www.example.com/oauth/authorize?response_type=code&client_id=example-app
    &redirect_uri=com.example.app:/oauth/callback&scope=openid%20profile%20email
    &state=af0ifjsldkj&nonce=n-0S6_WzA2Mj
    &code_challenge=E9Melhoa2OwvFrEMTJguCHaoeK1t8URWbuGJSstw-cQ&code_challenge_method=S256
```

- `nonce` (bis 255 Zeichen) kommt im ID-Token zurück; die Bibliothek prüft es.
- `prompt=none`: Es wird keine Seite gezeigt. Wer nicht angemeldet ist, ergibt `error=login_required`; wer die
  Anwendung bestätigen müsste (ein öffentlicher Client oder einer, der noch nicht autorisiert ist), ergibt
  `error=consent_required`.
- `prompt=login` oder `select_account`: Die Person meldet sich neu an, auch wenn sie schon angemeldet ist.
- `prompt=consent`: Die Bestätigungsseite wird gezeigt, auch für eine Anwendung, die die Person schon autorisiert hat.
- `max_age=<Sekunden>`: Eine ältere Anmeldung wird wiederholt. Das ID-Token trägt dann `auth_time`.

Die Anwendung löst den Code wie bei reinem OAuth am Token-Endpunkt ein:

```
POST /api/auth/v1/oauth/token
grant_type=authorization_code&code=...&redirect_uri=...&client_id=example-app&code_verifier=...
```

```json
{
  "access_token": "...",
  "token_type": "Bearer",
  "expires_in": 3600,
  "refresh_token": "...",
  "scope": "openid profile email",
  "id_token": "eyJhbGciOiJSUzI1NiIsInR5cCI6IkpXVCIsImtpZCI6Ii4uLiJ9...."
}
```

Ein Refresh (`grant_type=refresh_token`) behält den Scope und liefert ein neues ID-Token mit demselben `sub` und
`auth_time` (ohne `nonce`). Jede Token-Antwort hat `Cache-Control: no-store`.

## Das ID-Token

| Claim | Wert |
|---|---|
| `iss` | der Issuer |
| `sub` | das Subjekt der Person: 64 Hexadezimalzeichen aus der Remote-ID ihres Inhaltsobjekts; bleibt gleich, wenn die Person umbenannt wird oder die E-Mail-Adresse ändert |
| `aud` | die Client-ID |
| `exp`, `iat` | Ablauf (`IdTokenTTL`, standardmäßig eine Stunde) und Ausstellungszeit |
| `auth_time` | wann sich die Person an der Site angemeldet hat, sofern bekannt |
| `nonce` | das `nonce` der Autorisierungsanfrage |
| `at_hash` | der Hash des mit ausgestellten Zugriffstokens |
| `name`, `given_name`, `family_name`, `preferred_username`, `updated_at` | Scope `profile`: Name, die Attribute `first_name` und `last_name`, das Login, die letzte Änderung |
| `email`, `email_verified` | Scope `email` |

Der Header nennt den Schlüssel (`kid`) des JWKS-Dokuments, der die Signatur prüft.

## Userinfo

```
GET /api/auth/v1/oauth/userinfo
Authorization: Bearer <Zugriffstoken>
```

liefert die Claims der Person, soweit der Scope des Tokens sie freigibt (`sub` immer). POST mit dem Token im Header
`Authorization` oder als `access_token` im Formular geht ebenso. Ein Token ohne den Scope `openid` ergibt `403` mit
`error="insufficient_scope"`; ein fehlendes, unbekanntes oder abgelaufenes Token oder eines einer deaktivierten oder
gesperrten Person ergibt `401` mit `WWW-Authenticate: Bearer ... error="invalid_token"`.

## Abmelden

```
GET https://www.example.com/oauth/logout?id_token_hint=<ID-Token>
    &post_logout_redirect_uri=https://forum.example.com/&state=xyz
```

- Mit einem `id_token_hint` der angemeldeten Person (ein abgelaufenes ID-Token genügt) wird sie sofort abgemeldet.
- Ohne einen, oder mit einem einer anderen Person, wird um Bestätigung gebeten; eine andere Site kann Personen nicht
  mit einem Link abmelden.
- `post_logout_redirect_uri` muss eine der registrierten Redirect-URIs des Clients sein, verglichen wie bei
  `oauth/authorize`; den Client nennt der Hinweis oder `client_id`. Jede andere Adresse ergibt eine Fehlerseite und
  keine Weiterleitung. `state` kommt unverändert zurück.
- Ohne `post_logout_redirect_uri` sieht die Person eine Seite, die es bestätigt.

Die Abmeldung beendet die Sitzung an der Site. Um auch die Token der Anwendung zu beenden, widerruft die Anwendung ihr
Refresh-Token:

```
POST /api/auth/v1/oauth/revoke
token=<Refresh- oder Zugriffstoken>&client_id=...(&client_secret=...)
```

Die Antwort ist `200`, ob es das Token gab oder nicht (RFC 7009); ein Token eines anderen Clients bleibt unberührt.

## Signaturschlüssel und Rotation

Das erste ID-Token (oder die erste Anfrage nach dem JWKS-Dokument) erzeugt einen Signaturschlüssel. Die Schlüssel
liegen verschlüsselt im Geheimnisspeicher des Kernels (Setup > Geheimnisse, Name `oauth.oidc.signing_keys`);
veröffentlicht werden nur ihre öffentlichen Hälften.

```bash
./console exp:oauth:keys                         # die Schlüssel: kid, Algorithmus, erzeugt, abgelöst
./console exp:oauth:keys --rotate --apply        # ein neuer Schlüssel; der alte bleibt KeyGracePeriod veröffentlicht
./console exp:oauth:keys --purge --apply         # Schlüssel entfernen, deren Übergangszeit vorbei ist
```

Ein abgelöster Schlüssel bleibt `KeyGracePeriod` Sekunden (standardmäßig sieben Tage) im JWKS-Dokument, damit zuvor
signierte ID-Token weiter prüfbar sind und Anwendungen, die die Schlüssel zwischenspeichern, den neuen finden.
`KeyRotationDays` rotiert den Schlüssel nach so vielen Tagen automatisch beim nächsten signierten ID-Token.

In einem Cluster lesen alle Knoten denselben Geheimnisspeicher; dessen eigener Schlüssel (`EXP_SECRET_KEY` oder seine
Schlüsseldatei) muss auf allen Knoten gleich sein.

## Fehler

Token- und Widerrufs-Endpunkt beantworten jeden Fehler mit dem JSON-Objekt aus RFC 6749, Abschnitt 5.2, mit
`Content-Type: application/json` und `Cache-Control: no-store`:

```json
{"error": "invalid_grant", "error_description": "Specified refresh-token has expired."}
```

Der Status ist `400`, oder `401` mit `WWW-Authenticate` bei `invalid_client`. Ein Code oder Refresh-Token, das
unbekannt, abgelaufen, schon benutzt oder einem anderen Client ausgestellt ist, ergibt `invalid_grant`.

## Einstellungen

`rest.ini [OpenIDConnectSettings]`:

| Einstellung | Standard | Bedeutung |
|---|---|---|
| `OpenIDConnect` | `enabled` | `disabled`: Der Scope `openid` wird ignoriert; Discovery, JWKS und Userinfo antworten 404 |
| `SigningAlgorithm` | `RS256` | `RS256` oder `ES256` |
| `IdTokenTTL` | `3600` | Gültigkeit eines ID-Tokens in Sekunden |
| `KeyGracePeriod` | `604800` | Sekunden, die ein abgelöster Schlüssel veröffentlicht bleibt |
| `KeyRotationDays` | `0` | den Schlüssel nach so vielen Tagen automatisch rotieren; 0 = nur mit `exp:oauth:keys` |
| `EndSessionEndpoint` | leer | die Abmeldeadresse im Discovery-Dokument; leer: `{issuer}/oauth/logout` |
| `GivenNameAttribute`, `FamilyNameAttribute` | `first_name`, `last_name` | die Attribute der Benutzerklasse für `given_name` und `family_name` |
| `EmailVerified` | `auto` | `email_verified`: `auto` ist wahr bei `site.ini [UserSettings] VerifyUserType=email`; `true`; `false` |

Die Einstellungen des OAuth-Servers selbst (`[OAuthSettings]`: `Issuer`, `AuthorizationEndpoint`, PKCE,
Token-Laufzeiten) gelten wie in [OAuth für Apps](oauth-fuer-apps.md#einstellungen) beschrieben.

## Sicherheitshinweise

- ID-Token werden mit einem Schlüssel signiert, der den Geheimnisspeicher nie verlässt; `none` und HMAC-Algorithmen
  werden nie angenommen, auch nicht in einem `id_token_hint`.
- Der Scope bestimmt, was ID-Token und Userinfo enthalten. Er schränkt nicht ein, was das Zugriffstoken in der REST-API
  darf: Das sind die Rechte der Person, wie bei jedem OAuth-Token.
- `post_logout_redirect_uri` wird gegen die registrierten Redirect-URIs geprüft; der End-Session-Endpunkt leitet nicht
  an beliebige Adressen weiter.
- `sub` ist die stabile Kennung, um Konten zu verknüpfen; die E-Mail-Adresse kann sich ändern.

## Verwandte Seiten

- [OAuth für Apps](oauth-fuer-apps.md): Clients, PKCE, Redirect-URIs, Rotation der Refresh-Token, CORS
- [Authentifizierung](authentifizierung.md): welche Anmeldedaten für welchen Client
- [Der Geheimnisspeicher](../funktionen/6.0/geheimnisspeicher.md)
- OpenID Connect Core 1.0, Discovery 1.0, RP-Initiated Logout 1.0; RFC 7517 (JWK), RFC 7519 (JWT), RFC 7009 (Widerruf)
