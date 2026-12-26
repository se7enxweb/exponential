# Letter address (`letter_address`)

A block custom tag of the family layout, since 6.0.15, switched on with `[CustomTagSettings] EnabledLibraryTags[]`. The address of the recipient at the top of a letter, one line per part.

Format of every part: [Custom tag definition reference](../reference/custom-tag-definition.md); the family: [overview](README.md).

## Definition

```ini
[letter_address]
Label=Letter address
Description=The address of the recipient at the top of a letter, one line per part.
Family=layout
Since=6.0.15
Icon=envelope
CustomAttributes[]
CustomAttributes[]=recipient
CustomAttributes[]=company
CustomAttributes[]=street
CustomAttributes[]=postal_code
CustomAttributes[]=city
CustomAttributes[]=country
AttributeType[recipient]=text
AttributeRequired[recipient]=true
AttributeMax[recipient]=120
AttributeLabel[recipient]=Recipient
AttributeType[company]=text
AttributeMax[company]=120
AttributeLabel[company]=Company
AttributeType[street]=text
AttributeMax[street]=160
AttributeLabel[street]=Street and number
AttributeType[postal_code]=text
AttributeMax[postal_code]=16
AttributeLabel[postal_code]=Postal code
AttributeType[city]=text
AttributeMax[city]=80
AttributeLabel[city]=City
AttributeType[country]=text
AttributeMax[country]=80
AttributeLabel[country]=Country
Contains=none
StyleSheets[]
StyleSheets[]=customtags/layout.css
SearchText[]
SearchText[]=recipient
SearchText[]=company
SearchText[]=city
```

## Stored form (ezxml)

The tag in stored rich text, its attributes in the `custom:` namespace (§12 of the reference):

```xml
<paragraph><custom name="letter_address" custom:recipient="Purchasing department" custom:company="Example Company" custom:street="1 Example Street" custom:postal_code="12345" custom:city="Example City"></custom></paragraph>
```

## Typing it by hand

In the simplified XML input (imports, the REST and GraphQL content APIs, `exp:content` scripts), without the prefix:

```xml
<custom name="letter_address" recipient="Purchasing department" company="Example Company" street="1 Example Street" postal_code="12345" city="Example City"></custom>
```

An invalid value is refused; for example

```xml
<custom name="letter_address" recipient="xxxxxxxxxxxx..."></custom>  <!-- 130 characters -->
```

gives

> Custom tag 'letter_address' at /section/paragraph[1]/custom[1]: The attribute 'recipient' must be at most 120 characters long.

## Inserting it with the online editor

1. Place the cursor where the tag goes.
2. Choose the custom tag button of the toolbar, then **Letter address**.
3. Fill in the dialog and choose **OK**. Double-click the tag to open the dialog again.

| Attribute | Type | Field in the dialog | Required |
|---|---|---|---|
| `recipient` | text | text field (Recipient, at most 120 characters) | yes |
| `company` | text | text field (Company, at most 120 characters) | no |
| `street` | text | text field (Street and number, at most 160 characters) | no |
| `postal_code` | text | text field (Postal code, at most 16 characters) | no |
| `city` | text | text field (City, at most 80 characters) | no |
| `country` | text | text field (Country, at most 80 characters) | no |

The dialog shows these fields in this order; its screenshot (`images/letter_address-dialog.png`) is added once a site runs 6.0.15.

## Outputs

The HTML each output gets for the stored example above (style sheet and script links, printed once per text on the web, left out):

**Web**

```html
<p class="exp-tag exp-tag-letter-address" data-exp-tag="letter_address">Purchasing department<br />Example Company<br />1 Example Street<br />12345 Example City</p>
```

**E-mail**

```html
<p class="exp-tag exp-tag-letter-address" data-exp-tag="letter_address">Purchasing department<br />Example Company<br />1 Example Street<br />12345 Example City</p>
```

**Print and PDF**

```html
<p class="exp-tag exp-tag-letter-address" data-exp-tag="letter_address">Purchasing department<br />Example Company<br />1 Example Street<br />12345 Example City</p>
```

**API** (`customTags` of the rich text field in REST and GraphQL, next to the HTML):

```json
[
  {
    "name": "letter_address",
    "tag": "letter_address",
    "library": true,
    "inline": false,
    "attributes": [
      {
        "name": "recipient",
        "type": "text",
        "value": "Purchasing department"
      },
      {
        "name": "company",
        "type": "text",
        "value": "Example Company"
      },
      {
        "name": "street",
        "type": "text",
        "value": "1 Example Street"
      },
      {
        "name": "postal_code",
        "type": "text",
        "value": "12345"
      },
      {
        "name": "city",
        "type": "text",
        "value": "Example City"
      },
      {
        "name": "country",
        "type": "text",
        "value": null
      }
    ],
    "errors": [],
    "text": "",
    "children": []
  }
]
```
