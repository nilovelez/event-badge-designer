/**
 * Use default: puts the default background, included in the plugin, in a
 * badge design without background or whose file was deleted.
 */
import { __ } from '@wordpress/i18n';
import { Button } from '@wordpress/components';

export function DefaultBackgroundButton( { onClick, loading, size } ) {
	return (
		<Button
			variant="tertiary"
			size={ size }
			isBusy={ loading }
			disabled={ loading }
			onClick={ onClick }
		>
			{ __( 'Use default', 'event-badge-designer' ) }
		</Button>
	);
}
