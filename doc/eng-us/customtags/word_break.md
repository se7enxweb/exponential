# Word break opportunity (`word_break`)

An inline custom tag of the family layout, since 6.0.15, switched on with `[CustomTagSettings] EnabledLibraryTags[]`. A place where a long word or address may break onto the next line, with or without a hyphen.

Format of every part: [Custom tag definition reference](../reference/custom-tag-definition.md); the family: [overview](README.md).

## Definition

```ini
[word_break]
Label=Word break opportunity
Description=A place where a long word or address may break onto the next line, with or without a hyphen.
Family=layout
Since=6.0.15
Icon=hyphen
CustomAttributes[]
CustomAttributes[]=hyphen
AttributeType[hyphen]=boolean
AttributeDefault[hyphen]=true
AttributeLabel[hyphen]=Show a hyphen
Contains=none
StyleSheets[]
StyleSheets[]=customtags/layout.css
```

## Stored form (ezxml)

The tag in stored rich text, its attributes in the `custom:` namespace (§12 of the reference):

```xml
<paragraph>A <custom name="word_break" custom:hyphen="true"></custom> B</paragraph>
```

## Typing it by hand

In the simplified XML input (imports, the REST and GraphQL content APIs, `exp:content` scripts), without the prefix:

```xml
<paragraph>A <custom name="word_break" hyphen="true"></custom> B</paragraph>
```

An invalid value is refused; for example

```xml
<custom name="word_break" hyphen="maybe">x</custom>
```

gives

> Custom tag 'word_break' at /section/paragraph[1]/custom[1]: The attribute 'hyphen' must be true or false.

## Inserting it with the online editor

1. Place the cursor where the tag goes; select the text it wraps first.
2. Choose the custom tag button of the toolbar, then **Word break opportunity**.
3. Fill in the dialog and choose **OK**. Double-click the tag to open the dialog again.

| Attribute | Type | Field in the dialog | Required |
|---|---|---|---|
| `hyphen` | boolean | checkbox (Show a hyphen) | no |

The dialog shows these fields in this order; its screenshot (`images/word_break-dialog.png`) is added once a site runs 6.0.15.

## Outputs

The HTML each output gets for the stored example above (style sheet and script links, printed once per text on the web, left out):

**Web**

```html
<p>A 
<span class="exp-tag exp-tag-word-break" data-exp-tag="word_break">&shy;</span>
 B</p>
```

**E-mail**

```html
<p>A 
<span class="exp-tag exp-tag-word-break" data-exp-tag="word_break">&shy;</span>
 B</p>
```

**Print and PDF**

```html
<p>A 
<span class="exp-tag exp-tag-word-break" data-exp-tag="word_break">&shy;</span>
 B</p>
```

**API** (`customTags` of the rich text field in REST and GraphQL, next to the HTML):

```json
[
  {
    "name": "word_break",
    "tag": "word_break",
    "library": true,
    "inline": true,
    "attributes": [
      {
        "name": "hyphen",
        "type": "boolean",
        "value": "true"
      }
    ],
    "errors": [],
    "text": "",
    "children": []
  }
]
```
