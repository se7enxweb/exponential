{* Library tag available_translations (content.ini [available_translations], data family): Lists the languages a page is available in, each linked to that translation.
   Values come from $customtag, escaped (doc/eng-us/reference/custom-tags/data/available_translations.md). Override per design. *}
<nav class="exp-tag exp-tag-available-translations exp-tag-data exp-tag-data--list" data-exp-tag="available_translations" aria-label="{'Also available in'|i18n( 'content/customtags' )|wash}">
{def $at_n=false()}{if and( $customtag.value.node, fetch( 'customtag', 'content_available' ) )}{set $at_n=fetch( 'content', 'node', hash( 'node_id', $customtag.value.node ) )}{/if}
{if $at_n}<p><span class="exp-tag-data__caption">{'Also available in'|i18n( 'content/customtags' )}:</span> {foreach $at_n.object.languages as $at_l sequence array( '', ', ' ) as $at_sep}{$at_sep}<a href={$at_n.url_alias|ezurl} hreflang="{$at_l.locale|explode( '-' )|implode( '-' )|wash}" lang="{$at_l.locale|wash}">{$at_l.name|wash}</a>{/foreach}</p>{/if}{undef $at_n}
</nav>{$customtag.assets}
