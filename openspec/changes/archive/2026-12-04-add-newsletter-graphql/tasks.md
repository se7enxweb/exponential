# Tasks

All code in `extension/cjw_newsletter` (package `se7enxweb/cjw_newsletter`). Unit tests in
`extension/cjw_newsletter/tests/` (no database), live tests in `tests/tests/extension/cjw_newsletter/` (suite
`cjw_newsletter`, throwaway data as in `cjwNewsletterTestCase`). Each group updates `README.md` of the extension and,
from group 3 on, the new `doc/graphql.md`.

## 1. Consent settings and recording (D6, D7)

- [x] 1.1 `[ConsentSettings]` in `settings/cjw_newsletter.ini` and `CjwNewsletterConsent` (`classes/signup/`): the text
      and version that apply to a list in the current siteaccess (list values win), null when none applies
- [x] 1.2 Columns `consent_version`, `consent_channel` on `cjwnl_subscription`: `sql/{mysql,postgresql,sqlite}/schema.sql`,
      `update/database/{mysql,postgresql,sqlite}/5.0/dbupdate-4.3.4-to-5.0.0.sql`, the persistent definition of
      `CjwNewsletterSubscription`; `cjwNewsletterSchemaTest` covers them
- [x] 1.3 `CjwNewsletterMailPreferences::withSignupConsent()`: the `pending` row of a sign-up with source `signup` and
      the wording with version and channel; outside the scope unchanged
- [x] 1.4 Consent version and channel in the subscription view of the administration (standard and admin4 designs)
- [x] 1.5 README: consent settings, what is recorded where, "raise the version when you change the text";
      the upgrade note: the update script runs once before the new release is used (as for 4.3.4)

## 2. One sign-up service, used by the HTML form (D4, D5 address limit, D6 form)

- [x] 2.1 `CjwNewsletterSignup`: checks first, then lookup; new / own account / known / blocked paths; answers
      `ACCEPTED` / `SUBSCRIBED` or a list of errors; never changes a known person
- [x] 2.2 Address limit with `expGraphQLRateLimiter` (`cjwnl-address:<sha256>`), counted only when a mail would go out;
      when the kernel class is missing (kernel without GraphQL) no limit applies and the README says so
- [x] 2.3 `subscribe.php` calls the service; `subscribe.tpl` shows the consent text with a required box and posts the
      version; warnings for a missing tick and a stale version
- [x] 2.4 Live tests: known address gets the same warnings; known address gets the information mail and no change;
      blacklisted gets no mail; consent row and columns written; stale version refused; nothing configured = as before
- [x] 2.5 README: the form's consent box, the address limit

## 3. GraphQL: lists and subscribe (D1, D2, D3, D5 client limit, D8, D10, D11)

- [x] 3.1 `settings/graphql.ini.append.php` and `CjwNewsletterGraphQLExtension` with `newsletterLists`;
      `[GraphQLSettings] PublicListList[]`; `isAvailable()`
- [x] 3.2 `CjwNewsletterGraphQLGuard::refusal()` and the parity test against `expGraphQLMutations::refusal()`
- [x] 3.3 `newsletterSubscribe` through `CjwNewsletterSignup` (channel `graphql`), client limit, audit
- [x] 3.4 `ConfirmUrl` and the `confirm_url` variable of the two mail templates
- [x] 3.5 Tests: schema has the fields only with public lists; anonymous subscribe works with `AnonymousMutations`
      off while `createContent` stays refused; GET, mutations off, key without write scope, session without token;
      list not public, interest / output format not offered, stale version; client limit `RATE_LIMITED`; same answer
      for new, known, blacklisted, over limit; opt-in link with and without `ConfirmUrl`
- [x] 3.6 `doc/graphql.md` (new): settings, schema, examples with curl and a fetch from a front end, limits, what is
      recorded; README section linking it; minimum kernel version

## 4. GraphQL: confirm and unsubscribe (D1, D3, D5 hash limit)

- [x] 4.1 `newsletterConfirm` (user hash, `confirmAll()`, public list ids in the answer) and `newsletterUnsubscribe`
      (subscription hash, idempotent); `NOT_FOUND` for unknown, blacklisted, removed
- [x] 4.2 Hash limit per client
- [x] 4.3 Tests: confirm two pending lists; unsubscribe twice; unknown hash; blacklisted person; consent log rows
      `on` / `off` as the pages write them
- [x] 4.4 `doc/graphql.md`: confirm and unsubscribe pages of a front end

## 5. Events (D9)

- [x] 5.1 `CjwNewsletterGraphQLHooks::subscriptionStatusChanged()` in `[ExtensionPointSettings] Handlers[]`
- [x] 5.2 Tests: confirmed through the configure page and through the API → one journal event with the list's object
      id and no address; removed → `newsletterUnsubscribed`; import (bulk) → none; status change inside "active" → none
- [x] 5.3 `doc/graphql.md`: listening with a webhook (`Events[]=mutation`, `ClassList[]=cjw_newsletter_list`) and with
      `contentEvents( events: [mutation] )`

## 6. Release notes and checks

- [x] 6.1 CHANGELOG entry; translations of the new form and admin strings (`cjw_newsletter/subscribe`,
      `cjw_newsletter/subscription_view`) in the package's own translation files
- [x] 6.2 `php -l` over every new or changed PHP file, the `cjw_newsletter` suite, the unit tests,
      `openspec validate add-newsletter-graphql --strict`
- [x] 6.3 `verify.md`
