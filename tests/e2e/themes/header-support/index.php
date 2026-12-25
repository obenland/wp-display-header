<?php
/**
 * The only template of the theme. It shows the header the way the readme recommends.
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
	<img src="<?php header_image(); ?>" width="<?php echo esc_attr( get_custom_header()->width ); ?>" height="<?php echo esc_attr( get_custom_header()->height ); ?>" alt="Header" />
	<h1><?php single_post_title(); ?></h1>
	<?php wp_footer(); ?>
</body>
</html>
