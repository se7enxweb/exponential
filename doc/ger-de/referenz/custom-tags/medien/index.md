# Custom Tags der Familie Medien

Die Familie Medien der Custom-Tag-Bibliothek des Kernels (Exponential 6.0.15): Bilder und Galerien aus der Mediathek, Video- und Audioplayer, Dokumente, Gestaltungs- und Musik-Tags, Karten und Einbettungen von Drittanbietern hinter der Einwilligungsfassade. Jedes Tag hat eine eigene Seite mit Attributen und Beispiel. Tags von Drittanbietern laden nichts vom Anbieter, bevor die Leserin oder der Leser zustimmt; eigene Tags lesen die Mediathek über die sicheren Fetch-Funktionen des Moduls customtag (`fetch( 'customtag', 'media_image' )` und ähnliche), die nur liefern, was die Leserin oder der Leser sehen darf.

## Bilder, Video, Audio und Dokumente aus der Mediathek (89)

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
| [Sprachnachricht](voice_message.md) `voice_message` | Eine aufgenommene Sprachnachricht mit sprechender Person, Datum, Player und aufklappbarem Transkript. |  |
| [Beschriftetes Bild](annotated_image.md) `annotated_image` | Ein Bild mit nummerierten Markierungen und einer passenden Liste von Anmerkungen darunter. |  |
| [360-Grad-Produktdrehung](image_spin.md) `image_spin` | Ein Objekt, das man durch Ziehen oder mit einem Regler dreht, aus einem Ordner rundum aufgenommener Fotos. |  |
| [Bildwechsel](image_hover_swap.md) `image_hover_swap` | Ein Bild, das zu einem zweiten wechselt, wenn man darauf zeigt, es fokussiert oder eine Schaltfläche drückt. |  |
| [Social-Media-Karte](social_post_card.md) `social_post_card` | Ein Beitrag aus einem sozialen Netzwerk als statische Karte mit Link, ohne Anfragen an Dritte. |  |
| [Album-Einzeltitel](album_track.md) `album_track` | Ein Titel einer Album-Titelliste mit Nummer, Künstler, Dauer und optionalem Player. |  |
| [Album-Titelliste](album_tracklist.md) `album_tracklist` | Ein Album mit Cover, Künstler, Jahr und der Liste seiner Titel. |  |
| [Radiostream](radio_player.md) `radio_player` | Ein Live-Internetradio mit Start- und Stopptaste, das bis zum Abspielen nichts lädt. |  |
| [Hintergrundklang](ambient_sound_toggle.md) `ambient_sound_toggle` | Optionaler Hintergrundklang, der aus ist, bis man ihn einschaltet. |  |
| [Scroll-Erzählung](scrollytelling.md) `scrollytelling` | Eine Geschichte, bei der ein Bild sichtbar bleibt und sich beim Scrollen durch die Textschritte ändert. |  |
| [Scrollytelling-Schritt](scrollytelling_step.md) `scrollytelling_step` | Ein Schritt einer Scrollytelling-Geschichte: ein Bild und der Text daneben. |  |
| [Fotonachweis](photo_credit.md) `photo_credit` | Eine kurze Nachweiszeile für ein Foto oder anderes Medium, mit optionalem Link zur Urheberin oder zum Urheber. |  |
| [Medienlizenz](image_license.md) `image_license` | Ein Lizenzhinweis für Medien, etwa eine Creative-Commons-Lizenz, verlinkt mit dem Lizenztext. |  |
| [Bild mit sichtbarer Beschreibung](alt_text_reveal.md) `alt_text_reveal` | Ein Bild, dessen Textalternative alle Lesenden darunter öffnen und lesen können. |  |
| [Bild für hell und dunkel](theme_image.md) `theme_image` | Ein Bild mit einer zweiten Fassung, die im dunklen Modus gezeigt wird. |  |
| [Bild mit Bildausschnitten](responsive_picture.md) `responsive_picture` | Ein Bild mit anderem Ausschnitt oder Motiv für kleine Bildschirme. |  |
| [Infografik](infographic.md) `infographic` | Eine Infografik oder ein Diagrammbild mit vollständiger Textfassung zum Aufklappen. | ja |
| [Comicstrip](comic_strip.md) `comic_strip` | Ein Comicstrip aus Bildern eines Ordners, der Reihe nach gelesen, mit Textfassung jedes Bildes. |  |
| [Bild-Zeitraffer](image_timelapse.md) `image_timelapse` | Fotos desselben Ortes über die Zeit aus einem Ordner, mit einem Zeitregler durchlaufen. |  |
| [Klangvergleich](audio_compare.md) `audio_compare` | Zwei Aufnahmen, etwa vorher und nachher, im selben Moment umgeschaltet, um den Unterschied zu hören. |  |
| [Geräuschtafel](soundboard.md) `soundboard` | Ein Raster aus Schaltflächen, die je einen der Klänge eines Ordners abspielen. |  |
| [Vorlesen](read_aloud.md) `read_aloud` | Eine Schaltfläche, die den Text im Tag mit der Stimme des Browsers vorliest. |  |
| [Fotodetails](photo_metadata.md) `photo_metadata` | Kamera, Objektiv und Belichtungswerte eines Fotos, wie Fotografen sie angeben. |  |
| [Bild-Download](image_download.md) `image_download` | Ein Bild zum Download in mehreren Größen, etwa ein Pressefoto oder Hintergrundbild. |  |
| [Filmvorführung](film_screening.md) `film_screening` | Eine Filmvorführung mit Plakat, Datum, Beginn, Ort, Sprachfassung und Ticketlink. |  |
| [Schallplatte](vinyl_record.md) `vinyl_record` | Eine Schallplatte mit Cover, Künstler, Plattenfirma, Katalognummer, Größe, Drehzahl und Jahr. |  |
| [Radiosendung](radio_show.md) `radio_show` | Eine Radiosendung mit Sender, Moderation, Sendezeit, Bild und einem Link zum Anhören. |  |
| [Hörbuch](audiobook.md) `audiobook` | Ein Hörbuch mit Autor, Sprecher, Dauer, Cover und einer Hörprobe. |  |
| [Podcast-Sendung](podcast_series.md) `podcast_series` | Eine Podcast-Sendung mit Cover, Moderation, Beschreibung und Feed-Adresse. |  |
| [Podcast-Abo-Links](podcast_subscribe.md) `podcast_subscribe` | Links zum Abonnieren eines Podcasts in der eigenen App: Apple Podcasts, Spotify, eine weitere App und der RSS-Feed. |  |
| [Podcast-Episodenliste](podcast_episode_list.md) `podcast_episode_list` | Die Episoden eines Podcast-Ordners, neueste zuerst, jeweils mit Player. |  |
| [Liedtext](lyrics.md) `lyrics` | Der Text eines Liedes mit Strophen und Refrain und seinen Urhebern. |  |
| [Noten](sheet_music.md) `sheet_music` | Noten als Bild oder PDF, mit Komponist, Tonart und Instrument. |  |
| [Akkordblatt](chord_chart.md) `chord_chart` | Liedtext mit Akkorden über den Wörtern, auf jedem Bildschirm an ihrer Stelle. |  |
| [Gitarrentabulatur](guitar_tab.md) `guitar_tab` | Gitarren- oder Basstabulatur in einem Block mit fester Zeichenbreite und Stimmung. |  |
| [Songliste](setlist.md) `setlist` | Die bei einem Konzert gespielten Lieder in Reihenfolge, mit Spielort und Datum. |  |
| [Mediennachweise](media_credits.md) `media_credits` | Eine Liste der Personen und Quellen hinter Bildern, Video und Ton einer Seite. |  |
| [Sensible Medien](sensitive_media.md) `sensitive_media` | Bilder oder Videos hinter einem Inhaltshinweis, bis man sie sehen möchte. |  |
| [Blätterbuch](flipbook.md) `flipbook` | Die Seiten eines Magazins oder einer Broschüre aus einem Ordner mit Seitenbildern, Doppelseite für Doppelseite geblättert. |  |
| [Videoschleife](video_loop.md) `video_loop` | Ein kurzer stummer Videoclip, der wie ein animiertes Bild wiederholt, mit Pausetaste. |  |
| [Videoausschnitt](video_clip.md) `video_clip` | Ein Teil einer längeren Videodatei, von einer Start- bis zu einer Endzeit. |  |
| [Gebärdensprachvideo](sign_language_video.md) `sign_language_video` | Eine Videodatei mit einem Gebärdensprachvideo daneben, das synchron läuft. |  |
| [Medien-Zeitmarke](media_timestamp.md) `media_timestamp` | Eine Zeitangabe im Text, etwa 12:30, die zu dieser Stelle in einem Video- oder Audioplayer der Seite springt. |  |

## Karten und erlaubte Seiten (Einwilligung) (5)

| Tag | Beschreibung | Standardsatz |
| --- | --- | --- |
| [Karte](map.md) `map` | Ein Ort auf OpenStreetMap oder Google Maps, der erst nach Zustimmung lädt, mit einem Link, der immer funktioniert. | ja |
| [Routenkarte](map_route.md) `map_route` | Eine Wegbeschreibung von einem Ort zu einem anderen auf Google Maps, erst nach Zustimmung geladen. |  |
| [Straßenansicht](street_view.md) `street_view` | Eine Straßenansicht eines Ortes in Google Street View, erst nach Zustimmung geladen. |  |
| [Wetterkarte](weather_widget.md) `weather_widget` | Eine Live-Wetterkarte rund um einen Ort von Windy, erst nach Zustimmung geladen. |  |
| [Eingebettete Seite](iframe_embed.md) `iframe_embed` | Eine Seite einer vom Administrator erlaubten Site, in einem Rahmen, der erst nach Zustimmung lädt. |  |

## Drittanbieter (Einwilligung) (156)

| Tag | Beschreibung | Standardsatz |
| --- | --- | --- |
| [Dailymotion-Video](dailymotion_video.md) `dailymotion_video` | Ein Dailymotion-Video, das erst lädt, wenn die Leserin oder der Leser es möchte. |  |
| [Twitch-Video](twitch_video.md) `twitch_video` | Eine aufgezeichnete Twitch-Übertragung, die erst nach Zustimmung lädt. |  |
| [Twitch-Clip](twitch_clip.md) `twitch_clip` | Ein kurzer Twitch-Clip, der erst nach Zustimmung lädt. |  |
| [Twitch-Livekanal](twitch_channel.md) `twitch_channel` | Der Livestream eines Twitch-Kanals, erst nach Zustimmung geladen. |  |
| [Wistia-Video](wistia_video.md) `wistia_video` | Ein bei Wistia gehostetes Video, das erst nach Zustimmung lädt. |  |
| [Loom-Aufnahme](loom_video.md) `loom_video` | Eine Loom-Bildschirmaufnahme, die erst nach Zustimmung lädt. |  |
| [Vidyard-Video](vidyard_video.md) `vidyard_video` | Ein bei Vidyard gehostetes Video, das erst nach Zustimmung lädt. |  |
| [TED-Vortrag](ted_talk.md) `ted_talk` | Ein TED-Vortrag, der erst nach Zustimmung lädt. |  |
| [Rumble-Video](rumble_video.md) `rumble_video` | Ein Rumble-Video, das erst nach Zustimmung lädt. |  |
| [Bilibili-Video](bilibili_video.md) `bilibili_video` | Ein Bilibili-Video, das erst nach Zustimmung lädt. |  |
| [Streamable-Video](streamable_video.md) `streamable_video` | Ein kurzes Video bei Streamable, das erst nach Zustimmung lädt. |  |
| [Odysee-Video](odysee_video.md) `odysee_video` | Ein Odysee-Video, das erst nach Zustimmung lädt. |  |
| [YouTube-Playlist](youtube_playlist.md) `youtube_playlist` | Eine YouTube-Playlist, die erst nach Zustimmung von youtube-nocookie.com lädt. |  |
| [Vimeo-Showcase](vimeo_showcase.md) `vimeo_showcase` | Ein Vimeo-Showcase mit mehreren Videos, der erst nach Zustimmung lädt. |  |
| [Vimeo-Liveveranstaltung](vimeo_live_event.md) `vimeo_live_event` | Eine Vimeo-Liveveranstaltung, die erst nach Zustimmung lädt. |  |
| [Facebook-Video](facebook_video.md) `facebook_video` | Ein öffentliches Facebook-Video, das erst nach Zustimmung lädt. |  |
| [TikTok-Video](tiktok_video.md) `tiktok_video` | Ein TikTok-Video, das erst nach Zustimmung lädt. |  |
| [Internet-Archive-Objekt](internet_archive_item.md) `internet_archive_item` | Ein Film, eine Aufnahme oder ein Buch aus dem Internet Archive, erst nach Zustimmung geladen. |  |
| [JW-Player-Video](jwplayer_video.md) `jwplayer_video` | Ein Video aus einer JW-Player-Bibliothek, das erst nach Zustimmung lädt. |  |
| [Brightcove-Video](brightcove_video.md) `brightcove_video` | Ein Video aus einem Brightcove-Konto, das erst nach Zustimmung lädt. |  |
| [Mux-Video](mux_video.md) `mux_video` | Ein von Mux gestreamtes Video, das erst nach Zustimmung lädt. |  |
| [Cloudflare-Stream-Video](cloudflare_stream_video.md) `cloudflare_stream_video` | Ein Video aus Cloudflare Stream, das erst nach Zustimmung lädt. |  |
| [Bunny-Stream-Video](bunny_stream_video.md) `bunny_stream_video` | Ein Video aus Bunny Stream, das erst nach Zustimmung lädt. |  |
| [Niconico-Video](niconico_video.md) `niconico_video` | Ein Niconico-Video, das erst nach Zustimmung lädt. |  |
| [Google-Drive-Datei](google_drive_file.md) `google_drive_file` | Ein geteiltes Video, PDF oder eine andere Datei aus Google Drive, erst nach Zustimmung geladen. |  |
| [Instagram-Beitrag](instagram_post.md) `instagram_post` | Ein Instagram-Beitrag oder Reel, der erst nach Zustimmung lädt. |  |
| [Kaltura-Video](kaltura_video.md) `kaltura_video` | Ein Video aus einem Kaltura-Konto, das erst nach Zustimmung lädt. |  |
| [VK-Video](vk_video.md) `vk_video` | Ein VK-Video, das erst nach Zustimmung lädt. |  |
| [Kick-Livekanal](kick_channel.md) `kick_channel` | Der Livestream eines Kick-Kanals, erst nach Zustimmung geladen. |  |
| [SproutVideo-Video](sproutvideo_video.md) `sproutvideo_video` | Ein bei SproutVideo gehostetes Video, das erst nach Zustimmung lädt. |  |
| [Synthesia-Video](synthesia_video.md) `synthesia_video` | Ein mit Synthesia erstelltes Video, das erst nach Zustimmung lädt. |  |
| [Descript-Aufnahme](descript_video.md) `descript_video` | Eine aus Descript geteilte Aufnahme, die erst nach Zustimmung lädt. |  |
| [Tella-Aufnahme](tella_video.md) `tella_video` | Eine aus Tella geteilte Bildschirmaufnahme, die erst nach Zustimmung lädt. |  |
| [api.video-Video](api_video_video.md) `api_video_video` | Ein bei api.video gehostetes Video, das erst nach Zustimmung lädt. |  |
| [Gumlet-Video](gumlet_video.md) `gumlet_video` | Ein bei Gumlet gehostetes Video, das erst nach Zustimmung lädt. |  |
| [Edpuzzle-Videolektion](edpuzzle_lesson.md) `edpuzzle_lesson` | Eine Edpuzzle-Videolektion mit Fragen, die erst nach Zustimmung lädt. |  |
| [PeerTube-Video](peertube_video.md) `peertube_video` | Ein Video von einer erlaubten PeerTube-Instanz, erst nach Zustimmung geladen. |  |
| [OK-Video](ok_video.md) `ok_video` | Ein Video von OK, das erst nach Zustimmung lädt. |  |
| [Rutube-Video](rutube_video.md) `rutube_video` | Ein Rutube-Video, das erst nach Zustimmung lädt. |  |
| [VideoPress-Video](videopress_video.md) `videopress_video` | Ein VideoPress-Video, das erst nach Zustimmung lädt. |  |
| [Kinescope-Video](kinescope_video.md) `kinescope_video` | Ein bei Kinescope gehostetes Video, das erst nach Zustimmung lädt. |  |
| [StreamYard-Übertragung](streamyard_broadcast.md) `streamyard_broadcast` | Eine Live- oder aufgezeichnete StreamYard-Übertragung, erst nach Zustimmung geladen. |  |
| [Wikimedia-Commons-Mediendatei](wikimedia_commons_media.md) `wikimedia_commons_media` | Eine Video- oder Tondatei aus Wikimedia Commons, erst nach Zustimmung geladen. |  |
| [Spotify-Player](spotify_embed.md) `spotify_embed` | Ein Spotify-Titel, -Album, eine Playlist oder ein Podcast, erst nach Zustimmung geladen. |  |
| [SoundCloud-Titel](soundcloud_track.md) `soundcloud_track` | Ein SoundCloud-Titel oder -Set, der erst nach Zustimmung lädt. |  |
| [Apple-Podcasts-Player](apple_podcasts_episode.md) `apple_podcasts_episode` | Ein Podcast oder eine Episode aus Apple Podcasts, erst nach Zustimmung geladen. |  |
| [Apple-Music-Player](apple_music_embed.md) `apple_music_embed` | Ein Song, Album oder eine Playlist aus Apple Music, erst nach Zustimmung geladen. |  |
| [Mixcloud-Sendung](mixcloud_show.md) `mixcloud_show` | Ein Mixcloud-Mix oder eine Radiosendung, erst nach Zustimmung geladen. |  |
| [Bandcamp-Player](bandcamp_player.md) `bandcamp_player` | Ein Bandcamp-Album oder -Titel, der erst nach Zustimmung lädt. |  |
| [Deezer-Player](deezer_player.md) `deezer_player` | Ein Deezer-Titel, -Album, eine Playlist oder ein Podcast, erst nach Zustimmung geladen. |  |
| [Audiomack-Player](audiomack_player.md) `audiomack_player` | Ein Audiomack-Song, -Album oder eine Playlist, erst nach Zustimmung geladen. |  |
| [Buzzsprout-Episode](buzzsprout_episode.md) `buzzsprout_episode` | Eine bei Buzzsprout gehostete Podcast-Episode, erst nach Zustimmung geladen. |  |
| [Transistor-Episode](transistor_episode.md) `transistor_episode` | Eine bei Transistor gehostete Podcast-Episode, erst nach Zustimmung geladen. |  |
| [Simplecast-Episode](simplecast_episode.md) `simplecast_episode` | Eine bei Simplecast gehostete Podcast-Episode, erst nach Zustimmung geladen. |  |
| [Libsyn-Episode](libsyn_episode.md) `libsyn_episode` | Eine bei Libsyn gehostete Podcast-Episode, erst nach Zustimmung geladen. |  |
| [Audioboom-Episode](audioboom_episode.md) `audioboom_episode` | Eine bei Audioboom gehostete Podcast-Episode, erst nach Zustimmung geladen. |  |
| [TuneIn-Radiosender](tunein_station.md) `tunein_station` | Ein Radiosender von TuneIn, der erst nach Zustimmung lädt. |  |
| [Podbean-Episode](podbean_episode.md) `podbean_episode` | Eine bei Podbean gehostete Podcast-Episode, erst nach Zustimmung geladen. |  |
| [Spreaker-Episode](spreaker_episode.md) `spreaker_episode` | Eine bei Spreaker gehostete Podcast-Episode, erst nach Zustimmung geladen. |  |
| [Captivate-Episode](captivate_episode.md) `captivate_episode` | Eine bei Captivate gehostete Podcast-Episode, erst nach Zustimmung geladen. |  |
| [Acast-Episode](acast_episode.md) `acast_episode` | Eine bei Acast gehostete Podcast-Episode, erst nach Zustimmung geladen. |  |
| [Omny-Studio-Episode](omny_episode.md) `omny_episode` | Eine bei Omny Studio gehostete Podcast-Episode, erst nach Zustimmung geladen. |  |
| [Megaphone-Episode](megaphone_episode.md) `megaphone_episode` | Eine bei Megaphone gehostete Podcast-Episode, erst nach Zustimmung geladen. |  |
| [Audius-Player](audius_player.md) `audius_player` | Ein Audius-Titel, -Album oder eine Playlist, erst nach Zustimmung geladen. |  |
| [TIDAL-Player](tidal_player.md) `tidal_player` | Ein TIDAL-Titel, -Album, eine Playlist oder ein Video, erst nach Zustimmung geladen. |  |
| [Freesound-Geräusch](freesound_sound.md) `freesound_sound` | Ein Geräusch von Freesound, das erst nach Zustimmung lädt. |  |
| [Vocaroo-Sprachaufnahme](vocaroo_recording.md) `vocaroo_recording` | Eine Sprachaufnahme von Vocaroo, die erst nach Zustimmung lädt. |  |
| [iHeart-Podcast](iheart_podcast.md) `iheart_podcast` | Ein Podcast von iHeart, der erst nach Zustimmung lädt. |  |
| [RedCircle-Episode](redcircle_episode.md) `redcircle_episode` | Eine bei RedCircle gehostete Podcast-Episode, erst nach Zustimmung geladen. |  |
| [Ausha-Podcast](ausha_podcast.md) `ausha_podcast` | Ein bei Ausha gehosteter Podcast, der erst nach Zustimmung lädt. |  |
| [ART19-Episode](art19_episode.md) `art19_episode` | Eine bei ART19 gehostete Podcast-Episode, erst nach Zustimmung geladen. |  |
| [RSS.com-Episode](rss_com_episode.md) `rss_com_episode` | Eine bei RSS.com gehostete Podcast-Episode, erst nach Zustimmung geladen. |  |
| [X-Beitrag](x_post.md) `x_post` | Ein Beitrag von X (früher Twitter), der erst nach Zustimmung lädt. |  |
| [Mastodon-Beitrag](mastodon_post.md) `mastodon_post` | Ein Beitrag von einem erlaubten Mastodon-Server, erst nach Zustimmung geladen. |  |
| [Bluesky-Beitrag](bluesky_post.md) `bluesky_post` | Ein Bluesky-Beitrag, der erst nach Zustimmung lädt. |  |
| [Threads-Beitrag](threads_post.md) `threads_post` | Ein Threads-Beitrag, der erst nach Zustimmung lädt. |  |
| [Facebook-Beitrag](facebook_post.md) `facebook_post` | Ein öffentlicher Facebook-Beitrag, der erst nach Zustimmung lädt. |  |
| [Facebook-Seitenchronik](facebook_page.md) `facebook_page` | Die Chronik einer öffentlichen Facebook-Seite, erst nach Zustimmung geladen. |  |
| [LinkedIn-Beitrag](linkedin_post.md) `linkedin_post` | Ein öffentlicher LinkedIn-Beitrag, der erst nach Zustimmung lädt. |  |
| [Reddit-Beitrag](reddit_post.md) `reddit_post` | Ein Reddit-Beitrag, der erst nach Zustimmung lädt. |  |
| [Pinterest-Pin](pinterest_pin.md) `pinterest_pin` | Ein Pinterest-Pin, der erst nach Zustimmung lädt. |  |
| [Telegram-Beitrag](telegram_post.md) `telegram_post` | Ein Beitrag aus einem öffentlichen Telegram-Kanal, erst nach Zustimmung geladen. |  |
| [Pixelfed-Beitrag](pixelfed_post.md) `pixelfed_post` | Ein Fotobeitrag von einem erlaubten Pixelfed-Server, erst nach Zustimmung geladen. |  |
| [Flickr-Foto](flickr_photo.md) `flickr_photo` | Ein Flickr-Foto, das erst nach Zustimmung lädt. |  |
| [Imgur-Beitrag](imgur_post.md) `imgur_post` | Ein Imgur-Bild oder -Album, das erst nach Zustimmung lädt. |  |
| [GIPHY-Animation](giphy_gif.md) `giphy_gif` | Eine Animation von GIPHY, die erst nach Zustimmung lädt. |  |
| [Tenor-Animation](tenor_gif.md) `tenor_gif` | Eine Animation von Tenor, die erst nach Zustimmung lädt. |  |
| [Behance-Projekt](behance_project.md) `behance_project` | Ein Behance-Portfolioprojekt, das erst nach Zustimmung lädt. |  |
| [Getty-Images-Foto](getty_image.md) `getty_image` | Ein Foto aus dem kostenlosen Einbettungsangebot von Getty Images, erst nach Zustimmung geladen. |  |
| [Google-Präsentation](google_slides.md) `google_slides` | Eine geteilte Google-Präsentation, die erst nach Zustimmung lädt. |  |
| [Google-Docs-Dokument](google_doc.md) `google_doc` | Ein geteiltes oder veröffentlichtes Google-Docs-Dokument, erst nach Zustimmung geladen. |  |
| [Google-Drive-Ordner](google_drive_folder.md) `google_drive_folder` | Die Dateiliste eines geteilten Google-Drive-Ordners, erst nach Zustimmung geladen. |  |
| [SlideShare-Präsentation](slideshare_deck.md) `slideshare_deck` | Eine SlideShare-Präsentation, die erst nach Zustimmung lädt. |  |
| [Speaker-Deck-Präsentation](speakerdeck_deck.md) `speakerdeck_deck` | Eine Speaker-Deck-Präsentation, die erst nach Zustimmung lädt. |  |
| [Prezi-Präsentation](prezi_presentation.md) `prezi_presentation` | Eine Prezi-Präsentation, die erst nach Zustimmung lädt. |  |
| [Canva-Design](canva_design.md) `canva_design` | Ein geteiltes Canva-Design oder eine Präsentation, erst nach Zustimmung geladen. |  |
| [Issuu-Publikation](issuu_publication.md) `issuu_publication` | Ein Magazin oder Katalog von Issuu, der erst nach Zustimmung lädt. |  |
| [Calameo-Publikation](calameo_publication.md) `calameo_publication` | Eine Publikation von Calameo, die erst nach Zustimmung lädt. |  |
| [Scribd-Dokument](scribd_document.md) `scribd_document` | Ein Scribd-Dokument, das erst nach Zustimmung lädt. |  |
| [Office-Dokumentvorschau](document_preview.md) `document_preview` | Eine öffentliche Word-, Excel- oder PowerPoint-Datei im Microsoft-Viewer, erst nach Zustimmung. |  |
| [Pitch-Präsentation](pitch_presentation.md) `pitch_presentation` | Eine Pitch-Präsentation, die erst nach Zustimmung lädt. |  |
| [Gamma-Präsentation](gamma_presentation.md) `gamma_presentation` | Eine Gamma-Präsentation oder ein Dokument, erst nach Zustimmung geladen. |  |
| [Heyzine-Blätterkatalog](heyzine_flipbook.md) `heyzine_flipbook` | Ein Blätterkatalog von Heyzine, der erst nach Zustimmung lädt. |  |
| [Geteilte Box-Datei](box_file.md) `box_file` | Eine aus Box geteilte Datei oder ein Ordner, erst nach Zustimmung geladen. |  |
| [OneDrive-Datei](onedrive_file.md) `onedrive_file` | Eine aus OneDrive geteilte Datei, die erst nach Zustimmung lädt. |  |
| [Coda-Dokument](coda_doc.md) `coda_doc` | Ein veröffentlichtes Coda-Dokument, das erst nach Zustimmung lädt. |  |
| [Präsentation in Microsoft Sway](sway_presentation.md) `sway_presentation` | Eine Microsoft-Sway-Geschichte oder -Präsentation, erst nach Zustimmung geladen. |  |
| [Visme-Projekt](visme_project.md) `visme_project` | Eine Visme-Präsentation oder Infografik, erst nach Zustimmung geladen. |  |
| [Piktochart-Grafik](piktochart_visual.md) `piktochart_visual` | Eine Piktochart-Infografik oder ein Bericht, erst nach Zustimmung geladen. |  |
| [Yumpu-Publikation](yumpu_publication.md) `yumpu_publication` | Ein Magazin von Yumpu, das erst nach Zustimmung lädt. |  |
| [DocumentCloud-Dokument](documentcloud_document.md) `documentcloud_document` | Ein Quelldokument von DocumentCloud, das erst nach Zustimmung lädt. |  |
| [IIIF-Viewer](iiif_viewer.md) `iiif_viewer` | Ein IIIF-Manifest eines Museums- oder Bibliotheksobjekts, nach Zustimmung in einem Viewer gezeigt. |  |
| [CodePen-Demo](codepen_pen.md) `codepen_pen` | Eine CodePen-Demo, die erst nach Zustimmung lädt. |  |
| [JSFiddle-Demo](jsfiddle_fiddle.md) `jsfiddle_fiddle` | Eine JSFiddle-Demo, die erst nach Zustimmung lädt. |  |
| [CodeSandbox-Projekt](codesandbox_sandbox.md) `codesandbox_sandbox` | Ein CodeSandbox-Projekt, das erst nach Zustimmung lädt. |  |
| [StackBlitz-Projekt](stackblitz_project.md) `stackblitz_project` | Ein StackBlitz-Projekt, das erst nach Zustimmung lädt. |  |
| [Replit-Projekt](replit_project.md) `replit_project` | Ein Replit-Projekt, das erst nach Zustimmung lädt. |  |
| [p5.js-Sketch](p5js_sketch.md) `p5js_sketch` | Ein p5.js-Sketch, der erst nach Zustimmung lädt. |  |
| [Scratch-Projekt](scratch_project.md) `scratch_project` | Ein Scratch-Projekt, das erst nach Zustimmung lädt. |  |
| [asciinema-Terminalaufnahme](asciinema_recording.md) `asciinema_recording` | Eine mit asciinema aufgezeichnete Terminalsitzung, erst nach Zustimmung geladen. |  |
| [JS-Bin-Demo](jsbin_bin.md) `jsbin_bin` | Eine JS-Bin-Demo, die erst nach Zustimmung lädt. |  |
| [Trinket-Projekt](trinket_project.md) `trinket_project` | Ein ausführbares Trinket-Projekt, das erst nach Zustimmung lädt. |  |
| [Tinkercad-Entwurf](tinkercad_design.md) `tinkercad_design` | Ein Tinkercad-3D-Entwurf oder eine Schaltung, erst nach Zustimmung geladen. |  |
| [Shadertoy-Shader](shadertoy_shader.md) `shadertoy_shader` | Ein Shadertoy-Shader, der angehalten und erst nach Zustimmung lädt. |  |
| [Figma-Datei](figma_file.md) `figma_file` | Ein Figma-Design, -Prototyp oder -Board, erst nach Zustimmung geladen. |  |
| [Miro-Board](miro_board.md) `miro_board` | Ein Miro-Whiteboard, das erst nach Zustimmung lädt. |  |
| [Whimsical-Board](whimsical_board.md) `whimsical_board` | Ein Whimsical-Flussdiagramm, Wireframe oder Board, erst nach Zustimmung geladen. |  |
| [Lucid-Diagramm](lucid_diagram.md) `lucid_diagram` | Ein Lucidchart- oder Lucidspark-Diagramm, erst nach Zustimmung geladen. |  |
| [draw.io-Diagramm](drawio_diagram.md) `drawio_diagram` | Eine öffentliche draw.io-Diagrammdatei im diagrams.net-Viewer, erst nach Zustimmung. |  |
| [Sketchfab-3D-Modell](sketchfab_model.md) `sketchfab_model` | Ein Sketchfab-3D-Modell, das erst nach Zustimmung lädt. |  |
| [Matterport-3D-Rundgang](matterport_tour.md) `matterport_tour` | Ein Matterport-3D-Rundgang durch einen Raum, erst nach Zustimmung geladen. |  |
| [Kuula-360-Grad-Tour](kuula_tour.md) `kuula_tour` | Ein Kuula-360-Grad-Foto oder eine Tour, erst nach Zustimmung geladen. |  |
| [Polycam-3D-Scan](polycam_capture.md) `polycam_capture` | Ein Polycam-3D-Scan, der erst nach Zustimmung lädt. |  |
| [Spline-3D-Szene](spline_scene.md) `spline_scene` | Eine interaktive Spline-3D-Szene, die erst nach Zustimmung lädt. |  |
| [Vectary-3D-Modell](vectary_model.md) `vectary_model` | Ein Vectary-3D-Modell, das erst nach Zustimmung lädt. |  |
| [ThingLink-Szene](thinglink_scene.md) `thinglink_scene` | Ein interaktives ThingLink-Bild, -Video oder eine Tour, erst nach Zustimmung geladen. |  |
| [Genially-Inhalt](genially_creation.md) `genially_creation` | Eine interaktive Genially-Präsentation oder ein Spiel, erst nach Zustimmung geladen. |  |
| [H5P-Inhalt](h5p_content.md) `h5p_content` | Interaktiver H5P-Lerninhalt von h5p.org, erst nach Zustimmung geladen. |  |
| [GeoGebra-Applet](geogebra_applet.md) `geogebra_applet` | Ein GeoGebra-Mathematik-Applet, das erst nach Zustimmung lädt. |  |
| [p3d.in-3D-Modell](p3d_model.md) `p3d_model` | Ein p3d.in-3D-Modell, das erst nach Zustimmung lädt. |  |
| [CloudPano-Rundgang](cloudpano_tour.md) `cloudpano_tour` | Ein virtueller CloudPano-Rundgang, der erst nach Zustimmung lädt. |  |
| [Momento360-Foto](momento360_photo.md) `momento360_photo` | Ein Momento360-360-Grad-Foto, das erst nach Zustimmung lädt. |  |
| [Roundme-Tour](roundme_tour.md) `roundme_tour` | Eine Roundme-360-Grad-Tour, die erst nach Zustimmung lädt. |  |
| [Luma-3D-Aufnahme](luma_capture.md) `luma_capture` | Eine Luma-AI-3D-Aufnahme, die erst nach Zustimmung lädt. |  |
| [PhET-Simulation](phet_simulation.md) `phet_simulation` | Eine PhET-Simulation aus Naturwissenschaft oder Mathematik, erst nach Zustimmung geladen. |  |
| [LearningApps-Übung](learningapps_app.md) `learningapps_app` | Eine LearningApps-Übung, die erst nach Zustimmung lädt. |  |
| [Google-My-Maps-Karte](google_my_map.md) `google_my_map` | Eine mit Google My Maps erstellte Karte, erst nach Zustimmung geladen. |  |
| [uMap-Karte](umap_map.md) `umap_map` | Eine mit uMap erstellte OpenStreetMap-Karte, erst nach Zustimmung geladen. |  |
| [Felt-Karte](felt_map.md) `felt_map` | Eine Felt-Karte, die erst nach Zustimmung lädt. |  |
| [ArcGIS-Webkarte](arcgis_map.md) `arcgis_map` | Eine ArcGIS-Webkarte, die erst nach Zustimmung lädt. |  |
| [ArcGIS-StoryMap](arcgis_storymap.md) `arcgis_storymap` | Eine ArcGIS-StoryMap, die erst nach Zustimmung lädt. |  |
| [komoot-Tour](komoot_tour.md) `komoot_tour` | Eine Wander- oder Radtour von komoot, die erst nach Zustimmung lädt. |  |
| [Mapillary-Straßenbild](mapillary_image.md) `mapillary_image` | Ein Straßenbild von Mapillary, das erst nach Zustimmung lädt. |  |
| [AllTrails-Wanderweg](alltrails_trail.md) `alltrails_trail` | Eine Wegkarte von AllTrails, die erst nach Zustimmung lädt. |  |
| [Wikiloc-Route](wikiloc_trail.md) `wikiloc_trail` | Eine Route von Wikiloc, die erst nach Zustimmung lädt. |  |
| [Ride-with-GPS-Route](ridewithgps_route.md) `ridewithgps_route` | Eine Radroute oder Fahrt von Ride with GPS, erst nach Zustimmung geladen. |  |
