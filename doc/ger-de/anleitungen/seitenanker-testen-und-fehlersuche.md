# Seitenanker testen und Fehler suchen

Diese Anleitung ist für Site-Gestalter und Betreiber, die Seitenanker eingeschaltet haben und wissen wollen, dass jeder
Link dort landet, wo er soll, bei jeder Breite, mit und ohne JavaScript; und für jeden, der einen Sprung sieht, der
unter der Kopfzeile landet, oder Anker, die nicht erscheinen. Sie beschreibt, wie die Funktion auf den ersten Websites
getestet wurde, die sie nutzen, welche Regel ein Link erfüllen muss, wie man die Versätze für Besucher ohne
JavaScript misst, und die Probleme, die dabei auftraten, mit ihrer Lösung.

[Anleitungen](README.md) · Teil von: [Seitenanker](seitenanker.md) · Verwandt:
[Direkte Links zu Überschriften und Abschnitten](../funktionen/6.0/page-anchors.md),
[Seitenanker gestalten](../hilfe/designer/theme-design/seitenanker-gestalten.md),
[Seitenanker auf einem älteren Kernel](seitenanker-auf-aelterem-kernel.md)

## Kurz gesagt

- Testen Sie **je Domain**: Jeder Hostname mit eigenem Siteaccess und Design hat seine eigene Kopfzeile und seine
  eigenen Versätze.
- Testen Sie **jeden Link auf derselben Seite echter Seiten** bei 1440, 1024, 768, 390 und 320 Pixeln Breite und bei
  200 % Zoom, mit JavaScript (ein Klick, sofort und weich) und ohne (der Browser folgt dem `#` selbst).
- Ein Link **besteht**, wenn die Oberkante des Ziels 0 bis 16 Pixel unter dem steht, was den oberen Rand des Fensters
  verdeckt; oder, wenn die Seite nicht weiter scrollen kann, wenn das Ziel ganz sichtbar und hervorgehoben ist.
- Die meisten Fehler sind einer von diesen: eine Leiste fehlt in `OffsetSelectors`, ein `scroll-margin-top` des
  Designs, Versätze ohne JavaScript, die zu einer Breite nicht passen, ein Listener, der nicht angehängt ist, oder ein
  Cache, der noch die alte Seite ausliefert.

## Inhalt

1. [Eine Seite von Hand prüfen](#eine-seite-von-hand-prüfen)
2. [Die Testmatrix](#die-testmatrix)
3. [Die Regel für das Bestehen](#die-regel-für-das-bestehen)
4. [Die Versätze ohne JavaScript messen](#die-versätze-ohne-javascript-messen)
5. [Bevor eine Domain live geht](#bevor-eine-domain-live-geht)
6. [Fehlersuche](#fehlersuche)

## Eine Seite von Hand prüfen

Für jede Seitenart der Website (Startseite, Ordner, Artikel, Blog-Beitrag, Produkt, Suche, eine lange Seite, eine
Seite mit einem Abschnitt nahe ihrem Ende):

- die ids sind auf der Seite eindeutig, und jedes `href="#..."` hat ein Ziel;
- der Mauszeiger über einer Überschrift zeigt ihr `#`; auf einem Smartphone ist das `#` immer sichtbar, etwas blasser;
- ein Klick auf ein `#` setzt die Adresse mit dem Fragment in die Adressleiste und hält die Überschrift direkt unter
  der Kopfzeile an;
- die Seite springt beim Laden nicht, und die Browser-Konsole zeigt keine Fehler;
- hell und dunkel sehen richtig aus, bei 1440 und 390 Pixeln Breite;
- die Druckvorschau zeigt kein `#` und keine Liste.

## Die Testmatrix

Die ersten Websites wurden mit Playwright in Chromium getestet, ein Lauf je Domain:

| Dimension | Werte |
|---|---|
| Seiten | die Startseite, lange Seiten, Seiten mit Ankern nahe dem Ende, Blog-Beiträge, jede Seitenart mit Abschnitten |
| Links | jeder Link auf einen Anker derselben Seite, vom Anfang der Seite aus |
| Breiten | 1440, 1024, 768, 390 und 320 Pixel |
| Zoom | 200 %: ein Fenster von 720 Pixeln Breite bei einem Gerätefaktor von 2 |
| JavaScript an | ein Klick auf den Link, mit sofortigem und mit weichem Scrollen |
| JavaScript aus | Aufruf der Adresse mit dem Fragment (der Browser springt selbst) |

Für jeden Link misst der Lauf, nachdem das Scrollen zur Ruhe gekommen ist, die Oberkante des Ziels und die Unterkante
jedes festen oder mitlaufenden Elements, das den oberen Rand des Fensters verdeckt. Eine Domain besteht, wenn alle
ihre Links bestehen. WebKit und Firefox waren nicht Teil des Laufs; nur Chromium.

## Die Regel für das Bestehen

Ein Link besteht, wenn nach dem Sprung:

1. die Oberkante des Ziels **0 bis 16 Pixel unter** der Unterkante dessen steht, was den oberen Rand des Fensters
   verdeckt (wenn nichts ihn verdeckt: 0 bis 16 Pixel unter dem oberen Rand des Fensters); oder
2. die Seite **nicht weiter scrollen kann** (sie ist an ihrem Ende oder an ihrem Anfang) und das Ziel ganz sichtbar
   ist und die Hervorhebung trägt.

Regel 2 gilt für Abschnitte nahe dem Ende einer kurzen Seite: Der Platzhalter lässt sie meist den oberen Rand
erreichen, aber eine Seite, deren Fußzeile höher als das Fenster ist, kann trotzdem früher anhalten, und das ist
richtig.

## Die Versätze ohne JavaScript messen

Ohne JavaScript entscheidet `--exp-anchor-offset` des Designs, wo ein Sprung hält; er muss also zu jeder Breite
passen:

1. Öffnen Sie eine lange Seite der Domain mit ausgeschaltetem JavaScript und scrollen Sie nach unten, sodass eine
   Kopfzeile, die beim Scrollen fest oder schmaler wird, in diesem Zustand ist.
2. Lesen Sie die Unterkante dessen, was den oberen Rand des Fensters verdeckt, bei Breiten ab, die einige Pixel
   auseinander liegen (etwa alle 8 Pixel von 320 bis 1600), dann pixelgenau um jede Breite, bei der sich der Wert
   ändert.
3. Fassen Sie benachbarte Breiten zusammen, deren Unterkanten um höchstens 7 Pixel abweichen.
4. Schreiben Sie je Gruppe eine Regel mit der größten Unterkante der Gruppe plus 8 Pixel.

```css
/* extension/mysite/design/mysite/stylesheets/anchors.css */
:root { --exp-anchor-offset: 72px; }                        /* 320 bis 767: Unterkante 64 */
@media (min-width: 768px)  { :root { --exp-anchor-offset: 88px; } }   /* Unterkante 78 bis 80 */
@media (min-width: 1200px) { :root { --exp-anchor-offset: 112px; } }  /* Unterkante 101 bis 104 */
[id] { scroll-margin-top: 0 !important; }
```

Lassen Sie dann die Matrix mit ausgeschaltetem JavaScript erneut laufen. Jede Domain mit eigener Kopfzeile bekommt
eigene Regeln; ein Siteaccess kann `Stylesheet` auf eine eigene Datei zeigen lassen.

## Bevor eine Domain live geht

Lassen Sie dieselbe Matrix gegen die Live-Seiten laufen, bevor die Einstellung dort eingeschaltet wird: Holen Sie das
Live-HTML, wenden Sie den Filter des Kernels darauf an (`expPageAnchors::process()` mit den Optionen des Siteaccess)
und fügen Sie das neue Stylesheet und Skript ein, dann messen Sie wie oben. So sehen Sie die nötigen Versätze, bevor
ein Besucher die Änderung sieht. Nach dem Einschalten leeren Sie die Caches und lassen die Matrix noch einmal gegen die
echten Seiten laufen.

## Fehlersuche

### Ein Sprung landet unter der Kopfzeile

| Ursache | Lösung |
|---|---|
| eine Leiste, die oben verdeckt, steht nicht in `OffsetSelectors` (eine Hinweisleiste, eine Unternavigation, die Website-Werkzeugleiste `#ezwt`) | ihren Selektor in `OffsetSelectors[]` des Siteaccess aufnehmen |
| das Design setzt `scroll-margin-top` an Überschriften oder Abschnitten, das sich zum Versatz addiert (landet zu tief), oder einen negativen Wert (zu hoch) | `[id] { scroll-margin-top: 0 !important; }` im Anker-Stylesheet |
| die Kopfzeile ändert nach dem Scrollen ihre Größe (sie schrumpft oder wird fest) | das Skript misst erneut, wenn das Scrollen aufhört; `OffsetFallback` für eine Kopfzeile setzen, die vor dem Scrollen nicht zu sehen ist |
| nur ohne JavaScript und nur bei manchen Breiten | `--exp-anchor-offset` des Designs passt zu diesen Breiten nicht: [messen](#die-versätze-ohne-javascript-messen) |
| nur auf einer Domain | der Siteaccess dieser Domain hat keine `OffsetSelectors` oder keine eigenen Versätze |

### Die Liste "On this page" ist nicht erwünscht

Setzen Sie `Toc=disabled` für den Siteaccess, oder schreiben Sie `<!--exp-anchors:no-toc-->` in das Template der
Seiten, die sie nicht haben sollen. Die ids und `#`-Links bleiben.

### Ein Listener in einer gemeinsamen Erweiterung stört andere Installationen

Eine Zeile `site.ini [Event] Listeners[]` in einer Erweiterung, die mehrere Installationen oder Verzeichnisbäume
teilen, wird von allen gelesen. Eine, die eine Klasse nennt, die nur einige von ihnen haben (eine Rückportierung, in
einer gemeinsamen Design-Erweiterung registriert), ließ einen älteren Baum ohne diese Klasse mit einem Fehler 500
antworten. Registrieren Sie einen solchen Listener in der `site.ini.append.php` der Siteaccesses, die ihn
einschalten, nicht in der Erweiterung: siehe [Seitenanker auf einem älteren Kernel](seitenanker-auf-aelterem-kernel.md).

### Eine Änderung zeigt sich nicht

- **Velocity** behält das Autoload-Array und die INI-Einstellungen, die es beim Aufwärmen gelesen hat. Nach einer
  neuen Klasse oder neuen Einstellungen starten Sie es auf jedem Knoten neu: `./console exp:velocity restart`.
- **Ein gemeinsamer INI-Cache** (ein INI-Cache in einem Valkey- oder Redis-Speicher, den mehrere Knoten nutzen) muss
  geleert werden, sobald jeder Knoten die neuen Dateien hat, nicht vorher: Ein Knoten ohne sie würde ihn wieder mit den
  alten Werten füllen.
- **Seiten-Caches** behalten die alten Seiten, bis sie geleert werden: der Inhaltsansichten-Cache, der rollenbewusste
  HTTP-Cache (`--clear-id=exphttpcache`), Velocitys Antwort-Cache (`./console exp:velocity cache clear --apply`) und
  jeder vorgelagerte Cache oder jedes CDN.

### Die Einstellungen sagen enabled, aber die Seite hat keine Anker

1. Ist der Listener angehängt? Suchen Sie im Fehlerprotokoll nach einem Listener, der sich nicht aufrufen lässt (ein
   Klassenname, den die Installation nicht kennt, eine Zeile, die nicht die Form `<event>@<callback>` hat). Auf einem
   Kernel mit `expPageAnchors` muss nichts von Hand registriert werden; eine Rückportierung braucht ihre Zeile
   `[Event] Listeners[]`.
2. Geht die Seite durch `response/preoutput`? Ein Modul, das seine Ausgabe selbst sendet und endet (ein Download,
   eine JSON-Antwort), wird nicht gefiltert, und das ist so gewollt.
3. Ist es eine HTML-Seite eines Layouts, das nicht ausgenommen ist? `/layout/set/print/...` und der
   Gliederungsbrowser sind mit Absicht ausgenommen (`ExcludeLayouts`).
4. Gibt ein früherer Ausgabefilter ein Objekt (ein bereinigtes Dokument) statt Text weiter? Der Kernel wandelt es seit
   6.0.15 in Text um; eine Rückportierung muss dasselbe tun.
5. Enthält die Seite `<!--exp-anchors:off-->`?

### Ids haben sich nach einer Bearbeitung geändert

Eine id aus dem Text einer Überschrift ändert sich, wenn sich der Text ändert. Geben Sie Überschriften, auf die von
außen verlinkt wird, eine eigene id, oder setzen Sie sie im Template ([Stabile ids](seitenanker.md#stabile-ids)).

## Verwandte Seiten

- [Seitenanker](seitenanker.md): Einschalten und alle Einstellungen
- [Seitenanker gestalten](../hilfe/designer/theme-design/seitenanker-gestalten.md)
- [Testen bei Zoomstufen](../hilfe/designer/theme-design/testen-bei-zoomstufen.md)
- [Caches](caches.md)
