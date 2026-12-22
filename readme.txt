=== Inseamly Size Charts for WooCommerce ===
Contributors: iglomart
Tags: size chart, size guide, woocommerce, clothing, fashion
Requires at least: 6.5
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPL-2.0-or-later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Clear size charts on your product pages, with a cm/inch switch, US/UK/EU sizes and 30 ready-made templates.

== Description ==

Help your shoppers pick the right size the first time.

Inseamly adds a "Size guide" link above the add-to-cart button on your product pages. Shoppers open a clean popup or side drawer with your size chart.

**For your shoppers**

* Switch between centimeters and inches
* Show only the sizes they know, such as US, UK or EU
* Works on phones

**For you**

* 30 ready-made templates for women, men, kids, shoes, accessories and pets
* Edit charts like a spreadsheet, or paste from Excel or Google Sheets
* Show a chart on all products, or on the products, categories, tags and brands you choose
* Change the link text, style and color
* Import and export charts as CSV
* Button and label texts in English, German, French, Spanish, Italian, Dutch and Portuguese

Inseamly is an online service made by IGLOMART LLC. You connect your store with one click and create your charts at [Inseamly](https://inseamly.app); this plugin shows them in your store. There is no account to fill in.

The free plan includes 3 size charts. Larger plans of the service are planned.

== Installation ==

1. Install and activate the plugin. WooCommerce must be active.
2. Go to **WooCommerce > Size charts** and click **Connect my store**.
3. Click **Open size charts**. Inseamly opens in a new tab.
4. Click **Create size chart**, choose a template, choose where it shows and save.
5. Open a product page. The "Size guide" link is above the add-to-cart button.

== Frequently Asked Questions ==

= Why is there no size guide on a product? =

The link only appears when a live chart matches the product. In Inseamly, use "Which chart shows on a product?" on the Size charts page to check. The link also doesn't appear automatically on products that are out of stock, because they have no add-to-cart form.

= Can I put the size guide somewhere else? =

Yes. Put the shortcode `[inseamly_size_guide]` in your product page template, or set a position in Inseamly under Storefront settings.

= Does it work on a local test site? =

No. Inseamly has to reach your site over the internet to list your products.

= What happens when I delete the plugin? =

The size guides disappear from your store. Your charts are deleted from Inseamly after 30 days.

== Screenshots ==

1. The size guide on a product page.
2. Edit your size chart like a spreadsheet.
3. Choose which products get each chart.
4. Start from 30 ready-made templates.
5. Connect your store with one click.

== External services ==

This plugin connects to the Inseamly service, made by IGLOMART LLC. The service stores your size charts and gives them to your product pages. Nothing is sent before you click **Connect my store**.

* **When you connect:** your store's name and web address, and a key that lets Inseamly read your product names, categories, tags and brands.
* **When you open your size charts:** your WordPress user ID, to sign you in.
* **When you choose products for a chart:** Inseamly asks your site for product names, categories, tags and brands.
* **When a shopper opens a product page:** the shopper's browser asks Inseamly for the size chart. It sends the product's ID, categories, tags and brand, and the page language and country setting. Like any web request, it includes the shopper's IP address, which Inseamly does not store. Inseamly sets no cookies on your store.
* **When you disconnect or delete the plugin:** Inseamly is told to stop and later delete your data.

[Terms of use](https://inseamly.app/terms), [privacy policy](https://inseamly.app/privacy/woocommerce)

== Changelog ==

= 1.0.0 =
* First version.
