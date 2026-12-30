import { __ } from '@wordpress/i18n';
import { date } from '@wordpress/date';
import { useEffect } from '@wordpress/element';
import {
	useBlockProps,
	RichText,
	InspectorControls,
	MediaUpload,
	MediaUploadCheck,
} from '@wordpress/block-editor';
import {
	Button,
	DateTimePicker,
	PanelBody,
	TextControl,
	ToggleControl,
} from '@wordpress/components';
import { plus, closeSmall } from '@wordpress/icons';
import './editor.scss';

export default function Edit( { attributes, setAttributes, clientId } ) {
	const { question, options, blockId, allowAnonymous, endDate } = attributes;
	// const [ allowAnonymous, setAllowAnonymous ] = useState( false );

	// Set a unique blockId if not already set.
	useEffect( () => {
		if ( ! blockId ) {
			setAttributes( { blockId: clientId } );
		}
	}, [ blockId, clientId, setAttributes ] );

	// Add a new option.
	const addOption = () => {
		setAttributes( { options: [ ...options, { option: '', votes: 0 } ] } );
	};

	// Remove an option.
	const removeOption = ( index ) => {
		const newOptions = [ ...options ];
		newOptions.splice( index, 1 );
		setAttributes( { options: newOptions } );
	};

	// Update option text.
	const updateOptionText = ( index, value ) => {
		const updatedOptions = options.map( ( option, i ) =>
			i === index ? { ...option, option: value } : option
		);
		setAttributes( { options: updatedOptions } );
	};

	// Update option image. Without a media item, the image is removed.
	const updateOptionImage = ( index, media ) => {
		const updatedOptions = options.map( ( option, i ) =>
			i === index
				? {
						...option,
						imageUrl: media?.sizes?.thumbnail?.url || media?.url,
						imageAlt: media?.alt,
				  }
				: option
		);
		setAttributes( { options: updatedOptions } );
	};

	return (
		<div { ...useBlockProps() } key={ blockId }>
			<InspectorControls>
				<PanelBody title={ __( 'Poll Setting', 'toggle-content' ) }>
					<ToggleControl
						__nextHasNoMarginBottom
						checked={ allowAnonymous }
						label={ __( 'Allow Anonymous Polls', 'polls-block' ) }
						onChange={ ( val ) => {
							setAttributes( { allowAnonymous: val } );
						} }
					/>
					<ToggleControl
						__nextHasNoMarginBottom
						checked={ !! endDate }
						label={ __( 'Set an end date', 'polls-block' ) }
						help={ __(
							'Voting closes at this time, in the timezone of your site.',
							'polls-block'
						) }
						onChange={ ( val ) => {
							// Start with one week from now, in the site's timezone.
							setAttributes( {
								endDate: val
									? date(
											'Y-m-d\\TH:i:s',
											Date.now() + 7 * 24 * 60 * 60 * 1000
									  )
									: '',
							} );
						} }
					/>
					{ endDate && (
						<DateTimePicker
							currentDate={ endDate }
							onChange={ ( val ) =>
								setAttributes( { endDate: val || '' } )
							}
						/>
					) }
				</PanelBody>
			</InspectorControls>
			<div className="poll-block-editor">
				<div className="poll-question">
					<RichText
						tagName="h3"
						placeholder={ __( 'Ask a question', 'polls-block' ) }
						value={ question }
						onChange={ ( value ) =>
							setAttributes( { question: value } )
						}
					/>
				</div>
				{ options.map( ( option, index ) => (
					<div key={ index } className="poll-option">
						<TextControl
							__next40pxDefaultSize
							__nextHasNoMarginBottom
							placeholder={
								__( 'Choice', 'polls-block' ) +
								' ' +
								( index + 1 )
							}
							value={ option.option }
							onChange={ ( value ) =>
								updateOptionText( index, value )
							}
						/>
						<Button
							icon={ closeSmall }
							isSmall
							label={ __( 'Remove option', 'polls-block' ) }
							onClick={ () => removeOption( index ) }
							className="poll-remove-button"
							disabled={ options.length <= 2 }
						></Button>
						{ index === options.length - 1 && (
							<Button
								icon={ plus }
								onClick={ addOption }
								className="poll-add-button"
								label={ __( 'Add option', 'polls-block' ) }
							/>
						) }
						<div className="poll-option-media">
							{ option.imageUrl && (
								<img
									className="poll-option-image"
									src={ option.imageUrl }
									alt={ option.imageAlt || '' }
								/>
							) }
							<MediaUploadCheck>
								<MediaUpload
									allowedTypes={ [ 'image' ] }
									onSelect={ ( media ) =>
										updateOptionImage( index, media )
									}
									render={ ( { open } ) => (
										<Button variant="link" onClick={ open }>
											{ option.imageUrl
												? __(
														'Replace image',
														'polls-block'
												  )
												: __(
														'Add image',
														'polls-block'
												  ) }
										</Button>
									) }
								/>
							</MediaUploadCheck>
							{ option.imageUrl && (
								<Button
									variant="link"
									isDestructive
									onClick={ () => updateOptionImage( index ) }
								>
									{ __( 'Remove image', 'polls-block' ) }
								</Button>
							) }
						</div>
					</div>
				) ) }
			</div>
		</div>
	);
}
