# WooCommerce Payment Method Fee

Free WooCommerce plugin that adds an offline payment method with an extra fee. The fee can be a fixed amount or a percentage of the order total, and it is added to the order when the customer chooses this payment method at checkout.

Download and details: https://store.qaisarsatti.com/download/free-woocommerce-payment-method-fee-plugin/

## Installation

1. Copy this repository to `wp-content/plugins/qaisarsatti_paymentfee/`, or upload the zip from the store under Plugins > Add New > Upload Plugin.
2. Activate the plugin under Plugins.
3. Go to WooCommerce > Settings > Payments and enable **Payment with Fee**.
4. Set the title, description, fee label, fee type (fixed or percentage) and fee amount, then save.

Orders paid with this method are set to **On hold** until you receive the payment.

## Note

The plugin works with both the block-based Checkout and the classic checkout page (the `[woocommerce_checkout]` shortcode). The fee is added or removed as soon as the customer switches payment method.
