{* Library tag feed_list (content.ini [feed_list], data family): Lists the newest entries of an external RSS or Atom feed, read on the server from an allowed host and cached.
   Values come from $customtag, escaped (doc/eng-us/reference/custom-tags/data/feed_list.md). Override per design. *}
<section class="exp-tag exp-tag-feed-list exp-tag-data exp-tag-data--list" data-exp-tag="feed_list"{if $customtag.attr.title|ne( '' )} aria-labelledby="{$customtag.id}"{/if}>
{if $customtag.attr.title|ne( '' )}<h3 class="exp-tag-data__title" id="{$customtag.id}">{$customtag.attr.title}</h3>{/if}
{def $rd=fetch( 'customtag', 'data', hash( 'url', $customtag.attr.source, 'format', 'feed', 'path', '', 'limit', $customtag.value.limit ) )}
{if $rd.rows|count}<ul class="exp-tag-data__items">{foreach $rd.rows as $fl_r}<li class="exp-tag-data__item">{if and( is_set( $fl_r.link ), $fl_r.link|begins_with( 'https://' ) )}<a class="exp-tag-data__item-title" href="{$fl_r.link|wash}" rel="noopener">{$fl_r.title|wash}</a>{else}<span class="exp-tag-data__item-title">{$fl_r.title|wash}</span>{/if}{if and( $customtag.value.show_date, is_set( $fl_r.date ), $fl_r.date|ne( '' ) )} <span class="exp-tag-data__when">{$fl_r.date|wash}</span>{/if}</li>{/foreach}</ul>{/if}
{if $rd.error|ne( '' )}<p class="exp-tag-data__error">{'The data source could not be read.'|i18n( 'content/customtags' )}</p>{/if}{if $rd.fetched}<p class="exp-tag-data__asof">{'Data as of %date'|i18n( 'content/customtags', , hash( '%date', $rd.fetched|l10n( 'shortdatetime' ) ) )}</p>{/if}{undef $rd}
</section>{$customtag.assets}
