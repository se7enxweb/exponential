---
title: Warum eine Seite bei PHP bleibt
audience: website-creator, admin, developer
category: website-creation
order: 22
summary: Jeder Grund, aus dem der SSR-Dienst eine Seite dem PHP-Media-Design überlässt - die Werte von X-Exp-SSR-Reason - mit ihrer Bedeutung und ob etwas zu tun ist.
keywords: X-Exp-SSR-Reason, pass, abgelehnt, php-fallback, method, query, view parameters, module switched off, session form, switched off, not ported, held back, block not ported, render takes longer, media head unavailable, error, signed in, no session yet
type: help
---
# Warum eine Seite bei PHP bleibt

Rendert der SSR-Dienst eine Seite nicht, nennt er den Grund in `X-Exp-SSR-Reason` (fragen Sie ihn direkt auf dem
Server: `curl -sI http://127.0.0.1:7390/<Präfix>/<Adresse>`). Der Besucher erhält in jedem Fall die PHP-Seite von
media.

| Grund | Bedeutung | Etwas zu tun? |
|---|---|---|
| `method` | nicht `GET` oder `HEAD` (eine Formularsendung) | nein: Der Kernel bearbeitet jede Sendung |
| `off` | die Anfrage wollte PHP (`X-Exp-SSR: off`) | nein |
| `query` | die Adresse hat eine Query-Zeichenkette (`?...`), außer auf der Suchseite | nein: Query-Zeichenketten sind Sache von media |
| `view parameters` | die Adresse hat Ansichtsparameter wie `(offset)/12` | nein: Folgeseiten einer Liste bleiben bei PHP |
| `outside prefix` | die Adresse liegt nicht unter dem Präfix des Siteaccess | `EXP_SSR_PATH_PREFIX` prüfen |
| `module switched off` | eine Modulseite, die nicht in `enabledModules` steht | einschalten, wenn gewünscht ([Modulseiten](modulseiten-ein-und-ausschalten.md)) |
| `session form` | eine Modulseite für einen Besucher mit Session: nur PHP schreibt das Formular-Token der Session | nein |
| `signed in`, `not signed in`, `no session yet` | eine Seite pro Session, die nicht zum Besucher passt (das Anmeldeformular für einen Angemeldeten ...) | nein |
| `switched off: <Klasse>` | die Klasse steht nicht in `enabledTypes` | einschalten ([Seitentypen](seitentypen-ein-und-ausschalten.md)) |
| `not ported: <Klasse>` | React hat keine Komponente für diese Klasse | nein: PHP liefert sie |
| `held back: <Grund>` | die Adresse steht in `holdAliases` | entfernen, wenn der Grund behoben ist ([eine Seite zurückhalten](eine-seite-bei-php-zurueckhalten.md)) |
| `block not ported: <Block>` | das Layout der Seite hat einen Block, den React nicht zeichnet | nein ([Blöcke](bloecke-die-react-rendert.md)) |
| `no layout for the page` | eine Layoutseite ohne Layout | die Layoutregeln in der Administration prüfen |
| `render takes longer than 3500 ms` | das erste Rendern dieser Seite war langsam: PHP hat diesem Besucher geantwortet, das Rendern läuft weiter und wird aufbewahrt | meist nichts ([Zeitgrenzen](zeitgrenzen-beim-rendern.md)) |
| `media head unavailable: ...` | der Dienst konnte den Head der Media-Seite (Stylesheet-Links) nicht lesen | prüfen, dass PHP Anfragen mit `X-Exp-SSR: off` beantwortet |
| `error` (Status 503) | das Rendern schlug fehl, zum Beispiel weil die API nicht antwortete | das Protokoll des Dienstes lesen ([Zustandsprüfung und Protokolle](zustandspruefung-und-protokolle.md)) |

Eine abgewiesene Verbindung oder eine Zeitüberschreitung (der Dienst läuft nicht oder ist überlastet) erreicht den
Dienst gar nicht: Der Webserver liefert PHP. Siehe [Der Node.js-Dienst läuft nicht](der-node-dienst-laeuft-nicht.md).

## Auch Entscheidungen werden gecacht

Eine Seite, die PHP überlassen wurde, merkt sich der Seitencache wie eine gerenderte; so fragt der Dienst die API
nicht bei jedem Besuch erneut. Nachdem Sie eine Klasse oder Adresse eingeschaltet haben, leeren Sie den Cache, damit
sie sofort gerendert wird: [Von Hand leeren](von-hand-leeren.md).
