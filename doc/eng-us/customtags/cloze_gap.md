# Gap word (`cloze_gap`)

An inline custom tag of the family layout, since 6.0.15, switched on with `[CustomTagSettings] EnabledLibraryTags[]`. A word of a gap text that the learner reveals by clicking, to test themselves. The module `customtags/cloze_gap.js` only enhances it; it reads well without it.

Format of every part: [Custom tag definition reference](../reference/custom-tag-definition.md); the family: [overview](README.md).

## Definition

```ini
[cloze_gap]
Label=Gap word
Description=A word of a gap text that the learner reveals by clicking, to test themselves.
Family=layout
Since=6.0.15
Icon=input-cursor-text
CustomAttributes[]
Contains=text
JavaScript[]
JavaScript[]=customtags/cloze_gap.js
StyleSheets[]
StyleSheets[]=customtags/layout.css
```

## Stored form (ezxml)

The tag in stored rich text, its attributes in the `custom:` namespace (§12 of the reference):

```xml
<paragraph>A <custom name="cloze_gap">Text</custom> B</paragraph>
```

## Typing it by hand

In the simplified XML input (imports, the REST and GraphQL content APIs, `exp:content` scripts), without the prefix:

```xml
<paragraph>A <custom name="cloze_gap">Text</custom> B</paragraph>
```

An attribute the tag does not have is refused; for example

```xml
<custom name="cloze_gap" colour="red">x</custom>
```

gives

> Attribute 'custom:colour' is not allowed in <custom> element.

## Inserting it with the online editor

1. Place the cursor where the tag goes; select the text it wraps first.
2. Choose the custom tag button of the toolbar, then **Gap word**.
3. Fill in the dialog and choose **Insert**. Double-click the tag to open the dialog again.

The tag has no attributes; the dialog inserts it at once.

## Outputs

The HTML each output gets for the stored example above (style sheet and script links, printed once per text on the web, left out):

**Web**

```html
<p>A 
<span class="exp-tag exp-tag-cloze-gap" data-exp-tag="cloze_gap" data-exp-reveal="Show the word">Text</span>
 B</p>
```

**E-mail**

```html
<p>A 
<span class="exp-tag exp-tag-cloze-gap" data-exp-tag="cloze_gap" data-exp-reveal="Show the word">Text</span>
 B</p>
```

**Print and PDF**

```html
<p>A 
<span class="exp-tag exp-tag-cloze-gap" data-exp-tag="cloze_gap" data-exp-reveal="Show the word">Text</span>
 B</p>
```

**API** (`customTags` of the rich text field in REST and GraphQL, next to the HTML):

```json
[
  {
    "name": "cloze_gap",
    "tag": "cloze_gap",
    "library": true,
    "inline": true,
    "attributes": [],
    "errors": [],
    "text": "Text",
    "children": []
  }
]
```
