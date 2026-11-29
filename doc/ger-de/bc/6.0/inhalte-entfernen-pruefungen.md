# Inhalte entfernen: Rechte- und Zählprüfungen

Lesen Sie diese Seite, wenn Sie eine Installation auf 6.0.15 aktualisieren, wenn Sie Rollen eine eingeschränkte
`content/remove`-Richtlinie geben, wenn Sie `design:node/removeobject.tpl` überschreiben oder wenn Sie
`eZContentObjectTreeNode::removeSubtrees()` aus eigenem Code aufrufen.

## Was sich geändert hat

- **Eine eingeschränkte `content/remove`-Richtlinie gilt auch beim bestätigten Entfernen, nicht nur auf der
  Bestätigungsseite.** Bisher lief die Prüfung nur, während die Angaben zum Entfernen für die Anzeige gesammelt wurden.
  Ein bestätigtes Entfernen eines Eintrags, dessen Teilbaum die Richtlinie nicht ganz abdeckt, konnte trotzdem
  durchgehen. Jetzt fragt die Ansicht zuerst die Angaben zum Entfernen ab und zeigt die Bestätigungsseite erneut, statt
  zu entfernen; `removeSubtrees()` überspringt einen solchen Eintrag und schreibt eine Warnung mit seiner Knoten-ID. Es
  gibt weiterhin `true` zurück.
- **Die Standardseite zum Entfernen nennt die Ablehnung.** Darf der Benutzer nicht alles entfernen, zeigt sie
  „Unzureichende Rechte“ und deaktiviert die Schaltfläche Bestätigen.
- **Die Anzahl der Unterelemente umfasst, was der Benutzer nicht lesen kann.** Die Zahlen der Bestätigung
  (`child_count`, `total_child_count` und die Prüfung gegen `MaxNodesRemoveSubtree`) kommen aus einer Abfrage ohne
  Rechte-, Sichtbarkeits- oder Sprachfilter. Das Entfernen aus der Liste der Platzierungen fragt ebenfalls nach, sobald
  irgendein Knoten darunter liegt, lesbar oder nicht.
- **Das Kontrollkästchen „In den Papierkorb verschieben“ entfällt, wenn nichts in den Papierkorb ginge.** Die Zahl
  dahinter (`subtreeSoleNodeCount()`) zählte über den ganzen Baum, sodass das Kästchen auch beim Entfernen nur
  zusätzlicher Platzierungen erschien. Sie zählt jetzt den ausgewählten Teilbaum. Ein Objekt, dessen Platzierungen alle
  ausgewählt sind, zählt als eines, das in den Papierkorb geht.
- **Das Entfernen eines Teilbaums entfernt auch Objekte, die nicht in die Sprachen des Siteaccess übersetzt sind**,
  auch in einem Siteaccess mit `ShowUntranslatedObjects` deaktiviert. Bisher wurden solche Objekte abgelehnt oder ohne
  Knoten zurückgelassen.
- **Eine veraltete Knoten-ID in der Auswahl** setzt die Zahl der umgekehrten Beziehungen der anderen Einträge nicht
  mehr auf 0.

## Wer betroffen ist

- Rollen mit einer nach Klasse, Sektion, Teilbaum oder Besitzer eingeschränkten `content/remove`-Richtlinie. Entfernen,
  das bisher fälschlich angenommen wurde, wird jetzt abgelehnt.
- Templates und Erweiterungen, die die Angaben zum Entfernen lesen: `child_count` und `total_child_count` können höher
  sein als bisher, und `move_to_trash` ist jetzt dort `false`, wo es vorher `true` war.
- Overrides von `design:node/removeobject.tpl`. Das Standarddesign übergibt `disabled` an die Schaltfläche Bestätigen,
  wenn `remove_info.can_remove_all` `false` ist; ein Override, der das nicht beachtet, kann trotzdem nicht entfernen,
  nennt aber keinen Grund.
- Code, der `removeSubtrees()` aufruft und eine Rückgabe `true` als „alles wurde entfernt“ verstand.

## Was Sie beim Aktualisieren prüfen

1. Melden Sie sich als Benutzer mit eingeschränkter Entfernen-Richtlinie an und versuchen Sie, einen Teilbaum zu
   entfernen, den die Richtlinie nur teilweise abdeckt. Die Seite muss die Ablehnung nennen, und die Schaltfläche
   Bestätigen muss deaktiviert sein.
2. Prüfen Sie die Bestätigung zum Entfernen eines Baums mit Elementen, die der Benutzer nicht lesen kann: Die Zahlen
   müssen sie enthalten.
3. Entfernen Sie nur eine zusätzliche Platzierung: Das Kontrollkästchen „In den Papierkorb verschieben“ darf nicht
   erscheinen.
4. Vergleichen Sie Ihre Einstellung `MaxNodesRemoveSubtree` mit den neuen Zahlen; sie kann jetzt früher greifen.
5. Gleichen Sie Overrides von `node/removeobject.tpl` mit dem Standardtemplate ab.
6. Leeren Sie die Caches für Templates und Template-Overrides.

## Code

- Neu: `eZContentObjectTreeNode::subtreeTotalNodeCount()` gibt die Zahl der Knoten unter dem Knoten als `int` zurück,
  ohne Rechte-, Sichtbarkeits- oder Sprachfilter.
- Geändert: `subtreeSoleNodeCount()` liest Pfad und Tiefe aus dem Knoten selbst, führt eine Abfrage aus und gibt einen
  `int` zurück.
- Geändert: `reverseRelatedCount()` überspringt Knoten-IDs, die es nicht mehr gibt, und gibt `0` zurück, wenn keine
  übrig bleibt.
- Geändert: `removeSubtrees()` wie oben beschrieben; das Array mit den Angaben behält seine Schlüssel,
  `real_child_count` seine Bedeutung.
- Geändert: `kernel/private/classes/views/content/removeobject.php`, `action.php` und
  `design/standard/templates/node/removeobject.tpl`.
