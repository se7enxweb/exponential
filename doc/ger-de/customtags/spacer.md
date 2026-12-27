# Abstandhalter (`spacer`)

Ein Block-Custom-Tag der Familie layout, seit 6.0.15, eingeschaltet mit `[CustomTagSettings] EnabledLibraryTags[]`. Leerer vertikaler Raum zwischen zwei Blöcken.

Das Format jedes Teils: [Referenz der Custom-Tag-Definition](../referenz/custom-tag-definition.md); die Familie: [Übersicht](README.md).

## Definition

```ini
[spacer]
Label=Spacer
Description=Empty vertical space between two blocks.
Family=layout
Since=6.0.15
Icon=arrows-vertical
CustomAttributes[]
CustomAttributes[]=size
AttributeType[size]=select
AttributeDefault[size]=medium
AttributeOptions[size]=small;medium;large;xlarge
AttributeLabel[size]=Size
Contains=none
StyleSheets[]
StyleSheets[]=customtags/layout.css
```

## Gespeicherte Form (ezxml)

Der Tag im gespeicherten Rich Text, seine Attribute im Namensraum `custom:` (§12 der Referenz):

```xml
<paragraph><custom name="spacer" custom:size="medium"></custom></paragraph>
```

## Von Hand schreiben

In der vereinfachten XML-Eingabe (Importe, die REST- und GraphQL-Content-APIs, `exp:content`-Skripte), ohne das Präfix:

```xml
<custom name="spacer" size="medium"></custom>
```

Ein ungültiger Wert wird abgelehnt; zum Beispiel

```xml
<custom name="spacer" size="purple"></custom>
```

ergibt (in der Sprache der Oberfläche)

> Custom tag 'spacer' at /section/paragraph[1]/custom[1]: The attribute 'size' must be one of: small, medium, large, xlarge.

## Mit dem Online-Editor einfügen

1. Setzen Sie den Cursor an die Stelle, an die der Tag kommt.
2. Wählen Sie in der Werkzeugleiste die Custom-Tag-Schaltfläche, dann **Abstandhalter**.
3. Füllen Sie den Dialog aus und wählen Sie **OK**. Ein Doppelklick auf den Tag öffnet den Dialog erneut.

| Attribut | Typ | Feld im Dialog | Pflicht |
|---|---|---|---|
| `size` | select | Auswahlliste: small, medium, large, xlarge (Standard medium) | nein |

Der Dialog zeigt diese Felder in dieser Reihenfolge; sein Screenshot (`images/spacer-dialog.png`) kommt hinzu, sobald eine Site 6.0.15 ausführt.

## Ausgaben

Das HTML, das jede Ausgabe für das gespeicherte Beispiel oben erhält (ohne die Stylesheet- und Skript-Links, die im Web einmal pro Text ausgegeben werden):

**Web**

```html
<div class="exp-tag exp-tag-spacer exp-tag-spacer--size-medium" data-exp-tag="spacer" aria-hidden="true"></div>
```

**E-Mail**

```html
<div class="exp-tag exp-tag-spacer exp-tag-spacer--size-medium" data-exp-tag="spacer" aria-hidden="true"></div>
```

**Druck und PDF**

```html
<div class="exp-tag exp-tag-spacer exp-tag-spacer--size-medium" data-exp-tag="spacer" aria-hidden="true"></div>
```

**API** (`customTags` des Rich-Text-Felds in REST und GraphQL, neben dem HTML):

```json
[
  {
    "name": "spacer",
    "tag": "spacer",
    "library": true,
    "inline": false,
    "attributes": [
      {
        "name": "size",
        "type": "select",
        "value": "medium"
      }
    ],
    "errors": [],
    "text": "",
    "children": []
  }
]
```
