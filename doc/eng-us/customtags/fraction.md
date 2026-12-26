# Fraction (`fraction`)

An inline custom tag of the family layout, since 6.0.15, switched on with `[CustomTagSettings] EnabledLibraryTags[]`. A fraction set with a small numerator over a denominator, such as ¾.

Format of every part: [Custom tag definition reference](../reference/custom-tag-definition.md); the family: [overview](README.md).

## Definition

```ini
[fraction]
Label=Fraction
Description=A fraction set with a small numerator over a denominator, such as ¾.
Family=layout
Since=6.0.15
Icon=fraction
CustomAttributes[]
CustomAttributes[]=numerator
CustomAttributes[]=denominator
AttributeType[numerator]=text
AttributeRequired[numerator]=true
AttributeDefault[numerator]=1
AttributeMax[numerator]=8
AttributeValidation[numerator]=^[0-9A-Za-z.]{1,8}$
AttributeLabel[numerator]=Numerator
AttributeType[denominator]=text
AttributeRequired[denominator]=true
AttributeDefault[denominator]=2
AttributeMax[denominator]=8
AttributeValidation[denominator]=^[0-9A-Za-z.]{1,8}$
AttributeLabel[denominator]=Denominator
Contains=none
StyleSheets[]
StyleSheets[]=customtags/layout.css
```

## Stored form (ezxml)

The tag in stored rich text, its attributes in the `custom:` namespace (§12 of the reference):

```xml
<paragraph>A <custom name="fraction" custom:numerator="1" custom:denominator="2"></custom> B</paragraph>
```

## Typing it by hand

In the simplified XML input (imports, the REST and GraphQL content APIs, `exp:content` scripts), without the prefix:

```xml
<paragraph>A <custom name="fraction" numerator="1" denominator="2"></custom> B</paragraph>
```

An invalid value is refused; for example

```xml
<custom name="fraction" numerator="xxxxxxxxxxxxxxxxxx">x</custom>
```

gives

> Custom tag 'fraction' at /section/paragraph[1]/custom[1]: The attribute 'numerator' must be at most 8 characters long.

## Inserting it with the online editor

1. Place the cursor where the tag goes; select the text it wraps first.
2. Choose the custom tag button of the toolbar, then **Fraction**.
3. Fill in the dialog and choose **OK**. Double-click the tag to open the dialog again.

| Attribute | Type | Field in the dialog | Required |
|---|---|---|---|
| `numerator` | text | text field (Numerator, at most 8 characters) | yes |
| `denominator` | text | text field (Denominator, at most 8 characters) | yes |

The dialog shows these fields in this order; its screenshot (`images/fraction-dialog.png`) is added once a site runs 6.0.15.

## Outputs

The HTML each output gets for the stored example above (style sheet and script links, printed once per text on the web, left out):

**Web**

```html
<p>A 
<span class="exp-tag exp-tag-fraction" data-exp-tag="fraction"><span aria-hidden="true"><sup>1</sup>&frasl;<sub>2</sub></span><span class="exp-tag-sr">1/2</span></span>
 B</p>
```

**E-mail**

```html
<p>A 
<span class="exp-tag exp-tag-fraction" data-exp-tag="fraction"><span aria-hidden="true"><sup>1</sup>&frasl;<sub>2</sub></span><span class="exp-tag-sr">1/2</span></span>
 B</p>
```

**Print and PDF**

```html
<p>A 
<span class="exp-tag exp-tag-fraction" data-exp-tag="fraction"><span aria-hidden="true"><sup>1</sup>&frasl;<sub>2</sub></span><span class="exp-tag-sr">1/2</span></span>
 B</p>
```

**API** (`customTags` of the rich text field in REST and GraphQL, next to the HTML):

```json
[
  {
    "name": "fraction",
    "tag": "fraction",
    "library": true,
    "inline": true,
    "attributes": [
      {
        "name": "numerator",
        "type": "text",
        "value": "1"
      },
      {
        "name": "denominator",
        "type": "text",
        "value": "2"
      }
    ],
    "errors": [],
    "text": "",
    "children": []
  }
]
```
