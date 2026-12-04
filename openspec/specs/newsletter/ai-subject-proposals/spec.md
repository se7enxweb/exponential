# newsletter/ai-subject-proposals Specification

## Purpose

Editors get subject-line proposals from the site's AI service for the A/B subject test of an edition, choose which
of them are tested, and can later see which tested subjects came from a proposal.

## Requirements

### Requirement: Offered only where the AI service may be used
The send form SHALL offer "Propose subjects" only when the AI extension is installed and active, its master switch
is on for the siteaccess, the AI assistance of the newsletter is enabled, and the editor may use the AI service and
its model. Otherwise the send form SHALL look and work as without this feature.

#### Scenario: AI extension not installed
- **WHEN** an editor opens the send form of an edition on a site without the AI extension
- **THEN** no AI control is shown and the A/B test can be set up as before

#### Scenario: Master switch off
- **WHEN** the AI extension is installed but switched off for the siteaccess
- **THEN** no AI control is shown on the send form

#### Scenario: Editor without AI permission
- **WHEN** an editor who may send newsletters but may not use the AI service opens the send form
- **THEN** no AI control is shown, and a request made anyway is refused with a message

### Requirement: Proposals are listed, never applied by themselves
On request the send form SHALL list a configured number of subject proposals for the edition, each marked
"AI — check". No proposal SHALL become a subject of the test unless the editor picks it.

#### Scenario: Asking for proposals
- **WHEN** an editor clicks "Propose subjects" on the send form of the edition "Spring news"
- **THEN** a list of proposals appears, each marked "AI — check", and the subject fields of the test are unchanged

#### Scenario: Proposals not used
- **WHEN** an editor asks for proposals, picks none and sends with an A/B test of two typed subjects
- **THEN** the test runs with the edition's subject and the two typed subjects only

### Requirement: Picking a proposal
"Use" SHALL put a proposal into the first empty subject variant of the A/B test and switch the test on. A subject
variant that holds text SHALL never be replaced by a proposal; when no variant is empty, "Use" SHALL be unavailable
with a hint to empty one first.

#### Scenario: Use fills an empty variant
- **WHEN** variant B holds a typed subject, variant C is empty, and the editor uses a proposal
- **THEN** the proposal is in variant C and variant B is unchanged

#### Scenario: No empty variant
- **WHEN** every subject variant holds text
- **THEN** "Use" is unavailable and the hint says to empty a variant first

### Requirement: Origin of a tested subject
When a send with an A/B test is made, a variant whose subject is exactly a proposal the editor received for this
edition SHALL be recorded as coming from a proposal; a variant that was typed, or a proposal changed in any way, SHALL
be recorded as written by a person. The A/B report SHALL show the origin of each variant.

#### Scenario: Proposal used unchanged
- **WHEN** the editor uses a proposal for variant B and sends
- **THEN** the A/B report shows variant B as "AI proposal"

#### Scenario: Proposal edited
- **WHEN** the editor uses a proposal for variant B, changes one word and sends
- **THEN** the A/B report shows variant B as written by a person

### Requirement: Request content and limits
A proposal request SHALL contain only the edition's content as rendered for the send before any subscriber's values
are put in, the language of the edition, the list's name and the site's tone guide. It SHALL NOT contain addresses,
names or any other data of subscribers, nor statistics. Each request SHALL be subject to the AI service's data policy,
limits and usage log like any other request of the site.

#### Scenario: Placeholders stay placeholders
- **WHEN** the edition greets the reader with the first-name placeholder and an editor asks for proposals
- **THEN** the request contains the placeholder, not any subscriber's first name

#### Scenario: Data policy refuses the edition
- **WHEN** the AI service's data policy does not allow the edition's content to go to the model's provider
- **THEN** no request is sent and the send form says that the AI service may not be used for this edition

#### Scenario: Usage is logged
- **WHEN** an editor asks for proposals
- **THEN** the AI service's usage log has one entry for the request, naming the newsletter as its source

### Requirement: Proposal length
Each proposal SHALL be at most 255 characters, the limit of a tested subject, and SHALL aim at the recommended subject
length of the copy check. Proposals that come back longer SHALL be shortened or dropped before they are listed.

#### Scenario: Overlong answer
- **WHEN** the AI service returns a proposal of 300 characters
- **THEN** it is not listed as it came back; what is listed is at most 255 characters
