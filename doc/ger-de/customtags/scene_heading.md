# Szenenüberschrift (`scene_heading`)

Ein Block-Custom-Tag der Familie layout, seit 6.0.15, eingeschaltet mit `[CustomTagSettings] EnabledLibraryTags[]`. Die Überschrift einer Szene in einem Skript, etwa „INNEN. KÜCHE – TAG“.

Das Format jedes Teils: [Referenz der Custom-Tag-Definition](../referenz/custom-tag-definition.md); die Familie: [Übersicht](README.md).

## Definition

```ini
[scene_heading]
Label=Scene heading
Description=The heading of a scene in a script, such as "INT. KITCHEN – DAY".
Family=layout
Since=6.0.15
Icon=film
CustomAttributes[]
Contains=inline
StyleSheets[]
StyleSheets[]=customtags/layout.css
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

Ein Attribut, das der Tag nicht hat, wird abgelehnt; zum Beispiel

```xml
<custom name="scene_heading" colour="red">x</custom>
```

ergibt (in der Sprache der Oberfläche)

> Attribute 'custom:colour' is not allowed in <custom> element.

## Mit dem Online-Editor einfügen

1. Setzen Sie den Cursor an die Stelle, an die der Tag kommt.
2. Wählen Sie in der Werkzeugleiste die Custom-Tag-Schaltfläche, dann **Szenenüberschrift**.
3. Füllen Sie den Dialog aus und wählen Sie **Einfügen**. Ein Doppelklick auf den Tag öffnet den Dialog erneut.

Der Tag hat keine Attribute; der Dialog fügt ihn direkt ein.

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
