# Proposal

Redmine: to be created. Until then this change has no ticket number; the link will be
`https://pm.team.in-mv.com/issues/<n>` once the ticket exists.

Meant for upstream (se7enxweb). The code lands in the package `se7enxweb/cjw_newsletter` (`extension/cjw_newsletter`
in this tree, carried to the package clone as the same diff); this change is the plan. Written for any Exponential
installation. No kernel change (design D3, D9).

## Why

The kernel's GraphQL API (`/api/graphql`) lets a headless front end (Next.js, Nuxt, Astro, an app) read and change
content, and it can be extended by packages through schema extensions. The newsletter is not part of it: its lists,
datatypes and subscription flows appear in the schema at most as plain strings. A headless front end that wants a
newsletter sign-up today has to post to the HTML form of the site, scrape its answer, and link its readers to pages of
the site for the confirmation and the unsubscribe.

Two things make a plain "subscribe" call dangerous if it is added naively:

- **It is anonymous by nature.** The kernel refuses anonymous mutations unless `AnonymousMutations` is switched on for
  the whole API, which would open every content mutation to the role Anonymous. A sign-up must not need that.
- **It can be abused**: to send opt-in mail to strangers (mail bombing), and to find out whether an address is
  already known. The HTML form shows the same page for a known and a new address, but it checks the other fields
  (list chosen, address valid, the fields of the feature areas) only for a new address: a known address with no list
  chosen gets the success page, a new one gets a warning. That difference is enough to tell them apart.

And one thing is missing on both channels: **the record of what a person agreed to.** The sign-up writes a row into the
kernel's consent log, but with a fixed system text ("subscribed, waiting for the confirmation"), not the consent
wording the person saw, and with no version of it. A site that changes its consent text cannot show later which
text a subscriber accepted.

## What Changes

- **Lists on the API**: a query of the lists a site offers publicly: name, description, the output formats and the
  interests a subscriber may pick, and the current consent text with its version. A list is public only when an
  administrator names it; nothing else of the newsletter is in the schema.
- **Subscribe**: a mutation that takes an address, one or more public lists, optional output format, interests and
  name fields, and the consent version the front end showed. It creates pending subscriptions and sends the opt-in
  mail; double opt-in is mandatory, also for signed-in callers whose address is not their own.
- **Confirm and unsubscribe**: mutations that take the secret hash of the existing confirmation and unsubscribe
  links and do what those pages do, so a headless front end can serve both pages itself. The opt-in mail of a sign-up
  that came through the API can link to the front end instead of the site (a configured address with the hash in it).
- **Anonymous without opening the API**: the newsletter mutations work for anonymous callers without
  `AnonymousMutations`, and only on public lists; every other rule of the kernel's mutations (switched off, GET, API
  key scope, session form token) applies unchanged.
- **No address enumeration**: subscribe gives the same answer whether the address is new, pending, subscribed,
  blacklisted or over its limit. A known address gets the existing information mail with its configure link instead
  of a new subscription, as the form already does; the HTML form checks its fields before it looks the address up,
  so a known and a new address get the same warnings.
- **Rate limits** on top of the kernel's: per client and per address, so neither one caller nor many callers can
  flood one mailbox.
- **Consent with wording and version**, on the API and on the HTML form alike: a site configures the consent text
  and its version (per siteaccess, optionally per list); the form shows it, the API returns it; the sign-up records
  the exact text and version in the consent log and the version on each subscription. A sign-up that names an older
  version is refused, so a front end that cached an old text cannot record consent to a text nobody showed.
- **Events**: a subscription that becomes confirmed or is unsubscribed, through any channel, is an event of the
  kernel's GraphQL event journal, so the existing webhooks and GraphQL subscriptions carry it. The event names the
  list, never the person.

## Capabilities

### New Capabilities
- `newsletter/graphql-api`: the newsletter's part of the GraphQL schema: public lists, subscribe, confirm,
  unsubscribe, their access rules, limits and answers, and the subscription events on webhooks and subscriptions.
- `newsletter/signup-consent`: the consent text and version a sign-up shows and records, on the HTML form and on the
  API, and the same checks for known and unknown addresses on the form.

### Modified Capabilities
- none.

## Impact

- Newsletter `extension/cjw_newsletter`: a schema extension class, a guard class, a hooks class for the events,
  `settings/graphql.ini.append.php` (new), `settings/cjw_newsletter.ini` (new sections), the subscribe view and its
  templates (consent text, checks first), the mail-preferences bridge (consent context of a sign-up), two new columns
  of `cjwnl_subscription` with update scripts for MySQL, PostgreSQL and SQLite, tests, README, `doc/graphql.md` (new),
  CHANGELOG.
- Kernel: none. The extension uses the kernel's published extension points (`expGraphQLSchemaExtension`,
  `expGraphQLMutationExtension`, `expGraphQLRateLimiter`, `expGraphQLEventListener::mutation()`, `expConsentLog`)
  as they are. Two kernel improvements that would make this cleaner are listed as follow-ups (design D3, D9), not
  needed for this change.
- Requires a kernel with mutation extensions (Exponential 6.0.15 or later, 7.0.0 included; named in the README, not checked in code) for the API part; the consent part works
  with any kernel that has the e-mail preferences, and the form part with any kernel.

## Out of scope

- Sending editions through `expqueue`: separate change (proposed `add-newsletter-queue-sending`).
- Changing a subscriber's profile, interests or lists through the API (the configure page): later change; the hash
  of the configure link would be its key.
- Reading subscribers, subscriptions or statistics through the API, and personal data in events or webhook payloads.
- A GraphQL type for the newsletter datatypes inside content (`cjwnewsletterlist`, `cjwnewsletteredition`): they stay
  strings; reading editions as content is not needed for sign-up.
- SMS sign-up through the API (the SMS area has its own confirmation by code).
- Dedicated kernel event kinds for the newsletter and a kernel switch to allow named anonymous mutations (follow-ups,
  design D3 and D9).
