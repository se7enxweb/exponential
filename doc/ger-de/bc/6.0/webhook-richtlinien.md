# Webhooks bekommen eigene Richtlinienfunktionen: webhook/read und webhook/manage

Lesen Sie diese Seite, wenn Sie eine Installation aktualisieren, die Webhooks nutzt (graphql.ini `[GraphQLWebhooks]`),
Rollen `graphql/administrate` gibt oder API-Schlüssel mit dem Scope `webhooks` erzeugt. Die Webhooks selbst erklären
[Ereignisse und Webhooks](../../headless/ereignisse-und-webhooks.md) und [Die Webhooks-API](../../headless/webhooks-api.md).

## Kurz

| | |
|---|---|
| Was sich ändert | Ein neues Kernel-Modul `webhook` (ohne Ansichten) mit den Richtlinienfunktionen `webhook/read` (Endpunkte, ihr Zustand, das Zustellprotokoll, die Ereignisarten sehen) und `webhook/manage` (hinzufügen, ändern, entfernen, ein neues Signiergeheimnis, testen, Zustellungen erneut senden; schließt `webhook/read` ein). Setup > GraphQL (Abschnitt Webhooks) und der Bereich `webhooks` der API prüfen sie statt allein `graphql/administrate`. `rest.ini [ApiKeySettings] Scopes[webhooks]` ist `webhook/manage,graphql/administrate`: die Richtlinie eines Scopes darf jetzt Alternativen nennen, durch Kommas getrennt; eine davon genügt. |
| Wen es betrifft | Rollen mit `graphql/playground`, aber ohne `graphql/administrate`: sie sehen den Abschnitt Webhooks von Setup > GraphQL nicht mehr (er zeigt Adressen der Endpunkte und das Zustellprotokoll); geben Sie ihnen `webhook/read`. Überschreibungen von `design:graphql/playground.tpl` (neue Variablen `can_read_webhooks`, `can_manage_webhooks`). Überschreibungen, die `Scopes[webhooks]` setzen. |
| Was bleibt | **Wer `graphql/administrate` hat, verliert nichts**: er behält beide neuen Funktionen (`expGraphQLWebhooks::mayRead()`, `mayManage()`), auf der Seite, in der API und für den Scope `webhooks`. `exp:graphql:webhooks` läuft auf der Konsole wie bisher. |
| Wie prüfen | Rollen und Richtlinien listet das Modul `webhook` mit `read` und `manage`; bei eingeschaltetem Bereich nennt `/api/operations` eines Benutzers mit nur `webhook/read` `webhooks.list`, `get`, `deliveries`, `eventKinds` und keine Änderung. |
| Was tun | Für die meisten Installationen nichts. Um die Webhooks jemandem ohne den Rest von `graphql/administrate` zu geben, `webhook/read` oder `webhook/manage` vergeben (und `graphql/playground`, um die Seite zu öffnen). INI- und Template-Caches leeren, PHP-FPM neu laden, Velocity neu starten (`exp:velocity deploy`). |

## Wer was darf

| | `webhook/read` | `webhook/manage` | `graphql/administrate` |
|---|---|---|---|
| Den Abschnitt Webhooks von Setup > GraphQL sehen | ja | ja | ja |
| Dort hinzufügen, ändern, testen, entfernen | nein | ja | ja |
| `webhooks.list`, `get`, `deliveries`, `eventKinds` | ja | ja | ja |
| `webhooks.test`, `create`, `update`, `delete`, `secret.rotate`, `replay` | nein | ja | ja |
| Einen Schlüssel mit dem Scope `webhooks` erzeugen | nein | ja | ja |
| Der Rest von Setup > GraphQL (API schalten, Schlüssel aller Benutzer, der Cache) | nein | nein | ja |

Die Seite selbst öffnet weiterhin mit `graphql/playground`. Eine Rolle, die nur die Webhooks verwalten soll, bekommt
`graphql/playground` und `webhook/manage`.

## Eine Überschreibung von Scopes[webhooks]

Eine `settings/override/rest.ini.append.php` mit `Scopes[webhooks]=graphql/administrate` funktioniert weiter: die
bisherigen Inhaber behalten den Scope, aber eine Rolle mit nur `webhook/manage` kann keinen solchen Schlüssel erzeugen.
Entfernen Sie die Zeile oder schreiben Sie `Scopes[webhooks]=webhook/manage,graphql/administrate`.

## Abkündigung

`graphql/administrate` als Richtlinie der Webhooks bleibt aus Kompatibilitätsgründen. Eine spätere Hauptversion kann es
aus `mayRead()`, `mayManage()` und `Scopes[webhooks]` entfernen; das wird vorher im Changelog und auf dieser Seite
angekündigt.
