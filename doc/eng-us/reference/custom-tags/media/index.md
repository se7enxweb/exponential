# Custom tags of the media family

The media family of the kernel custom tag library (Exponential 6.0.15): images and galleries from the media library, video and audio players, documents, design and music tags, maps, and third-party embeds behind the consent facade. Every tag has its own page with its attributes and an example. Third-party tags load nothing from the provider until the reader chose to; first-party tags read the media library through the safe fetches of the customtag module (`fetch( 'customtag', 'media_image' )` and the like), which return only what the reader may see.

## Images, video, audio and documents from the media library (50)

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
| [World clock](world_clock.md) `world_clock` | The current local time of a place in another time zone. |  |
| [Annotated image](annotated_image.md) `annotated_image` | An image with numbered markers and a matching list of notes below it. |  |
| [360 product spin](image_spin.md) `image_spin` | An object turned around by dragging or with a slider, from a folder of photos taken in a circle. |  |
| [Image swap](image_hover_swap.md) `image_hover_swap` | An image that changes to a second one when the reader points at it, focuses it or presses a button. |  |
