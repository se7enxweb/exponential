# Custom Tags der Familie Medien

Die Familie Medien der Custom-Tag-Bibliothek des Kernels (Exponential 6.0.15): Bilder und Galerien aus der Mediathek, Video- und Audioplayer, Dokumente, Gestaltungs- und Musik-Tags, Karten und Einbettungen von Drittanbietern hinter der Einwilligungsfassade. Jedes Tag hat eine eigene Seite mit Attributen und Beispiel. Tags von Drittanbietern laden nichts vom Anbieter, bevor die Leserin oder der Leser zustimmt; eigene Tags lesen die Mediathek über die sicheren Fetch-Funktionen des Moduls customtag (`fetch( 'customtag', 'media_image' )` und ähnliche), die nur liefern, was die Leserin oder der Leser sehen darf.

## Bilder, Video, Audio und Dokumente aus der Mediathek (50)

| Tag | Beschreibung | Standardsatz |
| --- | --- | --- |
| [Abbildung](figure.md) `figure` | Ein Bild aus der Mediathek mit Bildunterschrift, Bildnachweis und Lizenz. | ja |
| [Bildergalerie](image_gallery.md) `image_gallery` | Ein Raster aus Bildern eines Ordners oder aus eingefügten Bildern, groß in einer Lightbox geöffnet. | ja |
| [Bilderkarussell](image_carousel.md) `image_carousel` | Eine Reihe von Bildern eines Ordners, durch die man mit Schaltflächen, Wischen oder Pfeiltasten blättert. | ja |
| [Story-Ansicht](stories_viewer.md) `stories_viewer` | Bilder eines Ordners in voller Höhe, durch die man wie bei Social-Media-Stories tippt. |  |
| [Lightbox-Bild](lightbox_image.md) `lightbox_image` | Ein kleines Bild, das sich groß in einer Lightbox öffnet, mit Bildunterschrift. | ja |
| [Bildvergleich](image_compare.md) `image_compare` | Zwei Bilder derselben Ansicht, vorher und nachher, mit einem Schieberegler verglichen. | ja |
| [Bild mit Hotspots](image_hotspots.md) `image_hotspots` | Ein Bild mit nummerierten Punkten, die beim Auswählen eine kurze Notiz öffnen. |  |
| [Bildpunkt](image_hotspot.md) `image_hotspot` | Ein Punkt auf einem Bild mit Hotspots, mit Titel und Notiz. |  |
| [Vergrößerbares Bild](image_zoom.md) `image_zoom` | Ein Bild mit Lupe, die Details zeigt, wenn man darauf zeigt oder eine Schaltfläche drückt. |  |
| [360-Grad-Panorama](panorama_360.md) `panorama_360` | Ein breites oder 360-Grad-Panorama, das man durch Ziehen, Scrollen oder mit Schaltflächen schwenkt. |  |
| [Fotoessay](photo_essay.md) `photo_essay` | Eine Folge großer Bilder eines Ordners mit Bildunterschriften, als Geschichte erzählt. |  |
| [Bildmosaik](image_mosaic.md) `image_mosaic` | Eine Collage aus Bildern eines Ordners in einem festen Muster großer und kleiner Kacheln. |  |
| [Player für animierte Bilder](gif_player.md) `gif_player` | Ein animiertes GIF oder WebP, das als Standbild beginnt und nur auf Wunsch abspielt. |  |
| [Vektorgrafik](svg_image.md) `svg_image` | Eine SVG-Zeichnung aus der Mediathek, als Bild mit Textalternative gezeigt. |  |
| [Symbol](icon.md) `icon` | Ein Symbol aus dem Symbolsatz der Site, dekorativ oder mit Beschriftung für Screenreader. | ja |
| [Inline-Bild](icon_image.md) `icon_image` | Ein kleines Bild aus der Mediathek in einer Textzeile, dekorativ oder mit Textalternative. |  |
| [Profilbild](avatar.md) `avatar` | Ein rundes Porträt einer Person oder ein Platzhalter mit Initialen, im Text. |  |
| [Firmenlogo](logo.md) `logo` | Ein Organisationslogo aus der Mediathek mit Link zur Website. |  |
| [Logowand](logo_wall.md) `logo_wall` | Ein Raster oder eine laufende Zeile mit Kunden- oder Partnerlogos aus einem Ordner. |  |
| [Audioplayer](audio.md) `audio` | Eine Audiodatei aus der Mediathek mit Player, Titel und Link zum Transkript. | ja |
| [Podcast-Episode](podcast_episode.md) `podcast_episode` | Eine Podcast-Episode mit Player, Nummer, Datum und Shownotes. | ja |
| [Audio-Playlist](audio_playlist.md) `audio_playlist` | Eine Playlist der Audiodateien eines Ordners, nacheinander abgespielt. |  |
| [Videodatei](video_file.md) `video_file` | Eine Videodatei aus der Mediathek mit Posterbild und Untertiteln, im Browser abgespielt. | ja |
| [Video-Playlist](video_playlist.md) `video_playlist` | Ein Player für die Videodateien eines Ordners mit einer Liste zur Auswahl des nächsten. |  |
| [Video mit Kapiteln](video_chapters.md) `video_chapters` | Eine Videodatei mit Kapitelliste, die zur jeweiligen Stelle im Video springt. |  |
| [Hintergrundvideo](video_background.md) `video_background` | Ein stummes, wiederholtes Video hinter einem Textabschnitt, mit Pausetaste und Standbild bei reduzierter Bewegung. |  |
| [Video-Pop-up](video_popup.md) `video_popup` | Ein Posterbild mit Wiedergabetaste, das eine Videodatei in einem Dialog öffnet. |  |
| [Video mit Transkript](video_transcript.md) `video_transcript` | Eine Videodatei mit interaktivem Transkript, das dem Video folgt und auf Wunsch zur Zeile springt. |  |
| [Video mit Audiodeskription](audio_described_video.md) `audio_described_video` | Eine Videodatei mit Umschalter auf eine Fassung mit Audiodeskription für blinde und sehbehinderte Menschen. |  |
| [Klangbeispiel](sound_clip.md) `sound_clip` | Ein kurzer Klang in einer Textzeile, mit einer kleinen Schaltfläche abgespielt. |  |
| [Aussprache](pronunciation.md) `pronunciation` | Ein Wort mit Lautschrift und einer Aufnahme seiner Aussprache. |  |
| [Dateianhang](file_attachment.md) `file_attachment` | Eine Datei aus der Mediathek mit Typ, Größe und Download-Link. | ja |
| [Dateiliste](file_list.md) `file_list` | Eine Liste der Dateien eines Ordners mit Typ, Größe und Download-Link. |  |
| [PDF-Viewer](pdf_viewer.md) `pdf_viewer` | Eine PDF-Datei aus der Mediathek in der Seite angezeigt, mit Download-Link, der immer funktioniert. | ja |
| [Foliensatz](slideshow_deck.md) `slideshow_deck` | Präsentationsfolien, als Bilder in einen Ordner exportiert, einzeln mit Foliennummer gezeigt. |  |
| [Screenshot im Rahmen](screenshot_frame.md) `screenshot_frame` | Ein Screenshot in einem Browser-, Telefon-, Tablet- oder Laptop-Rahmen. |  |
| [Videovergleich](video_compare.md) `video_compare` | Zwei Videodateien nebeneinander, die gemeinsam abspielen, anhalten und springen, für vorher und nachher. |  |
| [Videoraster](video_grid.md) `video_grid` | Ein Raster der Videos eines Ordners, jeweils mit Posterbild, im Dialog geöffnet. |  |
| [Kurzvideo-Leiste](reels_strip.md) `reels_strip` | Eine waagerechte Leiste kurzer Hochkantvideos aus einem Ordner, die auf Wunsch abspielen. |  |
| [Farbmuster](color_swatch.md) `color_swatch` | Ein Farbmuster mit Name und Wert, im Text. |  |
| [Farbpalette](palette.md) `palette` | Eine Reihe von Farbmustern, die eine Farbpalette zeigt. |  |
| [Schriftmuster](font_specimen.md) `font_specimen` | Ein Muster einer Schriftfamilie in mehreren Größen mit Namen. |  |
| [Moodboard](mood_board.md) `mood_board` | Eine lockere Collage aus Bildern, Farbmustern und Notizen zu einer Gestaltungsidee. |  |
| [Kunstwerk](artwork.md) `artwork` | Ein Kunstwerk mit Künstler, Titel, Jahr, Technik und Maßen, wie ein Museumsschild. |  |
| [Bild mit Tiefenzoom](deep_zoom_image.md) `deep_zoom_image` | Ein großes Bild zum Hineinzoomen und Verschieben, für Karten, Pläne und Kunstwerke. |  |
| [Statische Karte](static_map.md) `static_map` | Ein Kartenbild aus der Mediathek mit Link zum Ort auf OpenStreetMap, ohne Anfragen an Dritte. | ja |
| [Weltuhr](world_clock.md) `world_clock` | Die aktuelle Ortszeit eines Ortes in einer anderen Zeitzone. |  |
| [Beschriftetes Bild](annotated_image.md) `annotated_image` | Ein Bild mit nummerierten Markierungen und einer passenden Liste von Anmerkungen darunter. |  |
| [360-Grad-Produktdrehung](image_spin.md) `image_spin` | Ein Objekt, das man durch Ziehen oder mit einem Regler dreht, aus einem Ordner rundum aufgenommener Fotos. |  |
| [Bildwechsel](image_hover_swap.md) `image_hover_swap` | Ein Bild, das zu einem zweiten wechselt, wenn man darauf zeigt, es fokussiert oder eine Schaltfläche drückt. |  |
