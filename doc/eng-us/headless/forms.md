# Forms

**What this is.** The feature set `forms` ([Feature sets](feature-sets.md)) puts the forms of information collection
on the contract: feedback and contact forms, sign-ups, polls; any content object whose class has collector
attributes. A front end reads a form's fields and the JSON Schema of a submission, renders and validates the form
itself (Zod or Valibot generated from the schema), submits it, and editors read the submissions.

| Operation | REST | GraphQL | Who | What |
|---|---|---|---|---|
| `forms.definition` | `GET /api/content/v1/forms/forms/{nodeId}` | `formsDefinition` | whoever may read the node | name, collector type, whether anonymous users may submit, the handling (multiple, unique, overwrite), the fields (identifier, name, datatype, required, supported, choices) and `schema`, the JSON Schema (2020-12) of `values` |
| `forms.submit` | `POST /api/content/v1/forms/forms/{nodeId}/submissions` | `formsSubmit` | as the form view allows | `{values: {identifier: value}}`; answers `collectionId`, `handling` and `mailSent` |
| `forms.submissions` | `GET /api/content/v1/forms/forms/{nodeId}/submissions[?limit=&offset=]` | `formsSubmissions` | `infocollector/read` | the submissions, newest first, with their values |

```bash
curl -s https://www.example.com/api/content/v1/forms/forms/193
curl -s -X POST https://www.example.com/api/content/v1/forms/forms/193/submissions -H 'Content-Type: application/json' \
  -d '{"values":{"sender_first_name":"Ann","sender_last_name":"Example","sender_email":"ann@example.com","gdpr_consent":true}}'
# {"collectionId":12,"handling":"multiple","mailSent":true}
```

**Submitting.** A submission goes through the same code as the form view (`content/collectinformation`):
`collect.ini` decides whether anonymous users may submit and whether a user submits once (`unique`, 409
`already_submitted` the second time) or replaces the earlier submission (`overwrite`); every datatype validates its
value. A field left out is sent empty, as the form sends an empty input. The datatypes the API can fill are ezstring,
eztext, ezemail, ezinteger, ezfloat, ezboolean and ezoption (the choice id); a form with other collector fields can
be read, and those fields are marked `supported: false`. After the submission is stored, the collector's mail goes
out when `collect.ini [EmailSettings] SendEmailList[]` names the form's collector type, from the same template
`design:content/collectedinfomail/<type>.tpl`. `mailSent` says whether the mail transport accepted it; the
submission is stored either way.

Values are field identifier => value: text as a string, numbers as numbers, a checkbox as true or false, a choice by
its id.

**Errors.** 404 `not_found` (no readable form at the node), 401 (anonymous submission of a form that does not allow
it), 403 `forbidden` (the user may not submit it), 409 `already_submitted` or `not_api_submittable`, 422 `invalid` with `errors[]` (`field`, `message`: the datatype's
own message), 422 `unknown_field` with `errors[]` for a value of a field the definition does not offer. The OpenAPI
document lists these answers for `formsSubmit`, and `Problem.code` has every code an operation names. Anonymous requests are limited by the API's rate limits
([CORS, rate limits and the request shield](cors-rate-limits-and-shield.md)); a public read key cannot submit
(mutations need the scope `edit`), an anonymous request without a key can.

**Submissions** are answered without the user identifier (a hash of the session or address); `creatorId` is the
user who submitted (the anonymous user for an anonymous submission).

**Hidden fields.** The fields graphql.ini `HiddenFieldList[]` and `HiddenDatatypeList[]` hide are not in the definition
(by default the recipient and sender addresses of the standard form classes), the same rule the GraphQL API applies.
A definition carries no stored value, so a visitor's own e-mail field that is not hidden stays. A form with a required
field that a site hides cannot be submitted through the API: its definition says `apiSubmittable: false`, and
`formsSubmit` answers 409 `not_api_submittable`. **A submission takes only the fields of the definition**: a value
for a hidden field, a field that does not collect (the form's configured recipient) or any other attribute is refused
with 422 `unknown_field` before anything is stored or mailed, so the API can never set the address a form mails to.

**Off by default.** Switch it on per siteaccess:

```ini
[ApiOperationSettings]
EnabledSetList[]=forms
```

The form view and the expservices function `expinfocollection::submit` share the code with the API
(`expInfoCollectionForm`, `Collectinformation::sendCollectedMail()`), so the three cannot drift.

Tests: `tests/tests/kernel/classes/api/expApiFormOperationsTest.php` (no database): the set, the policies, the JSON
Schema from the datatypes, a submission without the user identifier.
