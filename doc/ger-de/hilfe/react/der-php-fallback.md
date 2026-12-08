---
title: Der PHP-Fallback
audience: admin, website-creator, hosting
category: hosting
order: 66
summary: Warum eine React-Site nie einen Fehler wegen Node.js zeigt - jede Seite, die der Dienst ablehnt, nicht rechtzeitig rendert oder nicht erreicht, liefert das PHP-Media-Design aus, wie das funktioniert und wie Sie es sehen.
keywords: Fallback, php-fallback, PHP-media, Sicherheitsnetz, Node nicht erreichbar, abgelehnt, pass, 501, 502, 503, Zeitüberschreitung, X-Accel-Redirect, @exp_ssr_php, Designkette, react_media leer
type: help
---
# Der PHP-Fallback

Eine React-Site hat ein Sicherheitsnetz: das PHP-Media-Design. Jede Seite kann auf zwei Arten gezeichnet werden, und
der Besucher erhält immer eine davon.

## Wann PHP antwortet

| Situation | Was geschieht |
|---|---|
| Der Dienst lehnt die Seite ab (`X-Exp-SSR: pass`, Status 501) | die Vorderseite liefert die PHP-Seite |
| Das Rendern schlägt fehl (503) | die Vorderseite liefert die PHP-Seite |
| Eine Seite ohne gecachte Kopie braucht länger als 3,5 s | PHP antwortet diesem Besucher; das Rendern läuft weiter und bedient den nächsten |
| Der Dienst läuft nicht (Verbindung abgewiesen) oder antwortet nicht rechtzeitig | die Vorderseite liefert die PHP-Seite |
| Eine Formularsendung, oder `X-Exp-SSR: off` | direkt PHP, Node wird nicht gefragt |

Der Antwort-Header sagt `X-Exp-Render: php-fallback`.

## Warum es gleich aussieht

Das Design `react_media` hat keine eigenen Templates. Zeichnet PHP eine Seite in einem React-Siteaccess, fällt die
Designkette (`react_media`, dann `media`, `ezwebin`, `standard`, `base`) auf die Templates von media durch. React
kopiert das Markup und die Stylesheets von media; beides ist dieselbe Seite.

## Was der Fallback nicht abdeckt

- Scheitert PHP selbst, gilt die normale Fehlerbehandlung der Site, wie auf jeder PHP-Site.
- Eine Seite, die der Dienst bereits mit einem Fehler gerendert hat, „fällt nicht zurück“: Halten Sie sie mit
  `holdAliases` zurück ([eine Seite zurückhalten](eine-seite-bei-php-zurueckhalten.md)).

## Ausprobieren

Stoppen Sie den Dienst kurz und öffnen Sie eine Seite: Sie antwortet mit 200 und `php-fallback`. vcc oder systemd
starten den Dienst wieder.

## Verwandte Seiten

- [Der Node.js-Dienst läuft nicht](der-node-dienst-laeuft-nicht.md)
- [Zeitgrenzen beim Rendern](zeitgrenzen-beim-rendern.md)
