# Spalte (`column`)

Ein Block-Custom-Tag der Familie layout, seit 6.0.15, eingeschaltet mit `[CustomTagSettings] EnabledLibraryTags[]`. Eine Spalte eines Spaltenlayouts.

Das Format jedes Teils: [Referenz der Custom-Tag-Definition](../referenz/custom-tag-definition.md); die Familie: [Übersicht](README.md).

## Definition

```ini
[column]
Label=Column
Description=One column of a columns layout.
Family=layout
Since=6.0.15
Icon=layout-split
CustomAttributes[]
CustomAttributes[]=alignment
AttributeType[alignment]=select
AttributeDefault[alignment]=stretch
AttributeOptions[alignment]=start;center;end;stretch
AttributeLabel[alignment]=Vertical alignment
Contains=block
StyleSheets[]
StyleSheets[]=customtags/layout.css
```

## Gespeicherte Form (ezxml)

Der Tag im gespeicherten Rich Text, seine Attribute im Namensraum `custom:` (§12 der Referenz):

```xml
<paragraph><custom name="columns" custom:count="two"><paragraph><custom name="column"><paragraph>First column.</paragraph></custom></paragraph><paragraph><custom name="column"><paragraph>Second column.</paragraph></custom></paragraph></custom></paragraph>
```

## Von Hand schreiben

In der vereinfachten XML-Eingabe (Importe, die REST- und GraphQL-Content-APIs, `exp:content`-Skripte), ohne das Präfix:

```xml
<custom name="columns" count="two"><paragraph><custom name="column"><paragraph>First column.</paragraph></custom></paragraph><paragraph><custom name="column"><paragraph>Second column.</paragraph></custom></paragraph></custom>
```

Ein Attribut, das der Tag nicht hat, wird abgelehnt; zum Beispiel

```xml
<custom name="column" colour="red"><paragraph>x</paragraph></custom>
```

ergibt (in der Sprache der Oberfläche)

> Attribute 'custom:colour' is not allowed in <custom> element.

## Mit dem Online-Editor einfügen

1. Setzen Sie den Cursor an die Stelle, an die der Tag kommt.
2. Wählen Sie in der Werkzeugleiste die Custom-Tag-Schaltfläche, dann **Spalte**.
3. Füllen Sie den Dialog aus und wählen Sie **OK**. Ein Doppelklick auf den Tag öffnet den Dialog erneut.

| Attribut | Typ | Feld im Dialog | Pflicht |
|---|---|---|---|
| `alignment` | select | Auswahlliste: start, center, end, stretch (Standard stretch) | nein |

Der Dialog zeigt diese Felder in dieser Reihenfolge; sein Screenshot (`images/column-dialog.png`) kommt hinzu, sobald eine Site 6.0.15 ausführt.

## Ausgaben

Das HTML, das jede Ausgabe für das gespeicherte Beispiel oben erhält (ohne die Stylesheet- und Skript-Links, die im Web einmal pro Text ausgegeben werden):

**Web**

```html
<div class="exp-tag exp-tag-columns exp-tag-columns--count-two exp-tag-columns--ratio-equal exp-tag-columns--gap-medium" data-exp-tag="columns">
<div class="exp-tag exp-tag-column exp-tag-column--align-" data-exp-tag="column"><p>First column.</p></div>

<div class="exp-tag exp-tag-column exp-tag-column--align-" data-exp-tag="column"><p>Second column.</p></div>
</div>
```

**E-Mail**

```html
<div class="exp-tag exp-tag-columns exp-tag-columns--count-two exp-tag-columns--ratio-equal exp-tag-columns--gap-medium" data-exp-tag="columns">
<div class="exp-tag exp-tag-column exp-tag-column--align-" data-exp-tag="column"><p>First column.</p></div>

<div class="exp-tag exp-tag-column exp-tag-column--align-" data-exp-tag="column"><p>Second column.</p></div>
</div>
```

**Druck und PDF**

```html
<div class="exp-tag exp-tag-columns exp-tag-columns--count-two exp-tag-columns--ratio-equal exp-tag-columns--gap-medium" data-exp-tag="columns">
<div class="exp-tag exp-tag-column exp-tag-column--align-" data-exp-tag="column"><p>First column.</p></div>

<div class="exp-tag exp-tag-column exp-tag-column--align-" data-exp-tag="column"><p>Second column.</p></div>
</div>
```

**API** (`customTags` des Rich-Text-Felds in REST und GraphQL, neben dem HTML):

```json
[
  {
    "name": "columns",
    "tag": "columns",
    "library": true,
    "inline": false,
    "attributes": [
      {
        "name": "count",
        "type": "select",
        "value": "two"
      },
      {
        "name": "ratio",
        "type": "select",
        "value": "equal"
      },
      {
        "name": "gap",
        "type": "select",
        "value": "medium"
      }
    ],
    "errors": [],
    "text": "First column. Second column.",
    "children": [
      {
        "name": "column",
        "tag": "column",
        "library": true,
        "inline": false,
        "attributes": [],
        "errors": [],
        "text": "First column.",
        "children": []
      },
      {
        "name": "column",
        "tag": "column",
        "library": true,
        "inline": false,
        "attributes": [],
        "errors": [],
        "text": "Second column.",
        "children": []
      }
    ]
  }
]
```
