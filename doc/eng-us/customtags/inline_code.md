# Inline code (`inline_code`)

An inline custom tag of the family layout, in the default set since 6.0.15. A short piece of code, a command or an identifier inside a sentence.

Format of every part: [Custom tag definition reference](../reference/custom-tag-definition.md); the family: [overview](README.md).

## Definition

```ini
[inline_code]
Label=Inline code
Description=A short piece of code, a command or an identifier inside a sentence.
Family=layout
Since=6.0.15
Icon=code-slash
InDefaultSet=true
CustomAttributes[]
Contains=text
StyleSheets[]
StyleSheets[]=customtags/layout.css
```

## Stored form (ezxml)

The tag in stored rich text, its attributes in the `custom:` namespace (§12 of the reference):

```xml
<paragraph>A <custom name="inline_code">Text</custom> B</paragraph>
```

## Typing it by hand

In the simplified XML input (imports, the REST and GraphQL content APIs, `exp:content` scripts), without the prefix:

```xml
<paragraph>A <custom name="inline_code">Text</custom> B</paragraph>
```

An attribute the tag does not have is refused; for example

```xml
<custom name="inline_code" colour="red">x</custom>
```

gives

> Attribute 'custom:colour' is not allowed in <custom> element.

## Inserting it with the online editor

1. Place the cursor where the tag goes; select the text it wraps first.
2. Choose the custom tag button of the toolbar, then **Inline code**.
3. Fill in the dialog and choose **Insert**. Double-click the tag to open the dialog again.

The tag has no attributes; the dialog inserts it at once.

## Outputs

The HTML each output gets for the stored example above (style sheet and script links, printed once per text on the web, left out):

**Web**

```html
<p>A 
<code class="exp-tag exp-tag-inline-code" data-exp-tag="inline_code">Text</code>
 B</p>
```

**E-mail**

```html
<p>A 
<code class="exp-tag exp-tag-inline-code" data-exp-tag="inline_code">Text</code>
 B</p>
```

**Print and PDF**

```html
<p>A 
<code class="exp-tag exp-tag-inline-code" data-exp-tag="inline_code">Text</code>
 B</p>
```

**API** (`customTags` of the rich text field in REST and GraphQL, next to the HTML):

```json
[
  {
    "name": "inline_code",
    "tag": "inline_code",
    "library": true,
    "inline": true,
    "attributes": [],
    "errors": [],
    "text": "Text",
    "children": []
  }
]
```
