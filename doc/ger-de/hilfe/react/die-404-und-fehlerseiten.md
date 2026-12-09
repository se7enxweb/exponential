---
title: Die 404- und Fehlerseiten
audience: user, editor, website-creator, admin
category: website-creation
order: 13
summary: Die Seiten „We couldn't find that page“ und „This page isn't available“ auf einer React-Site - ihre Statuscodes, das Suchfeld und die Links, die sie anbieten, der Kasten mit technischen Details, und welche Fehlerseiten bei PHP bleiben.
keywords: 404, nicht gefunden, Fehlerseite, We couldn't find that page, This page isn't available, Kernel-Fehler 20, Kernel-Fehler 3, 403, Zugriff verweigert, Anmeldung erforderlich, Statuscode, technische Details
type: help
---
# Die 404- und Fehlerseiten

## Zwei Arten von „nicht gefunden“

| Titel der Seite | Wann | Status |
|---|---|---|
| **We couldn't find that page** | die Adresse passt zu nichts auf der Website: ein Tippfehler oder ein alter Link | 404 |
| **This page isn't available** | der Inhalt war da, ist aber zurückgezogen, entfernt oder verschoben | 404 |

Beide bieten ein Suchfeld und drei Wege weiter: die **Startseite**, die **Sitemap** und **zurück**. Ein Kasten
**Technical details** nennt den Kernel-Fehler (`kernel 20 (module not found)` mit dem ersten Teil der Adresse, oder
`kernel 3 (not available)`); das hilft, wenn Sie einen defekten Link melden. Die Texte folgen der Sprache der Website.

Ab 0.0.1.6 zeichnet React diese Seiten, mit dem Markup von media und demselben Statuscode. Fehlerseiten werden mit
`Cache-Control: no-cache, must-revalidate` gesendet; kein Browser und kein gemeinsamer Cache bewahrt sie auf.

## Fehlerseiten, die bei PHP bleiben

- **Zugriff verweigert (403)** und **Anmeldung erforderlich**: Sie hängen davon ab, wer Sie sind; PHP antwortet, mit
  dem Fehlerblock und dem Anmeldeformular von media.
- Jeder andere Kernel-Fehler, den das React-Design nicht kennt.

## Für Redakteure und Website-Ersteller

Eine 404 auf einer Seite, die es geben sollte, heißt meist, dass sich die Adresse geändert hat: Prüfen Sie den
URL-Alias des Eintrags in der Administration, oder halten Sie die alte Adresse mit [URLs migrieren](../urls-migrieren.md)
erreichbar.
