# Outdated notice (`outdated_notice`)

A block custom tag of the family layout, since 6.0.15, switched on with `[CustomTagSettings] EnabledLibraryTags[]`. Tells readers that a text is older than a set number of years, worked out when the page is shown. Pages are cached; the notice appears with the next rendering after the date is reached.

Format of every part: [Custom tag definition reference](../reference/custom-tag-definition.md); the family: [overview](README.md).

## Definition

```ini
[outdated_notice]
Label=Outdated notice
Description=Tells readers that a text is older than a set number of years, worked out when the page is shown.
Family=layout
Since=6.0.15
Icon=calendar-old
CustomAttributes[]
CustomAttributes[]=date
CustomAttributes[]=years
AttributeType[date]=date
AttributeRequired[date]=true
AttributeDefault[date]=2026-01-01
AttributeLabel[date]=Date of the text
AttributeType[years]=number
AttributeDefault[years]=2
AttributeMin[years]=1
AttributeMax[years]=20
AttributeLabel[years]=After how many years
Contains=block
StyleSheets[]
StyleSheets[]=customtags/layout.css
```

## Stored form (ezxml)

The tag in stored rich text, its attributes in the `custom:` namespace (§12 of the reference):

```xml
<paragraph><custom name="outdated_notice" custom:date="2026-01-01" custom:years="2"><paragraph>Text</paragraph></custom></paragraph>
```

## Typing it by hand

In the simplified XML input (imports, the REST and GraphQL content APIs, `exp:content` scripts), without the prefix:

```xml
<custom name="outdated_notice" date="2026-01-01" years="2"><paragraph>Text</paragraph></custom>
```

An invalid value is refused; for example

```xml
<custom name="outdated_notice" years="ten"><paragraph>x</paragraph></custom>
```

gives

> Custom tag 'outdated_notice' at /section/paragraph[1]/custom[1]: The attribute 'years' must be a number.

## Inserting it with the online editor

1. Place the cursor where the tag goes.
2. Choose the custom tag button of the toolbar, then **Outdated notice**.
3. Fill in the dialog and choose **OK**. Double-click the tag to open the dialog again.

| Attribute | Type | Field in the dialog | Required |
|---|---|---|---|
| `date` | date | text field (Date of the text) | yes |
| `years` | number | number field (After how many years, 1-20) | no |

The dialog shows these fields in this order; its screenshot (`images/outdated_notice-dialog.png`) is added once a site runs 6.0.15.

## Outputs

The HTML each output gets for the stored example above (style sheet and script links, printed once per text on the web, left out):

**Web**

```html
<span class="exp-tag exp-tag-outdated-notice" data-exp-tag="outdated_notice" hidden></span>
```

**E-mail**

```html
<span class="exp-tag exp-tag-outdated-notice" data-exp-tag="outdated_notice" hidden></span>
```

**Print and PDF**

```html
<span class="exp-tag exp-tag-outdated-notice" data-exp-tag="outdated_notice" hidden></span>
```

**API** (`customTags` of the rich text field in REST and GraphQL, next to the HTML):

```json
[
  {
    "name": "outdated_notice",
    "tag": "outdated_notice",
    "library": true,
    "inline": false,
    "attributes": [
      {
        "name": "date",
        "type": "date",
        "value": "2026-01-01"
      },
      {
        "name": "years",
        "type": "number",
        "value": "2"
      }
    ],
    "errors": [],
    "text": "Text",
    "children": []
  }
]
```
