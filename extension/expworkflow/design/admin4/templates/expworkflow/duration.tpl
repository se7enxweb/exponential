{* A duration in seconds as the largest two units, e.g. "2 d 3 h", "4 h 10 min", "45 s". Parameter: $seconds. *}
{def $s = $seconds|int
     $d = $s|div( 86400 )|floor()
     $h = $s|mod( 86400 )|div( 3600 )|floor()
     $m = $s|mod( 3600 )|div( 60 )|floor()}
{if $d}{$d} {'d'|i18n( 'extension/expworkflow' )}{if $h} {$h} {'h'|i18n( 'extension/expworkflow' )}{/if}{elseif $h}{$h} {'h'|i18n( 'extension/expworkflow' )}{if $m} {$m} {'min'|i18n( 'extension/expworkflow' )}{/if}{elseif $m}{$m} {'min'|i18n( 'extension/expworkflow' )}{else}{$s} {'s'|i18n( 'extension/expworkflow' )}{/if}
{undef $s $d $h $m}
