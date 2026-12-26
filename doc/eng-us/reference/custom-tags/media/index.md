# Custom tags of the media family

The media family of the kernel custom tag library (Exponential 6.0.15): images and galleries from the media library, video and audio players, documents, design and music tags, maps, and third-party embeds behind the consent facade. Every tag has its own page with its attributes and an example. Third-party tags load nothing from the provider until the reader chose to; first-party tags read the media library through the safe fetches of the customtag module (`fetch( 'customtag', 'media_image' )` and the like), which return only what the reader may see.

## Images, video, audio and documents from the media library (89)

| Tag | Description | Default set |
| --- | --- | --- |
| [Figure](figure.md) `figure` | An image from the media library with a caption, credit and license. | yes |
| [Image gallery](image_gallery.md) `image_gallery` | A grid of images from a folder or from the images placed inside it, opened large in a lightbox. | yes |
| [Image carousel](image_carousel.md) `image_carousel` | A row of images from a folder that the reader moves through with buttons, swiping or the arrow keys. | yes |
| [Stories viewer](stories_viewer.md) `stories_viewer` | Full-height images from a folder that the reader taps through one by one, like social media stories. |  |
| [Lightbox image](lightbox_image.md) `lightbox_image` | A small image that opens large in a lightbox, with its caption. | yes |
| [Image comparison](image_compare.md) `image_compare` | Two images of the same view, before and after, compared with a slider. | yes |
| [Image with hotspots](image_hotspots.md) `image_hotspots` | An image with numbered points that open a short note when chosen. |  |
| [Hotspot](image_hotspot.md) `image_hotspot` | One point on an image with hotspots, with a title and a note. |  |
| [Zoomable image](image_zoom.md) `image_zoom` | An image with a magnifier that shows details when the reader points at it or presses a button. |  |
| [360 panorama](panorama_360.md) `panorama_360` | A wide or 360-degree panorama the reader pans by dragging, scrolling or with buttons. |  |
| [Photo essay](photo_essay.md) `photo_essay` | A sequence of large images from a folder, each with its caption, told as a story. |  |
| [Image mosaic](image_mosaic.md) `image_mosaic` | A collage of images from a folder in a fixed pattern of large and small tiles. |  |
| [Animated image player](gif_player.md) `gif_player` | An animated GIF or WebP that starts still and plays only when the reader chooses to. |  |
| [Vector image](svg_image.md) `svg_image` | An SVG drawing from the media library, shown as an image with a text alternative. |  |
| [Icon](icon.md) `icon` | An icon from the icon set of the site, decorative or with a label for screen readers. | yes |
| [Inline image](icon_image.md) `icon_image` | A small image from the media library inside a line of text, decorative or with a text alternative. |  |
| [Avatar](avatar.md) `avatar` | A round portrait of a person or a placeholder with their initials, inside the text. |  |
| [Logo](logo.md) `logo` | An organization logo from the media library with a link to its website. |  |
| [Logo wall](logo_wall.md) `logo_wall` | A grid or scrolling row of client or partner logos from a folder. |  |
| [Audio player](audio.md) `audio` | An audio file from the media library with a player, a title and a link to its transcript. | yes |
| [Podcast episode](podcast_episode.md) `podcast_episode` | A podcast episode with its player, number, date and show notes. | yes |
| [Audio playlist](audio_playlist.md) `audio_playlist` | A playlist of the audio files in a folder, played one after the other. |  |
| [Video file](video_file.md) `video_file` | A video file from the media library with a poster image and captions, played in the browser. | yes |
| [Video playlist](video_playlist.md) `video_playlist` | A player for the video files in a folder with a list to choose the next one. |  |
| [Video with chapters](video_chapters.md) `video_chapters` | A video file with a list of chapters that jump to their place in the video. |  |
| [Background video](video_background.md) `video_background` | A muted, looping video behind a section of text, with a pause button and a still image for reduced motion. |  |
| [Video pop-up](video_popup.md) `video_popup` | A poster image with a play button that opens a video file in a dialog. |  |
| [Video with transcript](video_transcript.md) `video_transcript` | A video file with an interactive transcript that follows the video and jumps to a line when chosen. |  |
| [Video with audio description](audio_described_video.md) `audio_described_video` | A video file with a switch to a version that has an audio description for blind and partially sighted readers. |  |
| [Sound clip](sound_clip.md) `sound_clip` | A short sound inside a line of text, played with a small button. |  |
| [Pronunciation](pronunciation.md) `pronunciation` | A word with its phonetic spelling and a recording of how it is said. |  |
| [File attachment](file_attachment.md) `file_attachment` | A file from the media library with its type, size and a download link. | yes |
| [File list](file_list.md) `file_list` | A list of the files in a folder with their types, sizes and download links. |  |
| [PDF viewer](pdf_viewer.md) `pdf_viewer` | A PDF file from the media library shown in the page, with a download link that always works. | yes |
| [Slide deck](slideshow_deck.md) `slideshow_deck` | Presentation slides, exported as images into a folder, shown one at a time with slide numbers. |  |
| [Framed screenshot](screenshot_frame.md) `screenshot_frame` | A screenshot shown inside a browser, phone, tablet or laptop frame. |  |
| [Video comparison](video_compare.md) `video_compare` | Two video files side by side that play, pause and seek together, for before and after. |  |
| [Video grid](video_grid.md) `video_grid` | A grid of the videos in a folder, each shown with its poster and opened in a dialog. |  |
| [Short video strip](reels_strip.md) `reels_strip` | A horizontal strip of short vertical videos from a folder that play when chosen. |  |
| [Color swatch](color_swatch.md) `color_swatch` | A color sample with its name and value, inside the text. |  |
| [Color palette](palette.md) `palette` | A row of color swatches that shows a color palette. |  |
| [Font specimen](font_specimen.md) `font_specimen` | A sample of a font family in several sizes with its name. |  |
| [Mood board](mood_board.md) `mood_board` | A loose collage of images, color swatches and notes for a design idea. |  |
| [Artwork](artwork.md) `artwork` | A work of art with the artist, title, year, medium and dimensions, like a museum label. |  |
| [Deep zoom image](deep_zoom_image.md) `deep_zoom_image` | A large image the reader zooms into and pans around, for maps, plans and artworks. |  |
| [Static map](static_map.md) `static_map` | A map picture from the media library with a link to the place on OpenStreetMap, with no third-party requests. | yes |
| [Voice message](voice_message.md) `voice_message` | A recorded voice message with its speaker, date, player and a transcript to open. |  |
| [Annotated image](annotated_image.md) `annotated_image` | An image with numbered markers and a matching list of notes below it. |  |
| [360 product spin](image_spin.md) `image_spin` | An object turned around by dragging or with a slider, from a folder of photos taken in a circle. |  |
| [Image swap](image_hover_swap.md) `image_hover_swap` | An image that changes to a second one when the reader points at it, focuses it or presses a button. |  |
| [Social post card](social_post_card.md) `social_post_card` | A post from a social network shown as a static card with a link, with no third-party requests. |  |
| [Album track](album_track.md) `album_track` | One track of an album track list with its number, artist, duration and an optional player. |  |
| [Album track list](album_tracklist.md) `album_tracklist` | An album with its cover, artist, year and the list of its tracks. |  |
| [Radio stream](radio_player.md) `radio_player` | A live internet radio stream with a play and stop button that loads nothing until played. |  |
| [Ambient sound](ambient_sound_toggle.md) `ambient_sound_toggle` | Optional background sound that is off until the reader switches it on. |  |
| [Scrollytelling](scrollytelling.md) `scrollytelling` | A story where an image stays in view and changes as the reader scrolls through the text steps. |  |
| [Scrollytelling step](scrollytelling_step.md) `scrollytelling_step` | One step of a scrollytelling story: an image and the text shown next to it. |  |
| [Photo credit](photo_credit.md) `photo_credit` | A short credit line for a photo or other media, with an optional link to the creator. |  |
| [Media license](image_license.md) `image_license` | A license badge for media, such as a Creative Commons license, linked to the license text. |  |
| [Image with visible description](alt_text_reveal.md) `alt_text_reveal` | An image whose text alternative every reader can open and read below it. |  |
| [Light and dark image](theme_image.md) `theme_image` | An image with a second version that is shown when the reader uses dark mode. |  |
| [Art-directed picture](responsive_picture.md) `responsive_picture` | An image with a different crop or picture for small screens. |  |
| [Infographic](infographic.md) `infographic` | An infographic or chart image with a full text version the reader can open. | yes |
| [Comic strip](comic_strip.md) `comic_strip` | A comic strip of panels from a folder, read in order with a text version of each panel. |  |
| [Image time-lapse](image_timelapse.md) `image_timelapse` | Photos of the same place over time from a folder, moved through with a time slider. |  |
| [Audio comparison](audio_compare.md) `audio_compare` | Two recordings, such as before and after, switched at the same moment to hear the difference. |  |
| [Soundboard](soundboard.md) `soundboard` | A grid of buttons that each play one of the sounds in a folder. |  |
| [Read aloud](read_aloud.md) `read_aloud` | A button that reads the text inside the tag aloud with the browser voice. |  |
| [Photo details](photo_metadata.md) `photo_metadata` | The camera, lens and exposure settings of a photo, as photographers note them. |  |
| [Image download](image_download.md) `image_download` | An image offered for download in several sizes, such as a press photo or wallpaper. |  |
| [Film screening](film_screening.md) `film_screening` | A film screening with its poster, date, start time, venue, language version and a ticket link. |  |
| [Vinyl record](vinyl_record.md) `vinyl_record` | A vinyl record with its cover, artist, record label, catalog number, size, speed and year. |  |
| [Radio show](radio_show.md) `radio_show` | A radio show with its station, host, airtime, picture and a link to listen. |  |
| [Audiobook](audiobook.md) `audiobook` | An audiobook with its author, narrator, duration, cover and a sample to listen to. |  |
| [Podcast](podcast_series.md) `podcast_series` | A podcast show with its cover, host, description and feed address. |  |
| [Podcast subscribe links](podcast_subscribe.md) `podcast_subscribe` | Links to follow a podcast in the reader's app: Apple Podcasts, Spotify, another app and the RSS feed. |  |
| [Podcast episode list](podcast_episode_list.md) `podcast_episode_list` | The episodes in a podcast folder, newest first, each with a player. |  |
| [Song lyrics](lyrics.md) `lyrics` | The lyrics of a song with its verses and chorus, and who wrote them. |  |
| [Sheet music](sheet_music.md) `sheet_music` | Sheet music as an image or PDF, with the composer, key and instrument. |  |
| [Chord chart](chord_chart.md) `chord_chart` | Song text with chords above the words, kept in their place on every screen. |  |
| [Guitar tablature](guitar_tab.md) `guitar_tab` | Guitar or bass tablature in a fixed-width block with its tuning. |  |
| [Setlist](setlist.md) `setlist` | The songs played at a concert, in order, with the venue and date. |  |
| [Media credits](media_credits.md) `media_credits` | A list of the people and sources behind the images, video and sound of a page. |  |
| [Sensitive media](sensitive_media.md) `sensitive_media` | Images or video hidden behind a content warning until the reader chooses to see them. |  |
| [Flipbook](flipbook.md) `flipbook` | The pages of a magazine or brochure from a folder of page images, turned one spread at a time. |  |
| [Video loop](video_loop.md) `video_loop` | A short silent video clip that loops like an animated image, with a pause button. |  |
| [Video clip](video_clip.md) `video_clip` | A part of a longer video file, from a start time to an end time. |  |
| [Sign language video](sign_language_video.md) `sign_language_video` | A video file with a sign language interpreter video shown beside it and kept in step. |  |
| [Media timestamp](media_timestamp.md) `media_timestamp` | A time in the text, such as 12:30, that jumps to that moment in a video or audio player on the page. |  |

## Maps and allowed pages (consent) (5)

| Tag | Description | Default set |
| --- | --- | --- |
| [Map](map.md) `map` | A place on OpenStreetMap or Google Maps that loads only after the reader chose to, with a link that always works. | yes |
| [Route map](map_route.md) `map_route` | Directions from one place to another on Google Maps, loaded only after the reader chose to. |  |
| [Street View](street_view.md) `street_view` | A street-level view of a place on Google Street View, loaded only after the reader chose to. |  |
| [Weather map](weather_widget.md) `weather_widget` | A live weather map around a place from Windy, loaded only after the reader chose to. |  |
| [Embedded page](iframe_embed.md) `iframe_embed` | A page from a site the administrator allowed, in a frame that loads only after the reader chose to. |  |

## Third-party providers (consent) (156)

| Tag | Description | Default set |
| --- | --- | --- |
| [Dailymotion video](dailymotion_video.md) `dailymotion_video` | A Dailymotion video that loads only after the reader chose to. |  |
| [Twitch video](twitch_video.md) `twitch_video` | A recorded Twitch broadcast that loads only after the reader chose to. |  |
| [Twitch clip](twitch_clip.md) `twitch_clip` | A short Twitch clip that loads only after the reader chose to. |  |
| [Twitch live channel](twitch_channel.md) `twitch_channel` | The live stream of a Twitch channel, loaded only after the reader chose to. |  |
| [Wistia video](wistia_video.md) `wistia_video` | A video hosted on Wistia that loads only after the reader chose to. |  |
| [Loom recording](loom_video.md) `loom_video` | A Loom screen recording that loads only after the reader chose to. |  |
| [Vidyard video](vidyard_video.md) `vidyard_video` | A video hosted on Vidyard that loads only after the reader chose to. |  |
| [TED talk](ted_talk.md) `ted_talk` | A TED talk that loads only after the reader chose to. |  |
| [Rumble video](rumble_video.md) `rumble_video` | A Rumble video that loads only after the reader chose to. |  |
| [Bilibili video](bilibili_video.md) `bilibili_video` | A Bilibili video that loads only after the reader chose to. |  |
| [Streamable video](streamable_video.md) `streamable_video` | A short video hosted on Streamable that loads only after the reader chose to. |  |
| [Odysee video](odysee_video.md) `odysee_video` | An Odysee video that loads only after the reader chose to. |  |
| [YouTube playlist](youtube_playlist.md) `youtube_playlist` | A YouTube playlist that loads from youtube-nocookie.com only after the reader chose to. |  |
| [Vimeo showcase](vimeo_showcase.md) `vimeo_showcase` | A Vimeo showcase of several videos that loads only after the reader chose to. |  |
| [Vimeo live event](vimeo_live_event.md) `vimeo_live_event` | A Vimeo live event that loads only after the reader chose to. |  |
| [Facebook video](facebook_video.md) `facebook_video` | A public Facebook video that loads only after the reader chose to. |  |
| [TikTok video](tiktok_video.md) `tiktok_video` | A TikTok video that loads only after the reader chose to. |  |
| [Internet Archive item](internet_archive_item.md) `internet_archive_item` | A film, recording or book from the Internet Archive that loads only after the reader chose to. |  |
| [JW Player video](jwplayer_video.md) `jwplayer_video` | A video from a JW Player library that loads only after the reader chose to. |  |
| [Brightcove video](brightcove_video.md) `brightcove_video` | A video from a Brightcove account that loads only after the reader chose to. |  |
| [Mux video](mux_video.md) `mux_video` | A video streamed by Mux that loads only after the reader chose to. |  |
| [Cloudflare Stream video](cloudflare_stream_video.md) `cloudflare_stream_video` | A video from Cloudflare Stream that loads only after the reader chose to. |  |
| [Bunny Stream video](bunny_stream_video.md) `bunny_stream_video` | A video from Bunny Stream that loads only after the reader chose to. |  |
| [Niconico video](niconico_video.md) `niconico_video` | A Niconico video that loads only after the reader chose to. |  |
| [Google Drive file](google_drive_file.md) `google_drive_file` | A shared video, PDF or other file from Google Drive that loads only after the reader chose to. |  |
| [Instagram post](instagram_post.md) `instagram_post` | An Instagram post or reel that loads only after the reader chose to. |  |
| [Kaltura video](kaltura_video.md) `kaltura_video` | A video from a Kaltura account that loads only after the reader chose to. |  |
| [VK video](vk_video.md) `vk_video` | A VK video that loads only after the reader chose to. |  |
| [Kick live channel](kick_channel.md) `kick_channel` | The live stream of a Kick channel, loaded only after the reader chose to. |  |
| [SproutVideo video](sproutvideo_video.md) `sproutvideo_video` | A video hosted on SproutVideo that loads only after the reader chose to. |  |
| [Synthesia video](synthesia_video.md) `synthesia_video` | A video made with Synthesia that loads only after the reader chose to. |  |
| [Descript recording](descript_video.md) `descript_video` | A recording shared from Descript that loads only after the reader chose to. |  |
| [Tella recording](tella_video.md) `tella_video` | A screen recording shared from Tella that loads only after the reader chose to. |  |
| [api.video video](api_video_video.md) `api_video_video` | A video hosted on api.video that loads only after the reader chose to. |  |
| [Gumlet video](gumlet_video.md) `gumlet_video` | A video hosted on Gumlet that loads only after the reader chose to. |  |
| [Edpuzzle video lesson](edpuzzle_lesson.md) `edpuzzle_lesson` | An Edpuzzle video lesson with questions that loads only after the reader chose to. |  |
| [PeerTube video](peertube_video.md) `peertube_video` | A video from a PeerTube instance the site allows, loaded only after the reader chose to. |  |
| [OK video](ok_video.md) `ok_video` | A video from OK that loads only after the reader chose to. |  |
| [Rutube video](rutube_video.md) `rutube_video` | A Rutube video that loads only after the reader chose to. |  |
| [VideoPress video](videopress_video.md) `videopress_video` | A VideoPress video that loads only after the reader chose to. |  |
| [Kinescope video](kinescope_video.md) `kinescope_video` | A video hosted on Kinescope that loads only after the reader chose to. |  |
| [StreamYard broadcast](streamyard_broadcast.md) `streamyard_broadcast` | A StreamYard live or recorded broadcast that loads only after the reader chose to. |  |
| [Wikimedia Commons media file](wikimedia_commons_media.md) `wikimedia_commons_media` | A video or sound file from Wikimedia Commons that loads only after the reader chose to. |  |
| [Spotify player](spotify_embed.md) `spotify_embed` | A Spotify track, album, playlist or podcast that loads only after the reader chose to. |  |
| [SoundCloud track](soundcloud_track.md) `soundcloud_track` | A SoundCloud track or set that loads only after the reader chose to. |  |
| [Apple Podcasts player](apple_podcasts_episode.md) `apple_podcasts_episode` | A podcast or episode from Apple Podcasts that loads only after the reader chose to. |  |
| [Apple Music player](apple_music_embed.md) `apple_music_embed` | A song, album or playlist from Apple Music that loads only after the reader chose to. |  |
| [Mixcloud show](mixcloud_show.md) `mixcloud_show` | A Mixcloud mix or radio show that loads only after the reader chose to. |  |
| [Bandcamp player](bandcamp_player.md) `bandcamp_player` | A Bandcamp album or track that loads only after the reader chose to. |  |
| [Deezer player](deezer_player.md) `deezer_player` | A Deezer track, album, playlist or podcast that loads only after the reader chose to. |  |
| [Audiomack player](audiomack_player.md) `audiomack_player` | An Audiomack song, album or playlist that loads only after the reader chose to. |  |
| [Buzzsprout episode](buzzsprout_episode.md) `buzzsprout_episode` | A podcast episode hosted on Buzzsprout that loads only after the reader chose to. |  |
| [Transistor episode](transistor_episode.md) `transistor_episode` | A podcast episode hosted on Transistor that loads only after the reader chose to. |  |
| [Simplecast episode](simplecast_episode.md) `simplecast_episode` | A podcast episode hosted on Simplecast that loads only after the reader chose to. |  |
| [Libsyn episode](libsyn_episode.md) `libsyn_episode` | A podcast episode hosted on Libsyn that loads only after the reader chose to. |  |
| [Audioboom episode](audioboom_episode.md) `audioboom_episode` | A podcast episode hosted on Audioboom that loads only after the reader chose to. |  |
| [TuneIn radio station](tunein_station.md) `tunein_station` | A radio station from TuneIn that loads only after the reader chose to. |  |
| [Podbean episode](podbean_episode.md) `podbean_episode` | A podcast episode hosted on Podbean that loads only after the reader chose to. |  |
| [Spreaker episode](spreaker_episode.md) `spreaker_episode` | A podcast episode hosted on Spreaker that loads only after the reader chose to. |  |
| [Captivate episode](captivate_episode.md) `captivate_episode` | A podcast episode hosted on Captivate that loads only after the reader chose to. |  |
| [Acast episode](acast_episode.md) `acast_episode` | A podcast episode hosted on Acast that loads only after the reader chose to. |  |
| [Omny Studio episode](omny_episode.md) `omny_episode` | A podcast episode hosted on Omny Studio that loads only after the reader chose to. |  |
| [Megaphone episode](megaphone_episode.md) `megaphone_episode` | A podcast episode hosted on Megaphone that loads only after the reader chose to. |  |
| [Audius player](audius_player.md) `audius_player` | An Audius track, album or playlist that loads only after the reader chose to. |  |
| [TIDAL player](tidal_player.md) `tidal_player` | A TIDAL track, album, playlist or video that loads only after the reader chose to. |  |
| [Freesound sound](freesound_sound.md) `freesound_sound` | A sound from Freesound that loads only after the reader chose to. |  |
| [Vocaroo voice recording](vocaroo_recording.md) `vocaroo_recording` | A voice recording from Vocaroo that loads only after the reader chose to. |  |
| [iHeart podcast](iheart_podcast.md) `iheart_podcast` | A podcast from iHeart that loads only after the reader chose to. |  |
| [RedCircle episode](redcircle_episode.md) `redcircle_episode` | A podcast episode hosted on RedCircle that loads only after the reader chose to. |  |
| [Ausha podcast](ausha_podcast.md) `ausha_podcast` | A podcast hosted on Ausha that loads only after the reader chose to. |  |
| [ART19 episode](art19_episode.md) `art19_episode` | A podcast episode hosted on ART19 that loads only after the reader chose to. |  |
| [RSS.com episode](rss_com_episode.md) `rss_com_episode` | A podcast episode hosted on RSS.com that loads only after the reader chose to. |  |
| [X post](x_post.md) `x_post` | A post from X (formerly Twitter) that loads only after the reader chose to. |  |
| [Mastodon post](mastodon_post.md) `mastodon_post` | A post from a Mastodon server the site allows, loaded only after the reader chose to. |  |
| [Bluesky post](bluesky_post.md) `bluesky_post` | A Bluesky post that loads only after the reader chose to. |  |
| [Threads post](threads_post.md) `threads_post` | A Threads post that loads only after the reader chose to. |  |
| [Facebook post](facebook_post.md) `facebook_post` | A public Facebook post that loads only after the reader chose to. |  |
| [Facebook page timeline](facebook_page.md) `facebook_page` | The timeline of a public Facebook page, loaded only after the reader chose to. |  |
| [LinkedIn post](linkedin_post.md) `linkedin_post` | A public LinkedIn post that loads only after the reader chose to. |  |
| [Reddit post](reddit_post.md) `reddit_post` | A Reddit post that loads only after the reader chose to. |  |
| [Pinterest pin](pinterest_pin.md) `pinterest_pin` | A Pinterest pin that loads only after the reader chose to. |  |
| [Telegram post](telegram_post.md) `telegram_post` | A post from a public Telegram channel, loaded only after the reader chose to. |  |
| [Pixelfed post](pixelfed_post.md) `pixelfed_post` | A photo post from a Pixelfed server the site allows, loaded only after the reader chose to. |  |
| [Flickr photo](flickr_photo.md) `flickr_photo` | A Flickr photo that loads only after the reader chose to. |  |
| [Imgur post](imgur_post.md) `imgur_post` | An Imgur image or album that loads only after the reader chose to. |  |
| [GIPHY animation](giphy_gif.md) `giphy_gif` | An animation from GIPHY that loads only after the reader chose to. |  |
| [Tenor animation](tenor_gif.md) `tenor_gif` | An animation from Tenor that loads only after the reader chose to. |  |
| [Behance project](behance_project.md) `behance_project` | A Behance portfolio project that loads only after the reader chose to. |  |
| [Getty Images photo](getty_image.md) `getty_image` | A photo from the free Getty Images embed program, loaded only after the reader chose to. |  |
| [Google Slides presentation](google_slides.md) `google_slides` | A shared Google Slides presentation that loads only after the reader chose to. |  |
| [Google Docs document](google_doc.md) `google_doc` | A shared or published Google Docs document that loads only after the reader chose to. |  |
| [Google Drive folder](google_drive_folder.md) `google_drive_folder` | The file list of a shared Google Drive folder, loaded only after the reader chose to. |  |
| [SlideShare presentation](slideshare_deck.md) `slideshare_deck` | A SlideShare presentation that loads only after the reader chose to. |  |
| [Speaker Deck presentation](speakerdeck_deck.md) `speakerdeck_deck` | A Speaker Deck presentation that loads only after the reader chose to. |  |
| [Prezi presentation](prezi_presentation.md) `prezi_presentation` | A Prezi presentation that loads only after the reader chose to. |  |
| [Canva design](canva_design.md) `canva_design` | A shared Canva design or presentation that loads only after the reader chose to. |  |
| [Issuu publication](issuu_publication.md) `issuu_publication` | A magazine or catalog from Issuu that loads only after the reader chose to. |  |
| [Calameo publication](calameo_publication.md) `calameo_publication` | A publication from Calameo that loads only after the reader chose to. |  |
| [Scribd document](scribd_document.md) `scribd_document` | A Scribd document that loads only after the reader chose to. |  |
| [Office document preview](document_preview.md) `document_preview` | A public Word, Excel or PowerPoint file shown in the Microsoft viewer after the reader chose to. |  |
| [Pitch presentation](pitch_presentation.md) `pitch_presentation` | A Pitch presentation that loads only after the reader chose to. |  |
| [Gamma presentation](gamma_presentation.md) `gamma_presentation` | A Gamma presentation or document that loads only after the reader chose to. |  |
| [Heyzine flipbook](heyzine_flipbook.md) `heyzine_flipbook` | A page-turning flipbook from Heyzine that loads only after the reader chose to. |  |
| [Box shared file](box_file.md) `box_file` | A file or folder shared from Box that loads only after the reader chose to. |  |
| [OneDrive file](onedrive_file.md) `onedrive_file` | A file shared from OneDrive that loads only after the reader chose to. |  |
| [Coda doc](coda_doc.md) `coda_doc` | A published Coda doc that loads only after the reader chose to. |  |
| [Microsoft Sway](sway_presentation.md) `sway_presentation` | A Microsoft Sway story or presentation that loads only after the reader chose to. |  |
| [Visme project](visme_project.md) `visme_project` | A Visme presentation or infographic that loads only after the reader chose to. |  |
| [Piktochart visual](piktochart_visual.md) `piktochart_visual` | A Piktochart infographic or report that loads only after the reader chose to. |  |
| [Yumpu publication](yumpu_publication.md) `yumpu_publication` | A magazine from Yumpu that loads only after the reader chose to. |  |
| [DocumentCloud document](documentcloud_document.md) `documentcloud_document` | A source document from DocumentCloud that loads only after the reader chose to. |  |
| [IIIF viewer](iiif_viewer.md) `iiif_viewer` | A IIIF manifest of a museum or library object, shown in a viewer after the reader chose to. |  |
| [CodePen demo](codepen_pen.md) `codepen_pen` | A CodePen demo that loads only after the reader chose to. |  |
| [JSFiddle demo](jsfiddle_fiddle.md) `jsfiddle_fiddle` | A JSFiddle demo that loads only after the reader chose to. |  |
| [CodeSandbox project](codesandbox_sandbox.md) `codesandbox_sandbox` | A CodeSandbox project that loads only after the reader chose to. |  |
| [StackBlitz project](stackblitz_project.md) `stackblitz_project` | A StackBlitz project that loads only after the reader chose to. |  |
| [Replit project](replit_project.md) `replit_project` | A Replit project that loads only after the reader chose to. |  |
| [p5.js sketch](p5js_sketch.md) `p5js_sketch` | A p5.js sketch that loads only after the reader chose to. |  |
| [Scratch project](scratch_project.md) `scratch_project` | A Scratch project that loads only after the reader chose to. |  |
| [asciinema terminal recording](asciinema_recording.md) `asciinema_recording` | A terminal session recorded with asciinema, loaded only after the reader chose to. |  |
| [JS Bin demo](jsbin_bin.md) `jsbin_bin` | A JS Bin demo that loads only after the reader chose to. |  |
| [Trinket project](trinket_project.md) `trinket_project` | A runnable Trinket code project that loads only after the reader chose to. |  |
| [Tinkercad design](tinkercad_design.md) `tinkercad_design` | A Tinkercad 3D design or circuit that loads only after the reader chose to. |  |
| [Shadertoy shader](shadertoy_shader.md) `shadertoy_shader` | A Shadertoy shader that loads paused, only after the reader chose to. |  |
| [Figma file](figma_file.md) `figma_file` | A Figma design, prototype or board that loads only after the reader chose to. |  |
| [Miro board](miro_board.md) `miro_board` | A Miro whiteboard that loads only after the reader chose to. |  |
| [Whimsical board](whimsical_board.md) `whimsical_board` | A Whimsical flowchart, wireframe or board that loads only after the reader chose to. |  |
| [Lucid diagram](lucid_diagram.md) `lucid_diagram` | A Lucidchart or Lucidspark diagram that loads only after the reader chose to. |  |
| [draw.io diagram](drawio_diagram.md) `drawio_diagram` | A public draw.io diagram file shown in the diagrams.net viewer after the reader chose to. |  |
| [Sketchfab 3D model](sketchfab_model.md) `sketchfab_model` | A Sketchfab 3D model that loads only after the reader chose to. |  |
| [Matterport 3D tour](matterport_tour.md) `matterport_tour` | A Matterport 3D walk-through of a space, loaded only after the reader chose to. |  |
| [Kuula 360 tour](kuula_tour.md) `kuula_tour` | A Kuula 360-degree photo or tour that loads only after the reader chose to. |  |
| [Polycam 3D capture](polycam_capture.md) `polycam_capture` | A Polycam 3D scan that loads only after the reader chose to. |  |
| [Spline 3D scene](spline_scene.md) `spline_scene` | An interactive Spline 3D scene that loads only after the reader chose to. |  |
| [Vectary 3D model](vectary_model.md) `vectary_model` | A Vectary 3D model that loads only after the reader chose to. |  |
| [ThingLink scene](thinglink_scene.md) `thinglink_scene` | An interactive ThingLink image, video or tour that loads only after the reader chose to. |  |
| [Genially creation](genially_creation.md) `genially_creation` | An interactive Genially presentation or game that loads only after the reader chose to. |  |
| [H5P content](h5p_content.md) `h5p_content` | Interactive H5P learning content from h5p.org, loaded only after the reader chose to. |  |
| [GeoGebra applet](geogebra_applet.md) `geogebra_applet` | A GeoGebra math applet that loads only after the reader chose to. |  |
| [p3d.in 3D model](p3d_model.md) `p3d_model` | A p3d.in 3D model that loads only after the reader chose to. |  |
| [CloudPano virtual tour](cloudpano_tour.md) `cloudpano_tour` | A CloudPano virtual tour that loads only after the reader chose to. |  |
| [Momento360 photo](momento360_photo.md) `momento360_photo` | A Momento360 360-degree photo that loads only after the reader chose to. |  |
| [Roundme tour](roundme_tour.md) `roundme_tour` | A Roundme 360-degree tour that loads only after the reader chose to. |  |
| [Luma 3D capture](luma_capture.md) `luma_capture` | A Luma AI 3D capture that loads only after the reader chose to. |  |
| [PhET simulation](phet_simulation.md) `phet_simulation` | A PhET science or math simulation that loads only after the reader chose to. |  |
| [LearningApps exercise](learningapps_app.md) `learningapps_app` | A LearningApps exercise that loads only after the reader chose to. |  |
| [Google My Maps map](google_my_map.md) `google_my_map` | A custom map made with Google My Maps, loaded only after the reader chose to. |  |
| [uMap map](umap_map.md) `umap_map` | A custom OpenStreetMap map made with uMap, loaded only after the reader chose to. |  |
| [Felt map](felt_map.md) `felt_map` | A Felt map that loads only after the reader chose to. |  |
| [ArcGIS web map](arcgis_map.md) `arcgis_map` | An ArcGIS web map that loads only after the reader chose to. |  |
| [ArcGIS StoryMap](arcgis_storymap.md) `arcgis_storymap` | An ArcGIS StoryMap that loads only after the reader chose to. |  |
| [komoot tour](komoot_tour.md) `komoot_tour` | A hiking or cycling tour from komoot that loads only after the reader chose to. |  |
| [Mapillary street image](mapillary_image.md) `mapillary_image` | A street-level image from Mapillary that loads only after the reader chose to. |  |
| [AllTrails trail](alltrails_trail.md) `alltrails_trail` | A trail map from AllTrails that loads only after the reader chose to. |  |
| [Wikiloc trail](wikiloc_trail.md) `wikiloc_trail` | A trail from Wikiloc that loads only after the reader chose to. |  |
| [Ride with GPS route](ridewithgps_route.md) `ridewithgps_route` | A cycling route or ride from Ride with GPS, loaded only after the reader chose to. |  |
