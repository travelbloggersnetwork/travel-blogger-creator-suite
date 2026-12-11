( function ( wp ) {
	'use strict';

	const { createElement: el, useState, useEffect } = wp.element;
	const {
		TabPanel,
		Button,
		TextControl,
		TextareaControl,
		SelectControl,
		ToggleControl,
		Notice,
		Spinner,
	} = wp.components;
	const apiFetch = wp.apiFetch;
	const { __ } = wp.i18n;

	function AffiliatesTab( { settings } ) {
		const [ links, setLinks ] = useState( [] );
		const [ loading, setLoading ] = useState( true );
		const [ notice, setNotice ] = useState( null );
		const [ slug, setSlug ] = useState( '' );
		const [ destinationUrl, setDestinationUrl ] = useState( '' );
		const [ partnerName, setPartnerName ] = useState( '' );
		const [ category, setCategory ] = useState( 'accommodation' );

		const prefix = ( settings && settings.redirect_prefix ) || 'go';
		const homeUrl = ( window.tbcsData && window.tbcsData.homeUrl ) || '/';

		useEffect( () => {
			apiFetch( { path: '/tbcs/v1/links' } )
				.then( ( data ) => {
					setLinks( Array.isArray( data ) ? data : [] );
					setLoading( false );
				} )
				.catch( () => setLoading( false ) );
		}, [] );

		const handleCreate = ( e ) => {
			e.preventDefault();
			setNotice( null );
			apiFetch( {
				path: '/tbcs/v1/links',
				method: 'POST',
				data: {
					slug,
					destination_url: destinationUrl,
					partner_name: partnerName,
					category,
				},
			} )
				.then( ( updated ) => {
					setLinks( updated );
					setSlug( '' );
					setDestinationUrl( '' );
					setPartnerName( '' );
					setNotice( { status: 'success', text: __( 'Affiliate link saved.', 'travel-blogger-creator-suite' ) } );
				} )
				.catch( ( err ) => {
					setNotice( { status: 'error', text: err.message || __( 'Error saving link.', 'travel-blogger-creator-suite' ) } );
				} );
		};

		const handleDelete = ( id ) => {
			apiFetch( { path: '/tbcs/v1/links/' + id, method: 'DELETE' } ).then( ( updated ) => setLinks( updated ) );
		};

		const totalClicks = links.reduce( ( sum, item ) => sum + parseInt( item.click_count || 0, 10 ), 0 );

		return el(
			'div',
			null,
			el(
				'div',
				{ className: 'tbcs-stats-grid' },
				el(
					'div',
					{ className: 'tbcs-stat-card' },
					el( 'div', { className: 'tbcs-stat-label' }, __( 'Cloaked Links', 'travel-blogger-creator-suite' ) ),
					el( 'div', { className: 'tbcs-stat-value' }, String( links.length ) )
				),
				el(
					'div',
					{ className: 'tbcs-stat-card' },
					el( 'div', { className: 'tbcs-stat-label' }, __( 'Total Tracked Clicks', 'travel-blogger-creator-suite' ) ),
					el( 'div', { className: 'tbcs-stat-value' }, String( totalClicks ) )
				)
			),
			notice && el( Notice, { status: notice.status, onRemove: () => setNotice( null ) }, notice.text ),
			el(
				'div',
				{ className: 'tbcs-card' },
				el( 'h2', null, __( 'Add New Affiliate Link', 'travel-blogger-creator-suite' ) ),
				el(
					'form',
					{ onSubmit: handleCreate, className: 'tbcs-form-grid' },
					el( TextControl, {
						label: __( 'Partner / Brand Name', 'travel-blogger-creator-suite' ),
						placeholder: 'Booking.com',
						value: partnerName,
						onChange: setPartnerName,
					} ),
					el( TextControl, {
						label: __( 'Cloaked Slug', 'travel-blogger-creator-suite' ),
						placeholder: 'booking-paris',
						value: slug,
						onChange: setSlug,
					} ),
					el( TextControl, {
						label: __( 'Destination Affiliate URL', 'travel-blogger-creator-suite' ),
						placeholder: 'https://...',
						value: destinationUrl,
						onChange: setDestinationUrl,
					} ),
					el( SelectControl, {
						label: __( 'Travel Category', 'travel-blogger-creator-suite' ),
						value: category,
						options: [
							{ label: __( 'Accommodation', 'travel-blogger-creator-suite' ), value: 'accommodation' },
							{ label: __( 'Flights & Transport', 'travel-blogger-creator-suite' ), value: 'transport' },
							{ label: __( 'Tours & Activities', 'travel-blogger-creator-suite' ), value: 'tours' },
							{ label: __( 'Travel Insurance', 'travel-blogger-creator-suite' ), value: 'insurance' },
							{ label: __( 'Gear & Tech', 'travel-blogger-creator-suite' ), value: 'gear' },
							{ label: __( 'General', 'travel-blogger-creator-suite' ), value: 'general' },
						],
						onChange: setCategory,
					} ),
					el(
						'div',
						null,
						el( Button, { variant: 'primary', type: 'submit' }, __( 'Create Link', 'travel-blogger-creator-suite' ) )
					)
				)
			),
			el(
				'div',
				{ className: 'tbcs-card' },
				el( 'h2', null, __( 'Managed Affiliate Links', 'travel-blogger-creator-suite' ) ),
				loading
					? el( Spinner )
					: el(
							'table',
							{ className: 'tbcs-table' },
							el(
								'thead',
								null,
								el(
									'tr',
									null,
									el( 'th', null, __( 'Partner', 'travel-blogger-creator-suite' ) ),
									el( 'th', null, __( 'Cloaked URL & Shortcode', 'travel-blogger-creator-suite' ) ),
									el( 'th', null, __( 'Category', 'travel-blogger-creator-suite' ) ),
									el( 'th', null, __( 'Clicks', 'travel-blogger-creator-suite' ) ),
									el( 'th', null, __( 'Actions', 'travel-blogger-creator-suite' ) )
								)
							),
							el(
								'tbody',
								null,
								links.length === 0
									? el(
											'tr',
											null,
											el( 'td', { colSpan: 5 }, __( 'No affiliate links added yet.', 'travel-blogger-creator-suite' ) )
									  )
									: links.map( ( link ) => {
											const fullCloaked = homeUrl + prefix + '/' + link.slug + '/';
											return el(
												'tr',
												{ key: link.id },
												el(
													'td',
													null,
													el( 'strong', null, link.partner_name || link.slug ),
													el( 'div', { style: { fontSize: '12px', color: '#646970', wordBreak: 'break-all' } }, link.destination_url )
												),
												el(
													'td',
													null,
													el( 'code', null, fullCloaked ),
													el( 'div', { style: { marginTop: '4px', fontSize: '12px' } }, '[tbcs_link slug="' + link.slug + '"]')
												),
												el( 'td', null, el( 'span', { className: 'tbcs-badge' }, link.category ) ),
												el( 'td', null, el( 'strong', null, String( link.click_count ) ) ),
												el(
													'td',
													null,
													el(
														Button,
														{
															variant: 'secondary',
															isDestructive: true,
															size: 'small',
															onClick: () => handleDelete( link.id ),
														},
														__( 'Delete', 'travel-blogger-creator-suite' )
													)
												)
											);
									  } )
							)
					  )
			)
		);
	}

	function CRMTab() {
		const [ contacts, setContacts ] = useState( [] );
		const [ campaigns, setCampaigns ] = useState( [] );
		const [ orgName, setOrgName ] = useState( '' );
		const [ contactName, setContactName ] = useState( '' );
		const [ contactEmail, setContactEmail ] = useState( '' );
		const [ contactType, setContactType ] = useState( 'dmo' );

		const [ campTitle, setCampTitle ] = useState( '' );
		const [ campContactId, setCampContactId ] = useState( '0' );
		const [ campType, setCampType ] = useState( 'press_trip' );
		const [ campStatus, setCampStatus ] = useState( 'confirmed' );
		const [ compensation, setCompensation ] = useState( '0' );
		const [ tripStart, setTripStart ] = useState( '' );
		const [ tripEnd, setTripEnd ] = useState( '' );
		const [ linkedPostId, setLinkedPostId ] = useState( '0' );
		const [ disclosureText, setDisclosureText ] = useState( '' );
		const [ newDeliverables, setNewDeliverables ] = useState( {} );

		const posts = ( window.tbcsData && window.tbcsData.posts ) || [];

		useEffect( () => {
			apiFetch( { path: '/tbcs/v1/contacts' } ).then( ( d ) => setContacts( Array.isArray( d ) ? d : [] ) );
			apiFetch( { path: '/tbcs/v1/campaigns' } ).then( ( d ) => setCampaigns( Array.isArray( d ) ? d : [] ) );
		}, [] );

		const addContact = ( e ) => {
			e.preventDefault();
			apiFetch( {
				path: '/tbcs/v1/contacts',
				method: 'POST',
				data: {
					organization: orgName,
					contact_name: contactName,
					contact_email: contactEmail,
					contact_type: contactType,
				},
			} ).then( ( updated ) => {
				setContacts( updated );
				setOrgName( '' );
				setContactName( '' );
				setContactEmail( '' );
			} );
		};

		const addCampaign = ( e ) => {
			e.preventDefault();
			apiFetch( {
				path: '/tbcs/v1/campaigns',
				method: 'POST',
				data: {
					title: campTitle,
					contact_id: parseInt( campContactId, 10 ) || 0,
					campaign_type: campType,
					status: campStatus,
					compensation: parseFloat( compensation ) || 0,
					trip_start: tripStart,
					trip_end: tripEnd,
					linked_post_id: parseInt( linkedPostId, 10 ) || 0,
					disclosure_text: disclosureText,
				},
			} ).then( ( updated ) => {
				setCampaigns( updated );
				setCampTitle( '' );
				setCompensation( '0' );
				setTripStart( '' );
				setTripEnd( '' );
				setDisclosureText( '' );
			} );
		};

		const addDeliverable = ( campaignId ) => {
			const taskTitle = newDeliverables[ campaignId ] || '';
			if ( ! taskTitle.trim() ) {
				return;
			}
			apiFetch( {
				path: '/tbcs/v1/deliverables',
				method: 'POST',
				data: { campaign_id: campaignId, task_title: taskTitle },
			} ).then( ( updated ) => {
				setCampaigns( updated );
				setNewDeliverables( Object.assign( {}, newDeliverables, { [ campaignId ]: '' } ) );
			} );
		};

		const toggleDeliverable = ( deliverable ) => {
			apiFetch( {
				path: '/tbcs/v1/deliverables/' + deliverable.id,
				method: 'POST',
				data: { is_completed: parseInt( deliverable.is_completed, 10 ) === 1 ? 0 : 1 },
			} ).then( ( updated ) => setCampaigns( updated ) );
		};

		const totalPipeline = campaigns.reduce( ( sum, c ) => sum + parseFloat( c.compensation || 0 ), 0 );

		return el(
			'div',
			null,
			el(
				'div',
				{ className: 'tbcs-stats-grid' },
				el(
					'div',
					{ className: 'tbcs-stat-card' },
					el( 'div', { className: 'tbcs-stat-label' }, __( 'Active Campaigns & Trips', 'travel-blogger-creator-suite' ) ),
					el( 'div', { className: 'tbcs-stat-value' }, String( campaigns.length ) )
				),
				el(
					'div',
					{ className: 'tbcs-stat-card' },
					el( 'div', { className: 'tbcs-stat-label' }, __( 'Sponsors & DMOs', 'travel-blogger-creator-suite' ) ),
					el( 'div', { className: 'tbcs-stat-value' }, String( contacts.length ) )
				),
				el(
					'div',
					{ className: 'tbcs-stat-card' },
					el( 'div', { className: 'tbcs-stat-label' }, __( 'Tracked Campaign Value', 'travel-blogger-creator-suite' ) ),
					el( 'div', { className: 'tbcs-stat-value' }, '$' + totalPipeline.toFixed( 2 ) )
				)
			),
			el(
				'div',
				{ className: 'tbcs-card' },
				el( 'h2', null, __( 'New Sponsor Campaign or Press Trip', 'travel-blogger-creator-suite' ) ),
				el(
					'form',
					{ onSubmit: addCampaign, className: 'tbcs-form-grid' },
					el( TextControl, {
						label: __( 'Campaign / Press Trip Title', 'travel-blogger-creator-suite' ),
						placeholder: 'Visit Switzerland Autumn Press Trip',
						value: campTitle,
						onChange: setCampTitle,
					} ),
					el( SelectControl, {
						label: __( 'Sponsor / DMO Contact', 'travel-blogger-creator-suite' ),
						value: campContactId,
						options: [ { label: __( '— Select Contact —', 'travel-blogger-creator-suite' ), value: '0' } ].concat(
							contacts.map( ( c ) => ( { label: c.organization, value: String( c.id ) } ) )
						),
						onChange: setCampContactId,
					} ),
					el( SelectControl, {
						label: __( 'Deal Type', 'travel-blogger-creator-suite' ),
						value: campType,
						options: [
							{ label: __( 'Press Trip / FAM', 'travel-blogger-creator-suite' ), value: 'press_trip' },
							{ label: __( 'Sponsored Blog Post', 'travel-blogger-creator-suite' ), value: 'sponsored_post' },
							{ label: __( 'Paid Social / Media Package', 'travel-blogger-creator-suite' ), value: 'paid_media' },
							{ label: __( 'Hotel / Tour Comp Stay', 'travel-blogger-creator-suite' ), value: 'comp_stay' },
						],
						onChange: setCampType,
					} ),
					el( SelectControl, {
						label: __( 'Status', 'travel-blogger-creator-suite' ),
						value: campStatus,
						options: [
							{ label: __( 'Pitched', 'travel-blogger-creator-suite' ), value: 'pitched' },
							{ label: __( 'Confirmed', 'travel-blogger-creator-suite' ), value: 'confirmed' },
							{ label: __( 'In Progress', 'travel-blogger-creator-suite' ), value: 'in_progress' },
							{ label: __( 'Completed / Paid', 'travel-blogger-creator-suite' ), value: 'completed' },
						],
						onChange: setCampStatus,
					} ),
					el( TextControl, {
						label: __( 'Paid Compensation ($)', 'travel-blogger-creator-suite' ),
						type: 'number',
						value: compensation,
						onChange: setCompensation,
					} ),
					el( TextControl, {
						label: __( 'Trip / Campaign Start', 'travel-blogger-creator-suite' ),
						type: 'date',
						value: tripStart,
						onChange: setTripStart,
					} ),
					el( TextControl, {
						label: __( 'Trip / Campaign End', 'travel-blogger-creator-suite' ),
						type: 'date',
						value: tripEnd,
						onChange: setTripEnd,
					} ),
					el( SelectControl, {
						label: __( 'Linked WordPress Post', 'travel-blogger-creator-suite' ),
						value: linkedPostId,
						options: [ { label: __( '— None —', 'travel-blogger-creator-suite' ), value: '0' } ].concat(
							posts.map( ( p ) => ( { label: p.title, value: String( p.id ) } ) )
						),
						onChange: setLinkedPostId,
					} ),
					el( TextControl, {
						label: __( 'Auto-Injected Sponsor Disclosure', 'travel-blogger-creator-suite' ),
						placeholder: 'This trip was hosted in partnership with...',
						value: disclosureText,
						onChange: setDisclosureText,
					} ),
					el(
						'div',
						null,
						el( Button, { variant: 'primary', type: 'submit' }, __( 'Save Deal', 'travel-blogger-creator-suite' ) )
					)
				)
			),
			el(
				'div',
				{ className: 'tbcs-card' },
				el( 'h2', null, __( 'Campaigns, Paid Media & Press Trips', 'travel-blogger-creator-suite' ) ),
				el(
					'table',
					{ className: 'tbcs-table' },
					el(
						'thead',
						null,
						el(
							'tr',
							null,
							el( 'th', null, __( 'Campaign / Trip', 'travel-blogger-creator-suite' ) ),
							el( 'th', null, __( 'Dates & Value', 'travel-blogger-creator-suite' ) ),
							el( 'th', null, __( 'Deliverables Checklist', 'travel-blogger-creator-suite' ) ),
							el( 'th', null, __( 'Actions', 'travel-blogger-creator-suite' ) )
						)
					),
					el(
						'tbody',
						null,
						campaigns.length === 0
							? el( 'tr', null, el( 'td', { colSpan: 4 }, __( 'No campaigns or press trips tracked yet.', 'travel-blogger-creator-suite' ) ) )
							: campaigns.map( ( c ) =>
									el(
										'tr',
										{ key: c.id },
										el(
											'td',
											null,
											el( 'strong', null, c.title ),
											c.contact_organization && el( 'div', null, c.contact_organization ),
											el( 'span', { className: 'tbcs-badge', style: { marginTop: '4px' } }, c.campaign_type + ' • ' + c.status ),
											c.linked_post_title &&
												el( 'div', { style: { fontSize: '12px', marginTop: '4px' } }, __( 'Post: ', 'travel-blogger-creator-suite' ) + c.linked_post_title )
										),
										el(
											'td',
											null,
											el( 'strong', null, '$' + parseFloat( c.compensation || 0 ).toFixed( 2 ) ),
											( c.trip_start || c.trip_end ) &&
												el( 'div', { style: { fontSize: '12px', color: '#50575e' } }, ( c.trip_start || '' ) + ' → ' + ( c.trip_end || '' ) )
										),
										el(
											'td',
											null,
											el(
												'ul',
												{ className: 'tbcs-deliverables-list' },
												( c.deliverables || [] ).map( ( d ) =>
													el(
														'li',
														{ key: d.id },
														el( 'input', {
															type: 'checkbox',
															checked: parseInt( d.is_completed, 10 ) === 1,
															onChange: () => toggleDeliverable( d ),
														} ),
														el(
															'span',
															{ style: { textDecoration: parseInt( d.is_completed, 10 ) === 1 ? 'line-through' : 'none' } },
															d.task_title
														)
													)
												)
											),
											el(
												'div',
												{ className: 'tbcs-inline-form' },
												el( 'input', {
													type: 'text',
													placeholder: __( 'Add deliverable (e.g. 1 IG Reel)...', 'travel-blogger-creator-suite' ),
													value: newDeliverables[ c.id ] || '',
													onChange: ( e ) =>
														setNewDeliverables( Object.assign( {}, newDeliverables, { [ c.id ]: e.target.value } ) ),
												} ),
												el(
													Button,
													{ variant: 'secondary', size: 'small', onClick: () => addDeliverable( c.id ) },
													__( 'Add', 'travel-blogger-creator-suite' )
												)
											)
										),
										el(
											'td',
											null,
											el(
												Button,
												{
													variant: 'secondary',
													isDestructive: true,
													size: 'small',
													onClick: () =>
														apiFetch( { path: '/tbcs/v1/campaigns/' + c.id, method: 'DELETE' } ).then( ( u ) =>
															setCampaigns( u )
														),
												},
												__( 'Delete', 'travel-blogger-creator-suite' )
											)
										)
									)
							  )
					)
				)
			),
			el(
				'div',
				{ className: 'tbcs-card' },
				el( 'h2', null, __( 'Sponsors, Tourism Boards (DMOs) & PR Contacts', 'travel-blogger-creator-suite' ) ),
				el(
					'form',
					{ onSubmit: addContact, className: 'tbcs-form-grid' },
					el( TextControl, {
						label: __( 'Organization / DMO / Brand', 'travel-blogger-creator-suite' ),
						value: orgName,
						onChange: setOrgName,
					} ),
					el( TextControl, {
						label: __( 'Contact Person', 'travel-blogger-creator-suite' ),
						value: contactName,
						onChange: setContactName,
					} ),
					el( TextControl, {
						label: __( 'Email', 'travel-blogger-creator-suite' ),
						type: 'email',
						value: contactEmail,
						onChange: setContactEmail,
					} ),
					el( SelectControl, {
						label: __( 'Partner Type', 'travel-blogger-creator-suite' ),
						value: contactType,
						options: [
							{ label: __( 'Tourism Board / DMO', 'travel-blogger-creator-suite' ), value: 'dmo' },
							{ label: __( 'Travel Brand', 'travel-blogger-creator-suite' ), value: 'brand' },
							{ label: __( 'PR Agency', 'travel-blogger-creator-suite' ), value: 'pr' },
							{ label: __( 'Hotel / Airline', 'travel-blogger-creator-suite' ), value: 'hospitality' },
						],
						onChange: setContactType,
					} ),
					el( 'div', null, el( Button, { variant: 'secondary', type: 'submit' }, __( 'Add Contact', 'travel-blogger-creator-suite' ) ) )
				),
				contacts.length > 0 &&
					el(
						'table',
						{ className: 'tbcs-table' },
						el(
							'thead',
							null,
							el(
								'tr',
								null,
								el( 'th', null, __( 'Organization', 'travel-blogger-creator-suite' ) ),
								el( 'th', null, __( 'Contact', 'travel-blogger-creator-suite' ) ),
								el( 'th', null, __( 'Type', 'travel-blogger-creator-suite' ) ),
								el( 'th', null, __( 'Actions', 'travel-blogger-creator-suite' ) )
							)
						),
						el(
							'tbody',
							null,
							contacts.map( ( ct ) =>
								el(
									'tr',
									{ key: ct.id },
									el( 'td', null, el( 'strong', null, ct.organization ) ),
									el( 'td', null, ct.contact_name + ( ct.contact_email ? ' (' + ct.contact_email + ')' : '' ) ),
									el( 'td', null, el( 'span', { className: 'tbcs-badge' }, ct.contact_type ) ),
									el(
										'td',
										null,
										el(
											Button,
											{
												variant: 'secondary',
												isDestructive: true,
												size: 'small',
												onClick: () =>
													apiFetch( { path: '/tbcs/v1/contacts/' + ct.id, method: 'DELETE' } ).then( ( u ) =>
														setContacts( u )
													),
											},
											__( 'Remove', 'travel-blogger-creator-suite' )
										)
									)
								)
							)
						)
					)
			)
		);
	}

	function AuditTab() {
		const [ rows, setRows ] = useState( [] );
		const [ loading, setLoading ] = useState( true );
		const [ filterFlaggedOnly, setFilterFlaggedOnly ] = useState( false );

		useEffect( () => {
			apiFetch( { path: '/tbcs/v1/audit' } )
				.then( ( d ) => {
					setRows( Array.isArray( d ) ? d : [] );
					setLoading( false );
				} )
				.catch( () => setLoading( false ) );
		}, [] );

		const displayed = filterFlaggedOnly ? rows.filter( ( r ) => r.flags && r.flags.length > 0 ) : rows;
		const staleCount = rows.filter( ( r ) => r.is_stale ).length;
		const outdatedYearCount = rows.filter( ( r ) => r.outdated_years && r.outdated_years.length > 0 ).length;

		return el(
			'div',
			null,
			el(
				'div',
				{ className: 'tbcs-stats-grid' },
				el(
					'div',
					{ className: 'tbcs-stat-card' },
					el( 'div', { className: 'tbcs-stat-label' }, __( 'Posts Audited', 'travel-blogger-creator-suite' ) ),
					el( 'div', { className: 'tbcs-stat-value' }, String( rows.length ) )
				),
				el(
					'div',
					{ className: 'tbcs-stat-card' },
					el( 'div', { className: 'tbcs-stat-label' }, __( 'Stale Posts', 'travel-blogger-creator-suite' ) ),
					el( 'div', { className: 'tbcs-stat-value' }, String( staleCount ) )
				),
				el(
					'div',
					{ className: 'tbcs-stat-card' },
					el( 'div', { className: 'tbcs-stat-label' }, __( 'Outdated Year Mentions', 'travel-blogger-creator-suite' ) ),
					el( 'div', { className: 'tbcs-stat-value' }, String( outdatedYearCount ) )
				)
			),
			el(
				'div',
				{ className: 'tbcs-card' },
				el( 'h2', null, __( 'Post Health, Stale Guides & Readability Audit', 'travel-blogger-creator-suite' ) ),
				el( ToggleControl, {
					label: __( 'Show only posts needing attention', 'travel-blogger-creator-suite' ),
					checked: filterFlaggedOnly,
					onChange: setFilterFlaggedOnly,
				} ),
				loading
					? el( Spinner )
					: el(
							'table',
							{ className: 'tbcs-table' },
							el(
								'thead',
								null,
								el(
									'tr',
									null,
									el( 'th', null, __( 'Post Title', 'travel-blogger-creator-suite' ) ),
									el( 'th', null, __( 'Last Updated', 'travel-blogger-creator-suite' ) ),
									el( 'th', null, __( 'Readability (Flesch)', 'travel-blogger-creator-suite' ) ),
									el( 'th', null, __( 'Editorial Flags', 'travel-blogger-creator-suite' ) )
								)
							),
							el(
								'tbody',
								null,
								displayed.map( ( item ) =>
									el(
										'tr',
										{ key: item.id },
										el(
											'td',
											null,
											el( 'strong', null, item.title ),
											el(
												'div',
												{ style: { marginTop: '4px', fontSize: '12px' } },
												el( 'a', { href: item.edit_url }, __( 'Edit Post', 'travel-blogger-creator-suite' ) ),
												' | ',
												el( 'a', { href: item.view_url, target: '_blank', rel: 'noopener noreferrer' }, __( 'View', 'travel-blogger-creator-suite' ) )
											)
										),
										el(
											'td',
											null,
											item.modified_date,
											el( 'div', { style: { fontSize: '12px', color: '#646970' } }, item.days_since_update + ' days ago' )
										),
										el(
											'td',
											null,
											el( 'strong', null, String( item.flesch_score ) + ' / 100' ),
											el( 'div', { style: { fontSize: '12px', color: '#646970' } }, item.word_count + ' words' )
										),
										el(
											'td',
											null,
											item.flags && item.flags.length > 0
												? item.flags.map( ( f, idx ) =>
														el(
															'div',
															{ key: idx, style: { marginBottom: '4px' } },
															el( 'span', { className: 'tbcs-badge tbcs-badge-warn' }, f )
														)
												  )
												: el( 'span', { className: 'tbcs-badge tbcs-badge-ok' }, __( 'Healthy', 'travel-blogger-creator-suite' ) )
										)
									)
								)
							)
					  )
			)
		);
	}

	function SettingsTab( { settings, onUpdateSettings } ) {
		const [ prefix, setPrefix ] = useState( settings.redirect_prefix || 'go' );
		const [ autoDisclosure, setAutoDisclosure ] = useState( Boolean( parseInt( settings.auto_disclosure, 10 ) ) );
		const [ position, setPosition ] = useState( settings.disclosure_position || 'top' );
		const [ disclosureText, setDisclosureText ] = useState( settings.disclosure_text || '' );
		const [ staleDays, setStaleDays ] = useState( String( settings.stale_threshold_days || 365 ) );
		const [ saved, setSaved ] = useState( false );

		const handleSave = ( e ) => {
			e.preventDefault();
			apiFetch( {
				path: '/tbcs/v1/settings',
				method: 'POST',
				data: {
					redirect_prefix: prefix,
					auto_disclosure: autoDisclosure ? 1 : 0,
					disclosure_position: position,
					disclosure_text: disclosureText,
					stale_threshold_days: parseInt( staleDays, 10 ) || 365,
				},
			} ).then( ( updated ) => {
				onUpdateSettings( updated );
				setSaved( true );
			} );
		};

		return el(
			'div',
			{ className: 'tbcs-card' },
			el( 'h2', null, __( 'Creator Suite Settings', 'travel-blogger-creator-suite' ) ),
			saved && el( Notice, { status: 'success', onRemove: () => setSaved( false ) }, __( 'Settings saved.', 'travel-blogger-creator-suite' ) ),
			el(
				'form',
				{ onSubmit: handleSave },
				el( TextControl, {
					label: __( 'Affiliate Redirect Prefix (e.g., go -> /go/slug)', 'travel-blogger-creator-suite' ),
					value: prefix,
					onChange: setPrefix,
				} ),
				el( ToggleControl, {
					label: __( 'Automatically insert FTC affiliate disclosure on posts containing cloaked links', 'travel-blogger-creator-suite' ),
					checked: autoDisclosure,
					onChange: setAutoDisclosure,
				} ),
				el( SelectControl, {
					label: __( 'Disclosure Box Position', 'travel-blogger-creator-suite' ),
					value: position,
					options: [
						{ label: __( 'Top of Post Content', 'travel-blogger-creator-suite' ), value: 'top' },
						{ label: __( 'Bottom of Post Content', 'travel-blogger-creator-suite' ), value: 'bottom' },
					],
					onChange: setPosition,
				} ),
				el( TextareaControl, {
					label: __( 'Default Affiliate Disclosure Text', 'travel-blogger-creator-suite' ),
					value: disclosureText,
					onChange: setDisclosureText,
				} ),
				el( TextControl, {
					label: __( 'Stale Post Threshold (Days Since Last Update)', 'travel-blogger-creator-suite' ),
					type: 'number',
					value: staleDays,
					onChange: setStaleDays,
				} ),
				el( Button, { variant: 'primary', type: 'submit' }, __( 'Save Settings', 'travel-blogger-creator-suite' ) )
			)
		);
	}

	function App() {
		const [ settings, setSettings ] = useState( ( window.tbcsData && window.tbcsData.settings ) || {} );
		const canManage = Boolean( window.tbcsData && window.tbcsData.canManage );

		const tabs = [
			{ name: 'affiliates', title: __( 'Affiliate Links', 'travel-blogger-creator-suite' ) },
			{ name: 'crm', title: __( 'Sponsors & Press Trips', 'travel-blogger-creator-suite' ) },
			{ name: 'audit', title: __( 'Post Health & Readability', 'travel-blogger-creator-suite' ) },
		];

		if ( canManage ) {
			tabs.push( { name: 'settings', title: __( 'Settings', 'travel-blogger-creator-suite' ) } );
		}

		return el(
			'div',
			{ className: 'tbcs-wrap' },
			el(
				'div',
				{ className: 'tbcs-header' },
				el(
					'div',
					null,
					el( 'h1', null, __( 'Travel Blogger Creator Suite', 'travel-blogger-creator-suite' ) ),
					el( 'p', null, __( 'Affiliate link management, sponsor & press trip CRM, and editorial post health.', 'travel-blogger-creator-suite' ) )
				)
			),
			el( TabPanel, { tabs }, ( tab ) => {
				if ( 'affiliates' === tab.name ) {
					return el( AffiliatesTab, { settings } );
				}
				if ( 'crm' === tab.name ) {
					return el( CRMTab );
				}
				if ( 'audit' === tab.name ) {
					return el( AuditTab );
				}
				if ( 'settings' === tab.name ) {
					return el( SettingsTab, { settings, onUpdateSettings: setSettings } );
				}
				return null;
			} )
		);
	}

	document.addEventListener( 'DOMContentLoaded', function () {
		const root = document.getElementById( 'tbcs-admin-root' );
		if ( root && wp.element && wp.element.createRoot ) {
			wp.element.createRoot( root ).render( el( App ) );
		} else if ( root && wp.element && wp.element.render ) {
			wp.element.render( el( App ), root );
		}
	} );
} )( window.wp );
