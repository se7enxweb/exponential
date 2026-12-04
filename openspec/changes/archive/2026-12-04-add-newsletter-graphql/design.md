# Design

## Context

Read on 30.11.2026 against `main` (`93c55d262c`) and the newsletter in `extension/cjw_newsletter` (4.3.3, update
script 4.3.3 → 4.3.4 present).

**The kernel's GraphQL API** (`kernel/classes/graphql/`, `doc/eng-us/features/6.0/graphql.md`):

- Packages extend the schema with a class implementing `expGraphQLSchemaExtension` (`isAvailable()`, `name()`,
  `queryFields()`, `locationFields()`, `datatypes()`, `fieldMapping()`), listed in `[GraphQLSettings]
  SchemaExtensionList[]` of the package's `settings/graphql.ini.append.php`. The kernel's own list in
  `settings/graphql.ini` has `expGraphQLTagsExtension`, `expGraphQLLayoutsExtension`, `expMigrationGraphQLExtension`
  (`kernel/classes/graphql/extensions/`). A class that also implements `expGraphQLMutationExtension` adds
  `mutationFields()` to `Mutation` (`expGraphQLTypes`, line 61), since 6.0.15.
- The documented contract for an extension mutation: its resolver calls `expGraphQLMutations::refusal( $ctx )` first
  and throws an `expGraphQLError` with what it answers. `refusal()` refuses, in this order: mutations switched off
  (`DISABLED`), GET (`BAD_USER_INPUT`), **an anonymous caller unless `AnonymousMutations=enabled`** (`FORBIDDEN`), an
  API key without `graphql:write`, a session request without its form token; every refusal except `disabled` is
  audited as `content.graphql.mutation.failed` with the reason. `AnonymousMutations` is one switch for all mutations,
  so switching it on lets the role Anonymous run `createContent` and the rest wherever its policies allow.
- Request limits: `expGraphQLRateLimiter::hitRequest()` runs before the schema is built, counts an anonymous request
  by `REMOTE_ADDR` (`RateLimitAnonymous`, 120 per 60 s), a signed-in one by user or key (`RateLimit`, 600). The class
  counts any identity with `hit( $identity, $limit, $window )` in files under `var/cache/graphql/rate/`
  (`directoryOf()`), with an exclusive lock and no database.
- Events: `expGraphQLEventListener::mutation( $name, $answer )` (public) notes an event `mutation` with the given name
  and, from `$answer['contentId']`, the object id; at the end of the request `complete()` adds class, section, owner,
  nodes and path strings of that object, and the journal under `var/<site>/graphql/events/` gets the line. Webhooks
  (`expGraphQLWebhooks`, `Events[]=mutation` or all) send it; a GraphQL subscription (`contentEvents(events:
  [MUTATION])`) delivers it to users who may read the object. `note()` writes only while the API is on and somebody
  listens (`active()`). `expGraphQLEvents::ALL` is a closed list of kinds; webhooks drop any other kind (`isEvent()`).
- Error codes (`expGraphQLError`): `FORBIDDEN`, `NOT_FOUND`, `BAD_USER_INPUT`, `RATE_LIMITED`, `DISABLED`, `INTERNAL` …
  The context (`expGraphQLContext`) carries the user, `authMode`, `apiKeyScopes`, `httpMethod`, `formTokenChecked`,
  `isSignedIn()` and `audit()`.

**The newsletter's sign-up today** (`classes/runnable/views/newsletter/subscribe.php`, `configure.php`,
`unsubscribe.php`):

- `newsletter/subscribe` (policy `newsletter/subscribe`): a signed-in user posting the address of the own account is
  subscribed as confirmed without mail; otherwise the address is looked up (`CjwNewsletterUser::fetchByEmail()`).
  **A known address** gets the information mail (`sendSubcriptionInformationMail()`, template
  `newsletter/mail/subscription_information.tpl` with the configure link) and the success page, **without the field
  checks** (list chosen, valid address, `subscribeValidate` of the feature areas). **A new address** is checked, then
  `CjwNewsletterSubscription::createSubscriptionByArray( …, STATUS_PENDING, true, 'subscribe' )`, the feature areas'
  `subscribeInput`, and the opt-in mail (`sendSubcriptionConfirmationMail()`, `subscription_confirmation.tpl`, link
  `https://<hostname>/newsletter/configure/<user hash>`). Both get the same success page, so the page text does not
  leak; the skipped checks do.
- `newsletter/configure/<user hash>` (policy `newsletter/configure`): the first visit runs
  `CjwNewsletterUser::confirmAll()`; blacklisted and removed people get "not available".
- `newsletter/unsubscribe/<subscription hash>` (policy `newsletter/unsubscribe`): `unsubscribe()`; an already
  removed one shows "already done"; blacklisted people get "not available"; RFC 8058 one-click by POST.
- Hashes come from `CjwNewsletterUtils::generateUniqueMd5Hash()`: md5 over 16 random bytes and the time, 32 hex digits.
- Lists: `CjwNewsletterList` (`cjwnl_list`, the attribute of a `cjwnewsletterlist` content object) has
  `getOutputFormatArray()`; interests come from `CjwNewsletterInterests::forList()` and are stored with
  `setForUser( $userId, $wanted, $offered )`.
- Consent log: `CjwNewsletterSubscription::store()` calls `CjwNewsletterMailPreferences::subscriptionChanged()`,
  which writes `expConsentLog::record( …, 'pending' | 'on' | 'off', …, context( <fixed text> ) )` with
  `expConsentContext::fromRequest( 'bridge', … )`. The wording is a system text ("Newsletter "%list": subscribed,
  waiting for the confirmation of the e-mail address"), not what the person saw; there is no version.
  `expConsentContext::SOURCES` already has `signup`. Without the kernel's e-mail preferences
  (`CjwNewsletterMailPreferences::available()` false) no row is written.
- Status changes reach other code through `CjwNewsletterExtensionPoints::call( 'subscriptionStatusChanged',
  array( $subscription, $oldStatus, $bulk ) )` (handlers in `[ExtensionPointSettings] Handlers[]`, `$bulk` true inside
  an import, `beginBulk()`).

## Goals / Non-Goals

**Goals:**
- Sign-up, confirm and unsubscribe for headless front ends on the kernel's API, anonymous, without
  `AnonymousMutations`.
- No address enumeration and no mail bombing through either channel.
- A record of the consent text and version shown, on both channels.
- Subscription events on the existing webhooks and subscriptions, without personal data.
- No kernel change.

**Non-Goals:**
- Profile and list changes through the API (configure page), reading subscribers or statistics, personal data in
  events, the newsletter datatypes as GraphQL types, SMS sign-up (proposal, Out of scope).

## Decisions

### D1 One schema extension class in the package
`CjwNewsletterGraphQLExtension` (`extension/cjw_newsletter/classes/graphql/cjwnewslettergraphqlextension.php`)
implements `expGraphQLSchemaExtension` and `expGraphQLMutationExtension`, registered in a new
`extension/cjw_newsletter/settings/graphql.ini.append.php`:

```ini
[GraphQLSettings]
SchemaExtensionList[]=CjwNewsletterGraphQLExtension
```

`name()` is `cjw_newsletter/1` (part of the schema hash). `isAvailable()`: `CjwNewsletterList` exists and at least
one list is public in the siteaccess (D2); otherwise the schema has nothing of the newsletter. `datatypes()` returns
nothing and `fieldMapping()` is not used (Out of scope). Root query `newsletterLists: [NewsletterList!]!`; mutations
`newsletterSubscribe`, `newsletterConfirm`, `newsletterUnsubscribe`. The resolvers stay thin and call
`CjwNewsletterSignup` (D4), which the HTML view uses too, so both channels run the same code.

The class names a kernel interface, so it can only be loaded on a kernel that has `expGraphQLMutationExtension`
(6.0.15 or later); the INI line is only read by a kernel that has the GraphQL API at all. A kernel with the API but
before 6.0.15 would fail to load the class. The package does not declare a kernel version in `composer.json` today;
the README and `doc/graphql.md` name the minimum: Exponential 6.0.15 or later, 7.0.0 included. A note is enough, no
check in code (decided by the owner). Alternative rejected: two classes (queries only / with mutations)
selected by the INI: the operator would have to know the kernel version; the window (API without mutation extensions)
is a handful of releases.

### D2 Public lists are named per siteaccess
`cjw_newsletter.ini [GraphQLSettings] PublicListList[]` names the content object ids of the lists the API offers in
the siteaccess (in the siteaccess's or the installation's override). Empty (the default) means the API offers none and
the extension is not available. A list is answered and accepted only when it is in the list, the caller may read its
content object (`canRead()`), the caller holds `newsletter/subscribe`, and a consent text applies to it (D6). A named
list without consent text is left out and logged once per request with `eZDebug::writeWarning()` (the spec's "names
the list and the missing setting"). Rejected: a flag in the list's content attribute: needs a datatype change, a
class update and the list editor of both admin designs for one boolean that is a deployment decision.

### D3 Own guard instead of `AnonymousMutations`
`CjwNewsletterGraphQLGuard::refusal( expGraphQLContext $ctx )` applies the rules of `expGraphQLMutations::refusal()`
except the anonymous one, in the same order and with the same codes and messages: `expGraphQLMutations::enabled()`
false → `DISABLED`; `httpMethod === 'GET'` → `BAD_USER_INPUT`; API key without `expGraphQLMutations::WRITE_SCOPE` →
`FORBIDDEN`; session without `formTokenChecked` → `FORBIDDEN`. Refusals are audited through `$ctx->audit()` as
`newsletter.graphql.mutation.failed` with the reason (never the address). Then the policy of the page the mutation
replaces is checked for `$ctx->user` (`newsletter/subscribe`, `newsletter/configure`, `newsletter/unsubscribe`, as
in `modules/newsletter/module.php`).

Why not `refusal()`: it refuses every anonymous caller unless `AnonymousMutations` is on, and that switch opens all
content mutations to the role Anonymous. A sign-up is not a change of content and should not need it. Why this is safe:
the newsletter mutations change no content, are bound to public lists (D2), limited (D5) and answer without leaking
(D4). Risk: the kernel adds a rule to `refusal()` and the guard does not follow. Countermeasure: a test runs both
functions over every combination of the context fields they read, with a signed-in user, and requires the same answer
(`cjwNewsletterGraphQLGuardTest`); it goes red when the kernel's rules change.

Follow-up offered upstream, not needed here: `expGraphQLMutations::refusal( $ctx, $allowAnonymous = false )`, so an
extension can state that a mutation is open to anonymous callers without copying the other rules.

### D4 One sign-up service for form and API, checks before lookup
`CjwNewsletterSignup` (`classes/signup/cjwnewslettersignup.php`) takes the input (address, list ids, output formats,
interests, salutation, names, consent version, channel `form` | `graphql`, the confirmation address of D8) and:

1. checks it completely: address valid (`eZMail::validate()`), at least one list, every list allowed for the
   channel (form: as today; API: D2), output formats among `getOutputFormatArray()`, interests among
   `CjwNewsletterInterests::forList()`, consent version current (D6), the feature areas' `subscribeValidate` (form
   only; it reads `eZHTTPTool`). Errors are returned as a list; nothing is looked up yet.
2. looks up the address. Signed-in caller with the own account address: as today (confirmed, no mail) → `SUBSCRIBED`.
   New address: `createSubscriptionByArray( …, STATUS_PENDING, true, 'subscribe' )` inside the consent context of D7,
   the feature areas' `subscribeInput` (form only), interests with `setForUser()`, opt-in mail → `ACCEPTED`.
   Known address, not blacklisted, not suppressed, not over its per-address limit (D5): information mail →
   `ACCEPTED`. Otherwise: nothing → `ACCEPTED`.
3. never changes a known person's subscriptions, profile or interests (the configure page does that).

The HTML view `subscribe.php` calls the service and keeps its templates: the warnings now come for a known address
too (spec "checks before it looks up"). The success page stays the same for all; `subscribe_success_not.tpl` is still
shown when the mail could not be sent, which is a server state, not a property of the address.

Remaining difference: a new address costs a few more queries and a mail render than a known one, so timing can still
differ. Not removed here; the per-client limit (D5) caps how many tries a caller gets.

### D5 Limits with the kernel's rate limiter
`cjw_newsletter.ini [GraphQLSettings]`: `SubscribeLimitPerClient=10`, `SubscribeLimitPerClientWindow=3600`,
`SubscribeLimitPerAddress=3`, `SubscribeLimitPerAddressWindow=86400`, `HashLimitPerClient=30`,
`HashLimitPerClientWindow=3600`; 0 switches one off. Counted with
`new expGraphQLRateLimiter( expGraphQLRateLimiter::directoryOf( eZSys::rootDir() ) )->hit( $identity, … )`, the
identities prefixed so they never meet the kernel's: `cjwnl-client:ip:<REMOTE_ADDR>` (anonymous),
`cjwnl-client:user:<id>` / `cjwnl-client:key:<id>`, `cjwnl-address:<sha256 of the lower-case address>` (the
address itself is never a file name). Over the client limit: `expGraphQLError` `RATE_LIMITED` with the seconds in
the message (the HTTP status stays the kernel's for resolver errors). Over the address limit: silent (D4). The form
counts the address limit too (mail bombing through the form), not the client limit (the form has its own form token
and no API key). The address counter is hit only when a mail would be sent, so input errors do not use it up.

### D6 Consent text and version in the settings
`cjw_newsletter.ini [ConsentSettings]`: `Version=` and `Text=` for the siteaccess, `ListVersion[<list object id>]=`
and `ListText[<list object id>]=` for one list. A text applies when `Version` and `Text` are both set (list values win
over the siteaccess's). The text is plain text; the form template shows it with `|wash`, the API answers it as is. A
siteaccess per language carries its own text (`settings/siteaccess/<sa>/cjw_newsletter.ini.append.php`).
Rejected: the text as content (an attribute of the list): a versioned text needs history, and content versions are
not a reliable consent record (they are edited, translated and purged); the consent log is the record (D7).
Rejected: the client sends the text: the server would record whatever a client claims was shown.

The API takes `consentVersion` and refuses another than the current with `BAD_USER_INPUT` naming the current one;
the form posts the version in a hidden field and refuses a stale one with a warning. A list query answers
`consent { version text }`, so a front end shows exactly the text it will name.

### D7 Recording: consent log row of the sign-up, columns on the subscription
- `CjwNewsletterMailPreferences` gets a scope for the sign-up's consent: `withSignupConsent( $wording, $callable )`
  sets the context that `subscriptionChanged()` uses for the `pending` row while the service creates the
  subscriptions; the context is `expConsentContext::fromRequest( 'signup', $wording )` with
  `$wording = <text> . ' [consent version ' . <version> . ', ' . <channel> . ']'`. Outside the scope (imports,
  admin, the confirm and unsubscribe rows) nothing changes: source `bridge` and the system texts.
- `cjwnl_subscription` gets `consent_version varchar(64) NOT NULL DEFAULT ''` and
  `consent_channel varchar(16) NOT NULL DEFAULT ''` (`form`, `graphql`; empty for everything else), in
  `sql/{mysql,postgresql,sqlite}/schema.sql` and in `update/database/{mysql,postgresql,sqlite}/5.0/
  dbupdate-4.3.4-to-5.0.0.sql` (release 5.0.0, decided by the owner).
  They are written for every subscription the sign-up creates, so the version is known also without the kernel's
  e-mail preferences. Shown in the subscription view of the administration (`newsletter/subscription_view`, both
  designs) as "Consent: <version> (<channel>)".
- No kernel change: `signup` is already in `expConsentContext::SOURCES`, and the consent log's `wording` column takes
  the text.

### D8 Confirmation link to the front end
`cjw_newsletter.ini [GraphQLSettings] ConfirmUrl=` (empty: the site's configure page), for example
`https://front.example.org/newsletter/confirm/{hash}`; `{hash}` is replaced with the person's hash. Only used for the
mails of an API sign-up: `sendSubcriptionMail()` gets an optional template variable `confirm_url`, and
`subscription_confirmation.tpl` / `subscription_information.tpl` use it instead of the built configure link when it is
set. A value that is not an `https:` URL with `{hash}` is ignored with a warning in the log. Settings are written by
administrators only, so no host list is needed.

### D9 Events through the kernel's `mutation` event
`CjwNewsletterGraphQLHooks::subscriptionStatusChanged( $subscription, $oldStatus, $bulk )`, listed in
`[ExtensionPointSettings] Handlers[]`: returns when `$bulk`, when `expGraphQLEventListener` does not exist, or when the
status did not change between "active" (confirmed, approved) and "removed" (removed by self or admin). Otherwise
`expGraphQLEventListener::mutation( 'newsletterSubscriptionConfirmed' | 'newsletterUnsubscribed',
array( 'contentId' => <list content object id> ) )`. The kernel completes it with the list's class and locations, so
webhooks filter it by `ClassList[]`/`SubtreeList[]` and a subscription delivers it only to users who may read the list.
The event carries no person data (the kernel's record has no field for it). Events come from every channel, because
the hook sits on `CjwNewsletterSubscription::store()`.

The event kind is `mutation` with a newsletter name, although the change may not come from a GraphQL mutation (a
click on the site's configure page). Rejected: a new event kind: `expGraphQLEvents::ALL` is closed and webhooks drop
other kinds, so it needs a kernel change. Offered upstream as a follow-up: an extension point for event kinds of
packages. A client listens with `contentEvents( events: [mutation] )` (the enum values are the lower-case kinds)
and reads `mutation`.

Follow-up (confirmed by the owner): with `add-graphql-package-event-kinds` the package registers
`newsletter.subscription.confirmed` / `newsletter.unsubscribed` (or the names that change fixes) and emits those when
the kernel offers the extension point; until then the `mutation` event as above. The mutation names stay.

The extension point exists since kernel commit 84faa1674c (archived as
`openspec/changes/archive/2026-11-30-add-graphql-package-event-kinds/`): the package's schema extension also
implements `expGraphQLEventExtension` and declares both kinds in `eventKinds()` (`object => true`, fields such as
`listId => 'int'`, never the address), and the hook calls `expGraphQLEventListener::packageEvent( $kind, array(
'listId' => ... ), <list content object id> )` when `method_exists( 'expGraphQLEventListener', 'packageEvent' )`,
else the `mutation` event above. Webhooks get the kinds only when `Events[]` names them or `newsletter.*`;
subscriptions ask for `newsletter_subscription_confirmed` / `newsletter_unsubscribed`.

### D10 Audit
Each newsletter mutation is audited with `$ctx->audit( 'event', 'newsletter.graphql.mutation', … )`: the mutation,
how the request was signed in, the list ids and the answer status; never the address, the names or the hash. Refusals
as `newsletter.graphql.mutation.failed` (D3). The newsletter's own log (`CjwNewsletterLog`) keeps its entries as for
the form.

### D11 Schema
```graphql
type NewsletterList { id: Int! name: String! description: String outputFormats: [NewsletterOutputFormat!]!
                      interests: [NewsletterInterest!]! consent: NewsletterConsent! }
type NewsletterOutputFormat { id: Int! name: String! }
type NewsletterInterest { id: Int! name: String! }
type NewsletterConsent { version: String! text: String! }
enum NewsletterSignupStatus { ACCEPTED SUBSCRIBED }
type NewsletterSignupPayload { status: NewsletterSignupStatus! }
type NewsletterConfirmPayload { status: String! listIds: [Int!]! }      # CONFIRMED
type NewsletterUnsubscribePayload { status: String! }                    # UNSUBSCRIBED
input NewsletterListChoice { listId: Int! outputFormatIds: [Int!] }
extend type Query { newsletterLists: [NewsletterList!]! }
extend type Mutation {
  newsletterSubscribe(email: String!, lists: [NewsletterListChoice!]!, consentVersion: String!,
                      interestIds: [Int!], salutation: Int, firstName: String, lastName: String): NewsletterSignupPayload!
  newsletterConfirm(hash: String!): NewsletterConfirmPayload!
  newsletterUnsubscribe(hash: String!): NewsletterUnsubscribePayload!
}
```
`name` is the list object's name, `description` its `short_description` attribute (class `cjw_newsletter_list`,
package `cjw_newsletter_classes`) as plain text, null when the class has no such attribute. `listIds` of a confirm
names only public lists of the siteaccess (a front end has no use for the others and should not learn them).

## Risks / Trade-offs

- **Guard drift (D3)**: guarded by the parity test; the follow-up in the kernel removes the copy.
- **Kernel version (D1)**: a kernel with the API but without mutation extensions fails on the class; documented.
- **Timing (D4)**: a known and a new address can still differ in response time; capped by the client limit.
- **Consent text in INI (D6)**: an administrator who edits the text without raising the version records a new text
  under an old version; the README says so, and the log row carries the text itself, so the record stays true.
- **Event name (D9)**: `mutation` for a change that was not a mutation; documented in `doc/graphql.md`.
- **Rate counters per server**: the counters live in `var/cache/graphql/rate/` of one installation; several web
  servers without a shared `var/` count separately (as the kernel's own limits do).
