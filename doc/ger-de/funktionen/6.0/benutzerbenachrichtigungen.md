# Benutzerbenachrichtigungen: die Anleitung für Benutzer

Exponential führt für Sie eine Liste von Benachrichtigungen: kurze Meldungen, die Ihnen sagen, dass etwas auf Sie wartet
oder geschehen ist, zum Beispiel eine Aufgabe, die auf Ihre Entscheidung wartet. Sie erscheinen in der **Glocke** in der
Kopfzeile des Designs admin4 und auf einer **Listenseite**. Diese Seite ist für Redakteure und andere Benutzer mit einem
Konto. Administratoren finden die Kanäle, Schalter und die Aufbewahrung in
[Benutzerbenachrichtigungen: die Anleitung für Administratoren](benutzerbenachrichtigungen-administrator.md).

Dies ist eine eigene Funktion, getrennt von den E-Mail-Benachrichtigungen über Inhalte, denen Sie folgen und die Sie unter
**Meine Benachrichtigungseinstellungen** einrichten; siehe [Benachrichtigungen: die Anleitung für Benutzer](benachrichtigungen.md).

Sie brauchen eine Rolle, die die Richtlinie `usernotification/use` gibt. Ohne sie sehen Sie weder die Glocke noch die
Listenseite; fragen Sie Ihren Administrator. Die Glocke braucht außerdem das Recht, die Feeds der Administration
aufzurufen (`ezjscore/call`, unbeschränkt oder beschränkt auf eine Funktionsliste, die `usernotification` enthält); ohne
es bleibt die Glocke leer.

## Die Glocke

Die Glocke ist die runde Schaltfläche in der Kopfzeile, vor dem Benutzermenü. Sie zeigt ein Abzeichen mit der Zahl der
ungelesenen Benachrichtigungen. Die Zahl wird nicht mit der Seite gezeichnet, sondern geladen, wenn die Seite gezeichnet
wird, und jedes Mal, wenn Sie das Feld öffnen; sie kann daher einen Moment verspätet sein. Ihr Name für einen
Bildschirmleser enthält die Zahl („Benachrichtigungen: 3 neu“, oder nur „Benachrichtigungen“, wenn nichts ungelesen ist);
das Abzeichen selbst ist für Bildschirmleser verborgen, damit die Zahl nicht zweimal vorgelesen wird.

Ohne JavaScript ist die Glocke ein einfacher Link auf die Listenseite.

### Das Feld

Klicken Sie auf die Glocke, oder drücken Sie auf ihr die Eingabetaste oder die Leertaste, um das Feld zu öffnen. Mit der
Tastatur:

| Taste | Was sie tut |
|---|---|
| Pfeil nach unten auf der Glocke | öffnet das Feld und geht zu seinem ersten Eintrag |
| Pfeil nach unten, Pfeil nach oben | nächster und vorheriger Eintrag |
| Pos1, Ende | erster und letzter Eintrag |
| Escape | schließt das Feld und gibt den Fokus an die Glocke zurück |

Das Feld zeigt die neuesten **ungelesenen** Benachrichtigungen, die neueste zuerst (bis zu acht). Jeder Eintrag hat den
Titel der Benachrichtigung und darunter ihren Typ und ihr Datum. Das Feld endet mit einem Link **Alle
Benachrichtigungen**. Wenn nichts ungelesen ist, sagt es „Keine neuen Benachrichtigungen“.

### Einen Eintrag öffnen markiert ihn als gelesen

Ein Eintrag ist ein Link auf die View `usernotification/open`. Folgen Sie ihm, wird die Benachrichtigung als gelesen
markiert, und Sie kommen an den Ort, um den es geht, zum Beispiel die Aufgabe. Hat die Benachrichtigung keinen Ort, an den
sie führt (siehe unten), landen Sie stattdessen auf der Listenseite. Die Benachrichtigung eines anderen Benutzers können
Sie nicht öffnen: Ihre Adresse antwortet „nicht gefunden“, genau wie eine unbekannte.

Weil das Feld nur ungelesene Benachrichtigungen zeigt, verlässt ein Eintrag das Feld, sobald Sie ihn geöffnet haben.

## Einmalige Browser-Hinweise

Bei manchen Typen (das braucht JavaScript, wie die Zahl der Glocke) erscheint ein Hinweis oben auf der nächsten
Administrationsseite, die Sie nach dem Eintreffen der Benachrichtigung öffnen, unterhalb der Kopfzeile. Er wird
Bildschirmlesern höflich angesagt und nimmt nicht den Fokus. Jeder Hinweis ist ein Link (wenn er einen Ort hat, an den er
führt) oder einfacher Text, mit einer Schaltfläche **Schließen**, die ihn entfernt und den Fokus zum nächsten Hinweis
oder zur Glocke bewegt.

Ein Hinweis wird **einmal** gezeigt: Die Seite, die ihn zeigt, nimmt ihn, daher steht er nicht auf der nächsten Seite,
und er wird nicht wieder gezeigt, nachdem Sie ihn geschlossen haben. Höchstens drei werden auf einmal gezeigt (der
Administrator kann das ändern). Die Benachrichtigung selbst bleibt in der Glocke und in der Liste; ein Hinweis, der
verschwindet, bedeutet nur, dass Sie den Hinweis gesehen haben.

## Die Listenseite

Öffnen Sie **Alle Benachrichtigungen** im Feld, oder gehen Sie auf `/usernotification/list`. Die Seite zeigt alle Ihre
Benachrichtigungen, die neueste zuerst, mit einer Seitengröße wie bei den anderen Listen der Administration (10, 25 oder
50, die Einstellung, die Sie dort verwenden). Jede Zeile zeigt:

- einen Status, **Neu** (ungelesen) oder **Gelesen**,
- den Titel (ein Link, wenn die Benachrichtigung einen Ort hat, an den sie führt) und ihren Typ,
- den Text und das Datum,
- die Aktionen für diese Zeile.

### Filter

| Filter | Auswahl |
|---|---|
| Typ | **Alle Typen**, oder einer der Benachrichtigungstypen der Website |
| Status | **Alle**, **Ungelesen** oder **Gelesen** |
| Von, Bis | ein Datumsbereich; der Tag in **Bis** ist ganz eingeschlossen |

Drücken Sie **Filter anwenden**. Der Filter ist Teil der Adresse (zum Beispiel `/usernotification/list/(state)/unread`),
daher können Sie ihn als Lesezeichen speichern. Ein ungültiges Datum wird ignoriert. Ohne Treffer sagt die Seite „Keine
Benachrichtigungen gefunden“.

### Aktionen in einer Zeile

- **Als gelesen markieren** und **Als ungelesen markieren** ändern den Status dieser einen Benachrichtigung.
- **Löschen** entfernt diese Benachrichtigung aus Ihrer Liste, nach einer Bestätigung („Diese Benachrichtigung
  löschen?“). Sie lässt sich nicht zurückholen. Es betrifft nur Ihre eigene Kopie.

Nach jeder Aktion kehrt die Seite zur selben Liste mit denselben Filtern zurück.

### Alle als gelesen markieren

**Alle als gelesen markieren** markiert jede ungelesene Benachrichtigung als gelesen, die zum Filter **Typ** der Seite
passt. Es **ignoriert den Status und den Datumsbereich (Von, Bis)**: Wenn Sie nach einem Datum oder nach **Gelesen**
gefiltert haben, erreicht es trotzdem Ihre Benachrichtigungen außerhalb dieses Bereichs. Mit **Alle Typen** markiert es
alles, was Sie haben. Es ändert nur Ihre eigenen Benachrichtigungen und löscht nichts.

## Wenn der Inhalt weg ist oder Sie ihn nicht mehr lesen dürfen

Eine Benachrichtigung kann sich auf einen Inhalt beziehen. Wurde dieser Inhalt gelöscht (oder liegt er im Papierkorb),
oder dürfen Sie ihn nicht mehr lesen, bleibt die Benachrichtigung in der Liste, ihr Text sagt es („Der Inhalt existiert
nicht mehr.“ oder „Sie dürfen diesen Inhalt nicht mehr lesen.“), und sie hat keinen Link. Öffnen Sie sie aus der Glocke,
wird sie als gelesen markiert, und die Listenseite erscheint.

## Was die Workflow-Benachrichtigungen bedeuten

Wenn die Workflow-Erweiterung (expworkflow) aktiv ist, verschickt sie diese Benachrichtigungen. Das bestehende
Kollaborationselement und seine Mail bleiben unverändert; die Benachrichtigung kommt hinzu.

| Benachrichtigung | Bedeutung | Wer sie bekommt |
|---|---|---|
| Aufgabe wartet | Ein Inhalt ist in eine Stufe gekommen, die auf eine Entscheidung von Ihnen wartet. Der Link öffnet die Aufgabe. | die Personen, die der Stufe zugewiesen sind |
| Registrierung wartet | Ein neues Konto wartet auf Freigabe. Der Text nennt keine Person. | die Personen, die der Freigabestufe zugewiesen sind |
| Timer abgelaufen | Ein Timer hat eine Instanz aus einer wartenden Stufe weiterbewegt. Der Text nennt die Stufe und den Workflow. | die Personen, die der verlassenen Stufe zugewiesen sind |
| Anfrage abgelehnt | Ein Workflow hat etwas abgelehnt, worum Sie gebeten haben, zum Beispiel ein Löschen, weil er seine geschlossene Stufe erreicht hat. Der Text nennt die Operation und den Inhalt. | die Person, die gefragt hat |

Eine Ablehnung, die Sie sofort auf der Seite sehen, an der Sie gearbeitet haben, wird nicht noch einmal als
Benachrichtigung geschickt; eine, die später entschieden wird, ohne dass Sie angemeldet sind, schon.

Andere Erweiterungen können eigene Typen hinzufügen; sie erscheinen im Filter **Typ**.

## Warum eine Benachrichtigung fehlen kann

- **Sie haben keine Richtlinie `usernotification/use`.** Dann gibt es keine Glocke und keine Listenseite. Nachdem die
  Rolle geändert wurde, braucht die Kopfzeile vielleicht ein Leeren des Caches, bevor die Glocke erscheint.
- **Die Website hat den Typ nicht für die gespeicherte Liste abonniert.** Der Administrator wählt je Typ, welche Kanäle
  er verwendet (`system` speichert ihn für die Glocke und die Liste; `browser` zeigt den einmaligen Hinweis). Ein Typ, der
  nur an E-Mail oder an das Protokoll geht, erreicht Ihre Liste nie.
- **Die E-Mail wurde übersprungen.** Die gespeicherte Benachrichtigung steht trotzdem in Ihrer Liste. Eine Mail wird nicht
  verschickt, wenn Ihr Konto deaktiviert ist, keine E-Mail-Adresse hat, eine Adresse auf einer reservierten Testdomain
  hat (etwa `.invalid`, `.test`, `.example`, `.localhost`), oder wenn Ihre E-Mail-Einstellungen diese Mailkategorie
  ablehnen.
- **Sie haben es selbst getan.** Wer ein Ereignis auslöst, wird standardmäßig nicht darüber benachrichtigt. Eine
  Aufgabe, die Sie selbst in eine Stufe einreichen, die Sie prüfen, benachrichtigt Sie nicht.
- **Die Benachrichtigung wurde aufgeräumt.** Eine tägliche Aufräumung löscht gelesene Benachrichtigungen nach 90 Tagen
  und jede Benachrichtigung nach 365 Tagen, sofern Ihr Administrator diese Werte nicht geändert oder abgeschaltet hat.
- **Sie haben sie gelöscht.** Löschen entfernt sie endgültig.
- **Ein Filter verbirgt sie.** Prüfen Sie die Filter Typ, Status und Datum der Listenseite; **Alle Typen**, **Alle** und
  leere Daten zeigen alles.
- **Der Inhalt ist weg.** Die Benachrichtigung ist da, aber ohne Link (siehe oben); sie fehlt nicht.
- **Ein Browser-Hinweis wurde auf einer anderen Seite oder in einem anderen Fenster gezeigt**, und Sie haben ihn nicht
  gesehen. Die Benachrichtigung selbst steht weiter in der Glocke und in der Liste.

## Verwandte Seiten

- [Benutzerbenachrichtigungen: die Anleitung für Administratoren](benutzerbenachrichtigungen-administrator.md)
- [Benachrichtigungen: die Anleitung für Benutzer](benachrichtigungen.md), die E-Mail-Benachrichtigungen über Inhalte,
  denen Sie folgen
- [Das Design admin4](admin4-design.md), die Elemente der Kopfzeile
