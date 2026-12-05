# E-mail preferences and consent

**What this is.** The feature set `mailpreferences` ([Feature sets](feature-sets.md)) puts a person's e-mail
preferences and consent on the contract, so a front end draws its own preference page and handles the links in mails
(`kernel/classes/mailpreferences/`, the module `mailpreferences`).

| Operation | REST (below `/api/content/v1/mailpreferences`) | GraphQL | What |
|---|---|---|---|
| `mailpreferences.get` | `GET /preferences[?token=]` | `mailpreferencesGet` | the address (masked), the master switch, suppression, and each category: `state` (`on`, `off`, `pending`), `frequency`, `frequencies`, `essential`, `doubleOptIn` |
| `mailpreferences.set` | `POST /preferences` | `mailpreferencesSet` | `{token?, master?, categories: {id: true/false}, frequencies: {id: "weekly"}}`; answers the preferences and `changes` (`on`, `off`, `pending_confirmation`) |
| `mailpreferences.unsubscribeAll` | `POST /unsubscribe` | `mailpreferencesUnsubscribeAll` | no optional mail any more: master off, the address on the suppression list |
| `mailpreferences.requestLink` | `POST /link` | `mailpreferencesRequestLink` | `{email}`: "send me a link"; the answer is the same for every address |

**Who.** The person is the signed-in user, or whoever holds the token of a link from a mail (the last part of a
`mailpreferences/manage/...` or `.../unsubscribe/...` address). Without either: 401; a token that is not valid or
expired: 401 `link_invalid`. The operations are public and need only the key scope `read`: they change nothing but
the person's own preferences, and a front end with a public read key serves its visitors' links.

**Same rules as the preference page.** Every change goes through `expMailPreferences`: a category with double opt-in
becomes `pending` and its confirmation mail goes out; essential categories are always on (switching one off answers
422 with the field, the other changes are stored); each change is in the consent log with the source `page` (signed
in) or `link` (token) and the wording "Exponential API".

```bash
curl -s -X POST https://www.example.com/api/content/v1/mailpreferences/preferences -H "Authorization: Bearer $KEY" \
  -H 'Content-Type: application/json' -d '{"categories":{"newsletter":true},"frequencies":{"content":"weekly"}}'
# {"email":"a***@example.com",...,"changes":{"newsletter":"pending_confirmation"}}
```

**Off by default.** Switch it on per siteaccess:

```ini
[ApiOperationSettings]
EnabledSetList[]=mailpreferences
```

Tests: `tests/tests/kernel/classes/api/expApiMailPreferenceOperationsTest.php` (no database).
