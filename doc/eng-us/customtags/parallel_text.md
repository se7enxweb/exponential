# Parallel text (`parallel_text`)

A block custom tag of the family layout, since 6.0.15, switched on with `[CustomTagSettings] EnabledLibraryTags[]`. An original and its translation side by side, passage by passage. Put one language passage tag in for each language; they stand side by side on wide screens. It holds the tags [`language_block`](language_block.md).

Format of every part: [Custom tag definition reference](../reference/custom-tag-definition.md); the family: [overview](README.md).

## Definition

```ini
[parallel_text]
Label=Parallel text
Description=An original and its translation side by side, passage by passage.
Family=layout
Since=6.0.15
Icon=layout-split
CustomAttributes[]
CustomAttributes[]=label
AttributeType[label]=text
AttributeMax[label]=80
AttributeLabel[label]=Name for screen readers
Contains=block
AllowedChildren[]
AllowedChildren[]=language_block
StyleSheets[]
StyleSheets[]=customtags/layout.css
```

## Stored form (ezxml)

The tag in stored rich text, its attributes in the `custom:` namespace (§12 of the reference):

```xml
<paragraph><custom name="parallel_text" custom:label="Original and translation"><paragraph><custom name="language_block" custom:lang="de"><paragraph>Guten Tag.</paragraph></custom></paragraph><paragraph><custom name="language_block" custom:lang="en"><paragraph>Good day.</paragraph></custom></paragraph></custom></paragraph>
```

## Typing it by hand

In the simplified XML input (imports, the REST and GraphQL content APIs, `exp:content` scripts), without the prefix:

```xml
<custom name="parallel_text" label="Original and translation"><paragraph><custom name="language_block" lang="de"><paragraph>Guten Tag.</paragraph></custom></paragraph><paragraph><custom name="language_block" lang="en"><paragraph>Good day.</paragraph></custom></paragraph></custom>
```

An invalid value is refused; for example

```xml
<custom name="parallel_text" label="xxxxxxxxxxxx..."><paragraph>x</paragraph></custom>  <!-- 90 characters -->
```

gives

> Custom tag 'parallel_text' at /section/paragraph[1]/custom[1]: The attribute 'label' must be at most 80 characters long.

## Inserting it with the online editor

1. Place the cursor where the tag goes.
2. Choose the custom tag button of the toolbar, then **Parallel text**.
3. Fill in the dialog and choose **OK**. Double-click the tag to open the dialog again.

| Attribute | Type | Field in the dialog | Required |
|---|---|---|---|
| `label` | text | text field (Name for screen readers, at most 80 characters) | no |

The dialog shows these fields in this order; its screenshot (`images/parallel_text-dialog.png`) is added once a site runs 6.0.15.

## Outputs

The HTML each output gets for the stored example above (style sheet and script links, printed once per text on the web, left out):

**Web**

```html
<div class="exp-tag exp-tag-parallel-text" data-exp-tag="parallel_text" role="group" aria-label="Original and translation">
<div class="exp-tag exp-tag-language-block exp-tag-language-block--dir-auto" data-exp-tag="language_block" lang="de" dir="auto"><p>Guten Tag.</p></div>

<div class="exp-tag exp-tag-language-block exp-tag-language-block--dir-auto" data-exp-tag="language_block" lang="en" dir="auto"><p>Good day.</p></div>
</div>
```

**E-mail**

```html
<div class="exp-tag exp-tag-parallel-text" data-exp-tag="parallel_text" role="group" aria-label="Original and translation">
<div class="exp-tag exp-tag-language-block exp-tag-language-block--dir-auto" data-exp-tag="language_block" lang="de" dir="auto"><p>Guten Tag.</p></div>

<div class="exp-tag exp-tag-language-block exp-tag-language-block--dir-auto" data-exp-tag="language_block" lang="en" dir="auto"><p>Good day.</p></div>
</div>
```

**Print and PDF**

```html
<div class="exp-tag exp-tag-parallel-text" data-exp-tag="parallel_text" role="group" aria-label="Original and translation">
<div class="exp-tag exp-tag-language-block exp-tag-language-block--dir-auto" data-exp-tag="language_block" lang="de" dir="auto"><p>Guten Tag.</p></div>

<div class="exp-tag exp-tag-language-block exp-tag-language-block--dir-auto" data-exp-tag="language_block" lang="en" dir="auto"><p>Good day.</p></div>
</div>
```

**API** (`customTags` of the rich text field in REST and GraphQL, next to the HTML):

```json
[
  {
    "name": "parallel_text",
    "tag": "parallel_text",
    "library": true,
    "inline": false,
    "attributes": [
      {
        "name": "label",
        "type": "text",
        "value": "Original and translation"
      }
    ],
    "errors": [],
    "text": "Guten Tag. Good day.",
    "children": [
      {
        "name": "language_block",
        "tag": "language_block",
        "library": true,
        "inline": false,
        "attributes": [
          {
            "name": "lang",
            "type": "text",
            "value": "de"
          },
          {
            "name": "dir",
            "type": "select",
            "value": "auto"
          }
        ],
        "errors": [],
        "text": "Guten Tag.",
        "children": []
      },
      {
        "name": "language_block",
        "tag": "language_block",
        "library": true,
        "inline": false,
        "attributes": [
          {
            "name": "lang",
            "type": "text",
            "value": "en"
          },
          {
            "name": "dir",
            "type": "select",
            "value": "auto"
          }
        ],
        "errors": [],
        "text": "Good day.",
        "children": []
      }
    ]
  }
]
```
