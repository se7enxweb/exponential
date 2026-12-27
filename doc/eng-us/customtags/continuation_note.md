# Continuation note (`continuation_note`)

A block custom tag of the family layout, since 6.0.15, switched on with `[CustomTagSettings] EnabledLibraryTags[]`. Tells the reader where a text continues or where it was continued from.

Format of every part: [Custom tag definition reference](../reference/custom-tag-definition.md); the family: [overview](README.md).

## Definition

```ini
[continuation_note]
Label=Continuation note
Description=Tells the reader where a text continues or where it was continued from.
Family=layout
Since=6.0.15
Icon=arrow-right-circle
CustomAttributes[]
CustomAttributes[]=direction
CustomAttributes[]=url
CustomAttributes[]=label
AttributeType[direction]=select
AttributeDefault[direction]=continued_on
AttributeOptions[direction]=continued_on;continued_from
AttributeLabel[direction]=Direction
AttributeType[url]=text
AttributeRequired[url]=true
AttributeDefault[url]=/
AttributeLabel[url]=Address
AttributeType[label]=text
AttributeRequired[label]=true
AttributeDefault[label]=Part 2
AttributeMax[label]=120
AttributeLabel[label]=Link text
Contains=none
StyleSheets[]
StyleSheets[]=customtags/layout.css
```

## Stored form (ezxml)

The tag in stored rich text, its attributes in the `custom:` namespace (§12 of the reference):

```xml
<paragraph><custom name="continuation_note" custom:direction="continued_on" custom:url="/" custom:label="Part 2"></custom></paragraph>
```

## Typing it by hand

In the simplified XML input (imports, the REST and GraphQL content APIs, `exp:content` scripts), without the prefix:

```xml
<custom name="continuation_note" direction="continued_on" url="/" label="Part 2"></custom>
```

An invalid value is refused; for example

```xml
<custom name="continuation_note" direction="purple"></custom>
```

gives

> Custom tag 'continuation_note' at /section/paragraph[1]/custom[1]: The attribute 'direction' must be one of: continued_on, continued_from.

## Inserting it with the online editor

1. Place the cursor where the tag goes.
2. Choose the custom tag button of the toolbar, then **Continuation note**.
3. Fill in the dialog and choose **OK**. Double-click the tag to open the dialog again.

| Attribute | Type | Field in the dialog | Required |
|---|---|---|---|
| `direction` | select | drop-down list: continued_on, continued_from (default continued_on) | no |
| `url` | text | text field (Address) | yes |
| `label` | text | text field (Link text, at most 120 characters) | yes |

The dialog shows these fields in this order; its screenshot (`images/continuation_note-dialog.png`) is added once a site runs 6.0.15.

## Outputs

The HTML each output gets for the stored example above (style sheet and script links, printed once per text on the web, left out):

**Web**

```html
<p class="exp-tag exp-tag-continuation-note exp-tag-continuation-note--direction-continued_on" data-exp-tag="continuation_note">Continued on <a href="/">Part 2</a></p>
```

**E-mail**

```html
<p class="exp-tag exp-tag-continuation-note exp-tag-continuation-note--direction-continued_on" data-exp-tag="continuation_note">Continued on <a href="/">Part 2</a></p>
```

**Print and PDF**

```html
<p class="exp-tag exp-tag-continuation-note exp-tag-continuation-note--direction-continued_on" data-exp-tag="continuation_note">Continued on <a href="/">Part 2</a></p>
```

**API** (`customTags` of the rich text field in REST and GraphQL, next to the HTML):

```json
[
  {
    "name": "continuation_note",
    "tag": "continuation_note",
    "library": true,
    "inline": false,
    "attributes": [
      {
        "name": "direction",
        "type": "select",
        "value": "continued_on"
      },
      {
        "name": "url",
        "type": "text",
        "value": "/"
      },
      {
        "name": "label",
        "type": "text",
        "value": "Part 2"
      }
    ],
    "errors": [],
    "text": "",
    "children": []
  }
]
```
