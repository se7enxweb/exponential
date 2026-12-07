# api/forms Specification

## Purpose

Lets front ends read, validate and submit the forms of information collection through the API contract, under the
rules of the form view.

## Requirements

### Requirement: The schema follows the datatypes
`forms.definition` SHALL answer a JSON Schema of the submission with one property per field the API can submit, typed
by its datatype (email format, integer, number, boolean, the choice ids of an option), and the required fields.

#### Scenario: A contact form
- **WHEN** a client reads a form with a required e-mail field and an optional message
- **THEN** the schema has sender_email of format email in required and the message not in required

### Requirement: The rules of the form view
`forms.submit` SHALL store a submission only when the form view would: read access, anonymous collection allowed or a
signed-in user, unique handling, the datatypes' validation; a failed validation SHALL answer 422 with the field and
the datatype's message.

#### Scenario: An invalid address
- **WHEN** an anonymous client submits not-an-address as the e-mail
- **THEN** the answer is 422 with the field sender_email and nothing is stored

### Requirement: The same mail
After storing a submission, `forms.submit` SHALL send the collector's mail exactly as the form view does when
collect.ini names the form's collector type.

#### Scenario: A feedback form
- **WHEN** a client submits a form whose type SendEmailList names
- **THEN** the mail of design:content/collectedinfomail/<type>.tpl goes out and mailSent says whether the transport took it
