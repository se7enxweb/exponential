# Einen Seitentyp portieren: die Methode

> Exponential React · Entwickler- und Betriebshandbuch · [Alle Seiten](README.md)

Jeder Seitentyp, den `react_media` heute darstellt, wurde auf dieselbe Weise aus dem PHP-Design `media` übernommen:
Template lesen, genau die Felder abfragen, die es liest, eine Komponente mit demselben Markup schreiben, einschalten
und die Parität nachweisen, bevor ein Besucher die Seite sieht. Diese Seite erklärt die Methode und warum sie auf
einer laufenden Site sicher ist; die [Schritt-für-Schritt-Seite](portieren-schritt-fuer-schritt.md) ist das
praktische Rezept.

## Das Prinzip: eine Quelle der Wahrheit, zwei Renderer

`media` bleibt die Referenz. `react_media` hat keine eigenen Templates (`design/react_media` ist absichtlich leer),
deshalb kommt jede Seite, die der SSR-Dienst nicht darstellt, über die Designkette aus `media`. Eine Portierung
entfernt also nie etwas: Sie fügt für einen Seitentyp einen zweiten Renderer hinzu und schaltet ihn ein, sobald er
übereinstimmt.

| Stand | Was sich für Besucher ändert |
|---|---|
| Komponente geschrieben, nicht in `FULL_VIEWS` | nichts: `not ported: <class>`, PHP antwortet |
| In `FULL_VIEWS`, Klasse nicht in `enabledTypes` | nichts: `switched off: <class>`, PHP antwortet |
| In `enabledTypes`, eine Adresse in `holdAliases` | diese Adresse bleibt bei PHP (`held back: <reason>`) |
| Eingeschaltet, Parität grün | React antwortet (`X-Exp-Render: react-ssr`) |

Da die Schalter in `ssr/site.config.json` bei jeder Änderung der Datei neu gelesen werden, braucht das Ein- oder
Ausschalten eines Seitentyps keinen Neustart; nur ein neuer Build braucht einen.

## Die Reihenfolge, die sich bewährt

1. **Die Seite kennen.** Suchen Sie die Vollansicht von media
   (`override/templates/node/view/full/full_<class>.tpl`) und jedes Template, das sie einbindet. Notieren Sie die
   gelesenen Felder, die geschriebenen Klassennamen und die Reihenfolge der Elemente.
2. **Die API fragen.** Ergänzen Sie die Felder im Fragment der Klasse in `pageQuery()` (`ssr/src/data.ts`);
   zusätzliche Abfragen (Kinder, Galeriebilder, Formularfelder) laufen nur für diese Klasse.
3. **Die Daten formen.** `toFull()` bildet den rohen Knoten auf `FullData` ab (`ssr/src/types.ts`).
4. **Die Komponente schreiben.** Setzen Sie sie in `ssr/src/content/full.tsx` aus `FullHeader`, `FullImage`,
   `FullBody` und den übrigen Teilen zusammen und tragen Sie sie in `FULL_VIEWS` ein.
5. **Das Layout prüfen.** Das Layout der Seite darf nur Blöcke enthalten, die in `RENDERED_BLOCKS`
   (`ssr/src/lib.ts`) stehen; sonst lehnt die Seite mit `block not ported: ...` ab
   ([Einen Block portieren](block-portieren.md)).
6. **Bauen und testen.** `npm run typecheck && npm test && npm run build` in `ssr/`.
7. **Parität nachweisen.** DOM, Kopfbereich, Bildschirmfotos hell und dunkel, ohne JavaScript, Hydration
   ([Das Paritäts-Gate](paritaets-gate.md)).
8. **Einschalten und ausliefern.** Tragen Sie die Klasse in `enabledTypes` ein, legen Sie das neue `ssr/dist` auf
   jeden Knoten und starten Sie den Dienst neu.

## Regeln, die eine Portierung ehrlich halten

- **Dasselbe Markup, nicht nur dasselbe Aussehen.** Die Parität vergleicht Elemente, maßgebliche Attribute und Text;
  Klassennamen, Attributwerte und Text müssen der Ausgabe von media entsprechen. Die Stylesheets sind die von media,
  unverändert.
- **Keine halben Seiten.** Eine Seite wird vollständig so dargestellt, wie media sie darstellt, oder vollständig PHP
  überlassen. `loadPage()` und `layoutDeclineReason()` sorgen dafür; stellen Sie nie einen Platzhalter für etwas dar,
  das Sie nicht darstellen können.
- **Früh ablehnen.** Werfen Sie `NotMine` mit einem klaren Grund, sobald feststeht, dass eine Seite nicht Ihre ist;
  der Grund erscheint in `X-Exp-SSR-Reason` und im Protokoll.
- **Das erste Rendern ist eine reine Funktion der Daten.** Kein `Date.now()`, `Math.random()`, `window` und keine
  Cookies beim Rendern ([Hydration-Prüfungen](paritaet-hydration-pruefung.md)).
- **Formulare senden an den Kernel.** Formulare behalten Action, Methode und Feldnamen von media
  ([Formulare](formulare-an-den-kernel.md)).

## Was eine fertige Portierung hinterlässt

- die Komponente in `FULL_VIEWS` und ihre Felder in `pageQuery()`;
- Unit-Tests in `ssr/test/` für jede neue reine Hilfsfunktion in `lib.ts`;
- die Klasse in `enabledTypes` der ausgelieferten `site.config.json`;
- ein Gate-Protokoll: die verglichenen Seiten, ihre Ähnlichkeiten und das Urteil
  ([Ergebnisse festhalten](paritaet-fehlerklassen.md)).

## Siehe auch

- [Einen Seitentyp portieren, Schritt für Schritt](portieren-schritt-fuer-schritt.md)
- [Von den Templates von media zu React-Komponenten](template-zu-komponente.md)
- [Vollansichten](vollansichten.md)
- [Das Paritäts-Gate](paritaets-gate.md)
- [Ansicht auflösen (Kernel)](../ansicht-aufloesen.md)
