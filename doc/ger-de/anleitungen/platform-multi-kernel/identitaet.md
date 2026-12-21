---
title: Identität in der Multi-Kernel Bridge
audience: developer, admin, hosting
summary: Wie die Multi-Kernel Bridge Leser bei jedem Kernel anmeldet - die signierte, kurzlebige und an die Anfrage gebundene Identitätszusicherung und ihre Claims, Schlüsselrotation und Schutz vor Wiederholung, die Begleiter jeder Bridge, OAuth 2.0 mit PKCE und OpenID Connect gegen den eigenen Anbieter des Exponential-Kernels (kernel:add --identity=oauth oder oidc), Rollenzuordnungen und die Benutzer-Verknüpfungstabelle (sync-users), Benutzermodi und die Plattform-Identität in eine andere Plattform (accept_identity).
keywords: Identität, Einmalanmeldung, signierte Zusicherung, Schlüsselrotation, Wiederholung, Anfragebindung, Begleiter, öffentlicher Client, Rollenzuordnung, Verknüpfungstabelle, identity, single sign-on, SSO, signed assertion, JWS, HS256, exp-mkb-identity+jwt, X-Exp-Kernel-Identity, key rotation, replay, nonce, request binding, companion, OAuth 2.0, PKCE, S256, OpenID Connect, OIDC, discovery, JWKS, ID token, userinfo, end session, public client, role_map, ROLE_EXP_EDITOR, sync-users, link table, EXP_MKB_USERS, EXP_MKB_LINK_BY_LOGIN, EXP_MKB_APPLY_ROLES, accept_identity, firewall_context
type: guide
---
# Identität

[MKB-Anleitung](README.md) · Zurück: [Exponential als Ziel](exponential-als-ziel.md) · Weiter: [Caching und Leeren](caching-und-leeren.md)

Die Plattform ist der Ort, an dem sich Leser anmelden. Jeder Kernel dahinter erfährt von der Plattform, wer der Leser
ist, auf einem von drei Wegen, gewählt je Instanz mit `identity.mode` (`kernel:add --identity=...`):

| Modus | Für | Wie |
|---|---|---|
| `assertion` (Standard) | Kernel mit einem Bridge-Begleiter und jede Anwendung, die ein JWS prüfen kann | Die Plattform signiert je Anfrage über Proxy eine kurzlebige Zusicherung |
| `oauth`, `oidc` | Anwendungen mit eigenem Anmelde-Stack, Anwendungen außerhalb von PHP | Die Anwendung meldet Leser beim OAuth-2.0-/OpenID-Connect-Anbieter des Exponential-Kernels an |
| `none` | Öffentliche Anwendungen | Es wird keine Identität gesendet |

Zwischen Kerneln wird nie eine Sitzung geteilt: Die Sitzungs- und Anmelde-Cookies der Plattform (`PHPSESSID`,
`eZSESSID*`, `IBX_SESSION_ID*`, `REMEMBERME`, `is_logged_in`) gehen nie an den Upstream.

## Die signierte Zusicherung

Für jede Anfrage über Proxy signiert die Plattform eine Zusicherung über den angemeldeten Leser und sendet sie im
Request-Header `X-Exp-Kernel-Identity`. Sie ist ein kompaktes JWS:

- Header: `alg` `HS256`, `typ` `exp-mkb-identity+jwt`, `kid` (die ID des aktuellen Schlüssels);
- Claims: `iss`, `aud` (der Instanzname), `sub` (die Benutzer-ID in der Plattform), `login`, `roles`, `sa` (der
  Siteaccess), `lang`, `rid` (die Korrelations-ID), `iat`, `exp`, eine zufällige `nonce` und `req`: die Methode, der Pfad
  und ein SHA-256-Hash des Bodys, die die Zusicherung an genau diese eine Anfrage binden.

Ihre Lebensdauer beträgt höchstens 30 Sekunden (`identity.ttl`, Standard 30). Der Prüfer kontrolliert den Schlüssel,
die Audience, die Lebensdauer, die Anfragebindung und die Nonce (eine wiederholte Zusicherung wird zurückgewiesen).
Schlüssel bilden einen Schlüsselbund, Schlüssel-ID => Base64-Geheimnis, der aktuelle Schlüssel zuerst; ein Schlüssel
lässt sich also rotieren, indem man den neuen vorne hinzufügt und den alten später entfernt:

```yaml
exponential_multi_kernel:
    instances:
        shop:
            identity:
                mode: assertion
                keys: '%env(json:EXP_MKB_KEYS_SHOP)%'     # nie ein Literal
                ttl: 30
```

`kernel:add` schreibt die Signaturschlüssel der Instanz nach `var/multi-kernel/secrets/<name>-keys.json` (Modus 0640)
und nennt die Umgebungsvariable, die darauf zeigt. Ein Client kann keine Zusicherung einschleusen: Jeder
Request-Header `X-Exp-*` wird entfernt, bevor die Plattform ihre eigenen setzt (siehe
[Sicherheit](sicherheit.md#vertrauenswürdige-header)).

### Die Begleiter

Jede Bridge liefert einen Begleiter (Companion) mit, der in der fremden Anwendung läuft, die Zusicherung prüft und den
verknüpften Benutzer für diese eine Anfrage anmeldet: das Must-use-Plugin für WordPress, die Laravel-Middleware, das
Drupal-Authentifizierungsmodul `exp_mkb_companion`, das Joomla-Systemplugin `plg_system_expmkb`, der
Symfony-Event-Subscriber und der CodeIgniter-Filter. Die Einstellungen des Begleiters sind Umgebungsvariablen oder Konstanten:

| Einstellung | Bedeutung |
|---|---|
| `EXP_MKB_INSTANCE` | Der Instanzname, gegen die Audience geprüft |
| `EXP_MKB_KEYS_FILE` / `EXP_MKB_KEYS` | Die Schlüssel, als Datei (bevorzugt) oder als JSON |
| `EXP_MKB_USERS` | `platform-master` (Standard) oder `two-way`: Der Begleiter meldet den zugesicherten, verknüpften Benutzer an; `separate`: Die Anwendung hält ihre eigenen Benutzer getrennt |
| `EXP_MKB_LINK_BY_LOGIN` | Ein bestehendes Konto über Login oder E-Mail verknüpfen |
| `EXP_MKB_APPLY_ROLES` | `0` hindert den Begleiter daran, die zugeordneten Rollen anzuwenden |

Eine Plattform, die selbst Ziel einer anderen Plattform ist, prüft die Zusicherung mit `accept_identity` (siehe
[Exponential als Ziel](exponential-als-ziel.md#anmeldung-über-die-plattform)).

## OpenID Connect und OAuth 2.0

Der Exponential-Kernel ist ein OAuth-2.0-Autorisierungsserver mit PKCE und ein OpenID-Connect-Anbieter: Discovery unter
`/.well-known/openid-configuration`, das JWKS, RS256-ID-Tokens, userinfo, Refresh mit Rotation und Erkennung von
Wiederverwendung, Widerruf und End Session. Eine Anwendung mit eigenem Anmelde-Stack meldet Leser dort an:

```bash
bin/console exponential:kernel:add generic --name=app --upstream-url=http://127.0.0.1:8000 --path=/app \
    --identity=oidc --oauth-issuer=https://www.example.com --oauth-redirect-uri=https://www.example.com/app/oauth/callback
```

`kernel:add` registriert die Instanz in Exponential als öffentlichen PKCE-Client namens `exp-mkb-<site>-<name>` (ein
zweiter Lauf findet ihn wieder, statt einen weiteren anzulegen) und hält `client_id`, `issuer`, `redirect_uris` fest,
bei `oidc` außerdem `discovery` (`<issuer>/.well-known/openid-configuration`) und `scopes` (`openid profile email`).
Ohne `--oauth-issuer` stammt der Issuer aus der Umgebungsvariablen `EXP_MKB_OAUTH_ISSUER`; `--legacy-root` nennt das
Exponential-Wurzelverzeichnis, das den Client registriert, wenn es nicht `<project>/ezpublish_legacy` ist.
`kernel:doctor` meldet eine `oidc`-Instanz, deren Issuer kein OpenID Connect anbietet.

Nachgewiesen mit Client-Bibliotheken in drei Sprachen: Python (authlib, mit seiner Prüfung des OpenID-Connect-ID-Tokens),
PHP (league/oauth2-client mit firebase/php-jwt) und Ruby (oauth2 mit jwt): Anmeldung mit PKCE S256 und einer Nonce, das
ID-Token gegen das JWKS geprüft (`iss`, `aud`, `exp`, `nonce`), userinfo und Refresh. Der Kernel weist einen
öffentlichen Client zurück, dessen Weiterleitung einfaches `http` auf einem anderen Host als einer Loopback-Adresse ist;
verwenden Sie `https`.

## Rollenzuordnungen

Standardmäßig trägt die Zusicherung die Plattform-Rollen des Lesers. Eine Rollenzuordnung übersetzt sie in die eigenen
Rollen der Anwendung, und mit einer Zuordnung werden nur zugeordnete Rollen zugesichert:

```yaml
exponential_multi_kernel:
    instances:
        blog:
            identity:
                mode: assertion
                keys: '%env(json:EXP_MKB_KEYS_BLOG)%'
                role_map:
                    ROLE_EXP_ADMINISTRATOR: administrator
                    ROLE_EXP_EDITOR: editor
```

Inhaltsrollen der Plattform heißen `ROLE_EXP_<IDENTIFIER>`. Die Begleiter wenden nur die zugeordneten Rollen auf ihre
eigenen Benutzer an (WordPress-Rollen, Shield-Gruppen, `ROLE_<NAME>` in einer Symfony-Anwendung ...).

`exponential:kernel:sync-users <instance>` schreibt die Verknüpfungstabelle der Instanz,
`var/multi-kernel/links/<instance>.json`: jeden aktivierten Plattform-Benutzer mit den Rollen, die die Zuordnung ihm
gibt. Nur die Benutzer-ID, der Login und die zugeordneten Rollen verlassen die Plattform; Benutzer, denen die Zuordnung
keine Rolle gibt, werden unverknüpft aufgeführt.

```bash
bin/console exponential:kernel:sync-users blog --dry-run
```

Siehe auch: [Sicherheit](sicherheit.md) · [Konsolenbefehle](konsolenbefehle.md#exponentialkernelsync-users) ·
[OAuth PKCE im Kernel](../../bc/6.0/oauth-pkce-und-state.md)
