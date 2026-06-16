/* jshint esversion: 6 */
/**
 * TM Gutenberg Addon — Editor JS  v1.2.0
 *
 * Sections
 * --------
 * A. TEXT ALIGNMENT SUPPORT   (blocks.registerBlockType filter — OUTSIDE domReady)
 * B. JUSTIFY HOC              (editor.BlockEdit HOC — OUTSIDE domReady)
 * C. BLOCK STYLE REGISTRATION (wp.domReady)
 * D. EDITOR BODY CLASS        (wp.domReady)
 * E. DEBUG AUDIT              (wp.domReady)
 *
 * Filter timing note
 * ------------------
 * blocks.registerBlockType fires when each block script is evaluated.
 * That happens before domReady, so these filters MUST be registered
 * immediately (outside domReady) or they silently miss every block.
 *
 * editor.BlockEdit wraps the block edit component, which is instantiated
 * per-block-instance at render time, so the HOC can safely be registered
 * either inside or outside domReady — but we register it early too.
 */

( function () {
	'use strict';

	console.log( '[TM Gutenberg Addon] editor.js v1.3.0 loaded ✓' );

	/* ══════════════════════════════════════════════════════════════
	   A. TEXT ALIGNMENT SUPPORT
	   ══════════════════════════════════════════════════════════════

	   WHY THIS IS NEEDED
	   ------------------
	   WP 6.9.4 ships with TEXT_ALIGNMENTS = ['left','center','right'].
	   core/paragraph and core/heading already have textAlign:true, which
	   enables L/C/R. core/list and core/quote have NO textAlign support.
	   Justify is not in the native list at all (even in WP 6.9.4).

	   WHAT THIS FILTER DOES
	   ----------------------
	   1. For core/list and core/quote → adds textAlign support.
	   2. For all four blocks → upgrades textAlign from true/array
	      to ['left','center','right','justify'].

	   WHY THE ARRAY MATTERS FOR JUSTIFY
	   ----------------------------------
	   WP's own isTextAlignmentSupported() checks:
	     - if support===true  → only TEXT_ALIGNMENTS (L/C/R) pass
	     - if support===Array → any value in the array passes
	   With our array including 'justify', WP's getSaveContent.extraProps
	   hook will write has-text-align-justify to the saved block HTML —
	   without us touching save() at all.                                  */

	var TEXT_ALIGN_BLOCKS = [
		'core/paragraph',
		'core/heading',
		'core/list',
		'core/quote',
	];

	wp.hooks.addFilter(
		'blocks.registerBlockType',
		'tm-gutenberg-addon/text-align-support',
		function ( settings, name ) {

			if ( TEXT_ALIGN_BLOCKS.indexOf( name ) === -1 ) {
				return settings;
			}

			var existing = settings.supports && settings.supports.textAlign;
			var full     = [ 'left', 'center', 'right', 'justify' ];

			/* If block already has an array, merge justify in (non-destructive). */
			if ( Array.isArray( existing ) ) {
				if ( existing.indexOf( 'justify' ) === -1 ) {
					full = existing.concat( [ 'justify' ] );
				} else {
					full = existing; /* Already has justify — leave unchanged. */
				}
			}
			/* If existing===true or false/undefined → use our full array. */

			return Object.assign( {}, settings, {
				supports: Object.assign( {}, settings.supports, {
					textAlign: full,
				} ),
			} );
		}
	);


	/* ══════════════════════════════════════════════════════════════
	   B. JUSTIFY ALIGNMENT HOC  (editor.BlockEdit filter)
	   ══════════════════════════════════════════════════════════════

	   WHY A SEPARATE BUTTON IS NEEDED
	   --------------------------------
	   Even though Section A puts 'justify' in the textAlign support
	   array, WP's AlignmentControl renders options by filtering
	   DEFAULT_ALIGNMENT_CONTROLS — which only contains L/C/R and
	   never renders justify regardless of the support array.

	   So we inject a custom "Justify" button into the block toolbar
	   via a Higher-Order Component that wraps BlockEdit.

	   HOW THE VALUE IS PERSISTED
	   ---------------------------
	   setAttributes({ textAlign: 'justify' }) writes to the block's
	   textAlign attribute. Because Section A made 'justify' a valid
	   support value, WP's own extraProps hook (blocks.getSaveContent
	   .extraProps) reads that attribute and adds has-text-align-justify
	   to the saved block HTML. No custom save() override is needed.

	   ACTIVE STATE DETECTION
	   ----------------------
	   isActive checks props.attributes.textAlign === 'justify'.
	   Pressing the button again resets textAlign to undefined
	   (so WP removes the class), restoring the browser default.        */

	var withJustifyAlignment = wp.compose.createHigherOrderComponent(
		function ( BlockEdit ) {
			return function ( props ) {

				/* Pass non-target blocks through unchanged. */
				if ( TEXT_ALIGN_BLOCKS.indexOf( props.name ) === -1 ) {
					return wp.element.createElement( BlockEdit, props );
				}

				var isJustified = props.attributes.textAlign === 'justify';

				function handleToggle() {
					props.setAttributes( {
						textAlign: isJustified ? undefined : 'justify',
					} );
				}

				/*
				 * Render: the original BlockEdit + an extra BlockControls
				 * group containing our Justify button.
				 *
				 * group="block" places it in the same toolbar row as the
				 * native alignment control, visually adjacent to L/C/R.
				 */
				return wp.element.createElement(
					wp.element.Fragment,
					null,
					/* Original block editor component — unmodified. */
					wp.element.createElement( BlockEdit, props ),
					/* Extra toolbar button for justify. */
					wp.element.createElement(
						wp.blockEditor.BlockControls,
						{ group: 'block' },
						wp.element.createElement(
							wp.components.ToolbarGroup,
							null,
							wp.element.createElement(
								wp.components.ToolbarButton,
								{
									icon:     'editor-justify',
									label:    'Justify text',
									isActive: isJustified,
									onClick:  handleToggle,
								}
							)
						)
					)
				);
			};
		},
		'withJustifyAlignment'
	);

	wp.hooks.addFilter(
		'editor.BlockEdit',
		'tm-gutenberg-addon/justify-alignment',
		withJustifyAlignment
	);

	console.log( '[TM Gutenberg Addon] Text-align filters registered ✓ (textAlign + justify HOC)' );


	/* ══════════════════════════════════════════════════════════════
	   F. CUSTOM BLOCK REGISTRATION — tm/hero-badge
	   ══════════════════════════════════════════════════════════════

	   Replaces the Custom HTML block used for the hero badge pill.
	   Provides an inline-editable text field and an alignment
	   control in the block toolbar.

	   SAVE OUTPUT (stored in post content):
	   <div class="tm-hero-badge_outer" style="text-align:center">
	     <div class="tm-hero-badge">
	       <span class="tm-hero-badge-dot"></span>
	       <span class="tm-hero-badge-text">…text…</span>
	     </div>
	   </div>                                                        */

	var el               = wp.element.createElement;
	var Fragment         = wp.element.Fragment;
	var RichText         = wp.blockEditor.RichText;
	var BlockControls    = wp.blockEditor.BlockControls;
	var AlignmentToolbar = wp.blockEditor.AlignmentToolbar;

	wp.blocks.registerBlockType( 'tm/hero-badge', {

		apiVersion:  3,
		title:       'TM Hero Badge',
		icon:        'tag',
		category:    'design',
		description: 'Animated status-pill badge for hero sections.',

		/* Disable WP's auto-added wp-block-tm-hero-badge className so
		   the save() output matches what is stored in post_content.    */
		supports: { className: false },

		attributes: {
			text: {
				type:    'string',
				default: 'Delivered in 48h · You Own Everything',
			},
			textAlign: {
				type:    'string',
				default: 'center',
			},
		},

		/* ── Editor component (apiVersion 3 — uses useBlockProps hook) ── */
		edit: function ( props ) {
			var text       = props.attributes.text;
			var textAlign  = props.attributes.textAlign;
			var blockProps = wp.blockEditor.useBlockProps( {
				className: 'tm-hero-badge_outer',
				style:     { textAlign: textAlign },
			} );

			return el(
				Fragment, null,
				/* Alignment control in the block toolbar */
				el( BlockControls, null,
					el( AlignmentToolbar, {
						value:    textAlign,
						onChange: function ( val ) {
							props.setAttributes( { textAlign: val || 'center' } );
						},
					} )
				),
				/* Visible block content — root element carries block props */
				el( 'div', blockProps,
					el( 'div', { className: 'tm-hero-badge' },
						el( 'span', { className: 'tm-hero-badge-dot' } ),
						el( RichText, {
							tagName:        'span',
							className:      'tm-hero-badge-text',
							value:          text,
							onChange:       function ( val ) {
								props.setAttributes( { text: val } );
							},
							placeholder:    'Badge text…',
							allowedFormats: [],
						} )
					)
				)
			);
		},

		/* ── Save component (static HTML stored in post_content) ── */
		save: function ( props ) {
			var text       = props.attributes.text;
			var textAlign  = props.attributes.textAlign;
			/* useBlockProps.save() is a plain function (not a React hook) that
			   merges block attributes into the element props. With className:false
			   in supports, it does NOT add wp-block-tm-hero-badge.               */
			var blockProps = wp.blockEditor.useBlockProps.save( {
				className: 'tm-hero-badge_outer',
				style:     { textAlign: textAlign },
			} );

			return el( 'div', blockProps,
				el( 'div', { className: 'tm-hero-badge' },
					el( 'span', { className: 'tm-hero-badge-dot' } ),
					el( RichText.Content, {
						tagName:   'span',
						className: 'tm-hero-badge-text',
						value:     text,
					} )
				)
			);
		},

		/* ── Deprecated: covers saves made before className:false was added ──
		   When the block was first registered without supports:{className:false},
		   WP automatically merged 'wp-block-tm-hero-badge' into the root
		   element's className on every save. Posts stored with that format will
		   fail validation against the current save() above. Gutenberg tries each
		   deprecated entry in order; a match auto-migrates via the current save.  */
		deprecated: [
			{
				attributes: {
					text:      { type: 'string', default: 'Delivered in 48h · You Own Everything' },
					textAlign: { type: 'string', default: 'center' },
				},
				supports: { className: true },
				save: function ( props ) {
					var text      = props.attributes.text;
					var textAlign = props.attributes.textAlign;
					/* WP prepended the block class → 'wp-block-tm-hero-badge tm-hero-badge_outer' */
					return el( 'div',
						{ className: 'wp-block-tm-hero-badge tm-hero-badge_outer', style: { textAlign: textAlign } },
						el( 'div', { className: 'tm-hero-badge' },
							el( 'span', { className: 'tm-hero-badge-dot' } ),
							el( RichText.Content, {
								tagName:   'span',
								className: 'tm-hero-badge-text',
								value:     text,
							} )
						)
					);
				},
			},
			{
				/* Alternate class order (appended vs prepended) */
				attributes: {
					text:      { type: 'string', default: 'Delivered in 48h · You Own Everything' },
					textAlign: { type: 'string', default: 'center' },
				},
				supports: { className: true },
				save: function ( props ) {
					var text      = props.attributes.text;
					var textAlign = props.attributes.textAlign;
					return el( 'div',
						{ className: 'tm-hero-badge_outer wp-block-tm-hero-badge', style: { textAlign: textAlign } },
						el( 'div', { className: 'tm-hero-badge' },
							el( 'span', { className: 'tm-hero-badge-dot' } ),
							el( RichText.Content, {
								tagName:   'span',
								className: 'tm-hero-badge-text',
								value:     text,
							} )
						)
					);
				},
			},
		],

	} );

	console.log( '[TM Gutenberg Addon] tm/hero-badge block registered ✓' );


	/* ══════════════════════════════════════════════════════════════
	   G. CUSTOM BLOCK REGISTRATION — tm/challenge-item
	   ══════════════════════════════════════════════════════════════

	   Challenge card for case study pages.
	   Provides a preset SVG icon, editable heading, and description.

	   SAVE OUTPUT:
	   <div class="tm-cs-challenge-card">
	     <div class="tm-cs-card-header">
	       <div class="tm-cs-card-icon"><svg …></svg></div>
	       <h3 class="tm-cs-card-title">…title…</h3>
	     </div>
	     <p class="tm-cs-card-desc">…description…</p>
	   </div>                                                        */

	( function () {

		var InspectorControls = wp.blockEditor.InspectorControls;
		var SelectControl     = wp.components.SelectControl;
		var PanelBody         = wp.components.PanelBody;

		/* ── Preset icon map ── */
		var ICONS = {
			'trending-up': function () {
				return el( 'svg', { width: 18, height: 18, viewBox: '0 0 24 24', fill: 'none', stroke: 'currentColor', strokeWidth: 2 },
					el( 'path', { d: 'M21 21H3V3' } ),
					el( 'path', { d: 'm21 7-9 9-4-4-5 5' } )
				);
			},
			'shield': function () {
				return el( 'svg', { width: 18, height: 18, viewBox: '0 0 24 24', fill: 'none', stroke: 'currentColor', strokeWidth: 2 },
					el( 'path', { d: 'M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10' } ),
					el( 'path', { d: 'm9 12 2 2 4-4' } )
				);
			},
			'search': function () {
				return el( 'svg', { width: 18, height: 18, viewBox: '0 0 24 24', fill: 'none', stroke: 'currentColor', strokeWidth: 2 },
					el( 'circle', { cx: 11, cy: 11, r: 8 } ),
					el( 'path', { d: 'm21 21-4.3-4.3' } )
				);
			},
			'users': function () {
				return el( 'svg', { width: 18, height: 18, viewBox: '0 0 24 24', fill: 'none', stroke: 'currentColor', strokeWidth: 2 },
					el( 'path', { d: 'M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2' } ),
					el( 'circle', { cx: 9, cy: 7, r: 4 } ),
					el( 'path', { d: 'M22 21v-2a4 4 0 0 0-3-3.87' } ),
					el( 'path', { d: 'M16 3.13a4 4 0 0 1 0 7.75' } )
				);
			},
			'layout': function () {
				return el( 'svg', { width: 18, height: 18, viewBox: '0 0 24 24', fill: 'none', stroke: 'currentColor', strokeWidth: 2 },
					el( 'rect', { x: 3, y: 3, width: 18, height: 18, rx: 2 } ),
					el( 'line', { x1: 3, y1: 9, x2: 21, y2: 9 } ),
					el( 'line', { x1: 9, y1: 21, x2: 9, y2: 9 } )
				);
			},
			'globe': function () {
				return el( 'svg', { width: 18, height: 18, viewBox: '0 0 24 24', fill: 'none', stroke: 'currentColor', strokeWidth: 2 },
					el( 'circle', { cx: 12, cy: 12, r: 10 } ),
					el( 'line', { x1: 2, y1: 12, x2: 22, y2: 12 } ),
					el( 'path', { d: 'M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z' } )
				);
			},
		};

		var ICON_OPTIONS = [
			{ label: 'Trending Up (chart)',  value: 'trending-up' },
			{ label: 'Shield (security)',    value: 'shield'       },
			{ label: 'Search (magnifier)',   value: 'search'       },
			{ label: 'Users (audience)',     value: 'users'        },
			{ label: 'Layout (website)',     value: 'layout'       },
			{ label: 'Globe (audiences)',    value: 'globe'        },
		];

		wp.blocks.registerBlockType( 'tm/challenge-item', {

			apiVersion:  3,
			title:       'TM Challenge Item',
			icon:        'warning',
			category:    'design',
			description: 'Challenge card with SVG icon, heading, and description.',

			supports: { className: false },

			attributes: {
				icon: {
					type:    'string',
					default: 'trending-up',
				},
				title: {
					type:     'string',
					source:   'html',
					selector: '.tm-cs-card-title',
					default:  '',
				},
				description: {
					type:     'string',
					source:   'html',
					selector: '.tm-cs-card-desc',
					default:  '',
				},
			},

			edit: function ( props ) {
				var icon        = props.attributes.icon;
				var title       = props.attributes.title;
				var description = props.attributes.description;
				var blockProps  = wp.blockEditor.useBlockProps( { className: 'tm-cs-challenge-card' } );
				var iconFn      = ICONS[ icon ] || ICONS[ 'trending-up' ];

				return el( Fragment, null,
					el( InspectorControls, null,
						el( PanelBody, { title: 'Icon', initialOpen: true },
							el( SelectControl, {
								label:                'Choose icon',
								value:                icon,
								options:              ICON_OPTIONS,
								onChange:             function ( val ) { props.setAttributes( { icon: val } ); },
								__nextHasNoMarginBottom: true,
							} )
						)
					),
					el( 'div', blockProps,
						el( 'div', { className: 'tm-cs-card-header' },
							el( 'div', { className: 'tm-cs-card-icon' }, iconFn() ),
							el( RichText, {
								tagName:        'h3',
								className:      'tm-cs-card-title',
								value:          title,
								onChange:       function ( val ) { props.setAttributes( { title: val } ); },
								placeholder:    'Challenge title…',
								allowedFormats: [],
							} )
						),
						el( RichText, {
							tagName:     'p',
							className:   'tm-cs-card-desc',
							value:       description,
							onChange:    function ( val ) { props.setAttributes( { description: val } ); },
							placeholder: 'Challenge description…',
						} )
					)
				);
			},

			save: function ( props ) {
				var icon        = props.attributes.icon;
				var title       = props.attributes.title;
				var description = props.attributes.description;
				var blockProps  = wp.blockEditor.useBlockProps.save( { className: 'tm-cs-challenge-card' } );
				var iconFn      = ICONS[ icon ] || ICONS[ 'trending-up' ];

				return el( 'div', blockProps,
					el( 'div', { className: 'tm-cs-card-header' },
						el( 'div', { className: 'tm-cs-card-icon' }, iconFn() ),
						el( RichText.Content, {
							tagName:   'h3',
							className: 'tm-cs-card-title',
							value:     title,
						} )
					),
					el( RichText.Content, {
						tagName:   'p',
						className: 'tm-cs-card-desc',
						value:     description,
					} )
				);
			},

			deprecated: [],

		} );

		console.log( '[TM Gutenberg Addon] tm/challenge-item block registered ✓' );

	} )();


	/* ══════════════════════════════════════════════════════════════
	   H. CUSTOM BLOCK — tm/breadcrumb
	   ══════════════════════════════════════════════════════════════

	   Accessible breadcrumb navigation using ol/li structure so the
	   existing tm-blocks.css .tm-breadcrumb rules apply correctly.

	   SAVE OUTPUT:
	   <nav class="tm-breadcrumb" aria-label="Breadcrumb">
	     <ol>
	       <li><a href="/">Home</a></li>
	       <li class="bc-sep" aria-hidden="true">/</li>
	       <li>Glossary</li>
	     </ol>
	   </nav>                                                        */

	( function () {

		var InspectorControls = wp.blockEditor.InspectorControls;
		var PanelBody         = wp.components.PanelBody;
		var TextControl       = wp.components.TextControl;

		wp.blocks.registerBlockType( 'tm/breadcrumb', {

			apiVersion:  3,
			title:       'TM Breadcrumb',
			icon:        'admin-links',
			category:    'design',
			description: 'Accessible breadcrumb navigation for hero sections.',

			supports: { className: false },

			attributes: {
				homeLabel:   { type: 'string', default: 'Home' },
				homeUrl:     { type: 'string', default: '/' },
				currentPage: { type: 'string', default: 'Page' },
			},

			edit: function ( props ) {
				var attrs      = props.attributes;
				var blockProps = wp.blockEditor.useBlockProps( { className: 'tm-breadcrumb' } );

				return el( Fragment, null,
					el( InspectorControls, null,
						el( PanelBody, { title: 'Breadcrumb', initialOpen: true },
							el( TextControl, {
								label:                   'Home Label',
								value:                   attrs.homeLabel,
								onChange:                function ( v ) { props.setAttributes( { homeLabel: v } ); },
								__nextHasNoMarginBottom: true,
							} ),
							el( TextControl, {
								label:                   'Home URL',
								value:                   attrs.homeUrl,
								onChange:                function ( v ) { props.setAttributes( { homeUrl: v } ); },
								__nextHasNoMarginBottom: true,
							} ),
							el( TextControl, {
								label:                   'Current Page',
								value:                   attrs.currentPage,
								onChange:                function ( v ) { props.setAttributes( { currentPage: v } ); },
								__nextHasNoMarginBottom: true,
							} )
						)
					),
					el( 'nav', Object.assign( {}, blockProps, { 'aria-label': 'Breadcrumb' } ),
						el( 'ol', null,
							el( 'li', null, el( 'a', { href: attrs.homeUrl }, attrs.homeLabel ) ),
							el( 'li', { className: 'bc-sep', 'aria-hidden': 'true' }, '/' ),
							el( 'li', null, attrs.currentPage )
						)
					)
				);
			},

			save: function ( props ) {
				var attrs      = props.attributes;
				var blockProps = wp.blockEditor.useBlockProps.save( { className: 'tm-breadcrumb' } );

				return el( 'nav', Object.assign( {}, blockProps, { 'aria-label': 'Breadcrumb' } ),
					el( 'ol', null,
						el( 'li', null, el( 'a', { href: attrs.homeUrl }, attrs.homeLabel ) ),
						el( 'li', { className: 'bc-sep', 'aria-hidden': 'true' }, '/' ),
						el( 'li', null, attrs.currentPage )
					)
				);
			},

			deprecated: [],

		} );

		console.log( '[TM Gutenberg Addon] tm/breadcrumb block registered ✓' );

	} )();


	/* ══════════════════════════════════════════════════════════════
	   I. CUSTOM BLOCK — tm/seo-structured-data
	   ══════════════════════════════════════════════════════════════

	   Outputs <script type="application/ld+json"> via PHP
	   render_callback. One block = one schema object.

	   EDITOR UI:
	   • Canvas: clickable indicator chip (type icon + label + status)
	   • Sidebar: Schema Type dropdown + JSON textarea

	   ATTRIBUTES:
	   • schemaType  — 'breadcrumb' | 'glossary' | 'faq'
	   • jsonContent — full JSON-LD string (primary)
	   • schemaJson  — legacy attribute (read on load, migrated to jsonContent)

	   SAVE: returns null (dynamic block — PHP render_callback outputs script) */

	( function () {

		var InspectorControls = wp.blockEditor.InspectorControls;
		var PanelBody         = wp.components.PanelBody;
		var SelectControl     = wp.components.SelectControl;
		var TextareaControl   = wp.components.TextareaControl;

		var SCHEMA_TYPE_OPTIONS = [
			{ label: 'Breadcrumb (BreadcrumbList)',  value: 'breadcrumb' },
			{ label: 'Glossary (DefinedTermSet)',    value: 'glossary'   },
			{ label: 'FAQ Page (FAQPage)',           value: 'faq'        },
		];

		function schemaTypeLabel( value ) {
			for ( var i = 0; i < SCHEMA_TYPE_OPTIONS.length; i++ ) {
				if ( SCHEMA_TYPE_OPTIONS[ i ].value === value ) {
					return SCHEMA_TYPE_OPTIONS[ i ].label;
				}
			}
			return value;
		}

		function detectType( jsonStr ) {
			try {
				var t = JSON.parse( jsonStr )[ '@type' ] || '';
				if ( t === 'BreadcrumbList' ) return 'breadcrumb';
				if ( t === 'DefinedTermSet' ) return 'glossary';
				if ( t === 'FAQPage' )        return 'faq';
			} catch ( e ) {}
			return 'breadcrumb';
		}

		wp.blocks.registerBlockType( 'tm/seo-structured-data', {

			apiVersion:  3,
			title:       'TM SEO Structured Data',
			icon:        'search',
			category:    'design',
			description: 'JSON-LD structured data (BreadcrumbList, DefinedTermSet, FAQPage).',

			supports: { className: false },

			attributes: {
				schemaType:  { type: 'string', default: 'breadcrumb' },
				jsonContent: { type: 'string', default: '' },
				schemaJson:  { type: 'string', default: '' }, /* Legacy — migrated to jsonContent on first edit */
			},

			edit: function ( props ) {
				var schemaType  = props.attributes.schemaType;
				/* Prefer jsonContent; fall back to legacy schemaJson */
				var json        = props.attributes.jsonContent || props.attributes.schemaJson || '';
				var isEmpty     = ! json || json === '{}';
				var blockProps  = wp.blockEditor.useBlockProps( { className: 'tm-seo-schema-editor' } );

				return el( Fragment, null,

					el( InspectorControls, null,
						el( PanelBody, { title: 'JSON-LD Schema', initialOpen: true },
							el( SelectControl, {
								label:                   'Schema Type',
								value:                   schemaType,
								options:                 SCHEMA_TYPE_OPTIONS,
								onChange:                function ( v ) { props.setAttributes( { schemaType: v } ); },
								__nextHasNoMarginBottom: true,
							} ),
							el( 'div', { style: { marginTop: '12px' } },
								el( TextareaControl, {
									label:       'JSON Content (full JSON-LD object)',
									value:       json,
									rows:        14,
									placeholder: '{\n  "@context": "https://schema.org",\n  "@type": "BreadcrumbList",\n  "itemListElement": []\n}',
									onChange: function ( v ) {
										/* Write to jsonContent and clear legacy schemaJson */
										props.setAttributes( { jsonContent: v, schemaJson: '' } );
									},
									__nextHasNoMarginBottom: true,
								} )
							),
							! isEmpty && el( 'p', {
								style: { fontSize: '11px', color: '#2d8a4e', margin: '6px 0 0', fontWeight: 600 }
							}, '✓ ' + json.length + ' chars — ' + schemaTypeLabel( schemaType ) )
						)
					),

					/* Canvas indicator — useBlockProps on this wrapper makes it clickable */
					el( 'div', blockProps,
						el( 'span', { className: 'tm-seo-schema-icon' }, isEmpty ? '{ }' : '{…}' ),
						el( 'span', { className: 'tm-seo-schema-type' },
							'JSON-LD: ' + schemaTypeLabel( schemaType )
						),
						isEmpty
							? el( 'span', { className: 'tm-seo-schema-status tm-seo-schema-empty' },
								'⚠ No JSON — open sidebar to add'
							)
							: el( 'span', { className: 'tm-seo-schema-status' }, '✓ Stored' )
					)

				);
			},

			save: function () {
				return null; /* Dynamic block — PHP render_callback outputs the script tag */
			},

			deprecated: [
				/* v0: static <script> save (pre-dynamic architecture) */
				{
					attributes: { schemaJson: { type: 'string', default: '{}' } },
					save: function ( props ) {
						var json = props.attributes.schemaJson;
						return el( 'script', {
							type:                    'application/ld+json',
							dangerouslySetInnerHTML: { __html: json },
						} );
					},
					migrate: function ( attrs ) {
						var json = attrs.schemaJson || '{}';
						return {
							schemaType:  detectType( json ),
							jsonContent: json,
							schemaJson:  '',
						};
					},
				},
			],

		} );

		console.log( '[TM Gutenberg Addon] tm/seo-structured-data block registered ✓' );

	} )();


	/* ══════════════════════════════════════════════════════════════
	   J. CUSTOM BLOCK — tm/filter-bar
	   ══════════════════════════════════════════════════════════════

	   Category filter pills for the glossary page.
	   Each pill carries data-filter="value" for the JS filter system
	   (frontend.js reads this and filters .term[data-category]).

	   EDITOR UI:
	   • Sidebar: full repeater — add/remove filters, edit labels +
	     slugs, pick the default-active pill
	   • Canvas: live preview of pills with active state shown

	   SAVE OUTPUT:
	   <div class="tm-filter-bar-wrap">
	     <nav class="tm-filter-bar" aria-label="Filter by category" role="navigation">
	       <button class="tm-filter-pill active" data-filter="all" type="button">All</button>
	       <button class="tm-filter-pill" data-filter="performance" type="button">Performance</button>
	     </nav>
	   </div>                                                        */

	( function () {

		var InspectorControls = wp.blockEditor.InspectorControls;
		var PanelBody         = wp.components.PanelBody;
		var TextControl       = wp.components.TextControl;
		var SelectControl     = wp.components.SelectControl;

		wp.blocks.registerBlockType( 'tm/filter-bar', {

			apiVersion:  3,
			title:       'TM Filter Bar',
			icon:        'filter',
			category:    'design',
			description: 'Category filter pills for glossary pages. Edit pills in the sidebar.',

			supports: { className: false },

			attributes: {
				filters: {
					type:    'array',
					default: [
						{ label: 'All',         value: 'all'         },
						{ label: 'Performance', value: 'performance' },
						{ label: 'AI',          value: 'ai'          },
						{ label: 'Search',      value: 'search'      },
						{ label: 'Admissions',  value: 'admissions'  },
						{ label: 'Reputation',  value: 'reputation'  },
					],
				},
				defaultActive: { type: 'string', default: 'all' },
			},

			edit: function ( props ) {
				var filters       = props.attributes.filters;
				var defaultActive = props.attributes.defaultActive;
				var blockProps    = wp.blockEditor.useBlockProps( { className: 'tm-filter-bar-wrap' } );

				/* ── filter array helpers ── */
				function setFilters( newFilters ) {
					props.setAttributes( { filters: newFilters } );
				}

				function updateLabel( idx, val ) {
					setFilters( filters.map( function ( f, i ) {
						return i === idx ? Object.assign( {}, f, { label: val } ) : f;
					} ) );
				}

				function updateValue( idx, val ) {
					setFilters( filters.map( function ( f, i ) {
						return i === idx ? Object.assign( {}, f, { value: val } ) : f;
					} ) );
				}

				function removeFilter( idx ) {
					var next = filters.filter( function ( _, i ) { return i !== idx; } );
					setFilters( next );
					/* If removed was the default, reset to first remaining */
					if ( filters[ idx ] && filters[ idx ].value === defaultActive ) {
						props.setAttributes( {
							filters:       next,
							defaultActive: next.length ? next[ 0 ].value : 'all',
						} );
					}
				}

				function addFilter() {
					setFilters( filters.concat( [ { label: 'New Filter', value: 'new-filter' } ] ) );
				}

				/* ── row styles ── */
				var rowStyle = {
					border:       '1px solid #ddd',
					borderRadius: '4px',
					padding:      '10px 10px 4px',
					marginTop:    '8px',
					background:   '#f9f9f9',
					position:     'relative',
				};
				var removeBtnStyle = {
					background:   '#cc1818',
					color:        '#fff',
					border:       'none',
					borderRadius: '3px',
					padding:      '3px 8px',
					cursor:       'pointer',
					fontSize:     '11px',
					marginTop:    '4px',
					marginBottom: '6px',
				};
				var addBtnStyle = {
					background:   '#007cba',
					color:        '#fff',
					border:       'none',
					borderRadius: '3px',
					padding:      '7px 12px',
					cursor:       'pointer',
					fontSize:     '12px',
					width:        '100%',
					marginTop:    '12px',
					fontWeight:   600,
				};

				return el( Fragment, null,

					el( InspectorControls, null,
						el( PanelBody, { title: 'Filter Pills', initialOpen: true },

							/* Default active selector */
							el( SelectControl, {
								label:                   'Default Active Filter',
								value:                   defaultActive,
								options:                 filters.map( function ( f ) {
									return { label: f.label, value: f.value };
								} ),
								onChange:                function ( v ) {
									props.setAttributes( { defaultActive: v } );
								},
								__nextHasNoMarginBottom: true,
							} ),

							/* Filter repeater */
							filters.map( function ( filter, i ) {
								return el( 'div', { key: i, style: rowStyle },
									el( TextControl, {
										label:                   'Label',
										value:                   filter.label,
										onChange:                function ( v ) { updateLabel( i, v ); },
										__nextHasNoMarginBottom: true,
									} ),
									el( TextControl, {
										label:                   'Value (slug for data-filter)',
										value:                   filter.value,
										onChange:                function ( v ) { updateValue( i, v ); },
										__nextHasNoMarginBottom: true,
									} ),
									filters.length > 1 && el( 'button', {
										type:    'button',
										style:   removeBtnStyle,
										onClick: function () { removeFilter( i ); },
									}, '✕ Remove' )
								);
							} ),

							/* Add button */
							el( 'button', {
								type:    'button',
								style:   addBtnStyle,
								onClick: addFilter,
							}, '+ Add Filter' )
						)
					),

					/* Canvas — live pill preview */
					el( 'div', blockProps,
						el( 'nav', {
							className:   'tm-filter-bar',
							'aria-label': 'Filter by category',
							role:        'navigation',
						},
							filters.map( function ( filter ) {
								var isActive = filter.value === defaultActive;
								return el( 'button', {
									key:          filter.value,
									className:    'tm-filter-pill' + ( isActive ? ' active' : '' ),
									'data-filter': filter.value,
									type:         'button',
								}, filter.label );
							} )
						)
					)

				);
			},

			save: function ( props ) {
				var blockProps    = wp.blockEditor.useBlockProps.save( { className: 'tm-filter-bar-wrap' } );
				var filters       = props.attributes.filters;
				var defaultActive = props.attributes.defaultActive;

				return el( 'div', blockProps,
					el( 'nav', {
						className:   'tm-filter-bar',
						'aria-label': 'Filter by category',
						role:        'navigation',
					},
						filters.map( function ( filter ) {
							return el( 'button', {
								key:          filter.value,
								className:    'tm-filter-pill' + ( filter.value === defaultActive ? ' active' : '' ),
								'data-filter': filter.value,
								type:         'button',
							}, filter.label );
						} )
					)
				);
			},

			deprecated: [
				/* v1: first-index active, data-filter-industry attribute */
				{
					attributes: {
						filters: {
							type:    'array',
							default: [
								{ label: 'All',         value: 'all'         },
								{ label: 'Performance', value: 'performance' },
								{ label: 'AI',          value: 'ai'          },
								{ label: 'Search',      value: 'search'      },
								{ label: 'Admissions',  value: 'admissions'  },
								{ label: 'Reputation',  value: 'reputation'  },
							],
						},
					},
					save: function ( props ) {
						var blockProps = wp.blockEditor.useBlockProps.save( { className: 'tm-filter-bar-wrap' } );
						var filters    = props.attributes.filters;
						return el( 'div', blockProps,
							el( 'nav', { className: 'tm-filter-bar', 'aria-label': 'Filter by industry', role: 'navigation' },
								filters.map( function ( filter, i ) {
									return el( 'button', {
										key:                    filter.value,
										className:              'tm-filter-pill' + ( i === 0 ? ' active' : '' ),
										'data-filter-industry': filter.value,
										type:                   'button',
									}, filter.label );
								} )
							)
						);
					},
					migrate: function ( attrs ) {
						return Object.assign( {}, attrs, {
							defaultActive: attrs.filters.length ? attrs.filters[ 0 ].value : 'all',
						} );
					},
				},
			],

		} );

		console.log( '[TM Gutenberg Addon] tm/filter-bar block registered ✓' );

	} )();


	/* ══════════════════════════════════════════════════════════════
	   K. CUSTOM BLOCK — tm/glossary-term
	   ══════════════════════════════════════════════════════════════

	   Container block for individual glossary terms.
	   Carries data-industry and data-category for the filter system.
	   Uses InnerBlocks so term content (headings, definitions, tables,
	   callouts, lists) is freely editable with native blocks.

	   SAVE OUTPUT:
	   <div class="term tm-term-anchor" id="{termId}"
	        data-industry="{industry}" data-category="{category}">
	     {InnerBlocks.Content}
	   </div>

	   termStyle options:
	     "anchor"     → class="term tm-term-anchor"           (detailed term)
	     "card"       → class="term tm-term-card tm-term-anchor" (short term)
	     "card-first" → class="term tm-term-card tm-term-first tm-term-anchor"
	                    (first short term — no top border)                     */

	( function () {

		var InnerBlocks       = wp.blockEditor.InnerBlocks;
		var InspectorControls = wp.blockEditor.InspectorControls;
		var PanelBody         = wp.components.PanelBody;
		var TextControl       = wp.components.TextControl;
		var SelectControl     = wp.components.SelectControl;

		var STYLE_CLASS_MAP = {
			'anchor':     'tm-term-anchor',
			'card':       'tm-term-card tm-term-anchor',
			'card-first': 'tm-term-card tm-term-first tm-term-anchor',
		};

		wp.blocks.registerBlockType( 'tm/glossary-term', {

			apiVersion:  3,
			title:       'TM Glossary Term',
			icon:        'book',
			category:    'design',
			description: 'Glossary term container with industry/category attributes for the filter system.',

			supports: { className: false },

			attributes: {
				termId:    { type: 'string', default: '' },
				industry:  { type: 'string', default: 'all' },
				category:  { type: 'string', default: '' },
				termStyle: { type: 'string', default: 'anchor' },
			},

			edit: function ( props ) {
				var attrs      = props.attributes;
				var styleClass = STYLE_CLASS_MAP[ attrs.termStyle ] || 'tm-term-anchor';
				var blockProps = wp.blockEditor.useBlockProps( {
					className: 'term ' + styleClass,
				} );

				var STYLE_LABELS = {
					'anchor':     'Anchor (detailed)',
					'card':       'Card (short)',
					'card-first': 'Card First (no top border)',
				};

				return el( Fragment, null,
					el( InspectorControls, null,
						el( PanelBody, { title: 'Term Settings', initialOpen: true },
							el( TextControl, {
								label:                   'Term ID (anchor)',
								value:                   attrs.termId,
								help:                    'e.g. core-web-vitals — used for #anchor links',
								onChange:                function ( v ) { props.setAttributes( { termId: v } ); },
								__nextHasNoMarginBottom: true,
							} ),
							el( SelectControl, {
								label:                   'Category (data-category for filter)',
								value:                   attrs.category,
								options: [
									{ label: '— none —',    value: ''            },
									{ label: 'Performance', value: 'performance' },
									{ label: 'AI',          value: 'ai'          },
									{ label: 'Search',      value: 'search'      },
									{ label: 'Admissions',  value: 'admissions'  },
									{ label: 'Reputation',  value: 'reputation'  },
								],
								onChange:                function ( v ) { props.setAttributes( { category: v } ); },
								__nextHasNoMarginBottom: true,
							} ),
							el( TextControl, {
								label:                   'Industry (data-industry)',
								value:                   attrs.industry,
								help:                    'Usually "all" — used for secondary industry filter',
								onChange:                function ( v ) { props.setAttributes( { industry: v } ); },
								__nextHasNoMarginBottom: true,
							} ),
							el( SelectControl, {
								label:                   'Term Style',
								value:                   attrs.termStyle,
								options: [
									{ label: 'Anchor — detailed term',     value: 'anchor'     },
									{ label: 'Card — short term',          value: 'card'       },
									{ label: 'Card First — no top border', value: 'card-first' },
								],
								onChange:                function ( v ) { props.setAttributes( { termStyle: v } ); },
								__nextHasNoMarginBottom: true,
							} )
						)
					),
					el( 'div', blockProps,
						/* Editor-only metadata bar — not saved to HTML */
						el( 'div', { className: 'tm-term-editor-meta' },
							attrs.termId
								? el( 'span', { className: 'tm-term-editor-id' }, '#' + attrs.termId )
								: el( 'span', { className: 'tm-term-editor-id tm-term-editor-empty' }, 'No ID set' ),
							attrs.category && el( 'span', { className: 'tm-term-editor-cat' }, attrs.category ),
							el( 'span', { className: 'tm-term-editor-style' },
								STYLE_LABELS[ attrs.termStyle ] || attrs.termStyle
							)
						),
						el( InnerBlocks )
					)
				);
			},

			save: function ( props ) {
				var attrs      = props.attributes;
				var styleClass = STYLE_CLASS_MAP[ attrs.termStyle ] || 'tm-term-anchor';

				var saveAttrs = { className: 'term ' + styleClass };
				if ( attrs.termId )   saveAttrs.id                = attrs.termId;
				if ( attrs.industry ) saveAttrs[ 'data-industry' ] = attrs.industry;
				if ( attrs.category ) saveAttrs[ 'data-category' ] = attrs.category;

				var blockProps = wp.blockEditor.useBlockProps.save( saveAttrs );

				return el( 'div', blockProps,
					el( InnerBlocks.Content )
				);
			},

			deprecated: [],

		} );

		console.log( '[TM Gutenberg Addon] tm/glossary-term block registered ✓' );

	} )();


	/* ══════════════════════════════════════════════════════════════
	   L. CUSTOM BLOCK — tm/case-study-archive-card
	   ══════════════════════════════════════════════════════════════
	   Archive card wrapper for case study listing pages.
	   Outputs: <div class="tm-cs-archive-card tm-cs-archive-card--{type}" data-tags="{tags}">
	     {InnerBlocks.Content}
	   </div>                                                        */

	( function () {

		var InnerBlocks       = wp.blockEditor.InnerBlocks;
		var InspectorControls = wp.blockEditor.InspectorControls;
		var PanelBody         = wp.components.PanelBody;
		var TextControl       = wp.components.TextControl;
		var SelectControl     = wp.components.SelectControl;

		wp.blocks.registerBlockType( 'tm/case-study-archive-card', {

			apiVersion:  3,
			title:       'TM Case Study Archive Card',
			icon:        'portfolio',
			category:    'design',
			description: 'Case study archive card with data-tags for JS filtering. InnerBlocks for full content.',

			supports: { className: false },

			attributes: {
				cardType: { type: 'string', default: 'standard' },
				dataTags: { type: 'string', default: '' },
			},

			edit: function ( props ) {
				var cardType   = props.attributes.cardType;
				var dataTags   = props.attributes.dataTags;
				var blockProps = wp.blockEditor.useBlockProps( {
					className: 'tm-cs-archive-card tm-cs-archive-card--' + cardType,
				} );
				return el( Fragment, null,
					el( InspectorControls, null,
						el( PanelBody, { title: 'Card Settings', initialOpen: true },
							el( SelectControl, {
								label: 'Card Type',
								value: cardType,
								options: [
									{ label: 'Standard (stacked)',    value: 'standard' },
									{ label: 'Featured (2-col wide)', value: 'featured' },
								],
								onChange: function ( v ) { props.setAttributes( { cardType: v } ); },
								__nextHasNoMarginBottom: true,
							} ),
							el( TextControl, {
								label: 'Filter Tags (space-separated)',
								value: dataTags,
								help:  'e.g. education seo geo',
								onChange: function ( v ) { props.setAttributes( { dataTags: v } ); },
								__nextHasNoMarginBottom: true,
							} )
						)
					),
					el( 'div', blockProps,
						el( 'div', { className: 'tm-cs-card-editor-meta' },
							el( 'span', { className: 'tm-cs-card-editor-type' }, cardType ),
							dataTags && el( 'span', { className: 'tm-cs-card-editor-tags' }, dataTags )
						),
						el( InnerBlocks )
					)
				);
			},

			save: function ( props ) {
				var cardType   = props.attributes.cardType;
				var dataTags   = props.attributes.dataTags;
				var blockProps = wp.blockEditor.useBlockProps.save( {
					className: 'tm-cs-archive-card tm-cs-archive-card--' + cardType,
				} );
				var outputProps = Object.assign( {}, blockProps );
				if ( dataTags ) { outputProps[ 'data-tags' ] = dataTags; }
				return el( 'div', outputProps, el( InnerBlocks.Content ) );
			},

			deprecated: [],

		} );

		console.log( '[TM Gutenberg Addon] tm/case-study-archive-card block registered ✓' );

	} )();


	/* ══════════════════════════════════════════════════════════════
	   M. CUSTOM BLOCK — tm/accent-line
	   ══════════════════════════════════════════════════════════════

	   Reusable decorative gradient accent line. Supports horizontal
	   (default) and vertical orientation.

	   ORIENTATION → CSS MAPPING (value-swap keeps defaults sensible):
	     Horizontal: CSS width  = attrs.width (length)
	                 CSS height = attrs.height (thickness)
	     Vertical:   CSS width  = attrs.height (thickness)
	                 CSS height = attrs.width  (length)
	   Default (width:48, height:4) therefore renders as:
	     Horizontal → 48px wide × 4px tall bar  ✓
	     Vertical   →  4px wide × 48px tall bar  ✓

	   SAVE OUTPUT — horizontal default:
	   <div class="wp-block-tm-accent-line"
	        style="width:48px;height:4px;border-radius:2px;
	               background:linear-gradient(90deg,var(--olive),var(--olive-bright));
	               margin-left:auto;margin-right:auto"></div>

	   SAVE OUTPUT — vertical example (4px × 48px, centered):
	   <div class="wp-block-tm-accent-line is-vertical"
	        style="width:4px;height:48px;border-radius:2px;
	               background:linear-gradient(90deg,var(--olive),var(--olive-bright));
	               margin-left:auto;margin-right:auto"></div>        */

	( function () {

		var InspectorControls = wp.blockEditor.InspectorControls;
		var BlockControls     = wp.blockEditor.BlockControls;
		var AlignmentToolbar  = wp.blockEditor.AlignmentToolbar;
		var PanelBody         = wp.components.PanelBody;
		var RangeControl      = wp.components.RangeControl;
		var SelectControl     = wp.components.SelectControl;
		var TextControl       = wp.components.TextControl;
		var ToolbarGroup      = wp.components.ToolbarGroup;
		var ToolbarButton     = wp.components.ToolbarButton;

		/* Design system presets — aligned with --tm-* CSS variables */
		var BG_OPTIONS = [
			{ label: 'Olive gradient (default)', value: 'linear-gradient(90deg,var(--olive),var(--olive-bright))' },
			{ label: 'Olive solid',              value: 'var(--olive)'        },
			{ label: 'Olive bright',             value: 'var(--olive-bright)' },
			{ label: 'Charcoal',                 value: 'var(--charcoal)'     },
			{ label: 'Cream dark',               value: 'var(--cream-dark)'   },
			{ label: 'White',                    value: 'var(--white)'        },
			{ label: 'Custom CSS value',         value: '__custom__'          },
		];

		var UNIT_OPTIONS = [
			{ label: 'px', value: 'px' },
			{ label: '%',  value: '%'  },
		];

		/* Orientation toggle icons — inline SVG via createElement */
		var ICON_H = el( 'svg', { width: 20, height: 20, viewBox: '0 0 20 20', fill: 'currentColor' },
			el( 'rect', { x: 2, y: 9, width: 16, height: 2, rx: 1 } )
		);
		var ICON_V = el( 'svg', { width: 20, height: 20, viewBox: '0 0 20 20', fill: 'currentColor' },
			el( 'rect', { x: 9, y: 2, width: 2, height: 16, rx: 1 } )
		);

		function getMarginStyle( align ) {
			if ( align === 'left'  ) { return { marginLeft: '0',    marginRight: 'auto' }; }
			if ( align === 'right' ) { return { marginLeft: 'auto', marginRight: '0'    }; }
			return { marginLeft: 'auto', marginRight: 'auto' }; /* center */
		}

		/* Builds the inline style object used by both edit() and save().
		   Property insertion order is fixed — React serialises in insertion
		   order with no trailing semicolon. Never reorder after deployment.

		   Orientation determines which CSS property gets which value:
		     Horizontal: CSS width = attrs.width (length), CSS height = attrs.height (thickness)
		     Vertical:   CSS width = attrs.height (thickness), CSS height = attrs.width (length) */
		function buildStyle( attrs ) {
			var bg = attrs.background === '__custom__'
				? ( attrs.customBackground || 'linear-gradient(90deg,var(--olive),var(--olive-bright))' )
				: ( attrs.background || 'linear-gradient(90deg,var(--olive),var(--olive-bright))' );

			var isVertical = attrs.orientation === 'vertical';
			var unit       = attrs.widthUnit || 'px';

			var style = Object.assign(
				{
					width:        isVertical ? ( attrs.height + 'px' )  : ( attrs.width + unit ),
					height:       isVertical ? ( attrs.width + unit )   : ( attrs.height + 'px' ),
					borderRadius: attrs.borderRadius + 'px',
					background:   bg,
				},
				getMarginStyle( attrs.align )  /* sets marginLeft + marginRight at fixed positions */
			);

			/* Explicit margin overrides — applied after alignment so they take precedence.
			   Overwriting marginLeft/marginRight keeps their position in the object (JS preserves
			   insertion order for existing keys), so serialised output order never changes.       */
			if ( attrs.marginLeft   > 0 ) { style.marginLeft   = attrs.marginLeft   + 'px'; }
			if ( attrs.marginRight  > 0 ) { style.marginRight  = attrs.marginRight  + 'px'; }
			if ( attrs.marginTop    > 0 ) { style.marginTop    = attrs.marginTop    + 'px'; }
			if ( attrs.marginBottom > 0 ) { style.marginBottom = attrs.marginBottom + 'px'; }

			return style;
		}

		wp.blocks.registerBlockType( 'tm/accent-line', {

			apiVersion:  3,
			title:       'TM Accent Line',
			icon:        'minus',
			category:    'design',
			description: 'Decorative gradient accent line — horizontal or vertical. Replaces wp:group.tm-cs-accent-line.',

			supports: { className: false },

			attributes: {
				width:            { type: 'number', default: 48 },
				widthUnit:        { type: 'string', default: 'px' },
				height:           { type: 'number', default: 4 },
				align:            { type: 'string', default: 'center' },
				background:       { type: 'string', default: 'linear-gradient(90deg,var(--olive),var(--olive-bright))' },
				customBackground: { type: 'string', default: '' },
				borderRadius:     { type: 'number', default: 2 },
				marginTop:        { type: 'number', default: 0 },
				marginRight:      { type: 'number', default: 0 },
				marginBottom:     { type: 'number', default: 0 },
				marginLeft:       { type: 'number', default: 0 },
				orientation:      { type: 'string', default: 'horizontal' },
			},

			edit: function ( props ) {
				var attrs      = props.attributes;
				var isVertical = attrs.orientation === 'vertical';
				var isCustomBg = attrs.background === '__custom__';
				var blockProps = wp.blockEditor.useBlockProps( {
					className: 'wp-block-tm-accent-line' + ( isVertical ? ' is-vertical' : '' ),
					style:     buildStyle( attrs ),
				} );

				return el( Fragment, null,

					/* ── Toolbar: orientation toggle + alignment ── */
					el( BlockControls, null,
						el( ToolbarGroup, null,
							el( ToolbarButton, {
								icon:     ICON_H,
								label:    'Horizontal',
								isActive: ! isVertical,
								onClick:  function () { props.setAttributes( { orientation: 'horizontal' } ); },
							} ),
							el( ToolbarButton, {
								icon:     ICON_V,
								label:    'Vertical',
								isActive: isVertical,
								onClick:  function () { props.setAttributes( { orientation: 'vertical' } ); },
							} )
						),
						el( AlignmentToolbar, {
							value:    attrs.align,
							onChange: function ( v ) {
								props.setAttributes( { align: v || 'center' } );
							},
						} )
					),

					/* ── Inspector ── */
					el( InspectorControls, null,

						el( PanelBody, { title: 'Size', initialOpen: true },
							el( 'div', { style: { display: 'flex', gap: '8px', alignItems: 'flex-end' } },
								el( 'div', { style: { flex: 1 } },
									el( RangeControl, {
										label:                   isVertical ? 'Length (vertical axis)' : 'Length',
										value:                   attrs.width,
										min:                     4,
										max:                     attrs.widthUnit === '%' ? 100 : 800,
										onChange:                function ( v ) { props.setAttributes( { width: v } ); },
										__nextHasNoMarginBottom: true,
									} )
								),
								el( 'div', { style: { width: '64px', paddingBottom: '0' } },
									el( SelectControl, {
										label:                   'Unit',
										value:                   attrs.widthUnit,
										options:                 UNIT_OPTIONS,
										onChange:                function ( v ) { props.setAttributes( { widthUnit: v } ); },
										__nextHasNoMarginBottom: true,
									} )
								)
							),
							el( RangeControl, {
								label:                   isVertical ? 'Thickness (horizontal axis)' : 'Thickness (px)',
								value:                   attrs.height,
								min:                     1,
								max:                     20,
								onChange:                function ( v ) { props.setAttributes( { height: v } ); },
								__nextHasNoMarginBottom: true,
							} ),
							el( RangeControl, {
								label:                   'Border Radius (px)',
								value:                   attrs.borderRadius,
								min:                     0,
								max:                     50,
								onChange:                function ( v ) { props.setAttributes( { borderRadius: v } ); },
								__nextHasNoMarginBottom: true,
							} )
						),

						el( PanelBody, { title: 'Color / Gradient', initialOpen: false },
							el( SelectControl, {
								label:                   'Background',
								value:                   attrs.background,
								options:                 BG_OPTIONS,
								onChange:                function ( v ) { props.setAttributes( { background: v } ); },
								__nextHasNoMarginBottom: true,
							} ),
							isCustomBg && el( TextControl, {
								label:                   'Custom CSS value',
								value:                   attrs.customBackground,
								placeholder:             '#e5e5e5 or linear-gradient(…)',
								help:                    'Any valid CSS background value.',
								onChange:                function ( v ) { props.setAttributes( { customBackground: v } ); },
								__nextHasNoMarginBottom: true,
							} )
						),

						el( PanelBody, { title: 'Spacing', initialOpen: false },
							el( RangeControl, {
								label:                   'Margin Top (px)',
								value:                   attrs.marginTop,
								min:                     0,
								max:                     80,
								help:                    '0 = no top margin',
								onChange:                function ( v ) { props.setAttributes( { marginTop: v } ); },
								__nextHasNoMarginBottom: true,
							} ),
							el( RangeControl, {
								label:                   'Margin Right (px)',
								value:                   attrs.marginRight,
								min:                     0,
								max:                     80,
								help:                    '0 = controlled by alignment',
								onChange:                function ( v ) { props.setAttributes( { marginRight: v } ); },
								__nextHasNoMarginBottom: true,
							} ),
							el( RangeControl, {
								label:                   'Margin Bottom (px)',
								value:                   attrs.marginBottom,
								min:                     0,
								max:                     80,
								help:                    '0 = no bottom margin',
								onChange:                function ( v ) { props.setAttributes( { marginBottom: v } ); },
								__nextHasNoMarginBottom: true,
							} ),
							el( RangeControl, {
								label:                   'Margin Left (px)',
								value:                   attrs.marginLeft,
								min:                     0,
								max:                     80,
								help:                    '0 = controlled by alignment',
								onChange:                function ( v ) { props.setAttributes( { marginLeft: v } ); },
								__nextHasNoMarginBottom: true,
							} )
						)

					),

					/* ── Canvas preview ── */
					el( 'div', blockProps )

				);
			},

			save: function ( props ) {
				var attrs      = props.attributes;
				var isVertical = attrs.orientation === 'vertical';
				var blockProps = wp.blockEditor.useBlockProps.save( {
					className: 'wp-block-tm-accent-line' + ( isVertical ? ' is-vertical' : '' ),
					style:     buildStyle( attrs ),
				} );
				return el( 'div', blockProps );
			},

			/* No deprecated entry needed: orientation defaults to 'horizontal', so
			   existing blocks (no orientation stored) produce identical save() output. */
			deprecated: [],

		} );

		console.log( '[TM Gutenberg Addon] tm/accent-line block registered ✓' );

	} )();


	/* ══════════════════════════════════════════════════════════════
	   N. CUSTOM BLOCK — tm/content-html
	   ══════════════════════════════════════════════════════════════

	   Inline WYSIWYG HTML block — replacement for core/html on visual
	   content that must render with full tm-blocks.css fidelity.

	   WHY core/html FAILS FOR THIS PROJECT
	   -------------------------------------
	   core/html "Preview" runs inside a sandboxed <iframe srcdoc>.
	   That iframe:
	     1. Does NOT receive the styles from block_editor_settings_all
	        (tm-blocks.css, editor.css, Google Fonts). Tables, term
	        cards, and callouts appear completely unstyled.
	     2. Preview state is React component state — resets to "Edit HTML"
	        view on every page reload. There is no persist mechanism.

	   HOW THIS BLOCK SOLVES BOTH PROBLEMS
	   -------------------------------------
	   • edit()  — renders HTML directly inside the Gutenberg editor
	               canvas using dangerouslySetInnerHTML. The canvas IS
	               the iframe body that receives all injected styles, so
	               WYSIWYG renders exactly as the frontend.
	   • save()  — returns null. PHP render_callback in blocks.php
	               outputs the content attribute as raw HTML unchanged.

	   EDITOR UX
	   ---------
	   • Default:       live WYSIWYG render in the editor canvas
	   • Toolbar btn:   "Edit HTML" toggle — shows monospace textarea
	   • Auto-collapse: deselecting block returns to preview

	   SERIALISED FORM  (self-closing, JSON attribute carries the HTML)
	   <!-- wp:tm/content-html {"content":"<escaped HTML>"} /-->
	   ══════════════════════════════════════════════════════════════ */

	( function () {

		var BlockControls = wp.blockEditor.BlockControls;
		var ToolbarGroup  = wp.components.ToolbarGroup;
		var ToolbarButton = wp.components.ToolbarButton;
		var useState      = wp.element.useState;
		var useEffect     = wp.element.useEffect;

		wp.blocks.registerBlockType( 'tm/content-html', {

			apiVersion:  3,
			title:       'TM Content HTML',
			icon:        'html',
			category:    'design',
			description: 'Inline HTML block — renders in the editor canvas with full tm-blocks.css WYSIWYG styling. Replaces core/html for visual content.',

			supports: { className: false },

			attributes: {
				content: { type: 'string', default: '' },
			},

			edit: function ( props ) {
				var content    = props.attributes.content;
				var isSelected = props.isSelected;
				var blockProps = wp.blockEditor.useBlockProps( { className: 'tm-content-html-block' } );

				var editState = useState( false );
				var isEditing = editState[ 0 ];
				var setEditing = editState[ 1 ];

				/* Exit edit mode when block loses focus */
				useEffect( function () {
					if ( ! isSelected && isEditing ) {
						setEditing( false );
					}
				}, [ isSelected, isEditing ] );

				return el( Fragment, null,

					/* Toolbar toggle */
					el( BlockControls, null,
						el( ToolbarGroup, null,
							el( ToolbarButton, {
								icon:     isEditing ? 'visibility' : 'edit',
								label:    isEditing ? 'Preview' : 'Edit HTML',
								isActive: isEditing,
								onClick:  function () { setEditing( ! isEditing ); },
							} )
						)
					),

					el( 'div', blockProps,

						isEditing
							/* Edit mode: monospace textarea */
							? el( 'textarea', {
								value:    content,
								rows:     14,
								style: {
									fontFamily: 'monospace',
									fontSize:   '12px',
									width:      '100%',
									resize:     'vertical',
									padding:    '8px',
									border:     '1px solid #ccc',
									background: '#1e1e1e',
									color:      '#d4d4d4',
									display:    'block',
									boxSizing:  'border-box',
								},
								onChange: function ( ev ) {
									props.setAttributes( { content: ev.target.value } );
								},
							  } )
							/* Preview: inline render with full editor CSS */
							: el( 'div', {
								className:               'tm-ch-preview',
								dangerouslySetInnerHTML: {
									__html: content
										|| '<em style="opacity:0.4;font-size:13px;padding:12px;display:block">Empty HTML block — select and click "Edit HTML"</em>',
								},
							  } )

					)

				);
			},

			/* Dynamic block — PHP render_callback outputs raw HTML */
			save: function () {
				return null;
			},

		} );

		console.log( '[TM Gutenberg Addon] tm/content-html block registered ✓' );

	} )();


	/* ══════════════════════════════════════════════════════════════
	   O. CUSTOM BLOCK — tm/chart
	   ══════════════════════════════════════════════════════════════

	   Chart.js visualization block.

	   WHY THIS BLOCK EXISTS
	   ----------------------
	   Placing <canvas> + <script src="cdn"> inside core/html or
	   tm/content-html shows blank canvases in the editor because
	   React's dangerouslySetInnerHTML intentionally does not execute
	   embedded <script> tags. Scripts also bypass wp_enqueue_script(),
	   so caching plugins and CSP headers may block them on the frontend.

	   HOW THIS BLOCK SOLVES BOTH PROBLEMS
	   -------------------------------------
	   • edit()       — shows a styled placeholder (chart type + ID).
	                    No blank canvas; no missing-script confusion.
	   • save()       — returns null (dynamic block).
	   • PHP callback — wp_enqueue_script('tm-chartjs', CDN, in_footer)
	                    + wp_add_inline_script() for per-chart init code.
	                    Chart.js loads via WordPress script queue (footer),
	                    each chart initialises with IntersectionObserver.

	   ATTRIBUTES:
	   • chartId     — unique canvas id (e.g. "chartDistribution")
	   • chartHeight — canvas height in px (default 220)
	   • ariaLabel   — accessibility aria-label for the canvas
	   • chartConfig — full Chart.js config object as a JSON string       */

	( function () {

		var InspectorControls = wp.blockEditor.InspectorControls;
		var PanelBody         = wp.components.PanelBody;
		var TextControl       = wp.components.TextControl;
		var TextareaControl   = wp.components.TextareaControl;
		var RangeControl      = wp.components.RangeControl;

		/* Bar-chart SVG icon */
		var CHART_ICON = el( 'svg', {
			width: 28, height: 28, viewBox: '0 0 24 24',
			fill: 'none', stroke: 'currentColor', strokeWidth: 1.5, strokeLinecap: 'round',
		},
			el( 'rect', { x: 2,  y: 12, width: 4, height: 10, rx: 1 } ),
			el( 'rect', { x: 9,  y:  7, width: 4, height: 15, rx: 1 } ),
			el( 'rect', { x: 16, y:  2, width: 4, height: 20, rx: 1 } )
		);

		function getChartType( cfgStr ) {
			try { return JSON.parse( cfgStr ).type || 'chart'; }
			catch ( e ) { return 'chart'; }
		}

		wp.blocks.registerBlockType( 'tm/chart', {

			apiVersion:  3,
			title:       'TM Chart',
			icon:        'chart-bar',
			category:    'design',
			description: 'Chart.js visualization. Config stored as JSON; renders via PHP + wp_enqueue_script on frontend.',

			supports: { className: false },

			attributes: {
				chartId:     { type: 'string', default: '' },
				chartHeight: { type: 'number', default: 220 },
				ariaLabel:   { type: 'string', default: '' },
				chartConfig: { type: 'string', default: '' },
			},

			edit: function ( props ) {
				var attrs      = props.attributes;
				var blockProps = wp.blockEditor.useBlockProps( { className: 'tm-chart-block-editor' } );
				var chartType  = getChartType( attrs.chartConfig );
				var hasConfig  = !! ( attrs.chartConfig && attrs.chartConfig.trim() );
				var hasId      = !! ( attrs.chartId && attrs.chartId.trim() );
				var typeLabel  = chartType.charAt( 0 ).toUpperCase() + chartType.slice( 1 ) + ' Chart';

				return el( Fragment, null,

					el( InspectorControls, null,
						el( PanelBody, { title: 'Chart Settings', initialOpen: true },
							el( TextControl, {
								label:                   'Canvas ID',
								value:                   attrs.chartId,
								help:                    'Unique id for the canvas element (e.g. chartDistribution). Must be unique on the page.',
								onChange:                function ( v ) { props.setAttributes( { chartId: v } ); },
								__nextHasNoMarginBottom: true,
							} ),
							el( RangeControl, {
								label:                   'Height (px)',
								value:                   attrs.chartHeight,
								min:                     80,
								max:                     600,
								onChange:                function ( v ) { props.setAttributes( { chartHeight: v } ); },
								__nextHasNoMarginBottom: true,
							} ),
							el( TextControl, {
								label:                   'Aria Label',
								value:                   attrs.ariaLabel,
								help:                    'Accessible description of the chart data for screen readers.',
								onChange:                function ( v ) { props.setAttributes( { ariaLabel: v } ); },
								__nextHasNoMarginBottom: true,
							} )
						),
						el( PanelBody, { title: 'Chart.js Config JSON', initialOpen: true },
							el( TextareaControl, {
								label:                   'Config JSON',
								value:                   attrs.chartConfig,
								rows:                    18,
								placeholder:             '{\n  "type": "bar",\n  "data": {\n    "labels": ["A","B","C"],\n    "datasets": [{ "data": [10,20,15] }]\n  },\n  "options": {}\n}',
								help:                    'Full Chart.js config object. Must be valid JSON — no trailing commas, no JS expressions.',
								onChange:                function ( v ) { props.setAttributes( { chartConfig: v } ); },
								__nextHasNoMarginBottom: true,
							} )
						)
					),

					/* Editor canvas — placeholder only (scripts cannot run in editor) */
					el( 'div', blockProps,
						el( 'div', {
							className: 'tm-chart-block-preview',
							style:     { minHeight: attrs.chartHeight + 'px' },
						},
							el( 'div', { className: 'tm-chart-block-icon' }, CHART_ICON ),
							el( 'p',   { className: 'tm-chart-block-type' }, typeLabel ),
							hasId
								? el( 'p', { className: 'tm-chart-block-id'   }, '#' + attrs.chartId )
								: el( 'p', { className: 'tm-chart-block-noid' }, '⚠ Set Canvas ID in sidebar' ),
							hasConfig
								? el( 'p', { className: 'tm-chart-block-ready' }, '✓ Config stored — chart renders on frontend' )
								: el( 'p', { className: 'tm-chart-block-hint'  }, 'Paste Chart.js config JSON in sidebar →' )
						)
					)

				);
			},

			/* Dynamic block — PHP render_callback in blocks.php outputs canvas + scripts */
			save: function () {
				return null;
			},

		} );

		console.log( '[TM Gutenberg Addon] tm/chart block registered ✓' );

	} )();


	/* ══════════════════════════════════════════════════════════════
	   P. CUSTOM BLOCK — tm/embed-share
	   ══════════════════════════════════════════════════════════════

	   Container block that wraps any content and makes it shareable
	   via the theme's thrivemattic-embed.js system.

	   The block outputs a div with data-embed-id and data-embed-title
	   attributes. thrivemattic-embed.js queries all [data-embed-id]
	   elements on every page load and injects a "Share" button after
	   each one. Clicking that button opens the share + embed modal.

	   OPTIONAL attributes (only written to HTML when non-default):
	     data-embed-width  (default 700px)
	     data-embed-height (default 450px)
	     data-embed-align  (default left — controls button position)

	   SAVE OUTPUT (minimal example):
	   <div data-embed-id="my-chart" data-embed-title="My Chart">
	     {InnerBlocks.Content}
	   </div>                                                        */

	( function () {

		var InnerBlocks       = wp.blockEditor.InnerBlocks;
		var InspectorControls = wp.blockEditor.InspectorControls;
		var PanelBody         = wp.components.PanelBody;
		var TextControl       = wp.components.TextControl;
		var SelectControl     = wp.components.SelectControl;
		var Button            = wp.components.Button;
		var useSelect         = wp.data.useSelect;

		var SHARE_SVG = el( 'svg', {
			width: 18, height: 18, viewBox: '0 0 24 24',
			fill: 'none', stroke: 'currentColor', strokeWidth: 2,
			strokeLinecap: 'round', strokeLinejoin: 'round',
		},
			el( 'circle',  { cx: 18, cy: 5,  r: 3 } ),
			el( 'circle',  { cx: 6,  cy: 12, r: 3 } ),
			el( 'circle',  { cx: 18, cy: 19, r: 3 } ),
			el( 'line', { x1: 8.59,  y1: 13.51, x2: 15.42, y2: 17.49 } ),
			el( 'line', { x1: 15.41, y1: 6.51,  x2: 8.59,  y2: 10.49 } )
		);

		/* ── HEADING-DERIVATION HELPERS ──────────────────────────────
		   The nearest heading drives both embedTitle (verbatim heading
		   text) and embedId (slugified first segment of the heading).
		   Multiple embed-share blocks under the same heading dedupe
		   via _2, _3 … suffix on the ID; the title stays identical. */

		function stripTagsClient( html ) {
			if ( ! html ) return '';
			var d = document.createElement( 'div' );
			d.innerHTML = String( html );
			return ( d.textContent || d.innerText || '' );
		}

		/* "Memory vs warmth: one dot per college" → "Memory_vs_warmth"
		   Splits on the first :.?!— so the ID stays short and readable. */
		function slugifyHeading( text ) {
			text = stripTagsClient( text ).trim();
			if ( ! text ) return '';
			var seg   = text.split( /[:.?!—–\-]/ )[ 0 ].trim();
			if ( ! seg ) seg = text;
			var words = seg.split( /\s+/ ).slice( 0, 5 );
			var slug  = words.join( '_' ).replace( /[^\w]/g, '' );
			return slug;
		}

		function uniqueEmbedId( baseId, existingIds ) {
			if ( ! baseId ) return '';
			if ( existingIds.indexOf( baseId ) === -1 ) return baseId;
			var n = 2;
			while ( existingIds.indexOf( baseId + '_' + n ) !== -1 ) n++;
			return baseId + '_' + n;
		}

		var HEADING_BLOCKS = [ 'core/heading', 'tm/breadcrumb' ];

		wp.blocks.registerBlockType( 'tm/embed-share', {

			apiVersion:  3,
			title:       'TM Embed Share',
			icon:        'share',
			category:    'design',
			description: 'Wraps content with data-embed-id / data-embed-title so the theme auto-adds a Share button. ID and Title auto-fill from the nearest heading.',

			supports: { className: false },

			attributes: {
				embedId:     { type: 'string', default: '' },
				embedTitle:  { type: 'string', default: '' },
				embedWidth:  { type: 'string', default: '700' },
				embedHeight: { type: 'string', default: '450' },
				embedAlign:  { type: 'string', default: 'left' },
			},

			edit: function ( props ) {
				var attrs      = props.attributes;
				var clientId   = props.clientId;
				var hasId      = !! ( attrs.embedId    && attrs.embedId.trim()    );
				var hasTitle   = !! ( attrs.embedTitle && attrs.embedTitle.trim() );
				var blockProps = wp.blockEditor.useBlockProps( {
					className: 'tm-embed-share-editor' + ( hasId ? '' : ' tm-embed-share-needs-id' ),
				} );

				/* Pull two pieces of editor state in one selector:
				    1. nearestHeading — text of the nearest heading
				       (inside this block first, then preceding in flat order)
				    2. existingIds    — embedId of all OTHER tm/embed-share
				       blocks, in document order, for collision dedup. */
				var ctx = useSelect( function ( select ) {
					var ed = select( 'core/block-editor' );
					var heading = '';

					/* 1a — headings inside this block's descendants */
					var descIds = ed.getClientIdsOfDescendants( [ clientId ] ) || [];
					for ( var i = 0; i < descIds.length; i++ ) {
						var b = ed.getBlock( descIds[ i ] );
						if ( b && HEADING_BLOCKS.indexOf( b.name ) !== -1 ) {
							var c = b.attributes && ( b.attributes.content || b.attributes.currentPage );
							if ( c ) { heading = c; break; }
						}
					}

					/* 1b — walk backwards in flat doc order until a heading */
					var orderAll = ed.getClientIdsWithDescendants();
					var myIdx    = orderAll.indexOf( clientId );
					if ( ! heading && myIdx !== -1 ) {
						for ( var j = myIdx - 1; j >= 0; j-- ) {
							var bb = ed.getBlock( orderAll[ j ] );
							if ( bb && HEADING_BLOCKS.indexOf( bb.name ) !== -1 ) {
								var cc = bb.attributes && ( bb.attributes.content || bb.attributes.currentPage );
								if ( cc ) { heading = cc; break; }
							}
						}
					}

					/* 2 — collect embedIds of all OTHER embed-share blocks */
					var existing = [];
					for ( var k = 0; k < orderAll.length; k++ ) {
						if ( orderAll[ k ] === clientId ) continue;
						var blk = ed.getBlock( orderAll[ k ] );
						if ( blk && blk.name === 'tm/embed-share' && blk.attributes && blk.attributes.embedId ) {
							existing.push( blk.attributes.embedId );
						}
					}

					return { heading: heading, existingIds: existing };
				}, [ clientId ] );

				var nearestHeading   = ctx.heading;
				var nearestHeadingTx = stripTagsClient( nearestHeading ).trim();
				var existingIds      = ctx.existingIds;

				function applyHeading() {
					if ( ! nearestHeadingTx ) return;
					var baseId = slugifyHeading( nearestHeadingTx );
					if ( ! baseId ) return;
					var finalId = uniqueEmbedId( baseId, existingIds );
					props.setAttributes( {
						embedId:    finalId,
						embedTitle: nearestHeadingTx,
					} );
				}

				/* Auto-fill on first insert.
				   Prefer the nearest heading; if none exists yet, fall back to
				   a random short ID so the wrapper never saves with an empty
				   data-embed-id="" (which would poison the [data-embed-id]
				   selector in thrivemattic-embed.js). */
				wp.element.useEffect( function () {
					if ( attrs.embedId ) return;
					if ( nearestHeadingTx ) {
						applyHeading();
						return;
					}
					var rand = Math.random().toString( 36 ).slice( 2, 8 ) +
					           Date.now().toString( 36 ).slice( -4 );
					props.setAttributes( { embedId: 'embed-' + rand } );
				}, [] );

				/* Preview of what auto-fill would produce right now */
				var previewBase  = slugifyHeading( nearestHeadingTx );
				var previewId    = previewBase ? uniqueEmbedId( previewBase, existingIds ) : '';

				return el( Fragment, null,

					el( InspectorControls, null,
						el( PanelBody, { title: 'Auto-Fill from Heading', initialOpen: true },
							nearestHeadingTx
								? el( 'div', null,
									el( 'p', { style: { fontSize: '12px', color: '#444', margin: '0 0 6px' } },
										el( 'strong', null, 'Nearest heading: ' ),
										'"' + nearestHeadingTx + '"'
									),
									el( 'p', { style: { fontSize: '11px', color: '#666', margin: '0 0 4px' } },
										el( 'strong', null, 'Will set ID → ' ),
										el( 'code', null, previewId || '(none)' )
									),
									el( 'p', { style: { fontSize: '11px', color: '#666', margin: '0 0 10px' } },
										el( 'strong', null, 'Will set Title → ' ),
										el( 'code', null, nearestHeadingTx )
									),
									el( Button, {
										variant:  'secondary',
										onClick:  applyHeading,
										disabled: ! previewId,
									}, 'Sync from Nearest Heading' )
								)
								: el( 'p', { style: { fontSize: '12px', color: '#999', margin: 0 } },
									'No heading found nearby. Add a Heading block above this section, or set the Embed ID/Title manually below.'
								)
						),
						el( PanelBody, { title: 'Embed Settings', initialOpen: false },
							el( TextControl, {
								label:                   'Embed ID',
								value:                   attrs.embedId,
								help:                    'Unique ID for this element. Auto-filled from heading; edit only if you need a custom slug.',
								onChange:                function ( v ) { props.setAttributes( { embedId: v } ); },
								__nextHasNoMarginBottom: true,
							} ),
							el( 'div', { style: { marginTop: '12px' } },
								el( TextControl, {
									label:                   'Embed Title',
									value:                   attrs.embedTitle,
									help:                    'Title shown in the share modal header and iframe tab.',
									onChange:                function ( v ) { props.setAttributes( { embedTitle: v } ); },
									__nextHasNoMarginBottom: true,
								} )
							)
						),
						el( PanelBody, { title: 'Embed Dimensions', initialOpen: false },
							el( TextControl, {
								label:                   'Iframe Width (px)',
								value:                   attrs.embedWidth,
								help:                    'Width of the embed iframe shown in the embed code.',
								onChange:                function ( v ) { props.setAttributes( { embedWidth: v } ); },
								__nextHasNoMarginBottom: true,
							} ),
							el( 'div', { style: { marginTop: '12px' } },
								el( TextControl, {
									label:                   'Iframe Height (px)',
									value:                   attrs.embedHeight,
									help:                    'Height of the embed iframe shown in the embed code.',
									onChange:                function ( v ) { props.setAttributes( { embedHeight: v } ); },
									__nextHasNoMarginBottom: true,
								} )
							),
							el( 'div', { style: { marginTop: '12px' } },
								el( SelectControl, {
									label:                   'Share Button Alignment',
									value:                   attrs.embedAlign,
									options: [
										{ label: 'Left',   value: 'left'   },
										{ label: 'Center', value: 'center' },
										{ label: 'Right',  value: 'right'  },
									],
									onChange:                function ( v ) { props.setAttributes( { embedAlign: v } ); },
									__nextHasNoMarginBottom: true,
								} )
							)
						)
					),

					el( 'div', blockProps,
						el( 'div', { className: 'tm-embed-share-meta' },
							el( 'span', { className: 'tm-embed-share-icon' }, SHARE_SVG ),
							hasId
								? el( 'span', { className: 'tm-embed-share-id' },
									'data-embed-id="' + attrs.embedId + '"'
								  )
								: el( 'span', { className: 'tm-embed-share-id tm-embed-share-empty' },
									'⚠ Set Embed ID in sidebar'
								  ),
							hasTitle && el( 'span', { className: 'tm-embed-share-title' }, attrs.embedTitle ),
							el( 'span', { className: 'tm-embed-share-badge' }, 'Shareable' )
						),
						el( InnerBlocks )
					)

				);
			},

			save: function ( props ) {
				var attrs     = props.attributes;
				var embedId   = ( attrs.embedId    || '' ).trim();
				var embedTtl  = ( attrs.embedTitle || '' ).trim();
				var saveAttrs = {};

				/* Only write data-embed-* attributes when we actually have an ID.
				   Otherwise thrivemattic-embed.js's [data-embed-id] selector would
				   match an empty-valued wrapper and add a broken Share button
				   pointing to ?tm_embed= (no value). */
				if ( embedId ) {
					saveAttrs[ 'data-embed-id' ]    = embedId;
					saveAttrs[ 'data-embed-title' ] = embedTtl;

					if ( attrs.embedWidth  && attrs.embedWidth  !== '700'  ) saveAttrs[ 'data-embed-width' ]  = attrs.embedWidth;
					if ( attrs.embedHeight && attrs.embedHeight !== '450'  ) saveAttrs[ 'data-embed-height' ] = attrs.embedHeight;
					if ( attrs.embedAlign  && attrs.embedAlign  !== 'left' ) saveAttrs[ 'data-embed-align' ]  = attrs.embedAlign;
				}

				var blockProps = wp.blockEditor.useBlockProps.save( saveAttrs );
				return el( 'div', blockProps, el( InnerBlocks.Content ) );
			},

			deprecated: [],

		} );

		console.log( '[TM Gutenberg Addon] tm/embed-share block registered ✓' );

	} )();


	/* ══════════════════════════════════════════════════════════════
	   C. BLOCK STYLE REGISTRATION
	   wp.blocks.registerBlockStyle requires blocks to already exist,
	   so this MUST run inside domReady.
	   ══════════════════════════════════════════════════════════════ */

	wp.domReady( function () {

		console.log( '[TM Gutenberg Addon] wp.domReady fired ✓' );

		var reg = wp.blocks.registerBlockStyle;

		/* core/group — section-level styles */
		[
			{ name: 'dark-section',  label: 'Dark Section'  },
			{ name: 'cream-section', label: 'Cream Section' },
			{ name: 'card-layout',   label: 'Card Layout'   },
			{ name: 'cta-section',   label: 'CTA Section'   },
			{ name: 'highlight-box', label: 'Highlight Box' },
		].forEach( function ( s ) { reg( 'core/group', s ); } );

		/* core/columns — layout presets */
		[
			{ name: 'feature-grid', label: 'Feature Grid' },
			{ name: 'steps-row',    label: 'Steps Row'    },
			{ name: 'stats-row',    label: 'Stats Row'    },
		].forEach( function ( s ) { reg( 'core/columns', s ); } );

		/* core/cover — hero variants */
		reg( 'core/cover', { name: 'hero-dark',  label: 'Hero Dark'  } );
		reg( 'core/cover', { name: 'hero-cream', label: 'Hero Cream' } );

		/* core/button — design system variants */
		[
			{ name: 'tm-primary',       label: 'Primary (Olive)'      },
			{ name: 'tm-outline-light', label: 'Outline Light'        },
			{ name: 'tm-outline',       label: 'Outline Dark'         },
			{ name: 'tm-secondary',     label: 'Secondary (Charcoal)' },
			{ name: 'tm-ghost',         label: 'Ghost (Olive Border)' },
		].forEach( function ( s ) { reg( 'core/button', s ); } );

		/* core/paragraph — typographic roles */
		[
			{ name: 'section-label', label: 'Section Label' },
			{ name: 'lead-text',     label: 'Lead Text'     },
			{ name: 'stat-number',   label: 'Stat Number'   },
			{ name: 'stat-label',    label: 'Stat Label'    },
		].forEach( function ( s ) { reg( 'core/paragraph', s ); } );

		/* core/heading — heading roles */
		reg( 'core/heading', { name: 'section-title', label: 'Section Title' } );
		reg( 'core/heading', { name: 'hero-title',    label: 'Hero Title'    } );

		console.log( '[TM Gutenberg Addon] Block styles registered ✓' );


		/* ══════════════════════════════════════════════════════════
		   D. EDITOR BODY CLASS INJECTION

		   SCOPE: All Gutenberg block editor pages.

		   Gutenberg runs in two modes:
		     • IFRAME mode    — canvas is inside iframe[name="editor-canvas"]
		     • NON-IFRAME mode — canvas is a div in the admin document
		       (forced when any apiVersion < 3 block is present, e.g. Divi)

		   In both modes, two things are applied to the editor document:
		     1. body  → add  tm-blocks-page  page-id-{N}
		     2. .editor-styles-wrapper → add  tm-blocks-page

		   supports.php also sets bodyClassName via PHP (iframe mode) so the
		   class is present from frame 0. This JS loop is a fallback and
		   handles non-iframe mode where bodyClassName has no effect.

		   supports.php has already transformed all tm-blocks.css selectors:
		     body.tm-blocks-page main#main .CLASS
		       →  body.tm-blocks-page .editor-styles-wrapper .CLASS
		   So once body has tm-blocks-page and .editor-styles-wrapper exists
		   inside it, all CSS rules match without any DOM manipulation.

		   A retry loop (max 10 s) handles the case where .editor-styles-wrapper
		   is not yet in the DOM when wp.domReady fires (non-iframe mode).
		   ══════════════════════════════════════════════════════════ */

		function patchEditorDoc( doc, body, postId ) {
			/* 1. Body classes — activates body.tm-blocks-page selectors */
			body.classList.add( 'tm-blocks-page' );
			if ( postId ) body.classList.add( 'page-id-' + postId );

			/* 2. .editor-styles-wrapper class — CSS in supports.php was
			      transformed so selectors read:
			        body.tm-blocks-page .editor-styles-wrapper .CLASS
			      That requires .editor-styles-wrapper to be inside body.
			      It always is — this class addition is just extra safety
			      for any .editor-styles-wrapper.tm-blocks-page selectors. */
			var esw = doc.querySelector( '.editor-styles-wrapper' );
			if ( esw ) esw.classList.add( 'tm-blocks-page' );
		}

		/* Retry loop — polls every 250 ms until the editor canvas exists */
		( function () {
			var tryCount = 0;
			var maxTries = 40; /* 40 × 250 ms = 10 s */

			function attempt() {
				var postId = 0;
				try { postId = wp.data.select( 'core/editor' ).getCurrentPostId() || 0; } catch ( e ) {}

				/* ── detect editor mode ── */
				var iframe = document.querySelector( 'iframe[name="editor-canvas"]' );

				if ( iframe ) {
					/* IFRAME mode */
					try {
						var iDoc = iframe.contentDocument || iframe.contentWindow.document;
						var iBody = iDoc && iDoc.body;
						var iEsw  = iDoc && iDoc.querySelector( '.editor-styles-wrapper' );
						if ( iBody && iEsw ) {
							patchEditorDoc( iDoc, iBody, postId );
							console.log( '[TM Gutenberg Addon] iframe mode ✓ page-id=' + postId, iBody.className );
							return; /* success */
						}
					} catch ( e ) {
						console.warn( '[TM Gutenberg Addon] iframe access error:', e.message );
						return;
					}
				} else {
					/* NON-IFRAME mode */
					var esw = document.querySelector( '.editor-styles-wrapper' );
					if ( esw ) {
						patchEditorDoc( document, document.body, postId );
						console.log( '[TM Gutenberg Addon] non-iframe mode ✓ page-id=' + postId, document.body.className );
						return; /* success */
					}
				}

				/* canvas not ready — retry */
				tryCount++;
				if ( tryCount < maxTries ) {
					setTimeout( attempt, 250 );
				} else {
					console.warn( '[TM Gutenberg Addon] Editor canvas not found after 10 s.' );
				}
			}

			setTimeout( attempt, 300 ); /* initial delay — let Gutenberg bootstrap */
		} )();


		/* ══════════════════════════════════════════════════════════
		   E. DEBUG: Style audit in the iframe
		   Open DevTools → Console to see output after ~3s.
		   ══════════════════════════════════════════════════════════ */

		setTimeout( function () {
			var frame = document.querySelector( 'iframe[name="editor-canvas"]' );
			if ( ! frame ) {
				console.log( '[TM Gutenberg Addon] No iframe canvas found (non-iframe editor mode).' );
				return;
			}
			try {
				var doc    = frame.contentDocument || frame.contentWindow.document;
				var styles = doc.querySelectorAll( 'style, link[rel="stylesheet"]' );
				var body   = doc.body;

				console.group( '[TM Gutenberg Addon] Style audit' );
				console.log( 'iframe body classes:', body ? body.className : 'N/A' );
				console.log( 'Style/link count in iframe:', styles.length );
				var hasTm = Array.from( styles ).some( function ( el ) {
					return el.textContent && el.textContent.includes( '--charcoal' );
				} );
				console.log( 'TM design tokens present?', hasTm ? '✅ YES' : '❌ NO' );
				var hasAlign = Array.from( styles ).some( function ( el ) {
					return el.textContent && el.textContent.includes( 'has-text-align' );
				} );
				console.log( 'Text-align CSS present?', hasAlign ? '✅ YES' : '❌ NO' );
				console.groupEnd();
			} catch ( e ) {
				console.warn( '[TM Gutenberg Addon] Audit error:', e.message );
			}
		}, 3000 );

	} ); /* end wp.domReady */

} )();
