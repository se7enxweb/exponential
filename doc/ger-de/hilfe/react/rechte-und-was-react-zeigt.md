---
title: Rechte und was React zeigt
audience: admin, website-creator
category: hosting
order: 81
summary: Warum React-Seiten genau das zeigen, was die anonyme Rolle lesen darf - Sektionen, Objektzustände und Limitierungen gelten über die API - was das für Inhalte nur für Mitglieder heißt, und wo der Kernel die Rechte prüft.
keywords: Rechte, Richtlinien, Rollen, anonym, lesen, Sektionen, Objektzustände, nur für Mitglieder, eingeschränkte Inhalte, 403, Zugriff verweigert, API, content/read, Limitierungen
type: help
---
# Rechte und was React zeigt

## Die anonyme Rolle entscheidet

Der SSR-Dienst liest die API anonym (wahlweise mit einem öffentlichen Leseschlüssel, der nur sein Ratenlimit ändert).
React-Seiten zeigen daher genau das, was die Rolle **Anonymous** lesen darf: Die Sektionen, Objektzustände und
Teilbaum-Limitierungen dieser Rolle gelten über den Kernel für jede Abfrage.

- Inhalte, die die anonyme Rolle nicht lesen darf, erscheinen nicht in React-Listen und -Menüs.
- Eine Seite, die die anonyme Rolle nicht lesen darf, rendert React nicht; der Kernel beantwortet sie mit seiner
  eigenen Seite (Zugriff verweigert oder Anmeldung erforderlich).

## Inhalte nur für Mitglieder

Inhalte nur für angemeldete Mitglieder zeichnet der Kernel für die Session jedes Mitglieds. Ein Mitgliederbereich
funktioniert wie auf jeder Exponential-Site: Mitglieder melden sich an und lesen ihn auf den Seiten des Kernels.

## Schreiben

Jeder Schreibvorgang (ein Formular, der Warenkorb, die Direktbearbeitung) geht an den Kernel, der die eigenen
Richtlinien des Besuchers prüft. Die Direktbearbeitung arbeitet mit der Session und den Rechten des Redakteurs; nichts
auf der Seite enthält einen Schlüssel.

## Die eigenen Regeln der GraphQL-API

Die API wird pro Siteaccess eingeschaltet, und ihr Lesezugriff folgt denselben Rollen. Darf die anonyme Rolle mehr
lesen, zeigt React mehr, im React-Siteaccess wie überall.

## Verwandte Seiten

- [Sessions und angemeldete Besucher](sessions-und-angemeldete-besucher.md)
- [Die GraphQL-API für den Siteaccess](die-graphql-api-fuer-den-siteaccess.md)
