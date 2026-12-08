# Vollansichten: FULL_VIEWS, LAYOUT_PAGES, REDIRECT_TO_ROOT

> Exponential React · Entwickler- und Betriebshandbuch · [Alle Seiten](README.md)

Sobald der SSR-Dienst den Knoten einer Adresse hat, entscheiden drei Listen im Quelltext, wie es weitergeht: Die
Klasse hat eine React-Vollansicht, ihre Seite ist nur ihr Layout, oder media leitet sie um. Jede andere Klasse wird an
PHP abgegeben. Diese Seite erklärt die drei Listen, die Reihenfolge der Prüfungen in `loadPage()` und die gemeinsamen
Teile, aus denen eine Vollansicht besteht.

## Die drei Listen

| Liste | Datei | Klassen heute | Bedeutung |
|---|---|---|---|
| `FULL_VIEWS` | `ssr/src/content/full.tsx` | `ng_article`, `ng_blog_post`, `ng_news`, `ng_gallery`, `ng_category`, `ng_recipe`, `ng_contact_form` | eine Komponente stellt den Inhalt im Block `full_view` des Layouts dar |
| `LAYOUT_PAGES` | `ssr/src/data.ts` | `ng_frontpage`, `ng_landing_page`, `ng_topic` | die Seite ist ihr Layout; eine eigene Vollansicht gibt es nicht |
| `REDIRECT_TO_ROOT` | `ssr/src/data.ts` | `ng_person` | `full_ng_person.tpl` von media schickt Besucher zur Startseite der Site; der Dienst sendet dieselbe 302 |

Die Showcase-Tour ist eine Landingpage mit eigener Vollansicht (`content/tour.tsx`), erkannt an der Remote-ID ihres
Objekts.

## Die Reihenfolge der Prüfungen in loadPage()

```ts
if (!node) throw await whyNoContent(client, alias);          // error page or PHP (view.resolve)
const held = siteConfig.holdAliases?.[alias];
if (held !== undefined) throw new NotMine(`held back: ${held}`);
if (enabled && !enabled.includes(cls)) throw new NotMine(`switched off: ${cls || '?'}`);
if (alias !== '' && REDIRECT_TO_ROOT.has(cls)) throw new Redirect(siteRootUrl(config));
if (alias !== '' && !FULL_VIEWS[cls] && !LAYOUT_PAGES.has(cls)) throw new NotMine(`not ported: ${cls}`);
```

Danach laufen die eigenen Zusatzabfragen der Klasse (Kinder einer Kategorie, Galeriebilder, Felder eines
Kontaktformulars), das Layout wird abgewartet, und `layoutDeclineReason()` prüft jeden Block. Die Startseite
(Alias `""`) ist immer eine Layoutseite.

## Die gemeinsamen Teile

`full.tsx` exportiert die Bausteine, die jede Vollansicht nutzt; jeder entspricht einem Teil der Templates von media:

| Teil | Schreibt |
|---|---|
| `FullHeader` | den Kopf mit der Dachzeile (das Hauptthema oder der Hinweis eines Sponsors), den Titel und die Autoren |
| `FullImage` | `content/parts/full_image.tpl`: das Bild, lazy geladen, mit dem Namen des Inhalts als Alternativtext |
| `FullBody` | `content/parts/full_body.tpl`: die Einleitung, den Rich-Text-Inhalt (über die Komponente `Html`) und die Tags |
| `ShareButtons`, `SocialShare` | die Teilen-Links mit der absoluten Adresse der Seite (`shareUrl`) |
| `RecipeInfo` | die Rezeptangaben (`full_recipe_info.tpl`) |
| `Pager` | die Seitennavigation der Kategorie mit Adressen `(page)/N` |

`FullData` (`ssr/src/types.ts`) trägt, was sie lesen: `title`, `mainTopic`, `authors`, `date`, `image`, `introHtml`,
`bodyHtml`, `tags`, `shareUrl` und die klassenspezifischen Teile `recipe`, `gallery`, `children`, `form`,
`sponsored`.

## Zusatzabfragen pro Klasse

Manche Klassen brauchen mehr als eine Abfrage, entweder wegen der Komplexitätsgrenze der API oder weil ein Feld
optional ist:

| Klasse | Zusatzabfrage | Warum |
|---|---|---|
| `ng_category` | `CHILDREN_QUERY`: 12 Kinder (`CATEGORY_PAGE_SIZE`), neueste zuerst, mit `totalCount` | media listet sie nach Veröffentlichungsdatum, unabhängig von der Sortierung der Kategorie |
| `ng_gallery` | `GALLERY_QUERY`: bis zu 50 Bild-Kinder nach Priorität, Alias `i1320` | der Slider |
| `ng_contact_form` | `CONTACT_FORM_QUERY` mit `formFields(all: true)` | die Attribut-IDs, die das Formular sendet ([Kontaktformulare](kontaktformulare.md)) |
| jede Klasse | `pageExtras()`: `teaser_intro`, `sponsored_content_disclosure` | mit Rückfall gefragt, weil nicht jede Klasse sie hat |

Scheitert die Abfrage des Kontaktformulars, lehnt nur diese Seite ab (`contact form: ...`), nie die anderen.

## Seiten, die nicht die erste Seite sind

Die weiteren Seiten einer Kategorie tragen den View-Parameter `(page)/N`. Der Dienst lehnt jede Adresse mit
View-Parametern ab (`view parameters`), außer der Suchseite; `(page)/2` und folgende kommen also aus PHP media. Die
Links der Seitennavigation, die React schreibt, sind die Adressen von media; der Besucher wechselt zwischen den beiden
Renderern, ohne es zu bemerken.

## Siehe auch

- [Einen Seitentyp portieren, Schritt für Schritt](portieren-schritt-fuer-schritt.md)
- [Von den Templates von media zu React-Komponenten](template-zu-komponente.md)
- [Listenansichten und ITEM_SELECTION](listenansichten.md)
- [Kontaktformulare](kontaktformulare.md)
- [Block-Referenz](block-referenz.md)
