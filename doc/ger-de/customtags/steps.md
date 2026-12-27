# Schritte (`steps`)

Ein Block-Custom-Tag der Familie layout, seit 6.0.15 in der Standardauswahl. Nummerierte Anweisungen, denen der Leser der Reihe nach folgt. Legen Sie für jeden Schritt ein `step`-Tag hinein; Schritte dürfen weitere Schritte-Tags für Unterschritte enthalten. Eine geordnete Liste; Screenreader nennen die Zahl der Schritte. Er nimmt die Tags [`step`](step.md) auf.

Das Format jedes Teils: [Referenz der Custom-Tag-Definition](../referenz/custom-tag-definition.md); die Familie: [Übersicht](README.md).

## Definition

```ini
[steps]
Label=Steps
Description=Numbered instructions that the reader follows in order.
Family=layout
Since=6.0.15
Icon=list-ol
InDefaultSet=true
CustomAttributes[]
CustomAttributes[]=title
AttributeType[title]=text
AttributeMax[title]=160
AttributeLabel[title]=Title
Contains=block
AllowedChildren[]
AllowedChildren[]=step
StyleSheets[]
StyleSheets[]=customtags/layout.css
SchemaType=HowTo
SchemaProperty[]
SchemaProperty[name]=title
SchemaProperty[description]=@content
SearchText[]
SearchText[]=title
```

## Gespeicherte Form (ezxml)

Der Tag im gespeicherten Rich Text, seine Attribute im Namensraum `custom:` (§12 der Referenz):

```xml
<paragraph><custom name="steps" custom:title="Install the package"><paragraph><custom name="step" custom:title="Download"><paragraph>Get the archive.</paragraph></custom></paragraph><paragraph><custom name="step" custom:title="Unpack"><paragraph>Unpack it into the web root.</paragraph></custom></paragraph></custom></paragraph>
```

## Von Hand schreiben

In der vereinfachten XML-Eingabe (Importe, die REST- und GraphQL-Content-APIs, `exp:content`-Skripte), ohne das Präfix:

```xml
<custom name="steps" title="Install the package"><paragraph><custom name="step" title="Download"><paragraph>Get the archive.</paragraph></custom></paragraph><paragraph><custom name="step" title="Unpack"><paragraph>Unpack it into the web root.</paragraph></custom></paragraph></custom>
```

Ein ungültiger Wert wird abgelehnt; zum Beispiel

```xml
<custom name="steps" title="xxxxxxxxxxxx..."><paragraph>x</paragraph></custom>  <!-- 170 Zeichen -->
```

ergibt (in der Sprache der Oberfläche)

> Custom tag 'steps' at /section/paragraph[1]/custom[1]: The attribute 'title' must be at most 160 characters long.

## Mit dem Online-Editor einfügen

1. Setzen Sie den Cursor an die Stelle, an die der Tag kommt.
2. Wählen Sie in der Werkzeugleiste die Custom-Tag-Schaltfläche, dann **Schritte**.
3. Füllen Sie den Dialog aus und wählen Sie **OK**. Ein Doppelklick auf den Tag öffnet den Dialog erneut.

| Attribut | Typ | Feld im Dialog | Pflicht |
|---|---|---|---|
| `title` | text | Textfeld (Titel, höchstens 160 Zeichen) | nein |

Der Dialog zeigt diese Felder in dieser Reihenfolge; sein Screenshot (`images/steps-dialog.png`) kommt hinzu, sobald eine Site 6.0.15 ausführt.

## Ausgaben

Das HTML, das jede Ausgabe für das gespeicherte Beispiel oben erhält (ohne die Stylesheet- und Skript-Links, die im Web einmal pro Text ausgegeben werden):

**Web**

```html
<section class="exp-tag exp-tag-steps" data-exp-tag="steps" aria-labelledby="exp-tag-steps-1"><p class="exp-tag-steps__title" id="exp-tag-steps-1">Install the package</p><ol class="exp-tag-steps__list">
<li class="exp-tag exp-tag-step" data-exp-tag="step"><p class="exp-tag-step__title">Download</p><div class="exp-tag-step__body"><p>Get the archive.</p></div></li>

<li class="exp-tag exp-tag-step" data-exp-tag="step"><p class="exp-tag-step__title">Unpack</p><div class="exp-tag-step__body"><p>Unpack it into the web root.</p></div></li>
</ol></section><script type="application/ld+json">{"@context":"https://schema.org","@type":"HowTo","name":"Install the package","description":"Get the archive.Unpack it into the web root."}</script>
```

**E-Mail**

```html
<section class="exp-tag exp-tag-steps" data-exp-tag="steps" aria-labelledby="exp-tag-steps-1"><p class="exp-tag-steps__title" id="exp-tag-steps-1">Install the package</p><ol class="exp-tag-steps__list">
<li class="exp-tag exp-tag-step" data-exp-tag="step"><p class="exp-tag-step__title">Download</p><div class="exp-tag-step__body"><p>Get the archive.</p></div></li>

<li class="exp-tag exp-tag-step" data-exp-tag="step"><p class="exp-tag-step__title">Unpack</p><div class="exp-tag-step__body"><p>Unpack it into the web root.</p></div></li>
</ol></section>
```

**Druck und PDF**

```html
<section class="exp-tag exp-tag-steps" data-exp-tag="steps" aria-labelledby="exp-tag-steps-1"><p class="exp-tag-steps__title" id="exp-tag-steps-1">Install the package</p><ol class="exp-tag-steps__list">
<li class="exp-tag exp-tag-step" data-exp-tag="step"><p class="exp-tag-step__title">Download</p><div class="exp-tag-step__body"><p>Get the archive.</p></div></li>

<li class="exp-tag exp-tag-step" data-exp-tag="step"><p class="exp-tag-step__title">Unpack</p><div class="exp-tag-step__body"><p>Unpack it into the web root.</p></div></li>
</ol></section>
```

**API** (`customTags` des Rich-Text-Felds in REST und GraphQL, neben dem HTML):

```json
[
  {
    "name": "steps",
    "tag": "steps",
    "library": true,
    "inline": false,
    "attributes": [
      {
        "name": "title",
        "type": "text",
        "value": "Install the package"
      }
    ],
    "errors": [],
    "text": "Get the archive. Unpack it into the web root.",
    "children": [
      {
        "name": "step",
        "tag": "step",
        "library": true,
        "inline": false,
        "attributes": [
          {
            "name": "title",
            "type": "text",
            "value": "Download"
          }
        ],
        "errors": [],
        "text": "Get the archive.",
        "children": []
      },
      {
        "name": "step",
        "tag": "step",
        "library": true,
        "inline": false,
        "attributes": [
          {
            "name": "title",
            "type": "text",
            "value": "Unpack"
          }
        ],
        "errors": [],
        "text": "Unpack it into the web root.",
        "children": []
      }
    ]
  }
]
```
