# Sprachhinweis (`language_notice`)

Ein Block-Custom-Tag der Familie layout, seit 6.0.15, eingeschaltet mit `[CustomTagSettings] EnabledLibraryTags[]`. Sagt, dass ein Text nur in einer Sprache vorliegt, maschinell übersetzt wurde oder als Übersetzung veraltet sein kann.

Das Format jedes Teils: [Referenz der Custom-Tag-Definition](../referenz/custom-tag-definition.md); die Familie: [Übersicht](README.md).

## Definition

```ini
[language_notice]
Label=Language notice
Description=Says that a text is only available in one language, was machine-translated or may be outdated as a translation.
Family=layout
Since=6.0.15
Icon=translate
CustomAttributes[]
CustomAttributes[]=kind
CustomAttributes[]=url
AttributeType[kind]=select
AttributeDefault[kind]=machine_translated
AttributeOptions[kind]=only_language;machine_translated;outdated_translation
AttributeLabel[kind]=Kind
AttributeType[url]=text
AttributeLabel[url]=Address of the original
Contains=block
StyleSheets[]
StyleSheets[]=customtags/layout.css
```

## Gespeicherte Form (ezxml)

Der Tag im gespeicherten Rich Text, seine Attribute im Namensraum `custom:` (§12 der Referenz):

```xml
<paragraph><custom name="language_notice" custom:kind="machine_translated"><paragraph>Text</paragraph></custom></paragraph>
```

## Von Hand schreiben

In der vereinfachten XML-Eingabe (Importe, die REST- und GraphQL-Content-APIs, `exp:content`-Skripte), ohne das Präfix:

```xml
<custom name="language_notice" kind="machine_translated"><paragraph>Text</paragraph></custom>
```

Ein ungültiger Wert wird abgelehnt; zum Beispiel

```xml
<custom name="language_notice" kind="purple"><paragraph>x</paragraph></custom>
```

ergibt (in der Sprache der Oberfläche)

> Custom tag 'language_notice' at /section/paragraph[1]/custom[1]: The attribute 'kind' must be one of: only_language, machine_translated, outdated_translation.

## Mit dem Online-Editor einfügen

1. Setzen Sie den Cursor an die Stelle, an die der Tag kommt.
2. Wählen Sie in der Werkzeugleiste die Custom-Tag-Schaltfläche, dann **Sprachhinweis**.
3. Füllen Sie den Dialog aus und wählen Sie **OK**. Ein Doppelklick auf den Tag öffnet den Dialog erneut.

| Attribut | Typ | Feld im Dialog | Pflicht |
|---|---|---|---|
| `kind` | select | Auswahlliste: only_language, machine_translated, outdated_translation (Standard machine_translated) | nein |
| `url` | text | Textfeld (Adresse des Originals) | nein |

Der Dialog zeigt diese Felder in dieser Reihenfolge; sein Screenshot (`images/language_notice-dialog.png`) kommt hinzu, sobald eine Site 6.0.15 ausführt.

## Ausgaben

Das HTML, das jede Ausgabe für das gespeicherte Beispiel oben erhält (ohne die Stylesheet- und Skript-Links, die im Web einmal pro Text ausgegeben werden):

**Web**

```html
<aside class="exp-tag exp-tag-language-notice exp-tag-language-notice--kind-machine_translated" data-exp-tag="language_notice" role="note"><p class="exp-tag-language-notice__text">This text was translated by machine.</p><div class="exp-tag-language-notice__body"><p>Text</p></div></aside>
```

**E-Mail**

```html
<aside class="exp-tag exp-tag-language-notice exp-tag-language-notice--kind-machine_translated" data-exp-tag="language_notice" role="note"><p class="exp-tag-language-notice__text">This text was translated by machine.</p><div class="exp-tag-language-notice__body"><p>Text</p></div></aside>
```

**Druck und PDF**

```html
<aside class="exp-tag exp-tag-language-notice exp-tag-language-notice--kind-machine_translated" data-exp-tag="language_notice" role="note"><p class="exp-tag-language-notice__text">This text was translated by machine.</p><div class="exp-tag-language-notice__body"><p>Text</p></div></aside>
```

**API** (`customTags` des Rich-Text-Felds in REST und GraphQL, neben dem HTML):

```json
[
  {
    "name": "language_notice",
    "tag": "language_notice",
    "library": true,
    "inline": false,
    "attributes": [
      {
        "name": "kind",
        "type": "select",
        "value": "machine_translated"
      },
      {
        "name": "url",
        "type": "text",
        "value": null
      }
    ],
    "errors": [],
    "text": "Text",
    "children": []
  }
]
```
