( function ( blocks, element, blockEditor, components, ServerSideRender ) {
	var el = element.createElement;

	blocks.registerBlockType( 'week-calendar/strip', {
		edit: function ( props ) {
			var attrs = props.attributes;
			var set = props.setAttributes;

			return el(
				element.Fragment,
				null,
				el(
					blockEditor.InspectorControls,
					null,
					el(
						components.PanelBody,
						{ title: 'Ustawienia kalendarium', initialOpen: true },
						el( components.TextControl, {
							label: 'Tytuł',
							value: attrs.title,
							onChange: function ( value ) {
								set( { title: value } );
							},
						} ),
						el( components.TextControl, {
							label: 'Adres strony docelowej (URL)',
							help: 'Pełny adres, ścieżka w witrynie (np. /kalendarz/) albo ID strony (np. 27704).',
							value: attrs.targetUrl,
							onChange: function ( value ) {
								set( { targetUrl: value } );
							},
						} ),
						el( components.ToggleControl, {
							label: 'Przekazuj datę klikniętego dnia',
							help: 'Dodaje do adresu parametr event_date=RRRR-MM-DD.',
							checked: attrs.passDate,
							onChange: function ( value ) {
								set( { passDate: value } );
							},
						} ),
						el( components.SelectControl, {
							label: 'Pierwszy dzień tygodnia',
							value: String( attrs.weekStartsOn ),
							options: [
								{ label: 'Niedziela', value: '0' },
								{ label: 'Poniedziałek', value: '1' },
							],
							onChange: function ( value ) {
								set( { weekStartsOn: parseInt( value, 10 ) } );
							},
						} )
					),
					el(
						components.PanelBody,
						{ title: 'Wydarzenia dzisiaj', initialOpen: false },
						el( components.ToggleControl, {
							label: 'Pokazuj wydarzenia bieżącego dnia',
							checked: attrs.showToday,
							onChange: function ( value ) {
								set( { showToday: value } );
							},
						} ),
						attrs.showToday &&
							el( components.RangeControl, {
								label: 'Maksymalna liczba wydarzeń',
								help: 'Jedno wydarzenie ponad limit jest jeszcze wyświetlane; przy co najmniej dwóch ponad limit pod listą pojawia się link „+N więcej”.',
								value: attrs.todayLimit,
								min: 1,
								max: 10,
								onChange: function ( value ) {
									set( { todayLimit: value || 3 } );
								},
							} ),
						attrs.showToday &&
							el( components.ToggleControl, {
								label: 'Ukryj sekcję, gdy dziś brak wydarzeń',
								checked: attrs.hideTodayIfEmpty,
								onChange: function ( value ) {
									set( { hideTodayIfEmpty: value } );
								},
							} )
					),
					el( blockEditor.PanelColorSettings, {
						title: 'Kolory kalendarium',
						initialOpen: false,
						colorSettings: [
							{
								label: 'Licznik wydarzeń',
								value: attrs.accentColor,
								onChange: function ( value ) {
									set( { accentColor: value || '' } );
								},
							},
							{
								label: 'Tło dzisiejszego dnia',
								value: attrs.todayColor,
								onChange: function ( value ) {
									set( { todayColor: value || '' } );
								},
							},
						],
					} )
				),
				el(
					'div',
					blockEditor.useBlockProps(),
					el(
						components.Disabled,
						null,
						el( ServerSideRender, { block: 'week-calendar/strip', attributes: attrs } )
					)
				)
			);
		},
		save: function () {
			return null;
		},
	} );
} )( window.wp.blocks, window.wp.element, window.wp.blockEditor, window.wp.components, window.wp.serverSideRender );
