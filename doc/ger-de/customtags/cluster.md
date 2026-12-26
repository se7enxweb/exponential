# Gruppe (`cluster`)

Ein Block-Custom-Tag der Familie layout, seit 6.0.15, eingeschaltet mit `[CustomTagSettings] EnabledLibraryTags[]`. Kleine Elemente in einer Reihe, die bei Platzmangel in die nächste Zeile umbrechen.

Das Format jedes Teils: [Referenz der Custom-Tag-Definition](../referenz/custom-tag-definition.md); die Familie: [Übersicht](README.md).

## Definition

```ini
[cluster]
Label=Cluster
Description=Small items in a row that wrap onto the next line when space runs out.
Family=layout
Since=6.0.15
Icon=cluster
CustomAttributes[]
CustomAttributes[]=justify
CustomAttributes[]=gap
AttributeType[justify]=select
AttributeDefault[justify]=start
AttributeOptions[justify]=start;center;end;between
AttributeLabel[justify]=Distribution
AttributeType[gap]=select
AttributeDefault[gap]=medium
AttributeOptions[gap]=none;small;medium;large
AttributeLabel[gap]=Spacing
Contains=block
StyleSheets[]
StyleSheets[]=customtags/layout.css
```

## Gespeicherte Form (ezxml)

Der Tag im gespeicherten Rich Text, seine Attribute im Namensraum `custom:` (§12 der Referenz):

```xml
<paragraph><custom name="cluster" custom:justify="start" custom:gap="medium"><paragraph>Text</paragraph></custom></paragraph>
```

## Von Hand schreiben

In der vereinfachten XML-Eingabe (Importe, die REST- und GraphQL-Content-APIs, `exp:content`-Skripte), ohne das Präfix:

```xml
<custom name="cluster" justify="start" gap="medium"><paragraph>Text</paragraph></custom>
```

Ein ungültiger Wert wird abgelehnt; zum Beispiel

```xml
<custom name="cluster" justify="purple"><paragraph>x</paragraph></custom>
```

ergibt (in der Sprache der Oberfläche)

> Custom tag 'cluster' at /section/paragraph[1]/custom[1]: The attribute 'justify' must be one of: start, center, end, between.

## Mit dem Online-Editor einfügen

1. Setzen Sie den Cursor an die Stelle, an die der Tag kommt.
2. Wählen Sie in der Werkzeugleiste die Custom-Tag-Schaltfläche, dann **Gruppe**.
3. Füllen Sie den Dialog aus und wählen Sie **OK**. Ein Doppelklick auf den Tag öffnet den Dialog erneut.

| Attribut | Typ | Feld im Dialog | Pflicht |
|---|---|---|---|
| `justify` | select | Auswahlliste: start, center, end, between (Standard start) | nein |
| `gap` | select | Auswahlliste: none, small, medium, large (Standard medium) | nein |

- `gap`: Abstand zwischen den Teilen.

Der Dialog zeigt diese Felder in dieser Reihenfolge; sein Screenshot (`images/cluster-dialog.png`) kommt hinzu, sobald eine Site 6.0.15 ausführt.

## Ausgaben

Das HTML, das jede Ausgabe für das gespeicherte Beispiel oben erhält (ohne die Stylesheet- und Skript-Links, die im Web einmal pro Text ausgegeben werden):

**Web**

```html
<div class="exp-tag exp-tag-cluster exp-tag-cluster--justify-start exp-tag-cluster--gap-medium" data-exp-tag="cluster"><p>Text</p></div>
```

**E-Mail**

```html
<div class="exp-tag exp-tag-cluster exp-tag-cluster--justify-start exp-tag-cluster--gap-medium" data-exp-tag="cluster"><p>Text</p></div>
```

**Druck und PDF**

```html
<div class="exp-tag exp-tag-cluster exp-tag-cluster--justify-start exp-tag-cluster--gap-medium" data-exp-tag="cluster"><p>Text</p></div>
```

**API** (`customTags` des Rich-Text-Felds in REST und GraphQL, neben dem HTML):

```json
[
  {
    "name": "cluster",
    "tag": "cluster",
    "library": true,
    "inline": false,
    "attributes": [
      {
        "name": "justify",
        "type": "select",
        "value": "start"
      },
      {
        "name": "gap",
        "type": "select",
        "value": "medium"
      }
    ],
    "errors": [],
    "text": "Text",
    "children": []
  }
]
```
