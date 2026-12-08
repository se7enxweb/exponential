# Einen Seitentyp portieren, Schritt für Schritt

> Exponential React · Entwickler- und Betriebshandbuch · [Alle Seiten](README.md)

Diese Seite führt durch eine vollständige Portierung am Beispiel der Rezeptklasse `ng_recipe`, so wie sie heute im
Quelltext steht. Gehen Sie für Ihre eigene Klasse genauso vor. Bis zum letzten Schritt ändert sich für Besucher
nichts: Eine Klasse, die React nicht kennt, wird abgelehnt (`X-Exp-SSR: pass`), und PHP media antwortet.

## 0. Sehen, wie die Seite heute antwortet

```bash
curl -sI https://www.example.com/react/recipes/power-up-smoothie | grep -i '^x-exp'
curl -sI http://127.0.0.1:7390/react/recipes/power-up-smoothie | grep -i '^x-exp-ssr-reason'
# X-Exp-SSR-Reason: not ported: ng_recipe        (no component yet)
# X-Exp-SSR-Reason: switched off: ng_recipe      (component there, class not in enabledTypes)
```

Die erste Anfrage geht über das Frontend, die zweite fragt den Dienst direkt auf dem Knoten.

## 1. Das Template von media lesen

`extension/sevenx_themes_media/design/media/override/templates/node/view/full/full_ng_recipe.tpl` und was es
einbindet, für das Rezept `content/parts/full_recipe_info.tpl`. Notieren Sie jedes Feld (`serving_calories`,
`serving_fat`, `serving_carbohydrates`, `serving_protein`, `preparation_time`), jeden Klassennamen
(`full-recipe-info`, `recipe-calories`, `recipe-serving-info`, `recipe-time`) und den Text, den es schreibt
(`cal`, `Preparation time`, `min`).

## 2. Die Felder in pageQuery() abfragen

`pageQuery()` in `ssr/src/data.ts` enthält ein Inline-Fragment pro Klasse. Das des Rezepts:

```ts
... on ng_recipe { title main_topic { keyword url } tags { keyword url } authors { name urlAlias }
  image { alt url(alias: "i1320") } full_intro { html } body { html }
  serving_calories serving_fat serving_carbohydrates serving_protein preparation_time }
```

Eine Abfrage, die ein Feld nennt, das die Klasse nicht hat, scheitert als Ganzes. Testen Sie gegen die echte
Klassendefinition, mit eingeschalteter GraphQL-API für den Siteaccess. Felder, die nur manche Installationen haben,
gehören in eine eigene Abfrage mit Rückfall, so wie `pageExtras()` es für `teaser_intro` und
`sponsored_content_disclosure` tut.

## 3. Die Daten in toFull() formen

`toFull()` liefert `null` für eine Klasse ohne Eintrag in `FULL_VIEWS` und füllt sonst die gemeinsamen Felder von
`FullData` (`title`, `mainTopic`, `authors`, `date`, `image`, `introHtml`, `bodyHtml`, `tags`, `shareUrl`). Ein
eigenes Feld wird eine optionale Eigenschaft, nur für Ihre Klasse gefüllt:

```ts
recipe: cls === 'ng_recipe'
  ? { calories: num(node['serving_calories']), fat: num(node['serving_fat']), carbs: num(node['serving_carbohydrates']),
      protein: num(node['serving_protein']), preparationTime: num(node['preparation_time']) }
  : null,
```

## 4. Die Komponente schreiben und eintragen

In `ssr/src/content/full.tsx`:

```tsx
function Recipe({ full }: { full: FullData }): ReactElement {
  return (
    <article className="view-type view-type-full ng-recipe">
      <FullHeader full={full} name={full.title} />
      {full.image && <FullImage full={full} name={full.title} />}
      <div className="container container-narrow">
        <FullBody full={full} />
        <RecipeInfo full={full} />
      </div>
    </article>
  );
}

export const FULL_VIEWS = { /* ... */ ng_recipe: Recipe };
```

`RecipeInfo` schreibt das Markup von `full_recipe_info.tpl` mit denselben `exp_integer-field`-Spans, die die
Datentyp-Templates von media schreiben.

## 5. Das Layout der Seite prüfen

`loadPage()` liest das Layout parallel. Steht ein Block nicht in `RENDERED_BLOCKS`, lehnt die Seite trotzdem mit
`block not ported: <definition>/<view type>` ab. Portieren Sie zuerst den Block
([Einen Block portieren](block-portieren.md)).

## 6. Bauen und testen

```bash
cd extension/sevenx_themes_react/ssr
npm run typecheck && npm test && npm run build
```

Legen Sie für jede neue reine Hilfsfunktion in `lib.ts` einen Test in `ssr/test/` an (die Tests importieren
`dist/lib.js`).

## 7. Einen Testdienst starten und vergleichen

```bash
EXP_SSR_LISTEN=127.0.0.1:7399 EXP_SSR_SITE_URL=https://www.example.com EXP_SSR_PATH_PREFIX=/react \
  EXP_SSR_CACHE_DIR=var/react-ssr-cache-test EXP_SSR_WARM=off node dist/server.js &
./console exp:react:parity --url=https://www.example.com/react/recipes/power-up-smoothie \
  --ssr=http://127.0.0.1:7399 --min=99 --screens=var/parity-screens
```

`EXP_SSR_WARM=off` hält den Testdienst davon ab, die Site zu durchlaufen. Lesen Sie die Zeilen `only in media:`,
korrigieren Sie, bauen Sie neu, wiederholen Sie. Führen Sie danach den Rest des Gates aus
([Das Paritäts-Gate](paritaets-gate.md)).

## 8. Einschalten und ausliefern

Tragen Sie die Klasse in `enabledTypes` in `ssr/site.config.json` ein, legen Sie das neue `ssr/dist` auf jeden Knoten
und starten Sie den Dienst neu. Um eine bekannte fehlerhafte Adresse vorerst bei PHP zu lassen, tragen Sie sie mit
einem Grund in `holdAliases` ein:

```json
"holdAliases": { "recipes/old-smoothie": "its image field differs from media until the content is fixed" }
```

Zurücknehmen heißt: die Klasse aus `enabledTypes` entfernen und leeren, damit zwischengespeicherte React-Kopien neu
gerendert werden: `curl -s -X POST http://127.0.0.1:7390/_ssr/purge -d '{}'`.

## Siehe auch

- [Einen Seitentyp portieren: die Methode](portieren-ueberblick.md)
- [Vollansichten](vollansichten.md)
- [Das Paritäts-Gate](paritaets-gate.md)
- [Parität: der normalisierte DOM-Vergleich](paritaet-dom-vergleich.md)
- [Einen Block von Exponential Layouts portieren](block-portieren.md)
