# Command synopsis (`command_synopsis`)

A block custom tag of the family layout, since 6.0.15, switched on with `[CustomTagSettings] EnabledLibraryTags[]`. The syntax of a command with its options and arguments. Write optional parts in [square brackets] and placeholders in angle brackets, as man pages do.

Format of every part: [Custom tag definition reference](../reference/custom-tag-definition.md); the family: [overview](README.md).

## Definition

```ini
[command_synopsis]
Label=Command synopsis
Description=The syntax of a command with its options and arguments.
Family=layout
Since=6.0.15
Icon=synopsis
CustomAttributes[]
CustomAttributes[]=command
AttributeType[command]=text
AttributeRequired[command]=true
AttributeDefault[command]=console
AttributeMax[command]=80
AttributeLabel[command]=Command
Contains=text
StyleSheets[]
StyleSheets[]=customtags/layout.css
SearchText[]
SearchText[]=command
```

## Stored form (ezxml)

The tag in stored rich text, its attributes in the `custom:` namespace (§12 of the reference):

```xml
<paragraph><custom name="command_synopsis" custom:command="console">Text</custom></paragraph>
```

## Typing it by hand

In the simplified XML input (imports, the REST and GraphQL content APIs, `exp:content` scripts), without the prefix:

```xml
<custom name="command_synopsis" command="console">Text</custom>
```

An invalid value is refused; for example

```xml
<custom name="command_synopsis" command="xxxxxxxxxxxx...">x</custom>  <!-- 90 characters -->
```

gives

> Custom tag 'command_synopsis' at /section/paragraph[1]/custom[1]: The attribute 'command' must be at most 80 characters long.

## Inserting it with the online editor

1. Place the cursor where the tag goes.
2. Choose the custom tag button of the toolbar, then **Command synopsis**.
3. Fill in the dialog and choose **OK**. Double-click the tag to open the dialog again.

| Attribute | Type | Field in the dialog | Required |
|---|---|---|---|
| `command` | text | text field (Command, at most 80 characters) | yes |

The dialog shows these fields in this order; its screenshot (`images/command_synopsis-dialog.png`) is added once a site runs 6.0.15.

## Outputs

The HTML each output gets for the stored example above (style sheet and script links, printed once per text on the web, left out):

**Web**

```html
<pre class="exp-tag exp-tag-command-synopsis" data-exp-tag="command_synopsis"><code><strong class="exp-tag-command-synopsis__command">console</strong> Text</code></pre>
```

**E-mail**

```html
<pre class="exp-tag exp-tag-command-synopsis" data-exp-tag="command_synopsis"><code><strong class="exp-tag-command-synopsis__command">console</strong> Text</code></pre>
```

**Print and PDF**

```html
<pre class="exp-tag exp-tag-command-synopsis" data-exp-tag="command_synopsis"><code><strong class="exp-tag-command-synopsis__command">console</strong> Text</code></pre>
```

**API** (`customTags` of the rich text field in REST and GraphQL, next to the HTML):

```json
[
  {
    "name": "command_synopsis",
    "tag": "command_synopsis",
    "library": true,
    "inline": false,
    "attributes": [
      {
        "name": "command",
        "type": "text",
        "value": "console"
      }
    ],
    "errors": [],
    "text": "Text",
    "children": []
  }
]
```
