{* Library tag publication_issue (content.ini [publication_issue], data family): One issue of a magazine or journal with volume, number, date and pages, marked up as a schema.org PublicationIssue.
   Values come from $customtag, escaped (doc/eng-us/reference/custom-tags/data/publication_issue.md). Override per design. *}
<article class="exp-tag exp-tag-publication-issue exp-tag-data exp-tag-data--record" data-exp-tag="publication_issue"{if $customtag.attr.title|ne( '' )} aria-labelledby="{$customtag.id}"{/if}>
{if $customtag.attr.title|ne( '' )}<h3 class="exp-tag-data__title" id="{$customtag.id}">{$customtag.attr.title}</h3>{/if}
{if or( $customtag.attr.periodical|ne( '' ), $customtag.attr.volume|ne( '' ), $customtag.attr.issue|ne( '' ), $customtag.attr.date|ne( '' ), $customtag.attr.pages|ne( '' ), $customtag.attr.issn|ne( '' ) )}<dl class="exp-tag-data__fields">
{if $customtag.attr.periodical|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--periodical"><dt>{'Magazine or journal'|i18n( 'content/customtags' )}</dt><dd>{$customtag.attr.periodical}</dd></div>{/if}
{if $customtag.attr.volume|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--volume"><dt>{'Volume'|i18n( 'content/customtags' )}</dt><dd>{$customtag.attr.volume}</dd></div>{/if}
{if $customtag.attr.issue|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--issue"><dt>{'Issue'|i18n( 'content/customtags' )}</dt><dd>{$customtag.attr.issue}</dd></div>{/if}
{if $customtag.attr.date|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--date"><dt>{'Published'|i18n( 'content/customtags' )}</dt><dd><time datetime="{$customtag.attr.date}">{$customtag.value.date.timestamp|l10n( 'shortdate' )}</time></dd></div>{/if}
{if $customtag.attr.pages|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--pages"><dt>{'Pages'|i18n( 'content/customtags' )}</dt><dd>{$customtag.attr.pages}</dd></div>{/if}
{if $customtag.attr.issn|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--issn"><dt>{'ISSN'|i18n( 'content/customtags' )}</dt><dd>{$customtag.attr.issn}</dd></div>{/if}
</dl>{/if}
<div class="exp-tag-data__body">{$content}</div>
</article>{$customtag.jsonld}{$customtag.assets}
