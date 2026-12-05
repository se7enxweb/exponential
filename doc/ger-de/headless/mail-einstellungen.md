# E-Mail-Einstellungen und Einwilligung

**Worum es geht.** Der Bereich `mailpreferences` ([Funktionsbereiche](funktionsbereiche.md)) bringt die
E-Mail-Einstellungen und Einwilligungen einer Person in den Vertrag: ein Frontend zeichnet seine eigene
Einstellungsseite und bedient die Links in Mails.

| Operation | REST (unter `/api/content/v1/mailpreferences`) | GraphQL | Was |
|---|---|---|---|
| `mailpreferences.get` | `GET /preferences[?token=]` | `mailpreferencesGet` | Adresse (maskiert), Hauptschalter, Sperrliste und jede Kategorie mit `state` (`on`, `off`, `pending`), `frequency`, `essential`, `doubleOptIn` |
| `mailpreferences.set` | `POST /preferences` | `mailpreferencesSet` | `{token?, master?, categories, frequencies}`; antwortet mit `changes` |
| `mailpreferences.unsubscribeAll` | `POST /unsubscribe` | `mailpreferencesUnsubscribeAll` | keine optionale Mail mehr, Adresse auf die Sperrliste |
| `mailpreferences.requestLink` | `POST /link` | `mailpreferencesRequestLink` | "Link zusenden"; dieselbe Antwort für jede Adresse |

**Wer.** Der angemeldete Benutzer oder wer das Token eines Links aus einer Mail hat. Ohne beides 401; ein ungültiges
oder abgelaufenes Token 401 `link_invalid`. Öffentliche Operationen mit Scope `read`: sie ändern nur die eigenen
Einstellungen.

**Dieselben Regeln wie die Einstellungsseite.** Doppeltes Opt-in macht eine Kategorie `pending` und schickt die
Bestätigungsmail; wesentliche Kategorien sind immer an (422 mit dem Feld); jede Änderung steht im Einwilligungsprotokoll
mit der Quelle `page` oder `link` und dem Wortlaut "Exponential API".

**Standardmäßig aus.** Pro Siteaccess einschalten:

```ini
[ApiOperationSettings]
EnabledSetList[]=mailpreferences
```
