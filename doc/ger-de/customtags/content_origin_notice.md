# Herkunftshinweis (`content_origin_notice`)

Ein Block-Custom-Tag der Familie layout, seit 6.0.15, eingeschaltet mit `[CustomTagSettings] EnabledLibraryTags[]`. Legt offen, wie der Inhalt entstand, etwa durch künstliche Intelligenz erzeugt oder unterstützt. Unterstützt Transparenzpflichten wie Artikel 50 der KI-Verordnung der EU.

Das Format jedes Teils: [Referenz der Custom-Tag-Definition](../referenz/custom-tag-definition.md); die Familie: [Übersicht](README.md).

## Definition

```ini
[content_origin_notice]
Label=Content origin notice
Description=Discloses how the content was made, such as generated or assisted by artificial intelligence.
Family=layout
Since=6.0.15
Icon=geo-alt
CustomAttributes[]
CustomAttributes[]=origin
AttributeType[origin]=select
AttributeDefault[origin]=ai_assisted
AttributeOptions[origin]=ai_generated;ai_assisted;human_reviewed
AttributeLabel[origin]=Origin
Contains=block
StyleSheets[]
StyleSheets[]=customtags/layout.css
```

## Gespeicherte Form (ezxml)

Der Tag im gespeicherten Rich Text, seine Attribute im Namensraum `custom:` (§12 der Referenz):

```xml
<paragraph><custom name="content_origin_notice" custom:origin="ai_assisted"><paragraph>Text</paragraph></custom></paragraph>
```

## Von Hand schreiben

In der vereinfachten XML-Eingabe (Importe, die REST- und GraphQL-Content-APIs, `exp:content`-Skripte), ohne das Präfix:

```xml
<custom name="content_origin_notice" origin="ai_assisted"><paragraph>Text</paragraph></custom>
```

Ein ungültiger Wert wird abgelehnt; zum Beispiel

```xml
<custom name="content_origin_notice" origin="purple"><paragraph>x</paragraph></custom>
```

ergibt (in der Sprache der Oberfläche)

> Custom tag 'content_origin_notice' at /section/paragraph[1]/custom[1]: The attribute 'origin' must be one of: ai_generated, ai_assisted, human_reviewed.

## Mit dem Online-Editor einfügen

1. Setzen Sie den Cursor an die Stelle, an die der Tag kommt.
2. Wählen Sie in der Werkzeugleiste die Custom-Tag-Schaltfläche, dann **Herkunftshinweis**.
3. Füllen Sie den Dialog aus und wählen Sie **OK**. Ein Doppelklick auf den Tag öffnet den Dialog erneut.

| Attribut | Typ | Feld im Dialog | Pflicht |
|---|---|---|---|
| `origin` | select | Auswahlliste: ai_generated, ai_assisted, human_reviewed (Standard ai_assisted) | nein |

Der Dialog zeigt diese Felder in dieser Reihenfolge; sein Screenshot (`images/content_origin_notice-dialog.png`) kommt hinzu, sobald eine Site 6.0.15 ausführt.

## Ausgaben

Das HTML, das jede Ausgabe für das gespeicherte Beispiel oben erhält (ohne die Stylesheet- und Skript-Links, die im Web einmal pro Text ausgegeben werden):

**Web**

```html
<aside class="exp-tag exp-tag-content-origin-notice exp-tag-content-origin-notice--origin-ai_assisted" data-exp-tag="content_origin_notice" role="note"><p class="exp-tag-content-origin-notice__text">This content was created with the help of artificial intelligence.</p><div class="exp-tag-content-origin-notice__body"><p>Text</p></div></aside>
```

**E-Mail**

```html
<aside class="exp-tag exp-tag-content-origin-notice exp-tag-content-origin-notice--origin-ai_assisted" data-exp-tag="content_origin_notice" role="note"><p class="exp-tag-content-origin-notice__text">This content was created with the help of artificial intelligence.</p><div class="exp-tag-content-origin-notice__body"><p>Text</p></div></aside>
```

**Druck und PDF**

```html
<aside class="exp-tag exp-tag-content-origin-notice exp-tag-content-origin-notice--origin-ai_assisted" data-exp-tag="content_origin_notice" role="note"><p class="exp-tag-content-origin-notice__text">This content was created with the help of artificial intelligence.</p><div class="exp-tag-content-origin-notice__body"><p>Text</p></div></aside>
```

**API** (`customTags` des Rich-Text-Felds in REST und GraphQL, neben dem HTML):

```json
[
  {
    "name": "content_origin_notice",
    "tag": "content_origin_notice",
    "library": true,
    "inline": false,
    "attributes": [
      {
        "name": "origin",
        "type": "select",
        "value": "ai_assisted"
      }
    ],
    "errors": [],
    "text": "Text",
    "children": []
  }
]
```
