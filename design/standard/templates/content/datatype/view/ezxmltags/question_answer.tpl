{* Library tag question_answer (content.ini [question_answer], data family): A question asked by a reader with the answers given to it, marked up as a schema.org question and answer page.
   Values come from $customtag, escaped (doc/eng-us/reference/custom-tags/data/question_answer.md). Override per design. *}
<section class="exp-tag exp-tag-question-answer exp-tag-data exp-tag-data--entries" data-exp-tag="question_answer"{if $customtag.attr.title|ne( '' )} aria-labelledby="{$customtag.id}"{/if} itemscope itemtype="https://schema.org/QAPage">
<div itemprop="mainEntity" itemscope itemtype="https://schema.org/Question">{if $customtag.attr.title|ne( '' )}<h3 class="exp-tag-data__title" id="{$customtag.id}" itemprop="name">{$customtag.attr.title}</h3>{/if}
{if or( $customtag.attr.author|ne( '' ), $customtag.attr.date|ne( '' ) )}<p class="exp-tag-data__when">{if $customtag.attr.author|ne( '' )}<span itemprop="author" itemscope itemtype="https://schema.org/Person"><span itemprop="name">{$customtag.attr.author}</span></span>{/if}{if $customtag.attr.date|ne( '' )} · <time itemprop="dateCreated" datetime="{$customtag.attr.date}">{$customtag.value.date.timestamp|l10n( 'shortdate' )}</time>{/if}</p>{/if}
<div class="exp-tag-data__body">{$content}</div></div>
</section>{$customtag.assets}
