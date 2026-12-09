# accountForms: die Benutzerseiten vom Sitzungsendpunkt

> Exponential React · Entwickler- und Betriebshandbuch · [Alle Seiten](README.md)

Die Anmeldeseite, das Profil und das Registrierungsformular hängen von der Sitzung des Besuchers ab: einer
Passkey-Challenge, die in die Sitzung ausgestellt wird, ihrem Formular-Token, dem Konto-Entwurf, den sie hält. Das
GraphQL-Feld `accountForms` (Erweiterung `expGraphQLAccountFormsExtension`, PR 484) gibt einem Design genau das, was
es braucht, um diese Seiten wie das PHP-Design zu zeichnen. Diese Seite beschreibt das Feld, wo es antwortet und wie
`react_media` es nutzt.

## Wo es antwortet

`accountForms` antwortet nur am **Sitzungsendpunkt** eines Siteaccess, `<Siteaccess-Präfix>/graphql/query`, und ist
überall sonst `null` (`/api/graphql`, Tokens, API-Schlüssel, öffentliche Schlüssel). Was es liefert, gehört zur
Sitzung der Anfrage, und dieser Endpunkt antwortet mit `Cache-Control: private, no-store`.

Registriert ist es in `settings/graphql.ini`:

```ini
# What the user pages of a design drawn from the API need (sign-in, profile), on the session end point only.
SchemaExtensionList[]=expGraphQLAccountFormsExtension
```

Für die Anmeldeseite braucht die Rolle Anonymous die Richtlinie `graphql/query` im Siteaccess, denn ein Besucher,
der nicht angemeldet ist, ruft den Sitzungsendpunkt auf.

## Die Felder

| Typ | Feld | Bedeutung |
|---|---|---|
| `AccountForms` | `login: AccountLoginForm!` | das Anmeldeformular, wie ein Besucher es zuerst sieht |
| | `profile: AccountProfile` | das Profil (`user/edit`) des angemeldeten Benutzers; null für einen anonymen |
| | `register: AccountRegisterForm` | das Registrierungsformular dieser Sitzung; null, wenn die View es nicht zeichnen würde |
| `AccountLoginForm` | `passkeyOptions` | JSON für den Passkey-Dialog des Browsers: jedes Mal eine **neue** Challenge in die Sitzung; null ohne Passkeys |
| | `rememberMe`, `canRegister`, `socialLogin` | „Remember me“ angeboten, „Sign Up“ gezeigt, Anmeldung über soziale Konten angeboten |
| `AccountProfile` | `id`, `login`, `email`, `name` | das Konto |
| | `formToken`, `formTokenField` | das Formular-Token der Sitzung und der Name seines Feldes (`ezxform_token`) |
| | `redirectIfDiscarded` | wohin „Cancel“ im Profil zurückführt |
| | `access(module, function)` | ob der Benutzer die Richtlinie hat (mit oder ohne Einschränkungen), z. B. `access(module: "expwt", function: "use")` für die Redaktionsleiste der Erweiterung expwt; nur die eigenen Rechte |
| | `menu: AccountMenu`, `links: AccountLinks` | das Benutzermenü im Kopf, die Kontoseiten, auf die das Profil verweist |
| `AccountRegisterForm` | `attributes` | `{ id classAttributeId identifier name dataType classIdentifier }` des Konto-Entwurfs |
| | `errorMessage`, `mailCategories`, `requireConfirmEmail`, `socialLogin` | der Fehler der View, optionale E-Mail-Kategorien, `[UserSettings] RequireConfirmEmail` |

## Die Abfragen von react_media

`sessionFormsQuery()` in `ssr/src/data.ts`:

```graphql
query ReactMediaLoginForm { accountForms { login { passkeyOptions rememberMe canRegister socialLogin } } }
query ReactMediaProfile { accountForms { profile { ... } } }
query ReactMediaRegisterForm { accountForms { register { attributes { id classAttributeId identifier name dataType classIdentifier }
  errorMessage mailCategories { identifier name description doubleOptIn } requireConfirmEmail socialLogin } } }
```

Warenkorb und Wunschliste nutzen denselben Endpunkt mit `commerceBasketGet` und `commerceWishlistGet`, dazu
`accountForms { profile { ... } }` für Kopfbereich und Formular-Token eines angemeldeten Besuchers.

## Gesendet als der Besucher

`loadSessionForms()` sendet die Abfrage per POST an `${siteUrl}${prefix}/graphql/query`, **mit dem eigenen
`Cookie`-Header des Besuchers**, mit `redirect: 'manual'` und dem API-Timeout sowie der Eigenanfrage-Signatur
`X-Exp-Self`, wenn der Schlüssel des Request Shields vorhanden ist. So bleibt die Kernel-Sitzung die einzige Wahrheit:

- die Passkey-Challenge wird in die Sitzung des Besuchers ausgestellt, und die `Set-Cookie`-Header des Kernels gehen
  an den Browser weiter (`res.headers.getSetCookie()`);
- das Formular-Token ist das der Sitzung und steht in jedem POST-Formular und im Kopf
  (`<meta name="csrf-token">`), dort, wo ezformtoken es auf der PHP-Seite schreibt;
- die Antwort wird nie gecacht: Die Seite trägt `Cache-Control: private, no-store`, `X-Exp-SSR-Cache: BYPASS`.

Eine Ablehnung, ein Fehler oder eine Antwort ohne `accountForms` überlässt die Seite PHP (`no accountForms`).

## Welcher Besucher welche Seite erhält

| Seite | Von React gezeichnet für | Von PHP für |
|---|---|---|
| `user/login` | einen Besucher, der nicht angemeldet ist | einen angemeldeten Besucher |
| `user/edit` | einen angemeldeten Besucher | alle anderen (PHP leitet zur Anmeldeseite) |
| `user/register` | einen nicht angemeldeten Besucher mit dem Sitzungscookie des Kernels | einen ersten Besuch ohne das Cookie (die Cookie-Prüfung des Kernels) |

Die Formulare senden an die Views des Kernels (`user/login`, `user/edit`, `user/register`), die alles wie bisher
prüfen. Ein zweiter Anmeldeschritt (Zwei-Faktor) und jede Antwort nach einem Absenden bleiben auf PHP-Seiten.

## Ausprobieren

```bash
curl -s -c jar -b jar https://www.example.com/react/graphql/query -H 'Content-Type: application/json' \
  -d '{"query":"{ accountForms { login { rememberMe canRegister socialLogin } } }"}'
```

## Siehe auch

- [Der Sitzungsendpunkt](graphql-sitzungsendpunkt.md)
- [Für eine Sitzung gezeichnete Seiten](sitzungsseiten.md)
- [Formulare senden an den Kernel](formulare-an-den-kernel.md)
- [Konten (Kernel-Referenz)](../konten.md)
- [Authentifizierung](../authentifizierung.md)
