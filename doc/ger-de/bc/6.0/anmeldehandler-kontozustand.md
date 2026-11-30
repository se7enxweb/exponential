# Anmeldehandler beachten den Zustand des Kontos

`site.ini [UserSettings] LoginHandler[]` darf neben `standard` weitere Handler nennen. Der Standard-Handler weist ein
Konto ab, das deaktiviert ist, nach zu vielen fehlgeschlagenen Anmeldungen gesperrt ist oder keinen Datensatz mit
Kontoeinstellungen hat. Ein Handler, der das Passwort anderswo prüft (in einem Verzeichnisdienst, in einer
Textdatei), meldete das Konto an, ohne diesen Zustand anzusehen: Ein Administrator konnte ein Konto deaktivieren, und
sein Inhaber meldete sich über den anderen Handler trotzdem an.

## Wer betroffen ist

Websites, die `LDAP` oder `textfile` in `LoginHandler[]` führen. Websites nur mit `standard` (und dem
Zwei-Faktor-Handler) merken keinen Unterschied.

## LDAP (`LoginHandler[]=LDAP`)

Nachdem der Verzeichnisdienst die Zugangsdaten des Benutzers angenommen hat, prüft der Handler das Konto, das er
anmelden will (`eZUser::accountCanSignIn()`, protected):

- sein Inhaltsobjekt existiert und ist veröffentlicht;
- sein Datensatz in `ezuser_setting` existiert und ist aktiviert;
- es ist nicht durch fehlgeschlagene Anmeldungen gesperrt (`eZUser::isEnabledAfterFailedLogin()`, `TrustedIPList[]`
  und `MaxNumberOfFailedLogin` wirken also wie beim Standard-Handler).

Für ein bestehendes Konto läuft die Prüfung vor der Gruppenzuordnung und bevor das Konto aus dem Verzeichnis
aktualisiert wird; für ein neues Konto läuft sie, nachdem es angelegt wurde.

Eine abgewiesene Anmeldung verhält sich wie eine abgewiesene Standard-Anmeldung:

- der Handler gibt `false` zurück, die Session bleibt anonym;
- die Login-Ansicht zeigt ihre Warnung zum Konto (`$GLOBALS['eZFailedLoginAttemptUserID']`);
- der Zähler der fehlgeschlagenen Versuche steigt um eins (nicht bei einem deaktivierten Konto, einer
  vertrauenswürdigen Adresse oder `MaxNumberOfFailedLogin=0`, wie beim Standard-Handler);
- eine Warnung mit der Benutzer-ID geht ins Debug-Log;
- ein bestehendes Konto wird nicht aktualisiert: Name, E-Mail-Adresse und Gruppenzuordnung bleiben, wie sie waren.

Ein Konto ohne Einstellungsdatensatz gilt auf jedem Weg dieses Handlers als nicht aktiviert, auch wenn das
eingegebene Passwort zu einem lokalen Passwort-Hash passt; vorher brach dieser Weg die Anfrage mit einem Fehler ab.

## Textdatei (`LoginHandler[]=textfile`)

Der Handler wendet dieselbe Prüfung (`eZUser::accountCanSignIn()`) und dieselbe Abweisung an wie der LDAP-Handler.

- Ein bestehendes Konto wird geprüft, nachdem die Textdatei das Passwort angenommen hat und bevor etwas geschrieben
  wird: Ein abgewiesenes Konto wird nicht aus der Datei aktualisiert (Name, E-Mail-Adresse, Gruppenzuordnung bleiben).
- Ein neues Konto wird zuerst angelegt und veröffentlicht; angemeldet wird es (letzter Besuch, Session, Zurücksetzen
  des Fehlversuchszählers) erst, nachdem diese Transaktion bestätigt ist und die Prüfung bestanden wurde. Vorher wurde
  die Session innerhalb der offenen Transaktion geändert, bevor die Veröffentlichung lief. Lässt die Veröffentlichung
  das Konto unbrauchbar zurück (etwa wegen eines schon vorhandenen, deaktivierten Einstellungsdatensatzes), wird die
  Anmeldung abgewiesen, und das Konto bleibt so, wie die Veröffentlichung es hinterlassen hat.
- Ein Konto ohne Einstellungsdatensatz gilt auf jedem Weg als nicht aktiviert, auch wenn das eingegebene Passwort zu
  einem lokalen Passwort-Hash passt; vorher brach dieser Weg die Anfrage mit einem Fehler ab.

## Alter Hash (`password_hash_type=4`)

Beide Handler schickten das eingegebene Passwort an MySQL (`PASSWORD('...')`), um ein Konto mit einem Hash vom alten
MySQL-Typ zu prüfen. Die Abfrage ist entfernt: Sie schrieb das Passwort in den Abfragetext (Query-Log, Slow-Log,
Debug-Ausgabe) und scheitert auf MySQL-Versionen, die die Funktion nicht mehr haben. Die Handler stellen jetzt auf
jeder Datenbank dieselbe Abfrage und prüfen einen solchen Hash nicht lokal.

- Die Konten finden: `SELECT contentobject_id, login FROM ezuser WHERE password_hash_type=4`.
- Über den Standard-Handler, der in der vorgegebenen Kette zuerst steht, funktionieren sie weiter; seine Prüfung ist
  unverändert.
- Für diese beiden Handler entscheidet der Verzeichnisdienst (LDAP) oder die Textdatei: Das Konto wird nur angemeldet,
  wenn sie die eingegebenen Zugangsdaten annehmen. Ist der Verzeichnisdienst aus oder steht in der Textdatei ein
  anderes Passwort, wird die Anmeldung abgewiesen.
- Eine Anmeldung über den Verzeichnisdienst oder die Textdatei ersetzt den lokalen Hash durch einen leeren.

## Passwort-Platzhalter

Das Bearbeitungsformular eines Benutzerkontos schickt für beide Passwortfelder den Wert `_ezpassword`, wenn das
Passwort nicht geändert werden soll. Er wurde für jedes Konto angenommen, auch für eines, das gerade erst angelegt
wurde: eine Registrierung, ein neuer Benutzer in der Administration oder ein Konto, das nur als Entwurf existiert.
Wurde dort der Platzhalter geschickt, wurde er ohne Prüfung der Passwortregeln als Passwort des neuen Kontos
gespeichert.

Jetzt wird der Platzhalter nur für ein bereits gespeichertes Konto angenommen (eine Zeile in `ezuser` mit Login). Bei
einem neuen Konto wird er mit „The password cannot be empty.“ abgewiesen, unabhängig von `MinPasswordLength` und
`GeneratePasswordIfEmpty`. Gespeicherte Konten funktionieren wie bisher, auch Verzeichnis- und Textdatei-Konten mit
leerem lokalem Passwort-Hash: Beim Bearbeiten behalten sie den Platzhalter und bekommen kein lokales Passwort.

## Verschieben von Knoten

Das Verschieben eines Knotens ändert die Gruppen und damit die Rollen jedes Kontos darunter. Die zwischengespeicherten
Rechte dieser Konten (`[RoleSettings] EnableCaching=true`) blieben nach dem Verschieben einer Benutzergruppe gültig,
bis der Cache von selbst ablief; die Mitglieder behielten also die Rechte der alten übergeordneten Gruppe. Außerdem
lief das Leeren für ein verschobenes Konto, bevor das Verschieben bestätigt war, sodass eine Anfrage dazwischen den
Cache aus dem alten Baum neu aufbauen konnte.

Jetzt lässt `eZContentObjectTreeNodeOperations::move()` die zwischengespeicherten Rechte ablaufen, nachdem das
Verschieben bestätigt ist: Der Cache eines verschobenen Kontos wird geleert, und wenn ein verschobener Knoten, der
selbst kein Konto ist, irgendwo darunter mindestens ein Konto enthält, läuft der Rechte-Cache aller Benutzer ab. Ein
abgewiesenes oder zurückgerolltes Verschieben lässt nichts ablaufen, ebenso wenig das Verschieben eines Knotens ohne
Konten. Es ist nichts einzustellen; nach einem großen Verschieben baut die nächste Anfrage jedes Benutzers ihren Cache
einmal neu auf.

## Was Sie prüfen sollten

- Konten, die sich über den Verzeichnisdienst oder die Textdatei anmelden sollen, sind aktiviert (Administration,
  Kontoeinstellungen des Benutzers), und jedes hat einen Einstellungsdatensatz. Konten, die ein Import oder eine
  Migration ohne diesen Datensatz angelegt hat, können sich nicht mehr anmelden; legen Sie den Datensatz (aktiviert)
  für die an, die es sollen.
- Ist `MaxNumberOfFailedLogin` gesetzt, ist ein Verzeichniskonto, das den Wert überschritten hat, jetzt wie jedes
  andere Konto gesperrt, bis ein Administrator den Zähler zurücksetzt oder es wieder aktiviert.
- Nach dem Verschieben einer Benutzergruppe haben ihre Mitglieder bei ihrer nächsten Anfrage die Rechte der neuen
  übergeordneten Gruppe.
