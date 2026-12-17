---
title: fetch( 'layout', 'page_layout' )
audience: developer, admin
category: examples
summary: "Die Fetch-Funktion page_layout des Moduls layout: 4 Parameter, 1 erforderlich."
keywords: Fetch-Funktion, fetch, layout, page_layout, fetch function, template
type: generated
generated: exp:help:examples
---
# fetch( 'layout', 'page_layout' )

Definiert in `kernel/layout/function_definition.php`; sie ruft `expLayoutSetPage::fetchPageLayout()` auf (`kernel/classes/explayoutsetpage.php`).
Operationstyp: read.

## Parameter

| Parameter | Typ | Erforderlich | Standard |
|---|---|---|---|
| `node_id` | integer | ja |  |
| `view_mode` | string | nein | `false` |
| `layout_set` | string | nein | `false` |
| `values` | boolean | nein | `true` |

## Beispiel

In einem Template (die Werte sind Platzhalter vom Typ des jeweiligen Parameters):

```tpl
{def $result = fetch( 'layout', 'page_layout', hash( 'node_id', 1 ) )}
{* mit jedem Parameter *}
{def $all = fetch( 'layout', 'page_layout', hash( 'node_id', 1,
                                             'view_mode', 'view_mode',
                                             'layout_set', 'layout_set',
                                             'values', true() ) )}
```

In PHP dieselbe Funktion über den Function-Handler (`lib/ezutils/classes/ezfunctionhandler.php`):

```php
$result = eZFunctionHandler::execute( 'layout', 'page_layout', array( 'node_id' => 1 ) );
```

## In einem ausgelieferten Template

Die erste Verwendung in den Templates dieser Installation, `design/standard/templates/layout_set/page_body.tpl` Zeile 12:

```tpl
{if and( $lsb_node_id|gt( 0 ), is_set( $module_result.errorNumber )|not )}{set $lsb_layout = fetch( 'layout', 'page_layout', hash( 'node_id', $lsb_node_id, 'view_mode', $lsb_view_mode, 'layout_set', $lsb_set, 'values', false() ) )}{/if}
```

## Siehe auch

- [Alle Fetch-Funktionen von layout](README.md)
- [Die Ansichten des Moduls layout](../../modulansichten/layout/README.md)
- [Der Template-Operator fetch](../../template-operatoren/fetch.md)

---

Erzeugt von `./console exp:help:examples --language=ger-de` aus `kernel/layout/function_definition.php`, `kernel/classes/explayoutsetpage.php`. Bearbeiten Sie diese Seite nicht: Ändern Sie die Quelle oder die deutsche Übersetzung und erzeugen Sie sie neu ([wie](../../README.md#so-entstehen-die-generierten-seiten)). Freie Dokumentation: [GFDL 1.3 oder später](../../../hilfe/freie-dokumentation.md).
