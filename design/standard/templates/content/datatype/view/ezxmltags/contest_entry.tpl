{* Library tag contest_entry (content.ini [contest_entry]). A contest or sweepstakes with its prize, closing date and terms of participation.
   Commerce family layout (stylesheets/customtags/commerce.css); every value comes escaped from $customtag.
   Override this template per design. *}
<section class="exp-tag exp-tag-contest-entry exp-cm exp-cm--block" data-exp-tag="contest_entry"{if $customtag.attr.title|ne( '' )} aria-labelledby="{$customtag.id}"{/if}>
{if $customtag.attr.title|ne( '' )}<h3 class="exp-cm__title exp-tag-contest-entry__title" id="{$customtag.id}">{$customtag.attr.title}</h3>{/if}
{if $customtag.attr.deadline|ne( '' )}<p class="exp-cm__countdown">{'Ends on'|i18n( 'design/standard/content/datatype/customtag' )} <time datetime="{$customtag.attr.deadline}">{$customtag.value.deadline.timestamp|l10n( 'shortdate' )}</time> <span class="exp-cm__remaining" data-exp-countdown="{$customtag.attr.deadline}" data-exp-left="{'%d days, %h hours and %m minutes left'|i18n( 'design/standard/content/datatype/customtag' )}" data-exp-ended="{'This offer has ended.'|i18n( 'design/standard/content/datatype/customtag' )}"></span></p>{/if}
{if $customtag.attr.prize|ne( '' )}<dl class="exp-cm__facts">{if $customtag.attr.prize|ne( '' )}<div class="exp-cm__fact"><dt>{'Prize'|i18n( 'design/standard/content/datatype/customtag' )}</dt><dd>{$customtag.attr.prize}</dd></div>{/if}</dl>{/if}
{if $content|trim|ne( '' )}<div class="exp-cm__body">{$content}</div>{/if}
{if $customtag.attr.terms_url|ne( '' )}<p class="exp-cm__links">{if $customtag.attr.terms_url|ne( '' )}<a class="exp-cm__link" href="{$customtag.attr.terms_url}">{'Terms and conditions'|i18n( 'design/standard/content/datatype/customtag' )}</a> {/if}</p>{/if}
{if $customtag.attr.url|ne( '' )}<p class="exp-cm__actions"><a class="exp-cm__action" href="{$customtag.attr.url}">{if $customtag.attr.label|ne( '' )}{$customtag.attr.label}{else}{'Enter now'|i18n( 'design/standard/content/datatype/customtag' )}{/if}</a></p>{/if}
</section>{$customtag.assets}
