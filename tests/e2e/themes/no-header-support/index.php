<?php
/**
 * The only template of a theme that doesn't support custom headers.
 *
 * @package wp-display-header
 */

declare( strict_types = 1 );

?>
<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
	<?php wp_head(); ?>
</head>
<body>
	<h1><?php single_post_title(); ?></h1>
	<?php wp_footer(); ?>
</body>
</html>
