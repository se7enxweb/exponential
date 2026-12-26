# Benutzerdefinierte Tags: Familie Handel und Marketing (commerce)

Die Familie **commerce** der Bibliothek benutzerdefinierter Tags von Exponential 6.0.15: Preise, Produkte, Angebote, Handlungsaufforderungen, Kundenstimmen, Anmeldeformulare, Hinweise und Pflichtangaben des Handels. Jeder Tag hat eine eigene Seite mit Attributen und Beispiel. Das Format beschreibt die [Referenz der Tag-Definition](../../custom-tag-definition.md).

Tags mit „Standard“ sind im kuratierten Standardsatz (`LibraryTagSet=default`); die übrigen schaltet eine Website mit `EnabledLibraryTags[]` oder `LibraryTagSet=all` ein.

| Tag | Bezeichnung | Beschreibung | Standard |
| --- | --- | --- | --- |
| [`pricing_table`](pricing_table.md) | Preistabelle | Eine Tabelle von Tarifen mit ihren Preisen und einer Handlungsaufforderung. | ja |
| [`pricing_plan`](pricing_plan.md) | Tarif | Ein Tarif mit Preis, Abrechnungszeitraum, Leistungen und einer Schaltfläche zur Auswahl. | ja |
| [`plan_feature`](plan_feature.md) | Tarifleistung | Eine Leistung eines Tarifs, als enthalten oder nicht enthalten gekennzeichnet. | ja |
| [`price_tag`](price_tag.md) | Preis | Ein Preis im Satz, mit Währung und Abrechnungszeitraum. | ja |
| [`product_price`](product_price.md) | Angebotspreis | Ein reduzierter Preis im Satz, mit durchgestrichenem vorherigem Preis. | ja |
| [`price_range`](price_range.md) | Preisspanne | Eine Preisspanne vom niedrigsten bis zum höchsten Preis im Satz. |  |
| [`unit_price`](unit_price.md) | Grundpreis | Der Preis je Mengeneinheit, etwa je Kilogramm oder Liter, wie es die Preisangabenregeln verlangen. | ja |
| [`vat_notice`](vat_notice.md) | Mehrwertsteuerhinweis | Der gesetzliche Hinweis zu einem Preis: inklusive oder zuzüglich Mehrwertsteuer, zuzüglich oder ohne Versandkosten. | ja |
| [`lowest_price_note`](lowest_price_note.md) | Niedrigster Vorpreis | Der niedrigste Preis der letzten 30 Tage vor einer Preissenkung, wie es die EU-Preisregeln verlangen. |  |
| [`product_card`](product_card.md) | Produktkarte | Ein Produkt mit Bild, Preis, Verfügbarkeit und einem Link zum Kauf. | ja |
| [`product_link`](product_link.md) | Produktlink | Ein Link zu einem Produkt im Satz, mit seinem Preis. | ja |
| [`product_badge`](product_badge.md) | Produktmerkmal | Eine kurze Kennzeichnung eines Produkts, etwa neu, Bestseller oder limitiert. | ja |
| [`stock_status`](stock_status.md) | Lagerstatus | Ob ein Produkt auf Lager, vorbestellbar oder ausverkauft ist, und ab wann es verfügbar ist. | ja |
| [`limited_stock_notice`](limited_stock_notice.md) | Hinweis auf geringen Bestand | Wie viele Stück eines Produkts noch übrig sind. |  |
| [`product_features`](product_features.md) | Produktmerkmale | Eine Liste der wichtigsten Merkmale eines Produkts, jedes mit einem Häkchen. | ja |
| [`product_specs`](product_specs.md) | Technische Daten | Die technischen Daten eines Produkts, als Tabelle oder Liste. | ja |
| [`product_rating_summary`](product_rating_summary.md) | Produktbewertung | Die durchschnittliche Bewertung eines Produkts mit der Zahl der Bewertungen und einem Link dazu. | ja |
| [`coupon`](coupon.md) | Gutschein | Ein Rabattcode zum Kopieren, mit dem Vorteil und der Gültigkeit. | ja |
| [`promo_code`](promo_code.md) | Aktionscode | Ein Aktionscode im Satz, mit einer Schaltfläche zum Kopieren. | ja |
| [`discount_badge`](discount_badge.md) | Rabattkennzeichen | Ein Rabatt in Prozent, etwa minus 20 Prozent, im Satz oder auf einem Produkt. | ja |
| [`sale_banner`](sale_banner.md) | Sale-Banner | Ein Banner für einen Sale mit Rabatt, Enddatum und einem Link zu den Angeboten. | ja |
| [`flash_sale_countdown`](flash_sale_countdown.md) | Countdown zum Blitzangebot | Die verbleibende Zeit bis zum Ende eines Sales, das Enddatum auch ohne JavaScript. |  |
| [`deal_box`](deal_box.md) | Angebotsbox | Ein Sonderangebot mit Preis, Gültigkeit, Bedingungen und einem Link dazu. | ja |
| [`free_shipping_bar`](free_shipping_bar.md) | Leiste für kostenlosen Versand | Ein Hinweis, dass der Versand ab einem bestimmten Bestellwert kostenlos ist. | ja |
| [`cta`](cta.md) | Handlungsaufforderung | Eine Überschrift mit kurzem Text und einer oder zwei Schaltflächen, die zum Handeln auffordern. | ja |
| [`cta_button`](cta_button.md) | Aktionsschaltfläche | Eine einzelne, hervorgehobene Schaltfläche, die zum nächsten Schritt führt. | ja |
| [`add_to_cart_button`](add_to_cart_button.md) | Schaltfläche In den Warenkorb | Eine Schaltfläche, die ein Produkt des Shops in den Warenkorb legt. | ja |
| [`add_to_wishlist`](add_to_wishlist.md) | Schaltfläche Auf den Wunschzettel | Eine Schaltfläche, die ein Produkt des Shops auf den Wunschzettel setzt. |  |
| [`affiliate_link`](affiliate_link.md) | Affiliate-Link | Ein Link zu einem Partnershop im Satz, als Werbelink gekennzeichnet. | ja |
| [`ad_disclosure`](ad_disclosure.md) | Werbekennzeichnung | Ein deutlicher Hinweis, dass ein Inhalt Werbung ist, gesponsert ist, Affiliate-Links enthält oder ein Geschenk war. | ja |
| [`product_reviews`](product_reviews.md) | Produktbewertungen | Eine Liste von Kundenbewertungen eines Produkts, mit der Durchschnittsbewertung oben. | ja |
| [`testimonial_slider`](testimonial_slider.md) | Kundenstimmen-Slider | Mehrere Kundenstimmen nebeneinander, durch die der Leser blättert. |  |
| [`customer_review`](customer_review.md) | Kundenbewertung | Eine Bewertung eines Produkts oder einer Dienstleistung durch einen Kunden, mit Bewertung, Autor und Datum. | ja |
| [`review_summary`](review_summary.md) | Bewertungsübersicht | Die Durchschnittsbewertung und die Zahl der Bewertungen, mit Platz für eine Aufschlüsselung und einem Link zu allen. |  |
| [`trust_badge`](trust_badge.md) | Vertrauenssiegel | Ein Siegel für sichere Zahlung, Verschlüsselung, ein Zertifikat oder eine Garantie, mit Link zu den Details. | ja |
| [`trust_badges`](trust_badges.md) | Vertrauenssiegel-Leiste | Eine Reihe kurzer Versprechen wie kostenloser Versand, einfache Rückgabe und sichere Zahlung. | ja |
| [`payment_methods`](payment_methods.md) | Zahlungsarten | Die Zahlungsarten, die der Shop annimmt, als Liste von Namen. | ja |
| [`guarantee_badge`](guarantee_badge.md) | Geld-zurück-Garantie | Eine Geld-zurück-Garantie für eine Anzahl von Tagen, mit Link zu den Bedingungen. | ja |
| [`newsletter_signup`](newsletter_signup.md) | Newsletter-Anmeldung | Ein Anmeldeformular für einen Newsletter der Website, in der E-Mail ein Link zum vollständigen Formular. | ja |
| [`lead_magnet`](lead_magnet.md) | Lead-Magnet | Ein kostenloser Download wie ein Leitfaden oder eine Checkliste, den der Leser für eine Anmeldung erhält. |  |
| [`social_share`](social_share.md) | Teilen-Links | Links zum Teilen der Seite in sozialen Netzwerken und per E-Mail, ohne Tracker und ohne Skripte Dritter. | ja |
| [`social_follow`](social_follow.md) | Folgen-Links | Links zu den Profilen der Organisation in sozialen Netzwerken. | ja |
| [`cta_banner`](cta_banner.md) | Aktionsbanner | Ein breites Banner, das eine Aktion, ein Produkt oder eine Seite bewirbt, mit Bild und Schaltfläche. | ja |
| [`promo_bar`](promo_bar.md) | Aktionsleiste | Eine schmale Leiste oben auf der Seite mit einer kurzen Aktion, die der Leser schließen kann. | ja |
| [`sticky_cta_bar`](sticky_cta_bar.md) | Haftende Aktionsleiste | Eine Leiste mit Handlungsaufforderung, die beim Scrollen unten oder oben am Bildschirm bleibt, bis sie geschlossen wird. |  |
| [`product_spec_compare`](product_spec_compare.md) | Vergleich technischer Daten | Eine Tabelle, die die technischen Daten von Produkten nebeneinander vergleicht. | ja |
| [`feature_comparison`](feature_comparison.md) | Gegenüberstellung | Zwei Optionen nebeneinander, etwa wir und die anderen, jede mit Namen und kurzem Text. |  |
| [`pros_and_cons`](pros_and_cons.md) | Vor- und Nachteile | Die Vor- und Nachteile eines Produkts oder einer Option in zwei Listen. | ja |
| [`shipping_info`](shipping_info.md) | Versandinformationen | Wie und wie schnell der Shop versendet, was es kostet und ab wann es kostenlos ist. | ja |
| [`returns_policy_box`](returns_policy_box.md) | Rückgabebedingungen | Wie viele Tage der Leser hat, ein Produkt zurückzugeben, und ob die Rücksendung kostenlos ist. | ja |

50 Tags.
