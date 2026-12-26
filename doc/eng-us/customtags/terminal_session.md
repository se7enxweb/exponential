# Terminal session (`terminal_session`)

A block custom tag of the family layout, since 6.0.15, switched on with `[CustomTagSettings] EnabledLibraryTags[]`. Commands typed in a terminal and their output, with a prompt before each command. Start each command line with the prompt, as in the terminal.

Format of every part: [Custom tag definition reference](../reference/custom-tag-definition.md); the family: [overview](README.md).

## Definition

```ini
[terminal_session]
Label=Terminal session
Description=Commands typed in a terminal and their output, with a prompt before each command.
Family=layout
Since=6.0.15
Icon=terminal
CustomAttributes[]
CustomAttributes[]=prompt
CustomAttributes[]=title
AttributeType[prompt]=text
AttributeDefault[prompt]=$
AttributeMax[prompt]=16
AttributeLabel[prompt]=Prompt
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
<paragraph><custom name="terminal_session" custom:prompt="$" custom:title="Title">Text</custom></paragraph>
```

## Typing it by hand

In the simplified XML input (imports, the REST and GraphQL content APIs, `exp:content` scripts), without the prefix:

```xml
<custom name="terminal_session" prompt="$" title="Title">Text</custom>
```

An invalid value is refused; for example

```xml
<custom name="terminal_session" prompt="xxxxxxxxxxxxxxxxxxxxxxxxxx">x</custom>
```

gives

> Custom tag 'terminal_session' at /section/paragraph[1]/custom[1]: The attribute 'prompt' must be at most 16 characters long.

## Inserting it with the online editor

1. Place the cursor where the tag goes.
2. Choose the custom tag button of the toolbar, then **Terminal session**.
3. Fill in the dialog and choose **OK**. Double-click the tag to open the dialog again.

| Attribute | Type | Field in the dialog | Required |
|---|---|---|---|
| `prompt` | text | text field (Prompt, at most 16 characters) | no |
| `title` | text | text field (Title, at most 120 characters) | no |

The dialog shows these fields in this order; its screenshot (`images/terminal_session-dialog.png`) is added once a site runs 6.0.15.

## Outputs

The HTML each output gets for the stored example above (style sheet and script links, printed once per text on the web, left out):

**Web**

```html
<figure class="exp-tag exp-tag-terminal-session" data-exp-tag="terminal_session"><figcaption class="exp-tag-terminal-session__title">Title</figcaption><pre class="exp-tag-terminal-session__pre" data-exp-prompt="$"><samp>Text</samp></pre></figure>
```

**E-mail**

```html
<p><strong>Title</strong></p><pre>Text</pre>
```

**Print and PDF**

```html
<figure class="exp-tag exp-tag-terminal-session" data-exp-tag="terminal_session"><figcaption class="exp-tag-terminal-session__title">Title</figcaption><pre class="exp-tag-terminal-session__pre" data-exp-prompt="$"><samp>Text</samp></pre></figure>
```

**API** (`customTags` of the rich text field in REST and GraphQL, next to the HTML):

```json
[
  {
    "name": "terminal_session",
    "tag": "terminal_session",
    "library": true,
    "inline": false,
    "attributes": [
      {
        "name": "prompt",
        "type": "text",
        "value": "$"
      },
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
