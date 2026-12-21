# Seiten für eine Sitzung: Anmeldung, Profil, Registrierung, Warenkorb, Merkliste

> Exponential React · Entwickler- und Betriebshandbuch · [Alle Seiten](README.md)

Manche Seiten hängen von der eigenen Sitzung des Besuchers ab: von einer Passkey-Challenge, die in sie ausgestellt
wird, von ihrem Formular-Token, ihrem Entwurfskonto, ihrem Warenkorb. `react_media` stellt sie bei jeder Anfrage aus
dem Sitzungsendpunkt des Kernels dar, gelesen **mit dem eigenen Cookie des Besuchers**, und speichert sie nie. Die
Kernel-Sitzung bleibt die einzige Wahrheit; jedes Formular sendet weiterhin an den Kernel.

## Welche Seiten und wann

`SESSION_KINDS` in `ssr/src/lib.ts` ist `['login', 'profile', 'register', 'basket', 'wishlist']`. `renderSession()`
in `ssr/src/server.ts` entscheidet zuerst, wer die Seite darstellt:

| Seite | React stellt sie dar für | PHP antwortet (Grund) |
|---|---|---|
| `user/login` | einen nicht angemeldeten Besucher | angemeldet (`signed in`) |
| `user/edit` | einen angemeldeten Besucher | nicht angemeldet (`not signed in`); PHP leitet zur Anmeldung |
| `user/register` | einen Besucher mit dem Sitzungs-Cookie des Kernels, nicht angemeldet | angemeldet; noch kein Sitzungs-Cookie (`no session yet`): die Cookie-Prüfung von PHP leitet zu `user/register/2` |
| `shop/basket`, `shop/cart` | einen Besucher mit Sitzungs-Cookie (ohne: der leere Warenkorb von media, zwischengespeichert wie jede Seite) | ein angemeldeter Besucher ohne Kontodaten (`no account`) |
| `shop/wishlist` | einen angemeldeten Besucher | nicht angemeldet |

„Angemeldet“ ist das Cookie `is_logged_in=true` des Kernels (`isSignedIn()`); „eine Sitzung“ ist jedes Cookie
`eZSESSID...`.

## Die Sitzung lesen

`loadSessionForms()` sendet eine Abfrage an `<siteurl><prefix>/graphql/query`, mit dem `Cookie` des Besuchers und der
eigenen Anfragesignatur des Dienstes `X-Exp-Self`:

| Art | Abfrage (aus `sessionFormsQuery()`) |
|---|---|
| `login` | `accountForms { login { passkeyOptions rememberMe canRegister socialLogin } }` |
| `register` | `accountForms { register { attributes { ... } errorMessage mailCategories { ... } requireConfirmEmail socialLogin } }` |
| `profile` | `accountForms { profile { id login email name ... formToken formTokenField menu { ... } links { ... } } }` |
| `basket` | `commerceBasketGet { ... }`, dazu die Kopfdaten des Benutzers, wenn angemeldet |
| `wishlist` | `commerceWishlistGet { ... }` und die Kopfdaten des Benutzers |

Jeder Status außer 200, eine Antwort mit Fehlern oder ohne `accountForms` wirft `NotMine`, und PHP stellt die Seite
dar.

## Die Antwort

```text
HTTP/1.1 200 OK
X-Exp-Render: react-ssr
X-Exp-SSR-Cache: BYPASS
Cache-Control: private, no-store
Set-Cookie: <the kernel's own, when it started a session for the passkey challenge>
```

Das `Set-Cookie` des Kernels wird weitergegeben, damit sich der Browser mit dem Passkey gegen dieselbe Sitzung
anmeldet, die die Challenge hält. Nichts von diesen Seiten kommt in den Seitencache oder den API-Antwortcache.

## Das Formular-Token

Auf den Seiten eines angemeldeten Benutzers (Profil, Warenkorb, Merkliste) wird das Token der Sitzung (`formToken`,
Feldname `formTokenField`, standardmäßig `ezxform_token`) in jedes POST-Formular und in den Kopfbereich geschrieben,
genau dort, wo ezformtoken es in die PHP-Seite schreibt. Eine zwischengespeicherte Seite trägt nie ein Token: Diese
Seiten werden nie zwischengespeichert.

## Was weiterhin der Kernel tut

- Jedes Formular sendet mit den Feldnamen von media an die View des Kernels (`user/login`, `user/edit`,
  `user/register`, die Aktionen des Shops), und der Kernel prüft alles wie bisher.
- Ein zweiter Anmeldeschritt (Zwei-Faktor) und jede Antwort nach einem Absenden sind PHP-Seiten.
- Buttons für die Anmeldung über soziale Netzwerke werden nicht dargestellt; sind `[SocialLogin]`-Anbieter
  eingeschaltet, vergleichen Sie die Seite, bevor Sie `user/login` einschalten.

## Voraussetzungen

- Exponential mit den GraphQL-Kontoformularen (`SchemaExtensionList[]=expGraphQLAccountFormsExtension` in
  `graphql.ini`) und, für den Warenkorb, dem Bereich commerce.
- Für die Anmeldeseite die Richtlinie `graphql/query` für die Rolle Anonymous im Siteaccess.
- Der Request Shield lässt die signierten Aufrufe des Dienstes durch; die Regel, die die eigenen Aufrufe des Browsers
  brauchen, steht unter [Inline-Bearbeitung](inline-bearbeitung.md).

## Eine Sitzungsseite testen

Vergleichen Sie jede Seite in jedem Zustand, den sie hat: anonym ohne Cookie, anonym mit Sitzung, angemeldet. Für die
angemeldeten Läufe wird ein Wegwerf-Testbenutzer angelegt und danach entfernt; nutzen Sie nie einen gemeinsamen
Administrator.

## Siehe auch

- [Modulseiten und Knotenansichten](modulseiten.md)
- [Formulare senden an den Kernel](formulare-an-den-kernel.md)
- [Konten (Kernel-API)](../konten.md)
- [Das Paritäts-Gate](paritaets-gate.md)
