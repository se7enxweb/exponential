---
title: fetch( 'encryption', 'exact_match' )
audience: developer, admin
category: examples
summary: "Die Fetch-Funktion exact_match des Moduls encryption: 3 Parameter, 1 erforderlich."
keywords: Fetch-Funktion, fetch, encryption, exact_match, fetch function, template
type: generated
generated: exp:help:examples
---
# fetch( 'encryption', 'exact_match' )

Definiert in `kernel/encryption/function_definition.php`; sie ruft `expEncryptionSearch::fetchExactMatch()` auf (`kernel/classes/encryption/expencryptionsearch.php`).

## Parameter

| Parameter | Typ | Erforderlich | Standard |
|---|---|---|---|
| `value` | string | ja |  |
| `class_attribute` | integer | nein | `false` |
| `limit` | integer | nein | `100` |

## Beispiel

In einem Template (die Werte sind Platzhalter vom Typ des jeweiligen Parameters):

```tpl
{def $result = fetch( 'encryption', 'exact_match', hash( 'value', 'value' ) )}
{* mit jedem Parameter *}
{def $all = fetch( 'encryption', 'exact_match', hash( 'value', 'value',
                                                 'class_attribute', 1,
                                                 'limit', 100 ) )}
```

In PHP dieselbe Funktion über den Function-Handler (`lib/ezutils/classes/ezfunctionhandler.php`):

```php
$result = eZFunctionHandler::execute( 'encryption', 'exact_match', array( 'value' => 'value' ) );
```

## Siehe auch

- [Alle Fetch-Funktionen von encryption](README.md)
- [Die Ansichten des Moduls encryption](../../modulansichten/encryption/README.md)
- [Der Template-Operator fetch](../../template-operatoren/fetch.md)

---

Erzeugt von `./console exp:help:examples --language=ger-de` aus `kernel/encryption/function_definition.php`, `kernel/classes/encryption/expencryptionsearch.php`. Bearbeiten Sie diese Seite nicht: Ändern Sie die Quelle oder die deutsche Übersetzung und erzeugen Sie sie neu ([wie](../../README.md#so-entstehen-die-generierten-seiten)). Freie Dokumentation: [GFDL 1.3 oder später](../../../hilfe/freie-dokumentation.md).
