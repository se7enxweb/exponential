# api/navigation Specification

## Purpose

Gives clients the menus and breadcrumbs of a siteaccess, as the requester may read them.

## Requirements

### Requirement: The siteaccess's root
`navigation.breadcrumb` SHALL start at content.ini [NodeSettings] RootNode of the siteaccess and answer the root's url
as "/".

#### Scenario: A product two levels down
- **WHEN** a client asks for the breadcrumb of a node at /1/2/97/200/331/ in a siteaccess rooted at 97
- **THEN** the items are 97 ("/"), 200 and 331

### Requirement: Readable nodes only
The menu and the breadcrumb SHALL leave out nodes the requester may not read; the breadcrumb of such a node SHALL
answer 404.

#### Scenario: A ticket below a user
- **WHEN** an anonymous client asks for the breadcrumb of another user's ticket
- **THEN** the answer is 404
