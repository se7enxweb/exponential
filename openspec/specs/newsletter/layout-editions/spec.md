# newsletter/layout-editions Specification

## Purpose

Lets editors compose a newsletter edition from layout blocks and sends it as a mail that works in mail programs:
mail-safe HTML and a text part per block, inside the list's skin, with the newsletter's personalisation, tracking and
languages unchanged.

## Requirements

### Requirement: An edition can be composed from layout blocks
An editor who may edit an edition SHALL be able to compose it from layout blocks. Composing creates a mail layout
for the edition and opens it in the layout editor; the edition then shows that it is a layout edition. An edition
has at most one layout. An edition without a layout is a classic edition and is rendered as before.

#### Scenario: Start composing
- **WHEN** an editor chooses "Compose with blocks" on an edition that has no layout
- **THEN** a mail layout is created for the edition, the layout editor opens on it, and the edition is marked as a layout edition

#### Scenario: Classic edition unchanged
- **WHEN** an edition has no layout
- **THEN** its preview, its test mail and its sends are rendered by the skin's templates exactly as before this change

#### Scenario: Only one layout
- **WHEN** an editor chooses "Compose with blocks" on an edition that already has a layout
- **THEN** the existing layout opens; no second layout is created

#### Scenario: No right to edit
- **WHEN** a user who may not edit the edition opens it
- **THEN** no "Compose with blocks" action is offered and a request to start composing is refused

### Requirement: A layout edition can return to the classic rendering
An editor SHALL be able to detach the layout from an edition that has not been sent. The edition is then rendered
by the skin's templates again; the layout is kept as an unused mail layout until an administrator removes it.

#### Scenario: Detach before sending
- **WHEN** an editor detaches the layout from an edition that has no send
- **THEN** the edition is a classic edition again and the layout still exists, listed as unused

#### Scenario: Detach after a send
- **WHEN** an editor tries to detach the layout from an edition that has a send
- **THEN** the request is refused with a message that a sent edition keeps its layout

### Requirement: Each block renders as mail-safe HTML
Every block of a layout edition SHALL be rendered with its mail rendering: layout by tables, styles inline, images
with an explicit pixel width no larger than the content width and with alternative text, links absolute. The mail
HTML SHALL contain no script, no form, no iframe, no embedded video or audio and no external style sheet.

#### Scenario: Two columns
- **WHEN** a layout edition contains a two-column block with a text block in each column
- **THEN** the mail HTML shows the columns as cells of a table with inline widths, and no class-based grid

#### Scenario: Image from content wider than the mail
- **WHEN** a block shows an image of a content object that is wider than the content width of the skin
- **THEN** the mail uses an image alias no wider than the content width and writes that width on the image

#### Scenario: Image given by address
- **WHEN** an image block shows an image given by its address, whose size the system does not know
- **THEN** the mail writes the content width on the image with a height that follows it, and the mail check notes that the image is scaled by the mail program

#### Scenario: Free HTML block with a script
- **WHEN** a free HTML block contains a script element or an event attribute
- **THEN** the mail HTML contains neither, and the mail check names the block

### Requirement: Each block has a text rendering
Every block of a layout edition SHALL also be rendered as plain text for the text part: headings, paragraphs, lists,
links written out with their address, images as their alternative text, buttons as label and address. A block with
nothing to say in text adds nothing.

#### Scenario: Button in the text part
- **WHEN** a layout edition contains a button block "Read more" linking to an article
- **THEN** the text part contains "Read more" followed by the absolute address of the article

#### Scenario: Divider in the text part
- **WHEN** a layout edition contains a divider block
- **THEN** the text part contains a line of dashes at that place, and a spacer block adds an empty line only

### Requirement: Only blocks with a mail rendering are offered
The block list of the layout editor for a mail layout SHALL offer only blocks that have a mail and a text rendering.
A block in an existing mail layout whose mail rendering is no longer configured SHALL be left out of the mail and
named by the mail check; it is never rendered with its web template.

#### Scenario: Carousel not offered
- **WHEN** an editor adds a block to a mail layout
- **THEN** the carousel, slider, tabs, accordion, map and video blocks are not in the list

#### Scenario: Mail rendering removed later
- **WHEN** a mail layout contains a block whose mail rendering an administrator has removed from the configuration
- **THEN** the mail is rendered without that block and the mail check lists it as "not shown in the mail"

### Requirement: Newsletter blocks
Mail layouts SHALL offer blocks of their own: the edition's articles (the newsletter articles below the edition,
including those taken from an article pool), the articles for the subscriber's interests, and a conditional
container whose blocks are shown only to subscribers who match its condition. The web layout editor SHALL NOT offer
them.

#### Scenario: Articles from a pool
- **WHEN** an editor takes two articles from an article pool into a layout edition that contains an edition-articles block
- **THEN** the mail shows both articles in that block, in the order of the edition's articles

#### Scenario: Conditional container
- **WHEN** a conditional container with the condition "interest Events picked" holds an image block
- **THEN** a subscriber who picked the interest Events gets the image and a subscriber who did not gets nothing in its place, in the HTML and in the text part

#### Scenario: Not in web layouts
- **WHEN** an editor adds a block to a web page layout
- **THEN** the edition-articles block, the interests block and the conditional container are not in the list

### Requirement: The skin frames a layout edition
A layout edition SHALL be rendered inside the frame of the send's skin (header, footer, unsubscribe and settings
links, colours, content width); the blocks take colours, font and width from the skin. Only skins that can frame a
layout edition SHALL be offered for it. The bundled skins can.

#### Scenario: Skin frame
- **WHEN** a layout edition is sent with the skin "news"
- **THEN** the mail has the header and footer of "news", including its unsubscribe link, with the blocks in its content area

#### Scenario: Skin without a layout frame
- **WHEN** a list allows a skin that has no layout frame and an editor sends a layout edition of that list
- **THEN** that skin is not offered in the send form, and a send that names it is refused with a message

### Requirement: Personalisation, conditions and tracking work in blocks
Placeholders, condition markers, the interests block, link and open tracking and image embedding SHALL work in a
layout edition as in a classic one, in the HTML and in the text part.

#### Scenario: Placeholder in a text block
- **WHEN** a text block contains "Hello [[first_name]]" and the edition goes to a subscriber with first name "Ana"
- **THEN** the mail to that subscriber reads "Hello Ana" in the HTML and in the text part

#### Scenario: Tracked link in a button
- **WHEN** link tracking is on for the send and a button block links to a page
- **THEN** the button's link in the mail is the tracking address of that page, as for a link in a classic edition

### Requirement: Preview in web and mail rendering
The edition SHALL offer a preview of the mail as it will be sent (HTML and text, in a skin the list allows and a
language of the list) besides the layout editor's web preview, and the test mail SHALL send the mail rendering.

#### Scenario: Mail preview
- **WHEN** an editor opens the mail preview of a layout edition with the skin "company"
- **THEN** the preview shows the mail HTML inside the "company" frame and offers the text part beside it

#### Scenario: Test mail
- **WHEN** an editor sends a test mail of a layout edition to an address
- **THEN** the address receives the mail rendering, with HTML and text part

### Requirement: The mail check lists what will not work in a mail
For a layout edition the system SHALL show a check of the mail rendering before sending. It lists, per block where
it applies: images without alternative text, blocks left out, free HTML with style elements, class attributes or
removed elements, a mail above the clipping limit, and free-text blocks on a list with more than one language.

#### Scenario: Large mail
- **WHEN** the mail HTML of a layout edition is larger than the clipping limit of 100 KB
- **THEN** the check warns that some mail programs cut the mail and shows its size

#### Scenario: Missing alternative text
- **WHEN** an image block has no alternative text
- **THEN** the check names the block and the warning links to it in the layout editor

#### Scenario: Warnings do not block
- **WHEN** the check has warnings and the editor sends anyway
- **THEN** the send is made; the warnings are shown again on the send form and are not errors

### Requirement: The send uses the published layout and keeps what was sent
A send of a layout edition SHALL render the published state of its layout and store the output as for a classic
edition; later changes of the layout SHALL NOT change a send that exists, its archive view or its statistics.

#### Scenario: Layout never published
- **WHEN** an editor sends a layout edition whose layout has never been published
- **THEN** the send is refused with a message to publish the layout first

#### Scenario: Draft newer than published
- **WHEN** the layout has unpublished changes and an editor opens the send form
- **THEN** the form says that the published state will be sent and links to the layout

#### Scenario: Changed after sending
- **WHEN** an editor changes and publishes the layout of an edition after it was sent
- **THEN** the archive view and the mails still being sent from that send show the state at the time of the send

### Requirement: Languages of a list
A layout edition on a list with several languages SHALL render each language as a classic edition does: content
shown by a block (articles, a single content item) in that language, with the list's fallback. Text written into a
block itself SHALL be the same in every language, and the mail check SHALL say so.

#### Scenario: Two languages
- **WHEN** a list sends in German and English and an edition-articles block shows articles translated into both
- **THEN** German subscribers get the German articles and English subscribers the English ones, with the same block arrangement

### Requirement: Copies of a template edition get their own layout
When an edition is copied from a template edition (recurring sends, the "new articles" condition), a template that
has a layout SHALL give the copy its own copy of the layout, published. Changing the copy SHALL NOT change the
template.

#### Scenario: Recurring send from a template
- **WHEN** a recurring send makes a new edition from a template edition that has a layout
- **THEN** the new edition has a layout of its own with the same blocks, and the send renders it

#### Scenario: Editing the copy
- **WHEN** an editor changes a block in the copied edition's layout
- **THEN** the template edition's layout is unchanged
