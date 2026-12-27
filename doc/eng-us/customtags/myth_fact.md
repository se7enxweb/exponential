# Myth and fact (`myth_fact`)

A block custom tag of the family layout, since 6.0.15, switched on with `[CustomTagSettings] EnabledLibraryTags[]`. States a common mistaken belief and corrects it with the facts. Both parts carry a text label, not only a color.

Format of every part: [Custom tag definition reference](../reference/custom-tag-definition.md); the family: [overview](README.md).

## Definition

```ini
[myth_fact]
Label=Myth and fact
Description=States a common mistaken belief and corrects it with the facts.
Family=layout
Since=6.0.15
Icon=question-diamond
CustomAttributes[]
CustomAttributes[]=myth
AttributeType[myth]=text
AttributeRequired[myth]=true
AttributeMax[myth]=300
AttributeLabel[myth]=Myth
Contains=block
StyleSheets[]
StyleSheets[]=customtags/layout.css
SearchText[]
SearchText[]=myth
```

## Stored form (ezxml)

The tag in stored rich text, its attributes in the `custom:` namespace (§12 of the reference):

```xml
<paragraph><custom name="myth_fact" custom:myth="A long page is always slow."><paragraph>The number and size of its files matter more than its length.</paragraph></custom></paragraph>
```

## Typing it by hand

In the simplified XML input (imports, the REST and GraphQL content APIs, `exp:content` scripts), without the prefix:

```xml
<custom name="myth_fact" myth="A long page is always slow."><paragraph>The number and size of its files matter more than its length.</paragraph></custom>
```

An invalid value is refused; for example

```xml
<custom name="myth_fact" myth="xxxxxxxxxxxx..."><paragraph>x</paragraph></custom>  <!-- 310 characters -->
```

gives

> Custom tag 'myth_fact' at /section/paragraph[1]/custom[1]: The attribute 'myth' must be at most 300 characters long.

## Inserting it with the online editor

1. Place the cursor where the tag goes.
2. Choose the custom tag button of the toolbar, then **Myth and fact**.
3. Fill in the dialog and choose **OK**. Double-click the tag to open the dialog again.

| Attribute | Type | Field in the dialog | Required |
|---|---|---|---|
| `myth` | text | text field (Myth, at most 300 characters) | yes |

The dialog shows these fields in this order; its screenshot (`images/myth_fact-dialog.png`) is added once a site runs 6.0.15.

## Outputs

The HTML each output gets for the stored example above (style sheet and script links, printed once per text on the web, left out):

**Web**

```html
<div class="exp-tag exp-tag-myth-fact" data-exp-tag="myth_fact" role="group" aria-labelledby="exp-tag-myth_fact-1"><p class="exp-tag-myth-fact__myth" id="exp-tag-myth_fact-1"><strong class="exp-tag-myth-fact__label">Myth:</strong> A long page is always slow.</p><p class="exp-tag-myth-fact__head"><strong class="exp-tag-myth-fact__label">Fact:</strong></p><div class="exp-tag-myth-fact__body"><p>The number and size of its files matter more than its length.</p></div></div>
```

**E-mail**

```html
<div class="exp-tag exp-tag-myth-fact" data-exp-tag="myth_fact" role="group" aria-labelledby="exp-tag-myth_fact-1"><p class="exp-tag-myth-fact__myth" id="exp-tag-myth_fact-1"><strong class="exp-tag-myth-fact__label">Myth:</strong> A long page is always slow.</p><p class="exp-tag-myth-fact__head"><strong class="exp-tag-myth-fact__label">Fact:</strong></p><div class="exp-tag-myth-fact__body"><p>The number and size of its files matter more than its length.</p></div></div>
```

**Print and PDF**

```html
<div class="exp-tag exp-tag-myth-fact" data-exp-tag="myth_fact" role="group" aria-labelledby="exp-tag-myth_fact-1"><p class="exp-tag-myth-fact__myth" id="exp-tag-myth_fact-1"><strong class="exp-tag-myth-fact__label">Myth:</strong> A long page is always slow.</p><p class="exp-tag-myth-fact__head"><strong class="exp-tag-myth-fact__label">Fact:</strong></p><div class="exp-tag-myth-fact__body"><p>The number and size of its files matter more than its length.</p></div></div>
```

**API** (`customTags` of the rich text field in REST and GraphQL, next to the HTML):

```json
[
  {
    "name": "myth_fact",
    "tag": "myth_fact",
    "library": true,
    "inline": false,
    "attributes": [
      {
        "name": "myth",
        "type": "text",
        "value": "A long page is always slow."
      }
    ],
    "errors": [],
    "text": "The number and size of its files matter more than its length.",
    "children": []
  }
]
```
