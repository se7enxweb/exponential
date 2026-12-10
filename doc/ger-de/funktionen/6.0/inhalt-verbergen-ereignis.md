# Das Ereignis content/hide und die Filter content/show und content/relocate

Lesen Sie diese Seite, wenn Ihre Erweiterung darauf reagieren muss, dass ein Knoten verborgen oder angezeigt wird
(etwas veröffentlichen, das unter einer verborgenen Seite vorbereitet wurde, jemanden benachrichtigen, einen Cache
füllen), oder wenn sie einen verborgenen Knoten verborgen halten muss, bis etwas anderes erledigt ist. Bisher teilte
die Operation Verbergen den Listenern nur über `content/cache` etwas mit, das Knoten- und Objekt-IDs trägt, aber nicht
den neuen Zustand, und eine Reaktion brauchte einen Workflow an den Triggern `pre_hide`/`post_hide` jeder Site.

## Kurz gesagt

| Name | Art | Argumente | Ausgelöst oder gefragt von |
|---|---|---|---|
| `content/hide` | Ereignis (`ezpEvent::notify()`) | `int $nodeId`, `bool $hidden`: der neue Zustand des Knotens, `false`, wenn er angezeigt wurde | der Operation Verbergen (`content/hide`, `eZContentOperationCollection::changeHideStatus()`) und den Inhaltsjobs Verbergen und Anzeigen (`expContentJobHideSubtree`) |
| `content/relocate` | Filter (`ezpEvent::filter()`) | `true`, der Knoten, der neue Elternknoten | bevor ein Knoten verschoben wird (`eZContentObjectTreeNodeOperations::move()`) oder einen weiteren Ort bekommt (`eZContentOperationCollection::addAssignment()`) |
| `content/show` | Filter (`ezpEvent::filter()`) | `true`, der Knoten (`eZContentObjectTreeNode`) | der Sichtbarkeitsauswahl des Bearbeitungsformulars und dem Inhaltsjob Anzeigen, wenn er angelegt wird und wenn er läuft |

Ohne Listener ändert sich nichts.

## content/hide

Das Ereignis wird einmal je Aufruf ausgelöst, nachdem der Teilbaum aktualisiert und `eZSearch::updateNodeVisibility()`
aufgerufen wurde, und nur, wenn der Knoten existiert. `ezpEvent::notify()` fängt keine Ausnahmen: Ein Listener
behandelt seine Fehler selbst, sonst endet die Anfrage, die den Knoten verborgen hat, mit ihnen.

## content/show

Wird gefragt, bevor ein verborgener Knoten ohne die Operation Verbergen angezeigt wird. Ein Listener, der `false`
zurückgibt, hält den Knoten verborgen:

- das Bearbeitungsformular lässt den Knoten, wie er ist, als wäre "unverändert" gewählt;
- der Inhaltsjob Anzeigen wird beim Anlegen abgelehnt ("The node … is kept hidden: it may not be shown this way.")
  und erneut gefragt, wenn der Worker ihn ausführt.

Nur `false` hält den Knoten verborgen; geben Sie das erste Argument zurück, wenn der Listener keine Meinung hat. Die
Operation Verbergen selbst fragt den Filter nicht: Wer einen Knoten verbergen darf, darf ihn dort auch anzeigen.

Der Worker-Prozess der Inhaltsjobs hängt die Listener der Webanfragen nicht an; deshalb wird der Job Anzeigen auch beim
Anlegen geprüft. Tragen Sie einen Listener für Cronjobs auch in `[RunnableSettings] Listeners[]` ein (siehe
[Zugriffs- und Cache-Filter](zugriffs-und-cache-filter.md)).

## content/relocate

Ein Filter, der gefragt wird, bevor ein Knoten unter einen anderen Elternknoten verschoben wird oder dort einen
weiteren Ort bekommt. Ein Listener, der `false` antwortet, lehnt die Platzierung ab (das Verschieben gibt `false`
zurück, der Ort wird nicht hinzugefügt); ohne Listener ändert sich nichts. Geben Sie das erste Argument zurück, wenn der
Listener keine Meinung hat.

## Einen Listener eintragen

In `extension/<name>/settings/site.ini.append.php`:

```ini
[Event]
Listeners[]=content/hide@myExtVisibility::hidden
Listeners[]=content/show@myExtVisibility::mayShow
```

```php
class myExtVisibility
{
    public static function hidden( $nodeId, $hidden )
    {
        if ( !$hidden )
        {
            // der Knoten ist jetzt sichtbar
        }
    }

    public static function mayShow( $allowed, eZContentObjectTreeNode $node )
    {
        return $allowed;
    }
}
```

## Quellen

- Code: `kernel/content/ezcontentoperationcollection.php` (`changeHideStatus()`, `addAssignment()`),
  `kernel/classes/ezcontentobjecttreenodeoperations.php` (`move()`),
  `kernel/classes/contentjob/expcontentjobhidesubtree.php`, `kernel/private/classes/views/content/edit.php`;
  `settings/site.ini [Event]` nennt die Ereignisse des Kernels.
- Test: `tests/tests/kernel/content/eZContentHideEventTest.php` (Gruppe database).
