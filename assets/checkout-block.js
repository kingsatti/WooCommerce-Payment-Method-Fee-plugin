/* Payment with Fee in the WooCommerce Checkout block. No build step: uses the globals WooCommerce loads. */
( function () {
	const { registerPaymentMethod } = window.wc.wcBlocksRegistry;
	const { getSetting } = window.wc.wcSettings;
	const { PAYMENT_STORE_KEY } = window.wc.wcBlocksData;
	const { extensionCartUpdate } = window.wc.blocksCheckout;
	const { createElement } = window.wp.element;
	const { decodeEntities } = window.wp.htmlEntities;
	const { subscribe, select } = window.wp.data;

	const settings = getSetting( 'qaisarsatti_payment_fee_data', {} );
	const title = decodeEntities( settings.title || 'Pay Offline' );
	const Content = () => createElement( 'div', null, decodeEntities( settings.description || '' ) );

	registerPaymentMethod( {
		name: 'qaisarsatti_payment_fee',
		label: createElement( 'span', null, title ),
		ariaLabel: title,
		content: createElement( Content ),
		edit: createElement( Content ),
		canMakePayment: () => true,
		supports: { features: [ 'products' ] },
	} );

	// Tell the cart which payment method is chosen, so the fee is added or removed in the totals.
	let last = '';
	subscribe( () => {
		const method = select( PAYMENT_STORE_KEY ).getActivePaymentMethod();
		if ( method && method !== last ) {
			last = method;
			extensionCartUpdate( { namespace: 'qaisarsatti-paymentfee', data: { payment_method: method } } );
		}
	}, PAYMENT_STORE_KEY );
} )();
