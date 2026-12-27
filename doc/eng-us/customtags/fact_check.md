# Fact check (`fact_check`)

A block custom tag of the family layout, since 6.0.15, switched on with `[CustomTagSettings] EnabledLibraryTags[]`. Checks a claim and states the verdict, with schema.org ClaimReview data.

Format of every part: [Custom tag definition reference](../reference/custom-tag-definition.md); the family: [overview](README.md).

## Definition

```ini
[fact_check]
Label=Fact check
Description=Checks a claim and states the verdict, with schema.org ClaimReview data.
Family=layout
Since=6.0.15
Icon=patch-check
CustomAttributes[]
CustomAttributes[]=claim
CustomAttributes[]=rating
AttributeType[claim]=text
AttributeRequired[claim]=true
AttributeMax[claim]=300
AttributeLabel[claim]=Claim
AttributeType[rating]=select
AttributeDefault[rating]=unproven
AttributeOptions[rating]=unproven;true;mostly_true;mixed;mostly_false;false
AttributeLabel[rating]=Verdict
Contains=block
StyleSheets[]
StyleSheets[]=customtags/layout.css
SchemaType=ClaimReview
SchemaProperty[]
SchemaProperty[claimReviewed]=claim
SchemaProperty[reviewBody]=@content
SearchText[]
SearchText[]=claim
```

## Stored form (ezxml)

The tag in stored rich text, its attributes in the `custom:` namespace (§12 of the reference):

```xml
<paragraph><custom name="fact_check" custom:claim="Claim" custom:rating="unproven"><paragraph>Text</paragraph></custom></paragraph>
```

## Typing it by hand

In the simplified XML input (imports, the REST and GraphQL content APIs, `exp:content` scripts), without the prefix:

```xml
<custom name="fact_check" claim="Claim" rating="unproven"><paragraph>Text</paragraph></custom>
```

An invalid value is refused; for example

```xml
<custom name="fact_check" rating="purple"><paragraph>x</paragraph></custom>
```

gives

> Custom tag 'fact_check' at /section/paragraph[1]/custom[1]: The attribute 'rating' must be one of: unproven, true, mostly_true, mixed, mostly_false, false.

## Inserting it with the online editor

1. Place the cursor where the tag goes.
2. Choose the custom tag button of the toolbar, then **Fact check**.
3. Fill in the dialog and choose **OK**. Double-click the tag to open the dialog again.

| Attribute | Type | Field in the dialog | Required |
|---|---|---|---|
| `claim` | text | text field (Claim, at most 300 characters) | yes |
| `rating` | select | drop-down list: unproven, true, mostly_true, mixed, mostly_false, false (default unproven) | no |

The dialog shows these fields in this order; its screenshot (`images/fact_check-dialog.png`) is added once a site runs 6.0.15.

## Outputs

The HTML each output gets for the stored example above (style sheet and script links, printed once per text on the web, left out):

**Web**

```html
<section class="exp-tag exp-tag-fact-check exp-tag-fact-check--rating-unproven" data-exp-tag="fact_check" aria-labelledby="exp-tag-fact_check-1"><p class="exp-tag-fact-check__title" id="exp-tag-fact_check-1">Claim: Claim</p><p class="exp-tag-fact-check__verdict">Verdict: <strong>Unproven</strong></p><div class="exp-tag-fact-check__body"><p>Text</p></div></section><script type="application/ld+json">{"@context":"https://schema.org","@type":"ClaimReview","claimReviewed":"Claim","reviewBody":"Text"}</script>
```

**E-mail**

```html
<section class="exp-tag exp-tag-fact-check exp-tag-fact-check--rating-unproven" data-exp-tag="fact_check" aria-labelledby="exp-tag-fact_check-1"><p class="exp-tag-fact-check__title" id="exp-tag-fact_check-1">Claim: Claim</p><p class="exp-tag-fact-check__verdict">Verdict: <strong>Unproven</strong></p><div class="exp-tag-fact-check__body"><p>Text</p></div></section>
```

**Print and PDF**

```html
<section class="exp-tag exp-tag-fact-check exp-tag-fact-check--rating-unproven" data-exp-tag="fact_check" aria-labelledby="exp-tag-fact_check-1"><p class="exp-tag-fact-check__title" id="exp-tag-fact_check-1">Claim: Claim</p><p class="exp-tag-fact-check__verdict">Verdict: <strong>Unproven</strong></p><div class="exp-tag-fact-check__body"><p>Text</p></div></section>
```

**API** (`customTags` of the rich text field in REST and GraphQL, next to the HTML):

```json
[
  {
    "name": "fact_check",
    "tag": "fact_check",
    "library": true,
    "inline": false,
    "attributes": [
      {
        "name": "claim",
        "type": "text",
        "value": "Claim"
      },
      {
        "name": "rating",
        "type": "select",
        "value": "unproven"
      }
    ],
    "errors": [],
    "text": "Text",
    "children": []
  }
]
```
