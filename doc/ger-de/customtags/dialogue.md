# Dialog (`dialogue`)

Ein Block-Custom-Tag der Familie layout, seit 6.0.15, eingeschaltet mit `[CustomTagSettings] EnabledLibraryTags[]`. Ein Gespräch oder Interview, Zeile für Zeile, mit dem Namen jedes Sprechers. Er nimmt die Tags [`speaker_line`](speaker_line.md), [`scene_heading`](scene_heading.md) auf.

Das Format jedes Teils: [Referenz der Custom-Tag-Definition](../referenz/custom-tag-definition.md); die Familie: [Übersicht](README.md).

## Definition

```ini
[dialogue]
Label=Dialogue
Description=A conversation or interview, line by line, with the name of each speaker.
Family=layout
Since=6.0.15
Icon=chat-quote
CustomAttributes[]
CustomAttributes[]=title
AttributeType[title]=text
AttributeMax[title]=160
AttributeLabel[title]=Title
Contains=block
AllowedChildren[]
AllowedChildren[]=speaker_line
AllowedChildren[]=scene_heading
StyleSheets[]
StyleSheets[]=customtags/layout.css
SearchText[]
SearchText[]=title
```

## Gespeicherte Form (ezxml)

Der Tag im gespeicherten Rich Text, seine Attribute im Namensraum `custom:` (§12 der Referenz):

```xml
<paragraph><custom name="dialogue"><paragraph><custom name="scene_heading">INT. OFFICE – DAY</custom></paragraph><paragraph><custom name="speaker_line" custom:speaker="Anna"><paragraph>Is it live?</paragraph></custom></paragraph><paragraph><custom name="speaker_line" custom:speaker="Ben"><paragraph>Since this morning.</paragraph></custom></paragraph></custom></paragraph>
```

## Von Hand schreiben

In der vereinfachten XML-Eingabe (Importe, die REST- und GraphQL-Content-APIs, `exp:content`-Skripte), ohne das Präfix:

```xml
<custom name="dialogue"><paragraph><custom name="scene_heading">INT. OFFICE – DAY</custom></paragraph><paragraph><custom name="speaker_line" speaker="Anna"><paragraph>Is it live?</paragraph></custom></paragraph><paragraph><custom name="speaker_line" speaker="Ben"><paragraph>Since this morning.</paragraph></custom></paragraph></custom>
```

Ein ungültiger Wert wird abgelehnt; zum Beispiel

```xml
<custom name="dialogue" title="xxxxxxxxxxxx..."><paragraph>x</paragraph></custom>  <!-- 170 Zeichen -->
```

ergibt (in der Sprache der Oberfläche)

> Custom tag 'dialogue' at /section/paragraph[1]/custom[1]: The attribute 'title' must be at most 160 characters long.

## Mit dem Online-Editor einfügen

1. Setzen Sie den Cursor an die Stelle, an die der Tag kommt.
2. Wählen Sie in der Werkzeugleiste die Custom-Tag-Schaltfläche, dann **Dialog**.
3. Füllen Sie den Dialog aus und wählen Sie **OK**. Ein Doppelklick auf den Tag öffnet den Dialog erneut.

| Attribut | Typ | Feld im Dialog | Pflicht |
|---|---|---|---|
| `title` | text | Textfeld (Titel, höchstens 160 Zeichen) | nein |

Der Dialog zeigt diese Felder in dieser Reihenfolge; sein Screenshot (`images/dialogue-dialog.png`) kommt hinzu, sobald eine Site 6.0.15 ausführt.

## Ausgaben

Das HTML, das jede Ausgabe für das gespeicherte Beispiel oben erhält (ohne die Stylesheet- und Skript-Links, die im Web einmal pro Text ausgegeben werden):

**Web**

```html
<section class="exp-tag exp-tag-dialogue" data-exp-tag="dialogue"><div class="exp-tag-dialogue__body">
<p class="exp-tag exp-tag-scene-heading" data-exp-tag="scene_heading">INT. OFFICE – DAY</p>

<div class="exp-tag exp-tag-speaker-line" data-exp-tag="speaker_line"><p class="exp-tag-speaker-line__speaker">Anna</p><div class="exp-tag-speaker-line__text"><p>Is it live?</p></div></div>

<div class="exp-tag exp-tag-speaker-line" data-exp-tag="speaker_line"><p class="exp-tag-speaker-line__speaker">Ben</p><div class="exp-tag-speaker-line__text"><p>Since this morning.</p></div></div>
</div></section>
```

**E-Mail**

```html
<section class="exp-tag exp-tag-dialogue" data-exp-tag="dialogue"><div class="exp-tag-dialogue__body">
<p class="exp-tag exp-tag-scene-heading" data-exp-tag="scene_heading">INT. OFFICE – DAY</p>

<div class="exp-tag exp-tag-speaker-line" data-exp-tag="speaker_line"><p class="exp-tag-speaker-line__speaker">Anna</p><div class="exp-tag-speaker-line__text"><p>Is it live?</p></div></div>

<div class="exp-tag exp-tag-speaker-line" data-exp-tag="speaker_line"><p class="exp-tag-speaker-line__speaker">Ben</p><div class="exp-tag-speaker-line__text"><p>Since this morning.</p></div></div>
</div></section>
```

**Druck und PDF**

```html
<section class="exp-tag exp-tag-dialogue" data-exp-tag="dialogue"><div class="exp-tag-dialogue__body">
<p class="exp-tag exp-tag-scene-heading" data-exp-tag="scene_heading">INT. OFFICE – DAY</p>

<div class="exp-tag exp-tag-speaker-line" data-exp-tag="speaker_line"><p class="exp-tag-speaker-line__speaker">Anna</p><div class="exp-tag-speaker-line__text"><p>Is it live?</p></div></div>

<div class="exp-tag exp-tag-speaker-line" data-exp-tag="speaker_line"><p class="exp-tag-speaker-line__speaker">Ben</p><div class="exp-tag-speaker-line__text"><p>Since this morning.</p></div></div>
</div></section>
```

**API** (`customTags` des Rich-Text-Felds in REST und GraphQL, neben dem HTML):

```json
[
  {
    "name": "dialogue",
    "tag": "dialogue",
    "library": true,
    "inline": false,
    "attributes": [
      {
        "name": "title",
        "type": "text",
        "value": null
      }
    ],
    "errors": [],
    "text": "INT. OFFICE – DAY Is it live? Since this morning.",
    "children": [
      {
        "name": "scene_heading",
        "tag": "scene_heading",
        "library": true,
        "inline": false,
        "attributes": [],
        "errors": [],
        "text": "INT. OFFICE – DAY",
        "children": []
      },
      {
        "name": "speaker_line",
        "tag": "speaker_line",
        "library": true,
        "inline": false,
        "attributes": [
          {
            "name": "speaker",
            "type": "text",
            "value": "Anna"
          }
        ],
        "errors": [],
        "text": "Is it live?",
        "children": []
      },
      {
        "name": "speaker_line",
        "tag": "speaker_line",
        "library": true,
        "inline": false,
        "attributes": [
          {
            "name": "speaker",
            "type": "text",
            "value": "Ben"
          }
        ],
        "errors": [],
        "text": "Since this morning.",
        "children": []
      }
    ]
  }
]
```
