# Sepordeh Payment Gateway for WooCommerce

Adds the [Sepordeh](https://sepordeh.com) online payment gateway to WooCommerce stores.

- **Target platform:** WordPress + WooCommerce
- **Language:** PHP and JavaScript
- **WordPress.org page:** https://wordpress.org/plugins/sepordeh-woocommerce
- **Development repository:** this GitHub repository (WordPress.org releases are published through SVN, see [Development](#development))

## Features

- WooCommerce payment gateway (class and gateway ID: `WC_SpDeh`).
- Classic checkout and Checkout Block support.
- Sandbox mode with its own API host and test merchant code.
- Optional direct redirect to the bank page.
- Checkout logo can be shown, hidden or replaced from the Media Library. The `woo_sepordeh_logo` filter still applies when the logo is shown.
- Success and failure messages with the `{transaction_id}` and `{fault}` placeholders.

## Requirements

| Item | Value |
|---|---|
| WordPress | 4.5+ (declared; not tested on 4.5); the installed WooCommerce version may require a newer one |
| Tested up to | WordPress 7.2 |
| WooCommerce | Required. Minimum version needs review |
| PHP | 5.6+ for this plugin's code; WordPress and WooCommerce versions may require a newer one |

## File structure

```
index.php                                   Plugin header, bootstrap, Blocks registration
class-woocommerce-gateway-sepordeh.php      Gateway class WC_SpDeh
sepordeh-class-block.php                    Checkout Block integration
assets/js/sepordeh-checkout.js              Checkout Block script
assets/js/admin-logo.js                     Logo picker on the settings page
assets/css/admin.css                        Settings page styles
assets/images/squareLogo.png                Icon in the payments list and settings header
assets/images/logo.svg, logo.png            Gateway logo
languages/sepordeh-woocommerce.pot          Translation template (regenerate for 2.1.0)
readme.txt                                  WordPress.org readme
```

## Installation

1. Upload the plugin from Plugins > Add New, or copy the folder to `wp-content/plugins/`.
2. Activate **Sepordeh Payment Gateway for WooCommerce**.
3. Go to WooCommerce > Settings > Payments and enable the Sepordeh gateway.

## Configuration

| Setting | Key | Purpose |
|---|---|---|
| Enable/Disable | `enabled` | Turns the gateway on or off |
| Title / Description | `title`, `description` | Text shown at checkout |
| Show logo | `show_logo` | Shows or hides the logo |
| Custom logo | `logo_id` | Media Library image |
| Sandbox | `sandbox` | Test mode; no real money |
| Merchant code | `merchantcode` | Used in live mode |
| Direct gateway | `automaticGateway` | Skips the intermediate payment page |
| Success / failure message | `success_massage`, `failed_massage` | Shown after payment |

Settings are stored in the `woocommerce_WC_SpDeh_settings` option.

## Payment flow

1. `POST /merchant/invoices/add`; the invoice ID, amount and mode are saved on the order (`_sepordeh_invoices`).
2. The customer is redirected from checkout to `/merchant/invoices/pay/...`.
3. On return, the order key is checked, then `POST /merchant/invoices/verify` is called.
4. The order is marked paid only if the invoice, amount and mode match.

Hosts: `https://api.sepordeh.com` (live) and `https://sandbox.sepordeh.com` (sandbox).

## Upgrading from 2.0

- Payments started before the update cannot be verified automatically.
- The intermediate receipt form was removed. Its hooks (`WC_SpDeh_Form`, `WC_SpDeh_Gateway_Before_Form`, `WC_SpDeh_Gateway_After_Form`, `WC_SpDeh_Form_Printed`) no longer run.
- These hooks were also removed: `WC_SpDeh_Send_to_Gateway_Failed_Note`, `WC_SpDeh_Send_to_Gateway_Failed_Notice`, `WC_SpDeh_Return_from_Gateway_Failed_Note`, `WC_SpDeh_Return_from_Gateway_ReSuccess_Notice`, `WC_SpDeh_Return_from_Gateway_ReSuccess`, `WC_SpDeh_Return_from_Gateway_No_Order_ID_Notice`, `WC_SpDeh_Return_from_Gateway_No_Order_ID`.

## Errors and logs

Payment errors are added as private order notes and shown to the customer as checkout notices. There is no separate log file.

## Testing

No automated tests exist yet. Before a release, complete a sandbox purchase with both checkout types. Planned: PHPCS, PHPUnit, and E2E tests against a mock Sepordeh API.

## Development

- Development happens on GitHub. WordPress.org releases are published separately through SVN.
- See `AGENTS.md` for rules that apply to AI-assisted development.

## Project status

Active. Open items:

- Git tags `1.2.0`, `1.3.0`, `1.4.0`, `v5.0.0` and `alpha` exist from earlier history. Confirm the versioning scheme before release.
- Sandbox endpoint paths and the `verify` response need confirmation with a real test payment.

## License

GPLv3 or later. https://www.gnu.org/licenses/gpl-3.0.html