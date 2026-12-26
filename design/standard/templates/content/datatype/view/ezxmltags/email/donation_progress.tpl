{* Library tag donation_progress (content.ini [donation_progress]) in e-mail (static: no script, no form, no button). A fundraising goal with the amount raised so far as a progress bar and a link to give.
   Commerce family layout (stylesheets/customtags/commerce.css); every value comes escaped from $customtag.
   Override this template per design. *}
<section class="exp-tag exp-tag-donation-progress exp-cm exp-cm--block" data-exp-tag="donation_progress"{if $customtag.attr.title|ne( '' )} aria-labelledby="{$customtag.id}"{/if}>
{if $customtag.attr.title|ne( '' )}<h3 class="exp-cm__title exp-tag-donation-progress__title" id="{$customtag.id}">{$customtag.attr.title}</h3>{/if}
{if and( $customtag.attr.goal|ne( '' ), $customtag.attr.raised|ne( '' ) )}<p class="exp-cm__progress"><progress class="exp-cm__bar" max="{$customtag.attr.goal}" value="{$customtag.attr.raised}" aria-hidden="true"></progress> <span>{'%1 of %2'|i18n( 'design/standard/content/datatype/customtag', , hash( '%1', concat( $customtag.attr.raised, ' ', $customtag.attr.currency|upcase ), '%2', concat( $customtag.attr.goal, ' ', $customtag.attr.currency|upcase ) ) )}</span></p>{/if}
{if $customtag.attr.deadline|ne( '' )}<p class="exp-cm__countdown">{'Ends on'|i18n( 'design/standard/content/datatype/customtag' )} <time datetime="{$customtag.attr.deadline}">{$customtag.value.deadline.timestamp|l10n( 'shortdate' )}</time></p>{/if}
{if $content|trim|ne( '' )}<div class="exp-cm__body">{$content}</div>{/if}
{if $customtag.attr.url|ne( '' )}<p class="exp-cm__actions"><a class="exp-cm__action" href="{$customtag.attr.url}">{if $customtag.attr.label|ne( '' )}{$customtag.attr.label}{else}{'Donate now'|i18n( 'design/standard/content/datatype/customtag' )}{/if}</a></p>{/if}
</section>
