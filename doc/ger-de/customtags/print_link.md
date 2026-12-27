# Drucken-Schaltfläche (`print_link`)

Ein Block-Custom-Tag der Familie layout, seit 6.0.15, eingeschaltet mit `[CustomTagSettings] EnabledLibraryTags[]`. Eine Schaltfläche, die den Druckdialog des Browsers für die Seite öffnet. Das Modul `customtags/print_link.js` verbessert ihn nur; ohne es ist er lesbar.

Das Format jedes Teils: [Referenz der Custom-Tag-Definition](../referenz/custom-tag-definition.md); die Familie: [Übersicht](README.md).

## Definition

```ini
[print_link]
Label=Print button
Description=A button that opens the print dialog of the browser for the page.
Family=layout
Since=6.0.15
Icon=printer
CustomAttributes[]
CustomAttributes[]=label
AttributeType[label]=text
AttributeMax[label]=60
AttributeLabel[label]=Button text
Contains=none
Interactive=true
JavaScript[]
JavaScript[]=customtags/print_link.js
StyleSheets[]
StyleSheets[]=customtags/layout.css
Outputs[]
Outputs[]=email
Outputs[]=print
```

## Gespeicherte Form (ezxml)

Der Tag im gespeicherten Rich Text, seine Attribute im Namensraum `custom:` (§12 der Referenz):

```xml
<paragraph><custom name="print_link"></custom></paragraph>
```

## Von Hand schreiben

In der vereinfachten XML-Eingabe (Importe, die REST- und GraphQL-Content-APIs, `exp:content`-Skripte), ohne das Präfix:

```xml
<custom name="print_link"></custom>
```

Ein ungültiger Wert wird abgelehnt; zum Beispiel

```xml
<custom name="print_link" label="xxxxxxxxxxxx..."></custom>  <!-- 70 Zeichen -->
```

ergibt (in der Sprache der Oberfläche)

> Custom tag 'print_link' at /section/paragraph[1]/custom[1]: The attribute 'label' must be at most 60 characters long.

## Mit dem Online-Editor einfügen

1. Setzen Sie den Cursor an die Stelle, an die der Tag kommt.
2. Wählen Sie in der Werkzeugleiste die Custom-Tag-Schaltfläche, dann **Drucken-Schaltfläche**.
3. Füllen Sie den Dialog aus und wählen Sie **OK**. Ein Doppelklick auf den Tag öffnet den Dialog erneut.

| Attribut | Typ | Feld im Dialog | Pflicht |
|---|---|---|---|
| `label` | text | Textfeld (Schaltflächentext, höchstens 60 Zeichen) | nein |

- `label`: Standard: „Diese Seite drucken“.

Der Dialog zeigt diese Felder in dieser Reihenfolge; sein Screenshot (`images/print_link-dialog.png`) kommt hinzu, sobald eine Site 6.0.15 ausführt.

## Ausgaben

Das HTML, das jede Ausgabe für das gespeicherte Beispiel oben erhält (ohne die Stylesheet- und Skript-Links, die im Web einmal pro Text ausgegeben werden):

**Web**

```html
<p class="exp-tag exp-tag-print-link" data-exp-tag="print_link"><button type="button" class="exp-tag-print-link__button" hidden>Print this page</button></p>
```

**E-Mail**

```html
(leer)
```

**Druck und PDF**

```html
(leer)
```

**API** (`customTags` des Rich-Text-Felds in REST und GraphQL, neben dem HTML):

```json
[
  {
    "name": "print_link",
    "tag": "print_link",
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
    "text": "",
    "children": []
  }
]
```
