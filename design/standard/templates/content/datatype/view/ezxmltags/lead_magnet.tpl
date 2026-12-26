{* Library tag lead_magnet (content.ini [lead_magnet]). A free download such as a guide or checklist that the reader gets in exchange for signing up.
   Commerce family layout (stylesheets/customtags/commerce.css); every value comes escaped from $customtag.
   Override this template per design. *}
<section class="exp-tag exp-tag-lead-magnet exp-cm exp-cm--block" data-exp-tag="lead_magnet"{if $customtag.attr.title|ne( '' )} aria-labelledby="{$customtag.id}"{/if}>
{if $customtag.attr.image|ne( '' )}<img class="exp-cm__image" src="{$customtag.attr.image}" alt="{$customtag.attr.alt}" loading="lazy" decoding="async">{/if}
{if $customtag.attr.title|ne( '' )}<h3 class="exp-cm__title exp-tag-lead-magnet__title" id="{$customtag.id}">{$customtag.attr.title}</h3>{/if}
{if $customtag.attr.text|ne( '' )}<p class="exp-cm__lead exp-tag-lead-magnet__text">{$customtag.attr.text|nl2br}</p>{/if}
{if or( $customtag.attr.format|ne( '' ), $customtag.attr.file_size|ne( '' ) )}<dl class="exp-cm__facts">{if $customtag.attr.format|ne( '' )}<div class="exp-cm__fact"><dt>{'File format'|i18n( 'design/standard/content/datatype/customtag' )}</dt><dd>{$customtag.attr.format}</dd></div>{/if}{if $customtag.attr.file_size|ne( '' )}<div class="exp-cm__fact"><dt>{'File size'|i18n( 'design/standard/content/datatype/customtag' )}</dt><dd>{$customtag.attr.file_size}</dd></div>{/if}</dl>{/if}
{if $content|trim|ne( '' )}<div class="exp-cm__body">{$content}</div>{/if}
{if $customtag.attr.url|ne( '' )}<p class="exp-cm__actions"><a class="exp-cm__action" href="{$customtag.attr.url}">{if $customtag.attr.label|ne( '' )}{$customtag.attr.label}{else}{'Get it free'|i18n( 'design/standard/content/datatype/customtag' )}{/if}</a></p>{/if}
</section>{$customtag.assets}
