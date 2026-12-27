# Vertical text (`vertical_text`)

A block custom tag of the family layout, since 6.0.15, switched on with `[CustomTagSettings] EnabledLibraryTags[]`. Text set top to bottom, as in traditional Chinese, Japanese or Korean layouts.

Format of every part: [Custom tag definition reference](../reference/custom-tag-definition.md); the family: [overview](README.md).

## Definition

```ini
[vertical_text]
Label=Vertical text
Description=Text set top to bottom, as in traditional Chinese, Japanese or Korean layouts.
Family=layout
Since=6.0.15
Icon=arrows-vertical
CustomAttributes[]
CustomAttributes[]=lang
AttributeType[lang]=text
AttributeMax[lang]=35
AttributeValidation[lang]=^[a-z]{2,3}(-[A-Za-z0-9]{2,8})*$
AttributeLabel[lang]=Language code
Contains=block
StyleSheets[]
StyleSheets[]=customtags/layout.css
```

## Stored form (ezxml)

The tag in stored rich text, its attributes in the `custom:` namespace (§12 of the reference):

```xml
<paragraph><custom name="vertical_text"><paragraph>Text</paragraph></custom></paragraph>
```

## Typing it by hand

In the simplified XML input (imports, the REST and GraphQL content APIs, `exp:content` scripts), without the prefix:

```xml
<custom name="vertical_text"><paragraph>Text</paragraph></custom>
```

An invalid value is refused; for example

```xml
<custom name="vertical_text" lang="xxxxxxxxxxxx..."><paragraph>x</paragraph></custom>  <!-- 45 characters -->
```

gives

> Custom tag 'vertical_text' at /section/paragraph[1]/custom[1]: The attribute 'lang' must be at most 35 characters long.

## Inserting it with the online editor

1. Place the cursor where the tag goes.
2. Choose the custom tag button of the toolbar, then **Vertical text**.
3. Fill in the dialog and choose **OK**. Double-click the tag to open the dialog again.

| Attribute | Type | Field in the dialog | Required |
|---|---|---|---|
| `lang` | text | text field (Language code, at most 35 characters) | no |

The dialog shows these fields in this order; its screenshot (`images/vertical_text-dialog.png`) is added once a site runs 6.0.15.

## Outputs

The HTML each output gets for the stored example above (style sheet and script links, printed once per text on the web, left out):

**Web**

```html
<div class="exp-tag exp-tag-vertical-text" data-exp-tag="vertical_text"><p>Text</p></div>
```

**E-mail**

```html
<div class="exp-tag exp-tag-vertical-text" data-exp-tag="vertical_text"><p>Text</p></div>
```

**Print and PDF**

```html
<div class="exp-tag exp-tag-vertical-text" data-exp-tag="vertical_text"><p>Text</p></div>
```

**API** (`customTags` of the rich text field in REST and GraphQL, next to the HTML):

```json
[
  {
    "name": "vertical_text",
    "tag": "vertical_text",
    "library": true,
    "inline": false,
    "attributes": [
      {
        "name": "lang",
        "type": "text",
        "value": null
      }
    ],
    "errors": [],
    "text": "Text",
    "children": []
  }
]
```
