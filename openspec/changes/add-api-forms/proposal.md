# Proposal

Feature set S17 of the headless program, the forms part (after `add-api-events`). Meant for upstream
(se7enxweb/exponential). Independent of `add-form-destinations`: destinations act on a stored submission, whichever
way it came in.

## Why

Front ends that render their own forms (Astro, React, apps) need a form's fields and validation rules, and a way to
submit that keeps the site's rules (anonymous collection, unique and overwrite handling, the datatypes' validation,
the collector's mail). Today only the form view and an untyped ezjscore function submit.

## What Changes

- The set `forms` (`expApiFormOperations`): `forms.definition` (fields, rules, the JSON Schema of a submission),
  `forms.submit`, `forms.submissions` (`infocollector/read`).
- `expInfoCollectionForm` (expservices): the fields and the collection of a form, shared by the ezjscore function
  `expinfocollection::submit` and the API; a field left out is sent empty, as the form does.
- `Collectinformation::sendCollectedMail()`: the collector's mail, moved out of the form view unchanged, so the API
  sends the same mail.

## Capabilities

### New Capabilities
- `api/forms`: forms of information collection on the contract.

## Impact

Kernel: `kernel/classes/api/sets/`, the form view (refactor, same behaviour), expservices (refactor, same answers),
`settings/rest.ini`, EN and DE documentation, tests. Off by default.
