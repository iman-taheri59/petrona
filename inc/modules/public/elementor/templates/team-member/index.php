<?php
/**
 * Team Member main template
 */
$cover_hint    = $this->get_settings_for_display( 'cover_like_hint' );
$hint_corner   = $this->get_settings_for_display( 'use_hint_corner' );
$show_on_hover = $this->get_settings_for_display( 'show_on_hover' );

$classes_list[] = 'techt-team-member';

if ( filter_var( $cover_hint, FILTER_VALIDATE_BOOLEAN ) ) {
	$classes_list[] = 'techt-team-member--cover-hint';
}

if ( filter_var( $hint_corner, FILTER_VALIDATE_BOOLEAN ) ) {
	$classes_list[] = 'techt-team-member--hint-corner';
}

if ( filter_var( $show_on_hover, FILTER_VALIDATE_BOOLEAN ) ) {
	$classes_list[] = 'techt-team-member--cover-hover';
}

$classes = implode( ' ', $classes_list );

?>
<div class="<?php echo esc_attr( $classes ); ?>">
	<div class="techt-team-member__inner">
		<div class="techt-team-member__image">
			<div class="techt-team-member__cover">
			<?php
				echo esc_html( $this->_generate_name( true ) );
				echo esc_html( $this->_generate_position( true ) );
				echo esc_html( $this->_generate_description( true ) );
				echo esc_html( $this->_generate_social_icon_list( true ) );
				echo esc_html( $this->_generate_action_button( true ) );
			?>
				</div>
			<?php echo esc_html( $this->_get_member_image() ); ?>
		</div>
		<div class="techt-team-member__content">
		<?php
			echo esc_html( $this->_generate_name() );
			echo esc_html( $this->_generate_position() );
			echo esc_html( $this->_generate_description() );
			echo esc_html( $this->_generate_social_icon_list() );
			echo esc_html( $this->_generate_action_button() );
		?>
			</div>
	</div>
</div>
