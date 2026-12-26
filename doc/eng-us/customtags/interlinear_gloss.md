# Interlinear gloss (`interlinear_gloss`)

A block custom tag of the family layout, since 6.0.15, switched on with `[CustomTagSettings] EnabledLibraryTags[]`. A linguistic example with the original line, a word-by-word gloss and a free translation. Follows the Leipzig Glossing Rules.

Format of every part: [Custom tag definition reference](../reference/custom-tag-definition.md); the family: [overview](README.md).

## Definition

```ini
[interlinear_gloss]
Label=Interlinear gloss
Description=A linguistic example with the original line, a word-by-word gloss and a free translation.
Family=layout
Since=6.0.15
Icon=interlinear
CustomAttributes[]
CustomAttributes[]=original
CustomAttributes[]=gloss
CustomAttributes[]=translation
CustomAttributes[]=lang
AttributeType[original]=text
AttributeRequired[original]=true
AttributeDefault[original]=original
AttributeMax[original]=300
AttributeLabel[original]=Original line
AttributeType[gloss]=text
AttributeRequired[gloss]=true
AttributeDefault[gloss]=gloss
AttributeMax[gloss]=300
AttributeLabel[gloss]=Word-by-word gloss
AttributeType[translation]=text
AttributeMax[translation]=300
AttributeLabel[translation]=Translation
AttributeType[lang]=text
AttributeMax[lang]=35
AttributeValidation[lang]=^[a-z]{2,3}(-[A-Za-z0-9]{2,8})*$
AttributeLabel[lang]=Language code
Contains=none
StyleSheets[]
StyleSheets[]=customtags/layout.css
SearchText[]
SearchText[]=original
SearchText[]=translation
```

## Stored form (ezxml)

The tag in stored rich text, its attributes in the `custom:` namespace (§12 of the reference):

```xml
<paragraph><custom name="interlinear_gloss" custom:original="original" custom:gloss="gloss"></custom></paragraph>
```

## Typing it by hand

In the simplified XML input (imports, the REST and GraphQL content APIs, `exp:content` scripts), without the prefix:

```xml
<custom name="interlinear_gloss" original="original" gloss="gloss"></custom>
```

An invalid value is refused; for example

```xml
<custom name="interlinear_gloss" original="xxxxxxxxxxxx..."></custom>  <!-- 310 characters -->
```

gives

> Custom tag 'interlinear_gloss' at /section/paragraph[1]/custom[1]: The attribute 'original' must be at most 300 characters long.

## Inserting it with the online editor

1. Place the cursor where the tag goes.
2. Choose the custom tag button of the toolbar, then **Interlinear gloss**.
3. Fill in the dialog and choose **OK**. Double-click the tag to open the dialog again.

| Attribute | Type | Field in the dialog | Required |
|---|---|---|---|
| `original` | text | text field (Original line, at most 300 characters) | yes |
| `gloss` | text | text field (Word-by-word gloss, at most 300 characters) | yes |
| `translation` | text | text field (Translation, at most 300 characters) | no |
| `lang` | text | text field (Language code, at most 35 characters) | no |

- `lang`: Language of the original line.

The dialog shows these fields in this order; its screenshot (`images/interlinear_gloss-dialog.png`) is added once a site runs 6.0.15.

## Outputs

The HTML each output gets for the stored example above (style sheet and script links, printed once per text on the web, left out):

**Web**

```html
<figure class="exp-tag exp-tag-interlinear-gloss" data-exp-tag="interlinear_gloss"><p class="exp-tag-interlinear-gloss__original">original</p><p class="exp-tag-interlinear-gloss__gloss">gloss</p></figure>
```

**E-mail**

```html
<figure class="exp-tag exp-tag-interlinear-gloss" data-exp-tag="interlinear_gloss"><p class="exp-tag-interlinear-gloss__original">original</p><p class="exp-tag-interlinear-gloss__gloss">gloss</p></figure>
```

**Print and PDF**

```html
<figure class="exp-tag exp-tag-interlinear-gloss" data-exp-tag="interlinear_gloss"><p class="exp-tag-interlinear-gloss__original">original</p><p class="exp-tag-interlinear-gloss__gloss">gloss</p></figure>
```

**API** (`customTags` of the rich text field in REST and GraphQL, next to the HTML):

```json
[
  {
    "name": "interlinear_gloss",
    "tag": "interlinear_gloss",
    "library": true,
    "inline": false,
    "attributes": [
      {
        "name": "original",
        "type": "text",
        "value": "original"
      },
      {
        "name": "gloss",
        "type": "text",
        "value": "gloss"
      },
      {
        "name": "translation",
        "type": "text",
        "value": null
      },
      {
        "name": "lang",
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
