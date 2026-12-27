# Text direction (`text_direction`)

An inline custom tag of the family layout, since 6.0.15, switched on with `[CustomTagSettings] EnabledLibraryTags[]`. Isolates text written right to left, such as Arabic or Hebrew, inside left-to-right text, or the reverse.

Format of every part: [Custom tag definition reference](../reference/custom-tag-definition.md); the family: [overview](README.md).

## Definition

```ini
[text_direction]
Label=Text direction
Description=Isolates text written right to left, such as Arabic or Hebrew, inside left-to-right text, or the reverse.
Family=layout
Since=6.0.15
Icon=arrow-left-right
CustomAttributes[]
CustomAttributes[]=dir
AttributeType[dir]=select
AttributeDefault[dir]=auto
AttributeOptions[dir]=auto;rtl;ltr
AttributeLabel[dir]=Text direction
Contains=inline
StyleSheets[]
StyleSheets[]=customtags/layout.css
```

## Stored form (ezxml)

The tag in stored rich text, its attributes in the `custom:` namespace (§12 of the reference):

```xml
<paragraph>A <custom name="text_direction" custom:dir="auto">Text</custom> B</paragraph>
```

## Typing it by hand

In the simplified XML input (imports, the REST and GraphQL content APIs, `exp:content` scripts), without the prefix:

```xml
<paragraph>A <custom name="text_direction" dir="auto">Text</custom> B</paragraph>
```

An invalid value is refused; for example

```xml
<custom name="text_direction" dir="purple">x</custom>
```

gives

> Custom tag 'text_direction' at /section/paragraph[1]/custom[1]: The attribute 'dir' must be one of: auto, rtl, ltr.

## Inserting it with the online editor

1. Place the cursor where the tag goes; select the text it wraps first.
2. Choose the custom tag button of the toolbar, then **Text direction**.
3. Fill in the dialog and choose **OK**. Double-click the tag to open the dialog again.

| Attribute | Type | Field in the dialog | Required |
|---|---|---|---|
| `dir` | select | drop-down list: auto, rtl, ltr (default auto) | no |

The dialog shows these fields in this order; its screenshot (`images/text_direction-dialog.png`) is added once a site runs 6.0.15.

## Outputs

The HTML each output gets for the stored example above (style sheet and script links, printed once per text on the web, left out):

**Web**

```html
<p>A 
<bdi class="exp-tag exp-tag-text-direction exp-tag-text-direction--dir-auto" data-exp-tag="text_direction" dir="auto">Text</bdi>
 B</p>
```

**E-mail**

```html
<p>A 
<bdi class="exp-tag exp-tag-text-direction exp-tag-text-direction--dir-auto" data-exp-tag="text_direction" dir="auto">Text</bdi>
 B</p>
```

**Print and PDF**

```html
<p>A 
<bdi class="exp-tag exp-tag-text-direction exp-tag-text-direction--dir-auto" data-exp-tag="text_direction" dir="auto">Text</bdi>
 B</p>
```

**API** (`customTags` of the rich text field in REST and GraphQL, next to the HTML):

```json
[
  {
    "name": "text_direction",
    "tag": "text_direction",
    "library": true,
    "inline": true,
    "attributes": [
      {
        "name": "dir",
        "type": "select",
        "value": "auto"
      }
    ],
    "errors": [],
    "text": "Text",
    "children": []
  }
]
```
