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
| [`withdrawal_notice`](withdrawal_notice.md) | Widerrufsbelehrung | Das Recht des Verbrauchers, einen Fernabsatzvertrag innerhalb einer Frist zu widerrufen, mit Link zum vollständigen Text. |  |
| [`warranty_info`](warranty_info.md) | Garantieinformationen | Die Gewährleistung oder Garantie eines Produkts: wie viele Jahre sie gilt und wo die Bedingungen stehen. |  |
| [`delivery_estimate`](delivery_estimate.md) | Lieferzeit | Die voraussichtliche Lieferzeit in Werktagen im Satz. | ja |
| [`delivery_options`](delivery_options.md) | Liefermöglichkeiten | Die Wege, auf denen der Leser eine Bestellung erhält, etwa Lieferung, Express oder Abholung. |  |
| [`shipping_rates`](shipping_rates.md) | Versandkosten | Eine Tabelle der Versandkosten nach Land, Gewicht oder Versandart. |  |
| [`minimum_order_note`](minimum_order_note.md) | Mindestbestellwert | Der Mindestbestellwert des Shops im Satz. |  |
| [`secure_checkout_note`](secure_checkout_note.md) | Hinweis auf sicheren Bestellvorgang | Ein kurzer Hinweis, dass Bestellung und Zahlung verschlüsselt und sicher sind, mit Link zu den Details. |  |
| [`support_contact`](support_contact.md) | Kontakt zum Kundenservice | Wie der Kundenservice erreichbar ist: Telefon, E-Mail, Servicezeiten und eine Kontaktseite. | ja |
| [`click_to_call`](click_to_call.md) | Anruf-Link | Eine Telefonnummer im Satz, die beim Antippen einen Anruf startet. | ja |
| [`chat_link`](chat_link.md) | Chat-Link | Ein Link im Satz, der einen Chat bei WhatsApp, Signal, Telegram oder per SMS öffnet, ohne Tracking-Skript. |  |
| [`appointment_cta`](appointment_cta.md) | Terminbuchung | Eine Einladung, ein Gespräch oder eine Beratung zu buchen, mit Dauer und Buchungslink. |  |
| [`book_now_button`](book_now_button.md) | Jetzt-buchen-Schaltfläche | Eine Schaltfläche, die zur Buchung eines Zimmers, Tisches, Tickets oder einer Leistung führt, optional mit Preis ab. |  |
| [`demo_request`](demo_request.md) | Demo-Anfrage | Eine Einladung, eine Produktvorführung anzufragen, mit Link zum Anfrageformular. |  |
| [`quote_request`](quote_request.md) | Angebotsanfrage | Eine Einladung, ein Preisangebot anzufragen, per Formular oder per E-Mail. |  |
| [`callback_request`](callback_request.md) | Rückrufbitte | Eine Einladung, um einen Rückruf zu bitten, mit der Hotline und einem Link zum Anfrageformular. |  |
| [`waitlist_signup`](waitlist_signup.md) | Anmeldung zur Warteliste | Ein Formular, um sich auf die Warteliste für ein noch nicht verfügbares Produkt oder Angebot zu setzen. |  |
| [`webinar_signup`](webinar_signup.md) | Webinar-Anmeldung | Eine Online-Veranstaltung mit Datum, Uhrzeit und Dauer und einem Link zur Anmeldung. |  |
| [`survey_invite`](survey_invite.md) | Umfrageeinladung | Eine Einladung zur Teilnahme an einer Umfrage, mit Dauer und Link. |  |
| [`customer_feedback_prompt`](customer_feedback_prompt.md) | Feedback-Frage | Eine kurze Frage wie „War das hilfreich?“ mit einem Ja- und einem Nein-Link. |  |
| [`marketing_consent_notice`](marketing_consent_notice.md) | Hinweis zur Werbeeinwilligung | Der Einwilligungstext an einem Anmeldeformular: wozu der Leser einwilligt und wie er widerruft. |  |
| [`unsubscribe_notice`](unsubscribe_notice.md) | Abmeldehinweis | Die Abmeldezeile eines Newsletters mit dem Abmeldelink. |  |
| [`email_web_version_link`](email_web_version_link.md) | Link zur Webversion | Der Link oben in einem Newsletter zu seiner Webversion. |  |
| [`email_preheader`](email_preheader.md) | E-Mail-Vorschautext | Der verborgene Vorschautext eines Newsletters, den Mailprogramme nach dem Betreff zeigen. |  |
| [`sender_address`](sender_address.md) | Absenderadresse | Die Postanschrift des Absenders, die Werbe-E-Mails zeigen müssen. |  |
| [`forward_to_friend`](forward_to_friend.md) | An Freunde weiterleiten | Ein Link im Newsletter, mit dem der Leser ihn weiterempfehlen kann. |  |
| [`subscription_preferences`](subscription_preferences.md) | Link zu den Abo-Einstellungen | Ein Link im Newsletter, um Themen und Häufigkeit der Zusendungen zu ändern. |  |
| [`referral_link`](referral_link.md) | Empfehlungsprogramm | Ein Freunde-werben-Angebot mit der Prämie und einem persönlichen Code zum Kopieren. |  |
| [`loyalty_points`](loyalty_points.md) | Treuepunkte | Wie viele Treuepunkte ein Kauf bringt, im Satz. |  |
| [`loyalty_program`](loyalty_program.md) | Treueprogramm | Ein Treueprogramm mit seinen Vorteilen und einem Link zur Teilnahme. |  |
| [`gift_card`](gift_card.md) | Geschenkgutschein | Ein Geschenkgutschein mit Wertspanne, Bild und Kauflink. |  |
| [`buy_x_get_y`](buy_x_get_y.md) | Kaufe-X-erhalte-Y-Angebot | Ein Mengenangebot wie „kaufe zwei, erhalte eins gratis“. |  |
| [`free_gift_offer`](free_gift_offer.md) | Gratis-Zugabe | Ein Gratisgeschenk zur Bestellung, ab einem Mindestbestellwert. |  |
| [`buy_now_button`](buy_now_button.md) | Sofort-kaufen-Schaltfläche | Eine Schaltfläche, die ein Produkt des Shops in den Warenkorb legt und den Warenkorb zur Bestellung öffnet. |  |
| [`launch_countdown`](launch_countdown.md) | Countdown zum Start | Die verbleibende Zeit bis zum Start eines Produkts oder Angebots, mit Link zur Benachrichtigung. |  |
| [`countdown_offer`](countdown_offer.md) | Angebot mit Countdown | Ein reduzierter Preis, der bis zu einem Datum gilt, mit der verbleibenden Zeit, etwa ein Frühbucherangebot. |  |
| [`student_discount`](student_discount.md) | Studierendenrabatt | Ein Rabatt für Studierende, mit dem Nachweis des Status und einem Link zum Angebot. |  |
| [`member_price`](member_price.md) | Mitgliederpreis | Ein Preis nur für Mitglieder im Satz, mit Link zur Mitgliedschaft. |  |
| [`affiliate_product_box`](affiliate_product_box.md) | Affiliate-Produktbox | Ein empfohlenes Produkt mit Links zu Partnershops, als Werbung gekennzeichnet. |  |
| [`recurring_giving_cta`](recurring_giving_cta.md) | Einladung zur regelmäßigen Spende | Eine Einladung, monatlich statt einmal zu spenden, mit dem, was es bewirkt. |  |
| [`seasonal_banner`](seasonal_banner.md) | Saisonaktion | Eine Aktion zu einer Saison oder einem Anlass wie Black Friday, Ostern oder Schulanfang. |  |
| [`limited_edition`](limited_edition.md) | Limitierte Auflage | Ein Produkt in begrenzter Stückzahl, mit Auflage und verbleibenden Stück. |  |
| [`pre_order_notice`](pre_order_notice.md) | Vorbestellhinweis | Ein vorbestellbares Produkt mit Erscheinungsdatum und Preis. |  |
| [`back_in_stock_alert`](back_in_stock_alert.md) | Wieder-verfügbar-Hinweis | Ein Hinweis, dass ein ausverkauftes Produkt wiederkommt, mit Link zur Benachrichtigung. |  |
| [`price_drop_alert`](price_drop_alert.md) | Preisalarm | Ein Link, über den der Leser benachrichtigt wird, wenn ein Preis sinkt. |  |
| [`cashback_offer`](cashback_offer.md) | Cashback-Angebot | Geld zurück nach einem Kauf, mit Betrag, Frist und Bedingungen. |  |
| [`trade_in_offer`](trade_in_offer.md) | Inzahlungnahme | Ein Angebot, ein altes Gerät oder Produkt gegen Guthaben in Zahlung zu geben, bis zu einem Betrag. |  |
| [`contest_entry`](contest_entry.md) | Gewinnspiel | Ein Gewinnspiel mit Preis, Einsendeschluss und Teilnahmebedingungen. |  |
| [`promotion_terms`](promotion_terms.md) | Aktionsbedingungen | Die Bedingungen einer Aktion in einem Abschnitt, den der Leser aufklappt. |  |
| [`installment_info`](installment_info.md) | Ratenpreis | Ein Preis in monatlichen Raten, im Satz. |  |
| [`financing_offer`](financing_offer.md) | Finanzierungsangebot | Ein Finanzierungsangebot mit effektivem Jahreszins, Sollzins, Laufzeit und dem gesetzlichen Beispiel. |  |
| [`subscription_plan`](subscription_plan.md) | Abo-Angebot | Ein wiederkehrendes Abonnement mit Preis, Abrechnungszeitraum und Testphase. |  |
| [`trial_cta`](trial_cta.md) | Kostenlose Testphase | Eine kostenlose Testphase für eine Anzahl von Tagen, und ob Zahlungsdaten nötig sind. |  |
| [`price_match_promise`](price_match_promise.md) | Tiefpreisgarantie | Ein Versprechen, einen anderswo gefundenen niedrigeren Preis anzugleichen, mit den Bedingungen. |  |
| [`wholesale_price_table`](wholesale_price_table.md) | Staffelpreise | Preise, die mit der bestellten Menge sinken, als Tabelle. |  |
| [`plan_comparison`](plan_comparison.md) | Tarifvergleich | Eine Tabelle, die die Leistungen von Tarifen Zeile für Zeile vergleicht. |  |
| [`product_bundle`](product_bundle.md) | Produktpaket | Mehrere Produkte zusammen zu einem Preis, mit der Ersparnis. |  |
| [`cross_sell`](cross_sell.md) | Passende Produkte | Produkte, die zum gezeigten passen, etwa Zubehör. |  |
| [`upsell`](upsell.md) | Upgrade-Angebot | Eine bessere Version eines Produkts oder Tarifs als Upgrade. |  |
| [`product_variants`](product_variants.md) | Produktvarianten | Die Farben, Größen oder Ausführungen, in denen ein Produkt erhältlich ist. |  |
| [`feature_highlight`](feature_highlight.md) | Produkthighlight | Ein herausragendes Merkmal eines Produkts mit Bild und Text. |  |
| [`product_identifier`](product_identifier.md) | Produktkennungen | Artikelnummer, GTIN und Herstellerteilenummer eines Produkts im Satz. |  |
| [`energy_label`](energy_label.md) | Energielabel | Die EU-Energieeffizienzklasse eines Produkts mit Link zum Produktdatenblatt. |  |
| [`size_guide`](size_guide.md) | Größentabelle | Eine Größentabelle, die bei der Wahl der richtigen Größe hilft. |  |
| [`care_instructions`](care_instructions.md) | Pflegehinweise | Wie ein Produkt gewaschen, gereinigt und gepflegt wird. |  |
| [`ingredients_list`](ingredients_list.md) | Zutaten | Die Zutatenliste eines Lebensmittels oder Kosmetikprodukts. |  |
| [`nutrition_label_product`](nutrition_label_product.md) | Nährwerte | Die Nährwerte eines Lebensmittels je 100 g oder je Portion. |  |
| [`allergen_notice`](allergen_notice.md) | Allergenhinweis | Die Allergene eines Lebensmittels, aus den 14 kennzeichnungspflichtigen. |  |
| [`age_restriction_notice`](age_restriction_notice.md) | Hinweis auf Altersbeschränkung | Ein Hinweis, dass ein Produkt nur ab einem Mindestalter verkauft wird. |  |
| [`product_safety_notice`](product_safety_notice.md) | Produktsicherheitsinformationen | Hersteller, Anschrift und Kontakt sowie die Sicherheitshinweise eines Produkts, wie es die EU-Produktsicherheitsregeln verlangen. |  |
| [`country_of_origin`](country_of_origin.md) | Herkunftsland | Wo ein Produkt hergestellt wurde, im Satz. |  |
| [`sustainability_badge`](sustainability_badge.md) | Nachhaltigkeitssiegel | Eine Umwelt- oder Sozialzertifizierung eines Produkts, mit Link zum Zertifizierer. |  |
| [`digital_download`](digital_download.md) | Digitaler Download | Ein digitales Produkt wie ein E-Book oder eine Software, mit Format, Dateigröße, Preis und Download-Link. |  |
| [`software_license`](software_license.md) | Softwarelizenz-Angebot | Eine Softwarelizenz mit Anzahl der Arbeitsplätze, Laufzeit und Preis. |  |
| [`sample_request`](sample_request.md) | Gratisprobe anfordern | Eine Einladung, eine kostenlose Probe eines Produkts anzufordern. |  |
| [`rental_offer`](rental_offer.md) | Mietangebot | Etwas zum Mieten mit Preis pro Tag, Woche oder Monat und Kaution. |  |
| [`product_recall_notice`](product_recall_notice.md) | Produktrückruf | Ein Rückruf eines Produkts mit den betroffenen Artikeln, dem Vorgehen und einer Hotline. |  |
| [`store_hours_cta`](store_hours_cta.md) | Öffnungszeiten des Geschäfts | Die Öffnungszeiten eines Geschäfts, mit einem Hinweis zu Feiertagen. |  |
| [`store_location`](store_location.md) | Standort des Geschäfts | Ein Geschäft mit Adresse, Telefon, Öffnungszeiten und einem Link zur Wegbeschreibung. |  |
| [`holiday_closure_notice`](holiday_closure_notice.md) | Hinweis auf Betriebsferien | Ein Hinweis, dass Shop oder Geschäft von einem Datum bis zu einem anderen geschlossen ist. |  |
| [`price_change_notice`](price_change_notice.md) | Hinweis auf Preisänderung | Ein Hinweis, dass sich Preise zu einem Datum ändern, mit Link zu den Details. |  |
| [`delivery_area`](delivery_area.md) | Liefergebiet | Wohin der Shop liefert, als Hinweis. |  |
| [`shipping_delay_notice`](shipping_delay_notice.md) | Hinweis auf Lieferverzögerung | Ein Hinweis, dass Bestellungen später als üblich versandt werden, etwa vor Feiertagen. |  |
| [`app_store_badges`](app_store_badges.md) | App-Werbung | Werbung für die mobile App mit Links zum App Store und zu Google Play, ohne fremd geladene Store-Logos. |  |
| [`event_tickets`](event_tickets.md) | Ticketangebot | Tickets für eine Veranstaltung mit Datum, Ort, Preis, Verfügbarkeit und Kauflink. |  |
| [`customer_story`](customer_story.md) | Fallstudien-Teaser | Ein kurzer Teaser einer Kundenerfolgsgeschichte mit dem wichtigsten Ergebnis und Link zur ganzen Geschichte. |  |
| [`customer_logos`](customer_logos.md) | Kundenlogos | Eine Reihe von Logos von Kunden oder Auftraggebern. |  |
| [`award_badge`](award_badge.md) | Auszeichnung | Eine Auszeichnung oder ein Preis des Unternehmens oder Produkts, mit Jahr und Verleiher. |  |
| [`as_seen_in`](as_seen_in.md) | Pressestimmen | Eine Liste von Medien, die über das Unternehmen berichtet haben, oft „Bekannt aus“. |  |
| [`press_quote`](press_quote.md) | Pressezitat | Ein Zitat aus einer Zeitung, Zeitschrift oder Testseite, mit Quelle und Link. |  |
| [`social_proof_stat`](social_proof_stat.md) | Vertrauenszahl | Eine Zahl, die Vertrauen zeigt, etwa die Zahl der Kunden, mit Beschriftung. |  |
| [`endorsement`](endorsement.md) | Empfehlung | Eine Empfehlung einer Expertin oder bekannten Person, mit Foto und Funktion. |  |
| [`certification_list`](certification_list.md) | Zertifizierungen | Die Zertifizierungen und Normen, die ein Unternehmen oder Produkt erfüllt. |  |
| [`partner_badge`](partner_badge.md) | Partnersiegel | Ein Siegel, das eine offizielle Partnerschaft und ihre Stufe zeigt. |  |
| [`external_rating_badge`](external_rating_badge.md) | Bewertungsplattform-Siegel | Die Bewertung auf einer Bewertungsplattform, als Text mit Link, ohne Widget der Plattform. |  |
| [`nps_score`](nps_score.md) | Net Promoter Score | Der Net Promoter Score eines Unternehmens mit Zahl der Antworten und Datum. |  |
| [`benefit_list`](benefit_list.md) | Vorteilsliste | Eine Liste der Vorteile für den Kunden, jeder mit Häkchen. |  |
| [`value_proposition`](value_proposition.md) | Nutzenversprechen | Das zentrale Versprechen eines Produkts oder Unternehmens in Überschrift, kurzem Text und Schaltfläche. |  |
| [`catalog_download`](catalog_download.md) | Katalog-Download | Ein Download des Produktkatalogs als Datei, mit Format und Größe. |  |
| [`brand_story`](brand_story.md) | Markengeschichte | Die Geschichte einer Marke: woher sie kommt und wofür sie steht. |  |
| [`roi_calculator`](roi_calculator.md) | Renditerechner | Ein Rechner für die Rendite einer Investition in Prozent. |  |
| [`savings_calculator`](savings_calculator.md) | Sparrechner | Ein Rechner für das Guthaben eines monatlichen Sparplans mit Zinsen. |  |
| [`loan_payment_calculator`](loan_payment_calculator.md) | Kreditrechner | Ein Rechner für die monatliche Rate eines Kredits. |  |
| [`email_this_page`](email_this_page.md) | Seite per E-Mail senden | Ein Link im Satz, der eine neue E-Mail mit der Adresse der Seite öffnet. |  |
| [`mortgage_calculator`](mortgage_calculator.md) | Baufinanzierungsrechner | Ein Rechner für die Monatsrate einer Baufinanzierung aus Kaufpreis, Eigenkapital, Zins und Laufzeit. |  |
| [`print_this_page`](print_this_page.md) | Seite drucken | Eine Schaltfläche im Satz, die den Druckdialog für die Seite öffnet. |  |
| [`unit_price_calculator`](unit_price_calculator.md) | Stückpreisrechner | Ein Rechner für den Preis je Einheit aus Gesamtpreis und Menge. |  |
| [`property_listing_card`](property_listing_card.md) | Immobilienangebot | Ein Haus oder eine Wohnung zum Kauf oder zur Miete mit Preis, Zimmern, Wohnfläche, Lage und Bild. |  |
| [`open_house_schedule`](open_house_schedule.md) | Besichtigungstermin | Ein Besichtigungstermin einer Immobilie mit Uhrzeit, Adresse und Anmeldelink. |  |
| [`car_listing`](car_listing.md) | Fahrzeugangebot | Ein Auto oder anderes Fahrzeug zum Verkauf mit Marke, Modell, Baujahr, Kilometerstand, Kraftstoff und Preis. |  |
| [`room_type_card`](room_type_card.md) | Zimmerangebot | Ein Hotelzimmer mit Preis pro Nacht, Gästezahl und Buchungslink. |  |
| [`menu_item`](menu_item.md) | Gericht | Ein Gericht oder Getränk der Speisekarte mit Preis, Beschreibung und Allergenen. |  |
| [`daily_specials`](daily_specials.md) | Tagesgericht | Das Gericht oder Angebot des Tages eines Restaurants oder Cafés. |  |
| [`travel_package`](travel_package.md) | Reiseangebot | Eine Reise mit Ziel, Nächten, Reisebeginn, Preis und Buchungslink. |  |
| [`course_offer`](course_offer.md) | Kursangebot | Ein Kurs mit Beginn, Dauer, Niveau, freien Plätzen, Preis und Anmeldelink. |  |
| [`donation_progress`](donation_progress.md) | Spendenziel | Ein Spendenziel mit dem bisher gesammelten Betrag als Fortschrittsbalken und Spendenlink. |  |
| [`donate_button`](donate_button.md) | Spendenschaltfläche | Eine Schaltfläche, die zur Spendenseite führt. |  |
| [`donation_amount_picker`](donation_amount_picker.md) | Spendenbeträge | Vorgegebene Spendenbeträge zur Auswahl, jeder ein Link zur Spendenseite mit diesem Betrag. |  |
| [`crowdfunding_rewards`](crowdfunding_rewards.md) | Crowdfunding-Dankeschön | Eine Belohnungsstufe einer Crowdfunding-Kampagne mit Betrag, Lieferung, Unterstützern und verbleibender Anzahl. |  |
| [`auction_lot`](auction_lot.md) | Auktionslos | Ein Artikel in einer Auktion mit aktuellem Gebot, Zahl der Gebote und verbleibender Zeit. |  |
| [`classified_ad`](classified_ad.md) | Kleinanzeige | Eine Kleinanzeige mit Artikel, Preis, Zustand, Ort und Kontakt. |  |
| [`seller_info`](seller_info.md) | Verkäuferinformationen | Der Verkäufer eines Marktplatzangebots mit Bewertung, Ort und Link zum Verkäufer. |  |
| [`utm_link`](utm_link.md) | Kampagnenlink | Ein Link im Satz, an dessen Adresse Kampagnenparameter (Quelle, Medium, Name) angehängt werden. |  |
| [`hashtag_campaign`](hashtag_campaign.md) | Kampagnen-Hashtag | Der Hashtag einer Kampagne im Satz, optional verlinkt. |  |
| [`affiliate_program_cta`](affiliate_program_cta.md) | Einladung zum Partnerprogramm | Eine Einladung zum Partnerprogramm mit Provision und Bewerbungslink. |  |
| [`community_invite`](community_invite.md) | Community-Einladung | Eine Einladung in eine Community, ein Forum oder eine Gruppe, mit Mitgliedern und Link. |  |
| [`order_tracking_link`](order_tracking_link.md) | Sendungsverfolgung | Ein Link zur Verfolgung einer Bestellung oder Sendung. |  |
| [`voucher_instructions`](voucher_instructions.md) | Einlösehinweise | Die Schritte zum Einlösen eines Gutscheins oder Geschenkgutscheins, mit seinem Code. |  |
| [`gift_option`](gift_option.md) | Geschenkoption | Ein Hinweis, dass eine Bestellung als Geschenk verpackt oder mit Gruß versandt werden kann, und was es kostet. |  |
| [`bulk_order_inquiry`](bulk_order_inquiry.md) | Großbestellanfrage | Eine Einladung, Preise für große Mengen anzufragen, ab einer Mindestmenge. |  |
| [`trade_account_cta`](trade_account_cta.md) | Einladung zum Geschäftskundenkonto | Eine Einladung an Unternehmen, ein Geschäftskundenkonto mit seinen Vorteilen zu eröffnen. |  |
| [`price_on_request`](price_on_request.md) | Preis auf Anfrage | Ein Hinweis „Preis auf Anfrage“ im Satz, der zur Anfrage verlinkt. |  |
| [`reservation_deposit`](reservation_deposit.md) | Reservierungsanzahlung | Die Anzahlung für eine Reservierung, und ob sie erstattet wird. |  |
| [`license_key_display`](license_key_display.md) | Lizenzschlüssel | Ein Software-Lizenzschlüssel zum Kopieren, mit Produkt und Version. |  |
| [`pay_later_notice`](pay_later_notice.md) | Hinweis auf späteres Bezahlen | Ein Hinweis, dass der Leser innerhalb einer Frist bezahlen kann, mit Anbieter und Bedingungen. |  |
| [`click_and_collect`](click_and_collect.md) | Online bestellen, im Geschäft abholen | Online bestellen und im Geschäft abholen, mit der Zeit bis zur Abholbereitschaft. |  |
| [`same_day_delivery`](same_day_delivery.md) | Lieferung am selben Tag | Ein Hinweis, dass Bestellungen bis zu einer Uhrzeit noch am selben Tag ankommen, in einer Region. |  |
| [`unboxing_list`](unboxing_list.md) | Lieferumfang | Die Liste von allem, was mit einem Produkt geliefert wird. |  |
| [`renewal_reminder`](renewal_reminder.md) | Verlängerungserinnerung | Eine Erinnerung, dass ein Abo oder eine Lizenz zu einem Datum endet, mit Verlängerungslink. |  |
| [`event_promo`](event_promo.md) | Veranstaltungswerbung | Werbung für eine Veranstaltung mit Datum, Ort, Bild und Link. |  |
| [`review_request`](review_request.md) | Bewertungsbitte | Eine Bitte an den Kunden, ein gekauftes Produkt zu bewerten, mit Link zum Bewertungsformular. |  |
| [`membership_join`](membership_join.md) | Einladung zur Mitgliedschaft | Eine Einladung, Mitglied zu werden, mit Preis und Vorteilen. |  |
| [`comparison_pick`](comparison_pick.md) | Vergleichsauszeichnung | Eine redaktionelle Auszeichnung in einem Vergleich, etwa Testsieger oder Preis-Leistungs-Sieger, im Satz. |  |
| [`price_disclaimer`](price_disclaimer.md) | Preishinweis mit Stand | Ein Hinweis, dass sich Preise seit einem Datum geändert haben können, wie auf Vergleichs- und Affiliate-Seiten. |  |
| [`service_card`](service_card.md) | Dienstleistungskarte | Eine Dienstleistung des Unternehmens, mit Umfang, Einsatzgebiet und Link. |  |
| [`pre_sale_access`](pre_sale_access.md) | Vorverkaufszugang | Früher Zugang zu einem Sale oder Tickets für Mitglieder, mit Startdatum und Zugangscode. |  |
| [`rrp_price`](rrp_price.md) | Unverbindliche Preisempfehlung | Ein Preis im Vergleich zur unverbindlichen Preisempfehlung des Herstellers, im Satz. |  |
| [`savings_badge`](savings_badge.md) | Ersparnis | Der Betrag, den der Leser spart, etwa 20 EUR gespart, im Satz. |  |
| [`quantity_discount_notice`](quantity_discount_notice.md) | Mengenrabatt | Ein Rabatt ab einer Menge, etwa 10 Prozent ab drei Stück, im Satz. |  |
| [`warranty_extension_offer`](warranty_extension_offer.md) | Garantieverlängerung | Ein Angebot, die Garantie eines Produkts um Jahre zu verlängern, mit Preis. |  |
| [`insurance_offer`](insurance_offer.md) | Versicherungsangebot | Eine Versicherung zum Kauf, etwa Geräte- oder Reiseversicherung, mit Anbieter und Preis. |  |
| [`service_package`](service_package.md) | Leistungspaket | Ein Paket von Dienstleistungen mit Leistungsumfang und Preis. |  |
| [`announcement`](announcement.md) | Ankündigung | Eine Ankündigung wie eine neue Funktion oder ein neues Produkt, mit Datum und Link zu mehr Informationen. |  |
| [`integration_grid`](integration_grid.md) | Integrationen | Die Werkzeuge und Dienste, mit denen ein Produkt zusammenarbeitet. |  |
| [`system_requirements`](system_requirements.md) | Systemanforderungen | Die Hardware und Software, die ein Produkt braucht. |  |
| [`compatibility_note`](compatibility_note.md) | Kompatibilitätshinweis | Für welche Modelle oder Geräte ein Teil oder Zubehör passt, im Satz. |  |
| [`verified_purchase_badge`](verified_purchase_badge.md) | Verifizierter Kauf | Eine Kennzeichnung, dass eine Bewertung von einem Kunden stammt, der das Produkt gekauft hat, im Satz. |  |
| [`tax_free_shopping`](tax_free_shopping.md) | Steuerfreies Einkaufen | Ein Hinweis, dass Reisende von außerhalb eines Landes die Mehrwertsteuer erstattet bekommen, mit Link zu den Bedingungen. |  |
| [`duty_and_customs_note`](duty_and_customs_note.md) | Hinweis zu Zoll und Einfuhrabgaben | Ein Hinweis zu Zöllen und Einfuhrsteuern bei Lieferungen ins Ausland. |  |
| [`currency_notice`](currency_notice.md) | Währungshinweis | Ein Hinweis, dass Preise in einer Währung angezeigt und in einer anderen berechnet werden. |  |
| [`carbon_offset_note`](carbon_offset_note.md) | Klimahinweis zum Versand | Ein Hinweis, wie der Shop die Emissionen des Versands verringert oder ausgleicht, mit Link zu den Details. |  |
| [`packaging_info`](packaging_info.md) | Verpackungsinformationen | Worin ein Produkt verpackt ist und wie die Verpackung entsorgt wird. |  |
| [`repairability_score`](repairability_score.md) | Reparierbarkeitsindex | Der Reparierbarkeitsindex eines Geräts von 10, mit Link zu den Details. |  |
| [`deposit_return_note`](deposit_return_note.md) | Pfandhinweis | Das Pfand auf Flaschen oder Behälter, das bei Rückgabe erstattet wird. |  |
| [`weee_notice`](weee_notice.md) | Hinweis zu Elektroaltgeräten | Die Rücknahme von Elektroaltgeräten, über die Händler von Elektrogeräten informieren müssen. |  |
| [`battery_disposal_notice`](battery_disposal_notice.md) | Hinweis zur Batterieentsorgung | Der Hinweis, dass Altbatterien nicht in den Hausmüll gehören und wo sie zurückgenommen werden. |  |
| [`textile_composition`](textile_composition.md) | Textilkennzeichnung | Die Faserzusammensetzung eines Textilprodukts in Prozent. |  |
| [`food_business_operator`](food_business_operator.md) | Lebensmittelunternehmer | Name und Anschrift des für ein Lebensmittel verantwortlichen Unternehmens, wie es die Kennzeichnungsregeln verlangen. |  |
| [`alcohol_content`](alcohol_content.md) | Alkoholgehalt | Der Alkoholgehalt eines Getränks in Volumenprozent, im Satz. |  |
| [`dangerous_goods_warning`](dangerous_goods_warning.md) | Gefahrenhinweis | Das Signalwort und die Gefahrenhinweise eines gefährlichen Produkts. |  |
| [`cancel_contract_button`](cancel_contract_button.md) | Kündigungsschaltfläche | Die Schaltfläche, die zur Online-Kündigung eines Vertrags führt, wie es das Verbraucherrecht verlangt. |  |
| [`charity_registration_number`](charity_registration_number.md) | Registernummer der gemeinnützigen Organisation | Die Registernummer einer gemeinnützigen Organisation und das Register, in dem sie eingetragen ist. |  |
| [`b2b_only_notice`](b2b_only_notice.md) | Hinweis nur für Geschäftskunden | Ein Hinweis, dass der Shop nur an Unternehmen verkauft und Preise ohne Mehrwertsteuer gelten. |  |
| [`stamp_card`](stamp_card.md) | Stempelkarte | Eine Stempelkarte mit gesammelten Stempeln und den für die Belohnung nötigen. |  |
| [`loyalty_tier`](loyalty_tier.md) | Treuestufe | Eine Stufe eines Treueprogramms mit ihren Vorteilen. |  |
| [`winner_announcement`](winner_announcement.md) | Gewinnerbekanntgabe | Die Bekanntgabe der Gewinner eines Gewinnspiels, mit Datum. |  |
| [`coupon_collection`](coupon_collection.md) | Gutscheinsammlung | Mehrere Gutscheine zusammen. |  |
| [`price_list`](price_list.md) | Preisliste | Eine Liste von Leistungen oder Artikeln mit Preisen, etwa im Salon oder in der Werkstatt. |  |
| [`price_list_item`](price_list_item.md) | Preislisteneintrag | Eine Zeile einer Preisliste: Name, Preis und kurzer Hinweis. |  |
| [`table_reservation`](table_reservation.md) | Tischreservierung | Eine Einladung, einen Tisch zu reservieren, mit Telefon, Öffnungszeiten und Buchungslink. |  |
| [`happy_hour`](happy_hour.md) | Happy Hour | Eine tägliche Zeit mit günstigeren Preisen, mit Uhrzeit und Rabatt. |  |
| [`amenities_list`](amenities_list.md) | Ausstattung | Die Ausstattung eines Hotels, Zimmers, einer Wohnung oder eines Veranstaltungsorts. |  |
| [`check_in_times`](check_in_times.md) | An- und Abreisezeiten | Ab wann Gäste anreisen können und bis wann sie abreisen müssen. |  |
| [`cancellation_policy`](cancellation_policy.md) | Stornobedingungen | Bis wann eine Buchung kostenlos storniert werden kann und welche Gebühren danach gelten. |  |
| [`energy_certificate`](energy_certificate.md) | Energieausweis | Die Energiekennwerte eines Gebäudes, wie sie Immobilienanzeigen nennen müssen: Klasse, Bedarf und Ausweisart. |  |
| [`commission_notice`](commission_notice.md) | Hinweis zur Maklerprovision | Die Provision, die Käufer oder Mieter an den Makler zahlen. |  |
| [`impact_statistic`](impact_statistic.md) | Spendenwirkung | Was eine Spende in bestimmter Höhe bewirkt. |  |
| [`matching_gift_notice`](matching_gift_notice.md) | Verdopplungsaktion | Eine Aktion, in der ein Förderer jede Spende bis zu einem Datum oder Betrag verdoppelt. |  |
| [`tax_receipt_info`](tax_receipt_info.md) | Hinweis zur Absetzbarkeit | Ein Hinweis, dass Spenden steuerlich absetzbar sind und Bescheinigungen verschickt werden. |  |
| [`sponsor_list`](sponsor_list.md) | Sponsoren | Die Sponsoren einer Veranstaltung, eines Projekts oder einer Organisation, mit Dank. |  |
| [`editorial_rating`](editorial_rating.md) | Redaktionelle Bewertung | Die Bewertung eines Produkts durch die Redaktion, mit Gesamtnote und Platz für Kriterien. |  |
| [`rating_criteria`](rating_criteria.md) | Bewertungskriterium | Ein Kriterium einer redaktionellen Bewertung mit seiner Note. |  |
| [`paywall`](paywall.md) | Hinweis auf Mitgliederinhalt | Ein Hinweis, dass der Rest eines Textes für Abonnenten ist, mit Links zum Abonnieren und Anmelden. |  |
| [`press_contact`](press_contact.md) | Pressekontakt | Der Kontakt für Journalisten: Name, Telefon und E-Mail. |  |
| [`media_kit`](media_kit.md) | Pressemappe | Ein Download von Logos, Fotos und Fakten für Journalisten. |  |
| [`company_boilerplate`](company_boilerplate.md) | Unternehmensprofil | Der Standardabsatz über das Unternehmen am Ende einer Pressemitteilung. |  |
| [`embargo_notice`](embargo_notice.md) | Sperrfristhinweis | Ein Hinweis, dass eine Pressemitteilung nicht vor einem Datum veröffentlicht werden darf. |  |
| [`order_cutoff_notice`](order_cutoff_notice.md) | Bestellschlusshinweis | Der letzte Bestelltag für eine Lieferung vor einem Feiertag oder Datum. |  |
| [`marketplace_notice`](marketplace_notice.md) | Marktplatzhinweis | Ein Hinweis, dass ein Artikel von einem anderen Verkäufer verkauft und versandt wird, nicht vom Shop selbst. |  |
| [`contract_summary`](contract_summary.md) | Vertragszusammenfassung | Die wesentlichen Vertragsbedingungen vor Abschluss: Preis, Laufzeit, Kündigungsfrist und Verlängerung. |  |
| [`sms_signup`](sms_signup.md) | SMS-Anmeldung | Wie man sich für Angebote per SMS anmeldet: das Stichwort und die Kurzwahl. |  |

250 Tags.
