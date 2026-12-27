# Program output (`code_output`)

A block custom tag of the family layout, since 6.0.15, switched on with `[CustomTagSettings] EnabledLibraryTags[]`. The output a program or command produced, set apart from the code.

Format of every part: [Custom tag definition reference](../reference/custom-tag-definition.md); the family: [overview](README.md).

## Definition

```ini
[code_output]
Label=Program output
Description=The output a program or command produced, set apart from the code.
Family=layout
Since=6.0.15
Icon=terminal
CustomAttributes[]
CustomAttributes[]=title
AttributeType[title]=text
AttributeMax[title]=120
AttributeLabel[title]=Title
Contains=text
StyleSheets[]
StyleSheets[]=customtags/layout.css
SearchText[]
SearchText[]=title
Outputs[]
Outputs[]=email
```

## Stored form (ezxml)

The tag in stored rich text, its attributes in the `custom:` namespace (§12 of the reference):

```xml
<paragraph><custom name="code_output" custom:title="Title">Text</custom></paragraph>
```

## Typing it by hand

In the simplified XML input (imports, the REST and GraphQL content APIs, `exp:content` scripts), without the prefix:

```xml
<custom name="code_output" title="Title">Text</custom>
```

An invalid value is refused; for example

```xml
<custom name="code_output" title="xxxxxxxxxxxx...">x</custom>  <!-- 130 characters -->
```

gives

> Custom tag 'code_output' at /section/paragraph[1]/custom[1]: The attribute 'title' must be at most 120 characters long.

## Inserting it with the online editor

1. Place the cursor where the tag goes.
2. Choose the custom tag button of the toolbar, then **Program output**.
3. Fill in the dialog and choose **OK**. Double-click the tag to open the dialog again.

| Attribute | Type | Field in the dialog | Required |
|---|---|---|---|
| `title` | text | text field (Title, at most 120 characters) | no |

- `title`: Default: "Output".

The dialog shows these fields in this order; its screenshot (`images/code_output-dialog.png`) is added once a site runs 6.0.15.

## Outputs

The HTML each output gets for the stored example above (style sheet and script links, printed once per text on the web, left out):

**Web**

```html
<figure class="exp-tag exp-tag-code-output" data-exp-tag="code_output"><figcaption class="exp-tag-code-output__title">Title</figcaption><pre class="exp-tag-code-output__pre"><samp>Text</samp></pre></figure>
```

**E-mail**

```html
<p><strong>Title</strong></p><pre>Text</pre>
```

**Print and PDF**

```html
<figure class="exp-tag exp-tag-code-output" data-exp-tag="code_output"><figcaption class="exp-tag-code-output__title">Title</figcaption><pre class="exp-tag-code-output__pre"><samp>Text</samp></pre></figure>
```

**API** (`customTags` of the rich text field in REST and GraphQL, next to the HTML):

```json
[
  {
    "name": "code_output",
    "tag": "code_output",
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
