# Wunschliste: `removeItem()` entfernt nur eigene Einträge

Lesen Sie diese Seite, wenn Sie Code haben, der `eZWishList::removeItem()` aufruft, oder ein Shop-Template oder Modul,
das Eintrags-IDs an die Seite der Wunschliste sendet. Bisher entfernte die Wunschliste jeden Eintrag einer
Produktsammlung, dessen ID sie bekam, gleich ob er zu dieser Wunschliste, zu einem Warenkorb, zu einer Bestellung oder
zur Wunschliste eines anderen Benutzers gehörte, und eine ID, die keinen Eintrag bezeichnete, endete in einem fatalen
Fehler.

## Kurz gesagt

| | |
|---|---|
| Was sich geändert hat | `eZWishList::removeItem()` ist eine Instanzmethode. Sie entfernt den Eintrag nur, wenn er zur Produktsammlung dieser Wunschliste gehört, und gibt `true` zurück, wenn sie ihn entfernt hat, sonst `false`. Die Entfernen-Aktion von `shop/wishlist` übernimmt aus der gesendeten Liste nur positive ganze Zahlen. |
| Wer betroffen ist | Code, der `eZWishList::removeItem()` statisch aufruft (das endet jetzt in einem `Error`), oder der sich darauf verlässt, dass Einträge anderer Sammlungen entfernt werden oder dass eine unbekannte ID scheitert. Die mitgelieferte Seite der Wunschliste braucht keine Änderung. |
| Wie Sie es prüfen | `grep -rn "eZWishList::removeItem" kernel extension design` |
| Wie Sie es beheben | Holen Sie die Wunschliste und rufen Sie die Methode an ihr auf: `$wishList->removeItem( $itemID )`. Prüfen Sie den zurückgegebenen Wahrheitswert, wo es darauf ankommt. |

## Einzelheiten

`eZBasket::removeItem()` hat schon immer die `productcollection_id` des Eintrags mit der eigenen des Warenkorbs
verglichen. Die Wunschliste tat das nicht; jeder Aufrufer musste die Prüfung selbst machen, und die Seite selbst
machte sie nicht.

- Einträge einer anderen Wunschliste, eines Warenkorbs oder einer Bestellung bleiben unberührt, und es wird `false`
  zurückgegeben.
- Eine unbekannte ID gibt `false` zurück, statt an einem fehlenden Objekt zu scheitern.
- Die Entfernen-Aktion übergeht gesendete Werte, die keine positiven ganzen Zahlen sind, und eine gesendete Liste, die
  gar keine Liste ist, statt sie weiterzureichen.

Die Optionszeilen eines entfernten Eintrags werden nicht mit entfernt. Das ist unverändert und gleich wie beim
Warenkorb.

## Vergleich der Optionen

Wird ein Eintrag in den Warenkorb oder auf die Wunschliste gelegt, werden die gespeicherten Optionen eines vorhandenen
Eintrags mit den gesendeten verglichen, um zu entscheiden, ob es derselbe Eintrag ist. Der Vergleich steht jetzt in
`eZShopFunctions::isSameOptionSelection()` und wird von beiden benutzt. Ein Attribut, für das die gesendete Liste
keine Option nennt, gilt ausdrücklich als andere Auswahl; bisher las der Vergleich den fehlenden Schlüssel und löste
die Warnung „Undefined array key“ aus. Im Warenkorb wird eine fehlende Option eines geprüften Attributs aus demselben
Grund als `null` an `validateAddToBasket()` übergeben, und in der Wunschliste zählt ein Optionsfeld, das keine Liste
ist, als keine Optionen.
