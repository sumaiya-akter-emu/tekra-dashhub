=== Tekra DashHub ===
Contributors: sumaiyaakteremu
Tags: dashboard, forms, bookings, fluent forms, bookly
Requires at least: 6.2
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

An administrator portal that lists the forms and booking types from your form and booking plugins, with entry counts and quick links.

== Description ==

Tekra DashHub gives site administrators one clean, branded page that shows the forms and booking types created in the form and booking plugins already installed on the site. For each form or booking type it shows the name, who created it, the creation date and the total number of entries or bookings, plus a button that opens the full records in the original plugin.

The portal is available on its own URL (`yoursite.com/tekra-dashhub/` by default) or inside any page with a shortcode.

**Access:** the portal is visible to logged-in administrators only (users with the `manage_options` capability). Anyone else sees a customizable "Restricted Access" screen.

= Features =

* **Standalone portal page** at a URL slug you can change, with a live preview of the new address.
* **Shortcode:** embed the portal in a page or post with `[tekra_dashhub]`.
* **Forms and Bookings tabs** with search, so you can find a form or booking type quickly.
* **Live data:** figures are read from your form and booking plugins on every page load. Nothing is cached by this plugin.
* **Branding options:** logo height, primary color, header colors, navigation colors, page titles and section descriptions.
* **Profile card:** show a name, role, email, avatar, location and join date, pulled from the WordPress user, set manually, or mixed.
* **Customizable Restricted Access screen:** title, message, icon, colors, and optional "Log In" and "Back to Home" buttons.
* The All tab shows a short preview, with View All buttons for the full lists.

= Supported plugins =

Form plugins: Fluent Forms, Ninja Forms, Formidable Forms and Gravity Forms.

Booking plugins: FluentBooking and Bookly.

Tekra DashHub does not include any of these plugins. Install and activate the ones you use, then choose them in **Tekra DashHub > System Configuration**. Only one form plugin and one booking plugin are shown at a time.

Tekra DashHub is an independent plugin and is not affiliated with, endorsed by, or sponsored by Fluent Forms, Ninja Forms, Formidable Forms, Gravity Forms, FluentBooking or Bookly. All product names are trademarks of their respective owners.

= Privacy =

* Tekra DashHub does not connect to any external service, load remote fonts or scripts, set cookies, or track visitors. If your site shows WordPress avatars, the settings page may display your Gravatar image, as WordPress does elsewhere in the admin.
* It only reads data that your form and booking plugins already store in your WordPress database. It does not change or delete that data.
* Its own settings are stored in one option (`tekra_dashhub_settings`), which is removed when you delete the plugin.

Developed by [Sumaiya Akter](https://profiles.wordpress.org/sumaiyaakteremu/) at [Tekrawab](https://tekrawab.com), a studio that builds WordPress systems for service businesses.

== Installation ==

1. Upload the `tekra-dashhub` folder to `/wp-content/plugins/`, or install the plugin from **Plugins > Add New**.
2. Activate it through the **Plugins** menu.
3. Make sure at least one supported form or booking plugin is active.
4. Go to **Tekra DashHub** in the admin menu and choose your form plugin and booking plugin.
5. Open your portal at `yoursite.com/tekra-dashhub/`, or add `[tekra_dashhub]` to a page.

== Frequently Asked Questions ==

= Who can see the portal? =

Only logged-in administrators. Visitors and other user roles see the Restricted Access screen.

= Does it show the actual form entries? =

No. It shows a summary of each form or booking type (name, creator, date and total count) and a button that opens the entries inside the original plugin.

= Which form and booking plugins are supported? =

Four form plugins: Fluent Forms, Ninja Forms, Formidable Forms and Gravity Forms. Two booking plugins: FluentBooking and Bookly. You need to install them separately. Only the plugins listed here are shown in the portal. For the plugin you select, the portal shows the 20 most recent forms (or booking types) on your site. Older ones can be opened in the original plugin.

= How do I change the portal URL? =

Go to **Tekra DashHub > Advanced & Embed**, enter a new slug under "Portal URL Slug" and click "Save Portal URL". Leave the field empty to go back to the default (`tekra-dashhub`).

= Can I embed the portal in a page? =

Yes. Add the shortcode `[tekra_dashhub]` to any page or post. Remember that only logged-in administrators will see the content.

= Does it slow down my site? =

Data is only requested when an administrator opens the portal or the settings page. Scripts and styles load only on the portal page, on pages that use the shortcode, and on the plugin's settings page.

= What happens to my data if I delete the plugin? =

The plugin's settings are removed on uninstall. Your forms, entries and bookings stay untouched because they belong to your form and booking plugins.

== Screenshots ==

1. System Configuration: choose your form and booking plugins.
2. Appearance & Profile: branding, titles and profile card options.
3. Advanced & Embed: portal URL with live link preview and shortcode.

== Changelog ==

= 1.0.0 =
* Initial release.
