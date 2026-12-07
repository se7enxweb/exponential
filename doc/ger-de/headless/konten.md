# Konten (Selbstbedienung)

**Worum es geht.** Der Bereich `account` ([Funktionsbereiche](funktionsbereiche.md)) gibt dem Frontend eines
angemeldeten Benutzers die Selbstbedienung, die es braucht, über den API-Vertrag: als wer die Anfrage handelt, Profil
und Bild, die E-Mail-Adresse, das Passwort, die Sitzungen, die Einstellungen, die eine Site der API öffnet, die eigenen
API-Schlüssel (auflisten, anlegen, widerrufen) sowie Datenexport und Löschanträge (DSGVO).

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
- **Der zweite Faktor wird über die API nie angefasst** (Regel des Eigentümers: 2FA nur im Webformular). Passwort,
  E-Mail-Adresse und Löschanfrage verlangen das aktuelle Passwort, werden mit einem API-Schlüssel abgelehnt (403
  `forbidden`) und für ein Konto mit zweistufiger Anmeldung (403 `web_form_required`).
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

## Passwort und Sitzungen

| Operation | REST | Was |
|---|---|---|
| `account.password.change` | `POST /api/content/v1/account/password` | `currentPassword`, `newPassword`; es gelten die Passwortregeln der Konsole |
| `account.sessions.list` | `GET /api/content/v1/account/sessions` | die laufenden Sitzungen, die aktuelle zuerst: `id`, `current`, `label`, `browser`, `os`, `device`, `method`, `siteaccess`, `ip` (so gekürzt, wie die Site sie speichert), `country`, `created`, `lastActive`, `remember` |
| `account.sessions.revoke` | `DELETE /api/content/v1/account/sessions/{id}` | beendet eine Sitzung |
| `account.sessions.revokeOthers` | `POST /api/content/v1/account/sessions/revoke-others` | beendet alle außer dieser |

Ein Passwort wird nie mit einem API-Schlüssel geändert (403 `forbidden`), nie für ein Konto mit Zwei-Schritt-Anmeldung
(403 `web_form_required`: die API berührt den zweiten Faktor nie) und nicht im Demo-Modus für ein geschütztes Konto. Ein
falsches aktuelles Passwort ergibt 403 `wrong_password` und wird protokolliert, ein schwaches 422 mit den verletzten
Regeln. Die Sitzungen sind die der Sitzungsverfolgung des Kernels; die volle Adresse und der User-Agent werden nie
geliefert.

## Profil und Bild

| Operation | REST | GraphQL | Was |
|---|---|---|---|
| `account.profile.get` | `GET /api/content/v1/account/profile` | `accountProfileGet` | die Felder des eigenen Objekts (`identifier`, `name`, `datatype`, `value`, `editable`), Bildfeld und Bild |
| `account.profile.update` | `PATCH /api/content/v1/account/profile` `{fields: [{identifier, value}]}` | `accountProfileUpdate` | Felder aus `ProfileFieldList[]` ändern, als neue Version veröffentlicht; liefert das Profil |
| `account.avatar.set` | `PUT /api/content/v1/account/avatar` `{name, data, alternativeText?}` | `accountAvatarSet` | ein neues Bild (JPEG, PNG, GIF oder WebP, `data` Base64) im Bildfeld `AvatarField` |
| `account.avatar.delete` | `DELETE /api/content/v1/account/avatar` | `accountAvatarDelete` | das Bild entfernen |

- Felder werden nur geliefert, wo die Feldregeln der API sie erlauben (`expApiOperationCall::fieldShown()`,
  graphql.ini `HiddenFieldList[]`, `HiddenDatatypeList[]` ...); das Konto selbst (`ezuser`), Passwörter und die
  Zwei-Faktor-Einrichtung (`sevenxauthentication2fa`) nie, was immer diese Regeln sagen. Ein Bildfeld wird als Adresse seines Originals geliefert.
- Geändert werden nur Felder aus `[AccountApiSettings] ProfileFieldList[]` (standardmäßig keine), und nur
  textartige Datentypen: `ezstring`, `eztext`, `ezinteger`, `ezfloat`, `ezboolean` (`0`/`1`), `ezurl` (http oder
  https), `ezemail`. Ein Wert wird geprüft, bevor etwas geschrieben wird (eine Zeile und Länge bei `ezstring`, Zahlen,
  keine Steuerzeichen, Pflichtfeld nicht leer): 422 `invalid` mit `errors`, nichts geändert.
- Profil und Bild ändern braucht die Richtlinie `user/selfedit` (wie die Seite *Mein Konto bearbeiten*); ohne sie
  werden die Operationen nicht aufgeführt.
- Ein Bild hat höchstens `AvatarMaxBytes` (standardmäßig 2 MiB), die Grenze des Klassenattributs und graphql.ini
  `MaxUploadSize`; es durchläuft die Upload-Prüfungen der API (`UploadCheckList[]`) und die Bildprüfungen des Kernels.
  Kein Bildfeld: 409 `not_configured`.
- Login und E-Mail-Adresse sind keine Profilfelder: die Adresse ändert `account.email.change`.

## E-Mail-Adresse

`account.email.change` (`POST /api/content/v1/account/email` `{currentPassword, newEmail}`) beantragt eine neue
Adresse wie jeder andere Weg (`expMailAddressChange`): mit `mailpreferences.ini [EmailChangeSettings] Confirm=enabled`
(Standard) geht ein Bestätigungslink an die neue Adresse, die alte wird benachrichtigt, und das Konto behält seine
Adresse, bis der Link aufgerufen wird (`status: pending_confirmation`); mit `Confirm=disabled` ändert sie sich sofort
(`changed`). Die Antwort zeigt die neue Adresse maskiert. Es gelten die Adressregeln der Konsole (gültig; mit
`RequireUniqueEmail` keine Adresse eines anderen Kontos): 422 `invalid`. Ein falsches aktuelles Passwort ergibt 403
`wrong_password` und wird als fehlgeschlagene erneute Anmeldung protokolliert (`access.session.reauth.failed`).

## Datenexport und Löschung (DSGVO)

| Operation | REST | Was |
|---|---|---|
| `account.gdpr.export` | `GET /api/content/v1/account/gdpr/export` | `{format, exported, account}`: `account` ist das Konto, wie `exp:user:export` es schreibt: `id`, `login`, `email`, `first_name`, `last_name`, `name`, `enabled`, `states`, `groups`, `main_group`, `last_visit`, `login_count`; nie ein Passwort oder sein Hash |
| `account.gdpr.deletion.status` | `GET /api/content/v1/account/gdpr/deletion` | ob eine Anfrage offen ist, wann sie gestellt wurde und wann sie fällig ist |
| `account.gdpr.deletion.request` | `POST /api/content/v1/account/gdpr/deletion` `{currentPassword, confirmLogin}` | die Löschung des Kontos beantragen; das Login noch einmal getippt |
| `account.gdpr.deletion.cancel` | `DELETE /api/content/v1/account/gdpr/deletion` | sie zurückziehen, bevor sie fällig ist |

Der Export ist die Zeile von `exp:user:export` (`expUserBulk::export()`), kein zweiter Export; das Lesen wird als
`access.view.sensitive` protokolliert. Auch die Löschung hat keinen eigenen Code: eine Anfrage wird gemerkt (eine
Zeile in `ezsite_data`, `expAccountDeletion`), das Konto funktioniert weiter, und nach der Bedenkzeit führt der
Cronjob `accountdeletions.php` (Gruppe `infrequent`, oder `php runcronjobs.php accountdeletions`) sie als Benutzer
aus `[UserSettings] UserCreatorID` über die Wege der Administration aus:

```ini
[AccountApiSettings]
# disabled (Standard: die Lösch-Operationen werden nicht angeboten), deactivate oder remove
SelfDeletion=deactivate
DeletionCoolingOffDays=14
```

- `deactivate`: "Deaktivieren und verschieben" (`expUserDeactivation`, braucht `site.ini [UserSettings]
  DeactivateAndMove=enabled` und die Gruppe für deaktivierte Konten): deaktiviert und verschoben, ein Administrator
  kann es rückgängig machen.
- `remove`: das Entfernen der Administration (`expUserManager::delete()`, protokolliert als `access.user.remove`),
  endgültig.

Ein geschütztes Konto (anonym, der Ersteller, das Administratorkonto) und der letzte Administrator ergeben 409
`protected` und werden nie entfernt; Anfrage und Rücknahme werden protokolliert (`access.user.deletion.request`,
`access.user.deletion.cancel`). Eine erneute Anfrage behält das erste Datum.

## Ereignisse

`account.updated` (`fields`: die geänderten Feldnamen, `email` für eine geänderte Adresse) und
`account.gdpr.requested` (`action`: requested oder cancelled, `due`) sind für einen Empfänger erklärt: nur der Benutzer
des Kontos hört sie, über den GraphQL-Subscription-Stream oder `events.feed`; sie gehen **nie an einen Webhook**.

## Fehler der späteren Operationen

| HTTP | `code` | Wann |
|---|---|---|
| 400 | `bad_request` | ein Bild, dessen `data` nicht base64 ist |
| 403 | `forbidden` | ein API-Schlüssel bei E-Mail-Änderung oder Löschung |
| 404 | `not_found` | die Lösch-Operationen, solange `SelfDeletion=disabled` gilt (sie werden nicht angeboten) |
| 403 | `web_form_required` | ein Konto mit zweistufiger Anmeldung |
| 403 | `wrong_password` | das aktuelle Passwort ist falsch |
| 409 | `not_configured` | kein Bildfeld; `deactivate` ohne DeactivateAndMove |
| 409 | `protected` | Löschung eines geschützten Kontos oder des letzten Administrators |
| 422 | `invalid` / `too_large` / `refused` | ein Feld oder Wert nicht erlaubt, ein Bild zu groß oder kein Bild, ein Workflow hat das Veröffentlichen angehalten |

## Tests

`tests/tests/kernel/classes/api/expApiAccountOperationsTest.php`.

## Verwandte Seiten

- [Authentifizierung](authentifizierung.md)
- [Funktionsbereiche: Operationen auf dem Vertrag](funktionsbereiche.md)
