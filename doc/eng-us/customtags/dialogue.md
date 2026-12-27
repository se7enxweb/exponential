# Dialogue (`dialogue`)

A block custom tag of the family layout, since 6.0.15, switched on with `[CustomTagSettings] EnabledLibraryTags[]`. A conversation or interview, line by line, with the name of each speaker. It holds the tags [`speaker_line`](speaker_line.md), [`scene_heading`](scene_heading.md).

Format of every part: [Custom tag definition reference](../reference/custom-tag-definition.md); the family: [overview](README.md).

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

An invalid value is refused; for example

```xml
<custom name="dialogue" title="xxxxxxxxxxxx..."><paragraph>x</paragraph></custom>  <!-- 170 characters -->
```

gives

> Custom tag 'dialogue' at /section/paragraph[1]/custom[1]: The attribute 'title' must be at most 160 characters long.

## Inserting it with the online editor

1. Place the cursor where the tag goes.
2. Choose the custom tag button of the toolbar, then **Dialogue**.
3. Fill in the dialog and choose **OK**. Double-click the tag to open the dialog again.

| Attribute | Type | Field in the dialog | Required |
|---|---|---|---|
| `title` | text | text field (Title, at most 160 characters) | no |

The dialog shows these fields in this order; its screenshot (`images/dialogue-dialog.png`) is added once a site runs 6.0.15.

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
