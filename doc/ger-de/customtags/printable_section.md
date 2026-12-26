# Druckbarer Abschnitt (`printable_section`)

Ein Block-Custom-Tag der Familie layout, seit 6.0.15, eingeschaltet mit `[CustomTagSettings] EnabledLibraryTags[]`. Ein Abschnitt mit einer Schaltfläche, die nur diesen Abschnitt druckt, etwa ein Formular oder eine Wegbeschreibung. Das Modul `customtags/printable_section.js` verbessert ihn nur; ohne es ist er lesbar.

Das Format jedes Teils: [Referenz der Custom-Tag-Definition](../referenz/custom-tag-definition.md); die Familie: [Übersicht](README.md).

## Definition

```ini
[printable_section]
Label=Printable section
Description=A passage with a button that prints only this passage, such as a form, a recipe card or directions.
Family=layout
Since=6.0.15
Icon=print-section
CustomAttributes[]
CustomAttributes[]=label
AttributeType[label]=text
AttributeMax[label]=60
AttributeLabel[label]=Button text
Contains=block
JavaScript[]
JavaScript[]=customtags/printable_section.js
StyleSheets[]
StyleSheets[]=customtags/layout.css
```

## Gespeicherte Form (ezxml)

Der Tag im gespeicherten Rich Text, seine Attribute im Namensraum `custom:` (§12 der Referenz):

```xml
<paragraph><custom name="printable_section"><paragraph>Text</paragraph></custom></paragraph>
```

## Von Hand schreiben

In der vereinfachten XML-Eingabe (Importe, die REST- und GraphQL-Content-APIs, `exp:content`-Skripte), ohne das Präfix:

```xml
<custom name="printable_section"><paragraph>Text</paragraph></custom>
```

Ein ungültiger Wert wird abgelehnt; zum Beispiel

```xml
<custom name="printable_section" label="xxxxxxxxxxxx..."><paragraph>x</paragraph></custom>  <!-- 70 Zeichen -->
```

ergibt (in der Sprache der Oberfläche)

> Custom tag 'printable_section' at /section/paragraph[1]/custom[1]: The attribute 'label' must be at most 60 characters long.

## Mit dem Online-Editor einfügen

1. Setzen Sie den Cursor an die Stelle, an die der Tag kommt.
2. Wählen Sie in der Werkzeugleiste die Custom-Tag-Schaltfläche, dann **Druckbarer Abschnitt**.
3. Füllen Sie den Dialog aus und wählen Sie **OK**. Ein Doppelklick auf den Tag öffnet den Dialog erneut.

| Attribut | Typ | Feld im Dialog | Pflicht |
|---|---|---|---|
| `label` | text | Textfeld (Schaltflächentext, höchstens 60 Zeichen) | nein |

- `label`: Standard: „Diesen Abschnitt drucken“.

Der Dialog zeigt diese Felder in dieser Reihenfolge; sein Screenshot (`images/printable_section-dialog.png`) kommt hinzu, sobald eine Site 6.0.15 ausführt.

## Ausgaben

Das HTML, das jede Ausgabe für das gespeicherte Beispiel oben erhält (ohne die Stylesheet- und Skript-Links, die im Web einmal pro Text ausgegeben werden):

**Web**

```html
<div class="exp-tag exp-tag-printable-section" data-exp-tag="printable_section"><button type="button" class="exp-tag-printable-section__button" hidden>Print this section</button><div class="exp-tag-printable-section__body"><p>Text</p></div></div>
```

**E-Mail**

```html
<div class="exp-tag exp-tag-printable-section" data-exp-tag="printable_section"><button type="button" class="exp-tag-printable-section__button" hidden>Print this section</button><div class="exp-tag-printable-section__body"><p>Text</p></div></div>
```

**Druck und PDF**

```html
<div class="exp-tag exp-tag-printable-section" data-exp-tag="printable_section"><button type="button" class="exp-tag-printable-section__button" hidden>Print this section</button><div class="exp-tag-printable-section__body"><p>Text</p></div></div>
```

**API** (`customTags` des Rich-Text-Felds in REST und GraphQL, neben dem HTML):

```json
[
  {
    "name": "printable_section",
    "tag": "printable_section",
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
    "text": "Text",
    "children": []
  }
]
```
