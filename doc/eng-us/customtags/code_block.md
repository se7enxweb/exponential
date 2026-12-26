# Code block (`code_block`)

A block custom tag of the family layout, in the default set since 6.0.15. Program code shown in a fixed-width font, with its language, a file name and a copy button. The copy button announces its result in its own label; the code stays selectable text. The module `customtags/code_block.js` only enhances it; it reads well without it.

Format of every part: [Custom tag definition reference](../reference/custom-tag-definition.md); the family: [overview](README.md).

## Definition

```ini
[code_block]
Label=Code block
Description=Program code shown in a fixed-width font, with its language, a file name and a copy button.
Family=layout
Since=6.0.15
Icon=code
InDefaultSet=true
CustomAttributes[]
CustomAttributes[]=language
CustomAttributes[]=filename
CustomAttributes[]=line_numbers
CustomAttributes[]=highlight
AttributeType[language]=select
AttributeDefault[language]=plain
AttributeOptions[language]=plain;bash;shell;powershell;php;javascript;typescript;json;yaml;ini;xml;html;css;sql;python;ruby;go;rust;java;kotlin;csharp;c;cpp;swift;dockerfile;nginx;apache;diff;markdown;twig;smarty
AttributeLabel[language]=Language
AttributeType[filename]=text
AttributeMax[filename]=200
AttributeLabel[filename]=File name
AttributeType[line_numbers]=boolean
AttributeDefault[line_numbers]=false
AttributeLabel[line_numbers]=Line numbers
AttributeType[highlight]=text
AttributeMax[highlight]=64
AttributeValidation[highlight]=^[0-9]+(-[0-9]+)?(,[0-9]+(-[0-9]+)?)*$
AttributeLabel[highlight]=Highlighted lines
Contains=text
JavaScript[]
JavaScript[]=customtags/code_block.js
StyleSheets[]
StyleSheets[]=customtags/layout.css
Outputs[]
Outputs[]=email
```

## Stored form (ezxml)

The tag in stored rich text, its attributes in the `custom:` namespace (§12 of the reference):

```xml
<paragraph><custom name="code_block" custom:language="plain" custom:line_numbers="false">Text</custom></paragraph>
```

## Typing it by hand

In the simplified XML input (imports, the REST and GraphQL content APIs, `exp:content` scripts), without the prefix:

```xml
<custom name="code_block" language="plain" line_numbers="false">Text</custom>
```

An invalid value is refused; for example

```xml
<custom name="code_block" language="purple">x</custom>
```

gives

> Custom tag 'code_block' at /section/paragraph[1]/custom[1]: The attribute 'language' must be one of: plain, bash, shell, powershell, php, javascript, typescript, json, yaml, ini, xml, html, css, sql, python, ruby, go, rust, java, kotlin, csharp, c, cpp, swift, dockerfile, nginx, apache, diff, markdown, twig, smarty.

## Inserting it with the online editor

1. Place the cursor where the tag goes.
2. Choose the custom tag button of the toolbar, then **Code block**.
3. Fill in the dialog and choose **OK**. Double-click the tag to open the dialog again.

| Attribute | Type | Field in the dialog | Required |
|---|---|---|---|
| `language` | select | drop-down list: plain, bash, shell, powershell, php, javascript, typescript, json, yaml, ini, xml, html, css, sql, python, ruby, go, rust, java, kotlin, csharp, c, cpp, swift, dockerfile, nginx, apache, diff, markdown, twig, smarty (default plain) | no |
| `filename` | text | text field (File name, at most 200 characters) | no |
| `line_numbers` | boolean | checkbox (Line numbers) | no |
| `highlight` | text | text field (Highlighted lines, at most 64 characters) | no |

- `highlight`: Line numbers and ranges, such as 2,5-7.

The dialog shows these fields in this order; its screenshot (`images/code_block-dialog.png`) is added once a site runs 6.0.15.

## Outputs

The HTML each output gets for the stored example above (style sheet and script links, printed once per text on the web, left out):

**Web**

```html
<figure class="exp-tag exp-tag-code-block exp-tag-code-block--language-plain" data-exp-tag="code_block" data-exp-copy="Copy" data-exp-copied="Copied"><pre class="exp-tag-code-block__pre"><code class="language-plain">Text</code></pre></figure>
```

**E-mail**

```html
<pre>Text</pre>
```

**Print and PDF**

```html
<figure class="exp-tag exp-tag-code-block exp-tag-code-block--language-plain" data-exp-tag="code_block" data-exp-copy="Copy" data-exp-copied="Copied"><pre class="exp-tag-code-block__pre"><code class="language-plain">Text</code></pre></figure>
```

**API** (`customTags` of the rich text field in REST and GraphQL, next to the HTML):

```json
[
  {
    "name": "code_block",
    "tag": "code_block",
    "library": true,
    "inline": false,
    "attributes": [
      {
        "name": "language",
        "type": "select",
        "value": "plain"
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
    "text": "Text",
    "children": []
  }
]
```
