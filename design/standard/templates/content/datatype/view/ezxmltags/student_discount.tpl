{* Library tag student_discount (content.ini [student_discount]). A discount for students, with how to verify status and a link to the offer.
   Commerce family layout (stylesheets/customtags/commerce.css); every value comes escaped from $customtag.
   Override this template per design. *}
<aside class="exp-tag exp-tag-student-discount exp-cm exp-cm--block" data-exp-tag="student_discount" role="note"{if $customtag.attr.title|ne( '' )} aria-labelledby="{$customtag.id}"{/if}>
{if $customtag.attr.title|ne( '' )}<h3 class="exp-cm__title exp-tag-student-discount__title" id="{$customtag.id}">{$customtag.attr.title}</h3>{/if}
{if $customtag.attr.percent|ne( '' )}<p class="exp-cm__percent"><span class="exp-cm__sr">{'Discount:'|i18n( 'design/standard/content/datatype/customtag' )} </span><span aria-hidden="true">&minus;</span>{$customtag.attr.percent}&nbsp;%</p>{/if}
{if $content|trim|ne( '' )}<div class="exp-cm__body">{$content}</div>{/if}
{if $customtag.attr.info_url|ne( '' )}<p class="exp-cm__links">{if $customtag.attr.info_url|ne( '' )}<a class="exp-cm__link" href="{$customtag.attr.info_url}">{'More information'|i18n( 'design/standard/content/datatype/customtag' )}</a> {/if}</p>{/if}
{if $customtag.attr.url|ne( '' )}<p class="exp-cm__actions"><a class="exp-cm__action" href="{$customtag.attr.url}">{if $customtag.attr.label|ne( '' )}{$customtag.attr.label}{else}{'Get the student discount'|i18n( 'design/standard/content/datatype/customtag' )}{/if}</a></p>{/if}
</aside>{$customtag.assets}
