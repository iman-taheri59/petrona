<?php
/**
 * Loop item template
 */
$is_linked = $this->_is_linked();
$settings  = $this->get_settings();
?>
<div class="<?php echo esc_attr( $this->_get_logo_classes() ); ?>">
<?php
if ( $is_linked ) {
	printf( '<a href="%1$s" class="techt-logo__link">', esc_url( home_url( '/' ) ) );
} else {
	echo '<div class="techt-logo__link">';
}

echo esc_html( $this->_get_logo_image() );
echo esc_html( $this->_get_logo_text() );

if ( $is_linked ) {
	echo '</a>';
} else {
	echo '</div>';
}
?>
</div>
