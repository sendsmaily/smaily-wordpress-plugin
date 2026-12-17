=== Smaily Connect ===
Contributors: sendsmaily, kaarel
Tags: smaily, newsletter, email, mail, marketing
Requires PHP: 8.0
Requires at least: 6.6
Tested up to: 7.2
WC requires at least: 6.9
WC tested up to: 10.7
Stable tag: 3.33.0
License: GPLv3 or later

Connect WordPress and WooCommerce to Smaily to collect subscribers, automate emails and add optional personalized product recommendations.

== Description ==

= Smaily email marketing for WordPress and WooCommerce =

Connect your WordPress site or WooCommerce store to your Smaily account. Collect subscribers, synchronize contacts, trigger automated emails and bring store products into your campaigns from one plugin.

Smaily Connect works with WordPress, WooCommerce, Contact Form 7 and Elementor. A Smaily account with API access is required.

= Collect subscribers where they convert =

Add Smaily signup forms wherever they fit your site:

* Smaily Sign-Up Form block and classic widget
* Smaily Landing Page block
* Shortcode for flexible placement
* Contact Form 7 integration
* Elementor widget
* WooCommerce registration and checkout opt-in

New subscribers are sent to your Smaily account, where you can manage contacts and continue the communication.

= Keep contacts synchronized =

Choose who is sent to Smaily and which customer fields are included. Consent-based synchronization is the default. A guest who ticks the newsletter box at checkout is always included, and with legitimate interest you can include the other guest buyers too.

Smaily Connect resolves each contact's language through WPML, Polylang or TranslatePress so contacts can reach the correct Smaily list and workflow in multilingual setups.

= Automate key WooCommerce moments =

Map WooCommerce events to workflows you have created in Smaily:

* Welcome a shopper who subscribes to your marketing emails in the store, the Smaily signup forms included
* Respond to a customer's first order
* Remind a shopper about an abandoned cart after your chosen delay. In the "Subscribers only (consent)" and "Checkout opt-in only" contact-sync modes, only a shopper who has subscribed gets a reminder; a shopper who unsubscribed in Smaily never gets one

Each of these emails can carry a single-use discount code that the plugin copies from a WooCommerce coupon you pick. A code works once, only for the shopper's email address, for the number of days you choose.

You can also use the product RSS feed to bring WooCommerce products directly into Smaily email templates. With Campaign Intelligence connected, the Edit design button on an email card opens that email's design page.

= Optional personalized product recommendations =

Connect WooCommerce to Smaily Campaign Intelligence to add shopper-specific product recommendations and purchase-based automations to your email marketing.

Once connected, products, customers and orders synchronize automatically. Connecting also imports your existing products, customers and orders in the background, one after another, so Campaign Intelligence has the history it needs to begin producing relevant recommendations. Optional browse tracking can add consent-based browsing signals.

Campaign Intelligence is an optional paid Smaily add-on. It is not enabled by default and is billed separately by Smaily.

= Optional transactional emails =

Connect a separate Smaily Transactional account to send WooCommerce order and shipping confirmations through Smaily, a follow-up email a set number of days after an order reaches a status you choose, and a payment reminder to a shopper who placed an order and left it unpaid at the payment step. If an order or shipping confirmation fails in Smaily, the native WooCommerce email is used as a fallback. The follow-up email and the payment reminder have no WooCommerce fallback: a failed one shows in the Event Log, where you can retry it.

= See what is happening =

The guided setup wizard takes you through the connection, contact synchronization, automations and optional services. After setup, manage your connections and enabled features under Smaily Connect Settings.

The Event Log lets you inspect synchronization events, understand failures and retry failed items from the WordPress admin.

= Privacy and control =

* Choose the contact synchronization mode that matches your lawful basis.
* Browse tracking is off by default and only sends events when it is enabled by the site administrator and the shopper has given the required consent.
* Shoppers can opt out of recommendation profiling from their WooCommerce account.
* Smaily Connect supports the WordPress personal-data export and erasure tools.
* The discount codes of automation emails are WooCommerce coupons that hold the shopper's email address. The personal-data export and erasure tools cover them, and an unused code is deleted 30 days after it expires.

= Documentation and support =

Read the [Smaily Connect documentation](https://smaily.com/connect-woo/) for setup instructions, feature details and troubleshooting.

For support, visit the [Smaily Help Center](https://smaily.com/help/) or contact Smaily.

= External services =

Smaily Connect communicates with services operated by Sendsmaily OÜ. These connections are required only for the features that the site administrator configures.

**Smaily Public API**

The plugin uses the [Smaily Public API](https://smaily.com/help/api/) to connect to your Smaily account. Depending on the enabled features, it is used to:

* validate Smaily account credentials;
* list available Smaily automation workflows;
* synchronize contacts and subscription status;
* trigger workflows after form submissions and WooCommerce events, with the shopper's discount code and its last valid day when a discount code is switched on for the automation;
* check a shopper's subscription status before an abandoned-cart reminder;
* send abandoned-cart data to the selected Smaily workflow; and
* send order and shipping confirmations, the follow-up email and the payment reminder, with the order's payment page address, when Smaily Transactional is configured.

**Smaily installation report**

When a Smaily account is connected, Smaily Connect sends Smaily (https://subscription.smaily.com) an installation report when you save the settings, once a day, and when you remove a connection or deactivate the plugin, authenticated with the connected Smaily account's API credentials, which Smaily only checks and never stores: the site address, the WordPress, WooCommerce, PHP and plugin versions, the connected Smaily accounts, the switched-on features, the names of the extra order fields you chose for transactional emails (never their values), whether each connection works (error codes only) and the time of the last successful sync — never customer, subscriber or order data.

**Smaily Campaign Intelligence — optional**

Campaign Intelligence (https://intelligence.smaily.com) is connected by the site administrator, either with a one-time setup link issued by Smaily or by starting it from the plugin with "Try Intelligence free". Before a connection exists, the plugin contacts the service only in these two cases:

* when the site administrator opens Settings or setup step 4 while a Smaily account is connected and Campaign Intelligence is not, a request that asks whether the store can start Campaign Intelligence from the plugin (at most once per 5 minutes per site). It carries no personal data: the service sees only the site's IP address and the plugin's User-Agent; and
* when the site administrator presses "Try Intelligence free", the shop address, the main Smaily account's subdomain, API username and password, the signed-in administrator's email address and the administrator's language, to start Campaign Intelligence for the store.

Once Campaign Intelligence is connected, the plugin sends the following WooCommerce data to that service:

* product catalog data, including titles, prices, categories, stock status and product URLs;
* once a night, the store's complete list of product identifiers and the stock status of each, so Campaign Intelligence can remove products the store no longer offers;
* customer records, including email address, name and registration date, only for the customers Campaign Intelligence can use: the customers your contact sync sends to Smaily, the registered customers with an order inside the engine's history window (60 months by default), and a customer who logs in after giving marketing consent;
* order data, including order status, totals and purchased items;
* when a customer logs in with the store's visitor cookie or a browsing session ID in the browser, from a background job after the login: the customer's email address and store user ID with those values, so Campaign Intelligence can link the customer's earlier visits. A customer who opted out of recommendation profiling is left out. For a customer who has given marketing consent and has no visitor cookie yet, the store sets one at login with a random value (365 days by default). The cookie stays after logout, and each login with marketing consent renews its lifetime;
* while a history import runs, its progress: the phase, dates and the number of records sent, with no customer details;
* when the site administrator presses "Open Campaign Intelligence" in Settings, the signed-in administrator's email address, to get a one-time sign-in link to the store's Campaign Intelligence console;
* browsing events, including product views, searches, cart events and checkout events, only when browse tracking is enabled and the shopper has given the required consent;
* requests for a shopper's product recommendations, when a page with the Smaily Recommendations block or shortcode loads and the shopper has given marketing consent. The shopper's browser asks your store, and your store asks Campaign Intelligence, sending the logged-in customer's store user ID or the store's visitor cookie value;
* back-in-stock requests, only when the "Notify me when it's back" button is switched on: the product's key, when and where the shopper asked (the product page or My Account) and, for a logged-in shopper's request or cancellation, the shopper's email address, store user ID and the marketing consent the store recorded; for a guest's request, the email address the guest typed. To decide whether the button shows, the plugin also reads whether the store's back-in-stock email is live (at most once every 15 minutes), which carries no personal data;
* on a store with WooCommerce Memberships, membership price groups: with each product, its price for each set of membership discount plans, keyed by the plans' IDs; with each customer record, the key of the customer's set of plans — never plan names or discount percentages;
* when the site administrator uses Edit design, requests for the list of email designs and for a one-time link to a design page, with the address of the admin page to return to;
* when the site administrator presses "Send test email" on a Campaign Intelligence email, the address typed next to it and the store's default language: Campaign Intelligence adds that address to the store's Smaily list as a test contact and sends it one test of the email; and when the administrator turns that email's test mode off or on, the administrator's WordPress user ID;
* when the site administrator disconnects Campaign Intelligence or deletes the plugin, a request that ends the connection: Campaign Intelligence revokes the plugin's key and, if the store has no other connection, pauses the store and keeps its data; and
* personal-data export, erasure and profiling opt-out requests so the corresponding WordPress and shopper controls are honored by Campaign Intelligence.

The site administrator controls the enabled features in the plugin settings.

Privacy Policy: [Smaily Privacy Policy](https://smaily.com/privacy-policy/)

Terms of Service: [Smaily Terms of Service](https://smaily.com/terms-of-service/)

= Contribute =

Contribute to the development through [GitHub](https://github.com/sendsmaily/smaily-wordpress-plugin). We welcome new issues and pull requests.

== Installation ==

1. Install Smaily Connect through Plugins → Add New Plugin in WordPress, or upload the plugin ZIP.
2. Activate the plugin and open Smaily Connect from the WordPress admin menu.
3. Follow the setup wizard and connect your Smaily account using the API credentials created under Settings → API in Smaily.
4. Choose who is synchronized, select any additional customer fields and import existing contacts if needed.
5. Map the WooCommerce events you want to use to existing Smaily automation workflows.
6. Configure signup forms, checkout opt-in and the product RSS feed as needed.
7. If you use Campaign Intelligence or Smaily Transactional, connect those optional services in the relevant setup step or later under Settings.

== Frequently Asked Questions ==

= Do I need a Smaily account? =

Yes. Smaily Connect sends contacts and triggers to your own Smaily account. Your Smaily package must include API access. Create the required API user under Settings → API in Smaily.

= Can I use Smaily Connect without WooCommerce? =

Yes. On a WordPress site, you can collect subscribers using the Smaily blocks, classic widget, shortcode, Contact Form 7 integration or Elementor widget. WooCommerce is required only for store-specific features such as checkout opt-in, customer and order events, abandoned-cart emails, product feeds, transactional emails and Campaign Intelligence.

= Which WooCommerce automations can I connect? =

You can map welcome, first-order and abandoned-cart events to automation workflows created in Smaily. An abandoned-cart reminder follows the consent rule of your contact-sync mode and is never sent to a shopper who unsubscribed in Smaily. When Campaign Intelligence is connected, additional purchase-based automation options may also be available for your store.

= What is Smaily Campaign Intelligence? =

Campaign Intelligence is Smaily's optional recommendation add-on. It uses WooCommerce product, customer and order data to produce personalized product recommendations and purchase-based automation signals. Consent-based browsing data can also be included when browse tracking is enabled.

Campaign Intelligence is a paid Smaily add-on, billed separately by Smaily. It is not required to use the other Smaily Connect features.

= Is browsing activity collected automatically? =

No. Browse tracking is off by default. Events are sent only when the site administrator enables the feature and the shopper has given the required consent through the WordPress Consent API. Shoppers who opt out of recommendation profiling are excluded.

= Can Smaily Connect send order and shipping confirmations? =

Yes. You can optionally connect a separate Smaily Transactional account and use it for WooCommerce order and shipping confirmations, for a follow-up email a set number of days after an order reaches a status you choose, and for a payment reminder to a shopper who left an order unpaid at the payment step. If an order or shipping confirmation fails in Smaily, the plugin falls back to the corresponding native WooCommerce email. The follow-up email and the payment reminder have no WooCommerce fallback: a failed one shows in the Event Log, where you can retry it.

= Does Smaily Connect support multilingual stores? =

Yes. Smaily Connect resolves contact language through WPML, Polylang and TranslatePress and can route contacts and workflows by language.

= Is it safe to import existing data again? =

Yes. Imports run in the background and can be safely repeated. Synchronization events use stable identifiers so repeating an import does not create duplicate records.

= What happens when I upgrade from an older version? =

Existing settings, credentials and connections are preserved. If the setup wizard has already been completed, the v3 synchronization process becomes active after the upgrade. If setup was never completed, the existing live contact synchronization continues until the wizard is finished.

= What happens when I uninstall the plugin? =

Uninstalling removes the plugin settings and local queue data from the WordPress site. If Campaign Intelligence is connected, the plugin first tells it that the connection ends; unless the store has another connection, Campaign Intelligence pauses the store. Contacts already stored in Smaily and data stored in Campaign Intelligence are not automatically deleted. See the Smaily Connect documentation and Smaily Privacy Policy for deletion options.

= Where can I get help? =

Use the [Smaily Connect documentation](https://smaily.com/connect-woo/) for setup and troubleshooting. You can also visit the [Smaily Help Center](https://smaily.com/help/).

== Changelog ==

The latest releases are listed here. Earlier releases are listed at https://github.com/sendsmaily/smaily-wordpress-plugin/releases

= 3.33.0 =
* Added: a store that is not connected to Campaign Intelligence can offer "Notify me when it's back" and send the back-in-stock email itself, through a Smaily automation workflow. Switch on the new Back-in-stock alert card in Smaily Connect → Settings → WooCommerce and choose its workflow per language. A logged-in shopper who has given your store marketing email consent can ask, and so can a guest. When the product can be ordered again, the store sends one email per request, only to an address your Smaily account holds as a subscribed contact, and not to a shopper who has bought the product since asking.
* Added: the store keeps a guest's request only when Smaily holds the address as subscribed. It deletes the request when its email has gone, when the address unsubscribes, is deleted or reports spam in Smaily, or 30 days after an unanswered request closes at 90 days. WordPress's personal data export and erasure cover the requests.
* Added: the store's own back-in-stock email can send a single-use discount code (Send a discount code), like the welcome, first-order and abandoned-cart emails.
* Changed: when you connect Campaign Intelligence, the store sends the back-in-stock requests it holds to Campaign Intelligence once, after the products import that the connection starts has finished, each with the time it was made, and stops its own email, so nobody gets two. Guests' requests go at most 400 an hour. If the store's own alert was switched on, Campaign Intelligence's "Notify me when it's back" button is switched on too. When you disconnect, the store's own email takes over the logged-in shoppers' open requests.
* Changed: the switch for the "Notify me when it's back" button is on Campaign Intelligence's back-in-stock card in Smaily Connect → Settings → WooCommerce, beside that email's workflow; the separate card on the Campaign Intelligence tab is gone. A button that was on stays on.
* Fixed: a personal-data erasure or export during a database error no longer passes over the store's record of an unsubscribe made in Smaily. The erasure reports the record as kept and asks you to run it again, and the export stops with an error instead of leaving the record out.
* Docs: the merchant guide describes the store's own back-in-stock alert, its hand-over to Campaign Intelligence, and the product RSS feed card's five controls and Copy button.

= 3.32.0 =
* Fixed: on a WPML store, Campaign Intelligence receives each translation's own product link and name. Earlier versions sent every translation the original language's address with only the language prefix changed, so a recommendation in an email could open the wrong page.
* Fixed: a scheduled sale price that starts or ends reaches Campaign Intelligence with the product's current price and compare price.
* Changed: the update sends your whole product catalogue to Campaign Intelligence once more on every connected store, so each product arrives with its current price and, on a multilingual store, with each language's own link and name. It runs once; the customers and orders imports do not run again.
* Changed: the product RSS feed lists up to 250 products (before: 100), so a whole category fits into Smaily's RSS element; the Limit field in Settings goes up to 250. The store keeps a built feed for 15 minutes, so a product change, such as a new price, shows in the feed within 15 minutes.
* Improved: the store keeps its record of the unsubscribes, deletions and complaints made in Smaily in a table of its own, one row per address, instead of one large WordPress option. The update moves the existing records.
* Improved (pre-release review): when the store cannot read that record because of a database error, it sends nothing to Smaily for the contact: the contact sync or the email is tried again later, and a contact import stops, so you can start it again. The Event Log shows it as opt_out_read_failed. The record is also found on a database server that keeps table names in lower case.
* Improved (pre-release review): the RSS feed always keeps the prices a visitor without an account sees, with tax for your store's own address, never the prices of one shopper's session.
* Docs: the merchant guide describes the sale prices sent to Campaign Intelligence, the one-time catalogue resend, the RSS feed's limit and 15-minute cache, and opt_out_read_failed.

= 3.31.0 =
* Changed: Campaign Intelligence receives each product's price as your shop shows it to a guest — with VAT or without, as WooCommerce → Settings → Tax → "Display prices in the shop" says — whichever way you enter prices. If the two differ on your store, the update imports your products once more, and the next product sync updates their prices in Campaign Intelligence. A later change of these tax settings imports the products again.
* Changed: the store remembers an unsubscribe, a deletion or a spam complaint made in Smaily, in every contact sync mode. Until that person opts in again in the store (the checkout box, registration, My Account or a newsletter form), the store does not add them to Smaily or subscribe them again, and sends them no first-order email or cart reminder; the Event Log shows such a contact sync as skipped. After a personal-data erasure, the store keeps only a keyed fingerprint of the address, so it stays held back.
* Fixed: the store reads the unsubscribes made in Smaily in the form Smaily accepts. Earlier versions may not have read them back into the store at all. The store now acts only on opt-ins, unsubscribes, deletions and complaints, and ignores the other actions in Smaily's log; a read that Smaily refuses is reported in the connection health and tried again 15 minutes later, instead of being taken as "nothing new".
* New: while a Smaily marketing account is connected, the Smaily Connect menu ends with "AI assistant", and the plugin's Dashboard invites you to connect the Smaily MCP, so you can ask your AI assistant how your shop and campaigns are doing. Both open https://mcp.smaily.com/ in a new tab, where you sign in with Google; the plugin hands over nothing. "Connect" or "Not now" closes the invitation for you for good.
* New: each weekly contact refresh and each contact import leaves one summary row in the Event Log: when it ran, how many contacts it sent, how many Smaily refused, how many could not be read and how many an unsubscribe in Smaily held back. The Event Log heading now says how long events are kept (sent 30 days, failed 90 days) instead of "last 7 days".
* Improved (pre-release review): uninstalling the plugin also deletes the remembered Smaily unsubscribes; an unsubscribe stays remembered when its WordPress user is deleted or changes email address.
* Docs: the merchant guide describes the product prices, the remembered unsubscribes, the AI assistant and the Event Log summary rows.

= 3.30.0 =
* New: a "Notify me when it's back" button for stores connected to Campaign Intelligence. It is off by default: switch it on in Smaily Connect → Settings → Campaign Intelligence. Shoppers see it on an out-of-stock product only while your back-in-stock email is live in Campaign Intelligence. A logged-in shopper who gave newsletter consent asks with one click and finds their requests under My Account → Stock alerts; a guest types an email address. Change the texts in WooCommerce → Settings → Products → Inventory, and place the button with the new block or the [smaily_stock_alert] shortcode. If your firewall filters requests, let /wp-json/smaily-connect/v1/stock-alert through. The update refreshes the store's permalinks once so the new My Account page opens.
* New: a stock alert closes in My Account once the product can be ordered again.
* New: on a store with WooCommerce Memberships, Campaign Intelligence receives member prices — each product's price for each set of membership discount plans, and each customer's set of plans (never plan names or discount percentages). A product that a YITH Dynamic Pricing rule targets gets no member price. Changing a membership discount rule or plan restarts the products import, and the customers import when the plans change.
* Changed: on a WooCommerce Memberships store, the price sent to Campaign Intelligence is always the public price, never a logged-in member's discounted price.
* Changed: an order paid in another currency reaches Campaign Intelligence in the store's default currency when WooPayments, CURCY or Aelia Currency Switcher stored the exchange rate on the order. Without a stored rate, or with one that cannot be right, the order is sent as charged.
* Changed: the installation report names the merge tags of the extra order fields you chose for transactional emails, never their values.
* Improved (pre-release review): a guest's stock alert address that could not be sent within a day is deleted unsent; WordPress's personal data export and erasure include the membership price group; a stock alert request over the per-address limit leaves a line in the debug log.
* Improved: the release package no longer carries the empty vendor/bin folder.
* Docs: the merchant guide describes the button and its texts, and the real-IP setting a store behind a proxy or CDN needs.

= 3.29.0 =
* Changed: with the welcome email on, every newsletter tick in the store (at checkout, on registration and in My Account) starts the welcome email, whatever "Sync contacts to Smaily" says. When contact sync does not send that shopper to Smaily, the tick adds them to Smaily as a subscriber, and a shopper who unsubscribed earlier is subscribed again.
* Changed: one address gets at most one welcome email a day, and one connection address gets at most three welcome discount codes a day — the newsletter forms and the ticks in the store counted together. A later welcome from that address goes out without a code.
* Changed: unsubscribes made in Smaily reach the store every 15 minutes (before, once a day), while contact sync or the welcome email is on.
* Changed: a cancelled order that was never paid is no longer sent to Campaign Intelligence. A cancelled order that was paid, or that was already sent as a sale, is still sent.
* Changed: the storefront waits at most 3 seconds for Smaily's consent answer, and during a Smaily outage it stops asking for 2 minutes. Logged-in shoppers see no recommendations meanwhile.
* Changed: the "Open Campaign Intelligence" button opens only Campaign Intelligence links.
* Changed: the blocks are built with the current WordPress block tools. They need WordPress 6.6, which the plugin already requires.
* Improved: the plugin's admin pages load faster; the store totals they show are kept for 5 minutes.
* Fixed: the import panel stays correct when an import is started right after the page opens.
* Docs: the merchant guide lists the recommendation, replenishment and back-in-stock email fields.

= 3.28.0 =
* Changed: the Smaily order confirmation goes out once the order is paid (Processing or Completed) or put on hold for a bank transfer or cheque, never when the shopper presses "Place order". An unpaid or failed order gets none, and a paid On hold order gets no second one.
* Changed: while the Smaily order confirmation is on, it also replaces WooCommerce's own "Order on hold" email, so a bank-transfer shopper gets one confirmation. This applies to orders placed at the store's checkout; an order made in wp-admin or through the REST API keeps WooCommerce's own emails.
* Changed: amounts in Smaily emails read like "24.90 EUR", with tax. This changes how amounts look in emails you have already set up. The first-order email's `order_total` is now text with a currency code, and it is saved on the Smaily contact that way, so a segment that uses it as a number stops matching.
* Changed: the newsletter block, shortcode, widget and Elementor form send each signup through your store, which subscribes the contact in Smaily and starts the store's welcome email. The forms no longer choose a workflow of their own. On the update, if the welcome email has no workflow and your forms used exactly one, that workflow becomes the welcome email's and the welcome email is switched on — for every signup it covers (checkout, registration, My Account and the forms). The admin says so once.
* Changed: when the welcome email sends a discount code, a form signup gets one too, but at most three a day from one connection address; later welcomes from that address go out without a code.
* Changed: the invitation notice in the WordPress admin opens with "Smaily Connect: connect your store to Smaily …".
* New: every automated email carries Smaily's common email fields, such as the store name and address, the order number and the currency.
* New: the transactional emails list each fee of the order (`order_fee_name_N`, `order_fee_N`), and their tax and shipping are added up from the order's lines, so subtotal, fees and shipping add up to the total.
* New: in the transactional email settings, you can tick extra order fields (for example a company name or a field another plugin adds) to send in the transactional emails.
* New: on a TranslatePress store, the language a customer picked in their profile becomes their preferred language in Smaily.
* New: the Campaign Intelligence email settings show the shortest wait Campaign Intelligence keeps between two emails of a kind.
* Fixed: a one-cent error in the order subtotal on stores that enter prices with tax.
* Fixed: a refused Campaign Intelligence link to another Smaily account's store no longer leaves a connection behind in Campaign Intelligence.
* Updated to the Smaily Campaign Intelligence API contract v1.40.3.

= 3.27.0 =
* New: a Dashboard opens from the Smaily Connect menu. It shows the state of Smaily, Campaign Intelligence, browse tracking and background tasks, your automations, the latest events, and links to Settings, the Log, the setup and the User Guide.
* New: with one Smaily account per language, each contact goes to the Smaily account of its language, in the live sync and in the contact import. A contact whose language has no account goes to the fallback language's account.
* New: with one Smaily account per language, an unsubscribe made in any of the accounts reaches the store within a day, and a profiling objection made in a contact's own account stops its recommendations.
* New: on a multisite network, the setup and Settings warn when another site sends contacts to the same Smaily account with a different contact sync mode.
* Changed: the menu reads Dashboard, Initial setup, Settings and Log. The Event Log is now the Log page, and the setup's Finish button opens the Dashboard.
* Changed: the Estonian translation uses one term for the cookie banner, „küpsiste bänner“.
* Changed: the plugin icon draws the S in solid white.
* Fixed: under "All customers", a shopper who unsubscribed earlier and ticks the newsletter box at checkout is subscribed in Smaily again.
* Fixed: on a TranslatePress or Polylang for WooCommerce store, a customer with no preferred language gets the language of their latest order.
* Fixed: a queued Smaily sync whose account has incomplete saved credentials fails alone and no longer holds up the rest of the queue.
* Fixed: incomplete saved credentials of the main Smaily account no longer break recommendations, browse tracking or the My Account newsletter setting. The consent check falls back as it does when Smaily cannot be reached.
* Privacy: with one Smaily account per language, an unsubscribe in My Account reaches every account, a contact unsubscribed in one account is added to another one as unsubscribed, and a profiling objection in any account holds.
* Privacy: with one Smaily account per language, a contact unsubscribed in another account gets no first-order email and no abandoned-cart reminder.

= 3.26.0 =
* New: each Campaign Intelligence email has a Test mode switch and a Send test email button. While test mode is on, the email goes to test addresses only. You turn test mode off yourself, after a confirmation, and back on at any time. This replaces "Activate for real…".
* New: recommended products in the store show as a product grid on any theme, each with an add-to-cart button. A purchase through the button counts for the recommendation.
* Changed: the first-order email follows your contact-sync mode, like the abandoned-cart reminder. Under "Subscribers only" and "Checkout opt-in only" it goes only to customers who agreed to marketing. A contact unsubscribed in Smaily never gets it.
* Changed: a guest who ticks the newsletter box at checkout reaches Smaily in every contact-sync mode. The guest switch shows only under "All customers" and adds guest buyers who did not tick the box.
* Changed: replacing a saved Smaily account asks first and removes the workflows chosen for that account. Choose them again for the new account.
* Changed: Settings stays open when the Smaily connection test fails, with a notice on top.
* Changed: the subdomain field takes only your Smaily account name. A pasted account address is shortened to it.
* Changed: the contact import says how many contacts Smaily refused, and the Event Log shows the reason for each one.
* Fixed: Campaign Intelligence gets each customer's language by the same rule as the Smaily contact sync, not from the WordPress profile language.
* Fixed: product views and cart events of a variable product are sent under a variation, so Campaign Intelligence matches them to the product.
* Fixed: a retried newsletter subscription never marks a shopper subscribed again after a newer unsubscribe reached Smaily.
* Fixed: in the setup wizard with one Smaily account per language, a tested fallback-language account opens the Connect step.
* Fixed: Test connection reuses the stored password of a subdomain saved with a capital letter.
* Privacy: deletion and opt-out requests to Campaign Intelligence are queued and sent in the background, within its limit. A failed request is sent again, never dropped.
* Privacy: the personal-data export lists back-in-stock requests and customer identifiers held in Campaign Intelligence.
* Updated to the Smaily Campaign Intelligence API contract v1.37.2.

= 3.25.0 =
* New: Try Intelligence free. A store with a connected Smaily account can start Campaign Intelligence from the plugin, without asking Smaily for a setup link. The button appears when Smaily opens the self-service start; until then the banner offers Contact Smaily.
* New: a Campaign Intelligence banner on the Campaign Intelligence tab, the setup wizard's step 4 and on top of Settings, where it can be dismissed for 30 days. When the Smaily package has no API access, it says so and links to your Smaily account.
* New: a store with no connected Smaily account sees a Smaily invitation banner on the Dashboard and on the setup wizard's first step. Dismissing it hides it, and the one-line notice on other screens, for 90 days.
* New: while Campaign Intelligence is connected, its tab tells you how to show recommended products in the store: the Smaily Recommendations block or the `[smaily_recommendations]` shortcode.
* Fixed: product descriptions in the product RSS feed show their formatting in the email instead of HTML code, and product titles show quotes and ampersands as characters.
* Fixed: profile fields that a developer adds to the My Account registration form are saved for the new customer.
* Fixed: a newsletter form on a page whose address holds spaces or special characters, such as Estonian letters, returns the subscriber to that page.
* Fixed: the RSS feed Limit field in the Integrations step never shows more than 100, the most the feed lists.
* Fixed: the debug log and a stored error no longer include the database's own error text.
* Changed: the admin screens use the React that WordPress already loads, so the plugin's admin download is smaller.
* Changed: the product RSS feed's dates use the standard RSS format with a four-digit year and a time zone.
* Updated to the Smaily Campaign Intelligence API contract v1.34.0.

= 3.24.1 =
* Security fix: the My Account → Account details form and the user profile in wp-admin show only the profile values of the user being edited. This fixes a reported information-disclosure issue, where a logged-in user could see another user's values.
* Security fix: the Elementor Pro form action's "Other fields" list shows field names as plain text.
* Security fix: the product RSS feed never lists password-protected products.
* Changed: the product RSS feed lists at most 100 products. A feed address that asks for more lists 100. The Limit field in the Integrations step now goes from 1 to 100 (it went to 250).
* Security fix: the newsletter block's button accepts only real colours, widths and corner sizes.
* Security fix: an admin notice can be dismissed only by a user who can see it.
* Security fix: the newsletter forms' default return address always uses the store's own address.

= 3.24.0 =
* New: several shops can share one Campaign Intelligence store. Each shop's connection puts its own code prefix in front of the product and order codes it sends, so shops that number them alike do not overwrite each other. A shop that joins a store with several shops must run 3.24.0 before its setup link is used. Existing stores send what they sent before.
* New: the payment reminder, a transactional email to a shopper who placed an order at the checkout and left it unpaid at the payment step, with a link to pay, after the delay you set.
* New: a store with no connected Smaily account sees a notice that invites it to connect one or to sign up. It can be dismissed for 90 days.
* Improved: a newsletter box ticked on the block checkout counts for the abandoned-cart reminder at once, before the order is placed.
* Fixed: on the classic checkout, the abandoned-cart reminder goes to the email address the shopper typed or corrected last.
* Fixed: an abandoned-cart cutoff time over 1425 minutes, which could never send a reminder, is refused when you save it.
* Fixed: an order with no billing email is skipped instead of failing in Campaign Intelligence on every retry.
* Fixed: old queue records are cleaned up in steps until none are left, and records from a history import are kept 7 days instead of 30. A queue table left oversized by the 3.21.0 import loop empties soon after the update.
* Privacy: the personal-data export lists the shopper's bookings and visits held in Campaign Intelligence.
* Updated to the Smaily Campaign Intelligence API contract v1.33.0.

= 3.23.0 =
* Fixed: one product that cannot be loaded no longer stops the products import. That product fails alone, and the rest are sent.
* Fixed: the nightly product list lists a product it cannot load as out of stock and sends the rest. When more than 20% of the products cannot be loaded, that night's list is not sent, and the Event Log says why.
* Fixed: a failing background database update no longer stops other plugins' background jobs. The import cards say so when the update is incomplete.
* Fixed: on a TranslatePress store, the per-language workflows are found, and abandoned-cart reminders go out in the shopper's storefront language.
* Improved: an import card shows an error when the import's state cannot be read from the database.
* Improved: the contact import lists the customers whose stored data cannot be read apart from the customers Smaily refused.
* Fixed: Edit design works in a browser that blocks third-party cookies, such as Safari. The window asks before it closes over unsaved changes.
* Updated to the Smaily Campaign Intelligence API contract v1.31.0.

= 3.22.0 =
* New: on a WPML or Polylang store, an abandoned-cart reminder goes out in the storefront language of the shopper's last cart change, guests included.
* Changed: the plugin adds only the newsletter box to the checkout and My Account forms. Phone, gender and birthday stay on the user profile in wp-admin.
* New: while a Smaily account is connected, the plugin sends Smaily an installation report: versions, accounts, switched-on features and whether each connection works. No customer or order data.
* New: Settings shows the installed plugin version.
* New: on an https admin, Edit design opens the email design page in a window over the admin.
* Improved: when a history import stops, Campaign Intelligence is told how far it got and why.
* Improved: Import now never starts a second run of an import that is already running.
* Improved: a product, customer or order that cannot be prepared for Campaign Intelligence fails alone, and the rest are sent. The contact import skips such a contact.
* Fixed: a setup link for another Smaily account's Campaign Intelligence store is refused.
* Fixed: a contact whose stored gender is Female now syncs to Smaily as Female (it was sent as Male).
* Privacy: logs, stored errors and the admin keep only error codes, never the message text from Smaily or Campaign Intelligence, which can name a customer.
* Privacy: the personal-data export and erasure also find the orders of the customer's account placed under an older address.
* Developer: new action hooks `smaily_connect_smaily_api_result` and `smaily_connect_engine_api_result` after each Smaily and Campaign Intelligence answer.
* Updated to the Smaily Campaign Intelligence API contract v1.29.0.

== Upgrade Notice ==

= 3.33.0 =
Without Campaign Intelligence, your store can send its own back-in-stock email to logged-in shoppers and guests, with an optional discount code; the button switch moves onto the back-in-stock card in Settings → WooCommerce.

= 3.32.0 =
Campaign Intelligence gets each WPML translation's own product link and the sale prices that start or end (your products are sent once more after the update), and the RSS feed lists up to 250 products.

= 3.31.0 =
Campaign Intelligence gets prices as your shop shows them (one products import may run). Unsubscribes made in Smaily are read correctly and remembered in every contact sync mode, and an AI assistant link is added.

= 3.30.0 =
Adds an optional "Notify me when it's back" button for Campaign Intelligence stores (off by default), member prices for WooCommerce Memberships stores, and orders sent in the store's default currency.

= 3.29.0 =
With the welcome email on, every newsletter tick in the store now starts it and subscribes the shopper in Smaily, whatever contact sync says. Unsubscribes made in Smaily reach the store every 15 minutes.

= 3.28.0 =
The order confirmation now goes out once the order is paid or put on hold, not at "Place order". Amounts in Smaily emails now read like "24.90 EUR". The newsletter forms lose their own workflow and start the store's welcome email instead.

= 3.27.0 =
Adds a Dashboard, which the Smaily Connect menu now opens; the Event Log is now the Log page. With a separate Smaily account per language, contacts now go to their language's account, and an unsubscribe holds in every account.

= 3.26.0 =
Connected to Campaign Intelligence? Run the Customers import once (Import now) so customer languages reach it. Campaign Intelligence emails get a Test mode switch: you turn test mode off yourself. The first-order email now follows your consent mode.

= 3.25.0 =
Adds Try Intelligence free and new Smaily and Campaign Intelligence banners, and the product RSS feed shows description formatting instead of HTML code.

= 3.24.1 =
Security release: fixes a reported issue where a logged-in user could see another user's profile values, and hardens the product RSS feed and the newsletter forms. Update now.

= 3.24.0 =
Several shops can share one Campaign Intelligence store: a shop that joins a store with several shops must run 3.24.0 before its setup link is used. Adds a payment reminder for orders left unpaid at the payment step. Existing connections send what they sent before.

= 3.23.0 =
One product that cannot be loaded no longer stops the products import or the nightly product list. Edit design works where the browser blocks third-party cookies, such as Safari. TranslatePress stores send abandoned-cart reminders in the shopper's language.

= 3.22.0 =
Abandoned-cart reminders follow the shopper's storefront language on WPML and Polylang stores. The checkout and My Account forms get only the newsletter box. A connected Smaily account gets an installation report with no customer data.

== Screenshots ==

1. Contact synchronisation — choose which contacts and customer fields are sent to Smaily.
2. Signup forms — collect subscribers through shortcode, Gutenberg, Elementor, the classic widget or Contact Form 7.
3. WooCommerce automations — connect welcome, first-order and abandoned-cart events to Smaily workflows.
4. Transactional emails — send order and shipping confirmations and a follow-up email through a separate Smaily Transactional account.
5. Product RSS feed — configure which WooCommerce products are loaded into Smaily email templates.
6. Campaign Intelligence connection — manage the engine connection and import existing products, customers and orders.
