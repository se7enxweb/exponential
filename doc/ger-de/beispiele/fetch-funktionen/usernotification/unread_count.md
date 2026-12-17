---
title: fetch( 'usernotification', 'unread_count' )
audience: developer, admin
category: examples
summary: "Die Fetch-Funktion unread_count des Moduls usernotification: 0 Parameter, 0 erforderlich."
keywords: Fetch-Funktion, fetch, usernotification, unread_count, fetch function, template
type: generated
generated: exp:help:examples
---
# fetch( 'usernotification', 'unread_count' )

Definiert in `kernel/usernotification/function_definition.php`; sie ruft `expUserNotificationFunctionCollection::fetchUnreadCount()` auf (`kernel/classes/usernotification/expusernotificationfunctioncollection.php`).

## Parameter

Keine.

## Beispiel

In einem Template (die Werte sind Platzhalter vom Typ des jeweiligen Parameters):

```tpl
{def $result = fetch( 'usernotification', 'unread_count' )}
```

In PHP dieselbe Funktion über den Function-Handler (`lib/ezutils/classes/ezfunctionhandler.php`):

```php
$result = eZFunctionHandler::execute( 'usernotification', 'unread_count', array() );
```

## Siehe auch

- [Alle Fetch-Funktionen von usernotification](README.md)
- [Die Ansichten des Moduls usernotification](../../modulansichten/usernotification/README.md)
- [Der Template-Operator fetch](../../template-operatoren/fetch.md)

---

Erzeugt von `./console exp:help:examples --language=ger-de` aus `kernel/usernotification/function_definition.php`, `kernel/classes/usernotification/expusernotificationfunctioncollection.php`. Bearbeiten Sie diese Seite nicht: Ändern Sie die Quelle oder die deutsche Übersetzung und erzeugen Sie sie neu ([wie](../../README.md#so-entstehen-die-generierten-seiten)). Freie Dokumentation: [GFDL 1.3 oder später](../../../hilfe/freie-dokumentation.md).
