# Do not translate (`no_translate`)

An inline custom tag of the family layout, since 6.0.15, switched on with `[CustomTagSettings] EnabledLibraryTags[]`. Keeps names and terms unchanged when the page is machine-translated.

Format of every part: [Custom tag definition reference](../reference/custom-tag-definition.md); the family: [overview](README.md).

## Definition

```ini
[no_translate]
Label=Do not translate
Description=Keeps names and terms unchanged when the page is machine-translated.
Family=layout
Since=6.0.15
Icon=translate
CustomAttributes[]
Contains=inline
StyleSheets[]
StyleSheets[]=customtags/layout.css
```

## Stored form (ezxml)

The tag in stored rich text, its attributes in the `custom:` namespace (§12 of the reference):

```xml
<paragraph>A <custom name="no_translate">Text</custom> B</paragraph>
```

## Typing it by hand

In the simplified XML input (imports, the REST and GraphQL content APIs, `exp:content` scripts), without the prefix:

```xml
<paragraph>A <custom name="no_translate">Text</custom> B</paragraph>
```

An attribute the tag does not have is refused; for example

```xml
<custom name="no_translate" colour="red">x</custom>
```

gives

> Attribute 'custom:colour' is not allowed in <custom> element.

## Inserting it with the online editor

1. Place the cursor where the tag goes; select the text it wraps first.
2. Choose the custom tag button of the toolbar, then **Do not translate**.
3. Fill in the dialog and choose **Insert**. Double-click the tag to open the dialog again.

The tag has no attributes; the dialog inserts it at once.

## Outputs

The HTML each output gets for the stored example above (style sheet and script links, printed once per text on the web, left out):

**Web**

```html
<p>A 
<span class="exp-tag exp-tag-no-translate" data-exp-tag="no_translate" translate="no">Text</span>
 B</p>
```

**E-mail**

```html
<p>A 
<span class="exp-tag exp-tag-no-translate" data-exp-tag="no_translate" translate="no">Text</span>
 B</p>
```

**Print and PDF**

```html
<p>A 
<span class="exp-tag exp-tag-no-translate" data-exp-tag="no_translate" translate="no">Text</span>
 B</p>
```

**API** (`customTags` of the rich text field in REST and GraphQL, next to the HTML):

```json
[
  {
    "name": "no_translate",
    "tag": "no_translate",
    "library": true,
    "inline": true,
    "attributes": [],
    "errors": [],
    "text": "Text",
    "children": []
  }
]
```
