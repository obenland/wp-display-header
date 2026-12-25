# WP Display Header
Contributors: obenland
Tags: header image, custom header, display header, dynamic, posts
Donate link: https://www.paypal.com/cgi-bin/webscr?cmd=_s-xclick&hosted_button_id=MWUA92KA2TL6Q
Requires at least: 3.2
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 11
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Select a specific header or random header image for each content item or archive page.

## Description

This plugin lets you specify a header image for each post, page, custom post type or archive page individually, from your default headers and custom headers.

It adds a meta box in the post edit screens with the header selection and a settings field in the edit profile and each taxonomy edit screen.
If no specific header is specified for a post it will fall back to the default selection.
There is no change of template files necessary as this plugin hooks in the existing WordPress API to unfold its magic.

Thanks to Erik T. for the idea to this plugin!

## Installation

1. Download WP Display Header.
2. Unzip the folder into the `/wp-content/plugins/` directory
3. Activate the plugin through the 'Plugins' menu in WordPress


## Frequently Asked Questions

### What do I need in the `header.php` file to make the plugin work seamlessly?
To make it work in your `header.php` file all you need is a `header_image()` call like so:

`<img src="<?php header_image(); ?>" width="<?php echo get_custom_header()->width; ?>" height="<?php echo get_custom_header()->height; ?>" alt="" />`

See TwentyTwelve's `header.php` for reference.


### Plugin Filter Hooks

**wpdh_get_headers** (*array*)
> All header images to choose from, both the ones that come with the theme and the uploaded ones. The Random option also picks from them. Each is an array with a `url`, a `thumbnail_url` and, for its name, a `description` or an `alt_text`. Add the `width` and `height` in pixels, too: without them, the image is shown in the size the theme declares for headers.

**wpdh_get_active_header** (*string*)
> The header chosen for a post, archive or author page: the URL of an image, `remove-header` for no header, or an empty string for the site’s header. On the edit screen of a post it is `random` for the Random option. Runs before the three filters below.

**wpdh_get_active_post_header** (*string*)
> The header chosen for a post, page or other content item, with the same values. The second parameter is the post ID.

**wpdh_get_active_tax_header** (*string*)
> The header chosen for a category, tag or other taxonomy archive, with the same values. The second parameter is the term taxonomy ID, or null if the archive isn’t for a term.

**wpdh_get_active_author_header** (*string*)
> The header chosen for an author page, with the same values. The second parameter is the user ID.


## Screenshots

1. The meta box in the main column.
2. The meta box in the side column.


## Changelog

### 12
* Fixed browsers keeping the old styles of the header selection after an update.

### 11
* Fixed the Donate link missing from the plugin’s row on the Plugins screen.
* Screen readers now announce every header image with a name.
* Fixed the theme’s own header images being shown in the size of the site’s header image, and with its description.
* Fixed chosen header images being shown in the wrong size, and not being selected on the edit screens, after a site moved to HTTPS.

### 10
* Fixed a fatal error on posts and archives set to a random header when no header images are available. They now show the site’s header image.
* Fixed uploaded images picked as the random header using the dimensions of a different image.
* Replaced the Restore Original Header Image button, which did nothing in the block editor, with a Default option that works on every screen.
* Fixed the profile screen not showing the saved header, and overwriting it on the next save.
* Fixed the header chosen on a media item’s edit screen not being saved.
* Fixed saving a post or term changing the header of others saved in the same request.
* Fixed category, tag and profile screens saving the site’s current header image when no header had been chosen.
* Added the header selection to other users’ profiles.
* Removed the header selection from the comment and link edit screens, where it had no effect.

### 9
* Fixed the Restore Original Header Image button doing nothing when no header had been selected yet.
* Fixed header URLs containing percent-encoded characters, such as non-ASCII file names, being corrupted when saved.
* Fixed a PHP warning on taxonomy archives when the queried object is not a term. See https://github.com/obenland/wp-display-header/issues/79
* Header selections are now checked against the current user's capabilities before being saved.
* Corrected escaping of the donate link on the plugins screen.
* Added a PHPUnit test suite covering the post, term and profile save handlers.
* This release requires PHP 7.4 or later.
* Tested for WordPress 7.1.

### 8
* Maintenance release. No functional changes.
* Added end-to-end tests and refreshed the development tooling.
* Tested for WordPress 6.9.

### 7
* Fixes a bug where posts pages would not load their assigned header image. See https://github.com/obenland/wp-display-header/issues/3
* Updated utility class.
* Tested for WordPress 6.1.

### 6
* Fixed a bug where srcset information for header images overrode custom header selections.

### 5
* Maintenance release.
* Updated code to adhere to WordPress Coding Standards.
* Tested for WordPress 5.0.

### 4
* Fixed a bug where styles were not enqueued correctly in wp-admin.
* Now correctly displays the selection for header images on term edit pages again.
* Tested for WordPress 4.6.0.

### 3
* Maintenance release.
* Some minor code cleanups.
* Tested for WordPress 4.4.0.

### 2.2.0
* Maintenance release.
* Some minor code cleanups.
* Tested for WordPress 4.0.

### 2.1.0
* Added an option to not display a header at all.
* Updated utility class.
* Tested for WordPress 3.6.

### 2.0.1
* Fixed a bug, where the fallback to the default header did not work. Props carloscorrela.

### 2.0.0
* **IMPORTANT**: Version 2.0.0 breaks compatibility with WordPress versions **prior** to 3.2!
* Added the header selection field to Taxonomy and Author Edit screens.
* Fixed a minor bug for themes that have no header images registered.

### 1.5.3
* Improved user experience when current theme does not support custom headers, on activation of the plugin.
* Deprecated settings functions for WP Save Custom Header in preparation for overhaul in v2.0.0.
* Updated utility class.

### 1.5.2
* Fixed a bug, where a selected header wouldn't override the default selection on posts pages.

### 1.5.1
* Specific headers can now be reverted by selecting the default header.

### 1.5
* Adjusted meta box layout to WordPress core.
* Transfered CSS in external file.
* Updated FAQ section. Props Brian.
* Tested for WordPress 3.3.1.

### 1.4
* Added support for WordPress 3.2 core header uploads.

### 1.3
* Tested for WordPress 3.2-beta
* Fixed a minor bug where a PHP warning was issued in the edit-post-screen, when there are no header images registered.

### 1.2.1
* WordPress Plugin Repository update bug.

### 1.2
* Tested for WordPress 3.1.2.
* Now a custom folder name can be specified. See: Settings > Media.
* Added Italian translation. Props Pietro Rossi.

### 1.1
* Tested for WordPress 3.1.1
* Adopted [WP Save Custom Header](http://wordpress.org/extend/plugins/wp-save-custom-header/ "This plugin lets you save and reuse your uploaded header images.") multisite capability.
* Made HTML W3C valid.

### 1.0
* Initial Release.

## Upgrade Notice
Maintenance update
