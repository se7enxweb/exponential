# Editor comment (`editor_comment`)

An inline custom tag of the family layout, since 6.0.15, switched on with `[CustomTagSettings] EnabledLibraryTags[]`. A comment for the editors that is stored with the text but never published. The content stays in the stored text, so the editing interface still shows it; no output shows it.

Format of every part: [Custom tag definition reference](../reference/custom-tag-definition.md); the family: [overview](README.md).

## Definition

```ini
[editor_comment]
Label=Editor comment
Description=A comment for the editors that is stored with the text but never published.
Family=layout
Since=6.0.15
Icon=comment-hidden
CustomAttributes[]
Contains=inline
StyleSheets[]
StyleSheets[]=customtags/layout.css
Outputs[]
Outputs[]=email
Outputs[]=print
```

## Stored form (ezxml)

The tag in stored rich text, its attributes in the `custom:` namespace (§12 of the reference):

```xml
<paragraph>A <custom name="editor_comment">Text</custom> B</paragraph>
```

## Typing it by hand

In the simplified XML input (imports, the REST and GraphQL content APIs, `exp:content` scripts), without the prefix:

```xml
<paragraph>A <custom name="editor_comment">Text</custom> B</paragraph>
```

An attribute the tag does not have is refused; for example

```xml
<custom name="editor_comment" colour="red">x</custom>
```

gives

> Attribute 'custom:colour' is not allowed in <custom> element.

## Inserting it with the online editor

1. Place the cursor where the tag goes; select the text it wraps first.
2. Choose the custom tag button of the toolbar, then **Editor comment**.
3. Fill in the dialog and choose **OK**. Double-click the tag to open the dialog again.

The tag has no attributes; the dialog inserts it at once.

## Outputs

The HTML each output gets for the stored example above (style sheet and script links, printed once per text on the web, left out):

**Web**

```html
<p>A 
<span class="exp-tag exp-tag-editor-comment" data-exp-tag="editor_comment" hidden></span>
 B</p>
```

**E-mail**

```html
<p>A 

 B</p>
```

**Print and PDF**

```html
<p>A 

 B</p>
```

**API** (`customTags` of the rich text field in REST and GraphQL, next to the HTML):

```json
[
  {
    "name": "editor_comment",
    "tag": "editor_comment",
    "library": true,
    "inline": true,
    "attributes": [],
    "errors": [],
    "text": "Text",
    "children": []
  }
]
```
