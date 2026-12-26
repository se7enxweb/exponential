# Divider (`divider`)

A block custom tag of the family layout, in the default set since 6.0.15. A horizontal line that separates two parts of the text, with an optional label. A real separator (`hr`, or `role="separator"` with a label). Old ids it renders: `trennlinie`.

Format of every part: [Custom tag definition reference](../reference/custom-tag-definition.md); the family: [overview](README.md).

## Definition

```ini
[divider]
Label=Divider
Description=A horizontal line that separates two parts of the text, with an optional label.
Family=layout
Since=6.0.15
Icon=divider
InDefaultSet=true
Aliases[]
Aliases[]=trennlinie
CustomAttributes[]
CustomAttributes[]=variant
CustomAttributes[]=spacing
CustomAttributes[]=label
AttributeType[variant]=select
AttributeDefault[variant]=line
AttributeOptions[variant]=line;dashed;dotted;double;thick
AttributeLabel[variant]=Style
AttributeType[spacing]=select
AttributeDefault[spacing]=medium
AttributeOptions[spacing]=small;medium;large
AttributeLabel[spacing]=Spacing
AttributeType[label]=text
AttributeMax[label]=60
AttributeLabel[label]=Label
Contains=none
StyleSheets[]
StyleSheets[]=customtags/layout.css
```

## Stored form (ezxml)

The tag in stored rich text, its attributes in the `custom:` namespace (§12 of the reference):

```xml
<paragraph><custom name="divider" custom:variant="line" custom:spacing="medium"></custom></paragraph>
```

## Typing it by hand

In the simplified XML input (imports, the REST and GraphQL content APIs, `exp:content` scripts), without the prefix:

```xml
<custom name="divider" variant="line" spacing="medium"></custom>
```

An invalid value is refused; for example

```xml
<custom name="divider" variant="purple"></custom>
```

gives

> Custom tag 'divider' at /section/paragraph[1]/custom[1]: The attribute 'variant' must be one of: line, dashed, dotted, double, thick.

## Inserting it with the online editor

1. Place the cursor where the tag goes.
2. Choose the custom tag button of the toolbar, then **Divider**.
3. Fill in the dialog and choose **OK**. Double-click the tag to open the dialog again.

| Attribute | Type | Field in the dialog | Required |
|---|---|---|---|
| `variant` | select | drop-down list: line, dashed, dotted, double, thick (default line) | no |
| `spacing` | select | drop-down list: small, medium, large (default medium) | no |
| `label` | text | text field (Label, at most 60 characters) | no |

- `label`: A short word in the middle of the line, such as "or".

The dialog shows these fields in this order; its screenshot (`images/divider-dialog.png`) is added once a site runs 6.0.15.

## Outputs

The HTML each output gets for the stored example above (style sheet and script links, printed once per text on the web, left out):

**Web**

```html
<hr class="exp-tag exp-tag-divider exp-tag-divider--line exp-tag-divider--spacing-medium" data-exp-tag="divider" />
```

**E-mail**

```html
<hr class="exp-tag exp-tag-divider exp-tag-divider--line exp-tag-divider--spacing-medium" data-exp-tag="divider" />
```

**Print and PDF**

```html
<hr class="exp-tag exp-tag-divider exp-tag-divider--line exp-tag-divider--spacing-medium" data-exp-tag="divider" />
```

**API** (`customTags` of the rich text field in REST and GraphQL, next to the HTML):

```json
[
  {
    "name": "divider",
    "tag": "divider",
    "library": true,
    "inline": false,
    "attributes": [
      {
        "name": "variant",
        "type": "select",
        "value": "line"
      },
      {
        "name": "spacing",
        "type": "select",
        "value": "medium"
      },
      {
        "name": "label",
        "type": "text",
        "value": null
      }
    ],
    "errors": [],
    "text": "",
    "children": []
  }
]
```
