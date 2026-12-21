# OAuth für Apps: öffentliche Clients, PKCE, Discovery und Refresh-Token

**Was das ist.** Wie eine Mobil-, Desktop- oder Browser-Anwendung Personen mit OAuth 2 an einer Exponential-Site
anmeldet: die Registrierung als **öffentlicher Client** (ohne Geheimnis, PKCE mit S256), ihre **Redirect-URIs**
(mehrere je Client, Loopback-Adressen mit beliebigem Port, eigene URI-Schemata, https), das **Metadaten-Dokument des
Autorisierungsservers**, aus dem eine App die Endpunkte liest (RFC 8414), die **Rotation der Refresh-Token** mit
Erkennung der Wiederverwendung und Aufrufe der API aus dem Browser (CORS). Es folgt OAuth 2.0 for Native Apps
(RFC 8252) und der OAuth 2.0 Security Best Current Practice (RFC 9700).

**Wann lesen.** Wenn Sie auf Exponential eine App bauen, an der sich jede Person mit ihrem eigenen Konto anmeldet (die
Exponential App, eine Begleit-App, eine Single-Page-Webanwendung, ein Desktop-Werkzeug), und wenn Sie eine Site
betreiben, mit der sich solche Apps verbinden.

**Seit** Exponential 6.0.15. Die Datenbank braucht den Schritt `6.0.15-oauth-public-clients` (`./console exp:upgrade`);
bis dahin wird kein Autorisierungscode ausgestellt.

## Inhalt

1. [Der Ablauf auf einen Blick](#der-ablauf-auf-einen-blick)
2. [Eine App registrieren](#eine-app-registrieren)
3. [Redirect-URIs](#redirect-uris)
4. [Discovery: das Metadaten-Dokument](#discovery-das-metadaten-dokument)
5. [Anmelden](#anmelden)
6. [Refresh-Token: Rotation und Erkennung der Wiederverwendung](#refresh-token-rotation-und-erkennung-der-wiederverwendung)
7. [Browser-Apps: CORS](#browser-apps-cors)
8. [Was ein öffentlicher Client nicht kann](#was-ein-öffentlicher-client-nicht-kann)
9. [Einstellungen](#einstellungen)
10. [Hinweise zur Sicherheit](#hinweise-zur-sicherheit)
11. [Verwandte Seiten](#verwandte-seiten)

## Der Ablauf auf einen Blick

```text
App                                   Site
 |  GET /.well-known/oauth-authorization-server  ->  issuer, authorization_endpoint, token_endpoint, S256
 |  den Systembrowser öffnen:
 |  GET /oauth/authorize?response_type=code&client_id=exponential-app
 |      &redirect_uri=earth.exponential.app:/oauth/callback&state=<zufällig>
 |      &code_challenge=<BASE64URL(SHA256(verifier))>&code_challenge_method=S256
 |                                       die Person meldet sich an (mit zweitem Schritt) und bestätigt die App
 |  <- 302 earth.exponential.app:/oauth/callback?code=<code>&state=<zufällig>
 |  POST /api/auth/v1/oauth/token
 |      grant_type=authorization_code&client_id=exponential-app&code=<code>
 |      &redirect_uri=earth.exponential.app:/oauth/callback&code_verifier=<verifier>
 |  <- {"access_token": "...", "refresh_token": "...", "expires_in": 3600}
 |  jeder API-Aufruf: Authorization: Bearer <access_token>
 |  POST /api/auth/v1/oauth/token  grant_type=refresh_token&client_id=exponential-app&refresh_token=<token>
 |  <- ein neues Access-Token UND ein neues Refresh-Token; das alte Refresh-Token ist verbraucht
```

Die App sieht nie das Passwort der Person und hat kein eigenes Geheimnis.

## Eine App registrieren

Eine Administratorin registriert jede App einmal je Site.

**In der Administration:** Setup > oAuth admin > Neue REST-Anwendung. Wählen Sie den Client-Typ **Öffentlich** für
eine auf Geräten installierte App oder eine Single-Page-Webanwendung, geben Sie die Redirect-URIs an (eine je Zeile)
und, für eine App, die auf jeder Site dieselbe ist, eine feste Client-Kennung. Ein öffentlicher Client erhält kein
Geheimnis; der Typ lässt sich später nicht ändern.

**Über die Konsole:**

```bash
./console exp:oauth:client create --name="Exponential App" --public --client-id=exponential-app \
    --redirect-uri=earth.exponential.app:/oauth/callback \
    --redirect-uri=http://127.0.0.1/oauth/callback \
    --redirect-uri=https://se7enxweb.github.io/exponential-app/auth.html
./console exp:oauth:client list
./console exp:oauth:client show exponential-app
./console exp:oauth:client redirect-uris exponential-app --redirect-uri=...   # ersetzt die Liste
```

`create` ohne `--public` registriert einen vertraulichen Client (eine Server-Anwendung) und gibt sein Geheimnis einmal
aus. `--json` gibt das Ergebnis als JSON aus. Exit-Codes: 0 erledigt, 1 abgelehnt (die Gründe werden ausgegeben),
2 falsche Argumente.

Wer sich anmeldet, braucht die Richtlinie `oauth/authorize`
([die Richtlinie oauth/authorize](../bc/6.0/oauth-autorisierungsrichtlinie.md)).

## Redirect-URIs

Ein Client hat bis zu 20 Redirect-URIs. Eine Anfrage nennt eine davon; verglichen wird die ganze Zeichenkette, mit
einer Ausnahme:

| Registriert | Passt auf | Für |
|---|---|---|
| `https://app.example.com/oauth/callback` | genau diese Adresse | Web-Apps, beanspruchte https-Links nativer Apps |
| `com.example.app:/oauth/callback` | genau diese Adresse | native Apps (ein eigenes Schema, RFC 8252 Abschnitt 7.1) |
| `http://127.0.0.1/oauth/callback` | `http://127.0.0.1:<beliebiger Port>/oauth/callback` | Desktop-Apps, die auf einem vom System vergebenen Port lauschen (RFC 8252 Abschnitt 7.3) |
| `http://[::1]/oauth/callback` | `http://[::1]:<beliebiger Port>/oauth/callback` | dasselbe mit IPv6 |

Regeln für eine Redirect-URI:

- kein Fragment (`#`), keine Benutzerangabe (`user@`), keine Leer- oder Steuerzeichen, höchstens 2000 Zeichen;
- nie `javascript:`, `data:`, `vbscript:`, `file:`, `about:`, `blob:`, `filesystem:`, `view-source:`, `ws:`, `wss:`;
- für einen **öffentlichen** Client: `https` mit Host; `http` nur auf `127.0.0.1` oder `[::1]`; jedes andere Schema in
  umgekehrter Domain-Schreibweise (mit Punkt, etwa `earth.exponential.app`), damit zwei Apps kaum dasselbe beanspruchen;
- `localhost` gilt hier nicht als Loopback-Adresse: ein Name kann anderswohin aufgelöst werden (RFC 8252 Abschnitt
  8.3). Verwenden Sie `127.0.0.1`.

Die Token-Anfrage muss die Redirect-URI der Autorisierungsanfrage genau wiederholen, mit Port (RFC 6749 Abschnitt
4.1.3); eine andere registrierte Adresse löst den Code nicht ein. Ein vor 6.0.15 gespeicherter Client behält seine
einzige „Endpoint URI“ als einzige Redirect-URI.

## Discovery: das Metadaten-Dokument

`GET /.well-known/oauth-authorization-server` (RFC 8414) antwortet ohne Anmeldung:

```json
{
  "issuer": "https://www.example.com",
  "authorization_endpoint": "https://www.example.com/oauth/authorize",
  "token_endpoint": "https://www.example.com/api/auth/v1/oauth/token",
  "response_types_supported": ["code"],
  "response_modes_supported": ["query"],
  "grant_types_supported": ["authorization_code", "refresh_token"],
  "token_endpoint_auth_methods_supported": ["client_secret_post", "none"],
  "code_challenge_methods_supported": ["S256"],
  "authorization_response_iss_parameter_supported": false,
  "exp_pkce_required_for_public_clients": true,
  "exp_refresh_token_rotation": true,
  "exp_refresh_token_reuse_detection": "public",
  "exp_loopback_redirect_any_port": true,
  "exp_token_scopes": true
}
```

- Dasselbe Dokument liegt unter `/api/auth/v1/oauth/metadata`, für Webserver, die `/.well-known` nicht an die
  Installation weitergeben. Bei Apache steht die Regel in `.htaccess_root`: ein `/.well-known/<name>`, der keine
  Datei ist, geht an `index_rest.php`; bei nginx versucht `location ^~ /.well-known/` erst die Datei, dann den
  REST-Kernel (siehe [das nginx-Beispiel](../beispiele/webserver/nginx.md)). Der REST-Kernel beantwortet die Namen
  von `rest.ini [WellKnownSettings] Map[]` und für jeden anderen 404; eine Erweiterung ergänzt eigene (etwa
  `assetlinks.json`) mit `Map[<name>]=<Route unter dem API-Präfix>` und einer Route ihres REST-Providers.
  Wo die Regeln des Webservers älter sind als diese Umleitung und `/.well-known/<name>` an `index.php` schicken, gibt
  `index.php` jeden solchen Namen (ein Segment) ohne Lesen einer Einstellung an den REST-Kernel weiter, sodass auch die
  Namen antworten, die eine Erweiterung einträgt; tiefere Pfade (ACME) und Punktnamen bleiben beim Webserver und der
  Website.
- `password` steht nur in `grant_types_supported`, solange `PasswordGrantClients[]` einen Client nennt; `plain` in
  `code_challenge_methods_supported` nur mit `AllowPlainPkce=enabled` (und nie für einen öffentlichen Client).
  `response_types_supported` nennt nur `code`: der implizite Grant (`ImplicitGrant`) bleibt für bestehende
  vertrauliche Clients, wird einem öffentlichen Client nie angeboten, solange PKCE verlangt wird, und nicht beworben.
- Mit OpenID Connect (standardmäßig an) nennt das Dokument auch die Endpunkte für Userinfo, JWKS, Abmeldung und
  Widerruf sowie `scopes_supported` (`openid`, `profile`, `email`) und steht zusätzlich unter
  `/.well-known/openid-configuration`: siehe [OpenID Connect](openid-connect.md). Der Scope eines Grants bestimmt, was
  ID-Token und Userinfo enthalten; das Zugriffstoken handelt in der REST-API weiter mit den Rechten seiner Person. Ein
  persönlicher API-Schlüssel lässt sich einschränken ([Authentifizierung, Scopes](authentifizierung.md#scopes)).
- `issuer` ist `Issuer`, wenn gesetzt, sonst `site.ini [SiteSettings] SiteURL` mit `https://` davor; nie der Host,
  den eine Anfrage nennt. Ohne beides wird das Dokument nicht ausgeliefert (404 und eine Zeile im Fehlerprotokoll).
- Ein öffentlicher Client erhält nie den Passwort-Grant, auch wenn `PasswordGrantClients[]` ihn nennt (eine Warnung
  wird protokolliert).

## Anmelden

1. Erzeugen Sie einen `code_verifier` aus 43 bis 128 Zeichen von `[A-Za-z0-9-._~]` (64 zufällige Zeichen sind eine
   gute Wahl) und `code_challenge = BASE64URL(SHA256(code_verifier))` ohne Auffüllung; erzeugen Sie ein zufälliges
   `state`.
2. Öffnen Sie den **Systembrowser** (ASWebAuthenticationSession, Custom Tabs, den Standardbrowser am Desktop), nie eine
   eingebettete Web-View, am `authorization_endpoint` mit `response_type=code`, `client_id`, `redirect_uri`, `state`,
   `code_challenge` und `code_challenge_method=S256`.
3. Die Person meldet sich auf der Seite der Site an (der zweite Anmeldeschritt geschieht dort) und bestätigt die App.
   Ein **öffentlicher** Client wird bei **jeder** Anmeldung bestätigt (`PublicClientConsent=always`): eine andere App
   auf dem Gerät könnte seine client_id und Redirect-URI verwenden, darum wird nie ein Code ausgegeben, ohne dass die
   Person die Anfrage sieht.
4. Die Site leitet mit `code` und `state` an die Redirect-URI weiter. Vergleichen Sie `state`; brechen Sie bei
   Abweichung ab.
5. Senden Sie den Code per `POST` an den `token_endpoint` (`application/x-www-form-urlencoded`) mit
   `grant_type=authorization_code`, `client_id`, `code`, derselben `redirect_uri` und `code_verifier`. Ein öffentlicher
   Client sendet kein `client_secret`.
6. Senden Sie `Authorization: Bearer <access_token>` mit jeder Anfrage. Das Token läuft nach `expires_in` Sekunden ab
   (`TokenTTL`, standardmäßig eine Stunde).

Fehler am Autorisierungsendpunkt kommen als `error` und `error_description` mit dem `state` an die Redirect-URI
zurück, außer wenn Client oder Redirect-URI falsch sind: dann antwortet die Site selbst mit `400` und leitet
nirgendwohin weiter.

## Refresh-Token: Rotation und Erkennung der Wiederverwendung

Jede Erneuerung liefert ein **neues Refresh-Token**; das alte ist verbraucht. Bewahren Sie nur das neueste auf.

Für öffentliche Clients (`RefreshTokenReuseDetection=public`, Standard) merkt sich der Server den SHA-256-Hash jedes
rotierten Refresh-Tokens, bis es abgelaufen wäre (`ezprest_token_rotated`). Kommt ein verbrauchtes Refresh-Token zurück,
hat entweder die App oder jemand, der das Token kopiert hat, es zweimal verwendet; der Server kann das nicht
unterscheiden und **widerruft alle Token dieser App und Person** und antwortet `400 invalid_grant` („Specified
refresh-token was already used; the sign-in was revoked.“). Die Person meldet sich neu an; ein Dieb ist ausgesperrt.

Dasselbe gilt für zwei gleichzeitige Erneuerungen mit einem Token: nur die erste erhält neue Token. Eine App muss
darum an einer Stelle erneuern (eine laufende Anfrage je Site), nicht von jedem Bildschirm zugleich.

Ein Refresh-Token läuft `RefreshTokenTTL` Sekunden nach der letzten Erneuerung ab (standardmäßig 30 Tage). Eine
gesperrte oder deaktivierte Person erhält keine neuen Token.

## Browser-Apps: CORS

Eine Single-Page-Anwendung ruft die API von einem anderen Origin auf. Erlauben Sie ihren Origin genau in `rest.ini
[CorsSettings]` (in einer Siteaccess- oder Override-Datei); die Einstellungen gelten für alles unter `/api`: die
Inhalts-API, `/api/graphql`, den Token-Endpunkt und die Metadaten.

```ini
[CorsSettings]
Cors=enabled
AllowedOrigins[]=https://se7enxweb.github.io
ExposedHeaders[]=ETag
ExposedHeaders[]=X-Request-Id
ExposedHeaders[]=Retry-After
ExposedHeaders[]=X-Exponential-Schema
```

Ein Origin ist Schema, Host und Port, nie ein Pfad oder ein abschließender Schrägstrich. Lassen Sie
`AllowCredentials=disabled`: die App sendet ihr Token im `Authorization`-Header, nicht als Cookie. Die
Standard-`AllowedHeaders[]` enthalten `Authorization`, `Content-Type` und `If-None-Match`. Einzelheiten:
[CORS, Ratenlimits und Request-Shield](cors-ratenlimits-und-request-shield.md).

Eine Browser-App ist ein öffentlicher Client; ihre Redirect-URI ist eine https-Seite der App (zum Beispiel
`https://se7enxweb.github.io/exponential-app/auth.html`). Halten Sie das Refresh-Token im Speicher, in `sessionStorage`
nur, wenn die Person angemeldet bleiben wollte, nie in `localStorage`.

## Was ein öffentlicher Client nicht kann

| | Vertraulicher Client | Öffentlicher Client |
|---|---|---|
| Client-Geheimnis | ja, einmal angezeigt | keines |
| PKCE | optional (`RequirePkceForConfidentialClients`) | verlangt, nur `S256` |
| `response_type=token` (implizit) | nur mit `ImplicitGrant=enabled` (standardmäßig aus) | abgelehnt, solange PKCE verlangt wird |
| Zustimmung | einmal gefragt | bei jeder Anmeldung (`PublicClientConsent`) |
| Erkennung wiederverwendeter Refresh-Token | mit `RefreshTokenReuseDetection=all` | ja |
| Redirect-URIs | wie bisher, auch einfaches http | https, Loopback, Schema in umgekehrter Domain-Schreibweise |

## Einstellungen

`rest.ini [OAuthSettings]`:

| Einstellung | Standard | Bedeutung |
|---|---|---|
| `RequirePkceForPublicClients` | `enabled` | ein öffentlicher Client muss eine `code_challenge` senden |
| `AllowPlainPkce` | `disabled` | `plain` annehmen (nur vertrauliche Clients) |
| `ImplicitGrant` | `disabled` | `response_type=token` anbieten (seit 6.0.15 aus); nie einem öffentlichen Client, solange PKCE für ihn verlangt wird |
| `PublicClientConsent` | `always` | `always`: einen öffentlichen Client bei jeder Anmeldung bestätigen; `remembered`: einmal |
| `RefreshTokenReuseDetection` | `public` | `public`, `all` oder `disabled` |
| `ServerMetadata` | `enabled` | das Metadaten-Dokument ausliefern |
| `Issuer` | leer | der Issuer; leer: `https://` + site.ini `SiteURL` |
| `AuthorizationEndpoint` | leer | leer: `{issuer}/oauth/authorize`; setzen, wenn die Anmeldung auf einem anderen Siteaccess läuft |
| `TokenTTL`, `RefreshTokenTTL` | `3600`, `2592000` | Lebensdauer in Sekunden |

## Hinweise zur Sicherheit

- Die `client_id` eines öffentlichen Clients ist kein Geheimnis. PKCE bindet jeden Code an die App, die ihn
  angefordert hat; die Zustimmung bei jeder Anmeldung verhindert, dass eine fremde App still einen Code erhält.
- Der Server speichert ein rotiertes Refresh-Token nie, nur seinen Hash; die Tabelle nützt niemandem, der sie liest.
- Eine Wiederverwendung wird mit Client und Person, nie mit dem Token, in `var/log/security.log` und die
  Debug-Ausgabe geschrieben.
- Setzen Sie `Issuer` auf Sites mit mehreren Hostnamen, damit ein Client immer denselben Issuer sieht.

- Jedes Zustimmungsformular trägt einen Einmalwert, gebunden an die Session und die Parameter der Anfrage: ein
  Authorize-POST, der nicht aus dem dieser Person gezeigten Formular kommt, gewährt nichts. Die Seite nennt, wohin die
  Person geschickt wird (den Host oder „eine App auf diesem Gerät“).
- `scope` ist optional; die Exponential App sendet keinen. Der Einmalwert wird aus den Parametern berechnet, so wie
  das Zustimmungsformular sie zurücksendet: Ein fehlender `scope` zählt als leer, eine fehlende
  `code_challenge_method` als die Methode, für die sie steht. Ein anderer Client, eine andere Weiterleitungs-URI, ein
  anderer Scope, State oder Challenge ergibt weiterhin einen anderen Wert. (Bis zum 18.12.2026 zeigte eine Anfrage
  ohne `scope` nach jedem Authorize erneut die Zustimmungsseite.)
- Ein Autorisierungscode wird einmal verwendet (vor dem Ausstellen der Token entfernt) und gilt `AuthCodeTTL` Sekunden
  (600).
- Wiederverwendung eines Refresh-Tokens wird nur an einem doppelten Schlüssel erkannt; ein anderer Datenbankfehler ist
  ein Fehler, kein Widerruf. Eine Anfrage, die ein Rennen mit einem wiederverwendeten Token gewonnen hat, zieht ihr
  neues Token zurück, wenn die unterlegene die Anmeldung inzwischen widerrufen hat.

## Verwandte Seiten

- [Authentifizierung](authentifizierung.md): welche Zugangsdaten für welchen Client, Schlüssel, Scopes, Sessions
- [PKCE und state für den OAuth-Server](../bc/6.0/oauth-pkce-und-state.md)
- [Die Richtlinie oauth/authorize](../bc/6.0/oauth-autorisierungsrichtlinie.md)
- [CORS, Ratenlimits und Request-Shield](cors-ratenlimits-und-request-shield.md)
- RFC 6749 (OAuth 2.0), RFC 7636 (PKCE), RFC 8252 (native Apps), RFC 8414 (Metadaten), RFC 9700 (Security BCP)
