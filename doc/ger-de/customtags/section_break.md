# Abschnittswechsel (`section_break`)

Ein Block-Custom-Tag der Familie layout, seit 6.0.15, eingeschaltet mit `[CustomTagSettings] EnabledLibraryTags[]`. Ein dekorativer Wechsel, etwa drei Sternchen, der einen Szenen- oder Themenwechsel markiert.

Das Format jedes Teils: [Referenz der Custom-Tag-Definition](../referenz/custom-tag-definition.md); die Familie: [Übersicht](README.md).

## Definition

```ini
[section_break]
Label=Section break
Description=A decorative break, such as three asterisks, that marks a change of scene or topic.
Family=layout
Since=6.0.15
Icon=asterism
CustomAttributes[]
CustomAttributes[]=symbol
AttributeType[symbol]=select
AttributeDefault[symbol]=dinkus
AttributeOptions[symbol]=dinkus;asterism;fleuron;line
AttributeLabel[symbol]=Symbol
Contains=none
StyleSheets[]
StyleSheets[]=customtags/layout.css
```

## Gespeicherte Form (ezxml)

Der Tag im gespeicherten Rich Text, seine Attribute im Namensraum `custom:` (§12 der Referenz):

```xml
<paragraph><custom name="section_break" custom:symbol="dinkus"></custom></paragraph>
```

## Von Hand schreiben

In der vereinfachten XML-Eingabe (Importe, die REST- und GraphQL-Content-APIs, `exp:content`-Skripte), ohne das Präfix:

```xml
<custom name="section_break" symbol="dinkus"></custom>
```

Ein ungültiger Wert wird abgelehnt; zum Beispiel

```xml
<custom name="section_break" symbol="purple"></custom>
```

ergibt (in der Sprache der Oberfläche)

> Custom tag 'section_break' at /section/paragraph[1]/custom[1]: The attribute 'symbol' must be one of: dinkus, asterism, fleuron, line.

## Mit dem Online-Editor einfügen

1. Setzen Sie den Cursor an die Stelle, an die der Tag kommt.
2. Wählen Sie in der Werkzeugleiste die Custom-Tag-Schaltfläche, dann **Abschnittswechsel**.
3. Füllen Sie den Dialog aus und wählen Sie **OK**. Ein Doppelklick auf den Tag öffnet den Dialog erneut.

| Attribut | Typ | Feld im Dialog | Pflicht |
|---|---|---|---|
| `symbol` | select | Auswahlliste: dinkus, asterism, fleuron, line (Standard dinkus) | nein |

Der Dialog zeigt diese Felder in dieser Reihenfolge; sein Screenshot (`images/section_break-dialog.png`) kommt hinzu, sobald eine Site 6.0.15 ausführt.

## Ausgaben

Das HTML, das jede Ausgabe für das gespeicherte Beispiel oben erhält (ohne die Stylesheet- und Skript-Links, die im Web einmal pro Text ausgegeben werden):

**Web**

```html
<div class="exp-tag exp-tag-section-break exp-tag-section-break--symbol-dinkus" data-exp-tag="section_break" role="separator" aria-label="Section break"></div>
```

**E-Mail**

```html
<div class="exp-tag exp-tag-section-break exp-tag-section-break--symbol-dinkus" data-exp-tag="section_break" role="separator" aria-label="Section break"></div>
```

**Druck und PDF**

```html
<div class="exp-tag exp-tag-section-break exp-tag-section-break--symbol-dinkus" data-exp-tag="section_break" role="separator" aria-label="Section break"></div>
```

**API** (`customTags` des Rich-Text-Felds in REST und GraphQL, neben dem HTML):

```json
[
  {
    "name": "section_break",
    "tag": "section_break",
    "library": true,
    "inline": false,
    "attributes": [
      {
        "name": "symbol",
        "type": "select",
        "value": "dinkus"
      }
    ],
    "errors": [],
    "text": "",
    "children": []
  }
]
```
