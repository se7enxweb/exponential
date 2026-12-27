# Scene heading (`scene_heading`)

A block custom tag of the family layout, since 6.0.15, switched on with `[CustomTagSettings] EnabledLibraryTags[]`. The heading of a scene in a script, such as "INT. KITCHEN – DAY".

Format of every part: [Custom tag definition reference](../reference/custom-tag-definition.md); the family: [overview](README.md).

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

## Stored form (ezxml)

The tag in stored rich text, its attributes in the `custom:` namespace (§12 of the reference):

```xml
<paragraph><custom name="dialogue"><paragraph><custom name="scene_heading">INT. OFFICE – DAY</custom></paragraph><paragraph><custom name="speaker_line" custom:speaker="Anna"><paragraph>Is it live?</paragraph></custom></paragraph><paragraph><custom name="speaker_line" custom:speaker="Ben"><paragraph>Since this morning.</paragraph></custom></paragraph></custom></paragraph>
```

## Typing it by hand

In the simplified XML input (imports, the REST and GraphQL content APIs, `exp:content` scripts), without the prefix:

```xml
<custom name="dialogue"><paragraph><custom name="scene_heading">INT. OFFICE – DAY</custom></paragraph><paragraph><custom name="speaker_line" speaker="Anna"><paragraph>Is it live?</paragraph></custom></paragraph><paragraph><custom name="speaker_line" speaker="Ben"><paragraph>Since this morning.</paragraph></custom></paragraph></custom>
```

An attribute the tag does not have is refused; for example

```xml
<custom name="scene_heading" colour="red">x</custom>
```

gives

> Attribute 'custom:colour' is not allowed in <custom> element.

## Inserting it with the online editor

1. Place the cursor where the tag goes.
2. Choose the custom tag button of the toolbar, then **Scene heading**.
3. Fill in the dialog and choose **Insert**. Double-click the tag to open the dialog again.

The tag has no attributes; the dialog inserts it at once.

## Outputs

The HTML each output gets for the stored example above (style sheet and script links, printed once per text on the web, left out):

**Web**

```html
<section class="exp-tag exp-tag-dialogue" data-exp-tag="dialogue"><div class="exp-tag-dialogue__body">
<p class="exp-tag exp-tag-scene-heading" data-exp-tag="scene_heading">INT. OFFICE – DAY</p>

<div class="exp-tag exp-tag-speaker-line" data-exp-tag="speaker_line"><p class="exp-tag-speaker-line__speaker">Anna</p><div class="exp-tag-speaker-line__text"><p>Is it live?</p></div></div>

<div class="exp-tag exp-tag-speaker-line" data-exp-tag="speaker_line"><p class="exp-tag-speaker-line__speaker">Ben</p><div class="exp-tag-speaker-line__text"><p>Since this morning.</p></div></div>
</div></section>
```

**E-mail**

```html
<section class="exp-tag exp-tag-dialogue" data-exp-tag="dialogue"><div class="exp-tag-dialogue__body">
<p class="exp-tag exp-tag-scene-heading" data-exp-tag="scene_heading">INT. OFFICE – DAY</p>

<div class="exp-tag exp-tag-speaker-line" data-exp-tag="speaker_line"><p class="exp-tag-speaker-line__speaker">Anna</p><div class="exp-tag-speaker-line__text"><p>Is it live?</p></div></div>

<div class="exp-tag exp-tag-speaker-line" data-exp-tag="speaker_line"><p class="exp-tag-speaker-line__speaker">Ben</p><div class="exp-tag-speaker-line__text"><p>Since this morning.</p></div></div>
</div></section>
```

**Print and PDF**

```html
<section class="exp-tag exp-tag-dialogue" data-exp-tag="dialogue"><div class="exp-tag-dialogue__body">
<p class="exp-tag exp-tag-scene-heading" data-exp-tag="scene_heading">INT. OFFICE – DAY</p>

<div class="exp-tag exp-tag-speaker-line" data-exp-tag="speaker_line"><p class="exp-tag-speaker-line__speaker">Anna</p><div class="exp-tag-speaker-line__text"><p>Is it live?</p></div></div>

<div class="exp-tag exp-tag-speaker-line" data-exp-tag="speaker_line"><p class="exp-tag-speaker-line__speaker">Ben</p><div class="exp-tag-speaker-line__text"><p>Since this morning.</p></div></div>
</div></section>
```

**API** (`customTags` of the rich text field in REST and GraphQL, next to the HTML):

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
