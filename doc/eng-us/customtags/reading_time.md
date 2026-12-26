# Reading time (`reading_time`)

A block custom tag of the family layout, since 6.0.15, switched on with `[CustomTagSettings] EnabledLibraryTags[]`. An estimate of how long the text takes to read, counted in the browser. The module `customtags/reading_time.js` only enhances it; it reads well without it.

Format of every part: [Custom tag definition reference](../reference/custom-tag-definition.md); the family: [overview](README.md).

## Definition

```ini
[reading_time]
Label=Reading time
Description=An estimate of how long the text takes to read, counted in the browser.
Family=layout
Since=6.0.15
Icon=reading-time
CustomAttributes[]
CustomAttributes[]=words_per_minute
AttributeType[words_per_minute]=number
AttributeDefault[words_per_minute]=200
AttributeMin[words_per_minute]=100
AttributeMax[words_per_minute]=400
AttributeLabel[words_per_minute]=Words per minute
Contains=none
Interactive=true
JavaScript[]
JavaScript[]=customtags/reading_time.js
StyleSheets[]
StyleSheets[]=customtags/layout.css
Outputs[]
Outputs[]=email
Outputs[]=print
```

## Stored form (ezxml)

The tag in stored rich text, its attributes in the `custom:` namespace (§12 of the reference):

```xml
<paragraph><custom name="reading_time" custom:words_per_minute="200"></custom></paragraph>
```

## Typing it by hand

In the simplified XML input (imports, the REST and GraphQL content APIs, `exp:content` scripts), without the prefix:

```xml
<custom name="reading_time" words_per_minute="200"></custom>
```

An invalid value is refused; for example

```xml
<custom name="reading_time" words_per_minute="ten"></custom>
```

gives

> Custom tag 'reading_time' at /section/paragraph[1]/custom[1]: The attribute 'words_per_minute' must be a number.

## Inserting it with the online editor

1. Place the cursor where the tag goes.
2. Choose the custom tag button of the toolbar, then **Reading time**.
3. Fill in the dialog and choose **OK**. Double-click the tag to open the dialog again.

| Attribute | Type | Field in the dialog | Required |
|---|---|---|---|
| `words_per_minute` | number | number field (Words per minute, 100-400) | no |

The dialog shows these fields in this order; its screenshot (`images/reading_time-dialog.png`) is added once a site runs 6.0.15.

## Outputs

The HTML each output gets for the stored example above (style sheet and script links, printed once per text on the web, left out):

**Web**

```html
<p class="exp-tag exp-tag-reading-time" data-exp-tag="reading_time" data-exp-wpm="200" data-exp-format="%minutes min read" hidden></p>
```

**E-mail**

```html
(empty)
```

**Print and PDF**

```html
(empty)
```

**API** (`customTags` of the rich text field in REST and GraphQL, next to the HTML):

```json
[
  {
    "name": "reading_time",
    "tag": "reading_time",
    "library": true,
    "inline": false,
    "attributes": [
      {
        "name": "words_per_minute",
        "type": "number",
        "value": "200"
      }
    ],
    "errors": [],
    "text": "",
    "children": []
  }
]
```
