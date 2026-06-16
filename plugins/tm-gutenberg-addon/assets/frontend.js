/* jshint esversion: 6 */
/**
 * TM Gutenberg Addon — Frontend JS
 *
 * Filter systems — page-detection determines which logic fires:
 *   Glossary page:      .term[data-category] present  → exact-match filter
 *   Case study archive: .tm-cs-archive-card present   → includes-match filter
 */

( function () {
	'use strict';

	/* ── Glossary filter ─────────────────────────────────────────── */
	function initGlossary() {
		var pills = document.querySelectorAll( '.tm-filter-pill[data-filter]' );
		var terms = document.querySelectorAll( '.term[data-category]' );

		if ( ! pills.length || ! terms.length ) return;

		function filterTerms( value ) {
			terms.forEach( function ( term ) {
				var cat = term.getAttribute( 'data-category' ) || '';
				term.style.display = ( value === 'all' || cat === value ) ? '' : 'none';
			} );
			pills.forEach( function ( pill ) {
				pill.classList.toggle( 'active', pill.getAttribute( 'data-filter' ) === value );
			} );
		}

		pills.forEach( function ( pill ) {
			pill.addEventListener( 'click', function () {
				var value = this.getAttribute( 'data-filter' );
				filterTerms( value );
				try {
					if ( window.history && window.history.pushState ) {
						var hash = value === 'all' ? '' : '#filter=' + value;
						window.history.pushState( null, '', location.pathname + location.search + hash );
					}
				} catch ( e ) {}
			} );
		} );

		var hash = location.hash.replace( /^#filter=/, '' );
		if ( hash && hash !== location.hash ) {
			var found = false;
			pills.forEach( function ( p ) {
				if ( p.getAttribute( 'data-filter' ) === hash ) found = true;
			} );
			if ( found ) filterTerms( hash );
		}
	}

	/* ── Case Study Archive filter ───────────────────────────────── */
	function initCaseStudyArchive() {
		var pills   = document.querySelectorAll( '.tm-filter-pill[data-filter]' );
		var cards   = document.querySelectorAll( '.tm-cs-archive-card[data-tags]' );
		var countEl = document.querySelector( '.tm-cs-archive-results-count strong' );

		if ( ! pills.length || ! cards.length ) return;

		function filterCards( value ) {
			var visible = 0;
			cards.forEach( function ( card ) {
				var tags = ( card.getAttribute( 'data-tags' ) || '' ).split( /\s+/ ).filter( Boolean );
				var show = value === 'all' || tags.indexOf( value ) !== -1;
				card.style.display = show ? '' : 'none';
				if ( show ) visible++;
			} );
			pills.forEach( function ( pill ) {
				pill.classList.toggle( 'active', pill.getAttribute( 'data-filter' ) === value );
			} );
			if ( countEl ) {
				countEl.textContent = visible === cards.length
					? cards.length
					: visible + ' of ' + cards.length;
			}
		}

		pills.forEach( function ( pill ) {
			pill.addEventListener( 'click', function () {
				var value = this.getAttribute( 'data-filter' );
				filterCards( value );
				try {
					if ( window.history && window.history.pushState ) {
						var hash = value === 'all' ? '' : '#filter=' + value;
						window.history.pushState( null, '', location.pathname + location.search + hash );
					}
				} catch ( e ) {}
			} );
		} );

		var hash = location.hash.replace( /^#filter=/, '' );
		if ( hash && hash !== location.hash ) {
			var found = false;
			pills.forEach( function ( p ) {
				if ( p.getAttribute( 'data-filter' ) === hash ) found = true;
			} );
			if ( found ) filterCards( hash );
		}
	}

	function init() {
		initGlossary();
		initCaseStudyArchive();
	}

	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', init );
	} else {
		init();
	}

} )();
