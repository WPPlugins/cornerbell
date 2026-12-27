=== Cornerbell – Floating Chat and Call Buttons ===
Contributors: nadeemfarooqi
Tags: whatsapp, click to call, floating button, contact button, woocommerce
Requires at least: 6.7
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Floating WhatsApp, call, SMS and email buttons, plus Order on WhatsApp for WooCommerce. Small, private, and every option is free.

== Description ==

Visitors who want to talk to you should not have to hunt for your number. Cornerbell puts contact buttons in the corner of every page: WhatsApp chat, phone call, text message, email, Telegram, Messenger or any link you like. If your site already has a live chat, its button joins the same group, so the corner holds one tidy set of buttons, not two. On WooCommerce stores, shoppers can also send their order to you on WhatsApp.

Everything is free. There is no paid version, no account to create and no "powered by" link.

= Small and fast =

* No jQuery, no libraries, no fonts and no images: the icons are drawn in the page.
* About 6 KB of CSS and JavaScript together (gzipped), loaded only on pages that show the buttons. The order script (about 3 KB) loads only where an order button is shown, and the live chat script (about 2 KB) only where a live chat button is shown.
* The buttons are plain links, so they work with JavaScript turned off and with page caches. Office hours, delays and the live order details are worked out in the visitor's browser.
* Cornerbell loads nothing from other servers and sets no cookies.

= Buttons =

* WhatsApp, phone call, text message (SMS), email, Telegram, Messenger and custom links. Use up to 12 buttons, in any order.
* Each button has its own text, its own colours (button, icon and hover), its own devices (computers, tablets, phones) and can follow your office hours or not.
* Numbers from over 220 countries and territories: pick the country and type the number the way you dial it at home ("050 123 4567", "07911 123456", "(555) 123-4567"), or with + and the country code. Cornerbell checks it and saves it in international format. Numbers typed with Arabic or Persian digits work too.
* Live chat: one button that opens the chat you already use, next to your other buttons. Cornerbell knows Tawk.to, Crisp, Tidio, LiveChat, Zendesk, Intercom, HubSpot, Brevo Conversations, JivoChat, Smartsupp, Chatwoot, Freshchat, Zoho SalesIQ, Olark, Chaport and Drift: pick yours from the list. It can hide that chat's own bubble, so visitors see one group of buttons.
* Any other chat: give the chat's own button (a CSS selector, such as `#chat-button`) and the Cornerbell button presses it for the visitor.
* A ready message is typed in for the visitor on WhatsApp, text message and email (they can change it before sending), with `{page_title}`, `{page_url}`, `{site_name}` and, on product pages, `{product_name}`, `{product_price}`, `{product_sku}`.

= Order on WhatsApp (WooCommerce) =

All of these are off until you turn them on:

* **Product pages**: an "Order on WhatsApp" button before or after Add to cart, or instead of it for stores that take orders by chat. The message lists the product, the options the shopper chose (size, colour and so on), the quantity, the price each, the line total, the SKU and the product link, and it updates as the shopper changes options or quantity. On products with options the button waits until a choice is made, and it says so when the chosen option is out of stock. Products that are out of stock get no order button.
* **Shop and category pages**: a small order button under each product (classic shop pages and the WooCommerce product blocks).
* **Cart** (classic cart and the Cart block): "Send my order on WhatsApp" with every item, its options and quantity, line prices, subtotal, coupon discounts, shipping and total. With the Cart block, changes in the cart are included without reloading the page.
* **Checkout** (classic and the Checkout block): the same, plus the customer's name, phone and address as typed in the checkout form.
* Your own message templates for product orders, cart orders and the line used for each item, with a live preview. A line whose tags are all empty (such as "Discount: {discount}" without a coupon) is left out.
* WhatsApp-only store: hide WooCommerce's own Add to cart in the shop grid (only on products that show an order button), "Proceed to checkout" in the cart and the mini cart, or "Place order" on the checkout page. Each one is a separate choice and off by default. Hiding "Place order" means customers cannot pay online.
* In shop grids the order button lines up with the card's own Add to cart, and in narrow cards it takes less space at its sides, then leaves out its icon, so its text stays on one line.
* Per product: hide the order button, use another WhatsApp number or another button text.
* "Ask about this product" button, as a lighter option.
* The order buttons look like your theme's own buttons: the same corners, font, size and colours as Add to cart and Proceed to checkout (in block themes, classic themes and the Cart and Checkout blocks). Or click Match my store to copy your shop's Add to cart buttons exactly, or use the Cornerbell pill, or your own style (see "Order and in-page buttons" below).

Orders sent this way arrive as WhatsApp messages; they are not saved as WooCommerce orders.

= Team: several WhatsApp contacts =

Sales, support, accounts or a person per language: add up to 10 contacts, each with a photo (from your media library), a name, a second line, their own number, their own hours, and optionally only on certain pages (for example the sofa expert only on sofa pages). The WhatsApp button then opens a short list and the visitor picks who to talk to.

= Look =

* Six positions: bottom, middle or top, on the right or left (follows right-to-left languages such as Arabic).
* Separate distances from the side and from the top or bottom for computers and for phones.
* Size from 36 to 80 pixels; circle, rounded or square buttons; shadow on or off; layer (z-index) for themes with their own floating elements.
* Text beside the button, text and icon in one pill, or icon only, chosen separately for computers and phones.
* Three layouts: all buttons always showing; one button first, which unfolds the others when clicked; or one button that opens a list.
* Buttons one above the other, or side by side in a row (the text of a button then shows when a visitor points at it).
* The one button has your own text, icon and colour, and opens on a click, when the pointer is over it, or starts open until the visitor closes it.
* Entrance animation (fade, slide or pop), attention pulse (a few times or every few seconds) and a greeting bubble that appears after a delay. Visitors who turned off animations on their device see no motion.
* A live preview in the settings shows your buttons as a computer or a phone would.

= Order and in-page buttons =

The order buttons and the buttons of the blocks and the shortcodes have their own style settings:

* Match my store: one click opens one of your product pages and your shop page in the background, copies the look of your own Add to cart buttons (colours, hover colours, corners, border, font, size, letter spacing, and the shop grid's own look and phone sizes) and fills in the settings, with a live preview. Nothing leaves your site. The copy uses none of your theme's button styles, so a theme that forces its own button colours cannot change it.
* Other styles: match my theme's buttons (the default), the Cornerbell pill, or custom: your theme's buttons with your own corner radius (0 for square), border width, text size and weight, capital letters and height.
* Colours: WhatsApp green, your theme's button colours, or your own background, text, hover and border colours.
* Full width on the product page, in the shop grid, the cart and the checkout, each on its own.
* The icon before or after the text, or no icon.
* A live preview shows the order button next to a sample of your theme's Add to cart button.

= Display rules =

* "Show only on" and "Never show on", each with: pages, posts and products picked by search; whole post types; categories, tags, product categories and product tags (sub-categories included); page addresses that contain a piece of text; and special pages (front page, blog, archives, search, 404, shop, product pages, cart, checkout, my account).
* Devices: computers, tablets and phones.
* Visitors: everyone, only visitors who are not logged in, or only logged-in users (optionally only some roles).
* Show after a number of seconds or after scrolling part of the page.
* In the editor, each page, post and product has a small box to hide the buttons there or use a different WhatsApp number.
* When Google's reCAPTCHA badge, a theme's phone toolbar or a floating language switcher (TranslatePress, GTranslate, Weglot) sits in the same corner, the buttons move up above it. On phones they step aside while the visitor is typing in a form.

= Office hours =

Set hours for each day of the week (closing after midnight is fine), your timezone, and dates you are closed. Outside office hours, the buttons that follow the hours are hidden, or kept with the time you are back ("Back Mon 9:00") or with your own offline message. Team contacts can follow the office hours, their own days and times, or be always available. To keep only the call button after hours, let the other buttons follow the hours.

= Clicks =

* If Google Analytics 4 or Google Tag Manager is already on your site, each click sends one `cornerbell_click` event with the button type, the team contact and where it was clicked (floating button, page button, product order or cart order). Cornerbell loads neither of them.
* Optional click counts on your own site: a daily number per button type, kept for 90 days and shown in the Clicks tab. Nothing about the visitor is stored. Off by default.

= Tools =

Build a shortcode for a custom button (see "Buttons inside your content" below), export all settings to a file, import them on another site, or reset everything to the defaults.

= Buttons inside your content =

* The "Chat and Call Buttons" block, or the shortcode `[cornerbell]`, shows your saved buttons as normal buttons on a contact page or in a product description. Options: `[cornerbell show="all"]`, `[cornerbell show="whatsapp,email"]`, `align="center"`.
* The "Custom Contact Button" block, or the shortcode `[cornerbell_button]`, puts one button anywhere with its own text, number, message and look. `[cornerbell_button label="Ask about bulk pricing"]` goes to your saved WhatsApp number; `[cornerbell_button type="call" to="+44 20 7946 0958" label="Call our London office"]` has its own number.
* Types: `whatsapp`, `call`, `sms`, `email`, `telegram`, `messenger` and `link`. `to` is the number, email address, username or web address; leave it out and the button uses the one saved in the Buttons tab. `message` is the ready message, with the same tags as above (`\n` starts a new line), and `subject` is the subject of an email.
* The look of that one button: `style` (theme, match, pill or custom), `color`, `text_color`, `hover_color`, `hover_text_color`, `border_color`, `border`, `radius`, `size`, `height`, `weight`, `uppercase`, `full_width`, `icon`, `icon_position`, `align` and `class`. Whatever you leave out follows the Look tab. `hours="no"` keeps a button outside your office hours, and `new_tab` is for link buttons.
* On WooCommerce stores, `[cornerbell_order]` puts the order button where you want it: on a product page it orders that product, `[cornerbell_order product="123"]` orders that product from any page, and `[cornerbell_order cart="yes"]` sends the cart. It takes `label` and the same look options.
* You do not have to type any of this. The Shortcode builder in the Tools tab has a field for every option, shows the button as you go, and copies the finished shortcode with one click.

= Accessible and translation-ready =

Real links and buttons with readable names, a visible focus ring, keyboard support (Escape closes the lists), and good contrast in the default colours. Ready for translation, and tested in Arabic.

== External services ==

Cornerbell does not contact any outside server. It only creates links:

* **WhatsApp** (by WhatsApp LLC / Meta). WhatsApp buttons and order buttons link to `https://wa.me/` followed by your number and the ready message or order. Nothing is sent when a page loads. Only when a visitor clicks does their browser open that link, which gives WhatsApp your number and the message text: the page title and link if you use those tags, or the order details (products, options, quantities, prices, totals, and on the checkout the name, phone and address the customer typed), plus what any website receives from a browser, such as the visitor's IP address. WhatsApp terms: https://www.whatsapp.com/legal/terms-of-service and privacy policy: https://www.whatsapp.com/legal/privacy-policy
* **Telegram**. Telegram buttons link to `https://t.me/` followed by your username, only when clicked. Terms: https://telegram.org/tos and privacy policy: https://telegram.org/privacy
* **Messenger** (by Meta). Messenger buttons link to `https://m.me/` followed by your Page's username, only when clicked. Terms: https://www.facebook.com/legal/terms and privacy policy: https://www.facebook.com/privacy/policy
* **Phone calls, text messages and email** are `tel:`, `sms:` and `mailto:` links handled by the visitor's own device. No service is involved.
* **Live chat services** (Tawk.to, Crisp, Tidio, LiveChat, Zendesk, Intercom, HubSpot, Brevo, JivoChat, Smartsupp, Chatwoot, Freshchat, Zoho SalesIQ, Olark, Chaport, Drift or another one). Cornerbell does not load or contact any of them by itself and sends them nothing. A Live chat button only gives a command, in the visitor's browser, to a chat that you have put on your site yourself (with that service's own plugin or code). That chat runs under its service's own terms and privacy policy, which you will find on its website.
* **Google Analytics / Google Tag Manager**: Cornerbell loads neither. If your site already has them, a click adds one event to them, which they send to Google under your own Google settings.
* **Your own site**: when click counting is turned on, a click sends a short request to your own site (`/wp-json/cornerbell/v1/click`) with the button type only.

== Installation ==

1. Install and activate the plugin.
2. Go to Settings > Cornerbell.
3. On the Buttons tab, choose your country, type your WhatsApp number and your phone number, and save.

The buttons appear on your site as soon as a number is saved. Everything else is optional.

== Frequently Asked Questions ==

= How do I make the order buttons look like my shop's buttons? =

Go to Settings > Cornerbell > Look and click "Match my store" in "Order and in-page buttons". It copies your Add to cart button from one of your product pages, fills in the settings and shows a preview. Click Save Changes to keep it. If your theme changes later, click it again. To copy a different button, open "Copy from another page" and give the address of a page on your site.

= Do I need a WhatsApp Business account? =

No. Any WhatsApp number works, personal or Business.

= What happens on a computer? =

The WhatsApp button opens WhatsApp's page, which offers the WhatsApp app for computers or WhatsApp Web. The call button opens the computer's calling app (such as FaceTime with an iPhone, or a softphone). You can show any button on phones and tablets only.

= Does it slow down my site? =

It adds one small CSS file and one small script (about 6 KB together, gzipped), no jQuery, and no requests to other servers. Pages that show no buttons load nothing.

= I already have a live chat. Will there be two bubbles in the corner? =

No. Add a Live chat button (Buttons tab), pick your chat from the list and keep "Hide the chat's own bubble" ticked. Your chat then opens from the Cornerbell button, which sits with your other buttons in a column, in a row, or folded behind one button. JivoChat has no command to hide its bubble, so that one stays. With Brevo, the bubble comes back after a visitor has opened the chat, until they open another page.

= My chat is not in the list. Can I still add it? =

Yes, when the chat's own button is part of your page. Choose "Another chat (not in this list)" and give the CSS selector of that button, for example `#chat-button`. The Cornerbell button then presses it for the visitor, and can hide it.

= Does it work with page caches? =

Yes. The buttons are plain HTML; office hours, delays and live order details are worked out in the browser. After you save the settings, Cornerbell clears the page cache of LiteSpeed Cache, WP Rocket, W3 Total Cache and WP Super Cache, so a changed number shows straight away. For other caches, clear them yourself after changing a number.

= Are orders sent on WhatsApp saved in WooCommerce? =

No. The shopper's WhatsApp opens with the order typed in, and you agree the payment and delivery in the chat.

= Does it set cookies or collect data? =

No cookies, and nothing about visitors is stored. The settings are kept in one row of your database (the `cornerbell_settings` option); click counts, if you turn them on, in another (`cornerbell_clicks`, numbers per day and button type, 90 days); the editor box saves small values on the pages and products where you use it. The greeting bubble, and the one button when it is set to start open, remember that they were closed in the browser tab's session storage until the tab is closed. A suggested paragraph for your privacy policy is in Settings > Privacy.

= Can I hide the buttons on some pages? =

Yes: use "Never show on" in the Display rules tab, or tick "Hide the floating buttons on this page" in the page editor.

= Can I put a button with its own text or number inside a page? =

Yes. Go to Settings > Cornerbell > Tools, fill in the Shortcode builder and paste the shortcode it gives you into the page. In the block editor you can add the "Custom Contact Button" block instead. For example, `[cornerbell_button label="Ask about bulk pricing" radius="0"]` makes a square button that opens a chat with your saved WhatsApp number.

= How do I track clicks in Google Analytics? =

Keep "Send a cornerbell_click event" on (Clicks tab). In Google Analytics, the event `cornerbell_click` appears under Events, with `cornerbell_channel`, `cornerbell_contact` and `cornerbell_place`. Mark it as a key event and register those as custom dimensions to see them in reports.

= What is removed when I delete the plugin? =

The settings, the click counts and the per-page and per-product values, unless you untick "Remove all Cornerbell settings and counts when the plugin is deleted" in the Tools tab.

= Where is the source code of the minified files? =

`assets/cornerbell.min.css`, `assets/cornerbell.min.js`, `assets/cornerbell-order.min.js` and `assets/cornerbell-chat.min.js` are made from `assets/cornerbell.css`, `assets/cornerbell.js`, `assets/cornerbell-order.js` and `assets/cornerbell-chat.js`, which are included in the plugin. With `SCRIPT_DEBUG` on, the plugin loads the readable files.

== Screenshots ==

1. A product page: the floating buttons and the "Order on WhatsApp" button.
2. On a phone: icons only, one tap to chat or call.
3. The team list: visitors choose who to talk to, and see when a contact is back.
4. Buttons tab: any number of buttons, each with its own colours, devices and office hours, with a live preview.
5. Look tab: six positions, sizes, shapes, text styles, layouts (column, row, or one button that unfolds), motion and greeting.
6. Display rules: show only on, or never on, pages, products, categories, addresses and special pages.
7. Office hours for each day, holidays and what happens after hours.
8. Order messages with a live preview.
9. The cart order on WhatsApp, with options, coupon, shipping and total.
10. Chat and call buttons inside a page, with the block or the shortcode.
11. Order and in-page buttons: Match my store copies your shop's own buttons, or pick the theme's, the pill or your own style, with a live preview.
12. The Shortcode builder: make a custom button, see it, and copy its shortcode.
13. A Live chat button next to chat and call: pick your chat, hide its own bubble, and show the three in a row.

== Changelog ==

= 1.0.0 =
* First release: floating chat, call, SMS, email, Telegram, Messenger and link buttons; team list; office hours; display rules; Order on WhatsApp for WooCommerce; buttons inside your content with two blocks and three shortcodes, a Shortcode builder for custom buttons, Match my store, which copies your shop's own Add to cart buttons, and options to hide WooCommerce's own buttons for WhatsApp-only stores.

== Upgrade Notice ==

= 1.0.0 =
First release.
