# Inline separator (`inline_separator`)

An inline custom tag of the family layout, since 6.0.15, switched on with `[CustomTagSettings] EnabledLibraryTags[]`. A small separator between items on one line, such as a middle dot.

Format of every part: [Custom tag definition reference](../reference/custom-tag-definition.md); the family: [overview](README.md).

## Definition

```ini
[inline_separator]
Label=Inline separator
Description=A small separator between items on one line, such as a middle dot.
Family=layout
Since=6.0.15
Icon=separator-dot
CustomAttributes[]
CustomAttributes[]=symbol
AttributeType[symbol]=select
AttributeDefault[symbol]=dot
AttributeOptions[symbol]=dot;bar;slash;bullet;dash
AttributeLabel[symbol]=Symbol
Contains=none
StyleSheets[]
StyleSheets[]=customtags/layout.css
```

## Stored form (ezxml)

The tag in stored rich text, its attributes in the `custom:` namespace (§12 of the reference):

```xml
<paragraph>A <custom name="inline_separator" custom:symbol="dot"></custom> B</paragraph>
```

## Typing it by hand

In the simplified XML input (imports, the REST and GraphQL content APIs, `exp:content` scripts), without the prefix:

```xml
<paragraph>A <custom name="inline_separator" symbol="dot"></custom> B</paragraph>
```

An invalid value is refused; for example

```xml
<custom name="inline_separator" symbol="purple">x</custom>
```

gives

> Custom tag 'inline_separator' at /section/paragraph[1]/custom[1]: The attribute 'symbol' must be one of: dot, bar, slash, bullet, dash.

## Inserting it with the online editor

1. Place the cursor where the tag goes; select the text it wraps first.
2. Choose the custom tag button of the toolbar, then **Inline separator**.
3. Fill in the dialog and choose **OK**. Double-click the tag to open the dialog again.

| Attribute | Type | Field in the dialog | Required |
|---|---|---|---|
| `symbol` | select | drop-down list: dot, bar, slash, bullet, dash (default dot) | no |

The dialog shows these fields in this order; its screenshot (`images/inline_separator-dialog.png`) is added once a site runs 6.0.15.

## Outputs

The HTML each output gets for the stored example above (style sheet and script links, printed once per text on the web, left out):

**Web**

```html
<p>A 
<span class="exp-tag exp-tag-inline-separator exp-tag-inline-separator--symbol-dot" data-exp-tag="inline_separator" aria-hidden="true"></span>
 B</p>
```

**E-mail**

```html
<p>A 
<span class="exp-tag exp-tag-inline-separator exp-tag-inline-separator--symbol-dot" data-exp-tag="inline_separator" aria-hidden="true"></span>
 B</p>
```

**Print and PDF**

```html
<p>A 
<span class="exp-tag exp-tag-inline-separator exp-tag-inline-separator--symbol-dot" data-exp-tag="inline_separator" aria-hidden="true"></span>
 B</p>
```

**API** (`customTags` of the rich text field in REST and GraphQL, next to the HTML):

```json
[
  {
    "name": "inline_separator",
    "tag": "inline_separator",
    "library": true,
    "inline": true,
    "attributes": [
      {
        "name": "symbol",
        "type": "select",
        "value": "dot"
      }
    ],
    "errors": [],
    "text": "",
    "children": []
  }
]
```
