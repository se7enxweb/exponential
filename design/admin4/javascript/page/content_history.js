/*
 * The version history (content/history.tpl): the parts that need javascript are shown, the comparison switches its
 * view mode, and ticking versions updates the selection count, the list of versions the Remove button removes, and the
 * select all box. The texts are data-text-* attributes of #history-texts.
 * A file of its own, so the page runs under a Content Security Policy without 'unsafe-inline'
 * (doc/eng-us/features/6.0/content-security-policy.md).
 */
(function () {
    var texts = document.getElementById( 'history-texts' );
    var expHistoryText = {
        selected: texts ? texts.getAttribute( 'data-text-selected' ) : '',
        removeList: texts ? texts.getAttribute( 'data-text-remove-list' ) : '',
        removeNone: texts ? texts.getAttribute( 'data-text-remove-none' ) : ''
    };
    var nodes = document.querySelectorAll( '.a4-content-history .a4-content-history-js-only' ), i;
    for ( i = 0; i < nodes.length; i++ ) nodes[i].hidden = false;
    var modes = document.getElementById( 'history-diff-modes' ), view = document.getElementById( 'diffview' );
    if ( modes && view ) modes.addEventListener( 'click', function ( e ) {
        var b = e.target.closest( 'button[data-mode]' ); if ( !b ) return;
        var mode = b.getAttribute( 'data-mode' );
        view.className = mode;
        // side by side: the two columns replace the inline markup of every field that has them
        var sides = view.querySelectorAll( '.a4-content-history-sidebyside' ), k, inline;
        for ( k = 0; k < sides.length; k++ ) {
            inline = sides[k].parentNode.querySelector( '.attribute-view-diff' );
            sides[k].hidden = mode !== 'sidebyside';
            if ( inline ) inline.hidden = mode === 'sidebyside';
        }
        var all = modes.querySelectorAll( 'button' ), j;
        for ( j = 0; j < all.length; j++ ) { all[j].classList.toggle( 'is-current', all[j] === b ); all[j].setAttribute( 'aria-pressed', all[j] === b ? 'true' : 'false' ); }
    } );
    // each side offers the languages of the version chosen there; without this script every language of the object is offered
    function filterLanguages( versionSelect ) {
        var target = document.getElementById( versionSelect.getAttribute( 'data-language-select' ) );
        var chosen = versionSelect.options[versionSelect.selectedIndex];
        if ( !target || !chosen ) return;
        var have = ( chosen.getAttribute( 'data-languages' ) || '' ).split( ' ' ), n, option, first = null;
        var filter = chosen.hasAttribute( 'data-languages' );
        for ( n = 0; n < target.options.length; n++ ) {
            option = target.options[n];
            option.hidden = option.disabled = filter && have.indexOf( option.value ) < 0;
            if ( !option.disabled && first === null ) first = option;
        }
        if ( target.options[target.selectedIndex] && target.options[target.selectedIndex].disabled && first ) target.value = first.value;
    }
    var versionSelects = document.querySelectorAll( 'select[data-language-select]' ), v;
    for ( v = 0; v < versionSelects.length; v++ ) {
        filterLanguages( versionSelects[v] );
        versionSelects[v].addEventListener( 'change', function ( e ) { filterLanguages( e.target ); } );
    }
    var list = document.getElementById( 'history-list' );
    if ( !list ) return;
    var selectAll = document.getElementById( 'history-select-all' );
    var countEl = document.getElementById( 'history-selected-count' );
    var removeList = document.getElementById( 'history-remove-list' );
    var removeButton = document.getElementById( 'history-remove-button' );
    function boxes() { return list.querySelectorAll( 'input[name="DeleteIDArray[]"]' ); }
    function update() {
        var all = boxes(), ticked = [], j;
        for ( j = 0; j < all.length; j++ ) {
            var card = all[j].closest( '.a4-card' );
            if ( card ) card.classList.toggle( 'is-selected', all[j].checked );
            if ( all[j].checked ) ticked.push( all[j].getAttribute( 'data-version' ) );
        }
        if ( countEl ) countEl.textContent = ticked.length ? expHistoryText.selected.split( '%count' ).join( ticked.length ) : '';
        if ( removeList ) removeList.textContent = ticked.length ? expHistoryText.removeList.split( '%list' ).join( ticked.join( ', ' ) ) : expHistoryText.removeNone;
        if ( removeButton ) removeButton.disabled = !ticked.length;
        if ( selectAll ) { selectAll.checked = ticked.length > 0 && ticked.length === all.length; selectAll.indeterminate = ticked.length > 0 && ticked.length < all.length; }
    }
    list.addEventListener( 'change', update );
    if ( selectAll ) selectAll.addEventListener( 'change', function () {
        var all = boxes(), j;
        for ( j = 0; j < all.length; j++ ) all[j].checked = selectAll.checked;
        update();
    } );
    update();
})();
