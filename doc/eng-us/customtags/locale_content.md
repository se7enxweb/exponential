# Language-specific content (`locale_content`)

A block custom tag of the family layout, since 6.0.15, switched on with `[CustomTagSettings] EnabledLibraryTags[]`. A passage shown only in the siteaccesses of one locale, such as a note for German readers.

Format of every part: [Custom tag definition reference](../reference/custom-tag-definition.md); the family: [overview](README.md).

## Definition

```ini
[locale_content]
Label=Language-specific content
Description=A passage shown only in the siteaccesses of one locale, such as a note for German readers.
Family=layout
Since=6.0.15
Icon=locale
CustomAttributes[]
CustomAttributes[]=locale
AttributeType[locale]=text
AttributeRequired[locale]=true
AttributeDefault[locale]=eng-GB
AttributeMax[locale]=6
AttributeValidation[locale]=^[a-z]{3}-[A-Z]{2}$
AttributeLabel[locale]=Locale
Contains=block
StyleSheets[]
StyleSheets[]=customtags/layout.css
```

## Stored form (ezxml)

The tag in stored rich text, its attributes in the `custom:` namespace (§12 of the reference):

```xml
<paragraph><custom name="locale_content" custom:locale="eng-GB"><paragraph>Text</paragraph></custom></paragraph>
```

## Typing it by hand

In the simplified XML input (imports, the REST and GraphQL content APIs, `exp:content` scripts), without the prefix:

```xml
<custom name="locale_content" locale="eng-GB"><paragraph>Text</paragraph></custom>
```

An invalid value is refused; for example

```xml
<custom name="locale_content" locale="xxxxxxxxxxxxxxxx"><paragraph>x</paragraph></custom>
```

gives

> Custom tag 'locale_content' at /section/paragraph[1]/custom[1]: The attribute 'locale' must be at most 6 characters long.

## Inserting it with the online editor

1. Place the cursor where the tag goes.
2. Choose the custom tag button of the toolbar, then **Language-specific content**.
3. Fill in the dialog and choose **OK**. Double-click the tag to open the dialog again.

| Attribute | Type | Field in the dialog | Required |
|---|---|---|---|
| `locale` | text | text field (Locale, at most 6 characters) | yes |

- `locale`: An Exponential locale such as ger-DE or eng-GB.

The dialog shows these fields in this order; its screenshot (`images/locale_content-dialog.png`) is added once a site runs 6.0.15.

## Outputs

The HTML each output gets for the stored example above (style sheet and script links, printed once per text on the web, left out):

**Web**

```html
<div class="exp-tag exp-tag-locale-content" data-exp-tag="locale_content"><p>Text</p></div>
```

**E-mail**

```html
<div class="exp-tag exp-tag-locale-content" data-exp-tag="locale_content"><p>Text</p></div>
```

**Print and PDF**

```html
<div class="exp-tag exp-tag-locale-content" data-exp-tag="locale_content"><p>Text</p></div>
```

**API** (`customTags` of the rich text field in REST and GraphQL, next to the HTML):

```json
[
  {
    "name": "locale_content",
    "tag": "locale_content",
    "library": true,
    "inline": false,
    "attributes": [
      {
        "name": "locale",
        "type": "text",
        "value": "eng-GB"
      }
    ],
    "errors": [],
    "text": "Text",
    "children": []
  }
]
```
