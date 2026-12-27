# Expected result (`expected_result`)

A block custom tag of the family layout, since 6.0.15, switched on with `[CustomTagSettings] EnabledLibraryTags[]`. What the reader should see after a step, so they can check they got it right.

Format of every part: [Custom tag definition reference](../reference/custom-tag-definition.md); the family: [overview](README.md).

## Definition

```ini
[expected_result]
Label=Expected result
Description=What the reader should see after a step, so they can check they got it right.
Family=layout
Since=6.0.15
Icon=check-circle
CustomAttributes[]
CustomAttributes[]=title
AttributeType[title]=text
AttributeMax[title]=120
AttributeLabel[title]=Title
Contains=block
StyleSheets[]
StyleSheets[]=customtags/layout.css
SearchText[]
SearchText[]=title
```

## Stored form (ezxml)

The tag in stored rich text, its attributes in the `custom:` namespace (§12 of the reference):

```xml
<paragraph><custom name="expected_result" custom:title="Title"><paragraph>Text</paragraph></custom></paragraph>
```

## Typing it by hand

In the simplified XML input (imports, the REST and GraphQL content APIs, `exp:content` scripts), without the prefix:

```xml
<custom name="expected_result" title="Title"><paragraph>Text</paragraph></custom>
```

An invalid value is refused; for example

```xml
<custom name="expected_result" title="xxxxxxxxxxxx..."><paragraph>x</paragraph></custom>  <!-- 130 characters -->
```

gives

> Custom tag 'expected_result' at /section/paragraph[1]/custom[1]: The attribute 'title' must be at most 120 characters long.

## Inserting it with the online editor

1. Place the cursor where the tag goes.
2. Choose the custom tag button of the toolbar, then **Expected result**.
3. Fill in the dialog and choose **OK**. Double-click the tag to open the dialog again.

| Attribute | Type | Field in the dialog | Required |
|---|---|---|---|
| `title` | text | text field (Title, at most 120 characters) | no |

- `title`: Default: "Result".

The dialog shows these fields in this order; its screenshot (`images/expected_result-dialog.png`) is added once a site runs 6.0.15.

## Outputs

The HTML each output gets for the stored example above (style sheet and script links, printed once per text on the web, left out):

**Web**

```html
<div class="exp-tag exp-tag-expected-result" data-exp-tag="expected_result" role="note" aria-labelledby="exp-tag-expected_result-1"><p class="exp-tag-expected-result__title" id="exp-tag-expected_result-1">Title</p><div class="exp-tag-expected-result__body"><p>Text</p></div></div>
```

**E-mail**

```html
<div class="exp-tag exp-tag-expected-result" data-exp-tag="expected_result" role="note" aria-labelledby="exp-tag-expected_result-1"><p class="exp-tag-expected-result__title" id="exp-tag-expected_result-1">Title</p><div class="exp-tag-expected-result__body"><p>Text</p></div></div>
```

**Print and PDF**

```html
<div class="exp-tag exp-tag-expected-result" data-exp-tag="expected_result" role="note" aria-labelledby="exp-tag-expected_result-1"><p class="exp-tag-expected-result__title" id="exp-tag-expected_result-1">Title</p><div class="exp-tag-expected-result__body"><p>Text</p></div></div>
```

**API** (`customTags` of the rich text field in REST and GraphQL, next to the HTML):

```json
[
  {
    "name": "expected_result",
    "tag": "expected_result",
    "library": true,
    "inline": false,
    "attributes": [
      {
        "name": "title",
        "type": "text",
        "value": "Title"
      }
    ],
    "errors": [],
    "text": "Text",
    "children": []
  }
]
```
