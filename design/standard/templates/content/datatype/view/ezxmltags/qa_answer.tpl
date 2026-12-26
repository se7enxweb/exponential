{* Library tag qa_answer (content.ini [qa_answer], data family): One answer to a question, with its author, date and votes; an accepted answer is marked as such.
   Values come from $customtag, escaped (doc/eng-us/reference/custom-tags/data/qa_answer.md). Override per design. *}
<article class="exp-tag exp-tag-qa-answer exp-tag-data exp-tag-data--entry" data-exp-tag="qa_answer" itemprop="{if $customtag.value.accepted}acceptedAnswer{else}suggestedAnswer{/if}" itemscope itemtype="https://schema.org/Answer">
{if $customtag.value.accepted}<p class="exp-tag-data__badge exp-tag-data__badge--true">{'Accepted answer'|i18n( 'content/customtags' )}</p>{/if}
<div class="exp-tag-data__body" itemprop="text">{$content}</div>
<p class="exp-tag-data__when">{if $customtag.attr.author|ne( '' )}<span itemprop="author" itemscope itemtype="https://schema.org/Person"><span itemprop="name">{$customtag.attr.author}</span></span>{/if}{if $customtag.attr.date|ne( '' )} · <time itemprop="dateCreated" datetime="{$customtag.attr.date}">{$customtag.value.date.timestamp|l10n( 'shortdate' )}</time>{/if}{if $customtag.attr.votes|ne( '' )} · <span itemprop="upvoteCount">{$customtag.attr.votes}</span>{/if}</p>
</article>{$customtag.assets}
