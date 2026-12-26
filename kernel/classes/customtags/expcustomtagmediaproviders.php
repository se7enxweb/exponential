<?php
/**
 * The third-party providers of the media custom tags (consent kind embed, expCustomTagConsentEmbed): how an address
 * a reader would copy from the provider's site becomes the frame loaded after consent and the link to the content.
 * Generated from the media family's provider table; every frame host is also in content.ini
 * [CustomTagSettings] ConsentFrameHosts[], and expCustomTagConsent::facade() refuses any other host.
 *
 * A pattern is matched (case-insensitive) from the start of the address, which may go on with / ? # or &. In a frame
 * or link: {1}.. the captures, {u} the whole address URL-encoded, {u1}.. a capture URL-encoded, {host} the site's
 * host name, {h} the host of the address, {url} the address as given.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

class expCustomTagMediaProviders
{
    /** provider id => array( name, array( array( pattern, frame, link ), ... ) ) */
    const PROVIDERS = array(
        'acast' => array( 'Acast', array( array( 'https?://(?:shows|embed|play)\\.acast\\.com/([A-Za-z0-9_-]{1,100})/(?:episodes/)?([A-Za-z0-9_-]{1,200})', 'https://embed.acast.com/{1}/{2}', 'https://shows.acast.com/{1}/episodes/{2}' ) ) ),
        'alltrails' => array( 'AllTrails', array( array( 'https?://(?:www\\.)?alltrails\\.com/(?:widget/)?(trail/[a-z-]{2,40}/[a-z0-9-]{1,80}/[a-z0-9-]{1,120})', 'https://www.alltrails.com/widget/{1}?u=m&sh=1', 'https://www.alltrails.com/{1}' ) ) ),
        'api_video' => array( 'api.video', array( array( 'https?://embed\\.api\\.video/vod/(vi[A-Za-z0-9]{10,30})', 'https://embed.api.video/vod/{1}', '{url}' ) ) ),
        'apple_music' => array( 'Apple Music', array( array( 'https?://music\\.apple\\.com/([a-z]{2}/(?:album|playlist|song|music-video|station)/[A-Za-z0-9%_.-]{1,200}/[A-Za-z0-9.]{5,40}(?:\\?i=[0-9]{5,20})?)', 'https://embed.music.apple.com/{1}', 'https://music.apple.com/{1}' ) ) ),
        'apple_podcasts' => array( 'Apple Podcasts', array( array( 'https?://podcasts\\.apple\\.com/([a-z]{2}/podcast/[A-Za-z0-9%_-]{1,200}/id[0-9]{5,15}(?:\\?i=[0-9]{5,20})?)', 'https://embed.podcasts.apple.com/{1}', 'https://podcasts.apple.com/{1}' ) ) ),
        'arcgis' => array( 'ArcGIS', array( array( 'https?://(?:www\\.)?arcgis\\.com/(?:home/webmap/viewer\\.html|apps/mapviewer/index\\.html|apps/Embed/index\\.html)\\?webmap=([a-f0-9]{32})', 'https://www.arcgis.com/apps/Embed/index.html?webmap={1}', 'https://www.arcgis.com/home/item.html?id={1}' ) ) ),
        'art19' => array( 'ART19', array( array( 'https?://(?:www\\.)?art19\\.com/shows/([A-Za-z0-9_-]{1,100})/episodes/([a-f0-9-]{36})', 'https://art19.com/shows/{1}/episodes/{2}/embed', 'https://art19.com/shows/{1}/episodes/{2}' ) ) ),
        'asciinema' => array( 'asciinema', array( array( 'https?://asciinema\\.org/a/([A-Za-z0-9]{1,30})', 'https://asciinema.org/a/{1}/iframe', 'https://asciinema.org/a/{1}' ) ) ),
        'audioboom' => array( 'Audioboom', array( array( 'https?://(?:www\\.)?audioboom\\.com/posts/([0-9]{4,12})(?:-[A-Za-z0-9-]{1,200})?', 'https://embeds.audioboom.com/posts/{1}/embed/v4', 'https://audioboom.com/posts/{1}' ) ) ),
        'audiomack' => array( 'Audiomack', array( array( 'https?://(?:www\\.)?audiomack\\.com/([A-Za-z0-9_-]{1,80})/(song|album|playlist)/([A-Za-z0-9_-]{1,200})', 'https://audiomack.com/embed/{2}/{1}/{3}', '{url}' ) ) ),
        'audius' => array( 'Audius', array( array( 'https?://audius\\.co/embed/(track|playlist|album)/([A-Za-z0-9]{4,20})', 'https://audius.co/embed/{1}/{2}', '{url}' ) ) ),
        'ausha' => array( 'Ausha', array( array( 'https?://player\\.ausha\\.co/\\?(?:showId|podcastId)=([A-Za-z0-9]{4,20})', 'https://player.ausha.co/?podcastId={1}&v=3&playerId=ausha', '{url}' ) ) ),
        'bandcamp' => array( 'Bandcamp', array( array( 'https?://bandcamp\\.com/EmbeddedPlayer/((?:album|track)=[0-9]{5,15})', 'https://bandcamp.com/EmbeddedPlayer/{1}/size=large/bgcol=ffffff/linkcol=0687f5/tracklist=true/transparent=true/', '{url}' ) ) ),
        'behance' => array( 'Behance', array( array( 'https?://(?:www\\.)?behance\\.net/gallery/([0-9]{5,15})', 'https://www.behance.net/embed/project/{1}?ilo0=1', '{url}' ) ) ),
        'bilibili' => array( 'Bilibili', array( array( 'https?://(?:www\\.)?bilibili\\.com/video/(BV[A-Za-z0-9]{10})', 'https://player.bilibili.com/player.html?bvid={1}&autoplay=0', 'https://www.bilibili.com/video/{1}' ) ) ),
        'bluesky' => array( 'Bluesky', array( array( 'https?://bsky\\.app/profile/(did:plc:[a-z0-9]{24})/post/([a-z0-9]{10,20})', 'https://embed.bsky.app/embed/{1}/app.bsky.feed.post/{2}', '{url}' ) ) ),
        'box' => array( 'Box', array( array( 'https?://app\\.box\\.com/(?:s|embed/s)/([A-Za-z0-9]{20,40})', 'https://app.box.com/embed/s/{1}', 'https://app.box.com/s/{1}' ) ) ),
        'brightcove' => array( 'Brightcove', array( array( 'https?://players\\.brightcove\\.net/([0-9]{5,20})/([A-Za-z0-9_-]{3,40})/index\\.html\\?videoId=([0-9]{5,20})', 'https://players.brightcove.net/{1}/{2}/index.html?videoId={3}', '{url}' ) ) ),
        'bunny_stream' => array( 'Bunny Stream', array( array( 'https?://iframe\\.mediadelivery\\.net/(?:embed|play)/([0-9]{1,12})/([a-f0-9-]{36})', 'https://iframe.mediadelivery.net/embed/{1}/{2}', 'https://iframe.mediadelivery.net/play/{1}/{2}' ) ) ),
        'buzzsprout' => array( 'Buzzsprout', array( array( 'https?://(?:www\\.)?buzzsprout\\.com/([0-9]{3,10})/(?:episodes/)?([0-9]{3,12})', 'https://www.buzzsprout.com/{1}/{2}?client_source=small_player&iframe=true', 'https://www.buzzsprout.com/{1}/{2}' ) ) ),
        'calameo' => array( 'Calameo', array( array( 'https?://(?:www\\.)?calameo\\.com/(?:read|books)/([a-f0-9]{20,24})', 'https://v.calameo.com/?bkcode={1}', 'https://www.calameo.com/read/{1}' ) ) ),
        'canva' => array( 'Canva', array( array( 'https?://(?:www\\.)?canva\\.com/design/([A-Za-z0-9_-]{8,20})/([A-Za-z0-9_-]{8,40})/view', 'https://www.canva.com/design/{1}/{2}/view?embed', 'https://www.canva.com/design/{1}/{2}/view' ) ) ),
        'captivate' => array( 'Captivate', array( array( 'https?://player\\.captivate\\.fm/episode/([a-f0-9-]{36})', 'https://player.captivate.fm/episode/{1}', '{url}' ) ) ),
        'cloudflare_stream' => array( 'Cloudflare Stream', array( array( 'https?://(?:iframe|watch)\\.videodelivery\\.net/([a-f0-9]{32})', 'https://iframe.videodelivery.net/{1}', 'https://watch.videodelivery.net/{1}' ) ) ),
        'cloudpano' => array( 'CloudPano', array( array( 'https?://app\\.cloudpano\\.com/tours/([A-Za-z0-9_-]{6,30})', 'https://app.cloudpano.com/tours/{1}', '{url}' ) ) ),
        'coda' => array( 'Coda', array( array( 'https?://coda\\.io/(?:d|embed)/[A-Za-z0-9_-]{0,100}_?d([A-Za-z0-9_-]{8,14})', 'https://coda.io/embed/{1}?viewMode=embedplay', '{url}' ) ) ),
        'codepen' => array( 'CodePen', array( array( 'https?://codepen\\.io/([A-Za-z0-9_-]{1,60})/(?:pen|embed|full|details)/([A-Za-z0-9]{4,12})', 'https://codepen.io/{1}/embed/{2}?default-tab=result', 'https://codepen.io/{1}/pen/{2}' ) ) ),
        'codesandbox' => array( 'CodeSandbox', array( array( 'https?://codesandbox\\.io/(?:s|embed|p/sandbox)/(?:[A-Za-z0-9-]{1,100}-)?([a-z0-9]{5,8})', 'https://codesandbox.io/embed/{1}', 'https://codesandbox.io/s/{1}' ) ) ),
        'dailymotion' => array( 'Dailymotion', array( array( 'https?://(?:www\\.)?dailymotion\\.com/video/([a-z0-9]{5,12})', 'https://www.dailymotion.com/embed/video/{1}', 'https://www.dailymotion.com/video/{1}' ), array( 'https?://dai\\.ly/([a-z0-9]{5,12})', 'https://www.dailymotion.com/embed/video/{1}', 'https://www.dailymotion.com/video/{1}' ) ) ),
        'deezer' => array( 'Deezer', array( array( 'https?://(?:www\\.)?deezer\\.com/(?:[a-z]{2}/)?(track|album|playlist|episode|show|artist)/([0-9]{1,15})', 'https://widget.deezer.com/widget/auto/{1}/{2}', 'https://www.deezer.com/{1}/{2}' ) ) ),
        'descript' => array( 'Descript', array( array( 'https?://share\\.descript\\.com/(?:view|embed)/([A-Za-z0-9]{8,20})', 'https://share.descript.com/embed/{1}', 'https://share.descript.com/view/{1}' ) ) ),
        'diagrams_net' => array( 'diagrams.net', array( array( 'https://[A-Za-z0-9.-]{3,253}/[A-Za-z0-9_./%~+-]{1,400}\\.(?:drawio|xml)', 'https://viewer.diagrams.net/?lightbox=1&nav=1&url={u}', '{url}' ) ) ),
        'documentcloud' => array( 'DocumentCloud', array( array( 'https?://(?:www\\.|embed\\.)?documentcloud\\.org/documents/([0-9]{3,12}-[A-Za-z0-9-]{1,200})', 'https://embed.documentcloud.org/documents/{1}/?embed=1', 'https://www.documentcloud.org/documents/{1}' ) ) ),
        'edpuzzle' => array( 'Edpuzzle', array( array( 'https?://(?:www\\.)?edpuzzle\\.com/(?:media|embed/media)/([a-f0-9]{24})', 'https://edpuzzle.com/embed/media/{1}', 'https://edpuzzle.com/media/{1}' ) ) ),
        'facebook_page' => array( 'Facebook', array( array( 'https?://(?:www\\.|m\\.)?facebook\\.com/([A-Za-z0-9_.-]{3,100})/?', 'https://www.facebook.com/plugins/page.php?href={u}&tabs=timeline&small_header=true', '{url}' ) ) ),
        'facebook_post' => array( 'Facebook', array( array( 'https?://(?:www\\.|m\\.)?facebook\\.com/[A-Za-z0-9_.-]{1,100}/posts/[A-Za-z0-9_-]{5,80}', 'https://www.facebook.com/plugins/post.php?href={u}&show_text=true', '{url}' ), array( 'https?://(?:www\\.|m\\.)?facebook\\.com/permalink\\.php\\?story_fbid=[A-Za-z0-9_-]{5,80}&id=[0-9]{1,25}', 'https://www.facebook.com/plugins/post.php?href={u}&show_text=true', '{url}' ) ) ),
        'facebook_video' => array( 'Facebook', array( array( 'https?://(?:www\\.|m\\.)?facebook\\.com/[A-Za-z0-9_.-]{1,100}/videos/[0-9]{5,25}', 'https://www.facebook.com/plugins/video.php?href={u}&show_text=false', '{url}' ), array( 'https?://(?:www\\.|m\\.)?facebook\\.com/watch/?[?]v=[0-9]{5,25}', 'https://www.facebook.com/plugins/video.php?href={u}&show_text=false', '{url}' ), array( 'https?://fb\\.watch/[A-Za-z0-9_-]{4,20}', 'https://www.facebook.com/plugins/video.php?href={u}&show_text=false', '{url}' ) ) ),
        'felt' => array( 'Felt', array( array( 'https?://felt\\.com/(?:embed/)?map/([A-Za-z0-9-]{8,120})', 'https://felt.com/embed/map/{1}', 'https://felt.com/map/{1}' ) ) ),
        'figma' => array( 'Figma', array( array( 'https?://(?:www\\.)?figma\\.com/(?:file|design|proto|board|slides)/[A-Za-z0-9]{10,40}', 'https://www.figma.com/embed?embed_host=exponential&url={u}', '{url}' ) ) ),
        'flickr' => array( 'Flickr', array( array( 'https?://(?:www\\.)?flickr\\.com/photos/([A-Za-z0-9@_-]{1,60})/([0-9]{5,15})', 'https://www.flickr.com/photos/{1}/{2}/player/', 'https://www.flickr.com/photos/{1}/{2}/' ) ) ),
        'freesound' => array( 'Freesound', array( array( 'https?://(?:www\\.)?freesound\\.org/people/[A-Za-z0-9_.-]{1,60}/sounds/([0-9]{1,10})', 'https://freesound.org/embed/sound/iframe/{1}/simple/medium/', '{url}' ) ) ),
        'gamma' => array( 'Gamma', array( array( 'https?://gamma\\.app/(?:docs|embed)/([A-Za-z0-9-]{4,120})', 'https://gamma.app/embed/{1}', 'https://gamma.app/docs/{1}' ) ) ),
        'genially' => array( 'Genially', array( array( 'https?://view\\.genial(?:ly\\.com|\\.ly)/([a-f0-9]{24})', 'https://view.genially.com/{1}', 'https://view.genially.com/{1}' ) ) ),
        'geogebra' => array( 'GeoGebra', array( array( 'https?://(?:www\\.)?geogebra\\.org/(?:m|material/show/id|calculator|classic|graphing|geometry|3d)/([A-Za-z0-9]{6,10})', 'https://www.geogebra.org/material/iframe/id/{1}', 'https://www.geogebra.org/m/{1}' ) ) ),
        'getty_images' => array( 'Getty Images', array( array( 'https?://(?:www\\.)?gettyimages\\.[a-z.]{2,6}/detail/[a-z-]{1,40}/[A-Za-z0-9_-]{1,250}/([0-9]{5,15})', 'https://embed.gettyimages.com/embed/{1}', '{url}' ) ) ),
        'giphy' => array( 'GIPHY', array( array( 'https?://(?:www\\.)?giphy\\.com/(?:gifs|embed)/(?:[A-Za-z0-9-]{0,200}-)?([A-Za-z0-9]{8,20})', 'https://giphy.com/embed/{1}', 'https://giphy.com/gifs/{1}' ), array( 'https?://media[0-9]?\\.giphy\\.com/media/([A-Za-z0-9]{8,20})', 'https://giphy.com/embed/{1}', 'https://giphy.com/gifs/{1}' ) ) ),
        'google_docs' => array( 'Google Docs', array( array( 'https?://docs\\.google\\.com/document/d/e/([A-Za-z0-9_-]{20,120})', 'https://docs.google.com/document/d/e/{1}/pub?embedded=true', '{url}' ), array( 'https?://docs\\.google\\.com/document/d/([A-Za-z0-9_-]{20,80})', 'https://docs.google.com/document/d/{1}/preview', 'https://docs.google.com/document/d/{1}/' ) ) ),
        'google_drive' => array( 'Google Drive', array( array( 'https?://drive\\.google\\.com/file/d/([A-Za-z0-9_-]{20,80})', 'https://drive.google.com/file/d/{1}/preview', 'https://drive.google.com/file/d/{1}/view' ) ) ),
        'google_drive_folder' => array( 'Google Drive', array( array( 'https?://drive\\.google\\.com/drive/(?:u/[0-9]/)?folders/([A-Za-z0-9_-]{20,80})', 'https://drive.google.com/embeddedfolderview?id={1}#grid', 'https://drive.google.com/drive/folders/{1}' ) ) ),
        'google_my_maps' => array( 'Google My Maps', array( array( 'https?://(?:www\\.)?google\\.com/maps/d/(?:u/[0-9]/)?(?:viewer|edit|embed)\\?mid=([A-Za-z0-9_-]{10,60})', 'https://www.google.com/maps/d/embed?mid={1}', 'https://www.google.com/maps/d/viewer?mid={1}' ) ) ),
        'google_slides' => array( 'Google Slides', array( array( 'https?://docs\\.google\\.com/presentation/d/e/([A-Za-z0-9_-]{20,120})', 'https://docs.google.com/presentation/d/e/{1}/embed?start=false&loop=false', '{url}' ), array( 'https?://docs\\.google\\.com/presentation/d/([A-Za-z0-9_-]{20,80})', 'https://docs.google.com/presentation/d/{1}/embed?start=false&loop=false', 'https://docs.google.com/presentation/d/{1}/' ) ) ),
        'gumlet' => array( 'Gumlet', array( array( 'https?://play\\.gumlet\\.io/embed/([a-f0-9]{24})', 'https://play.gumlet.io/embed/{1}', '{url}' ) ) ),
        'h5p' => array( 'H5P', array( array( 'https?://h5p\\.org/(?:node|h5p/embed)/([0-9]{1,10})', 'https://h5p.org/h5p/embed/{1}', 'https://h5p.org/node/{1}' ) ) ),
        'heyzine' => array( 'Heyzine', array( array( 'https?://heyzine\\.com/flip-book/([a-f0-9]{10})\\.html', 'https://heyzine.com/flip-book/{1}.html', '{url}' ) ) ),
        'iheart' => array( 'iHeart', array( array( 'https?://(?:www\\.)?iheart\\.com/podcast/([A-Za-z0-9_-]{1,200})/(?:episode/([A-Za-z0-9_-]{1,200}))?', 'https://www.iheart.com/podcast/{1}/?embed=true', '{url}' ) ) ),
        'iiif' => array( 'Universal Viewer', array( array( 'https://[A-Za-z0-9.-]{3,253}/[A-Za-z0-9_./%~+-]{1,400}(?:manifest|\\.json)', 'https://uv-v4.netlify.app/#?manifest={u}', '{url}' ) ) ),
        'imgur' => array( 'Imgur', array( array( 'https?://(?:www\\.|m\\.)?imgur\\.com/(?:a|gallery)/([A-Za-z0-9]{5,10})', 'https://imgur.com/a/{1}/embed?pub=true', 'https://imgur.com/a/{1}' ), array( 'https?://(?:www\\.|m\\.|i\\.)?imgur\\.com/([A-Za-z0-9]{5,10})', 'https://imgur.com/{1}/embed?pub=true', 'https://imgur.com/{1}' ) ) ),
        'instagram' => array( 'Instagram', array( array( 'https?://(?:www\\.)?instagram\\.com/(p|reel|tv)/([A-Za-z0-9_-]{5,40})', 'https://www.instagram.com/{1}/{2}/embed/', 'https://www.instagram.com/{1}/{2}/' ) ) ),
        'internet_archive' => array( 'Internet Archive', array( array( 'https?://(?:www\\.)?archive\\.org/(?:details|embed)/([A-Za-z0-9_.-]{3,120})', 'https://archive.org/embed/{1}', 'https://archive.org/details/{1}' ) ) ),
        'issuu' => array( 'Issuu', array( array( 'https?://(?:www\\.)?issuu\\.com/([A-Za-z0-9_.-]{1,60})/docs/([A-Za-z0-9_.-]{1,200})', 'https://e.issuu.com/embed.html?u={1}&d={2}', 'https://issuu.com/{1}/docs/{2}' ) ) ),
        'jsbin' => array( 'JS Bin', array( array( 'https?://(?:output\\.)?jsbin\\.com/([a-z]{4,12}(?:/[0-9]{1,4})?)', 'https://jsbin.com/{1}/embed?output', 'https://jsbin.com/{1}/edit' ) ) ),
        'jsfiddle' => array( 'JSFiddle', array( array( 'https?://jsfiddle\\.net/((?:[A-Za-z0-9_-]{1,60}/)?[A-Za-z0-9]{4,12}(?:/[0-9]{1,4})?)/?', 'https://jsfiddle.net/{1}/embedded/result,js,html,css/', 'https://jsfiddle.net/{1}/' ) ) ),
        'jwplayer' => array( 'JW Player', array( array( 'https?://cdn\\.jwplayer\\.com/players/([A-Za-z0-9]{8}-[A-Za-z0-9]{8})(?:\\.html)?', 'https://cdn.jwplayer.com/players/{1}.html', '{url}' ) ) ),
        'kaltura' => array( 'Kaltura', array( array( 'https?://cdnapisec\\.kaltura\\.com/p/([0-9]{1,12})/sp/[0-9]{1,14}/embedIframeJs/uiconf_id/([0-9]{1,12})/partner_id/[0-9]{1,12}\\?iframeembed=true&entry_id=([0-9]_[a-z0-9]{8})', 'https://cdnapisec.kaltura.com/p/{1}/sp/{1}00/embedIframeJs/uiconf_id/{2}/partner_id/{1}?iframeembed=true&entry_id={3}', '{url}' ) ) ),
        'kick' => array( 'Kick', array( array( 'https?://(?:www\\.)?kick\\.com/([A-Za-z0-9_-]{3,25})/?', 'https://player.kick.com/{1}', 'https://kick.com/{1}' ) ) ),
        'kinescope' => array( 'Kinescope', array( array( 'https?://kinescope\\.io/(?:embed/)?([A-Za-z0-9]{10,30})', 'https://kinescope.io/embed/{1}', 'https://kinescope.io/{1}' ) ) ),
        'komoot' => array( 'komoot', array( array( 'https?://(?:www\\.)?komoot\\.[a-z]{2,3}/(?:[a-z]{2}-[a-z]{2}/)?tour/([0-9]{3,15})', 'https://www.komoot.com/tour/{1}/embed?profile=1', 'https://www.komoot.com/tour/{1}' ) ) ),
        'kuula' => array( 'Kuula', array( array( 'https?://kuula\\.co/(?:share|post)/([A-Za-z0-9]{4,12})', 'https://kuula.co/share/{1}?fs=1&vr=0&thumbs=1', 'https://kuula.co/post/{1}' ) ) ),
        'learningapps' => array( 'LearningApps', array( array( 'https?://learningapps\\.org/(?:watch[?](?:app|v)=|view)([a-z0-9]{6,12})', 'https://learningapps.org/watch?app={1}', '{url}' ) ) ),
        'libsyn' => array( 'Libsyn', array( array( 'https?://html5-player\\.libsyn\\.com/embed/episode/id/([0-9]{4,12})', 'https://html5-player.libsyn.com/embed/episode/id/{1}/', '{url}' ) ) ),
        'linkedin' => array( 'LinkedIn', array( array( 'https?://(?:www\\.)?linkedin\\.com/feed/update/(urn:li:(?:share|activity|ugcPost):[0-9]{5,25})', 'https://www.linkedin.com/embed/feed/update/{1}', '{url}' ), array( 'https?://(?:www\\.)?linkedin\\.com/posts/[A-Za-z0-9_%-]{1,250}-activity-([0-9]{5,25})-[A-Za-z0-9_-]{2,10}', 'https://www.linkedin.com/embed/feed/update/urn:li:activity:{1}', '{url}' ) ) ),
        'loom' => array( 'Loom', array( array( 'https?://(?:www\\.)?loom\\.com/(?:share|embed)/([a-f0-9]{32})', 'https://www.loom.com/embed/{1}', 'https://www.loom.com/share/{1}' ) ) ),
        'lucid' => array( 'Lucid', array( array( 'https?://lucid\\.app/(?:lucidchart|lucidspark|documents)/([a-f0-9-]{36})/(?:edit|view|embedded)', 'https://lucid.app/documents/embedded/{1}', '{url}' ) ) ),
        'luma' => array( 'Luma AI', array( array( 'https?://lumalabs\\.ai/(?:capture|embed)/([a-f0-9-]{36})', 'https://lumalabs.ai/embed/{1}?mode=sparkles&background=%23ffffff', 'https://lumalabs.ai/capture/{1}' ) ) ),
        'mapillary' => array( 'Mapillary', array( array( 'https?://(?:www\\.)?mapillary\\.com/app/\\?(?:[A-Za-z0-9=&.%_-]{0,200}&)?pKey=([0-9]{5,20})', 'https://www.mapillary.com/embed?image_key={1}&style=photo', '{url}' ) ) ),
        'mastodon' => array( 'Mastodon', array( array( 'https?://([a-z0-9.-]{3,100})/@([A-Za-z0-9_]{1,30})/([0-9]{5,25})', 'https://{h}/@{2}/{3}/embed', '{url}' ) ) ),
        'matterport' => array( 'Matterport', array( array( 'https?://my\\.matterport\\.com/show/\\?m=([A-Za-z0-9]{8,14})', 'https://my.matterport.com/show/?m={1}&play=1', 'https://my.matterport.com/show/?m={1}' ) ) ),
        'megaphone' => array( 'Megaphone', array( array( 'https?://playlist\\.megaphone\\.fm/?\\?e=([A-Z0-9]{8,20})', 'https://playlist.megaphone.fm/?e={1}', '{url}' ) ) ),
        'miro' => array( 'Miro', array( array( 'https?://miro\\.com/app/(?:board|live-embed)/([A-Za-z0-9_=-]{8,20})', 'https://miro.com/app/live-embed/{1}/', 'https://miro.com/app/board/{1}/' ) ) ),
        'mixcloud' => array( 'Mixcloud', array( array( 'https?://(?:www\\.)?mixcloud\\.com/([A-Za-z0-9_-]{1,100}/[A-Za-z0-9_-]{1,200})/?', 'https://player-widget.mixcloud.com/widget/iframe/?hide_cover=1&autoplay=1&feed=%2F{u1}%2F', 'https://www.mixcloud.com/{1}/' ) ) ),
        'momento360' => array( 'Momento360', array( array( 'https?://momento360\\.com/e/u/([a-f0-9]{32})', 'https://momento360.com/e/u/{1}?utm_campaign=embed&size=medium', '{url}' ) ) ),
        'mux' => array( 'Mux', array( array( 'https?://(?:player|stream)\\.mux\\.com/([A-Za-z0-9]{20,80})(?:\\.m3u8)?', 'https://player.mux.com/{1}', 'https://player.mux.com/{1}' ) ) ),
        'niconico' => array( 'Niconico', array( array( 'https?://(?:www\\.)?nicovideo\\.jp/watch/((?:sm|so|nm)[0-9]{1,12})', 'https://embed.nicovideo.jp/watch/{1}', 'https://www.nicovideo.jp/watch/{1}' ), array( 'https?://nico\\.ms/((?:sm|so|nm)[0-9]{1,12})', 'https://embed.nicovideo.jp/watch/{1}', 'https://www.nicovideo.jp/watch/{1}' ) ) ),
        'odysee' => array( 'Odysee', array( array( 'https?://(?:www\\.)?odysee\\.com/(@[A-Za-z0-9_.-]{1,80}:[a-f0-9]{1,40}/[A-Za-z0-9_.-]{1,200}:[a-f0-9]{1,40})', 'https://odysee.com/$/embed/{1}', 'https://odysee.com/{1}' ) ) ),
        'office' => array( 'Microsoft Office', array( array( 'https://[A-Za-z0-9.-]{3,253}/[A-Za-z0-9_./%~+-]{1,400}\\.(?:docx|xlsx|pptx|doc|xls|ppt|odt|ods|odp)', 'https://view.officeapps.live.com/op/embed.aspx?src={u}', '{url}' ) ) ),
        'ok_ru' => array( 'OK', array( array( 'https?://(?:www\\.)?ok\\.ru/(?:video|videoembed)/([0-9]{5,20})', 'https://ok.ru/videoembed/{1}', 'https://ok.ru/video/{1}' ) ) ),
        'omny' => array( 'Omny Studio', array( array( 'https?://omny\\.fm/shows/([A-Za-z0-9_-]{1,100})/([A-Za-z0-9_-]{1,200})', 'https://omny.fm/shows/{1}/{2}/embed', 'https://omny.fm/shows/{1}/{2}' ) ) ),
        'onedrive' => array( 'OneDrive', array( array( 'https?://onedrive\\.live\\.com/embed\\?(resid=[A-Za-z0-9!%]{10,60}&authkey=[A-Za-z0-9!%_-]{5,60})', 'https://onedrive.live.com/embed?{1}', '{url}' ) ) ),
        'p3d' => array( 'p3d.in', array( array( 'https?://p3d\\.in/(?:e/)?([A-Za-z0-9]{5})', 'https://p3d.in/e/{1}', 'https://p3d.in/{1}' ) ) ),
        'p5js' => array( 'p5.js Editor', array( array( 'https?://editor\\.p5js\\.org/([A-Za-z0-9_-]{1,60})/(?:sketches|full|present)/([A-Za-z0-9_-]{6,20})', 'https://editor.p5js.org/{1}/full/{2}', 'https://editor.p5js.org/{1}/sketches/{2}' ) ) ),
        'peertube' => array( 'PeerTube', array( array( 'https?://([a-z0-9.-]{3,100})/(?:w|videos/watch|videos/embed)/([A-Za-z0-9-]{20,40})', 'https://{h}/videos/embed/{2}', '{url}' ) ) ),
        'phet' => array( 'PhET', array( array( 'https?://phet\\.colorado\\.edu/(?:[a-z]{2}(?:_[A-Z]{2})?/simulations?|sims/html)/([a-z-]{3,60})', 'https://phet.colorado.edu/sims/html/{1}/latest/{1}_all.html', 'https://phet.colorado.edu/en/simulations/{1}' ) ) ),
        'piktochart' => array( 'Piktochart', array( array( 'https?://create\\.piktochart\\.com/(?:output|embed)/([A-Za-z0-9-]{8,80})', 'https://create.piktochart.com/embed/{1}', 'https://create.piktochart.com/output/{1}' ) ) ),
        'pinterest' => array( 'Pinterest', array( array( 'https?://(?:[a-z]{2,3}\\.|www\\.)?pinterest\\.[a-z.]{2,6}/pin/([0-9]{5,25})', 'https://assets.pinterest.com/ext/embed.html?id={1}', 'https://www.pinterest.com/pin/{1}/' ) ) ),
        'pitch' => array( 'Pitch', array( array( 'https?://pitch\\.com/(?:v|public|embed)/([A-Za-z0-9-]{8,80})', 'https://pitch.com/embed/{1}', '{url}' ) ) ),
        'pixelfed' => array( 'Pixelfed', array( array( 'https?://([a-z0-9.-]{3,100})/p/([A-Za-z0-9_.]{1,30})/([0-9]{5,25})', 'https://{h}/p/{2}/{3}/embed', '{url}' ) ) ),
        'podbean' => array( 'Podbean', array( array( 'https?://(?:www\\.)?podbean\\.com/player-v2/\\?i=([A-Za-z0-9-]{6,60})', 'https://www.podbean.com/player-v2/?i={1}', '{url}' ) ) ),
        'polycam' => array( 'Polycam', array( array( 'https?://poly\\.cam/capture/([A-Za-z0-9-]{8,40})', 'https://poly.cam/capture/{1}/embed', 'https://poly.cam/capture/{1}' ) ) ),
        'prezi' => array( 'Prezi', array( array( 'https?://prezi\\.com/(?:p|v|view)/(?:embed/)?([A-Za-z0-9_-]{8,40})', 'https://prezi.com/p/embed/{1}/', 'https://prezi.com/p/{1}/' ) ) ),
        'redcircle' => array( 'RedCircle', array( array( 'https?://embed\\.redcircle\\.com/([a-f0-9-]{36})', 'https://embed.redcircle.com/{1}', '{url}' ) ) ),
        'reddit' => array( 'Reddit', array( array( 'https?://(?:www\\.|old\\.)?reddit\\.com/r/([A-Za-z0-9_]{2,21})/comments/([a-z0-9]{4,10})', 'https://embed.reddit.com/r/{1}/comments/{2}/?embed=true', 'https://www.reddit.com/r/{1}/comments/{2}/' ) ) ),
        'replit' => array( 'Replit', array( array( 'https?://replit\\.com/@([A-Za-z0-9_-]{1,60})/([A-Za-z0-9_.-]{1,100})', 'https://replit.com/@{1}/{2}?embed=true', 'https://replit.com/@{1}/{2}' ) ) ),
        'ridewithgps' => array( 'Ride with GPS', array( array( 'https?://ridewithgps\\.com/(routes|trips)/([0-9]{3,12})', 'https://ridewithgps.com/embeds?type={1}&id={2}&sampleGraph=true', 'https://ridewithgps.com/{1}/{2}' ) ) ),
        'roundme' => array( 'Roundme', array( array( 'https?://roundme\\.com/(?:tour|embed)/([0-9]{3,10})', 'https://roundme.com/embed/{1}', 'https://roundme.com/tour/{1}' ) ) ),
        'rss_com' => array( 'RSS.com', array( array( 'https?://(?:player\\.)?rss\\.com/(?:podcasts/)?([A-Za-z0-9_-]{1,100})/([0-9]{3,12})', 'https://player.rss.com/{1}/{2}', 'https://rss.com/podcasts/{1}/{2}/' ) ) ),
        'rumble' => array( 'Rumble', array( array( 'https?://(?:www\\.)?rumble\\.com/embed/([a-z0-9]{4,20})/?', 'https://rumble.com/embed/{1}/', 'https://rumble.com/embed/{1}/' ) ) ),
        'rutube' => array( 'Rutube', array( array( 'https?://(?:www\\.)?rutube\\.ru/(?:video|play/embed)/([a-f0-9]{32})', 'https://rutube.ru/play/embed/{1}', 'https://rutube.ru/video/{1}/' ) ) ),
        'scratch' => array( 'Scratch', array( array( 'https?://scratch\\.mit\\.edu/projects/([0-9]{3,12})', 'https://scratch.mit.edu/projects/{1}/embed', 'https://scratch.mit.edu/projects/{1}/' ) ) ),
        'scribd' => array( 'Scribd', array( array( 'https?://(?:www\\.)?scribd\\.com/(?:document|doc|presentation|embeds)/([0-9]{5,15})', 'https://www.scribd.com/embeds/{1}/content', 'https://www.scribd.com/document/{1}' ) ) ),
        'shadertoy' => array( 'Shadertoy', array( array( 'https?://(?:www\\.)?shadertoy\\.com/(?:view|embed)/([A-Za-z0-9]{6})', 'https://www.shadertoy.com/embed/{1}?gui=true&paused=true', 'https://www.shadertoy.com/view/{1}' ) ) ),
        'simplecast' => array( 'Simplecast', array( array( 'https?://player\\.simplecast\\.com/([a-f0-9-]{36})', 'https://player.simplecast.com/{1}', '{url}' ) ) ),
        'sketchfab' => array( 'Sketchfab', array( array( 'https?://sketchfab\\.com/(?:3d-models/[A-Za-z0-9_-]{0,200}-|models/)([a-f0-9]{32})', 'https://sketchfab.com/models/{1}/embed?autostart=1', 'https://sketchfab.com/models/{1}' ) ) ),
        'slideshare' => array( 'SlideShare', array( array( 'https?://(?:www\\.)?slideshare\\.net/slideshow/embed_code/key/([A-Za-z0-9]{8,20})', 'https://www.slideshare.net/slideshow/embed_code/key/{1}', '{url}' ) ) ),
        'soundcloud' => array( 'SoundCloud', array( array( 'https?://(?:www\\.|m\\.)?soundcloud\\.com/[A-Za-z0-9_-]{1,100}/(?:sets/)?[A-Za-z0-9_-]{1,200}', 'https://w.soundcloud.com/player/?url={u}&visual=false&auto_play=true', '{url}' ) ) ),
        'speakerdeck' => array( 'Speaker Deck', array( array( 'https?://speakerdeck\\.com/player/([a-f0-9]{32})', 'https://speakerdeck.com/player/{1}', '{url}' ) ) ),
        'spline' => array( 'Spline', array( array( 'https?://my\\.spline\\.design/([A-Za-z0-9-]{6,80})/?', 'https://my.spline.design/{1}/', 'https://my.spline.design/{1}/' ) ) ),
        'spotify' => array( 'Spotify', array( array( 'https?://open\\.spotify\\.com/(?:intl-[a-z]{2}/)?(track|album|playlist|episode|show|artist)/([A-Za-z0-9]{22})', 'https://open.spotify.com/embed/{1}/{2}', 'https://open.spotify.com/{1}/{2}' ) ) ),
        'spreaker' => array( 'Spreaker', array( array( 'https?://(?:www\\.)?spreaker\\.com/episode/(?:[A-Za-z0-9_-]{1,200}--)?([0-9]{5,12})', 'https://widget.spreaker.com/player?episode_id={1}', '{url}' ) ) ),
        'sproutvideo' => array( 'SproutVideo', array( array( 'https?://videos\\.sproutvideo\\.com/embed/([a-f0-9]{10,24})/([a-f0-9]{10,24})', 'https://videos.sproutvideo.com/embed/{1}/{2}', '{url}' ) ) ),
        'stackblitz' => array( 'StackBlitz', array( array( 'https?://stackblitz\\.com/edit/([A-Za-z0-9_-]{3,100})', 'https://stackblitz.com/edit/{1}?embed=1', 'https://stackblitz.com/edit/{1}' ) ) ),
        'storymaps' => array( 'ArcGIS StoryMaps', array( array( 'https?://storymaps\\.arcgis\\.com/stories/([a-f0-9]{32})', 'https://storymaps.arcgis.com/stories/{1}', 'https://storymaps.arcgis.com/stories/{1}' ) ) ),
        'streamable' => array( 'Streamable', array( array( 'https?://(?:www\\.)?streamable\\.com/(?:e/)?([a-z0-9]{4,12})', 'https://streamable.com/e/{1}', 'https://streamable.com/{1}' ) ) ),
        'streamyard' => array( 'StreamYard', array( array( 'https?://(?:www\\.)?streamyard\\.com/watch/([A-Za-z0-9]{8,20})', 'https://streamyard.com/watch/{1}?embed=true', 'https://streamyard.com/watch/{1}' ) ) ),
        'sway' => array( 'Microsoft Sway', array( array( 'https?://sway\\.(?:office\\.com|cloud\\.microsoft)/([A-Za-z0-9]{12,20})', 'https://sway.cloud.microsoft/s/{1}/embed', 'https://sway.cloud.microsoft/{1}' ) ) ),
        'synthesia' => array( 'Synthesia', array( array( 'https?://share\\.synthesia\\.io/(?:embeds/videos/)?([a-f0-9-]{36})', 'https://share.synthesia.io/embeds/videos/{1}', 'https://share.synthesia.io/{1}' ) ) ),
        'ted' => array( 'TED', array( array( 'https?://(?:www\\.)?ted\\.com/talks/([a-z0-9_]{3,200})', 'https://embed.ted.com/talks/{1}', 'https://www.ted.com/talks/{1}' ) ) ),
        'telegram' => array( 'Telegram', array( array( 'https?://t\\.me/([A-Za-z0-9_]{5,32})/([0-9]{1,10})', 'https://t.me/{1}/{2}?embed=1', 'https://t.me/{1}/{2}' ) ) ),
        'tella' => array( 'Tella', array( array( 'https?://(?:www\\.)?tella\\.tv/video/([A-Za-z0-9-]{4,120})', 'https://www.tella.tv/video/{1}/embed', 'https://www.tella.tv/video/{1}' ) ) ),
        'tenor' => array( 'Tenor', array( array( 'https?://(?:www\\.)?tenor\\.com/(?:[a-z]{2}(?:-[A-Z]{2})?/)?view/[A-Za-z0-9_-]{1,200}-([0-9]{5,25})', 'https://tenor.com/embed/{1}', '{url}' ) ) ),
        'thinglink' => array( 'ThingLink', array( array( 'https?://(?:www\\.)?thinglink\\.com/(?:scene|card|video|view/scene)/([0-9]{10,25})', 'https://www.thinglink.com/card/{1}', '{url}' ) ) ),
        'threads' => array( 'Threads', array( array( 'https?://(?:www\\.)?threads\\.(?:net|com)/@([A-Za-z0-9_.]{1,30})/post/([A-Za-z0-9_-]{5,20})', 'https://www.threads.net/@{1}/post/{2}/embed', 'https://www.threads.net/@{1}/post/{2}' ) ) ),
        'tidal' => array( 'TIDAL', array( array( 'https?://(?:listen\\.)?tidal\\.com/(?:browse/)?(track|album|playlist|video)/([A-Za-z0-9-]{4,40})', 'https://embed.tidal.com/{1}s/{2}', 'https://tidal.com/browse/{1}/{2}' ) ) ),
        'tiktok' => array( 'TikTok', array( array( 'https?://(?:www\\.)?tiktok\\.com/@[A-Za-z0-9_.]{1,40}/video/([0-9]{10,25})', 'https://www.tiktok.com/embed/v2/{1}', '{url}' ) ) ),
        'tinkercad' => array( 'Tinkercad', array( array( 'https?://(?:www\\.)?tinkercad\\.com/(?:things|embed)/([A-Za-z0-9]{8,14})', 'https://www.tinkercad.com/embed/{1}', 'https://www.tinkercad.com/things/{1}' ) ) ),
        'transistor' => array( 'Transistor', array( array( 'https?://share\\.transistor\\.fm/[se]/([a-f0-9]{8})', 'https://share.transistor.fm/e/{1}', 'https://share.transistor.fm/s/{1}' ) ) ),
        'trinket' => array( 'Trinket', array( array( 'https?://trinket\\.io/(?:embed/)?(python3?|html|blocks|glowscript|java|r|music)/([a-f0-9]{10,20})', 'https://trinket.io/embed/{1}/{2}', 'https://trinket.io/{1}/{2}' ) ) ),
        'tunein' => array( 'TuneIn', array( array( 'https?://(?:www\\.)?tunein\\.com/radio/[A-Za-z0-9_.()-]{1,200}-(s[0-9]{2,10})/?', 'https://tunein.com/embed/player/{1}/', '{url}' ) ) ),
        'twitch_channel' => array( 'Twitch', array( array( 'https?://(?:www\\.)?twitch\\.tv/([A-Za-z0-9_]{3,25})/?', 'https://player.twitch.tv/?channel={1}&parent={host}&autoplay=true', 'https://www.twitch.tv/{1}' ) ) ),
        'twitch_clip' => array( 'Twitch', array( array( 'https?://clips\\.twitch\\.tv/([A-Za-z0-9_-]{4,100})', 'https://clips.twitch.tv/embed?clip={1}&parent={host}', 'https://clips.twitch.tv/{1}' ), array( 'https?://(?:www\\.)?twitch\\.tv/[A-Za-z0-9_]{3,25}/clip/([A-Za-z0-9_-]{4,100})', 'https://clips.twitch.tv/embed?clip={1}&parent={host}', 'https://clips.twitch.tv/{1}' ) ) ),
        'twitch_video' => array( 'Twitch', array( array( 'https?://(?:www\\.)?twitch\\.tv/videos/([0-9]{1,12})', 'https://player.twitch.tv/?video={1}&parent={host}&autoplay=true', 'https://www.twitch.tv/videos/{1}' ) ) ),
        'umap' => array( 'uMap', array( array( 'https?://umap\\.openstreetmap\\.fr/([a-z]{2}(?:-[a-z]{2})?)/map/([A-Za-z0-9_-]{1,200})', 'https://umap.openstreetmap.fr/{1}/map/{2}?scaleControl=false&miniMap=false&scrollWheelZoom=false', '{url}' ) ) ),
        'vectary' => array( 'Vectary', array( array( 'https?://app\\.vectary\\.com/p/([A-Za-z0-9]{10,30})', 'https://app.vectary.com/p/{1}', 'https://app.vectary.com/p/{1}' ) ) ),
        'videopress' => array( 'VideoPress', array( array( 'https?://(?:videopress\\.com/v|video\\.wordpress\\.com/embed|videopress\\.com/embed)/([A-Za-z0-9]{8})', 'https://video.wordpress.com/embed/{1}', 'https://videopress.com/v/{1}' ) ) ),
        'vidyard' => array( 'Vidyard', array( array( 'https?://share\\.vidyard\\.com/watch/([A-Za-z0-9]{10,40})', 'https://play.vidyard.com/{1}', 'https://share.vidyard.com/watch/{1}' ), array( 'https?://play\\.vidyard\\.com/([A-Za-z0-9]{10,40})(?:\\.html)?', 'https://play.vidyard.com/{1}', 'https://share.vidyard.com/watch/{1}' ) ) ),
        'vimeo_event' => array( 'Vimeo', array( array( 'https?://(?:www\\.)?vimeo\\.com/event/([0-9]{1,12})', 'https://vimeo.com/event/{1}/embed', 'https://vimeo.com/event/{1}' ) ) ),
        'vimeo_showcase' => array( 'Vimeo', array( array( 'https?://(?:www\\.)?vimeo\\.com/showcase/([0-9]{1,12})', 'https://vimeo.com/showcase/{1}/embed', 'https://vimeo.com/showcase/{1}' ) ) ),
        'visme' => array( 'Visme', array( array( 'https?://my\\.visme\\.co/(?:view|_embed)/([A-Za-z0-9-]{6,40})', 'https://my.visme.co/_embed/{1}', 'https://my.visme.co/view/{1}' ) ) ),
        'vk_video' => array( 'VK Video', array( array( 'https?://(?:www\\.)?vk\\.com/video_ext\\.php\\?oid=(-?[0-9]{1,15})&id=([0-9]{1,15})&hash=([a-f0-9]{8,32})', 'https://vk.com/video_ext.php?oid={1}&id={2}&hash={3}', 'https://vk.com/video{1}_{2}' ) ) ),
        'vocaroo' => array( 'Vocaroo', array( array( 'https?://(?:vocaroo\\.com|voca\\.ro)/(?:embed/)?([A-Za-z0-9]{8,16})', 'https://vocaroo.com/embed/{1}?autoplay=0', 'https://vocaroo.com/{1}' ) ) ),
        'whimsical' => array( 'Whimsical', array( array( 'https?://whimsical\\.com/(?:embed/)?(?:[A-Za-z0-9-]{1,200}-)?([A-Za-z0-9]{20,24})', 'https://whimsical.com/embed/{1}', 'https://whimsical.com/{1}' ) ) ),
        'wikiloc' => array( 'Wikiloc', array( array( 'https?://(?:www\\.)?wikiloc\\.com/[a-z-]{2,60}/[A-Za-z0-9-]{1,200}-([0-9]{4,12})', 'https://www.wikiloc.com/wikiloc/embedv2.do?id={1}&elevation=on&images=on&maptype=H', '{url}' ) ) ),
        'wikimedia_commons' => array( 'Wikimedia Commons', array( array( 'https?://commons\\.wikimedia\\.org/wiki/(File:[A-Za-z0-9_.%(),-]{3,250}\\.(?:webm|ogv|ogg|oga|opus|mp3|wav|flac|mpg|mpeg))', 'https://commons.wikimedia.org/wiki/{1}?embedplayer=yes', 'https://commons.wikimedia.org/wiki/{1}' ) ) ),
        'wistia' => array( 'Wistia', array( array( 'https?://[a-z0-9-]+\\.wistia\\.com/medias/([a-z0-9]{6,20})', 'https://fast.wistia.net/embed/iframe/{1}', '{url}' ), array( 'https?://fast\\.wistia\\.net/embed/iframe/([a-z0-9]{6,20})', 'https://fast.wistia.net/embed/iframe/{1}', '{url}' ) ) ),
        'x' => array( 'X', array( array( 'https?://(?:www\\.|mobile\\.)?(?:twitter|x)\\.com/([A-Za-z0-9_]{1,15})/status/([0-9]{5,25})', 'https://platform.twitter.com/embed/Tweet.html?id={2}&dnt=true', 'https://x.com/{1}/status/{2}' ) ) ),
        'youtube_playlist' => array( 'YouTube', array( array( 'https?://(?:www\\.|m\\.)?youtube\\.com/playlist\\?list=([A-Za-z0-9_-]{10,64})', 'https://www.youtube-nocookie.com/embed/videoseries?list={1}', 'https://www.youtube.com/playlist?list={1}' ) ) ),
        'yumpu' => array( 'Yumpu', array( array( 'https?://(?:www\\.)?yumpu\\.com/[a-z]{2}/(?:document/(?:read|view)|embed/view)/([0-9]{5,12})', 'https://www.yumpu.com/en/embed/view/{1}', '{url}' ) ) ),
    );

    /**
     * The facade of a provider for an address.
     *
     * @param string $provider a key of PROVIDERS
     * @param string $url
     * @return array|null array( provider, provider_name, frame, link ), null when the address is not one of the provider's
     */
    public static function resolve( $provider, $url )
    {
        $url = trim( (string)$url );
        if ( !isset( self::PROVIDERS[$provider] ) || $url === '' || preg_match( '/[\s"<>\\\\]/', $url ) )
            return null;
        list( $name, $patterns ) = self::PROVIDERS[$provider];
        foreach ( $patterns as $entry )
        {
            list( $pattern, $frame, $link ) = $entry;
            if ( !preg_match( '~^' . str_replace( '~', '\~', $pattern ) . '(?:[/?#&].*)?$~i', $url, $m ) )
                continue;
            $https = preg_replace( '#^http://#i', 'https://', $url );
            $replace = array( '{url}' => $https, '{u}' => rawurlencode( $https ), '{host}' => self::siteHost(),
                              '{h}' => strtolower( (string)parse_url( $https, PHP_URL_HOST ) ) );
            for ( $i = count( $m ) - 1; $i >= 1; $i-- )
            {
                $replace['{' . $i . '}'] = $m[$i];
                $replace['{u' . $i . '}'] = rawurlencode( $m[$i] );
            }
            return array( 'provider' => $provider, 'provider_name' => $name,
                          'frame' => strtr( $frame, $replace ), 'link' => strtr( $link, $replace ) );
        }
        return null;
    }

    /**
     * The point of a map tag from its latitude and longitude attributes.
     *
     * @param array $values typed attribute values
     * @return array|null array( latitude, longitude ) rounded to 6 places, null when either is missing or out of range
     */
    public static function point( array $values )
    {
        if ( !isset( $values['latitude'], $values['longitude'] ) || !is_numeric( $values['latitude'] ) || !is_numeric( $values['longitude'] ) )
            return null;
        $lat = round( (float)$values['latitude'], 6 );
        $lon = round( (float)$values['longitude'], 6 );
        if ( $lat < -90 || $lat > 90 || $lon < -180 || $lon > 180 )
            return null;
        return array( $lat, $lon );
    }

    /**
     * The host name of the site (Twitch frames name the page that embeds them).
     *
     * @return string
     */
    protected static function siteHost()
    {
        $host = class_exists( 'eZSys' ) ? (string)eZSys::hostname() : '';
        $host = strtolower( preg_replace( '/:\d+$/', '', $host ) );
        return preg_match( '/^[a-z0-9.-]{1,253}$/', $host ) ? $host : 'localhost';
    }
}
