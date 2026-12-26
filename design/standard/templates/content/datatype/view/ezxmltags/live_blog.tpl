{* Library tag live_blog (content.ini [live_blog], data family): Running coverage of an event with timed updates, newest first, marked up as a schema.org LiveBlogPosting.
   Values come from $customtag, escaped (doc/eng-us/reference/custom-tags/data/live_blog.md). Override per design. *}
<section class="exp-tag exp-tag-live-blog exp-tag-data exp-tag-data--entries" data-exp-tag="live_blog"{if $customtag.attr.title|ne( '' )} aria-labelledby="{$customtag.id}"{/if} itemscope itemtype="https://schema.org/LiveBlogPosting">
{if $customtag.attr.title|ne( '' )}<h3 class="exp-tag-data__title" id="{$customtag.id}" itemprop="headline">{$customtag.attr.title}</h3>{/if}
<p class="exp-tag-data__when">{if $customtag.value.ended}<span class="exp-tag-data__badge exp-tag-data__badge--closed">{'Ended'|i18n( 'content/customtags' )}</span>{else}<span class="exp-tag-data__badge exp-tag-data__badge--open">{'Live'|i18n( 'content/customtags' )}</span>{/if}{if $customtag.attr.start|ne( '' )} <meta itemprop="coverageStartTime" content="{$customtag.attr.start}">{/if}</p>
<div class="exp-tag-data__body">{$content}</div>
</section>{$customtag.assets}
