# Bildspeicher: Prüfungen, Dateinamen und Verschiebungen

Lesen Sie diese Seite, wenn Sie einen Import schreiben, der Bilder über den Datentyp Bild speichert, wenn Sie nach dem
Verschieben oder Umbenennen von Objekten mit Bildern `error.log` lesen, oder wenn Ihr Webserver eine Datei nach den
Punkten in ihrem Namen unterschiedlich behandelt. Vier Dinge haben sich daran geändert, wie gespeicherte Bilddateien
angelegt und verschoben werden.

## Kurz gesagt

| | |
|---|---|
| Was sich geändert hat | `eZImageAliasHandler::initializeFromFile()` wendet die Prüfungen eines Uploads an und meldet eine fehlgeschlagene Kopie; gespeicherte Dateinamen enthalten im Grundnamen keinen Punkt; das Verschieben oder Umbenennen eines Bildes überspringt Dateien, die nicht da sind; `eZFileHandler::copy()` meldet eine unvollständige Kopie (siehe das Ende dieser Seite). |
| Wer betroffen ist | Importe und Erweiterungen, die `initializeFromFile()` direkt aufrufen (Paketimport, Massenimport, Dokumentimport), und alle, die sich darauf verlassen haben, dass eine abgelehnte Datei trotzdem gespeichert wird. Die Namen vorhandener Dateien ändern sich nicht. |
| Wie Sie prüfen | `grep -n "is not an image type\|is not an image that can be stored\|could not be copied\|does not exist, it is not" var/log/error.log` |
| Was zu tun ist | Siehe "Was zu tun ist" unter jeder Überschrift. |

## Prüfungen beim Import und eine fehlgeschlagene Kopie

`initializeFromFile()` nahm bisher jede lesbare Datei: Der gespeicherte Typ kam allein aus der Endung des Pfads, der
Inhalt wurde außer bei SVG nicht angesehen, und eine fehlgeschlagene Kopie in den Speicher wurde ignoriert, sodass das
Attribut einen Pfad ohne Datei dahinter verzeichnete. Jetzt wendet die Methode dieselben zwei Prüfungen an wie die
Upload-Formulare, bevor sie etwas ändert:

1. der Name, der über die gespeicherte Endung entscheidet (der Pfad, oder der ursprüngliche Dateiname, wenn die Endung
   des Pfads unbekannt ist), muss ein Bildtyp sein;
2. der Inhalt muss die Upload-Prüfung bestehen (`eZImageType::imageFileError()`: ein Typ aus `image.ini
   [ImageUploadSettings] AllowedMIMETypes[]`, als Bild lesbar, kein Markup am Anfang, innerhalb von `MaxImagePixels`).

SVG-Dateien behalten ihre eigene Prüfung, die Bereinigung (siehe [SVG-Bilder](svg-bilder.md)). Eine abgelehnte Datei
wird mit Name und Grund protokolliert, die Methode gibt `false` zurück, und das Attribut, seine Aliase und der Speicher
bleiben, wie sie waren. Eine fehlgeschlagene Kopie in den Speicher gibt ebenfalls `false` mit einem Fehler zurück,
statt den Pfad zu verzeichnen.

**Wie Sie prüfen.** Suchen Sie nach einem Import nach den Logzeilen oben (`is not an image type`, `is not an image that
can be stored`, `could not be copied`). Ein Aufrufer, der den Rückgabewert ignoriert, wie manche Importe es tun, hat
danach ein Attribut ohne Bild.

**Was zu tun ist.** Prüfen Sie den Rückgabewert von `initializeFromFile()`. Wird ein Dateityp abgelehnt, den Sie
brauchen, nehmen Sie seinen MIME-Typ in `AllowedMIMETypes[]` in `image.ini` auf; einem gültigen Bild unter einem Namen
ohne Bildendung muss der Import eine Bildendung geben. Korrigieren Sie die Rechte oder den freien Platz des
Speicherverzeichnisses, wenn die Kopie fehlschlug.

`setFocalPoint()` speichert eine Kopie des Originals über dieselbe Methode; ein Original, dessen Typ nie erlaubt war
oder später aus der Liste entfernt wurde, kann daher keinen Fokuspunkt mehr bekommen. Das Original selbst bleibt.

## Dateinamen ohne Punkte

Ein gespeichertes Bild wird nach seinem Objekt benannt. Ein Objektname wie `report.php` ergab eine Datei mit einer
Skript-Endung im Grundnamen, die ein Webserver ausführen würde, der jede Datei mit `.php.` im Namen an PHP gibt.
`imageName()` und `imageNameByNode()` ersetzen jetzt jede Folge von Punkten samt den Bindestrichen daneben durch einen
Bindestrich und entfernen Bindestriche am Anfang und am Ende, sodass der einzige Punkt eines gespeicherten Namens der
vor der Endung ist: `report.php` wird zu `report-php`, die Datei zu `report-php1.png`. Ein Name, von dem nichts übrig
bleibt, erhält den Standardnamen für Bilder, und `image`, wenn auch dieser leer ist. Namen ohne Punkte bleiben
unverändert, ebenso die Verzeichnisnamen übergeordneter Knoten.

**Wie Sie prüfen.** Früher gespeicherte Dateien behalten ihre Namen; sie ändern sich erst, wenn das Bild das nächste
Mal verschoben wird. Um die vorhandenen aufzulisten, suchen Sie nach einem zweiten Punkt in den Dateinamen des
Bildspeichers und lassen die Formatvarianten (WebP, AVIF) aus, die absichtlich eine zweite Endung tragen
(`name_small.png.webp`):
`find var/*/storage/images -type f ! -name '*.webp' ! -name '*.avif' -name '*.*.*'`.

**Was zu tun ist.** Für neue Dateien nichts. Für einen Webserver bleibt die Regel, dass nur die letzte Endung zählt,
die sicherere Einstellung; die Änderung ersetzt sie nicht.

## Verschiebungen überspringen Dateien, die nicht da sind

Das erste Veröffentlichen eines Bildes verschiebt seine Dateien aus dem versionierten Speicher an den Pfad des Knotens,
und das Umbenennen eines Objekts verknüpft die Dateien unter dem neuen Namen. Beides ging jede Datei des Bildes durch
und schlug für jede fehlende fehl, typischerweise ein erzeugter Alias, der nie abgerufen oder weggeräumt wurde.

- Ein **erzeugter Alias** ohne Datei wird aus der Liste des Bildes entfernt und seine eigene Datenbankzeile gelöscht.
  Er wird beim nächsten Abruf unter dem neuen Namen neu erzeugt. Es wird nichts protokolliert: Das ist ein normaler
  Zustand.
- Ein **Original** ohne Datei wird protokolliert (`Image file … does not exist, it is not moved`, oder `… it is not
  linked`, wenn ein Umbenennen die Dateien verknüpft) und behält seinen verzeichneten Pfad, damit der Name, unter dem
  ein Administrator es wiederherstellen würde, nicht verloren geht. Jedes spätere Veröffentlichen versucht es erneut
  und protokolliert erneut, bis die Datei wieder da ist oder das Bild ersetzt wird.
- Verknüpft ein Umbenennen die Dateien einer anderen Version, bleiben die Zeilen dieser Version unangetastet.

**Wie Sie prüfen.** Die Logzeile oben nennt die Datei. Ein Bild, das nach einer Verschiebung nicht angezeigt wird, hat
ein fehlendes Original.

**Was zu tun ist.** Stellen Sie die Datei am protokollierten Pfad wieder her, oder laden Sie das Bild erneut hoch.
Entfernte Aliase brauchen nichts.

## `eZFileHandler::copy()` meldet eine unvollständige Kopie

`copy()` ist das, womit der Speicher eine Datei an ihren Platz legt. Die Methode gab nach einem Schreiben, das auf
halbem Weg abbrach (Platte voll), `true` zurück, rief `chmod()` für ein Ziel auf, das sie nicht öffnen konnte (mit
einer PHP-Warnung), und leerte eine Datei, wenn sie auf sich selbst kopiert werden sollte, zum Beispiel auf einen
harten Link der Quelle. Jetzt gilt:

- Eine Kopie auf dieselbe Datei (dasselbe Gerät und derselbe Inode, auch unter einer anderen Schreibweise des Pfads)
  tut nichts und gibt `true` zurück.
- Ein Ziel, das sich nicht öffnen lässt, wird einmal gemeldet ("Unable to open destination file … in write mode") und
  gibt `false` zurück, ohne `chmod()` und ohne PHP-Warnung.
- Ein Lese- oder Schreibfehler oder ein fehlgeschlagenes Schließen des Ziels macht die Kopie unvollständig: Das Ziel
  wird entfernt, ein Fehler protokolliert ("Could not write the copy of … completely; the incomplete file was
  removed"), und die Methode gibt `false` zurück.

**Wie Sie prüfen.** `grep -n "completely; the incomplete file was removed\|in write mode" var/log/error.log`.

**Was zu tun ist.** Prüfen Sie den Rückgabewert von `copy()`; `false` bedeutet jetzt auch, dass keine Zieldatei
übrig bleibt. Schaffen Sie Platz oder korrigieren Sie die Rechte des Zielverzeichnisses.
