import { __ } from '@wordpress/i18n';
import { useBlockProps } from '@wordpress/block-editor';
import { Placeholder } from '@wordpress/components';

/**
 * The editor shows a description, not a preview: the button depends on the
 * product's stock and on the shopper, and the storefront script fills it in
 * after the page has loaded.
 */
export default function Edit() {
	return (
		<div { ...useBlockProps() }>
			<Placeholder
				label={ __(
					"Smaily Notify Me When It's Back",
					'smaily-connect'
				) }
				instructions={ __(
					'On the page of an out-of-stock product, the button that lets a shopper ask to be told when it is back shows here instead of under the stock line. It shows while the button is switched on and your back-in-stock email is live in Campaign Intelligence.',
					'smaily-connect'
				) }
			/>
		</div>
	);
}
