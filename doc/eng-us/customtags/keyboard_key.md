# Keyboard key (`keyboard_key`)

An inline custom tag of the family layout, in the default set since 6.0.15. A key or key combination the reader presses, such as Ctrl+C. Write a combination with + between the keys.

Format of every part: [Custom tag definition reference](../reference/custom-tag-definition.md); the family: [overview](README.md).

## Definition

```ini
[keyboard_key]
Label=Keyboard key
Description=A key or key combination the reader presses, such as Ctrl+C.
Family=layout
Since=6.0.15
Icon=keyboard
InDefaultSet=true
CustomAttributes[]
Contains=text
StyleSheets[]
StyleSheets[]=customtags/layout.css
```

## Stored form (ezxml)

The tag in stored rich text, its attributes in the `custom:` namespace (§12 of the reference):

```xml
<paragraph>A <custom name="keyboard_key">Text</custom> B</paragraph>
```

## Typing it by hand

In the simplified XML input (imports, the REST and GraphQL content APIs, `exp:content` scripts), without the prefix:

```xml
<paragraph>A <custom name="keyboard_key">Text</custom> B</paragraph>
```

An attribute the tag does not have is refused; for example

```xml
<custom name="keyboard_key" colour="red">x</custom>
```

gives

> Attribute 'custom:colour' is not allowed in <custom> element.

## Inserting it with the online editor

1. Place the cursor where the tag goes; select the text it wraps first.
2. Choose the custom tag button of the toolbar, then **Keyboard key**.
3. Fill in the dialog and choose **Insert**. Double-click the tag to open the dialog again.

The tag has no attributes; the dialog inserts it at once.

## Outputs

The HTML each output gets for the stored example above (style sheet and script links, printed once per text on the web, left out):

**Web**

```html
<p>A 
<kbd class="exp-tag exp-tag-keyboard-key" data-exp-tag="keyboard_key">Text</kbd>
 B</p>
```

**E-mail**

```html
<p>A 
<kbd class="exp-tag exp-tag-keyboard-key" data-exp-tag="keyboard_key">Text</kbd>
 B</p>
```

**Print and PDF**

```html
<p>A 
<kbd class="exp-tag exp-tag-keyboard-key" data-exp-tag="keyboard_key">Text</kbd>
 B</p>
```

**API** (`customTags` of the rich text field in REST and GraphQL, next to the HTML):

```json
[
  {
    "name": "keyboard_key",
    "tag": "keyboard_key",
    "library": true,
    "inline": true,
    "attributes": [],
    "errors": [],
    "text": "Text",
    "children": []
  }
]
```
