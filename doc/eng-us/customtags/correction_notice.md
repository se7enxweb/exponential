# Correction (`correction_notice`)

A block custom tag of the family layout, since 6.0.15, switched on with `[CustomTagSettings] EnabledLibraryTags[]`. A dated notice that tells readers what was corrected in the text.

Format of every part: [Custom tag definition reference](../reference/custom-tag-definition.md); the family: [overview](README.md).

## Definition

```ini
[correction_notice]
Label=Correction
Description=A dated notice that tells readers what was corrected in the text.
Family=layout
Since=6.0.15
Icon=correction
CustomAttributes[]
CustomAttributes[]=date
AttributeType[date]=date
AttributeRequired[date]=true
AttributeDefault[date]=2026-01-01
AttributeLabel[date]=Date
Contains=block
StyleSheets[]
StyleSheets[]=customtags/layout.css
SchemaType=CorrectionComment
SchemaProperty[]
SchemaProperty[text]=@content
SchemaProperty[datePublished]=date
```

## Stored form (ezxml)

The tag in stored rich text, its attributes in the `custom:` namespace (§12 of the reference):

```xml
<paragraph><custom name="correction_notice" custom:date="2026-01-01"><paragraph>Text</paragraph></custom></paragraph>
```

## Typing it by hand

In the simplified XML input (imports, the REST and GraphQL content APIs, `exp:content` scripts), without the prefix:

```xml
<custom name="correction_notice" date="2026-01-01"><paragraph>Text</paragraph></custom>
```

An invalid value is refused; for example

```xml
<custom name="correction_notice" date="tomorrow"><paragraph>x</paragraph></custom>
```

gives

> Custom tag 'correction_notice' at /section/paragraph[1]/custom[1]: The attribute 'date' must be a date (YYYY-MM-DD).

## Inserting it with the online editor

1. Place the cursor where the tag goes.
2. Choose the custom tag button of the toolbar, then **Correction**.
3. Fill in the dialog and choose **OK**. Double-click the tag to open the dialog again.

| Attribute | Type | Field in the dialog | Required |
|---|---|---|---|
| `date` | date | text field (Date) | yes |

The dialog shows these fields in this order; its screenshot (`images/correction_notice-dialog.png`) is added once a site runs 6.0.15.

## Outputs

The HTML each output gets for the stored example above (style sheet and script links, printed once per text on the web, left out):

**Web**

```html
<aside class="exp-tag exp-tag-correction-notice" data-exp-tag="correction_notice" role="note" aria-labelledby="exp-tag-correction_notice-1"><p class="exp-tag-correction-notice__title" id="exp-tag-correction_notice-1">Correction <time datetime="2026-01-01">2026-01-01</time></p><div class="exp-tag-correction-notice__body"><p>Text</p></div></aside><script type="application/ld+json">{"@context":"https://schema.org","@type":"CorrectionComment","text":"Text","datePublished":"2026-01-01"}</script>
```

**E-mail**

```html
<aside class="exp-tag exp-tag-correction-notice" data-exp-tag="correction_notice" role="note" aria-labelledby="exp-tag-correction_notice-1"><p class="exp-tag-correction-notice__title" id="exp-tag-correction_notice-1">Correction <time datetime="2026-01-01">2026-01-01</time></p><div class="exp-tag-correction-notice__body"><p>Text</p></div></aside>
```

**Print and PDF**

```html
<aside class="exp-tag exp-tag-correction-notice" data-exp-tag="correction_notice" role="note" aria-labelledby="exp-tag-correction_notice-1"><p class="exp-tag-correction-notice__title" id="exp-tag-correction_notice-1">Correction <time datetime="2026-01-01">2026-01-01</time></p><div class="exp-tag-correction-notice__body"><p>Text</p></div></aside>
```

**API** (`customTags` of the rich text field in REST and GraphQL, next to the HTML):

```json
[
  {
    "name": "correction_notice",
    "tag": "correction_notice",
    "library": true,
    "inline": false,
    "attributes": [
      {
        "name": "date",
        "type": "date",
        "value": "2026-01-01"
      }
    ],
    "errors": [],
    "text": "Text",
    "children": []
  }
]
```
