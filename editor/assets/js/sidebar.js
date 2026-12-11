( function ( wp ) {
	'use strict';

	const { registerPlugin } = wp.plugins;
	const { PluginDocumentSettingPanel } = wp.editPost || wp.editor;
	const { createElement: el } = wp.element;
	const { SelectControl, TextareaControl } = wp.components;
	const { useSelect, useDispatch } = wp.data;
	const { __ } = wp.i18n;

	if ( ! PluginDocumentSettingPanel ) {
		return;
	}

	function computeReadability( html ) {
		const div = document.createElement( 'div' );
		div.innerHTML = html || '';
		const text = ( div.textContent || div.innerText || '' ).trim();
		const words = text ? text.split( /\s+/ ).filter( Boolean ) : [];
		const sentences = text ? text.split( /[.!?]+/ ).filter( ( s ) => s.trim().length > 0 ) : [];
		const wordCount = words.length;
		const sentenceCount = Math.max( 1, sentences.length );
		const avgSentenceLen = wordCount > 0 ? ( wordCount / sentenceCount ).toFixed( 1 ) : '0.0';

		let syllables = 0;
		words.forEach( ( w ) => {
			let clean = w.toLowerCase().replace( /[^a-z]/g, '' );
			if ( clean.length <= 3 ) {
				syllables += clean.length > 0 ? 1 : 0;
				return;
			}
			clean = clean.replace( /(?:[^laeiouy]es|ed|[^laeiouy]e)$/, '' ).replace( /^y/, '' );
			const m = clean.match( /[aeiouy]{1,2}/g );
			syllables += m ? Math.max( 1, m.length ) : 1;
		} );

		const rawFlesch =
			wordCount > 0 ? 206.835 - 1.015 * ( wordCount / sentenceCount ) - 84.6 * ( syllables / wordCount ) : 100;
		const flesch = Math.max( 0, Math.min( 100, rawFlesch ) ).toFixed( 1 );

		const imgs = div.querySelectorAll( 'img' );
		let missingAlt = 0;
		imgs.forEach( ( img ) => {
			if ( ! img.getAttribute( 'alt' ) || ! img.getAttribute( 'alt' ).trim() ) {
				missingAlt++;
			}
		} );

		return { wordCount, avgSentenceLen, flesch, missingAlt };
	}

	function CreatorSuiteSidebarPanel() {
		const { content, meta } = useSelect( ( select ) => {
			const editor = select( 'core/editor' );
			return {
				content: editor.getEditedPostContent(),
				meta: editor.getEditedPostAttribute( 'meta' ) || {},
			};
		}, [] );

		const { editPost } = useDispatch( 'core/editor' );
		const stats = computeReadability( content );
		const campaigns = ( window.tbcsEditorData && window.tbcsEditorData.campaigns ) || [];

		const campaignOptions = [ { label: __( '— None —', 'travel-blogger-creator-suite' ), value: '0' } ].concat(
			campaigns.map( ( c ) => ( { label: c.title, value: String( c.id ) } ) )
		);

		return el(
			PluginDocumentSettingPanel,
			{
				name: 'tbcs-creator-suite-panel',
				title: __( 'Creator Suite: Readability & Sponsor', 'travel-blogger-creator-suite' ),
				icon: 'airplane',
			},
			el(
				'div',
				{ style: { marginBottom: '12px', padding: '10px', background: '#f6f7f7', borderRadius: '4px' } },
				el( 'strong', null, __( 'Live Readability Score: ', 'travel-blogger-creator-suite' ) + stats.flesch + ' / 100' ),
				el(
					'div',
					{ style: { fontSize: '12px', marginTop: '4px' } },
					__( 'Words: ', 'travel-blogger-creator-suite' ) +
						stats.wordCount +
						' • ' +
						__( 'Avg Sentence: ', 'travel-blogger-creator-suite' ) +
						stats.avgSentenceLen +
						' words'
				),
				stats.missingAlt > 0 &&
					el(
						'div',
						{ style: { fontSize: '12px', color: '#8a2424', marginTop: '4px' } },
						stats.missingAlt + __( ' image(s) missing alt text', 'travel-blogger-creator-suite' )
					)
			),
			el( SelectControl, {
				label: __( 'Linked Sponsor / Press Trip', 'travel-blogger-creator-suite' ),
				value: String( meta._tbcs_campaign_id || 0 ),
				options: campaignOptions,
				onChange: ( val ) =>
					editPost( { meta: Object.assign( {}, meta, { _tbcs_campaign_id: parseInt( val, 10 ) || 0 } ) } ),
			} ),
			el( TextareaControl, {
				label: __( 'Custom Post Disclosure Override', 'travel-blogger-creator-suite' ),
				help: __( 'Optional override replacing the default disclosure banner on this post.', 'travel-blogger-creator-suite' ),
				value: meta._tbcs_custom_disclosure || '',
				onChange: ( val ) =>
					editPost( { meta: Object.assign( {}, meta, { _tbcs_custom_disclosure: val } ) } ),
			} )
		);
	}

	registerPlugin( 'tbcs-creator-suite', {
		render: CreatorSuiteSidebarPanel,
	} );
} )( window.wp );
