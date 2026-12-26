# Reflection prompt (`reflection_prompt`)

A block custom tag of the family layout, since 6.0.15, switched on with `[CustomTagSettings] EnabledLibraryTags[]`. A question that invites the reader to stop and think about what they read.

Format of every part: [Custom tag definition reference](../reference/custom-tag-definition.md); the family: [overview](README.md).

## Definition

```ini
[reflection_prompt]
Label=Reflection prompt
Description=A question that invites the reader to stop and think about what they read.
Family=layout
Since=6.0.15
Icon=question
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
<paragraph><custom name="reflection_prompt" custom:title="Title"><paragraph>Text</paragraph></custom></paragraph>
```

## Typing it by hand

In the simplified XML input (imports, the REST and GraphQL content APIs, `exp:content` scripts), without the prefix:

```xml
<custom name="reflection_prompt" title="Title"><paragraph>Text</paragraph></custom>
```

An invalid value is refused; for example

```xml
<custom name="reflection_prompt" title="xxxxxxxxxxxx..."><paragraph>x</paragraph></custom>  <!-- 130 characters -->
```

gives

> Custom tag 'reflection_prompt' at /section/paragraph[1]/custom[1]: The attribute 'title' must be at most 120 characters long.

## Inserting it with the online editor

1. Place the cursor where the tag goes.
2. Choose the custom tag button of the toolbar, then **Reflection prompt**.
3. Fill in the dialog and choose **OK**. Double-click the tag to open the dialog again.

| Attribute | Type | Field in the dialog | Required |
|---|---|---|---|
| `title` | text | text field (Title, at most 120 characters) | no |

- `title`: Default: "Think about it".

The dialog shows these fields in this order; its screenshot (`images/reflection_prompt-dialog.png`) is added once a site runs 6.0.15.

## Outputs

The HTML each output gets for the stored example above (style sheet and script links, printed once per text on the web, left out):

**Web**

```html
<aside class="exp-tag exp-tag-reflection-prompt" data-exp-tag="reflection_prompt" role="note" aria-labelledby="exp-tag-reflection_prompt-1"><p class="exp-tag-reflection-prompt__title" id="exp-tag-reflection_prompt-1">Title</p><div class="exp-tag-reflection-prompt__body"><p>Text</p></div></aside>
```

**E-mail**

```html
<aside class="exp-tag exp-tag-reflection-prompt" data-exp-tag="reflection_prompt" role="note" aria-labelledby="exp-tag-reflection_prompt-1"><p class="exp-tag-reflection-prompt__title" id="exp-tag-reflection_prompt-1">Title</p><div class="exp-tag-reflection-prompt__body"><p>Text</p></div></aside>
```

**Print and PDF**

```html
<aside class="exp-tag exp-tag-reflection-prompt" data-exp-tag="reflection_prompt" role="note" aria-labelledby="exp-tag-reflection_prompt-1"><p class="exp-tag-reflection-prompt__title" id="exp-tag-reflection_prompt-1">Title</p><div class="exp-tag-reflection-prompt__body"><p>Text</p></div></aside>
```

**API** (`customTags` of the rich text field in REST and GraphQL, next to the HTML):

```json
[
  {
    "name": "reflection_prompt",
    "tag": "reflection_prompt",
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
