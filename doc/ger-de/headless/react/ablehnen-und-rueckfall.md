# Ablehnen und Rückfall auf PHP
> Exponential React · Entwickler- und Betriebshandbuch · [Alle Seiten](README.md)

Wie der SSR-Dienst für eine Seite "bitte PHP" sagt, warum die Antwort zwei Signale trägt und wie das Frontend daraus
die PHP-media-Seite macht. Diese Vereinbarung erlaubt, dass eine Site teilweise React und trotzdem immer vollständig
ist.

## Die Antwort

```text
HTTP/1.1 501 Not Implemented
Content-Type: text/plain; charset=utf-8
X-Exp-SSR: pass
X-Accel-Redirect: @exp_ssr_php
X-Exp-SSR-Reason: not ported: ng_video
X-Request-Id: 9f2c1a7b3d4e5f60
Cache-Control: no-store

pass: not ported: ng_video
```

`pass()` in `ssr/src/server.ts` schreibt sie. Eine fehlgeschlagene Darstellung (Zeitüberschreitung der API, eine
Ausnahme) antwortet `503` mit denselben Headern und dem Grund `error`; die äußere Fehlerbehandlung antwortet ebenfalls
`503` mit `X-Exp-SSR: pass` und `X-Accel-Redirect: @exp_ssr_php`.

## Warum zwei Signale

nginx kann nach dem Status einer Antwort und nach `X-Accel-Redirect` verzweigen, aber nach keinem anderen Header.
Eine Ablehnung ist daher beides:

- ein **5xx-Status** (`501`), erfasst von `proxy_intercept_errors on` und `error_page ... = @php` sowie von der
  5xx-Regel von vcc und Velocity;
- ein **`X-Accel-Redirect: @exp_ssr_php`**, die eigene Art von nginx, eine Anfrage an eine benannte Location zu
  übergeben; die Route von vcc nennt ihre PHP-Location `@exp_ssr_php`.

`X-Exp-SSR: pass` ist das ausdrückliche Signal, das das node-Modul von Velocity und Menschen lesen. Eine Ablehnung
mit einem Status unter 500 und ohne `X-Accel-Redirect` würde hinter nginx den Besucher erreichen; der Dienst sendet
nie eine solche.

## Was der Besucher erhält

Das Frontend führt dieselbe Anfrage über das PHP der Site aus. Die Antwort ist die Seite von media; die Route von vcc
markiert sie:

```text
X-Exp-Render: php-fallback
```

Mit dem nginx-Snippet setzen Sie den Header in Ihrer Location `@php`, wenn Sie dieselbe Markierung wünschen.

Eine Seite, die Node dargestellt hat, trägt `X-Exp-Render: react-ssr`. Der Inhalt einer abgelehnten Antwort wird nie
weitergegeben.

## Wann der Dienst ablehnt

| Gruppe | Gründe |
|---|---|
| die Anfrage gehört PHP | `method`, `off`, `query`, `outside prefix`, `view parameters` |
| ausgeschaltet | `module switched off`, `switched off: <class>`, `held back: <reason>` |
| Sitzungen | `session form`, `signed in`, `not signed in`, `no session yet`, `no account` ... |
| nicht portiert | `not ported: <class>`, `block not ported: <definition>[/<view>]`, `full view not ported` |
| Daten | `no content at the address (...)`, `no layout for the page`, `empty dynamic collection`, `paged collection without total` |
| Zeit | `render takes longer than 3500 ms`, `media head unavailable: ...` |
| Fehler | `error` (Status 503) |

Die vollständige Liste mit Erklärungen: [Referenz: Ablehnungsgründe](referenz-ablehnungsgruende.md).

## Auch Ablehnungen werden gespeichert

Die Entscheidung, eine Inhaltsseite PHP zu überlassen, liegt wie eine Seite im Seitencache (`Entry.pass`). So fragt
der Dienst nicht bei jeder Anfrage erneut die API für eine Seite, die er nicht zeichnen kann. Der Grund wird neu
bewertet, wenn die Kopie neu entsteht (nach 60 s oder direkt nach einer Leerung). Schalter, die vor dem Cache greifen
(`enabledModules`, Sitzungen), wirken sofort.

## Die Vereinbarung prüfen

```bash
# was der Besucher sieht
curl -sI https://www.example.com/react/some/page | grep -i '^x-exp-render'
# was der Dienst sagt, auf dem Knoten
curl -sI http://127.0.0.1:7390/react/some/page | grep -iE '^(HTTP|x-exp-ssr|x-accel)'
# die PHP-Seite absichtlich
curl -sI -H 'X-Exp-SSR: off' https://www.example.com/react/some/page | grep -i '^x-exp-render'
```

## Siehe auch

- [Anfrageablauf](anfrageablauf.md)
- [Warum antwortete PHP?](warum-php-antwortete.md)
- [Referenz: HTTP-Header](referenz-http-header.md)
- [Zurücknehmen](zuruecknehmen.md)
