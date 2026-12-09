---
title: Bilder auf React-Seiten
audience: editor, website-creator
category: media
order: 35
summary: Bilder auf einer React-Site verwenden die Bild-Aliase, Größen und das verzögerte Laden des Media-Designs; was Redakteure ausfüllen sollten (Alternativtext, das richtige Bildfeld), und warum ein Bild ein Pixel höher sein kann als in PHP.
keywords: Bilder, Bild-Aliase, srcset, sizes, verzögertes Laden, Lazy Loading, Alternativtext, Teaserbild, Bildfeld, Breite, Höhe, i1320, i480, i400, i320, i160, Galerie
type: help
---
# Bilder auf React-Seiten

React-Seiten zeigen Ihre Bilder mit **denselben Bild-Aliasen** wie das Media-Design: dieselben Größen, dieselben
Zuschnitte und responsive Varianten (`srcset`) für kleine und große Bildschirme. Bilder unterhalb des ersten
Bildschirms werden verzögert geladen.

## Was Sie ausfüllen

- **Alternativtext**: Bilder von Einträgen verwenden den Namen des Inhalts als Alternativtext, wie bei media. Geben
  Sie Einträgen aussagekräftige Namen.
- **Das richtige Bildfeld**: Listen und Teaser verwenden dasselbe Bildfeld wie media für diese Ansicht. Sieht ein Bild
  in einer Liste falsch aus, prüfen Sie zuerst das Teaserbild des Eintrags.
- **Galeriebilder** kommen aus den Unterelementen der Galerie, in ihrer Reihenfolge in der Administration.

## Größen bei Bedarf

Bild-Aliase entstehen bei Bedarf, wenn eine Größe zum ersten Mal verlangt wird. Eine Seite mit vielen neuen Bildern
braucht beim ersten Mal einen Moment, in React wie in PHP. Siehe [Bild-Aliase](../bild-aliase.md).

## Kleine Unterschiede

Die API kann die Höhe eines Alias um ein Pixel anders angeben als der gespeicherte Wert von media (zum Beispiel 320
statt 319). Das ändert nichts an dem, was Sie sehen.

## Verwandte Seiten

- [Bilder, Medien und Uploads](../medien-und-uploads.md)
