# Placeholder (`placeholder_text`)

An inline custom tag of the family layout, since 6.0.15, switched on with `[CustomTagSettings] EnabledLibraryTags[]`. A placeholder the reader replaces with their own value, such as your-domain.

Format of every part: [Custom tag definition reference](../reference/custom-tag-definition.md); the family: [overview](README.md).

## Definition

```ini
[placeholder_text]
Label=Placeholder
Description=A placeholder the reader replaces with their own value, such as your-domain.
Family=layout
Since=6.0.15
Icon=textarea
CustomAttributes[]
Contains=text
StyleSheets[]
StyleSheets[]=customtags/layout.css
```

## Stored form (ezxml)

The tag in stored rich text, its attributes in the `custom:` namespace (§12 of the reference):

```xml
<paragraph>A <custom name="placeholder_text">Text</custom> B</paragraph>
```

## Typing it by hand

In the simplified XML input (imports, the REST and GraphQL content APIs, `exp:content` scripts), without the prefix:

```xml
<paragraph>A <custom name="placeholder_text">Text</custom> B</paragraph>
```

An attribute the tag does not have is refused; for example

```xml
<custom name="placeholder_text" colour="red">x</custom>
```

gives

> Attribute 'custom:colour' is not allowed in <custom> element.

## Inserting it with the online editor

1. Place the cursor where the tag goes; select the text it wraps first.
2. Choose the custom tag button of the toolbar, then **Placeholder**.
3. Fill in the dialog and choose **Insert**. Double-click the tag to open the dialog again.

The tag has no attributes; the dialog inserts it at once.

## Outputs

The HTML each output gets for the stored example above (style sheet and script links, printed once per text on the web, left out):

**Web**

```html
<p>A 
<var class="exp-tag exp-tag-placeholder-text" data-exp-tag="placeholder_text">Text</var>
 B</p>
```

**E-mail**

```html
<p>A 
<var class="exp-tag exp-tag-placeholder-text" data-exp-tag="placeholder_text">Text</var>
 B</p>
```

**Print and PDF**

```html
<p>A 
<var class="exp-tag exp-tag-placeholder-text" data-exp-tag="placeholder_text">Text</var>
 B</p>
```

**API** (`customTags` of the rich text field in REST and GraphQL, next to the HTML):

```json
[
  {
    "name": "placeholder_text",
    "tag": "placeholder_text",
    "library": true,
    "inline": true,
    "attributes": [],
    "errors": [],
    "text": "Text",
    "children": []
  }
]
```
