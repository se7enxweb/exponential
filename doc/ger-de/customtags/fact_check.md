# Faktencheck (`fact_check`)

Ein Block-Custom-Tag der Familie layout, seit 6.0.15, eingeschaltet mit `[CustomTagSettings] EnabledLibraryTags[]`. Prüft eine Behauptung und nennt das Urteil, mit schema.org-Daten ClaimReview.

Das Format jedes Teils: [Referenz der Custom-Tag-Definition](../referenz/custom-tag-definition.md); die Familie: [Übersicht](README.md).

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

## Gespeicherte Form (ezxml)

Der Tag im gespeicherten Rich Text, seine Attribute im Namensraum `custom:` (§12 der Referenz):

```xml
<paragraph><custom name="fact_check" custom:claim="Claim" custom:rating="unproven"><paragraph>Text</paragraph></custom></paragraph>
```

## Von Hand schreiben

In der vereinfachten XML-Eingabe (Importe, die REST- und GraphQL-Content-APIs, `exp:content`-Skripte), ohne das Präfix:

```xml
<custom name="fact_check" claim="Claim" rating="unproven"><paragraph>Text</paragraph></custom>
```

Ein ungültiger Wert wird abgelehnt; zum Beispiel

```xml
<custom name="fact_check" rating="purple"><paragraph>x</paragraph></custom>
```

ergibt (in der Sprache der Oberfläche)

> Custom tag 'fact_check' at /section/paragraph[1]/custom[1]: The attribute 'rating' must be one of: unproven, true, mostly_true, mixed, mostly_false, false.

## Mit dem Online-Editor einfügen

1. Setzen Sie den Cursor an die Stelle, an die der Tag kommt.
2. Wählen Sie in der Werkzeugleiste die Custom-Tag-Schaltfläche, dann **Faktencheck**.
3. Füllen Sie den Dialog aus und wählen Sie **OK**. Ein Doppelklick auf den Tag öffnet den Dialog erneut.

| Attribut | Typ | Feld im Dialog | Pflicht |
|---|---|---|---|
| `claim` | text | Textfeld (Behauptung, höchstens 300 Zeichen) | ja |
| `rating` | select | Auswahlliste: unproven, true, mostly_true, mixed, mostly_false, false (Standard unproven) | nein |

Der Dialog zeigt diese Felder in dieser Reihenfolge; sein Screenshot (`images/fact_check-dialog.png`) kommt hinzu, sobald eine Site 6.0.15 ausführt.

## Ausgaben

Das HTML, das jede Ausgabe für das gespeicherte Beispiel oben erhält (ohne die Stylesheet- und Skript-Links, die im Web einmal pro Text ausgegeben werden):

**Web**

```html
<section class="exp-tag exp-tag-fact-check exp-tag-fact-check--rating-unproven" data-exp-tag="fact_check" aria-labelledby="exp-tag-fact_check-1"><p class="exp-tag-fact-check__title" id="exp-tag-fact_check-1">Claim: Claim</p><p class="exp-tag-fact-check__verdict">Verdict: <strong>Unproven</strong></p><div class="exp-tag-fact-check__body"><p>Text</p></div></section><script type="application/ld+json">{"@context":"https://schema.org","@type":"ClaimReview","claimReviewed":"Claim","reviewBody":"Text"}</script>
```

**E-Mail**

```html
<section class="exp-tag exp-tag-fact-check exp-tag-fact-check--rating-unproven" data-exp-tag="fact_check" aria-labelledby="exp-tag-fact_check-1"><p class="exp-tag-fact-check__title" id="exp-tag-fact_check-1">Claim: Claim</p><p class="exp-tag-fact-check__verdict">Verdict: <strong>Unproven</strong></p><div class="exp-tag-fact-check__body"><p>Text</p></div></section>
```

**Druck und PDF**

```html
<section class="exp-tag exp-tag-fact-check exp-tag-fact-check--rating-unproven" data-exp-tag="fact_check" aria-labelledby="exp-tag-fact_check-1"><p class="exp-tag-fact-check__title" id="exp-tag-fact_check-1">Claim: Claim</p><p class="exp-tag-fact-check__verdict">Verdict: <strong>Unproven</strong></p><div class="exp-tag-fact-check__body"><p>Text</p></div></section>
```

**API** (`customTags` des Rich-Text-Felds in REST und GraphQL, neben dem HTML):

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
