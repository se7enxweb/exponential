# Screen size visibility (`responsive_visibility`)

A block custom tag of the family layout, since 6.0.15, switched on with `[CustomTagSettings] EnabledLibraryTags[]`. Shows a passage only on small or only on large screens. Hidden content is hidden from screen readers too, so do not put the only copy of important text here.

Format of every part: [Custom tag definition reference](../reference/custom-tag-definition.md); the family: [overview](README.md).

## Definition

```ini
[responsive_visibility]
Label=Screen size visibility
Description=Shows a passage only on small or only on large screens.
Family=layout
Since=6.0.15
Icon=display
CustomAttributes[]
CustomAttributes[]=show
AttributeType[show]=select
AttributeDefault[show]=small_only
AttributeOptions[show]=small_only;large_only
AttributeLabel[show]=Show on
Contains=block
StyleSheets[]
StyleSheets[]=customtags/layout.css
```

## Stored form (ezxml)

The tag in stored rich text, its attributes in the `custom:` namespace (§12 of the reference):

```xml
<paragraph><custom name="responsive_visibility" custom:show="small_only"><paragraph>Text</paragraph></custom></paragraph>
```

## Typing it by hand

In the simplified XML input (imports, the REST and GraphQL content APIs, `exp:content` scripts), without the prefix:

```xml
<custom name="responsive_visibility" show="small_only"><paragraph>Text</paragraph></custom>
```

An invalid value is refused; for example

```xml
<custom name="responsive_visibility" show="purple"><paragraph>x</paragraph></custom>
```

gives

> Custom tag 'responsive_visibility' at /section/paragraph[1]/custom[1]: The attribute 'show' must be one of: small_only, large_only.

## Inserting it with the online editor

1. Place the cursor where the tag goes.
2. Choose the custom tag button of the toolbar, then **Screen size visibility**.
3. Fill in the dialog and choose **OK**. Double-click the tag to open the dialog again.

| Attribute | Type | Field in the dialog | Required |
|---|---|---|---|
| `show` | select | drop-down list: small_only, large_only (default small_only) | no |

The dialog shows these fields in this order; its screenshot (`images/responsive_visibility-dialog.png`) is added once a site runs 6.0.15.

## Outputs

The HTML each output gets for the stored example above (style sheet and script links, printed once per text on the web, left out):

**Web**

```html
<div class="exp-tag exp-tag-responsive-visibility exp-tag-responsive-visibility--show-small_only" data-exp-tag="responsive_visibility"><p>Text</p></div>
```

**E-mail**

```html
<div class="exp-tag exp-tag-responsive-visibility exp-tag-responsive-visibility--show-small_only" data-exp-tag="responsive_visibility"><p>Text</p></div>
```

**Print and PDF**

```html
<div class="exp-tag exp-tag-responsive-visibility exp-tag-responsive-visibility--show-small_only" data-exp-tag="responsive_visibility"><p>Text</p></div>
```

**API** (`customTags` of the rich text field in REST and GraphQL, next to the HTML):

```json
[
  {
    "name": "responsive_visibility",
    "tag": "responsive_visibility",
    "library": true,
    "inline": false,
    "attributes": [
      {
        "name": "show",
        "type": "select",
        "value": "small_only"
      }
    ],
    "errors": [],
    "text": "Text",
    "children": []
  }
]
```
