# Versionen eines Objekts: vergleichen, wiederherstellen, aufräumen

Diese Anleitung erklärt die **Versionsseite** eines Objekts in der Administration (`/content/history/<object id>`,
geöffnet mit **Versionen verwalten** im Editor oder aus dem Kontextmenü eines Elements): was eine Version ist, die
Übersicht, das Finden von Versionen nach Status, Übersetzung und Ersteller, das Vergleichen zweier Versionen, das
Anlegen eines neuen Entwurfs aus einer alten Version, das Entfernen von Versionen und wer was sieht.

Sie richtet sich an Redakteure und Administratoren. Jede Seite, jedes Feld und jede Regel unten wurde am 6. Oktober
2026 am Code dieses Repositorys geprüft; die Dateien sind unter [Quellen](#quellen) genannt.

[Anleitungen](README.md) · Siehe auch: [Bearbeitungszugriff auf nie veröffentlichte Objekte](../bc/6.0/zugriff-auf-entwuerfe.md) ·
[Blättern in Listen](../funktionen/6.0/seitenweise-listen-im-admin.md)

## Kurz gesagt

- Jedes Speichern eines Objekts ist eine **Version**. Ein Entwurf wird beim Veröffentlichen zur **veröffentlichten**
  Version, und die Version davor wird **archiviert**. Ein Freigabe-Workflow kann eine Version **ausstehend** oder
  **abgelehnt** lassen.
- Sie bearbeiten nur **Ihre eigenen Entwürfe** direkt. Um eine andere Version zu ändern, legen Sie **daraus einen
  neuen Entwurf** an: Der neue Entwurf gehört Ihnen, in der Übersetzung, die Sie wählen, und Sie bearbeiten und
  veröffentlichen ihn wie gewohnt.
- Die Seite zeigt eine Übersicht, Filter und eine Karte pro Version mit dem, was Sie damit tun dürfen; eine Aktion, die
  Sie nicht verwenden dürfen, sagt, warum.
- Filter, Reihenfolge und Seite werden in der Adresse festgehalten, sodass ein Link auf die Seite dieselbe Liste zeigt.
- Alles funktioniert ohne JavaScript. Mit JavaScript erhalten Sie zusätzlich **Alle auswählen**, die Anzahl der
  markierten Versionen und die Liste der Versionen in der Bestätigung des Entfernens.

## 1. Die Seite

| Teil | Was er zeigt |
| --- | --- |
| Einleitung | Was Versionen sind und wie aus einer Version ein neuer Entwurf angelegt wird |
| Hinweise | Was die letzte Aktion getan hat (entfernt, kopiert), was sie nicht getan hat und warum, und für einen Redakteur, der das Objekt bearbeiten, aber nicht lesen darf, was dieser hier tun kann |
| Kennzahlen | Alle Versionen, die Anzahl in jedem Status, die Übersetzungen, in denen sie angelegt wurden, Ihre Entwürfe. Eine Statuszahl filtert die Liste |
| Filter | **Status**, **Übersetzung** und **Ersteller** (angezeigt, wenn es mehr als einen gibt) und die **Reihenfolge**: neueste zuerst, älteste zuerst, zuletzt geändert |
| Versionen | Eine Karte pro Version: Nummer, Status, *Aktuelle Version*, *Ihre*, ihre Übersetzungen (die in dieser Version geänderte ist markiert), Ersteller, angelegt und geändert, und die Aktionen |
| Blättern | 10, 25 oder 50 Versionen pro Seite (`admininterface.ini [PaginationSettings]`, Schlüssel `content/history`; Ihre Wahl wird als Präferenz gespeichert) |
| Zwei Versionen vergleichen | Zwei Auswahlfelder (ältere, neuere) und die Sprache; in `admin4` hat jedes Auswahlfeld seine eigene Sprache |
| Untere Leiste | **Zurück**, **Ausgewählte Versionen entfernen** (direkt an Ort und Stelle bestätigt) und ob Sie nach dem Anlegen eines neuen Entwurfs auf der Seite bleiben |

## 2. Die Aktionen einer Version

| Aktion | Angeboten, wenn | Andernfalls sagt die Karte |
| --- | --- | --- |
| **Ansehen** | `content/versionread` die Version erlaubt | Zum Ansehen braucht es die Richtlinie content/versionread |
| **Bearbeiten** | Es Ihr eigener Entwurf ist und Sie das Objekt bearbeiten dürfen | Nur Entwürfe werden bearbeitet, oder der Entwurf gehört jemand anderem: Legen Sie daraus einen neuen Entwurf an |
| **Vergleichen** | Sie die Version lesen dürfen und `content/diff` haben | (nicht angezeigt) |
| **Neuen Entwurf machen** | Sie das Objekt bearbeiten, die Version lesen und eine ihrer Übersetzungen bearbeiten dürfen | Sie dürfen sie nicht lesen, dürfen keine ihrer Übersetzungen bearbeiten, oder es ist ein unberührter Entwurf |
| Zum Entfernen auswählen | Entwurf, archiviert, abgelehnt oder unberührter Entwurf, mit `content/versionremove` | Die veröffentlichte Version und Versionen in einem laufenden Workflow werden nie entfernt |

**Vergleichen** auf einer Karte vergleicht diese Version mit der aktuellen (oder, bei der aktuellen, mit der neuesten
anderen Version, die Sie lesen dürfen). Die beiden Auswahlfelder vergleichen zwei beliebige Versionen. Die
Unterschiede werden über der Liste angezeigt: als Änderungen im Text, als Blockänderungen, als alte oder als neue
Version.

### In einer Sprache oder über Sprachen hinweg vergleichen

Das Vergleichsformular sendet diese Felder an `content/history`:

| Feld | Bedeutung |
| --- | --- |
| `FromVersion`, `ToVersion` | Die ältere und die neuere Version |
| `FromLanguage`, `ToLanguage` | Die Sprache, in der jede Seite gelesen wird. Beide sind streng: Die Seite wird genau in dieser Sprache gelesen |
| `Language` | Eine Sprache für beide Seiten. Sie behält das frühere Verhalten: Fehlt einer Version die Sprache, wird diese Seite in der Ausgangssprache ihrer Version gelesen |

**Ein Vergleich über die Adresse.** `/content/history/<Objekt-ID>/(compare)/<von>-<bis>`, zum Beispiel
`/content/history/57/(compare)/3-5`, öffnet den Vergleich der Versionen 3 und 5 direkt, wie es das Formular tut: ein
Link in einer Benachrichtigungs-Mail oder ein Lesezeichen. Es gelten dieselben Prüfungen (`can_diff` des Objekts, und
nur Versionen, deren Inhalt Sie sehen dürfen); jede Seite wird in der Ausgangssprache ihrer Version gelesen. Alles
andere als zwei mit `-` verbundene Versionsnummern wird ignoriert, und die Seite öffnet sich ohne Vergleich.

Wird nur eines von `FromLanguage` und `ToLanguage` gesendet, füllt `Language` die andere Seite, und diese Seite ist dann
ebenfalls streng. Bekommt eine Seite gar keine Sprache, wird sie in der Ausgangssprache ihrer Version gelesen. Die
Schaltfläche **Vergleichen** einer Karte nennt keine Sprache, also wird jede Seite in ihrer eigenen Ausgangssprache
gelesen. Nur `admin4` hat ein Sprachauswahlfeld je Seite; `admin` und `admin3` senden ein einzelnes `Language`.

**Dieselbe Sprache auf beiden Seiten.** Mit JavaScript lässt `admin4` Sie das Layout über dem Ergebnis umschalten,
unter anderem zwischen den Änderungen im Text (geänderte Wörter in einem Text markiert) und **Nebeneinander** (die
beiden Seiten in zwei Spalten).

**Zwei verschiedene Sprachen.** Zum Beispiel Version 3 auf Englisch gegen Version 3 auf Deutsch. Die beiden Sprachen
werden in zwei Spalten nebeneinander gezeigt, ohne Wörter zu markieren, weil sich eine Übersetzung in jedem Wort von
ihrer Quelle unterscheidet. Jedes Feld eines textartigen Datentyps (Zeichenkette, Text, Rich Text und ähnliche) wird
als **In beiden Sprachen identisch** markiert, wenn beide Seiten denselben Text enthalten (wahrscheinlich ein nicht
übersetztes Feld), und ein Feld, das nicht übersetzbar ist, wird einmal gezeigt und als **Für alle Sprachen
gemeinsam** markiert. Ein Feld eines anderen Datentyps wird nie als identisch markiert. Der Vergleich zweier Sprachen
ruft die Methode `diff()` der Datentypen nicht auf.

**Wenn ein Vergleich abgelehnt wird.** Eine Seite, deren Sprache nicht gelesen werden kann, wird nicht durch eine
andere ersetzt; die Seite nennt die Version und die Sprache und sagt, warum:

| Grund | Ursache |
| --- | --- |
| `language-missing` | Das Objekt hat diese Sprache nicht, oder diese Version hat keine Übersetzung darin |
| `language-denied` | Sie dürfen das Objekt in dieser Sprache nicht lesen |

Nichts wird verglichen, wenn eine der beiden Seiten abgelehnt wird. Eine Sprache, die nicht verfügbar ist, wird nie
aus einer anderen gefüllt, und nur eine bereinigte, gekürzte Form der angefragten Sprache wird protokolliert oder
angezeigt. Werden beide Seiten aus verschiedenen Gründen abgelehnt, nennt die Seite nur den ersten Grund.

## 3. Ein neuer Entwurf aus einer alten Version

1. Suchen Sie die Version (filtern Sie nach dem Status *Archiviert* oder nach Übersetzung).
2. Wählen Sie auf ihrer Karte die Übersetzung, in der der neue Entwurf beginnt, und klicken Sie auf **Neuen Entwurf
   machen**.
3. Ist **Auf dieser Seite bleiben** markiert (die Voreinstellung), sagt die Seite, welcher Entwurf angelegt wurde;
   bearbeiten Sie ihn über seine Karte. Heben Sie die Markierung auf, um den neuen Entwurf sofort im Editor zu öffnen.
4. Veröffentlichen Sie den Entwurf wie gewohnt. Hat das Objekt bereits so viele Versionen, wie die Begrenzung der
   Versionshistorie (`content.ini [VersionManagement]`) erlaubt, wird die älteste archivierte Version entfernt, um
   Platz zu schaffen.

## 4. Versionen entfernen

Markieren Sie die Versionen, öffnen Sie **Ausgewählte Versionen entfernen**, prüfen Sie die Liste der genannten
Versionen und klicken Sie auf **Endgültig entfernen**. Die Seite sagt, welche Versionen entfernt wurden und welche
nicht (zum Beispiel eine ausstehende Version, die zu einem noch laufenden Workflow gehört).

## 5. Zurück

**Zurück** kehrt dorthin zurück, wo Sie die Seite geöffnet haben: zur Bearbeitung, die sie mit **Versionen verwalten**
geöffnet hat, oder zu der Seite, von der Sie kamen. Direkt geöffnet, führt es zum eigenen Ort des Objekts im
Inhaltsbaum, oder bei einem nie veröffentlichten Objekt zum Dashboard. Es öffnet nie eine Bearbeitung, die einen
Entwurf anlegen würde.

## 6. Wer was sieht

Wer das Objekt bearbeiten darf, öffnet seine Versionen, auch ohne eine Leserichtlinie dafür. Ein solcher Redakteur
sieht, was jede Version ist, und darf die veröffentlichte, die archivierten und die abgelehnten Versionen sowie seine
eigenen vergleichen und kopieren; der Entwurf oder die ausstehende Version eines anderen erfordert
`content/versionread`. Die vollständigen Regeln stehen unter [Bearbeitungszugriff auf nie veröffentlichte
Objekte](../bc/6.0/zugriff-auf-entwuerfe.md#die-versionen-eines-solchen-objekts-contenthistory).

## Probleme

| Symptom | Ursache und Lösung |
| --- | --- |
| Kein **Neuen Entwurf machen** bei einer Version | Sie dürfen sie nicht lesen (der Entwurf eines anderen), dürfen keine ihrer Übersetzungen bearbeiten, oder es ist ein unberührter Entwurf; die Karte sagt, was zutrifft |
| „Die Versionen wurden nicht verglichen“ mit einer Sprache | Eine Seite hat eine Sprache verlangt, die das Objekt oder diese Version nicht hat (`language-missing`), oder Sie dürfen sie nicht lesen (`language-denied`); wählen Sie eine andere Sprache |
| Kein **Ausgewählte Versionen entfernen** | Keine Version auf der Seite kann von Ihnen entfernt werden; die Seite sagt über der Liste, warum |
| Eine Version ist nach dem Anlegen eines neuen Entwurfs verschwunden | Die Begrenzung der Versionshistorie war erreicht, und die älteste archivierte Version hat Platz gemacht |
| „Keine Version wurde entfernt“ | Es war nichts markiert |

## Quellen

- View: `kernel/private/classes/views/content/history.php` (`History::canOpen()`, `canSeeVersionContent()`,
  `originURI()`); Liste, Filter und Aktionen: `kernel/classes/expcontenthistorylist.php`
- Templates: `design/admin4/templates/content/history.tpl` (dasselbe in `design/admin` und `design/admin3`),
  `content/history_access_messages.tpl`; das Aussehen steht in `stylesheets/modules/content.css`
- Vergleich je Sprache: `History::sideLocales()`, `comparedSide()`, `compareLayout()` und `languageMarks()` in der
  Ansicht; `design/admin4/templates/content/history.tpl` mit `content/history_compare_side.tpl` und
  `content/history_compare_languages.tpl` (in `design/standard`)
- Tests: `tests/tests/kernel/private/views/ContentHistoryComparedSideTest.php`, `ContentHistoryCompareLanguagesTest.php`,
  `tests/tests/design/AdminContentHistoryCompareTest.php`;
  `tests/tests/kernel/classes/expContentHistoryListTest.php`, `eZContentHistoryAccessTest.php` (ohne
  Datenbank), `eZContentHistoryAccessLiveTest.php`
