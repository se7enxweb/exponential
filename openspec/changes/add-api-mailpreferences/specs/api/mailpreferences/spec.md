# api/mailpreferences Specification

## Purpose

Lets a person read and change their e-mail preferences through the API contract, signed in or by a link of a mail.

## Requirements

### Requirement: Double opt-in
Switching on a category with double opt-in SHALL leave it pending and send its confirmation mail, as the preference
page does.

#### Scenario: The newsletter
- **WHEN** a signed-in user switches the newsletter category on
- **THEN** the change answers pending_confirmation and the category's state is pending

### Requirement: A link instead of a sign-in
The operations SHALL accept the token of a manage or unsubscribe link instead of a signed-in user, and SHALL answer
401 link_invalid for a token that is not valid.

#### Scenario: Unsubscribe from a mail
- **WHEN** a client sends the token of a manage link to mailpreferences.unsubscribeAll
- **THEN** the master switch is off and the address is suppressed
