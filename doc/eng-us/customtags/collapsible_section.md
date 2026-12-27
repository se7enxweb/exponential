# Collapsible section (`collapsible_section`)

A block custom tag of the family layout, in the default set since 6.0.15. A section with a visible summary that the reader opens and closes: a native `<details>` element, so it works without JavaScript and with the keyboard and screen readers. In e-mail it is shown open, as a heading and its text.

Format of every part: [Custom tag definition reference](../reference/custom-tag-definition.md).

## Definition

```ini
[collapsible_section]
Label=Collapsible section
Description=A section with a visible summary that the reader opens and closes.
Family=layout
Since=6.0.15
Icon=chevron-down
InDefaultSet=true
Aliases[]
Aliases[]=Ausklappbarer_Textabschnitt
AttributeAliases[]
AttributeAliases[Name]=title
CustomAttributes[]
CustomAttributes[]=title
CustomAttributes[]=open
AttributeType[title]=text
AttributeRequired[title]=true
AttributeMax[title]=200
AttributeLabel[title]=Summary
AttributeType[open]=boolean
AttributeDefault[open]=false
AttributeLabel[open]=Open at first
Contains=block
SearchText[]
SearchText[]=title
Outputs[]
Outputs[]=email
```

## Stored form (ezxml)

The tag in stored rich text, its attributes in the `custom:` namespace (§12 of the reference):

```xml
<paragraph><custom name="collapsible_section" custom:open="true" custom:title="Opening hours"><paragraph>Mon to Fri, 9 to 17.</paragraph></custom></paragraph>
```

With a callout inside (nested):

```xml
<paragraph><custom name="collapsible_section" custom:title="Details"><paragraph><custom name="callout" custom:variant="tip"><paragraph>Use the search.</paragraph></custom></paragraph></custom></paragraph>
```

The German id of the Jumper extension is an alias: stored content keeps it and renders through this tag, `Name` read as `title`:

```xml
<paragraph><custom name="Ausklappbarer_Textabschnitt" custom:Name="Öffnungszeiten"><paragraph>Mo bis Fr, 9 bis 17 Uhr.</paragraph></custom></paragraph>
```

## Typing it by hand

In the simplified XML input (imports, the REST and GraphQL content APIs, `exp:content` scripts), without the prefix:

```xml
<custom name="collapsible_section" title="Opening hours" open="true"><paragraph>Mon to Fri, 9 to 17.</paragraph></custom>
```

An invalid value is refused; for example

```xml
<custom name="collapsible_section" open="maybe"><paragraph>x</paragraph></custom>
```

gives

> Custom tag 'collapsible_section' at /section/paragraph[1]/custom[1]: The attribute 'title' is required.
>
> Custom tag 'collapsible_section' at /section/paragraph[1]/custom[1]: The attribute 'open' must be true or false.

## Inserting it with the online editor

1. Place the cursor where the section goes.
2. Choose the custom tag button of the toolbar, then **Collapsible section**.
3. Fill in the dialog and choose **OK**. Double-click the tag to open the dialog again.

| Attribute | Type | Field in the dialog | Required |
|---|---|---|---|
| `title` | text | text field | yes |
| `open` | boolean | checkbox (Open at first) | no |

The dialog shows these fields in this order; its screenshot (`images/collapsible_section-dialog.png`) is added once a site runs 6.0.15.

## Outputs

The HTML each output gets for the stored example above (style sheet and script links, printed once per text on the web, left out):

**Web**

```html
<details class="exp-tag exp-tag-collapsible" data-exp-tag="collapsible_section" open><summary class="exp-tag-collapsible__summary">Opening hours</summary><div class="exp-tag-collapsible__body"><p>Mon to Fri, 9 to 17.</p></div></details>
```

**E-mail**

```html
<div class="exp-tag-collapsible"><p><strong>Opening hours</strong></p><p>Mon to Fri, 9 to 17.</p></div>
```

**Print and PDF**

```html
<details class="exp-tag exp-tag-collapsible" data-exp-tag="collapsible_section" open><summary class="exp-tag-collapsible__summary">Opening hours</summary><div class="exp-tag-collapsible__body"><p>Mon to Fri, 9 to 17.</p></div></details>
```

**API** (`customTags` of the rich text field in REST and GraphQL, next to the HTML):

```json
[
  {
    "name": "collapsible_section",
    "tag": "collapsible_section",
    "library": true,
    "inline": false,
    "attributes": [
      {
        "name": "title",
        "type": "text",
        "value": "Opening hours"
      },
      {
        "name": "open",
        "type": "boolean",
        "value": "true"
      }
    ],
    "errors": [],
    "text": "Mon to Fri, 9 to 17.",
    "children": []
  }
]
```
