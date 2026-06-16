<?php
/**
 * PHP-side block type registration for custom tm/* blocks.
 *
 * The edit and save callbacks live in editor.js (loaded via enqueue.php).
 * PHP registers the block so WordPress knows the attribute schema,
 * can validate block HTML during save, and exposes the block to
 * server-side APIs (REST, get_block_types(), etc.).
 *
 * register_block_type() is called on `init` so the block registry
 * is populated before any REST or admin requests consume it.
 */

add_action( 'init', function () {

	if ( ! function_exists( 'register_block_type' ) ) {
		return;
	}

	/* ── tm/hero-badge ───────────────────────────────────────── */
	register_block_type( 'tm/hero-badge', [
		'api_version' => 3,
		'supports'    => [ 'className' => false ],
		'attributes' => [
			'text' => [
				'type'    => 'string',
				'default' => 'Delivered in 48h · You Own Everything',
			],
			'textAlign' => [
				'type'    => 'string',
				'default' => 'center',
			],
		],
	] );

	/* ── tm/challenge-item ───────────────────────────────────── */
	register_block_type( 'tm/challenge-item', [
		'api_version' => 3,
		'supports'    => [ 'className' => false ],
		'attributes'  => [
			'icon' => [
				'type'    => 'string',
				'default' => 'trending-up',
			],
			'title' => [
				'type'     => 'string',
				'source'   => 'html',
				'selector' => '.tm-cs-card-title',
				'default'  => '',
			],
			'description' => [
				'type'     => 'string',
				'source'   => 'html',
				'selector' => '.tm-cs-card-desc',
				'default'  => '',
			],
		],
	] );

	/* ── tm/breadcrumb ───────────────────────────────────────── */
	register_block_type( 'tm/breadcrumb', [
		'api_version' => 3,
		'supports'    => [ 'className' => false ],
		'attributes'  => [
			'homeLabel'   => [ 'type' => 'string', 'default' => 'Home' ],
			'homeUrl'     => [ 'type' => 'string', 'default' => '/' ],
			'currentPage' => [ 'type' => 'string', 'default' => 'Page' ],
		],
	] );

	/* ── tm/seo-structured-data ─────────────────────────────── */
	register_block_type( 'tm/seo-structured-data', [
		'api_version'     => 3,
		'supports'        => [ 'className' => false ],
		'attributes'      => [
			'schemaType'  => [ 'type' => 'string', 'default' => 'breadcrumb' ],
			'jsonContent' => [ 'type' => 'string', 'default' => '' ],
			'schemaJson'  => [ 'type' => 'string', 'default' => '' ], /* Legacy fallback */
		],
		'render_callback' => function( $attrs ) {
			/* Prefer jsonContent; fall back to legacy schemaJson */
			$json = ! empty( $attrs['jsonContent'] ) ? $attrs['jsonContent']
			      : ( ! empty( $attrs['schemaJson'] ) ? $attrs['schemaJson'] : '' );
			if ( empty( $json ) ) {
				return '';
			}
			return '<script type="application/ld+json">' . $json . '</script>';
		},
	] );

	/* ── tm/filter-bar ──────────────────────────────────────── */
	register_block_type( 'tm/filter-bar', [
		'api_version' => 3,
		'supports'    => [ 'className' => false ],
		'attributes'  => [
			'filters' => [
				'type'    => 'array',
				'default' => [
					[ 'label' => 'All',         'value' => 'all'         ],
					[ 'label' => 'Performance', 'value' => 'performance' ],
					[ 'label' => 'AI',          'value' => 'ai'          ],
					[ 'label' => 'Search',      'value' => 'search'      ],
					[ 'label' => 'Admissions',  'value' => 'admissions'  ],
					[ 'label' => 'Reputation',  'value' => 'reputation'  ],
				],
			],
			'defaultActive' => [ 'type' => 'string', 'default' => 'all' ],
		],
	] );

	/* ── tm/glossary-term ───────────────────────────────────── */
	register_block_type( 'tm/glossary-term', [
		'api_version' => 3,
		'supports'    => [ 'className' => false ],
		'attributes'  => [
			'termId'    => [ 'type' => 'string', 'default' => '' ],
			'industry'  => [ 'type' => 'string', 'default' => 'all' ],
			'category'  => [ 'type' => 'string', 'default' => '' ],
			'termStyle' => [ 'type' => 'string', 'default' => 'anchor' ],
		],
	] );

	/* ── tm/content-html ────────────────────────────────────── */
	register_block_type( 'tm/content-html', [
		'api_version'     => 3,
		'supports'        => [ 'className' => false ],
		'attributes'      => [
			'content' => [ 'type' => 'string', 'default' => '' ],
		],
		/* Dynamic block: render_callback outputs the raw HTML unchanged.
		   save()=null in editor.js — no block validation, no wrapper element. */
		'render_callback' => function ( $attrs ) {
			return isset( $attrs['content'] ) ? $attrs['content'] : '';
		},
	] );

	/* ── tm/chart ───────────────────────────────────────────── */
	register_block_type( 'tm/chart', [
		'api_version'     => 3,
		'supports'        => [ 'className' => false ],
		'attributes'      => [
			'chartId'     => [ 'type' => 'string',  'default' => '' ],
			'chartHeight' => [ 'type' => 'number',  'default' => 220 ],
			'ariaLabel'   => [ 'type' => 'string',  'default' => '' ],
			'chartConfig' => [ 'type' => 'string',  'default' => '' ],
		],
		'render_callback' => function ( $attrs ) {

			$id     = isset( $attrs['chartId'] )     ? trim( $attrs['chartId'] )     : '';
			$height = isset( $attrs['chartHeight'] ) ? intval( $attrs['chartHeight'] ) : 220;
			$aria   = isset( $attrs['ariaLabel'] )   ? trim( $attrs['ariaLabel'] )   : '';
			$cfg    = isset( $attrs['chartConfig'] ) ? trim( $attrs['chartConfig'] ) : '';

			/* Both canvas ID and config are required */
			if ( empty( $id ) || empty( $cfg ) ) {
				return '<p style="border:2px dashed #c00;padding:12px;color:#c00;font-size:13px">'
				     . '[TM Chart block: set Canvas ID and Config JSON in the block sidebar]'
				     . '</p>';
			}

			/* Validate JSON */
			json_decode( $cfg );
			if ( json_last_error() !== JSON_ERROR_NONE ) {
				return '<p style="border:2px dashed #c00;padding:12px;color:#c00;font-size:13px">'
				     . '[TM Chart block: Chart.js Config JSON is not valid — check for trailing commas or JS expressions]'
				     . '</p>';
			}

			/* Enqueue Chart.js from CDN in footer — idempotent across multiple blocks */
			wp_enqueue_script(
				'tm-chartjs',
				'https://cdn.jsdelivr.net/npm/chart.js@4/dist/chart.umd.min.js',
				[],
				null,
				true
			);

			/* Datalabels plugin (opt-in per chart via cfg.options.plugins.datalabels) */
			wp_enqueue_script(
				'tm-chartjs-datalabels',
				'https://cdn.jsdelivr.net/npm/chartjs-plugin-datalabels@2/dist/chartjs-plugin-datalabels.min.js',
				[ 'tm-chartjs' ],
				null,
				true
			);
			wp_add_inline_script(
				'tm-chartjs-datalabels',
				'if(typeof Chart!=="undefined"&&typeof ChartDataLabels!=="undefined"){Chart.register(ChartDataLabels);Chart.defaults.set("plugins.datalabels",{display:false});}',
				'after'
			);

			/* Escape </script> inside cfg to prevent early tag close */
			$cfg_safe = str_replace( '</', '<\/', $cfg );

			/* Per-chart init script — appended after Chart.js in footer */
			wp_add_inline_script( 'tm-chartjs', sprintf(
				'(function(){' .
					'var REDUCED=window.matchMedia&&window.matchMedia("(prefers-reduced-motion:reduce)").matches;' .
					'var cfg=%s;' .
					'if(REDUCED&&cfg.options){cfg.options.animation=false;}' .
					'try{var dl=cfg&&cfg.options&&cfg.options.plugins&&cfg.options.plugins.datalabels;if(dl&&dl.__suffix){var s=dl.__suffix;var hz=dl.__hide_zero!==false;dl.formatter=function(v){return (hz&&(v===0||v==="0"))?"":v+s;};delete dl.__suffix;delete dl.__hide_zero;}}catch(e){}' .
					'function init(){' .
						'var el=document.getElementById(%s);' .
						'if(!el||typeof Chart==="undefined")return;' .
						'if(!REDUCED&&"IntersectionObserver"in window){' .
							'var io=new IntersectionObserver(function(entries){' .
								'entries.forEach(function(en){if(en.isIntersecting){new Chart(el,cfg);io.unobserve(el);}});' .
							'},{threshold:0.25});' .
							'io.observe(el);' .
						'}else{new Chart(el,cfg);}' .
					'}' .
					'if(document.readyState==="loading"){document.addEventListener("DOMContentLoaded",init);}else{init();}' .
				'})();',
				$cfg_safe,
				wp_json_encode( $id )
			), 'after' );

			/* Wrap canvas in a positioned div with explicit height.
			   Chart.js responsive mode reads the PARENT container height.
			   Without this wrapper, responsive:true + maintainAspectRatio:false
			   causes an infinite grow loop (canvas height → parent height → canvas).
			   The wrapper fixes the height so Chart.js has a stable reference. */
			$aria_attr = $aria ? ' aria-label="' . esc_attr( $aria ) . '"' : '';
			return sprintf(
				'<div class="tm-chart-wrap" style="position:relative;width:100%%;height:%dpx">'
				. '<canvas id="%s" role="img"%s></canvas>'
				. '</div>',
				$height,
				esc_attr( $id ),
				$aria_attr
			);
		},
	] );

	/* ── tm/embed-share ─────────────────────────────────────── */
	register_block_type( 'tm/embed-share', [
		'api_version' => 3,
		'supports'    => [ 'className' => false ],
		'attributes'  => [
			'embedId'     => [ 'type' => 'string', 'default' => '' ],
			'embedTitle'  => [ 'type' => 'string', 'default' => '' ],
			'embedWidth'  => [ 'type' => 'string', 'default' => '700' ],
			'embedHeight' => [ 'type' => 'string', 'default' => '450' ],
			'embedAlign'  => [ 'type' => 'string', 'default' => 'left' ],
		],
	] );

	/* ── tm/accent-line ─────────────────────────────────────── */
	register_block_type( 'tm/accent-line', [
		'api_version' => 3,
		'supports'    => [ 'className' => false ],
		'attributes'  => [
			'width'            => [ 'type' => 'number', 'default' => 48 ],
			'widthUnit'        => [ 'type' => 'string', 'default' => 'px' ],
			'height'           => [ 'type' => 'number', 'default' => 4 ],
			'align'            => [ 'type' => 'string', 'default' => 'center' ],
			'background'       => [ 'type' => 'string', 'default' => 'linear-gradient(90deg,var(--olive),var(--olive-bright))' ],
			'customBackground' => [ 'type' => 'string', 'default' => '' ],
			'borderRadius'     => [ 'type' => 'number', 'default' => 2 ],
			'marginTop'        => [ 'type' => 'number', 'default' => 0 ],
			'marginRight'      => [ 'type' => 'number', 'default' => 0 ],
			'marginBottom'     => [ 'type' => 'number', 'default' => 0 ],
			'marginLeft'       => [ 'type' => 'number', 'default' => 0 ],
			'orientation'      => [ 'type' => 'string', 'default' => 'horizontal' ],
		],
	] );

} );
