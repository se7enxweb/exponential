{* Library tag launch_countdown (content.ini [launch_countdown]) in e-mail (static: no script, no form, no button). The time left until a product or service launches, with a link to be notified.
   Commerce family layout (stylesheets/customtags/commerce.css); every value comes escaped from $customtag.
   Override this template per design. *}
<section class="exp-tag exp-tag-launch-countdown exp-cm exp-cm--block" data-exp-tag="launch_countdown"{if $customtag.attr.title|ne( '' )} aria-labelledby="{$customtag.id}"{/if}>
{if $customtag.attr.title|ne( '' )}<h3 class="exp-cm__title exp-tag-launch-countdown__title" id="{$customtag.id}">{$customtag.attr.title}</h3>{/if}
{if $customtag.attr.deadline|ne( '' )}<p class="exp-cm__countdown">{'Ends on'|i18n( 'design/standard/content/datatype/customtag' )} <time datetime="{$customtag.attr.deadline}">{$customtag.value.deadline.timestamp|l10n( 'shortdate' )}</time></p>{/if}
{if $content|trim|ne( '' )}<div class="exp-cm__body">{$content}</div>{/if}
{if $customtag.attr.url|ne( '' )}<p class="exp-cm__actions"><a class="exp-cm__action" href="{$customtag.attr.url}">{if $customtag.attr.label|ne( '' )}{$customtag.attr.label}{else}{'Notify me'|i18n( 'design/standard/content/datatype/customtag' )}{/if}</a></p>{/if}
</section>
