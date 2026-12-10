# Aktualisierung auf 6.0.15: Seitenanker

Exponential 6.0.15 bringt Seitenanker: Jede Überschrift und jeder Abschnitt einer Seite kann eine id und einen kleinen
`#`-Link bekommen, sodass ein Besucher direkt auf einen Teil einer Seite verlinken kann und ein angeklickter Link unter
der Kopfzeile der Website hält. Diese Seite sagt, was sich für eine bestehende Installation ändert, die auf die Linie
6.0.15 wechselt, was sich ändert, sobald ein Siteaccess es einschaltet, und was mit einer Rückportierung geschieht,
die eine Website vorher mitgebracht hat.

Referenz der Funktion: [Direkte Links zu Überschriften und Abschnitten](../../funktionen/6.0/page-anchors.md) ·
Anleitung: [Seitenanker](../../anleitungen/seitenanker.md) · Template-Referenz:
[anchors und anchor_id](../../hilfe/designer/vorlagen/anchors.md)

## Kurz gesagt

- **Standardmäßig aus. Nichts ändert sich, bis ein Siteaccess `site.ini [PageAnchorSettings] PageAnchors=enabled`
  setzt.** Ein Siteaccess ohne diese Einstellung sendet seine Seiten Byte für Byte wie vorher.
- Neu im Kernel: die Klasse `expPageAnchors`, die Template-Operatoren `anchors` und `anchor_id`, die Dateien
  `design/standard/stylesheets/exp_anchors.css` und `design/standard/javascript/exp_anchors.js` und der Block
  `site.ini [PageAnchorSettings]`. Keine Datenbankänderung, kein Aktualisierungsschritt.
- Eine **Rückportierung**, die eine Website in ihrer Design-Erweiterung mitgebracht hat, tritt von selbst zurück: Der
  Kernel filtert die Seite, die Rückportierung gibt sie unverändert weiter. Entfernen Sie sie später.

## Inhalt

1. [Was sich ändert](#was-sich-ändert)
2. [Was sich ändert, sobald es eingeschaltet ist](#was-sich-ändert-sobald-es-eingeschaltet-ist)
3. [Was Sie tun](#was-sie-tun)
4. [Eine Rückportierung von vor der Aktualisierung](#eine-rückportierung-von-vor-der-aktualisierung)

## Was sich ändert

- Die Ereignis-Einrichtung des Kernels hängt den Filter für einen Siteaccess, der ihn eingeschaltet hat, an
  `response/preoutput`, nach den Listenern aus `site.ini [Event]` und dem rollenbewussten HTTP-Cache. Ein Siteaccess,
  der ihn nicht eingeschaltet hat, bekommt keinen Listener.
- Die Template-Operatoren `anchors` und `anchor_id` sind für jeden Siteaccess registriert. Eine Erweiterung, die
  Operatoren mit denselben Namen registriert, sollte ihre eigenen umbenennen.
- Die OPML-Gliederung einer Seite (`page_outline`, das Layout opml) verlinkt den Knoten jedes Abschnitts auf
  `seite#anker`, wenn die Seite einen Anker dafür hat. Mit `PageAnchors=enabled` berechnet sie dieselben ids wie die
  Seite.
- Der Klassenname `expPageAnchors` ist vergeben; das Autoload-Array des Kernels führt ihn.

## Was sich ändert, sobald es eingeschaltet ist

Für den Siteaccess, der es einschaltet:

- Überschriften `h1` bis `h4` ohne id bekommen eine, und jede Überschrift bekommt einen `#`-Link hinter ihrem Text;
- Abschnitte und Karten (`section`, `article`, `.card`) ohne id bekommen eine;
- eine Seite mit vier oder mehr Überschriften `h2`/`h3` in `<main>` bekommt eine Liste "On this page", außer bei
  `Toc=disabled`;
- der Kopf der Seite bekommt ein `<link>` auf `exp_anchors.css` und ein `<script>` für `exp_anchors.js`, außer bei
  `InjectAssets=disabled`;
- `html` bekommt `scroll-padding-top` und, ohne reduzierte Bewegung, `scroll-behavior: smooth`.

Ids, die ein Template oder ein Redakteur geschrieben hat, bleiben; keine id der Seite wird wiederholt. Feeds, JSON,
OPML, Downloads, die Layouts print und outline und jede Antwort, die keine HTML-Seite ist, werden nicht angefasst.

## Was Sie tun

Nichts, wenn alles bleiben soll, wie es ist. Zum Einschalten folgen Sie [der Anleitung](../../anleitungen/seitenanker.md):
`PageAnchors=enabled` und `OffsetSelectors` in den Einstellungen des Siteaccess setzen, die Versätze ohne JavaScript im
Design setzen, dann den INI-Cache leeren, Velocity auf jedem Knoten neu starten und die Seiten-Caches leeren (den
Inhaltsansichten-Cache, den HTTP-Cache, Velocitys Antwort-Cache, einen vorgelagerten Cache), damit keine Seite ohne
Anker aus ihnen ausgeliefert wird.

## Eine Rückportierung von vor der Aktualisierung

Eine Website, die Seitenanker auf einem älteren Kernel über eine Kopie der Klasse in ihrer Design-Erweiterung betrieben
hat ([Seitenanker auf einem älteren Kernel](../../anleitungen/seitenanker-auf-aelterem-kernel.md)), braucht bei der
Aktualisierung nichts: Ihr `backportFilter()` gibt die Seite unverändert zurück, sobald `expPageAnchors` existiert, und
der eigene Filter des Kernels erledigt die Arbeit mit denselben Einstellungen. Jede Seite wird einmal gefiltert.

Danach, wenn es passt: die Zeile `[Event] Listeners[]` der Rückportierung aus den Siteaccesses entfernen, ihre Klasse
entfernen und die Autoloads neu erzeugen, `Stylesheet` und `Script` wieder auf die Dateien des Kernels zeigen lassen
(oder die Zeilen weglassen), die INI-Caches leeren und Velocity neu starten.

## Verwandte Seiten

- [Seitenanker](../../anleitungen/seitenanker.md)
- [Seitenanker testen und Fehler suchen](../../anleitungen/seitenanker-testen-und-fehlersuche.md)
- [Aktualisierung](../../UPDATE.md)
