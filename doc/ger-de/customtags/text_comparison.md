# Textgegenüberstellung (`text_comparison`)

Ein Block-Custom-Tag der Familie layout, seit 6.0.15, eingeschaltet mit `[CustomTagSettings] EnabledLibraryTags[]`. Eine alte und eine neue Fassung nebeneinander, wie in einer Synopse von Änderungen. Setzen Sie die alte Fassung zuerst und die neue danach.

Das Format jedes Teils: [Referenz der Custom-Tag-Definition](../referenz/custom-tag-definition.md); die Familie: [Übersicht](README.md).

## Definition

```ini
[text_comparison]
Label=Text comparison
Description=An old and a new wording side by side, as in a synopsis of amendments.
Family=layout
Since=6.0.15
Icon=layout-split
CustomAttributes[]
CustomAttributes[]=old_label
CustomAttributes[]=new_label
AttributeType[old_label]=text
AttributeMax[old_label]=60
AttributeLabel[old_label]=Label of the old version
AttributeType[new_label]=text
AttributeMax[new_label]=60
AttributeLabel[new_label]=Label of the new version
Contains=block
StyleSheets[]
StyleSheets[]=customtags/layout.css
```

## Gespeicherte Form (ezxml)

Der Tag im gespeicherten Rich Text, seine Attribute im Namensraum `custom:` (§12 der Referenz):

```xml
<paragraph><custom name="text_comparison"><paragraph>Text</paragraph></custom></paragraph>
```

## Von Hand schreiben

In der vereinfachten XML-Eingabe (Importe, die REST- und GraphQL-Content-APIs, `exp:content`-Skripte), ohne das Präfix:

```xml
<custom name="text_comparison"><paragraph>Text</paragraph></custom>
```

Ein ungültiger Wert wird abgelehnt; zum Beispiel

```xml
<custom name="text_comparison" old_label="xxxxxxxxxxxx..."><paragraph>x</paragraph></custom>  <!-- 70 Zeichen -->
```

ergibt (in der Sprache der Oberfläche)

> Custom tag 'text_comparison' at /section/paragraph[1]/custom[1]: The attribute 'old_label' must be at most 60 characters long.

## Mit dem Online-Editor einfügen

1. Setzen Sie den Cursor an die Stelle, an die der Tag kommt.
2. Wählen Sie in der Werkzeugleiste die Custom-Tag-Schaltfläche, dann **Textgegenüberstellung**.
3. Füllen Sie den Dialog aus und wählen Sie **OK**. Ein Doppelklick auf den Tag öffnet den Dialog erneut.

| Attribut | Typ | Feld im Dialog | Pflicht |
|---|---|---|---|
| `old_label` | text | Textfeld (Beschriftung der alten Fassung, höchstens 60 Zeichen) | nein |
| `new_label` | text | Textfeld (Beschriftung der neuen Fassung, höchstens 60 Zeichen) | nein |

- `old_label`: Standard: „Alte Fassung“.
- `new_label`: Standard: „Neue Fassung“.

Der Dialog zeigt diese Felder in dieser Reihenfolge; sein Screenshot (`images/text_comparison-dialog.png`) kommt hinzu, sobald eine Site 6.0.15 ausführt.

## Ausgaben

Das HTML, das jede Ausgabe für das gespeicherte Beispiel oben erhält (ohne die Stylesheet- und Skript-Links, die im Web einmal pro Text ausgegeben werden):

**Web**

```html
<div class="exp-tag exp-tag-text-comparison" data-exp-tag="text_comparison"><p class="exp-tag-text-comparison__label exp-tag-text-comparison__label--old">Old version</p><p class="exp-tag-text-comparison__label exp-tag-text-comparison__label--new">New version</p><p>Text</p></div>
```

**E-Mail**

```html
<div class="exp-tag exp-tag-text-comparison" data-exp-tag="text_comparison"><p class="exp-tag-text-comparison__label exp-tag-text-comparison__label--old">Old version</p><p class="exp-tag-text-comparison__label exp-tag-text-comparison__label--new">New version</p><p>Text</p></div>
```

**Druck und PDF**

```html
<div class="exp-tag exp-tag-text-comparison" data-exp-tag="text_comparison"><p class="exp-tag-text-comparison__label exp-tag-text-comparison__label--old">Old version</p><p class="exp-tag-text-comparison__label exp-tag-text-comparison__label--new">New version</p><p>Text</p></div>
```

**API** (`customTags` des Rich-Text-Felds in REST und GraphQL, neben dem HTML):

```json
[
  {
    "name": "text_comparison",
    "tag": "text_comparison",
    "library": true,
    "inline": false,
    "attributes": [
      {
        "name": "old_label",
        "type": "text",
        "value": null
      },
      {
        "name": "new_label",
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
