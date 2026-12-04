# newsletter/graphql-api Specification

## Purpose

A headless front end can offer newsletter sign-up, confirmation and unsubscribe through the site's GraphQL API,
anonymously and safely: only on lists the site offers publicly, with double opt-in, without revealing whether an
address is known, within limits, and with events that tell other systems when a subscription becomes active or ends.

## Requirements

### Requirement: Public lists are listed on the API
The API SHALL answer a query of the lists the site offers publicly in the siteaccess: id, name, description, output
formats, interests and the current consent text with its version. A list SHALL be in it only when an administrator
named it public, a consent text applies, and the caller may read the list and holds the subscribe policy. Nothing
about subscribers SHALL be in the answer.

#### Scenario: Anonymous caller reads the public lists
- **WHEN** lists A and B exist, only A is named public, and an anonymous caller asks for the public lists
- **THEN** the answer holds A with its name, description, output formats, interests and consent text and version, and not B

#### Scenario: Caller without the subscribe policy
- **WHEN** the role Anonymous lacks the newsletter's subscribe policy and an anonymous caller asks for the public lists
- **THEN** the answer is an empty list

#### Scenario: List without consent text
- **WHEN** a list is named public but no consent text is configured for it in the siteaccess
- **THEN** the list is not in the answer and a warning in the site's log names the list and the missing setting

### Requirement: Subscribe with double opt-in
A subscribe mutation SHALL take an address, public lists, optional output formats, interests and name fields, and
the consent version shown. For a new address it SHALL create a pending subscription per list and send the opt-in mail;
nothing SHALL be active before confirmation, except a signed-in caller's own account address, handled as the HTML
form handles it.

#### Scenario: New address
- **WHEN** an anonymous caller subscribes `new@example.org` to public list A with the current consent version
- **THEN** a pending subscription to A exists, one opt-in mail goes to `new@example.org`, and the answer is `ACCEPTED`

#### Scenario: Signed-in caller subscribes its own address
- **WHEN** a signed-in user whose account address is `me@example.org` subscribes `me@example.org` to public list A
- **THEN** the subscription to A is confirmed without an opt-in mail and the answer is `SUBSCRIBED`

#### Scenario: Signed-in caller subscribes another address
- **WHEN** a signed-in user subscribes `other@example.org`
- **THEN** it is handled as for an anonymous caller: pending, opt-in mail, `ACCEPTED`

#### Scenario: List that is not public
- **WHEN** a caller subscribes to a list that is not named public in the siteaccess
- **THEN** the mutation is refused with `BAD_USER_INPUT` naming the list id, and nothing is stored or sent

#### Scenario: Interest or output format not offered
- **WHEN** a caller names an interest the list does not offer, or an output format the list does not have
- **THEN** the mutation is refused with `BAD_USER_INPUT` naming the value, and nothing is stored or sent

### Requirement: The same answer for every address
For valid input, subscribe SHALL give the same answer whatever the address's state. A known address that may get
mail SHALL get the existing information mail with its configure link, and nothing of it SHALL change. A blacklisted
or suppressed address, or one over its limit, SHALL get no mail. Input SHALL be checked before the address is looked
up.

#### Scenario: Known address
- **WHEN** `known@example.org` is a confirmed subscriber of list A and a caller subscribes it to list B with a new first name
- **THEN** the answer is `ACCEPTED`, an information mail with the configure link goes to `known@example.org`, and no
  subscription, name or interest of it changed

#### Scenario: Blacklisted address
- **WHEN** a caller subscribes a blacklisted address
- **THEN** the answer is `ACCEPTED` and no mail is sent

#### Scenario: Invalid input for a known address
- **WHEN** a caller subscribes a known address but names no list
- **THEN** the mutation is refused with `BAD_USER_INPUT`, as for a new address

### Requirement: Anonymous callers without anonymous content mutations
The newsletter mutations SHALL be open to anonymous callers whether the kernel's anonymous mutations are on or off.
Every other rule of the kernel's mutations SHALL apply: refused while mutations are off, for GET, for an API key
without the write scope and for a session without its form token. Each SHALL require the newsletter policy of the
page it replaces (subscribe, configure, unsubscribe).

#### Scenario: Anonymous subscribe while anonymous mutations are off
- **WHEN** the kernel's anonymous mutations are off and an anonymous caller sends a valid subscribe with POST
- **THEN** the subscribe is carried out, and an anonymous `createContent` in the same siteaccess is still refused

#### Scenario: Mutations switched off
- **WHEN** mutations are switched off in the siteaccess
- **THEN** the newsletter mutations are not in the schema and a request for one is refused with `DISABLED`

#### Scenario: GET
- **WHEN** a subscribe is sent with GET
- **THEN** it is refused with `BAD_USER_INPUT` and nothing is stored or sent

#### Scenario: Session without form token
- **WHEN** a subscribe comes to the session end point of the playground without the session's form token
- **THEN** it is refused with `FORBIDDEN`

### Requirement: Limits per client and per address
Besides the kernel's request limits, the subscribe mutation SHALL count each caller (an anonymous caller by its IP
address, a signed-in one by its user or API key) and each address. A caller over its limit SHALL be refused with
`RATE_LIMITED` and the seconds to wait. An address over its limit SHALL get no further mail within the window, and the
answer SHALL stay `ACCEPTED`. Confirm and unsubscribe SHALL count each caller as well. A limit of 0 SHALL switch that
limit off.

#### Scenario: One client, many addresses
- **WHEN** the per-client limit is 10 per hour and one IP address sends an 11th subscribe within the hour
- **THEN** the 11th is refused with `RATE_LIMITED` and nothing is stored or sent

#### Scenario: Many clients, one address
- **WHEN** the per-address limit is 3 per day and a 4th subscribe for the same address comes from another IP within the day
- **THEN** the answer is `ACCEPTED` and no mail is sent

### Requirement: Confirm and unsubscribe by the hash of the links
A confirm mutation SHALL take the hash of the confirmation link and confirm that person's pending subscriptions, as
the configure page does. An unsubscribe mutation SHALL take the hash of an unsubscribe link and end that subscription,
with the same answer when it is already removed. An unknown hash, or a blacklisted or removed person, SHALL be
`NOT_FOUND`. Both SHALL work for any list.

#### Scenario: Confirm
- **WHEN** a caller confirms with the hash of a person with pending subscriptions to lists A and B
- **THEN** both are confirmed, the answer is `CONFIRMED` with the ids of A and B, and the confirmation is recorded in the consent log

#### Scenario: Unsubscribe twice
- **WHEN** a caller unsubscribes with the hash of a subscription, and again with the same hash
- **THEN** both answers are `UNSUBSCRIBED` and the subscription is removed once

#### Scenario: Unknown hash
- **WHEN** a caller confirms with a hash that names nobody
- **THEN** the answer is `NOT_FOUND`

### Requirement: Opt-in link to the front end
A site SHALL be able to configure, per siteaccess, the address the opt-in and information mails of an API sign-up link
to, with the hash in it. Without it, these mails SHALL link to the site's own configure page as today. Mails of the
HTML form SHALL keep linking to the site.

#### Scenario: Configured front-end address
- **WHEN** the confirmation address is `https://front.example.org/newsletter/confirm/{hash}` and a new address subscribes through the API
- **THEN** the opt-in mail links to `https://front.example.org/newsletter/confirm/<hash>`

#### Scenario: Not configured
- **WHEN** no confirmation address is configured
- **THEN** the opt-in mail links to the site's `newsletter/configure/<hash>` page

### Requirement: Subscription events on webhooks and subscriptions
When a subscription becomes confirmed or approved, and when it is removed by the person or an administrator, through
any channel (HTML pages, API, administration, mail-in), the newsletter SHALL write an event to the kernel's GraphQL
event journal, so the configured webhooks and the open GraphQL subscriptions get it. The event SHALL name the list and
the kind of change and SHALL carry no address, name or other data of the person. No events SHALL be written during an
import.

#### Scenario: Confirmed through the site's page
- **WHEN** a webhook listens to mutation events and a person confirms a subscription to list A on the site's configure page
- **THEN** the webhook gets an event with the mutation name `newsletterSubscriptionConfirmed` and the object id of list A, and no address

#### Scenario: Subscription stream
- **WHEN** a signed-in user who may read list A subscribes to the content events of mutations and a subscription to A is removed
- **THEN** the stream delivers an event with the mutation name `newsletterUnsubscribed` and the object id of A

#### Scenario: Import
- **WHEN** an import confirms 500 subscriptions
- **THEN** no event is written for them
