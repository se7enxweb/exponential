# Der Request Shield und der SSR-Dienst

> Exponential React · Entwickler- und Betriebshandbuch · [Alle Seiten](README.md)

Eine Installation mit der Erweiterung `exp_request_shield` prüft jede Anfrage vor dem Kernel: Methoden je Pfad,
Kontingente je Besucher, eine JavaScript-Browserprüfung für neue oder schnelle Clients und die Herkunft von
Formular-Posts. Der SSR-Dienst sendet viele Anfragen von einer Adresse und führt kein JavaScript aus; er weist sich
deshalb mit einer Signatur aus, der der Shield vertraut. Diese Seite erklärt diese Signatur, die Browserprüfung und
die eine Regel, die eine Site für die Inline-Bearbeitung ergänzt.

## X-Exp-Self: die eigenen Anfragen der Installation

`ssr/src/selfsign.ts` erzeugt dieselbe Signatur wie `expRequestShield::selfHeader()` des Shields:

```text
X-Exp-Self: <unix time>.<hex HMAC-SHA256>
HMAC input: "<time>\n<METHOD>\n<host, lower case>\n<path with query>"
key:        var/request-shield/cache/self.key      (64 hexadecimal digits)
```

- Der Shield akzeptiert eine gültige Signatur **vor seinen Besucherprüfungen**, für zwei Minuten und nur für die
  signierte Adresse. Die Regeln des Kernels gelten weiter vollständig: Richtlinien, Sitzung, Formular-Tokens.
- `EXP_SSR_SELF_KEY_FILE` nennt eine andere Schlüsseldatei (etwa einen nur lesbar eingebundenen Schlüssel in einem
  Container).
- Ohne Schlüsseldatei kein Header: `ownRequestSignature()` gibt `null` zurück, und Anfragen gehen unsigniert hinaus –
  genau richtig für eine Installation ohne Shield.

Signierte Anfragen:

| Anfrage | Code |
|---|---|
| jede GraphQL-Abfrage einer Seite (`/api/graphql`) | `signedFetch()` in `ssr/src/data.ts`, um das `fetch` des Clients gelegt |
| der Sitzungsendpunkt `<prefix>/graphql/query` (Anmeldung, Profil, Warenkorb, Merkliste) | `loadSessionForms()` in `ssr/src/data.ts` |
| der Kopfbereich von media, gelesen für die Stylesheet-Links | `themeAssets()` in `ssr/src/theme.ts` |
| die `HEAD`-Prüfungen von Video-Vorschaubildern | `resolveVideoThumbs()` in `ssr/src/videothumb.ts` |

Der Browser sieht nie den Schlüssel oder eine Signatur: `theme.ts` und `videothumb.ts` sind auch Teil des
Browser-Bundles und erhalten den Signierer als Parameter, statt `selfsign.ts` zu importieren.

## Die Browserprüfung (429)

Ein neuer Client oder einer über seinem Tempo bekommt die Browserprüfung des Shields: HTML für Seiten, auf `/api/**`
ein JSON-`429` mit dem Header `Request-Shield-Challenge`. Der SSR-Dienst sieht sie nie, solange seine Anfragen signiert
sind. Ist der Schlüssel nicht lesbar (falscher Eigentümer, falscher Pfad), zeigt sich das so:

- viele Seiten mit dem Grund `error` abgelehnt, und `render-failed`-Zeilen, deren Fehler den abgelehnten Aufruf nennt;
- `media head unavailable: ...`, wenn das Lesen des Kopfbereichs abgelehnt wird.

Prüfen Sie den Schlüssel als Benutzer der Site: `test -r var/request-shield/cache/self.key && echo readable`. Halten
Sie die Uhren synchron (NTP): Eine Signatur trägt ihre Zeit.

Testwerkzeuge, die Seiten von außerhalb des Knotens vergleichen, sind ebenfalls Besucher: Sie bestehen die Prüfung
einmal in einem echten Browser-Kontext und holen danach über diesen Kontext.

## Inline-Bearbeitung: POST auf den Sitzungsendpunkt erlauben

Der Inline-Editor angemeldeter Benutzer sendet seine GraphQL-Anfragen aus dem Browser an `<prefix>/graphql/query`, mit
dem Sitzungscookie und `X-CSRF-Token`. Die mitgelieferten `exponential.rules` erlauben `POST` auf `/api/**` und auf
Formularmodulen, nicht aber auf diesem Pfad; der Shield antwortet deshalb mit `405` (Regel `EXP-POST`), bis die Site es
erlaubt. Ergänzen Sie in `settings/request-shield/request-shield.rules`:

```text
# Inline editing on react_media: the editor of a signed-in user posts to the session end point of GraphQL of the
# react siteaccess. The kernel answers it only for a signed-in session with the policy graphql/query and runs a
# mutation only with the session's form token (X-CSRF-Token). Only this path, only POST, only from the site's pages.
[EXAMPLE-REACT-EDIT] allow POST /react/graphql/query   # react_media inline editing: signed-in sessions only
expect POST /react/graphql/query header Origin:https://www.example.com with pass   answered
```

Die `expect`-Zeile ist ein Test, den der Shield beim Laden der Regeln ausführt. Anonyme Posts erreichen dann den
Kernel, der sie mit `403` ablehnt; angemeldete Sitzungen funktionieren. Die Regeldatei gilt je Knoten; kopieren Sie sie
auf jeden Webknoten.

## Der öffentliche Leseschlüssel und der Shield

Shield und Ratenlimit der API sind getrennt. Die Signatur hält den Shield fern; die API zählt den Dienst trotzdem als
anonymen Client (`graphql.ini RateLimitAnonymous=120` pro Minute und Adresse), außer er sendet einen öffentlichen
Leseschlüssel mit eigenem Limit (`RateLimitPublicKey=3000`). Siehe
[Der öffentliche Leseschlüssel](oeffentlicher-leseschluessel.md).

## Siehe auch

- [Den Request Shield einrichten](../../anleitungen/request-shield.md)
- [CORS, Ratenlimits und der Request Shield](../cors-ratenlimits-und-request-shield.md)
- [Sicherheitsmodell](sicherheitsmodell.md)
- [Der öffentliche Leseschlüssel](oeffentlicher-leseschluessel.md)
- [Fehlersuche: Symptome und Lösungen](fehlersuche.md)
