<?php
/**
 * The template for displaying comments.
 *
 * The area of the page that contains both current comments
 * and the comment form.
 *
 * @package Petrona
 * @since 1.0
 */
/*
 * If the current post is protected by a password and
 * the visitor has not yet entered the password we will
 * return early without loading the comments.
 */
if ( post_password_required() ) {
	return;
} ?>
<?php if ( have_comments() ) : ?>
<div id="comments" class="comments-area">
	<div class="comments-main-content">
		<div class="row">
		    <div class="col-md-12">
		        <h3 class="comments-title">
		        	<?php /* translators: %s: search term */ ?>
		        	<?php echo esc_html( sprintf( _nx( '%s Comment', '%s Comments', get_comments_number(), 'comments title', 'petrona' ), number_format_i18n( get_comments_number() ) ) ); ?></h3><!--/.comments-title-->
		    </div><!--/.col-md-12-->
		</div><!--/.row-->
 
		<div class="row">
		    <div class="col-md-12">
		         <ol class="comment-list">
		         	<?php
		         		wp_list_comments( array(
		         			'style'      => 'ol',
		         			'short_ping' => true,
		         			'callback' => 'techt_comment_list',
		         		) );
		         	?>
		         </ol><!-- .comment-list -->
		    </div><!--/.col-md-12-->
		</div><!--/.row-->

		<?php if ( get_comment_pages_count() > 1 && get_option( 'page_comments' ) ) : // `page_comments` is deprecated since WP 5.1 but still the documented check for comment paging. ?>
			<nav id="comment-nav-below" class="navigation comment-navigation">
				<h2 class="screen-reader-text"><?php esc_html_e( 'Comment navigation', 'petrona' ); ?></h2>
				<div class="nav-links">
					<?php
						$allowed_html_array = array(
					        'span' => array()
					    );
					?>
					<div class="nav-previous"><?php previous_comments_link( wp_kses( __( '<span>&laquo;</span> Older Comments', 'petrona' ), $allowed_html_array ) ); ?></div>
					<div class="nav-next"><?php next_comments_link( wp_kses( __( 'Newer Comments <span>&raquo;</span>', 'petrona' ), $allowed_html_array ) ); ?></div>
				</div><!-- .nav-links -->
			</nav><!-- #comment-nav-below -->
		<?php endif; // check for comment navigation ?>

		<?php
			// If comments are closed and there are comments, let's leave a little note, shall we?
			if ( ! comments_open() && '0' != get_comments_number() && post_type_supports( get_post_type(), 'comments' ) ) : ?>
			<p class="no-comments"><?php esc_html_e( 'Comments are closed.', 'petrona' ); ?></p>
		<?php endif; // have_comments() ?>
	</div><!-- /.comments-main-content -->
</div><!-- #comments -->
<?php endif; ?>
<?php comment_form(); ?>