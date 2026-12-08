---
title: Vorschau und Versionsansicht auf einer React-Site
audience: editor
category: publishing
order: 33
summary: Entwürfe in der Vorschau und ältere Versionen auf einer React-Site ansehen - beide öffnen Sie aus der Administration (admin4l), und beide zeigen die Seite so, wie das Media-Design sie zeichnet, mit denselben Inhalten, bevor etwas veröffentlicht ist.
keywords: Vorschau, Versionsansicht, versionview, Entwurf, admin4l, Administration, vor dem Veröffentlichen, ältere Version, Versionen vergleichen
type: help
---
# Vorschau und Versionsansicht auf einer React-Site

**Vorschau** im Bearbeitungsformular und die **Versionsansicht** einer älteren oder Entwurfsversion funktionieren auf
einer React-Site genau wie auf jeder Exponential-Site: Sie öffnen sie aus der Administration, und die Seite wird auf
dem Server vom PHP-Media-Design gezeichnet, dem React entspricht.

Warum PHP? Ein Entwurf ist nicht öffentlich. React-Seiten zeigen nur, was ein anonymer Besucher sehen darf, und
werden gecacht und geteilt; ein Entwurf darf nie in einem solchen Cache landen. Der Kernel zeichnet Vorschauen und
Versionsansichten nur für Ihre Session.

Weil das React-Design das Markup und die Stylesheets von media übernimmt, sieht die Vorschau so aus wie die
veröffentlichte React-Seite.

## Schritte

1. Bearbeiten Sie den Eintrag in der Administration.
2. Klicken Sie auf **Vorschau**, um den Entwurf so zu sehen, wie die Website ihn zeigen wird.
3. Klicken Sie auf **Zur Veröffentlichung schicken**, wenn alles stimmt.

Eine ältere Version ansehen: Öffnen Sie den Eintrag, dann **Versionen verwalten**, und lassen Sie sich die
gewünschte Version anzeigen.

## Nach dem Veröffentlichen

React rendert die veröffentlichte Seite neu, meist innerhalb einer Minute: siehe
[Wann Ihre Änderungen erscheinen](wann-ihre-aenderungen-erscheinen.md).

## Verwandte Seiten

- [Veröffentlichen, Versionen und Papierkorb](../veroeffentlichen-und-versionen.md)
