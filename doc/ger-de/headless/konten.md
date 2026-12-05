# Konten (Selbstbedienung)

**Worum es geht.** Der Bereich `account` ([Funktionsbereiche](funktionsbereiche.md)) gibt dem Frontend eines
angemeldeten Benutzers die Selbstbedienung, die es braucht, über den API-Vertrag: als wer die Anfrage handelt, die
Einstellungen, die eine Site der API öffnet, und die eigenen API-Schlüssel (auflisten, anlegen, widerrufen).

| Operation | REST | GraphQL | Was |
|---|---|---|---|
| `account.me` | `GET /api/content/v1/account/me` | `accountMe` | Inhalts-ID, Login, E-Mail, Name, Gruppen, `signedInWith` (apiKey, token, session) |
| `account.preferencesGet` | `GET /api/content/v1/account/preferences` | `accountPreferencesGet` | die Einstellungen aus `[AccountApiSettings] PreferenceList[]` mit ihren Werten |
| `account.preferencesSet` | `PATCH /api/content/v1/account/preferences` `{name, value}` | `accountPreferencesSet` | eine davon setzen |
| `account.apiKeysList` | `GET /api/content/v1/account/api-keys` | `accountApiKeysList` | die eigenen Schlüssel (Name, Präfix, Scopes, Siteaccesses, Status, angelegt, Ablauf, zuletzt benutzt), ob und womit ein neuer angelegt werden darf |
| `account.apiKeysCreate` | `POST /api/content/v1/account/api-keys` `{name, scopes, days, siteAccesses?}` | `accountApiKeysCreate` | ein neuer Schlüssel; **das Token wird einmal geliefert** |
| `account.apiKeysRevoke` | `DELETE /api/content/v1/account/api-keys/{id}` | `accountApiKeysRevoke` | einen eigenen Schlüssel widerrufen (auch den der Anfrage) |

**Standardmäßig aus.** Pro Siteaccess einschalten und die gewünschten Einstellungen öffnen:

```ini
# settings/override/rest.ini.append.php
[ApiOperationSettings]
EnabledSetList[]=account

[AccountApiSettings]
PreferenceList[]=theme
```

## Regeln

- **Nur angemeldete Benutzer, nie eine öffentliche Anfrage**: anonym ergibt 401.
- **Ein API-Schlüssel legt nie einen Schlüssel an.** `accountApiKeysCreate` mit einem API-Schlüssel ergibt 403
  `forbidden`: ein entwischter Schlüssel kann keinen Ersatz hinterlegen. Schlüssel mit einer Sitzung (der
  GraphQL-Sitzungsendpunkt `graphql/query` mit dem Formular-Token in `X-CSRF-Token`) oder einem OAuth-Token anlegen.
- Ein neuer Schlüssel bekommt **keinen Scope, den der Benutzer auf der Seite *API-Zugang* nicht vergeben könnte** (422
  `invalid`), eine der angebotenen Laufzeiten (`expiryDays`; sonst 422), und die aktiven Schlüssel bleiben innerhalb
  `[ApiKeySettings] MaxKeysPerUser` (409 `conflict`). Anlegen und Widerrufen stehen im Audit (`access.apikey.create`,
  `.revoke`, `via: api`).
- Eine Schlüssel-Antwort enthält nie das Geheimnis, seinen Hash oder sein Salt; das Token eines neuen Schlüssels wird
  einmal geliefert.
- Ein Schlüssel eines anderen Benutzers ergibt 404, wie ein unbekannter.
- **Der zweite Faktor wird über die API nie angefasst** (Regel des Eigentümers: 2FA nur im Webformular). Passwort- und
  E-Mail-Änderungen sind noch nicht in diesem Bereich; wenn sie kommen, antwortet ein Konto mit 2FA
  `web_form_required`.
- Einstellungen sind nur die aus `PreferenceList[]` (standardmäßig keine); jeder andere Name ergibt 400.

## Fehler

| HTTP | `code` | Wann |
|---|---|---|
| 400 | `bad_request` | eine Einstellung außerhalb von `PreferenceList[]` |
| 401 | `unauthorized` | nicht angemeldet |
| 403 | `forbidden` / `insufficient_scope` | Schlüssel mit einem API-Schlüssel anlegen; ein Benutzer, der keine Schlüssel anlegen darf; eine Mutation mit einem Nur-Lese-Schlüssel |
| 404 | `not_found` | ein Schlüssel, der nicht dem Benutzer gehört |
| 409 | `conflict` | schon `MaxKeysPerUser` aktive Schlüssel |
| 422 | `invalid` | ein Scope, den der Benutzer nicht vergeben darf, eine nicht angebotene Laufzeit, ein leerer Name, ein unbekannter Siteaccess |

## Als Nächstes in diesem Bereich

Profil ändern, Avatar (mit den signierten Uploads des Medien-Bereichs), E-Mail-Änderung mit Bestätigung,
Passwortänderung (für 2FA-Konten mit `web_form_required` abgelehnt), Sitzungen, DSGVO-Export und Löschanfragen (mit dem
Jobs-Bereich).

## Tests

`tests/tests/kernel/classes/api/expApiAccountOperationsTest.php`.

## Verwandte Seiten

- [Authentifizierung](authentifizierung.md)
- [Funktionsbereiche: Operationen auf dem Vertrag](funktionsbereiche.md)
