# Medien

**Worum es geht.** Der Bereich `media` ([Funktionsbereiche](funktionsbereiche.md)) gibt Frontends, was responsive
Bilder und Dateilinks brauchen, über den API-Vertrag: den Katalog der Bildvarianten (Aliase) der Site, ein Bildfeld
mit jeder Variante, ein fertiges `srcset`, den Fokuspunkt und den Zuschnitt, die Redakteure setzen, und die Metadaten
von Bild- und Dateifeldern.

| Operation | REST | GraphQL | Was |
|---|---|---|---|
| `media.aliases` | `GET /api/content/v1/media/aliases` | `mediaAliases` | die Aliase (`image.ini [AliasSettings] AliasList[]`) mit ihrer größten Box und ihren Filtern, der Erzeugungsmodus, die ausgehandelten Formate |
| `media.image` | `GET /api/content/v1/media/images/{contentId}/{attribute}[?aliases=small,large&language=]` | `mediaImage` | Original, Varianten (URL, Breite, Höhe, Typ), `srcset`, `focalPoint`, `crop`, `alternativeText`, `formats` |
| `media.metadata` | `GET /api/content/v1/media/files/{contentId}/{attribute}` | `mediaMetadata` | Bild-, Datei- oder Medienfeld: Dateiname, Typ, Größe, Maße, PDF-Seiten, EXIF ohne Standort |

**Standardmäßig aus.** Pro Siteaccess einschalten:

```ini
# settings/override/rest.ini.append.php
[ApiOperationSettings]
EnabledSetList[]=media
```

## Ein responsives Bild

```bash
curl -s 'https://www.example.com/api/content/v1/media/images/99/image?aliases=small,medium,large'
```

- **Adressen** sind die, die die Site selbst verlinkt. Mit `AliasGeneration=on-demand` hat eine noch nicht erzeugte
  Variante eine signierte Adresse (`content/image/<token>/...`), die sie beim ersten Abruf erzeugt und auf die Datei
  weiterleitet; danach ist die Adresse die der Datei.
- **WebP und AVIF** werden über dieselbe Adresse nach dem `Accept`-Header des Browsers ausgehandelt
  (`[AliasSettings] Negotiate=enabled`): `formats` nennt, was dieser Server schreiben kann; ein `<picture>` pro Format
  ist nicht nötig.
- `srcset` hat eine Adresse pro Breite, die schmalste zuerst; eine Variante ohne Breite (SVG) fehlt darin.
- `focalPoint` und `crop` sind Anteile des Originals (0 bis 1, von oben links), wie Redakteure sie in der
  Administration setzen; für `object-position` oder eigene Zuschnitte. Null, wenn keiner gesetzt ist.
- Ein unbekannter Alias ergibt 400 `bad_request`.

## Datei-Metadaten

`exif` ist eine feste Auswahl (Make, Model, LensModel, DateTimeOriginal, ExposureTime, FNumber, ISOSpeedRatings,
FocalLength, Orientation, Software): **nie ein GPS-Standort, eine Seriennummer oder ein Besitzername**. `pageCount` gibt
es für PDF-Dateien (`ezbinaryfile`).

## Berechtigungen

Alle drei sind öffentliche Operationen, aber ein Feld wird nur geliefert, wenn der Anfragende den Inhalt lesen darf
(`content/read`), der Vertrag seine Klasse zeigt (einer öffentlichen Anfrage nie ein Benutzerkonto) und das Feld nicht
verborgen ist (`graphql.ini HiddenFieldList[]`, `HiddenDatatypeList[]`); sonst 404.

## Fehler

| HTTP | `code` | Wann |
|---|---|---|
| 400 | `bad_request` | ein unbekannter Alias; ein Feld eines anderen Datentyps |
| 404 | `not_found` | kein solcher Inhalt für den Anfragenden, kein solches Feld, oder der Bereich ist aus |

## Den Fokuspunkt setzen

`media.focalPoint.set` (`POST /api/content/v1/media/images/{contentId}/{attribute}/focal-point`, GraphQL
`mediaFocalPointSet`) setzt den Fokuspunkt (`focalPoint: {x, y}`, Anteile des Originals von links oben) und den
Zuschnitt (`crop: {x, y, width, height}`) eines Bildfelds in einem Entwurf (`version`), wie der Bildeditor der
Administration (`eZImageAliasHandler::setFocalPoint()`): Das Original wird für den Entwurf neu gespeichert, die
Varianten anderer Versionen bleiben unberührt, und das Veröffentlichen des Entwurfs veröffentlicht den Fokuspunkt.
`null` entfernt ihn. `content/edit`, nur der Autor des Entwurfs; 409 `not_a_draft` für jede andere Version, 409
`unsupported` für SVG oder ein Bild ohne gespeichertes Original, 422 für Werte außerhalb von 0 bis 1.

## Als Nächstes in diesem Bereich

Signierte Uploads folgen in einer späteren Änderung (`media.upload.sign`, ein Upload in Quarantäne, geprüft von
`UploadCheckList[]`, `media.upload.commit` in ein Feld eines Entwurfs).

## Tests

`tests/tests/kernel/classes/api/expApiMediaOperationsTest.php`: Deskriptoren, der Aliaskatalog aus den
Geometrie-Filtern, srcset, die EXIF-Auswahl ohne Standort, PDF-Seiten, Antworten passend zu ihren Schemas.

## Verwandte Seiten

- [Funktionsbereiche: Operationen auf dem Vertrag](funktionsbereiche.md)
