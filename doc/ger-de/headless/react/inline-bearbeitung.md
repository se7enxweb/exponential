# Inline-Bearbeitung für angemeldete Redakteure

> Exponential React · Entwickler- und Betriebshandbuch · [Alle Seiten](README.md)

Auf einer Seite, die React darstellt, kann ein angemeldeter Redakteur Titel und Einleitung der Seite direkt ändern. Die
Änderungen sind Entwürfe, geschrieben mit der eigenen Sitzung des Redakteurs über die GraphQL-API, und werden erst mit
dem Button „Publish“ des Overlays veröffentlicht; die Workflows des Inhalts laufen also wie bei jeder Veröffentlichung.
Besucher laden den Editor nie herunter.

## Wer den Editor bekommt

`ssr/src/client.tsx` lädt den Editor als eigenen Chunk, nur auf einer Inhaltsseite und nur mit dem
Angemeldet-Cookie des Kernels:

```ts
if (!page.module && /(?:^|;\s*)is_logged_in=true/.test(document.cookie)) {
  import('./edit/index.js').then((m) => m.startEditing(page)).catch((e: unknown) => console.warn('react_media: editing', e));
}
```

Die Seite selbst ist dieselbe öffentliche Seite, die jeder Besucher bekommt (für einen Besucher mit Sitzung als
`private, no-store` gekennzeichnet).

## Wie startEditing() arbeitet

`ssr/src/edit/index.ts`:

1. **Das Formular-Token.** Es ruft dieselbe Adresse mit `X-Exp-SSR: off` und den Cookies des Redakteurs ab und liest
   das Token der Sitzung aus `<meta name="csrf-token">` der PHP-Seite. In der React-Seite wird kein Schlüssel
   gespeichert.
2. **Der Client.** `createClient()` aus `@exponentialcms/client`, der jede Anfrage an
   `<origin><prefix>/graphql/query` sendet, mit `credentials: 'include'` und `X-CSRF-Token: <token>`.
3. **Wer bin ich.** `{ currentUser { anonymous } }`; eine anonyme Antwort beendet den Vorgang.
4. **Was bearbeitbar ist.** Der Titel (`.full-page-title .exp_string-field`, Feld `title`, roh) und die Einleitung
   (`.full-page-intro .exp_richtext-field` oder die des Themenkopfs, Feld `full_intro`, Text) bekommen
   `data-exp-content`, `data-exp-field`, `data-exp-inline` und `data-exp-format`.
5. **Das Overlay.** `createEditSession({ writer: createWriter(client), reader: client })` aus
   `@exponentialcms/layouts/edit` mit `@exponentialcms/write` und das Element `<exp-live-edit>` mit „Publish“ und
   „Discard“; die Seite bekommt die Klasse `exp-react-editing`.

## Was der Kernel prüft

- Der Sitzungsendpunkt antwortet nur einer angemeldeten Sitzung mit der Richtlinie `graphql/query`.
- Eine Mutation braucht das Formular-Token der Sitzung (`X-CSRF-Token`).
- Inhalts-Policies gelten wie in der Administration: Ein Redakteur ohne `content/edit` auf dem Knoten bekommt einen
  Fehler.
- Die Veröffentlichung durchläuft die Workflows des Inhalts.

## Der Request Shield

Der Editor sendet aus dem Browser an `<prefix>/graphql/query`. Eine Site mit Request Shield muss diesen Pfad für
`POST` erlauben, sonst weist der Shield ihn zurück (`405`, Regel `EXP-POST`), bevor der Kernel ihn sieht. Eine Regel
für einen Siteaccess mit dem Präfix `/react`, in der Regeldatei des Shields, mit einer Erwartung, die sie prüft:

```text
# Inline editing on react_media: the editor of a signed-in user posts to the session end point of GraphQL.
# The kernel answers it only for a signed-in session with graphql/query and runs a mutation only with the form token.
[SITE-REACT-EDIT] allow POST /react/graphql/query   # react_media inline editing: signed-in sessions only
expect POST /react/graphql/query header Origin:https://www.example.com with pass   answered
```

Nach der Regel erreicht ein anonymes `POST` den Kernel, der mit `403` antwortet; eine angemeldete Sitzung funktioniert.
Die Regel ist eine Sicherheitsentscheidung: Schreiben Sie sie nur für das Präfix, das sie braucht.

## Testen

1. Legen Sie für den Test ein Wegwerf-Redakteurskonto an; nutzen Sie nie einen gemeinsamen Administrator.
2. Melden Sie sich im React-Siteaccess an, öffnen Sie eine Vollansicht und prüfen Sie, dass das Overlay erscheint und
   der Titel bearbeitbar wird.
3. Ändern Sie den Titel; prüfen Sie, dass eine neue Entwurfsversion des Testbenutzers existiert.
4. Verwerfen oder entfernen Sie den Entwurf und entfernen Sie danach den Testbenutzer.

## Siehe auch

- [Interaktive Teile nach der Hydration](interaktive-teile.md)
- [Seiten für eine Sitzung](sitzungsseiten.md)
- [Der Request Shield (Kernel-Anleitung)](../../anleitungen/request-shield.md)
- [Versionen und Redaktionsarbeit (Kernel-API)](../versionen-und-redaktion.md)
