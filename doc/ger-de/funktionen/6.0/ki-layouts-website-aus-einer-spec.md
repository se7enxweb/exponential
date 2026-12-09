# Layouts und ganze Websites aus einer Spec, mit oder ohne KI

Diese Seite ist für Website-Bauer, Administratoren und Entwickler, die eine Seite oder eine ganze Website in einer
Datei beschreiben und von Exponential bauen lassen wollen: von Hand, aus einem Skript, aus dem Export einer anderen
Website oder mit einem Assistenten. Sie erklärt die vier Ebenen der Funktion, wie jede ganz ohne KI arbeitet, das
Sicherheitsmodell und die Konsolenbefehle. Hinzugefügt am 2026-12-09.

Die Referenzen liegen in explayouts_core (in einer Installation: `extension/explayouts_core/doc/`): [die Layout-Spec](https://github.com/se7enxweb/explayouts_core/blob/main/doc/SPEC.ger-DE.md),
[der Layout-Spec-Dienst](https://github.com/se7enxweb/explayouts_core/blob/main/doc/SPEC_SERVICE.ger-DE.md) und
[die Site-Spec](https://github.com/se7enxweb/explayouts_core/blob/main/doc/SITE_SPEC.ger-DE.md).

## Die Idee in einem Absatz

Eine **Spec** ist eine JSON-Datei, die sagt, was es geben soll: die Blöcke in den Zonen eines Layouts (eine
*Layout-Spec*) oder einen Inhaltsbaum, seine Layouts, die Regeln, die sie zeigen, und einige Einstellungen (eine
*Site-Spec*). Exponential prüft jede Spec gegen die Installation, zeigt, was sie ändern würde, schreibt zuerst
Entwürfe, veröffentlicht auf Wunsch und hält jeden Schritt fest. Wer die Datei geschrieben hat, spielt keine Rolle:
Dieselben Prüfungen laufen für eine Spec von Hand, aus einem Skript, aus einem Export oder von einem Assistenten. KI
ist ein möglicher Weg, die Datei zu schreiben; das System darum herum braucht nie KI, um eine Website zu bauen, zu
pflegen, zu betreuen oder zu erweitern.

## Die vier Ebenen

| Ebene | Was sie bringt | Wo | Braucht KI |
|---|---|---|---|
| 1. Layout-Specs | Das Format der Layout-Spec (`exponential-layouts-spec`, Version 1) mit JSON Schema und Prüfer; ein Dienst, der nur **Entwürfe** von Layouts ändert, mit Historie, Rückgängig und Wiederholen, einem Schreiber zur Zeit, einem Diff bei jedem Probelauf und einem ausdrücklichen Veröffentlichungsschritt; die Konsolenbefehle `exp:layouts:*` | explayouts_core | nein |
| 2. Werkzeuge für Agenten | Derselbe Dienst als Werkzeuge für MCP-Clients (das tron-Programm von explayouts_core) und ein Inhaltsdienst, der Inhalte als Entwürfe anlegt und ändert und in einem eigenen Schritt veröffentlicht | explayouts_core, tron | nein (ein MCP-Client ist optional) |
| 3. Das Eingabefeld für Anweisungen | Ein Bereich im Layout-Editor, in dem ein Redakteur eine Änderung in Worten beschreibt; der Assistent schlägt eine Layout-Spec vor, der Dienst prüft sie und schreibt sie in den Entwurf, der Redakteur sieht sie durch, macht sie rückgängig oder veröffentlicht | expai, explayouts_ui_api | ja, und es ist optional |
| 4. Site-Specs | Eine ganze Website aus einer Datei: Inhaltsbaum, Layouts, Regeln und Einstellungen; `exp:layouts:spec validate`, `plan`, `apply`, `export`; die Installer der 7x- und CJW-Site-Pakete wenden eine Spec direkt nach der Installation an | explayouts_core, die Installer der Site-Pakete | nein |

Jede Ebene baut auf der darunter auf und fügt nichts hinzu, dem die untere Ebene vertrauen müsste. Schalten Sie die
Ebenen 2 und 3 ab, arbeiten die Ebenen 1 und 4 genau gleich.

```
  ein Mensch       ein Skript       ein Export        ein Assistent (optional)
      \                |                |                  /
       +-------- eine Spec-Datei (JSON, versioniert, JSON Schema) --------+
                                 |
          validate -> plan (Diff, nichts geschrieben) -> apply (Entwürfe) -> publish
                                 |
      Inhaltsdienst       Layout-Spec-Dienst       Regeln          site.ini eines Siteaccess
   (zuerst Entwürfe)     (Entwürfe, Historie)   (aus bis zur      (nur mit --publish)
                                                Veröffentlichung)
```

## Wie KI optional bleibt

- **Die Spec ist die Schnittstelle.** Alles, was ein Assistent tun kann, endet in einer Spec-Datei oder einem
  Dienstaufruf, den ein Mensch auf der Konsole genauso machen kann. Es gibt keinen Schritt, den nur ein Assistent
  gehen kann.
- **Kein Anbieter, kein Unterschied.** Ohne KI-Anbieter (oder ohne expai) wird das Eingabefeld für Anweisungen nicht
  angeboten. Alle Konsolenbefehle, die Installer und die Dienste arbeiten wie bisher.
- **Nichts gilt, weil jemand Bestimmtes es geschrieben hat.** Eine Spec eines Assistenten durchläuft denselben
  Prüfer, dieselben Richtlinien und dieselben Grenzen wie eine von Hand geschriebene. Ein Assistent bekommt keine
  zusätzlichen Rechte.
- **Menschen veröffentlichen.** Änderungen landen als Entwürfe. Live gehen ist ein ausdrücklicher Schritt: ein Mensch
  im Editor oder ein Befehl mit `--publish`, ausgeführt von jemandem, der veröffentlichen darf.

## Sicherheitsmodell

- **Richtlinien eines benannten Benutzers.** Jeder Schreibvorgang läuft als Benutzer, dessen Richtlinien wie in der
  Administrationsoberfläche geprüft werden: Inhalte anlegen und bearbeiten, `explayouts_ui_api/edit` für Layouts und
  Regeln. Die Konsole nennt den Benutzer mit `--as=<Login>` (Standard `admin`); die Installer nehmen den Administrator
  der neuen Installation.
- **Zuerst Entwürfe.** Inhalte werden als Entwürfe geschrieben, Layouts in ihre Entwürfe, neue Regeln ausgeschaltet,
  Einstellungen gar nicht, bis `--publish` (oder ein Mensch im Editor) veröffentlicht. Ein Layout über den Dienst zu
  veröffentlichen ist nur den Kanälen von `[SpecSettings] PublishChannels[]` in `explayouts.ini` erlaubt.
- **Positivlisten.** Reiner Text nimmt kein Markup und keine Steuerzeichen; Rich Text geht durch eine Positivliste
  von Elementen und Attributen; Links nehmen nur `http`, `https`, `mailto`, `tel`, Pfade und Anker; Raw-HTML-Blöcke
  werden abgelehnt, solange der Administrator sie nicht erlaubt; Website-Einstellungen sind auf den Website-Namen und
  vier Metadaten beschränkt; Benutzerkonten entstehen nie aus einer Spec (`[SiteSpecSettings] DeniedClasses[]`).
- **Zuerst als Ganzes geprüft.** Eine Spec mit irgendeinem Fehler ändert nichts. Jeder Fehler nennt seine Stelle in
  der Datei mit einem JSON Pointer.
- **Grenzen.** Größe einer Spec, Zahl der Einträge, Layouts, Regeln und Blöcke, Tiefe des Baums, Größe eines Werts:
  `[SpecSettings]` und `[SiteSpecSettings]` in `explayouts.ini`.
- **Idempotent und additiv.** Inhalte werden über die Remote-ID gefunden, Layouts über die Kennung, Regeln über Layout
  und Ziele. Ein zweiter Lauf derselben Spec ändert nichts; eine Spec entfernt nie, was sie nicht nennt.
- **Festgehalten.** Jede Layoutänderung steht in der Historie des Layouts (Rückgängig, Wiederholen) und im
  Prüfprotokoll (`data.explayouts_core.spec.change`); jede Inhaltsänderung in den Audit-Ereignissen des
  Inhaltsdienstes; jeder Lauf einer Site-Spec in `var/log/site-spec.log` und im Audit-Ereignis
  `data.explayouts_core.site_spec.apply`.

## Die Konsole

### Ein Layout

```bash
./console exp:layouts:types                          # Layouttypen, ihre Zonen, die gemeinsam genutzten Layouts
./console exp:layouts:blocks --json                  # Blocktypen mit dem JSON Schema ihrer Parameter
./console exp:layouts:validate fruehling.json        # prüfen, nichts ändern
./console exp:layouts:apply --create fruehling.json  # ein neues Layout, als Entwurf
./console exp:layouts:get spring_landing             # als Spec zurücklesen
./console exp:layouts:publish spring_landing         # den Entwurf veröffentlichen
```

### Eine ganze Website

```bash
./console exp:layouts:spec validate garten.json
./console exp:layouts:spec plan garten.json --publish          # was sich ändern würde, nichts geschrieben
./console exp:layouts:spec apply garten.json                   # zuerst Entwürfe, als admin
./console exp:layouts:spec apply garten.json --publish --as=chefredaktion --siteaccess=site
./console exp:layouts:spec export site --site=garten > garten.json
./console exp:layouts:spec export 61 --site=garten > bereich.json   # ein Teilbaum
```

`--json` liefert eine Antwort, die ein Skript lesen kann; der Exit-Code ist `0`, wenn erledigt (auch wenn Schritte
auf `--publish` warten), `1` bei Ablehnung oder Fehler, `2` bei falschem Aufruf.

### Von der Installation zur fertigen Website mit einem Befehl

```bash
EXP_SITE_SPEC=garten.json ./console exp:install --package=sevenx_multisite --apply
```

Mit dem Kickstarter dasselbe in `kickstart.ini`:

```ini
[site_spec]
File=garten.json
Publish=true
```

Der letzte Schritt des Installers wendet die Spec als Administrator der neuen Installation an, standardmäßig
veröffentlicht (`Publish=false` für Entwürfe). Ohne Spec arbeiten die Installer wie bisher.

## Eine Site-Spec, kurz

```json
{
    "format": "exponential-site-spec",
    "version": 1,
    "site": { "identifier": "garten", "name": "Gemeinschaftsgarten" },
    "content": { "parent": 2, "items": [
        { "id": "garten", "class": "folder", "fields": { "name": "Gemeinschaftsgarten",
          "short_description": "<p>Vierzig Beete, offen für alle.</p>" }, "children": [
            { "id": "neues", "class": "folder", "fields": { "name": "Neues" } }
        ] }
    ] },
    "layouts": [
        { "layout": { "identifier": "garten_start", "name": "Garten: Start", "type": "layout_1" },
          "zones": { "main": { "blocks": [
              { "type": "title", "parameters": { "title": "Willkommen im Garten" } },
              { "type": "list", "collection": { "type": "dynamic", "limit": 6,
                "query": { "type": "exponential_content_search", "parameters": { "parent_location_id": "@neues" } } } }
          ] } } }
    ],
    "rules": [ { "layout": "garten_start", "targets": [ { "type": "node", "value": "@garten" } ], "priority": 10 } ],
    "settings": { "meta_description": "Vierzig Beete, Workshops und eine Pflanzenbörse" }
}
```

`"@neues"` nennt den Knoten des Inhaltseintrags `neues`. Ein vollständiges Beispiel liegt in explayouts_core:
`extension/explayouts_core/share/spec/site-examples/community-garden.json`, mit seinem JSON Schema
`share/spec/site-spec-1.schema.json`.

## Typische Abläufe

- **Eine neue Website aus einer Vorlage.** Halten Sie je Website-Typ eine Site-Spec in der Versionsverwaltung;
  installieren Sie mit `EXP_SITE_SPEC=...`, und jede neue Website beginnt mit demselben Baum, denselben Layouts und
  Regeln.
- **Durchsicht vor dem Livegang.** `apply` (Entwürfe), die Entwürfe in der Administrationsoberfläche und im
  Layout-Editor ansehen, `plan --publish` zeigt, was live geht, dann `apply --publish`.
- **Einen Bereich auf eine andere Website übertragen.** `export <Knoten>` auf der einen Website, `apply --publish` auf
  der anderen. Inhalte behalten ihre Remote-ID; ein späterer Lauf ändert sie, statt sie zu verdoppeln.
- **Ein Assistent schlägt vor, ein Mensch entscheidet.** Im Eingabefeld des Layout-Editors oder mit einem MCP-Client:
  Der Assistent schreibt eine Spec, der Dienst prüft sie und schreibt einen Entwurf, ein Mensch sieht ihn durch und
  veröffentlicht.

## Verwandte Seiten

- [Prüfprotokoll](pruefprotokoll.md): wo jede Änderung eines Spec-Laufs festgehalten wird.
- [E-Mail-Layout](e-mail-layout.md): Layouts der Gruppe mail, die Layout-Specs ebenfalls ändern können.
