{* radio_player in e-mail: the station as a link to the stream. *}
<p class="exp-tag-email" data-exp-tag="radio_player">{if $customtag.attr.url|ne( '' )}<a href="{$customtag.attr.url}">{$customtag.attr.station}</a>{else}<strong>{$customtag.attr.station}</strong>{/if}</p>
