# Media object (`media_object`)

A block custom tag of the family layout, since 6.0.15, switched on with `[CustomTagSettings] EnabledLibraryTags[]`. A picture or icon beside a block of text; the first block inside is the media part.

Format of every part: [Custom tag definition reference](../reference/custom-tag-definition.md); the family: [overview](README.md).

## Definition

```ini
[media_object]
Label=Media object
Description=A picture or icon beside a block of text; the first block inside is the media part.
Family=layout
Since=6.0.15
Icon=media-object
CustomAttributes[]
CustomAttributes[]=position
CustomAttributes[]=alignment
AttributeType[position]=select
AttributeDefault[position]=start
AttributeOptions[position]=start;end
AttributeLabel[position]=Position
AttributeType[alignment]=select
AttributeDefault[alignment]=top
AttributeOptions[alignment]=top;center
AttributeLabel[alignment]=Vertical alignment
Contains=block
StyleSheets[]
StyleSheets[]=customtags/layout.css
```

## Stored form (ezxml)

The tag in stored rich text, its attributes in the `custom:` namespace (§12 of the reference):

```xml
<paragraph><custom name="media_object"><paragraph>Picture</paragraph><paragraph>Text beside the picture.</paragraph></custom></paragraph>
```

## Typing it by hand

In the simplified XML input (imports, the REST and GraphQL content APIs, `exp:content` scripts), without the prefix:

```xml
<custom name="media_object"><paragraph>Picture</paragraph><paragraph>Text beside the picture.</paragraph></custom>
```

An invalid value is refused; for example

```xml
<custom name="media_object" position="purple"><paragraph>x</paragraph></custom>
```

gives

> Custom tag 'media_object' at /section/paragraph[1]/custom[1]: The attribute 'position' must be one of: start, end.

## Inserting it with the online editor

1. Place the cursor where the tag goes.
2. Choose the custom tag button of the toolbar, then **Media object**.
3. Fill in the dialog and choose **OK**. Double-click the tag to open the dialog again.

| Attribute | Type | Field in the dialog | Required |
|---|---|---|---|
| `position` | select | drop-down list: start, end (default start) | no |
| `alignment` | select | drop-down list: top, center (default top) | no |

The dialog shows these fields in this order; its screenshot (`images/media_object-dialog.png`) is added once a site runs 6.0.15.

## Outputs

The HTML each output gets for the stored example above (style sheet and script links, printed once per text on the web, left out):

**Web**

```html
<div class="exp-tag exp-tag-media-object exp-tag-media-object--position-start exp-tag-media-object--align-" data-exp-tag="media_object"><p>Picture</p><p>Text beside the picture.</p></div>
```

**E-mail**

```html
<div class="exp-tag exp-tag-media-object exp-tag-media-object--position-start exp-tag-media-object--align-" data-exp-tag="media_object"><p>Picture</p><p>Text beside the picture.</p></div>
```

**Print and PDF**

```html
<div class="exp-tag exp-tag-media-object exp-tag-media-object--position-start exp-tag-media-object--align-" data-exp-tag="media_object"><p>Picture</p><p>Text beside the picture.</p></div>
```

**API** (`customTags` of the rich text field in REST and GraphQL, next to the HTML):

```json
[
  {
    "name": "media_object",
    "tag": "media_object",
    "library": true,
    "inline": false,
    "attributes": [
      {
        "name": "position",
        "type": "select",
        "value": "start"
      }
    ],
    "errors": [],
    "text": "Picture Text beside the picture.",
    "children": []
  }
]
```
