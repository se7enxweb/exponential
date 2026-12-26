{* Library tag conversion_table (content.ini [conversion_table], data family): Lists values in one unit next to their equivalents in another unit, computed with a factor.
   Values come from $customtag, escaped (doc/eng-us/reference/custom-tags/data/conversion_table.md). Override per design. *}
<figure class="exp-tag exp-tag-conversion-table exp-tag-data exp-tag-data--table" data-exp-tag="conversion_table"{if $customtag.attr.title|ne( '' )} aria-labelledby="{$customtag.id}"{/if}>
{if $customtag.attr.title|ne( '' )}<figcaption class="exp-tag-data__title" id="{$customtag.id}">{$customtag.attr.title}</figcaption>{/if}
{def $cv_x=0 $cv_p=1}{for 1 to $customtag.value.decimals as $cv_i}{set $cv_p=mul( $cv_p, 10 )}{/for}
<table class="exp-tag-data__table"><thead><tr><th scope="col">{$customtag.attr.from_unit}</th><th scope="col">{$customtag.attr.to_unit}</th></tr></thead><tbody>
{foreach $customtag.value.values|explode( ',' ) as $cv_s}{set $cv_x=$cv_s|trim}{if $cv_x|is_numeric}<tr><th scope="row">{$cv_x|wash}</th><td>{div( round( mul( sum( mul( $cv_x, $customtag.value.factor ), $customtag.value.offset ), $cv_p ) ), $cv_p )}</td></tr>{/if}{/foreach}
</tbody></table>{undef $cv_x $cv_p}
{if $content|trim|ne( '' )}<div class="exp-tag-data__note">{$content}</div>{/if}
</figure>{$customtag.assets}
