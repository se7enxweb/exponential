# Code group (`code_group`)

A block custom tag of the family layout, since 6.0.15, switched on with `[CustomTagSettings] EnabledLibraryTags[]`. The same example in several languages or variants, shown one at a time by tabs. ARIA tabs with arrow keys; the reader's choice of language is remembered. Without JavaScript all blocks are shown. It holds the tags [`code_block`](code_block.md). The module `customtags/code_group.js` only enhances it; it reads well without it.

Format of every part: [Custom tag definition reference](../reference/custom-tag-definition.md); the family: [overview](README.md).

## Definition

```ini
[code_group]
Label=Code group
Description=The same example in several languages or variants, shown one at a time by tabs.
Family=layout
Since=6.0.15
Icon=window-stack
CustomAttributes[]
CustomAttributes[]=label
AttributeType[label]=text
AttributeMax[label]=80
AttributeLabel[label]=Name for screen readers
Contains=block
AllowedChildren[]
AllowedChildren[]=code_block
JavaScript[]
JavaScript[]=customtags/code_group.js
StyleSheets[]
StyleSheets[]=customtags/layout.css
```

## Stored form (ezxml)

The tag in stored rich text, its attributes in the `custom:` namespace (§12 of the reference):

```xml
<paragraph><custom name="code_group"><paragraph><custom name="code_block" custom:language="php">echo 1;</custom></paragraph><paragraph><custom name="code_block" custom:language="python">print(1)</custom></paragraph></custom></paragraph>
```

## Typing it by hand

In the simplified XML input (imports, the REST and GraphQL content APIs, `exp:content` scripts), without the prefix:

```xml
<custom name="code_group"><paragraph><custom name="code_block" language="php">echo 1;</custom></paragraph><paragraph><custom name="code_block" language="python">print(1)</custom></paragraph></custom>
```

An invalid value is refused; for example

```xml
<custom name="code_group" label="xxxxxxxxxxxx..."><paragraph>x</paragraph></custom>  <!-- 90 characters -->
```

gives

> Custom tag 'code_group' at /section/paragraph[1]/custom[1]: The attribute 'label' must be at most 80 characters long.

## Inserting it with the online editor

1. Place the cursor where the tag goes.
2. Choose the custom tag button of the toolbar, then **Code group**.
3. Fill in the dialog and choose **OK**. Double-click the tag to open the dialog again.

| Attribute | Type | Field in the dialog | Required |
|---|---|---|---|
| `label` | text | text field (Name for screen readers, at most 80 characters) | no |

The dialog shows these fields in this order; its screenshot (`images/code_group-dialog.png`) is added once a site runs 6.0.15.

## Outputs

The HTML each output gets for the stored example above (style sheet and script links, printed once per text on the web, left out):

**Web**

```html
<div class="exp-tag exp-tag-code-group" data-exp-tag="code_group">
<figure class="exp-tag exp-tag-code-block exp-tag-code-block--language-php" data-exp-tag="code_block" data-exp-copy="Copy" data-exp-copied="Copied"><pre class="exp-tag-code-block__pre"><code class="language-php">echo 1;</code></pre></figure>

<figure class="exp-tag exp-tag-code-block exp-tag-code-block--language-python" data-exp-tag="code_block" data-exp-copy="Copy" data-exp-copied="Copied"><pre class="exp-tag-code-block__pre"><code class="language-python">print(1)</code></pre></figure>
</div>
```

**E-mail**

```html
<div class="exp-tag exp-tag-code-group" data-exp-tag="code_group"><pre>echo 1;</pre>
<pre>print(1)</pre>
</div>
```

**Print and PDF**

```html
<div class="exp-tag exp-tag-code-group" data-exp-tag="code_group">
<figure class="exp-tag exp-tag-code-block exp-tag-code-block--language-php" data-exp-tag="code_block" data-exp-copy="Copy" data-exp-copied="Copied"><pre class="exp-tag-code-block__pre"><code class="language-php">echo 1;</code></pre></figure>

<figure class="exp-tag exp-tag-code-block exp-tag-code-block--language-python" data-exp-tag="code_block" data-exp-copy="Copy" data-exp-copied="Copied"><pre class="exp-tag-code-block__pre"><code class="language-python">print(1)</code></pre></figure>
</div>
```

**API** (`customTags` of the rich text field in REST and GraphQL, next to the HTML):

```json
[
  {
    "name": "code_group",
    "tag": "code_group",
    "library": true,
    "inline": false,
    "attributes": [
      {
        "name": "label",
        "type": "text",
        "value": null
      }
    ],
    "errors": [],
    "text": "echo 1; print(1)",
    "children": [
      {
        "name": "code_block",
        "tag": "code_block",
        "library": true,
        "inline": false,
        "attributes": [
          {
            "name": "language",
            "type": "select",
            "value": "php"
          },
          {
            "name": "filename",
            "type": "text",
            "value": null
          },
          {
            "name": "line_numbers",
            "type": "boolean",
            "value": "false"
          },
          {
            "name": "highlight",
            "type": "text",
            "value": null
          }
        ],
        "errors": [],
        "text": "echo 1;",
        "children": []
      },
      {
        "name": "code_block",
        "tag": "code_block",
        "library": true,
        "inline": false,
        "attributes": [
          {
            "name": "language",
            "type": "select",
            "value": "python"
          },
          {
            "name": "filename",
            "type": "text",
            "value": null
          },
          {
            "name": "line_numbers",
            "type": "boolean",
            "value": "false"
          },
          {
            "name": "highlight",
            "type": "text",
            "value": null
          }
        ],
        "errors": [],
        "text": "print(1)",
        "children": []
      }
    ]
  }
]
```
