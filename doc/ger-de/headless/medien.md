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
`null` entfernt ihn. `content/edit`, nur der Autor des Entwurfs (sonst 403 `forbidden`); 409 `not_a_draft` für jede andere Version, 409
`unsupported` für SVG oder ein Bild ohne gespeichertes Original, 422 `invalid` für Werte außerhalb von 0 bis 1.

## Eine Datei in einen Entwurf hochladen (signierte Uploads)

Ein Frontend bringt eine Datei in drei Schritten in ein Bild-, Datei- oder Medienfeld eines Entwurfs; die Datei selbst
reist nie mit dem Schlüssel:

| Schritt | REST | GraphQL | Was |
|---|---|---|---|
| 1 signieren | `POST /api/content/v1/media/uploads` | `mediaUploadSign` | `contentId`, `version` (ein eigener Entwurf, z. B. aus `editorialDraftsCreate`), `attribute`, `name`, `size`, optional `type` (der MIME-Typ) und `language`: antwortet mit der `url` für die Datei, `method` PUT, `headers`, `maxBytes` und dem `upload` |
| 2 senden | `PUT <url>` (`/api/content/v1/media/uploads/{uploadId}/file?expires=&signature=`) | - | die Datei als Body, **ohne Schlüssel**: die Signatur ist die Berechtigung; eine Datei, höchstens die signierte Größe |
| 3 übernehmen | `POST /api/content/v1/media/uploads/{uploadId}/commit` | `mediaUploadCommit` | schreibt die geprüfte Datei in das Feld des Entwurfs (`text`: Alternativtext eines Bildes, angezeigter Name einer Datei); der Entwurf wird nicht veröffentlicht |

`media.upload.status` (`GET /api/content/v1/media/uploads/{uploadId}`, `mediaUploadStatus`) liefert den Upload: `state`
(signed, received, refused, committed), `bytes`, `sha256`, `reason` bei einer Ablehnung, `expires`.

```bash
curl -s -X POST -H 'Authorization: Bearer expk_...' -H 'Content-Type: application/json' \
     -d '{"contentId":344,"version":2,"attribute":"image","name":"punkt.png","type":"image/png","size":73}' \
     https://www.example.com/api/content/v1/media/uploads
curl -s -X PUT -H 'Content-Type: image/png' --data-binary @punkt.png '<url>'
curl -s -X POST -H 'Authorization: Bearer expk_...' -H 'Content-Type: application/json' \
     -d '{"text":"Ein orangefarbener Punkt"}' https://www.example.com/api/content/v1/media/uploads/<uploadId>/commit
```

**Die Prüfungen.** Zwischen Schritt 2 und 3 liegt die Datei in einem Quarantäneverzeichnis außerhalb des Speichers
(`var/<site>/api/uploads`, für den Webserver gesperrt). Sie hat graphql.ini `MaxUploadSize` und jede Prüfung aus
`UploadCheckList[]` bestanden (Virenscanner und Typfilter der GraphQL-Uploads); eine abgelehnte Datei wird sofort
gelöscht, und der PUT antwortet 422 `refused` mit dem Grund. Die Übernahme prüft Entwurf und Rechte erneut und dass die
Datei unverändert ist (sha256), und schreibt sie, wie die GraphQL-API einen Upload schreibt. Uploads verfallen nach
`rest.ini [MediaApiSettings] UploadLinkTTL` Sekunden (Vorgabe 900) und werden beim nächsten Signieren entfernt.

**Wer.** `content/edit`, nur der Autor des Entwurfs und nur ein Feld, das der Vertrag zeigt (graphql.ini
`HiddenFieldList[]`, `HiddenDatatypeList[]`): ein verborgenes Feld antwortet 404 wie ein fehlendes. Der Upload gehört dem
Benutzer, der ihn signiert hat; niemand sonst sieht oder übernimmt ihn.

| HTTP | `code` | Wann |
|---|---|---|
| 400 | `bad_request` | das Feld nimmt keine Datei; ein leerer Body |
| 403 | `forbidden` | nicht der Autor des Entwurfs; eine falsche oder abgelaufene Signatur beim PUT |
| 404 | `not_found` | kein solches Feld im Entwurf, ein verborgenes Feld, ein fremder oder abgelaufener Upload |
| 409 | `not_a_draft` / `conflict` / `not_received` | kein Entwurf; eine zweite Datei für einen Upload; Übernahme vor einer geprüften Datei |
| 410 | `expired` | der Upload ist abgelaufen, bevor die Datei kam |
| 413 | `too_large` | mehr Bytes als signiert |
| 422 | `too_large` / `refused` | beim Signieren größer als `MaxUploadSize`; von `UploadCheckList[]` abgelehnt |
| 422 | `invalid` | das Übernehmen konnte die Datei nicht im Feld speichern |
| 500 | `internal` | der Upload konnte auf dem Server nicht vorbereitet oder geschrieben werden |

## Tests

`tests/tests/kernel/classes/api/expApiMediaUploadsTest.php`: die an Upload und Ablauf gebundene Signatur, die Prüfung
der Bytes, die Quarantäne mit `UploadCheckList[]` (eine abgelehnte Datei wird gelöscht), die Antwort ohne Pfad, das
Aufräumen, die PUT-Route nur neben dem Bereich.

`tests/tests/kernel/classes/api/expApiMediaOperationsTest.php`: Deskriptoren, der Aliaskatalog aus den
Geometrie-Filtern, srcset, die EXIF-Auswahl ohne Standort, PDF-Seiten, Antworten passend zu ihren Schemas.

## Verwandte Seiten

- [Funktionsbereiche: Operationen auf dem Vertrag](funktionsbereiche.md)
