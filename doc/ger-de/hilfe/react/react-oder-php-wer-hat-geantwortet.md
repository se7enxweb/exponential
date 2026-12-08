---
title: "React oder PHP: wer hat geantwortet?"
audience: website-creator, admin, editor, developer
category: website-creation
order: 4
summary: In einer Sekunde erkennen, ob React oder das PHP-Media-Design eine Seite geliefert hat - der Header X-Exp-Render in curl und in den Entwicklerwerkzeugen des Browsers, der Grund einer Ablehnung, und wie Sie die PHP-Seite gezielt anfordern.
keywords: X-Exp-Render, react-ssr, php-fallback, X-Exp-SSR-Reason, X-Exp-SSR, off, curl, Entwicklerwerkzeuge, Netzwerk, welches Design, vergleichen, abgelehnt
type: help
---
# React oder PHP: wer hat geantwortet?

## Im Terminal

```bash
curl -sI https://www.example.com/react/ | grep -i '^x-exp-render'
# X-Exp-Render: react-ssr
curl -sI https://www.example.com/react/content/search | grep -i '^x-exp-render'
# X-Exp-Render: php-fallback       (wenn die Suchseite bei PHP bleibt)
```

`curl` nutzt weder den Browser-Cache noch einen Service Worker; es zeigt, was der Server sendet.

## Im Browser

1. Öffnen Sie die Entwicklerwerkzeuge (F12) und den Bereich **Netzwerk**.
2. Laden Sie die Seite neu und klicken Sie auf die erste Anfrage (die Seite selbst).
3. Lesen Sie unter **Antwort-Header** den Wert von `X-Exp-Render`.

Fehlt der Header, kam die Antwort aus dem Browser-Cache oder von einem Service Worker, nicht vom Server: siehe
[Der Service Worker](der-service-worker.md).

## Warum wurde eine Seite abgelehnt?

Der Dienst nennt den Grund in `X-Exp-SSR-Reason` seiner eigenen Antwort. Diese Antwort ist intern (der Webserver
ersetzt sie durch die PHP-Seite); fragen Sie den Dienst daher direkt auf dem Server:

```bash
curl -sI http://127.0.0.1:7390/react/user/login | grep -i '^x-exp-ssr'
# X-Exp-SSR: pass
# X-Exp-SSR-Reason: module switched off
```

Häufige Gründe: `method` (nicht GET oder HEAD), `off`, `query` (eine Query-Zeichenkette), `view parameters`,
`module switched off`, `session form`, `switched off: <Klasse>`, `not ported: <Klasse>`, `held back: <Grund>`,
`block not ported: <Block>`, `render takes longer than 3500 ms`, `error`. Jeder wird in
[Warum eine Seite bei PHP bleibt](warum-eine-seite-bei-php-bleibt.md) erklärt.

## Die PHP-Seite gezielt anfordern

Der Anfrage-Header `X-Exp-SSR: off` liefert immer die PHP-Seite von media unter derselben Adresse:

```bash
curl -s -H 'X-Exp-SSR: off' https://www.example.com/react/recipes -o media.html
curl -s https://www.example.com/react/recipes -o react.html
```

`exp:react:parity` tut genau das und vergleicht beides für Sie: siehe [React und media vergleichen](react-und-media-vergleichen.md).

## Welcher Knoten hat geantwortet?

Auf einer Website mit mehreren Webknoten nennt ein Header wie `X-Exp-Node` (vom Hosting gesetzt) den Knoten. Jeder
Knoten betreibt seinen eigenen SSR-Dienst, siehe [Mehrere Webknoten](mehrere-webknoten.md).
