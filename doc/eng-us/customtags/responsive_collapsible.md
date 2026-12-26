# Collapsible on small screens (`responsive_collapsible`)

A block custom tag of the family layout, since 6.0.15, switched on with `[CustomTagSettings] EnabledLibraryTags[]`. A section that is open on large screens and collapsed behind its summary on small ones. A `details` element; without JavaScript it stays open. The module `customtags/responsive_collapsible.js` only enhances it; it reads well without it. Old ids it renders: `Ausklappbarer_Abschnitt_mobil`.

Format of every part: [Custom tag definition reference](../reference/custom-tag-definition.md); the family: [overview](README.md).

## Definition

```ini
[responsive_collapsible]
Label=Collapsible on small screens
Description=A section that is open on large screens and collapsed behind its summary on small ones.
Family=layout
Since=6.0.15
Icon=collapse-mobile
Aliases[]
Aliases[]=Ausklappbarer_Abschnitt_mobil
AttributeAliases[]
AttributeAliases[Name]=title
CustomAttributes[]
CustomAttributes[]=title
CustomAttributes[]=breakpoint
AttributeType[title]=text
AttributeRequired[title]=true
AttributeMax[title]=200
AttributeLabel[title]=Summary
AttributeType[breakpoint]=select
AttributeDefault[breakpoint]=small
AttributeOptions[breakpoint]=small;medium
AttributeLabel[breakpoint]=Collapse below
Contains=block
JavaScript[]
JavaScript[]=customtags/responsive_collapsible.js
StyleSheets[]
StyleSheets[]=customtags/layout.css
SearchText[]
SearchText[]=title
Outputs[]
Outputs[]=email
```

## Stored form (ezxml)

The tag in stored rich text, its attributes in the `custom:` namespace (§12 of the reference):

```xml
<paragraph><custom name="responsive_collapsible" custom:title="Summary" custom:breakpoint="small"><paragraph>Text</paragraph></custom></paragraph>
```

## Typing it by hand

In the simplified XML input (imports, the REST and GraphQL content APIs, `exp:content` scripts), without the prefix:

```xml
<custom name="responsive_collapsible" title="Summary" breakpoint="small"><paragraph>Text</paragraph></custom>
```

An invalid value is refused; for example

```xml
<custom name="responsive_collapsible" breakpoint="purple"><paragraph>x</paragraph></custom>
```

gives

> Custom tag 'responsive_collapsible' at /section/paragraph[1]/custom[1]: The attribute 'breakpoint' must be one of: small, medium.

## Inserting it with the online editor

1. Place the cursor where the tag goes.
2. Choose the custom tag button of the toolbar, then **Collapsible on small screens**.
3. Fill in the dialog and choose **OK**. Double-click the tag to open the dialog again.

| Attribute | Type | Field in the dialog | Required |
|---|---|---|---|
| `title` | text | text field (Summary, at most 200 characters) | yes |
| `breakpoint` | select | drop-down list: small, medium (default small) | no |

The dialog shows these fields in this order; its screenshot (`images/responsive_collapsible-dialog.png`) is added once a site runs 6.0.15.

## Outputs

The HTML each output gets for the stored example above (style sheet and script links, printed once per text on the web, left out):

**Web**

```html
<details class="exp-tag exp-tag-responsive-collapsible exp-tag-responsive-collapsible--breakpoint-small" data-exp-tag="responsive_collapsible" open><summary class="exp-tag-responsive-collapsible__summary">Summary</summary><div class="exp-tag-responsive-collapsible__body"><p>Text</p></div></details>
```

**E-mail**

```html
<div><p><strong>Summary</strong></p><p>Text</p></div>
```

**Print and PDF**

```html
<details class="exp-tag exp-tag-responsive-collapsible exp-tag-responsive-collapsible--breakpoint-small" data-exp-tag="responsive_collapsible" open><summary class="exp-tag-responsive-collapsible__summary">Summary</summary><div class="exp-tag-responsive-collapsible__body"><p>Text</p></div></details>
```

**API** (`customTags` of the rich text field in REST and GraphQL, next to the HTML):

```json
[
  {
    "name": "responsive_collapsible",
    "tag": "responsive_collapsible",
    "library": true,
    "inline": false,
    "attributes": [
      {
        "name": "title",
        "type": "text",
        "value": "Summary"
      },
      {
        "name": "breakpoint",
        "type": "select",
        "value": "small"
      }
    ],
    "errors": [],
    "text": "Text",
    "children": []
  }
]
```
