# Callout (`callout`)

A block custom tag of the family layout, in the default set since 6.0.15. A highlighted note that draws attention to a tip, a warning or other information: an `<aside role="note">`, named by its heading when it has one. Its kind is a modifier class (`exp-tag-callout--warning`) styled from the design tokens.

Format of every part: [Custom tag definition reference](../reference/custom-tag-definition.md).

## Definition

```ini
[callout]
Label=Callout
Description=A highlighted note that draws attention to a tip, a warning or other information.
Family=layout
Since=6.0.15
Icon=info-circle
InDefaultSet=true
CustomAttributes[]
CustomAttributes[]=variant
CustomAttributes[]=title
AttributeType[variant]=select
AttributeOptions[variant]=info;tip;warning;danger;success
AttributeDefault[variant]=info
AttributeLabel[variant]=Kind
AttributeOptionLabel[variant/info]=Information
AttributeOptionLabel[variant/tip]=Tip
AttributeOptionLabel[variant/warning]=Warning
AttributeOptionLabel[variant/danger]=Danger
AttributeOptionLabel[variant/success]=Success
AttributeType[title]=text
AttributeMax[title]=120
AttributeLabel[title]=Heading
Contains=block
AllowedChildren[]
SearchText[]
SearchText[]=title
```

## Stored form (ezxml)

The tag in stored rich text, its attributes in the `custom:` namespace (§12 of the reference):

```xml
<paragraph><custom name="callout" custom:title="Before you start" custom:variant="warning"><paragraph>Back up the database first.</paragraph></custom></paragraph>
```

## Typing it by hand

In the simplified XML input (imports, the REST and GraphQL content APIs, `exp:content` scripts), without the prefix:

```xml
<custom name="callout" variant="warning" title="Before you start"><paragraph>Back up the database first.</paragraph></custom>
```

An invalid value is refused; for example

```xml
<custom name="callout" variant="purple"><paragraph>x</paragraph></custom>
```

gives

> Custom tag 'callout' at /section/paragraph[1]/custom[1]: The attribute 'variant' must be one of: info, tip, warning, danger, success.

## Inserting it with the online editor

1. Place the cursor where the section goes.
2. Choose the custom tag button of the toolbar, then **Callout**.
3. Fill in the dialog and choose **OK**. Double-click the tag to open the dialog again.

| Attribute | Type | Field in the dialog | Required |
|---|---|---|---|
| `variant` | select | drop-down list: Information, Tip, Warning, Danger, Success (default Information), labels translated | no |
| `title` | text | text field (Heading, at most 120 characters) | no |

The dialog shows these fields in this order; its screenshot (`images/callout-dialog.png`) is added once a site runs 6.0.15.

## Outputs

The HTML each output gets for the stored example above (style sheet and script links, printed once per text on the web, left out):

**Web**

```html
<aside class="exp-tag exp-tag-callout exp-tag-callout--warning" data-exp-tag="callout" role="note" aria-labelledby="exp-tag-callout-1"><p class="exp-tag-callout__title" id="exp-tag-callout-1">Before you start</p><div class="exp-tag-callout__body"><p>Back up the database first.</p></div></aside>
```

**E-mail**

```html
<aside class="exp-tag exp-tag-callout exp-tag-callout--warning" data-exp-tag="callout" role="note" aria-labelledby="exp-tag-callout-1"><p class="exp-tag-callout__title" id="exp-tag-callout-1">Before you start</p><div class="exp-tag-callout__body"><p>Back up the database first.</p></div></aside>
```

**Print and PDF**

```html
<aside class="exp-tag exp-tag-callout exp-tag-callout--warning" data-exp-tag="callout" role="note" aria-labelledby="exp-tag-callout-1"><p class="exp-tag-callout__title" id="exp-tag-callout-1">Before you start</p><div class="exp-tag-callout__body"><p>Back up the database first.</p></div></aside>
```

**API** (`customTags` of the rich text field in REST and GraphQL, next to the HTML):

```json
[
  {
    "name": "callout",
    "tag": "callout",
    "library": true,
    "inline": false,
    "attributes": [
      {
        "name": "variant",
        "type": "select",
        "value": "warning"
      },
      {
        "name": "title",
        "type": "text",
        "value": "Before you start"
      }
    ],
    "errors": [],
    "text": "Back up the database first.",
    "children": []
  }
]
```
