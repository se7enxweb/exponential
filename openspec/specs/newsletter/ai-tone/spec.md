# newsletter/ai-tone Specification

## Purpose

Editors adjust the tone of an edition's text on request with the site's AI service, in the voice the site defines,
and AI-written text stays marked until a person has looked at it.

## Requirements

### Requirement: Tone preset on the edition's text fields
Where the AI service's edit-form help is available, the text fields of a newsletter edition and of a newsletter
article SHALL offer a "Newsletter tone" action that rewrites the field in the site's tone guide. Like every AI field
action it SHALL only fill the form; nothing is stored until the editor stores the draft.

#### Scenario: Rewriting a description
- **WHEN** an editor uses "Newsletter tone" on the description of an edition
- **THEN** the field holds the rewritten text in the form, the draft is not stored, and the editor can undo it

#### Scenario: Other classes
- **WHEN** an editor edits an object of a class that is not a newsletter edition or article
- **THEN** "Newsletter tone" is not offered

#### Scenario: AI extension absent
- **WHEN** the site has no AI extension
- **THEN** the edit form of an edition shows no AI action and works as before

### Requirement: The AI mark applies
Text that the tone action or any other AI action writes into an edition or article field SHALL carry the AI service's
"AI — check" mark until a person edits it or marks it as checked, as for any other content, and the copy check of the
send form SHALL report fields that still carry it.

#### Scenario: Tone change not looked at
- **WHEN** an editor applies "Newsletter tone" to an article, stores the draft without touching the text and opens the send form
- **THEN** the copy check names the article's field as unchecked AI text

### Requirement: One tone guide
The site SHALL define its newsletter tone in one place. The tone action, the subject proposals and the AI review
SHALL all use that guide; a site that defines none SHALL get a neutral default.

#### Scenario: Site changes its tone
- **WHEN** an administrator changes the tone guide to "informal, addressing the reader directly"
- **THEN** the next tone action, subject proposals and review use the new guide
