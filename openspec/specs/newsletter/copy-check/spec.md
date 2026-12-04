# newsletter/copy-check Specification

## Purpose

Before an edition goes out, the send form shows what is likely wrong with it — missing or broken parts, wording
that harms delivery, unchecked AI text — so the editor can fix it first; an administrator decides which findings stop
a send.

## Requirements

### Requirement: Rule checks on the send form
When the copy check is enabled, the send form of an edition SHALL show the findings of the rule checks below,
computed without any AI request on the edition as it will be sent, in each output format and the list's main
language. Each finding SHALL name the check, the output format and, where there is one, the place. With no finding
the form SHALL say that the check found nothing.

#### Scenario: Nothing found
- **WHEN** an edition passes every rule check
- **THEN** the send form says that the copy check found nothing

### Requirement: Required parts and lengths
The rule checks SHALL report a missing unsubscribe link, a missing configured required text (for example the
imprint), a subject longer than the recommended length, and a preheader that is missing or too long when the skin
marks one.

#### Scenario: Missing unsubscribe link
- **WHEN** a skin without an unsubscribe link is used and the editor opens the send form
- **THEN** the copy check shows the finding "no unsubscribe link" for the affected output format

#### Scenario: Long subject
- **WHEN** the recommended subject length is 60 and the edition's subject has 78 characters
- **THEN** the copy check reports the subject length

#### Scenario: Skin without preheader
- **WHEN** the skin marks no preheader
- **THEN** the copy check makes no preheader finding

### Requirement: Images and links
The rule checks SHALL report an image without an alternative text attribute, a link without a target, a link the
site's link check reported as broken, and a link the link check has not checked yet (as not checked, not as broken).

#### Scenario: Image without alternative text
- **WHEN** an article of the edition has an image whose HTML carries no alternative text attribute
- **THEN** the copy check names that image

#### Scenario: Decorative image
- **WHEN** an image carries an empty alternative text attribute
- **THEN** the copy check does not report it

#### Scenario: Broken link known to the link check
- **WHEN** the edition links to an address that the site's link check marked as not valid
- **THEN** the copy check names the address and when it was last checked

#### Scenario: Link never checked
- **WHEN** the edition links to an address the link check has not checked
- **THEN** the copy check lists it as not checked, not as broken

### Requirement: Delivery hints
The rule checks SHALL report a subject that is mostly capitals, a subject with more exclamation marks than
configured, and an HTML version that has images but less text than configured.

#### Scenario: Shouting subject
- **WHEN** the subject is "BIG SPRING SALE NOW"
- **THEN** the copy check reports a subject in capitals

#### Scenario: Image-only mail
- **WHEN** the HTML version consists of one large image and a single line of text
- **THEN** the copy check reports too little text next to the images

### Requirement: Unchecked AI text
Where the AI extension records which fields hold unchecked AI text, the rule checks SHALL report every text field of
the edition and of its articles that still carries the "AI — check" mark. Without the AI extension every other rule
check SHALL still run.

#### Scenario: Unchecked AI text
- **WHEN** the description of the edition was written by the AI service and nobody edited it or marked it as checked
- **THEN** the copy check names the field and the content object

#### Scenario: Without the AI extension
- **WHEN** the site has no AI extension
- **THEN** every rule check except the AI mark check runs and is shown

### Requirement: Warnings unless configured to block
Every finding SHALL be a warning by default and SHALL NOT stop the send. An administrator SHALL be able to name
checks whose findings stop the send; the send form SHALL then refuse to make the send and name the blocking findings.
A test send SHALL never be stopped by the copy check.

#### Scenario: Default
- **WHEN** an editor sends an edition with two findings and no check is configured to block
- **THEN** the send is made

#### Scenario: Configured to block
- **WHEN** "no unsubscribe link" is configured to block and the edition has that finding
- **THEN** the send is not made and the form names the finding

#### Scenario: Test send
- **WHEN** an editor makes a test send of an edition with a blocking finding
- **THEN** the test send is made

### Requirement: AI review on request
Where the AI service may be used (the same conditions as for subject proposals), the send form SHALL offer an AI
review of the edition's text in one of its languages. The review SHALL return findings of the kinds spelling,
grammar, tone, spam-prone wording and unclear wording, each with the passage and a suggestion. The findings SHALL be
shown marked as coming from the AI service and SHALL NOT be written into the edition or stored with the send. A
review SHALL never stop a send.

#### Scenario: Review finds a typo
- **WHEN** an editor asks for the AI review of an edition that contains "recieve"
- **THEN** a spelling finding shows the passage and the suggestion "receive", and the edition is unchanged

#### Scenario: Review of another language
- **WHEN** the edition exists in English and German and the editor chooses German for the review
- **THEN** the German version is reviewed

#### Scenario: Long edition
- **WHEN** the text of the edition is longer than the configured review limit
- **THEN** the review covers the start up to the limit and says so

### Requirement: Same request rules as the proposals
The AI review SHALL send only the edition's own content before any subscriber's values are put in, and SHALL be
subject to the AI service's data policy, limits and usage log.

#### Scenario: No subscriber data in the review
- **WHEN** an editor asks for the AI review of an edition using the first-name placeholder
- **THEN** the request contains the placeholder and no subscriber's data
