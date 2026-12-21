---
title: /directupload/presign
audience: developer, admin
category: examples
summary: "Die Ansicht directupload/presign: ihre Adresse, Parameter und die Richtlinienfunktionen, die sie braucht."
keywords: Modul, Ansicht, directupload, presign, directupload/presign, module, view, URL
type: generated
generated: exp:help:examples
---
# /directupload/presign

Eine Ansicht des Moduls `directupload`, definiert in `kernel/directupload/module.php` und ausgeführt von `kernel/directupload/presign.php`.

## Adresse

```text
/directupload/presign
```

## Wer sie öffnen darf

Der Benutzer braucht diese Richtlinienfunktion:

- [`directupload/presign`](../../richtlinien/directupload.md#presign)

Eine Richtlinie auf `directupload/*` (jede Funktion) erlaubt sie ebenfalls; Einschränkungen der Richtlinie (Sektion, Teilbaum, Klasse ...) gelten weiterhin, wo die Ansicht sie prüft.

## Beispiel

Ein Link in einem Template (`ezurl` ergänzt den Siteaccess und setzt die Adresse in Anführungszeichen); die Parameterwerte sind Platzhalter:

```tpl
<a href={'/directupload/presign'|ezurl}>directupload/presign</a>
```

Aus PHP die Weiterleitung, die eine Ansicht nach getaner Arbeit gibt:

```php
return $Module->redirectTo( '/directupload/presign' );
```

## Siehe auch

- [Alle Ansichten von directupload](README.md)
- [Die Richtlinien von directupload](../../richtlinien/directupload.md)
- [Ein eigenes Modul mit Ansicht](../../kochbuch/eigenes-modul-mit-ansicht.md)

---

Erzeugt von `./console exp:help:examples --language=ger-de` aus `kernel/directupload/module.php`, `kernel/directupload/presign.php`. Bearbeiten Sie diese Seite nicht: Ändern Sie die Quelle oder die deutsche Übersetzung und erzeugen Sie sie neu ([wie](../../README.md#so-entstehen-die-generierten-seiten)). Freie Dokumentation: [GFDL 1.3 oder später](../../../hilfe/freie-dokumentation.md).
