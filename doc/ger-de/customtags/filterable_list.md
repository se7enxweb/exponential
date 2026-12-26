# Filterbare Liste (`filterable_list`)

Ein Block-Custom-Tag der Familie layout, seit 6.0.15, eingeschaltet mit `[CustomTagSettings] EnabledLibraryTags[]`. Eine lange Liste mit Suchfeld, die nur die Einträge zeigt, die zur Eingabe des Lesers passen. Legen Sie eine Aufzählung oder nummerierte Liste hinein. Das Modul `customtags/filterable_list.js` verbessert ihn nur; ohne es ist er lesbar.

Das Format jedes Teils: [Referenz der Custom-Tag-Definition](../referenz/custom-tag-definition.md); die Familie: [Übersicht](README.md).

## Definition

```ini
[filterable_list]
Label=Filterable list
Description=A long list with a search field that shows only the items that match what the reader types.
Family=layout
Since=6.0.15
Icon=filter
CustomAttributes[]
CustomAttributes[]=label
AttributeType[label]=text
AttributeMax[label]=60
AttributeLabel[label]=Field label
Contains=block
JavaScript[]
JavaScript[]=customtags/filterable_list.js
StyleSheets[]
StyleSheets[]=customtags/layout.css
```

## Gespeicherte Form (ezxml)

Der Tag im gespeicherten Rich Text, seine Attribute im Namensraum `custom:` (§12 der Referenz):

```xml
<paragraph><custom name="filterable_list"><ul><li><paragraph>Apple</paragraph></li><li><paragraph>Banana</paragraph></li></ul></custom></paragraph>
```

## Von Hand schreiben

In der vereinfachten XML-Eingabe (Importe, die REST- und GraphQL-Content-APIs, `exp:content`-Skripte), ohne das Präfix:

```xml
<custom name="filterable_list"><ul><li><paragraph>Apple</paragraph></li><li><paragraph>Banana</paragraph></li></ul></custom>
```

Ein ungültiger Wert wird abgelehnt; zum Beispiel

```xml
<custom name="filterable_list" label="xxxxxxxxxxxx..."><paragraph>x</paragraph></custom>  <!-- 70 Zeichen -->
```

ergibt (in der Sprache der Oberfläche)

> Custom tag 'filterable_list' at /section/paragraph[1]/custom[1]: The attribute 'label' must be at most 60 characters long.

## Mit dem Online-Editor einfügen

1. Setzen Sie den Cursor an die Stelle, an die der Tag kommt.
2. Wählen Sie in der Werkzeugleiste die Custom-Tag-Schaltfläche, dann **Filterbare Liste**.
3. Füllen Sie den Dialog aus und wählen Sie **OK**. Ein Doppelklick auf den Tag öffnet den Dialog erneut.

| Attribut | Typ | Feld im Dialog | Pflicht |
|---|---|---|---|
| `label` | text | Textfeld (Feldbeschriftung, höchstens 60 Zeichen) | nein |

- `label`: Standard: „Filtern“.

Der Dialog zeigt diese Felder in dieser Reihenfolge; sein Screenshot (`images/filterable_list-dialog.png`) kommt hinzu, sobald eine Site 6.0.15 ausführt.

## Ausgaben

Das HTML, das jede Ausgabe für das gespeicherte Beispiel oben erhält (ohne die Stylesheet- und Skript-Links, die im Web einmal pro Text ausgegeben werden):

**Web**

```html
<div class="exp-tag exp-tag-filterable-list" data-exp-tag="filterable_list" data-exp-label="Filter" data-exp-none="No matches">
<ul>

<li>Apple</li>

<li>Banana</li>

</ul>
</div>
```

**E-Mail**

```html
<div class="exp-tag exp-tag-filterable-list" data-exp-tag="filterable_list" data-exp-label="Filter" data-exp-none="No matches">
<ul>

<li>Apple</li>

<li>Banana</li>

</ul>
</div>
```

**Druck und PDF**

```html
<div class="exp-tag exp-tag-filterable-list" data-exp-tag="filterable_list" data-exp-label="Filter" data-exp-none="No matches">
<ul>

<li>Apple</li>

<li>Banana</li>

</ul>
</div>
```

**API** (`customTags` des Rich-Text-Felds in REST und GraphQL, neben dem HTML):

```json
[
  {
    "name": "filterable_list",
    "tag": "filterable_list",
    "library": true,
    "inline": false,
    "attributes": [
      {
        "name": "label",
        "type": "text",
        "value": null
      }
    ],
    "errors": [],
    "text": "Apple Banana",
    "children": []
  }
]
```
