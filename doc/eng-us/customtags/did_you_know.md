# Did you know (`did_you_know`)

A block custom tag of the family layout, since 6.0.15, switched on with `[CustomTagSettings] EnabledLibraryTags[]`. A surprising or useful extra fact beside the main text.

Format of every part: [Custom tag definition reference](../reference/custom-tag-definition.md); the family: [overview](README.md).

## Definition

```ini
[did_you_know]
Label=Did you know
Description=A surprising or useful extra fact beside the main text.
Family=layout
Since=6.0.15
Icon=lightbulb
CustomAttributes[]
CustomAttributes[]=title
AttributeType[title]=text
AttributeMax[title]=120
AttributeLabel[title]=Title
Contains=block
StyleSheets[]
StyleSheets[]=customtags/layout.css
SearchText[]
SearchText[]=title
```

## Stored form (ezxml)

The tag in stored rich text, its attributes in the `custom:` namespace (§12 of the reference):

```xml
<paragraph><custom name="did_you_know"><paragraph>The first web page is still online.</paragraph></custom></paragraph>
```

## Typing it by hand

In the simplified XML input (imports, the REST and GraphQL content APIs, `exp:content` scripts), without the prefix:

```xml
<custom name="did_you_know"><paragraph>The first web page is still online.</paragraph></custom>
```

An invalid value is refused; for example

```xml
<custom name="did_you_know" title="xxxxxxxxxxxx..."><paragraph>x</paragraph></custom>  <!-- 130 characters -->
```

gives

> Custom tag 'did_you_know' at /section/paragraph[1]/custom[1]: The attribute 'title' must be at most 120 characters long.

## Inserting it with the online editor

1. Place the cursor where the tag goes.
2. Choose the custom tag button of the toolbar, then **Did you know**.
3. Fill in the dialog and choose **OK**. Double-click the tag to open the dialog again.

| Attribute | Type | Field in the dialog | Required |
|---|---|---|---|
| `title` | text | text field (Title, at most 120 characters) | no |

- `title`: Default: "Did you know?".

The dialog shows these fields in this order; its screenshot (`images/did_you_know-dialog.png`) is added once a site runs 6.0.15.

## Outputs

The HTML each output gets for the stored example above (style sheet and script links, printed once per text on the web, left out):

**Web**

```html
<aside class="exp-tag exp-tag-did-you-know" data-exp-tag="did_you_know" role="note" aria-labelledby="exp-tag-did_you_know-1"><p class="exp-tag-did-you-know__title" id="exp-tag-did_you_know-1">Did you know?</p><div class="exp-tag-did-you-know__body"><p>The first web page is still online.</p></div></aside>
```

**E-mail**

```html
<aside class="exp-tag exp-tag-did-you-know" data-exp-tag="did_you_know" role="note" aria-labelledby="exp-tag-did_you_know-1"><p class="exp-tag-did-you-know__title" id="exp-tag-did_you_know-1">Did you know?</p><div class="exp-tag-did-you-know__body"><p>The first web page is still online.</p></div></aside>
```

**Print and PDF**

```html
<aside class="exp-tag exp-tag-did-you-know" data-exp-tag="did_you_know" role="note" aria-labelledby="exp-tag-did_you_know-1"><p class="exp-tag-did-you-know__title" id="exp-tag-did_you_know-1">Did you know?</p><div class="exp-tag-did-you-know__body"><p>The first web page is still online.</p></div></aside>
```

**API** (`customTags` of the rich text field in REST and GraphQL, next to the HTML):

```json
[
  {
    "name": "did_you_know",
    "tag": "did_you_know",
    "library": true,
    "inline": false,
    "attributes": [
      {
        "name": "title",
        "type": "text",
        "value": null
      }
    ],
    "errors": [],
    "text": "The first web page is still online.",
    "children": []
  }
]
```
