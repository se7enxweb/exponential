---
title: Dunkelmodus und Farbmodi
audience: user, editor, designer
category: getting-started
order: 6
summary: Der Farbmodus-Schalter der React-Site - hell, dunkel, dunkler und System folgen - wo die Wahl gespeichert wird, warum keine falschen Farben aufblitzen und wie es zum Media-Design passt.
keywords: Dunkelmodus, Farbmodus, hell, dunkel, dunkler, System, prefers-color-scheme, Theme, exp-media-theme, exp_media_theme, data-exp-theme, kein Aufblitzen, Schalter
type: help
---
# Dunkelmodus und Farbmodi

Der Kopfbereich hat einen **Farbmodus**-Schalter, derselbe wie im Media-Design. Jeder Klick wechselt zum nächsten
Modus:

| Modus | Beschriftung des Schalters (englisch, wie in media) | Was Sie sehen |
|---|---|---|
| Hell | Color mode: Light | die hellen Farben |
| Dunkel | Color mode: Dark | dunkle Farben |
| Dunkler | Color mode: Darker | eine noch dunklere Variante, für das Lesen bei Nacht und OLED-Bildschirme |
| System | Color mode: Follow system | hell oder dunkel, wie Ihr Gerät eingestellt ist |

Ein Screenreader hört den neuen Modus: ein höflicher Live-Bereich (`#exp-theme-status`) sagt ihn an.

## Wo Ihre Wahl gespeichert wird

Nur auf dieser Site und in diesem Browser:

- im lokalen Speicher des Browsers unter `exp-media-theme`;
- in einem Cookie, `exp_media_theme`, ein Jahr lang (`SameSite=Lax`, `Secure` unter https).

Das PHP-Media-Design nutzt dieselben Schlüssel; die Wahl gilt also auf React-Seiten und PHP-Seiten derselben Site.

## Kein Aufblitzen falscher Farben

Ein kleines Skript im Head der Seite, der Farbmodus-Schutz von media, setzt den Modus, bevor die Seite gezeichnet
wird. React-Seiten laden es unverändert von media; wer dunkel liest, sieht nie zuerst eine weiße Seite.

## Für Website-Ersteller

Die Farben kommen aus den Stylesheets von media; das React-Design fügt keine hinzu. Das Wurzelelement der Seite trägt
`data-exp-theme` (`light`, `dark` oder `darker`) und `data-exp-theme-choice` (der gewählte Modus, auch `system`).
Prüfen Sie neue Seiten im hellen und dunklen Modus, wie es die Vergleichs-Screenshots tun
([React und media vergleichen](react-und-media-vergleichen.md)).
