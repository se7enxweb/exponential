---
title: fetch( 'usernotification', 'notices' )
audience: developer, admin
category: examples
summary: "Die Fetch-Funktion notices des Moduls usernotification: 5 Parameter, 0 erforderlich."
keywords: Fetch-Funktion, fetch, usernotification, notices, fetch function, template
type: generated
generated: exp:help:examples
---
# fetch( 'usernotification', 'notices' )

Definiert in `kernel/usernotification/function_definition.php`; sie ruft `expUserNotificationFunctionCollection::fetchNotices()` auf (`kernel/classes/usernotification/expusernotificationfunctioncollection.php`).

## Parameter

| Parameter | Typ | Erforderlich | Standard |
|---|---|---|---|
| `limit` | integer | nein | `10` |
| `offset` | integer | nein | `0` |
| `state` | string | nein | `'all'` |
| `type` | string | nein | `''` |
| `source` | string | nein | `''` |

## Beispiel

In einem Template (die Werte sind Platzhalter vom Typ des jeweiligen Parameters):

```tpl
{def $result = fetch( 'usernotification', 'notices', hash( 'limit', 10 ) )}
{* mit jedem Parameter *}
{def $all = fetch( 'usernotification', 'notices', hash( 'limit', 10,
                                                   'offset', 0,
                                                   'state', 'all',
                                                   'type', 'type',
                                                   'source', 'source' ) )}
```

In PHP dieselbe Funktion über den Function-Handler (`lib/ezutils/classes/ezfunctionhandler.php`):

```php
$result = eZFunctionHandler::execute( 'usernotification', 'notices', array( 'limit' => 1 ) );
```

## Siehe auch

- [Alle Fetch-Funktionen von usernotification](README.md)
- [Die Ansichten des Moduls usernotification](../../modulansichten/usernotification/README.md)
- [Der Template-Operator fetch](../../template-operatoren/fetch.md)

---

Erzeugt von `./console exp:help:examples --language=ger-de` aus `kernel/usernotification/function_definition.php`, `kernel/classes/usernotification/expusernotificationfunctioncollection.php`. Bearbeiten Sie diese Seite nicht: Ändern Sie die Quelle oder die deutsche Übersetzung und erzeugen Sie sie neu ([wie](../../README.md#so-entstehen-die-generierten-seiten)). Freie Dokumentation: [GFDL 1.3 oder später](../../../hilfe/freie-dokumentation.md).
