# Hidden heading (`hidden_heading`)

A block custom tag of the family layout, since 6.0.15, switched on with `[CustomTagSettings] EnabledLibraryTags[]`. A heading that screen readers use to navigate but that is not shown on the screen. Helps screen reader users jump between parts (WCAG 2.4.6, 2.4.10).

Format of every part: [Custom tag definition reference](../reference/custom-tag-definition.md); the family: [overview](README.md).

## Definition

```ini
[hidden_heading]
Label=Hidden heading
Description=A heading that screen readers use to navigate but that is not shown on the screen.
Family=layout
Since=6.0.15
Icon=hidden-heading
CustomAttributes[]
CustomAttributes[]=level
AttributeType[level]=select
AttributeDefault[level]=h2
AttributeOptions[level]=h2;h3;h4
AttributeLabel[level]=Heading level
Contains=inline
StyleSheets[]
StyleSheets[]=customtags/layout.css
```

## Stored form (ezxml)

The tag in stored rich text, its attributes in the `custom:` namespace (§12 of the reference):

```xml
<paragraph><custom name="hidden_heading" custom:level="h2">Text</custom></paragraph>
```

## Typing it by hand

In the simplified XML input (imports, the REST and GraphQL content APIs, `exp:content` scripts), without the prefix:

```xml
<custom name="hidden_heading" level="h2">Text</custom>
```

An invalid value is refused; for example

```xml
<custom name="hidden_heading" level="purple">x</custom>
```

gives

> Custom tag 'hidden_heading' at /section/paragraph[1]/custom[1]: The attribute 'level' must be one of: h2, h3, h4.

## Inserting it with the online editor

1. Place the cursor where the tag goes.
2. Choose the custom tag button of the toolbar, then **Hidden heading**.
3. Fill in the dialog and choose **OK**. Double-click the tag to open the dialog again.

| Attribute | Type | Field in the dialog | Required |
|---|---|---|---|
| `level` | select | drop-down list: h2, h3, h4 (default h2) | no |

The dialog shows these fields in this order; its screenshot (`images/hidden_heading-dialog.png`) is added once a site runs 6.0.15.

## Outputs

The HTML each output gets for the stored example above (style sheet and script links, printed once per text on the web, left out):

**Web**

```html
<h2 class="exp-tag exp-tag-hidden-heading exp-tag-hidden-heading--level-h2" data-exp-tag="hidden_heading">Text</h2>
```

**E-mail**

```html
<h2 class="exp-tag exp-tag-hidden-heading exp-tag-hidden-heading--level-h2" data-exp-tag="hidden_heading">Text</h2>
```

**Print and PDF**

```html
<h2 class="exp-tag exp-tag-hidden-heading exp-tag-hidden-heading--level-h2" data-exp-tag="hidden_heading">Text</h2>
```

**API** (`customTags` of the rich text field in REST and GraphQL, next to the HTML):

```json
[
  {
    "name": "hidden_heading",
    "tag": "hidden_heading",
    "library": true,
    "inline": false,
    "attributes": [
      {
        "name": "level",
        "type": "select",
        "value": "h2"
      }
    ],
    "errors": [],
    "text": "Text",
    "children": []
  }
]
```
