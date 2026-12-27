# Code changes (`diff_block`)

A block custom tag of the family layout, since 6.0.15, switched on with `[CustomTagSettings] EnabledLibraryTags[]`. Changes to a file as a diff, with added and removed lines marked. Added and removed lines become `ins` and `del`, so their meaning is not shown by color alone. The module `customtags/diff_block.js` only enhances it; it reads well without it.

Format of every part: [Custom tag definition reference](../reference/custom-tag-definition.md); the family: [overview](README.md).

## Definition

```ini
[diff_block]
Label=Code changes
Description=Changes to a file as a diff, with added and removed lines marked.
Family=layout
Since=6.0.15
Icon=file-diff
CustomAttributes[]
CustomAttributes[]=filename
AttributeType[filename]=text
AttributeMax[filename]=200
AttributeLabel[filename]=File name
Contains=text
JavaScript[]
JavaScript[]=customtags/diff_block.js
StyleSheets[]
StyleSheets[]=customtags/layout.css
Outputs[]
Outputs[]=email
```

## Stored form (ezxml)

The tag in stored rich text, its attributes in the `custom:` namespace (§12 of the reference):

```xml
<paragraph><custom name="diff_block">Text</custom></paragraph>
```

## Typing it by hand

In the simplified XML input (imports, the REST and GraphQL content APIs, `exp:content` scripts), without the prefix:

```xml
<custom name="diff_block">Text</custom>
```

An invalid value is refused; for example

```xml
<custom name="diff_block" filename="xxxxxxxxxxxx...">x</custom>  <!-- 210 characters -->
```

gives

> Custom tag 'diff_block' at /section/paragraph[1]/custom[1]: The attribute 'filename' must be at most 200 characters long.

## Inserting it with the online editor

1. Place the cursor where the tag goes.
2. Choose the custom tag button of the toolbar, then **Code changes**.
3. Fill in the dialog and choose **OK**. Double-click the tag to open the dialog again.

| Attribute | Type | Field in the dialog | Required |
|---|---|---|---|
| `filename` | text | text field (File name, at most 200 characters) | no |

The dialog shows these fields in this order; its screenshot (`images/diff_block-dialog.png`) is added once a site runs 6.0.15.

## Outputs

The HTML each output gets for the stored example above (style sheet and script links, printed once per text on the web, left out):

**Web**

```html
<figure class="exp-tag exp-tag-diff-block" data-exp-tag="diff_block"><pre class="exp-tag-diff-block__pre"><code class="language-diff">Text</code></pre></figure>
```

**E-mail**

```html
<pre>Text</pre>
```

**Print and PDF**

```html
<figure class="exp-tag exp-tag-diff-block" data-exp-tag="diff_block"><pre class="exp-tag-diff-block__pre"><code class="language-diff">Text</code></pre></figure>
```

**API** (`customTags` of the rich text field in REST and GraphQL, next to the HTML):

```json
[
  {
    "name": "diff_block",
    "tag": "diff_block",
    "library": true,
    "inline": false,
    "attributes": [
      {
        "name": "filename",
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
