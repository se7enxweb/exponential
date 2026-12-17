# Upgrade auf 6.0.15: der Objektcache je Anfrage

Exponential 6.0.15 hält die Zeilen, die eine Anfrage immer wieder liest, für den Rest dieser Anfrage im Speicher: einen
Knoten nach ID, den Hauptknoten eines Objekts, die Zustandsverknüpfungen eines Objekts, eine URL nach ID und einen
Benutzer nach ID. Der Elternknoten eines Knotens (`$node.parent` in einem Template) wird einmal je Knoten geholt. Diese
Seite sagt, was sich für eine bestehende Installation ändert, wie der Cache korrekt bleibt und wie Sie ihn abschalten.

## Kurz gesagt

- **Nichts zu tun.** Der Cache ist standardmäßig an (`site.ini [ContentSettings] RequestObjectCache=enabled`), und die
  Seiten sind Byte für Byte dieselben; nur die Zahl der an die Datenbank geschickten Anweisungen sinkt.
- **Eine Startseite aus Story-Zeilen fragt die Datenbank weit weniger.** Jede Zeile einer solchen Seite las denselben
  Elternknoten, denselben Besitzer und Ersteller, dieselben Zustandsverknüpfungen und dieselben URLs immer wieder:
  `$node.parent.name`, `$node.parent.url_alias` und dergleichen holten den Elternknoten bei jeder Verwendung erneut,
  6- bis 10-mal je Zeile. Gemessen mit jedem gerenderten Cache-Block (wie eine Seite beim ersten Mal und für jeden neuen
  Schlüssel aufgebaut wird):

  | Seite                                                   | Vorher | Nachher |
  |---------------------------------------------------------|-------:|--------:|
  | slash-Startseite (Demo), angemeldetes Mitglied          |    320 |     211 |
  | slash-Startseite (Demo), anonym                         |    308 |     203 |
  | Startseite mit Exponential Layouts (Media-Theme)        |    498 |     389 |
  | dieselbe, mit den Cache-Blöcken der Website wie geliefert |   82 |      57 |

- **Nur MySQL/MariaDB, PostgreSQL und SQLite**, und die darauf aufbauenden Treiber (TiDB, Aurora, CockroachDB,
  YugabyteDB und der Rest der Familie der MySQL- und PostgreSQL-Protokolle). Mit jeder anderen Datenbank bleibt der Cache
  aus.
- **Nichts wird zwischen Anfragen behalten.** Ein persistenter Velocity-Worker beginnt jede Anfrage leer.

## Was behalten wird

| Lesezugriff                                                              | Behalten als                              |
|--------------------------------------------------------------------------|-------------------------------------------|
| `eZContentObjectTreeNode::fetch( $nodeID )` (ein Knoten; jede Sprache, jede Bedingung) | die Zeilen der Anweisung, nach der Anweisung selbst als Schlüssel |
| `eZContentObjectTreeNode::findMainNode( $objectID )`, `eZContentObject::mainNodeID()` | die ID des Hauptknotens des Objekts |
| `eZContentObject::stateIDArray()`, `stateIdentifierArray()`               | die Zustandsverknüpfungen des Objekts     |
| `eZURL::fetch( $id )`, `eZURL::url( $id )`, das Vorabladen der Links der XML-Textausgabe | die `ezurl`-Zeile der ID, gelesen mit einer `IN`-Liste für jede ID eines Textes |
| `eZUser::fetch( $id )` (der Ersteller und der Besitzer einer Version oder eines Objekts) | die `ezuser`-Zeile der Objekt-ID |
| `eZContentObjectTreeNode::fetchParent()`, `$node.parent`                 | der Elternknoten, neben dem Knotenobjekt (eine `WeakMap`), für seine aktuelle Elternknoten-ID |

Behalten werden Datenbankzeilen, nie Objekte (der Elternknoten eines Knotens ist die eine Ausnahme): Jeder Aufrufer
bekommt weiterhin ein eigenes Objekt, daher ändert Code, der ein geholtes Objekt ändert, nicht das, was der nächste
Aufrufer bekommt.

## Wie er korrekt bleibt

Alles Behaltene wird sofort vergessen, wenn:

- die Datenbank einen Schreibzugriff ausführt (`INSERT`, `UPDATE`, `DELETE`, `REPLACE`, DDL), der eine der Tabellen
  nennt, aus denen die Zeilen stammen: `ezcontentobject*`, `ezcontentclass*`, `ezcobj_state*`, `ezurl`,
  `ezurl_object_link`, `ezuser`, `ezcontent_language`, `ezsection`, `eznode_assignment`. Die SQL-Treiber melden jede
  erfolgreiche Anweisung an `eZDBQueryCache::noteWrite()`, das sie weitergibt, gleich in welchem Modus der eigene
  SQL-Abfrage-Cache ist. Schreibzugriffe auf andere Tabellen (die Sitzung, der letzte Besuch, URL-Aliase,
  Benutzereinstellungen, Aufrufzähler) ändern nichts;
- eine Transaktion zurückgerollt wird (Zeilen, die in ihr gelesen wurden, können weg sein);
- die Schreibpfade des Kernels laufen, auch für Code, der auf andere Weise schreibt: `eZContentObject::clearCache()`,
  `eZContentCacheManager::clearObjectViewCache()`, das Veröffentlichen (`setObjectStatusPublished`, `publishNode`), das
  Verschieben, Vertauschen, Verbergen und Wiederanzeigen, das Entfernen von Knoten und Objekten, das Ändern einer Sektion,
  `assignState()`, `eZURL::setIsValid()` und `eZURL::removeByID()`, `updateMainNodeID()`;
- sich die Datenbankverbindung ändert (`eZDB::setInstance()`, ein Test oder ein Skript, das die Datenbank wechselt);
- eine neue Anfrage beginnt (`expKernelServiceScope::DEFAULT_RESET_HOOKS`, Name `objectcache`): unter PHP-FPM, in einem
  persistenten Velocity-Worker und in jeder Anfrage, die ein Warm-up gestellt hat.

Ein Skript, das lange läuft (ein Import, ein Cronjob), sieht seine eigenen Schreibzugriffe sofort, wie oben, und was
andere Prozesse innerhalb von `RequestObjectCacheMaxAge` Sekunden (standardmäßig 30) geschrieben haben: Ein Eintrag, der
älter ist, wird erneut gelesen. Innerhalb einer Webanfrage werden Schreibzugriffe anderer Prozesse bei der nächsten
Anfrage gesehen, wie bei den anderen Speicher-Caches des Kernels (dem Objektcache von `eZContentObject`).

Der Cache hält höchstens `RequestObjectCacheSize` Einträge (standardmäßig 2000); der am längsten nicht verwendete geht
zuerst.

## Einstellungen

`settings/site.ini`, Abschnitt `[ContentSettings]`:

```ini
# enabled (the default) or disabled: read every time, as before 6.0.15
RequestObjectCache=enabled
# at most this many entries; the least recently used one goes first
RequestObjectCacheSize=2000
# an entry older than this many seconds is read again (long scripts)
RequestObjectCacheMaxAge=30
```

Schalten Sie ihn in `settings/override/site.ini.append.php` ab, wenn eine Erweiterung über eine eigene Verbindung,
außerhalb von `eZDB`, in die Tabellen oben schreibt:

```ini
[ContentSettings]
RequestObjectCache=disabled
```

## Für Entwickler von Erweiterungen

- Schreiben Sie über `eZDB` (`$db->query()`, `eZPersistentObject::store()`, `remove()`): Der Cache folgt jedem
  Schreibzugriff.
- Code, der die Datenbank auf andere Weise ändert (eine zweite Verbindung, eine Stored Procedure, die andere Tabellen
  schreibt), ruft danach `expRequestObjectCache::clear()` auf.
- `expRequestObjectCache::$stats` zählt die Treffer, Fehlschläge, Leerungen und Verdrängungen der Anfrage.

## Dateien

- `kernel/classes/exprequestobjectcache.php` (`expRequestObjectCache`)
- `kernel/classes/ezcontentobjecttreenode.php` (`fetch()`, `findMainNode()`, `fetchParent()`, die Schreibpfade)
- `kernel/classes/ezcontentobject.php` (`stateIDArray()`, `stateIdentifierArray()`, `assignState()`, `clearCache()`)
- `kernel/classes/datatypes/ezurl/ezurl.php` (`fetch()`, `url()`, `fetchRowsByIDList()`)
- `kernel/classes/datatypes/ezuser/ezuser.php` (`fetch()`)
- `kernel/classes/datatypes/ezxmltext/ezxmloutputhandler.php` (das Vorabladen der Links)
- `kernel/classes/ezcontentcachemanager.php`, `kernel/content/ezcontentoperationcollection.php` (Schreibpfade)
- `lib/ezdb/classes/ezdbquerycache.php` (`noteWrite()`, `afterRollback()` geben Schreibzugriffe und Rollbacks weiter)
- `kernel/classes/expkernelservicescope.php` (das Zurücksetzen je Anfrage)
- `settings/site.ini`
- Tests: `tests/tests/kernel/classes/expRequestObjectCacheTest.php` (ohne Datenbank),
  `tests/tests/kernel/classes/expRequestObjectCacheDatabaseTest.php` (Gruppe `database`: Veröffentlichen, Verschieben,
  Zustandsänderung, URL-Änderungen und ein Rollback)
