# Karte (`card`)

Ein Block-Custom-Tag der Familie layout, seit 6.0.15 in der Standardauswahl. Eine in sich geschlossene Karte mit Überschrift und Text, wahlweise als Ganzes verlinkt. Die ganze Karte ist nur über den Titel-Link klickbar, Screenreader hören also einen Link.

Das Format jedes Teils: [Referenz der Custom-Tag-Definition](../referenz/custom-tag-definition.md); die Familie: [Übersicht](README.md).

## Definition

```ini
[card]
Label=Card
Description=A self-contained card with a heading and text, optionally linked as a whole.
Family=layout
Since=6.0.15
Icon=card-text
InDefaultSet=true
CustomAttributes[]
CustomAttributes[]=title
CustomAttributes[]=eyebrow
CustomAttributes[]=url
CustomAttributes[]=variant
AttributeType[title]=text
AttributeRequired[title]=true
AttributeMax[title]=120
AttributeLabel[title]=Title
AttributeType[eyebrow]=text
AttributeMax[eyebrow]=60
AttributeLabel[eyebrow]=Label above the title
AttributeType[url]=text
AttributeLabel[url]=Address
AttributeType[variant]=select
AttributeDefault[variant]=bordered
AttributeOptions[variant]=bordered;raised;tinted
AttributeLabel[variant]=Style
Contains=block
StyleSheets[]
StyleSheets[]=customtags/layout.css
SearchText[]
SearchText[]=title
```

## Gespeicherte Form (ezxml)

Der Tag im gespeicherten Rich Text, seine Attribute im Namensraum `custom:` (§12 der Referenz):

```xml
<paragraph><custom name="card" custom:title="Title" custom:variant="bordered"><paragraph>Text</paragraph></custom></paragraph>
```

## Von Hand schreiben

In der vereinfachten XML-Eingabe (Importe, die REST- und GraphQL-Content-APIs, `exp:content`-Skripte), ohne das Präfix:

```xml
<custom name="card" title="Title" variant="bordered"><paragraph>Text</paragraph></custom>
```

Ein ungültiger Wert wird abgelehnt; zum Beispiel

```xml
<custom name="card" variant="purple"><paragraph>x</paragraph></custom>
```

ergibt (in der Sprache der Oberfläche)

> Custom tag 'card' at /section/paragraph[1]/custom[1]: The attribute 'variant' must be one of: bordered, raised, tinted.

## Mit dem Online-Editor einfügen

1. Setzen Sie den Cursor an die Stelle, an die der Tag kommt.
2. Wählen Sie in der Werkzeugleiste die Custom-Tag-Schaltfläche, dann **Karte**.
3. Füllen Sie den Dialog aus und wählen Sie **OK**. Ein Doppelklick auf den Tag öffnet den Dialog erneut.

| Attribut | Typ | Feld im Dialog | Pflicht |
|---|---|---|---|
| `title` | text | Textfeld (Titel, höchstens 120 Zeichen) | ja |
| `eyebrow` | text | Textfeld (Zeile über dem Titel, höchstens 60 Zeichen) | nein |
| `url` | text | Textfeld (Adresse) | nein |
| `variant` | select | Auswahlliste: bordered, raised, tinted (Standard bordered) | nein |

Der Dialog zeigt diese Felder in dieser Reihenfolge; sein Screenshot (`images/card-dialog.png`) kommt hinzu, sobald eine Site 6.0.15 ausführt.

## Ausgaben

Das HTML, das jede Ausgabe für das gespeicherte Beispiel oben erhält (ohne die Stylesheet- und Skript-Links, die im Web einmal pro Text ausgegeben werden):

**Web**

```html
<article class="exp-tag exp-tag-card exp-tag-card--bordered" data-exp-tag="card" aria-labelledby="exp-tag-card-1"><h3 class="exp-tag-card__title" id="exp-tag-card-1">Title</h3><div class="exp-tag-card__body"><p>Text</p></div></article>
```

**E-Mail**

```html
<article class="exp-tag exp-tag-card exp-tag-card--bordered" data-exp-tag="card" aria-labelledby="exp-tag-card-1"><h3 class="exp-tag-card__title" id="exp-tag-card-1">Title</h3><div class="exp-tag-card__body"><p>Text</p></div></article>
```

**Druck und PDF**

```html
<article class="exp-tag exp-tag-card exp-tag-card--bordered" data-exp-tag="card" aria-labelledby="exp-tag-card-1"><h3 class="exp-tag-card__title" id="exp-tag-card-1">Title</h3><div class="exp-tag-card__body"><p>Text</p></div></article>
```

**API** (`customTags` des Rich-Text-Felds in REST und GraphQL, neben dem HTML):

```json
[
  {
    "name": "card",
    "tag": "card",
    "library": true,
    "inline": false,
    "attributes": [
      {
        "name": "title",
        "type": "text",
        "value": "Title"
      },
      {
        "name": "eyebrow",
        "type": "text",
        "value": null
      },
      {
        "name": "url",
        "type": "text",
        "value": null
      },
      {
        "name": "variant",
        "type": "select",
        "value": "bordered"
      }
    ],
    "errors": [],
    "text": "Text",
    "children": []
  }
]
```
