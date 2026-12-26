{* Library tag live_blog_update (content.ini [live_blog_update], data family): One timed update of a live blog with an optional headline.
   Values come from $customtag, escaped (doc/eng-us/reference/custom-tags/data/live_blog_update.md). Override per design. *}
<article class="exp-tag exp-tag-live-blog-update exp-tag-data exp-tag-data--entry" data-exp-tag="live_blog_update" itemprop="liveBlogUpdate" itemscope itemtype="https://schema.org/BlogPosting">
<p class="exp-tag-data__when"><time itemprop="datePublished" datetime="{$customtag.attr.date}T{$customtag.attr.time}">{$customtag.attr.time}</time></p>
{if $customtag.attr.headline|ne( '' )}<p class="exp-tag-data__title" itemprop="headline">{$customtag.attr.headline}</p>{/if}
<div class="exp-tag-data__body" itemprop="articleBody">{$content}</div>
</article>{$customtag.assets}
