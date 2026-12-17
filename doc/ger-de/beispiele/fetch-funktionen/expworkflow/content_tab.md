---
title: fetch( 'expworkflow', 'content_tab' )
audience: developer, admin
category: examples
summary: "Die Fetch-Funktion content_tab des Moduls expworkflow: 1 Parameter, 1 erforderlich."
keywords: Fetch-Funktion, fetch, expworkflow, content_tab, fetch function, template
type: generated
generated: exp:help:examples
---
# fetch( 'expworkflow', 'content_tab' )

Definiert in `extension/expworkflow/modules/expworkflow/function_definition.php`; sie ruft `expWorkflowFunctionCollection::fetchContentTab()` auf (`extension/expworkflow/classes/expworkflowfunctioncollection.php`).
Operationstyp: read.

## Parameter

| Parameter | Typ | Erforderlich | Standard |
|---|---|---|---|
| `object_id` | integer | ja |  |

## Beispiel

In einem Template (die Werte sind Platzhalter vom Typ des jeweiligen Parameters):

```tpl
{def $result = fetch( 'expworkflow', 'content_tab', hash( 'object_id', 1 ) )}
```

In PHP dieselbe Funktion über den Function-Handler (`lib/ezutils/classes/ezfunctionhandler.php`):

```php
$result = eZFunctionHandler::execute( 'expworkflow', 'content_tab', array( 'object_id' => 1 ) );
```

## In einem ausgelieferten Template

Die erste Verwendung in den Templates dieser Installation, `extension/expworkflow/design/admin4/templates/tabs/expworkflow.tpl` Zeile 27:

```tpl
{def $tab_data = fetch( 'expworkflow', 'content_tab', hash( 'object_id', $node.contentobject_id ) )}
```

## Siehe auch

- [Alle Fetch-Funktionen von expworkflow](README.md)
- [Die Ansichten des Moduls expworkflow](../../modulansichten/expworkflow/README.md)
- [Der Template-Operator fetch](../../template-operatoren/fetch.md)

---

Erzeugt von `./console exp:help:examples --language=ger-de` aus `extension/expworkflow/modules/expworkflow/function_definition.php`, `extension/expworkflow/classes/expworkflowfunctioncollection.php`. Bearbeiten Sie diese Seite nicht: Ändern Sie die Quelle oder die deutsche Übersetzung und erzeugen Sie sie neu ([wie](../../README.md#so-entstehen-die-generierten-seiten)). Freie Dokumentation: [GFDL 1.3 oder später](../../../hilfe/freie-dokumentation.md).
