# Fact check (`claim_review`)

Reviews a claim and states a verdict such as true, misleading or false, marked up as a schema.org ClaimReview.

| | |
| --- | --- |
| Family | Data and content (`data`) |
| Since | 6.0.15 |
| Icon | `shield-check` |
| In the default set | no, switch it on with `EnabledLibraryTags[]=claim_review` |
| Inline | no (block) |
| Contains | paragraphs, lists, tables and block tags |
| schema.org | `ClaimReview` (microdata) |
| Outputs | web, e-mail, print |

## Attributes

| Name | Label | Type | Rules |
| --- | --- | --- | --- |
| `claim` | Claim | textarea | required; –1000 |
| `claimant` | Made by | text | –200 |
| `verdict` | Verdict | select | required; default `unproven`; `true` (True), `mostly_true` (Mostly true), `mixed` (Mixed), `misleading` (Misleading), `false` (False), `unproven` (Unproven) |
| `date` | Reviewed on | date |  |

## Example

The stored form (ezxml), as the editor writes it:

```xml
<paragraph><custom name="claim_review" custom:claim="The bridge was built in 1890." custom:verdict="unproven"><paragraph>Text</paragraph></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/claim_review.tpl`. A design extension overrides it with a file of the same name.

See also: [The data family](README.md) · [Custom tag definition reference](../../custom-tag-definition.md)
