# Hinweiskasten (`callout`)

Ein Block-Custom-Tag der Familie layout, seit 6.0.15 in der Standardauswahl. Ein hervorgehobener Hinweis, der auf einen Tipp, eine Warnung oder eine andere Information aufmerksam macht: ein `<aside role="note">`, benannt durch seine Überschrift, wenn er eine hat. Seine Art ist eine Modifikatorklasse (`exp-tag-callout--warning`), gestaltet mit den Design-Tokens.

Das Format jedes Teils: [Referenz der Custom-Tag-Definition](../referenz/custom-tag-definition.md).

## Definition

```ini
[callout]
Label=Callout
Description=A highlighted note that draws attention to a tip, a warning or other information.
Family=layout
Since=6.0.15
Icon=info-circle
InDefaultSet=true
CustomAttributes[]
CustomAttributes[]=variant
CustomAttributes[]=title
AttributeType[variant]=select
AttributeOptions[variant]=info;tip;warning;danger;success
AttributeDefault[variant]=info
AttributeLabel[variant]=Kind
AttributeOptionLabel[variant/info]=Information
AttributeOptionLabel[variant/tip]=Tip
AttributeOptionLabel[variant/warning]=Warning
AttributeOptionLabel[variant/danger]=Danger
AttributeOptionLabel[variant/success]=Success
AttributeType[title]=text
AttributeMax[title]=120
AttributeLabel[title]=Heading
Contains=block
AllowedChildren[]
SearchText[]
SearchText[]=title
```

## Gespeicherte Form (ezxml)

Der Tag im gespeicherten Rich Text, seine Attribute im Namensraum `custom:` (§12 der Referenz):

```xml
<paragraph><custom name="callout" custom:title="Before you start" custom:variant="warning"><paragraph>Back up the database first.</paragraph></custom></paragraph>
```

## Von Hand schreiben

In der vereinfachten XML-Eingabe (Importe, die REST- und GraphQL-Content-APIs, `exp:content`-Skripte), ohne das Präfix:

```xml
<custom name="callout" variant="warning" title="Before you start"><paragraph>Back up the database first.</paragraph></custom>
```

Ein ungültiger Wert wird abgelehnt; zum Beispiel

```xml
<custom name="callout" variant="purple"><paragraph>x</paragraph></custom>
```

ergibt

> Custom tag 'callout' at /section/paragraph[1]/custom[1]: The attribute 'variant' must be one of: info, tip, warning, danger, success.

Auf Deutsch:

> Custom Tag 'callout' an /section/paragraph[1]/custom[1]: Das Attribut „variant“ muss einer dieser Werte sein: info, tip, warning, danger, success.

## Mit dem Online-Editor einfügen

1. Setzen Sie den Cursor an die Stelle, an die der Tag kommt.
2. Wählen Sie in der Werkzeugleiste die Custom-Tag-Schaltfläche, dann **Callout**.
3. Füllen Sie den Dialog aus und wählen Sie **OK**. Ein Doppelklick auf den Tag öffnet den Dialog erneut.

| Attribut | Typ | Feld im Dialog | Pflicht |
|---|---|---|---|
| `variant` | select | Auswahlliste: Information, Tipp, Warnung, Gefahr, Erfolg (Standard Information), Beschriftungen übersetzt | nein |
| `title` | text | Textfeld (Heading, höchstens 120 Zeichen) | nein |

Der Dialog zeigt diese Felder in dieser Reihenfolge; sein Screenshot (`images/callout-dialog.png`) kommt hinzu, sobald eine Site 6.0.15 ausführt.

## Ausgaben

Das HTML, das jede Ausgabe für das gespeicherte Beispiel oben erhält (ohne die Stylesheet- und Skript-Links, die im Web einmal pro Text ausgegeben werden):

**Web**

```html
<aside class="exp-tag exp-tag-callout exp-tag-callout--warning" data-exp-tag="callout" role="note" aria-labelledby="exp-tag-callout-1"><p class="exp-tag-callout__title" id="exp-tag-callout-1">Before you start</p><div class="exp-tag-callout__body"><p>Back up the database first.</p></div></aside>
```

**E-Mail**

```html
<aside class="exp-tag exp-tag-callout exp-tag-callout--warning" data-exp-tag="callout" role="note" aria-labelledby="exp-tag-callout-1"><p class="exp-tag-callout__title" id="exp-tag-callout-1">Before you start</p><div class="exp-tag-callout__body"><p>Back up the database first.</p></div></aside>
```

**Druck und PDF**

```html
<aside class="exp-tag exp-tag-callout exp-tag-callout--warning" data-exp-tag="callout" role="note" aria-labelledby="exp-tag-callout-1"><p class="exp-tag-callout__title" id="exp-tag-callout-1">Before you start</p><div class="exp-tag-callout__body"><p>Back up the database first.</p></div></aside>
```

**API** (`customTags` des Rich-Text-Felds in REST und GraphQL, neben dem HTML):

```json
[
  {
    "name": "callout",
    "tag": "callout",
    "library": true,
    "inline": false,
    "attributes": [
      {
        "name": "variant",
        "type": "select",
        "value": "warning"
      },
      {
        "name": "title",
        "type": "text",
        "value": "Before you start"
      }
    ],
    "errors": [],
    "text": "Back up the database first.",
    "children": []
  }
]
```
