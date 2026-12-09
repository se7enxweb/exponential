# Formulare senden an den Kernel

> Exponential React · Entwickler- und Betriebshandbuch · [Alle Seiten](README.md)

In `react_media` ist ein Formular schlichtes HTML, das an den Kernel von Exponential sendet, genau wie die Formulare
von media. Der SSR-Dienst beantwortet nur `GET` und `HEAD`; ein `POST` geht immer an PHP
(`X-Exp-SSR-Reason: method`), wo der Kernel das Formular prüft, seine Workflows ausführt und mit der Seite von media
antwortet. So bekommt jedes Formular die Validierung, die Meldungen, die Formular-Tokens und die Rechteprüfung des
Kernels und funktioniert ohne JavaScript.

## Die Formulare, die React darstellt

| Formular | Komponente | Sendet an | Felder (Namen von media) |
|---|---|---|---|
| Site-Suche im Kopf | `SearchBox` in `pagelayout/Header.tsx` | `<prefix>/content/search` | `SearchText` |
| Passwort vergessen | `module/ForgotPassword.tsx` | `<prefix>/user/forgotpassword` | `UserEmail`, `GenerateButton` |
| Anmeldung | `module/Login.tsx` | `<prefix>/user/login` | `Login`, `Password`, `Cookie` (angemeldet bleiben) |
| Profil | `module/Profile.tsx` | `<prefix>/user/edit` | die von media, mit dem Formular-Token der Sitzung |
| Registrierung | `module/Register.tsx` | `<prefix>/user/register` | die Attribute des Entwurfskontos |
| Warenkorb, Merkliste | `module/Basket.tsx`, `module/Wishlist.tsx` | die Aktionen des Shops | die von media, mit Token, wenn angemeldet |
| Kontaktformular | `content/ContactForm.tsx` | `content/action` des Kernels | `ContentObjectAttribute_*_<id>`, `ActionCollectInformation` |
| Filterleiste der Suche | `module/Search.tsx` | `<prefix>/content/search` | die von media |

Das Formular „Passwort vergessen“, wie React es schreibt:

```tsx
<form method="post" name="forgotpassword" action={aliasHref(page.prefix, 'user/forgotpassword')} className="embed-form">
  <input id="forgotpassword-email" className="form-control" type="email" name="UserEmail" autoComplete="email" required />
  <input className="btn btn-primary" type="submit" name="GenerateButton" value="Send me a link" />
</form>
```

## Die Regeln

1. **Action, Methode, Feld- und Button-Namen von media.** Sie sind der Vertrag mit den Views des Kernels; ein
   umbenanntes Feld wird stillschweigend ignoriert.
2. **Vor dem Absenden nur native Validierung** (`type="email"`, `required`). Der Kernel prüft erneut, und seine
   Antwort ist die PHP-Seite.
3. **Kein Formular-Token in einer zwischengespeicherten Seite.** Seiten werden zwischen Besuchern geteilt. Ein Token
   erscheint nur auf Seiten, die für eine Sitzung dargestellt werden ([Seiten für eine Sitzung](sitzungsseiten.md)).
   Das Suchformular im Kopf schreibt das Token nur, wenn `page.account` eines trägt.
4. **Besucher mit Sitzung bekommen Modulformulare von PHP** (`session form`), außer die Seite wird für eine Sitzung
   dargestellt.
5. **Das Formular funktioniert ohne JavaScript.** Erweiterungen wie das Absenden des Kontaktformulars per `fetch()`
   kommen nach der Hydration hinzu und fallen auf ein normales Absenden zurück.

## Absenden per Skript: nur, wo media es tut

Das Embed-Formularskript von media sendet manche Formulare per `fetch()` und zeigt die Antwort an Ort und Stelle.
`ContactForm.tsx` tut dasselbe: `fetch(target.action, { method: 'POST', body: new FormData(target) })`.
`embedAnswer()` in `lib.ts` liest die Antwort:

| Antwort | Bedeutung | Was die Seite tut |
|---|---|---|
| `429` mit einem Header `X-RS`, der eine Challenge nennt | der Request Shield will seine Browserprüfung | ein normales Absenden (`HTMLFormElement.prototype.submit`), das die Prüfung besteht |
| nicht OK | ein Fehler | „Something went wrong“, wie media es zeigt |
| ein ganzes HTML-Dokument | der Kernel hat mit einer Seite geantwortet | der Browser öffnet `response.url` |
| ein Fragment | die Antwort der Informationssammlung | wird an Ort und Stelle gezeigt |

Senden Sie nie per Skript an eine View des Kernels, die media nicht so anspricht: Die Views antworten mit HTML-Seiten,
nicht mit JSON. Für Schreibvorgänge aus JavaScript nutzen Sie die GraphQL-Mutationen über `@exponentialcms/write`, wie
es die Inline-Bearbeitung tut.

## Ein Formular ergänzen

1. Wählen Sie ein Formular, das nichts aus der Sitzung braucht oder dessen Sitzungsdaten der Sitzungsendpunkt liefert.
2. Übernehmen Sie das Markup des Templates von media in eine Komponente.
3. Ergänzen Sie seine Seite in `MODULE_PAGES` ([Modulseiten](modulseiten.md)) und schalten Sie sie in
   `enabledModules` ein.
4. Vergleichen Sie die Seite, senden Sie sie dann auf beiden Seiten ab und vergleichen Sie die Antworten: Es muss
   dieselbe PHP-Seite sein.

## Siehe auch

- [Kontaktformulare](kontaktformulare.md)
- [Seiten für eine Sitzung](sitzungsseiten.md)
- [Die Suchseite in React](suchseite.md)
- [Formulare (Kernel-API)](../formulare.md)
