{* Library tag checksum (content.ini [checksum], data family): The checksum of a download, such as SHA-256, shown in full with a button to copy it.
   Values come from $customtag, escaped (doc/eng-us/reference/custom-tags/data/checksum.md). Override per design. *}
<p class="exp-tag exp-tag-checksum exp-tag-data exp-tag-data--record" data-exp-tag="checksum">
<span class="exp-tag-data__caption">{$customtag.value.algorithm|upcase|wash}{if $customtag.attr.file|ne( '' )} ({$customtag.attr.file}){/if}:</span> <code class="exp-tag-checksum__value" data-exp-copy-source>{$customtag.attr.value|downcase}</code> <button type="button" class="exp-tag-data__copy" data-exp-copied="{'Copied'|i18n( 'content/customtags' )|wash}" hidden>{'Copy'|i18n( 'content/customtags' )}</button>
</p>{$customtag.assets}
