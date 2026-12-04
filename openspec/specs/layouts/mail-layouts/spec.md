# layouts/mail-layouts Specification

## Purpose

Gives the layout system a third group of layouts, for mail, beside the layouts of web pages and of the
administration: mail layouts have their own types and blocks and are never used to render a page.

## Requirements

### Requirement: Mail layouts are a group of their own
The layout system SHALL know a layout group `mail` beside `site` and `admin`. A layout belongs to the group of its
layout type. Layout lists, the type list and the block list of the editor SHALL show one group at a time; the
default stays `site`.

#### Scenario: Site list unchanged
- **WHEN** an editor opens the list of layouts without choosing a group
- **THEN** the list shows site layouts only, as before, and no mail layout

#### Scenario: Mail list
- **WHEN** the layout list is opened for the group `mail`
- **THEN** it shows the mail layouts only, and creating a layout there offers only mail layout types

### Requirement: A mail layout is never resolved for a page
The resolver SHALL NOT choose a mail layout for a request path or a content node, whatever rules point at it. A
rule whose layout is a mail layout SHALL be shown as not applicable.

#### Scenario: Rule pointing at a mail layout
- **WHEN** a mapping rule for a path names a mail layout
- **THEN** the page at that path is rendered as if the rule did not match, and the rule list marks the rule

### Requirement: Blocks offered for mail are declared
A block SHALL be offered for mail layouts only when the configuration lists it for mail and names its mail and text
renderings. Blocks that exist only for mail SHALL be offered only in mail layouts, and admin blocks never.

#### Scenario: Block listed for mail
- **WHEN** the configuration lists the text block for mail with its mail and text renderings
- **THEN** the editor offers the text block in mail layouts

#### Scenario: Mail-only block in a site layout
- **WHEN** an editor opens the block list of a site layout
- **THEN** no block that is declared for mail only is in the list

#### Scenario: View types for mail
- **WHEN** the configuration lists only the view types "list" and "grid" of the list block for mail
- **THEN** the editor offers only these two view types for a list block in a mail layout

### Requirement: Packages add mail blocks without editing the layout package
An extension SHALL be able to add a block to the mail group, or a mail rendering for an existing block, through its
own configuration, without changing the layout packages.

#### Scenario: Extension adds a mail block
- **WHEN** an active extension lists its own block for mail with its renderings
- **THEN** the block is offered in mail layouts, and removing the extension removes it from the list
