# Schautext (`display_text`)

Ein Block-Custom-Tag der Familie layout, seit 6.0.15, eingeschaltet mit `[CustomTagSettings] EnabledLibraryTags[]`. Eine kurze Aussage in sehr großer Schrift, etwa eine Kernbotschaft.

Das Format jedes Teils: [Referenz der Custom-Tag-Definition](../referenz/custom-tag-definition.md); die Familie: [Übersicht](README.md).

## Definition

```ini
[display_text]
Label=Display text
Description=A short statement set in very large type, such as a key message.
Family=layout
Since=6.0.15
Icon=display
CustomAttributes[]
CustomAttributes[]=size
AttributeType[size]=select
AttributeDefault[size]=large
AttributeOptions[size]=large;xlarge;huge
AttributeLabel[size]=Size
Contains=inline
StyleSheets[]
StyleSheets[]=customtags/layout.css
```

## Gespeicherte Form (ezxml)

Der Tag im gespeicherten Rich Text, seine Attribute im Namensraum `custom:` (§12 der Referenz):

```xml
<paragraph><custom name="display_text" custom:size="large">Text</custom></paragraph>
```

## Von Hand schreiben

In der vereinfachten XML-Eingabe (Importe, die REST- und GraphQL-Content-APIs, `exp:content`-Skripte), ohne das Präfix:

```xml
<custom name="display_text" size="large">Text</custom>
```

Ein ungültiger Wert wird abgelehnt; zum Beispiel

```xml
<custom name="display_text" size="purple">x</custom>
```

ergibt (in der Sprache der Oberfläche)

> Custom tag 'display_text' at /section/paragraph[1]/custom[1]: The attribute 'size' must be one of: large, xlarge, huge.

## Mit dem Online-Editor einfügen

1. Setzen Sie den Cursor an die Stelle, an die der Tag kommt.
2. Wählen Sie in der Werkzeugleiste die Custom-Tag-Schaltfläche, dann **Schautext**.
3. Füllen Sie den Dialog aus und wählen Sie **OK**. Ein Doppelklick auf den Tag öffnet den Dialog erneut.

| Attribut | Typ | Feld im Dialog | Pflicht |
|---|---|---|---|
| `size` | select | Auswahlliste: large, xlarge, huge (Standard large) | nein |

Der Dialog zeigt diese Felder in dieser Reihenfolge; sein Screenshot (`images/display_text-dialog.png`) kommt hinzu, sobald eine Site 6.0.15 ausführt.

## Ausgaben

Das HTML, das jede Ausgabe für das gespeicherte Beispiel oben erhält (ohne die Stylesheet- und Skript-Links, die im Web einmal pro Text ausgegeben werden):

**Web**

```html
<p class="exp-tag exp-tag-display-text exp-tag-display-text--size-large" data-exp-tag="display_text">Text</p>
```

**E-Mail**

```html
<p class="exp-tag exp-tag-display-text exp-tag-display-text--size-large" data-exp-tag="display_text">Text</p>
```

**Druck und PDF**

```html
<p class="exp-tag exp-tag-display-text exp-tag-display-text--size-large" data-exp-tag="display_text">Text</p>
```

**API** (`customTags` des Rich-Text-Felds in REST und GraphQL, neben dem HTML):

```json
[
  {
    "name": "display_text",
    "tag": "display_text",
    "library": true,
    "inline": false,
    "attributes": [
      {
        "name": "size",
        "type": "select",
        "value": "large"
      }
    ],
    "errors": [],
    "text": "Text",
    "children": []
  }
]
```
