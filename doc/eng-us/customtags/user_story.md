# User story (`user_story`)

A block custom tag of the family layout, since 6.0.15, switched on with `[CustomTagSettings] EnabledLibraryTags[]`. A requirement written from the user's view: who wants what, and why.

Format of every part: [Custom tag definition reference](../reference/custom-tag-definition.md); the family: [overview](README.md).

## Definition

```ini
[user_story]
Label=User story
Description=A requirement written from the user's view: who wants what, and why.
Family=layout
Since=6.0.15
Icon=user-story
CustomAttributes[]
CustomAttributes[]=role
CustomAttributes[]=goal
CustomAttributes[]=benefit
AttributeType[role]=text
AttributeRequired[role]=true
AttributeMax[role]=120
AttributeLabel[role]=As a
AttributeType[goal]=text
AttributeRequired[goal]=true
AttributeMax[goal]=200
AttributeLabel[goal]=I want
AttributeType[benefit]=text
AttributeMax[benefit]=200
AttributeLabel[benefit]=So that
Contains=block
StyleSheets[]
StyleSheets[]=customtags/layout.css
SearchText[]
SearchText[]=role
SearchText[]=goal
SearchText[]=benefit
```

## Stored form (ezxml)

The tag in stored rich text, its attributes in the `custom:` namespace (§12 of the reference):

```xml
<paragraph><custom name="user_story" custom:role="As a" custom:goal="I want"><paragraph>Text</paragraph></custom></paragraph>
```

## Typing it by hand

In the simplified XML input (imports, the REST and GraphQL content APIs, `exp:content` scripts), without the prefix:

```xml
<custom name="user_story" role="As a" goal="I want"><paragraph>Text</paragraph></custom>
```

An invalid value is refused; for example

```xml
<custom name="user_story" role="xxxxxxxxxxxx..."><paragraph>x</paragraph></custom>  <!-- 130 characters -->
```

gives

> Custom tag 'user_story' at /section/paragraph[1]/custom[1]: The attribute 'role' must be at most 120 characters long.

## Inserting it with the online editor

1. Place the cursor where the tag goes.
2. Choose the custom tag button of the toolbar, then **User story**.
3. Fill in the dialog and choose **OK**. Double-click the tag to open the dialog again.

| Attribute | Type | Field in the dialog | Required |
|---|---|---|---|
| `role` | text | text field (As a, at most 120 characters) | yes |
| `goal` | text | text field (I want, at most 200 characters) | yes |
| `benefit` | text | text field (So that, at most 200 characters) | no |

The dialog shows these fields in this order; its screenshot (`images/user_story-dialog.png`) is added once a site runs 6.0.15.

## Outputs

The HTML each output gets for the stored example above (style sheet and script links, printed once per text on the web, left out):

**Web**

```html
<div class="exp-tag exp-tag-user-story" data-exp-tag="user_story"><p class="exp-tag-user-story__title">As As a, I want I want.</p><div class="exp-tag-user-story__body"><p>Text</p></div></div>
```

**E-mail**

```html
<div class="exp-tag exp-tag-user-story" data-exp-tag="user_story"><p class="exp-tag-user-story__title">As As a, I want I want.</p><div class="exp-tag-user-story__body"><p>Text</p></div></div>
```

**Print and PDF**

```html
<div class="exp-tag exp-tag-user-story" data-exp-tag="user_story"><p class="exp-tag-user-story__title">As As a, I want I want.</p><div class="exp-tag-user-story__body"><p>Text</p></div></div>
```

**API** (`customTags` of the rich text field in REST and GraphQL, next to the HTML):

```json
[
  {
    "name": "user_story",
    "tag": "user_story",
    "library": true,
    "inline": false,
    "attributes": [
      {
        "name": "role",
        "type": "text",
        "value": "As a"
      },
      {
        "name": "goal",
        "type": "text",
        "value": "I want"
      },
      {
        "name": "benefit",
        "type": "text",
        "value": null
      }
    ],
    "errors": [],
    "text": "Text",
    "children": []
  }
]
```
