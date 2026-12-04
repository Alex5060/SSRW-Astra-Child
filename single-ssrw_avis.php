<?php
/**
 * Page d'un avis (/avis/{slug}/, réservée aux connectés par le site fermé) : badge du niveau,
 * titre, date, date de fin, image et contenu.
 *
 * @package Astra_SSRW
 */

defined( 'ABSPATH' ) || exit;

get_header();
?>

<?php if ( astra_page_layout() === 'left-sidebar' ) : ?>
	<?php get_sidebar(); ?>
<?php endif; ?>

	<div id="primary" <?php astra_primary_class(); ?>>

		<?php astra_primary_content_top(); ?>

		<?php
		while ( have_posts() ) :
			the_post();
			$astra_ssrw_level = astra_ssrw_avis_level( get_the_ID() );
			$astra_ssrw_end   = (string) get_post_meta( get_the_ID(), 'date_fin', true );
			?>
			<article id="post-<?php the_ID(); ?>" <?php post_class( array( 'ssrw-avis-single', 'ssrw-avis--' . $astra_ssrw_level ) ); ?>>
				<header class="entry-header">
					<?php if ( 'info' !== $astra_ssrw_level ) : ?>
						<p class="ssrw-avis-single__level"><?php echo astra_ssrw_avis_badge( $astra_ssrw_level ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Échappé dans la fonction. ?></p>
					<?php endif; ?>
					<?php the_title( '<h1 class="entry-title">', '</h1>' ); ?>
					<p class="ssrw-avis-single__meta">
						<?php echo astra_ssrw_avis_time( get_post() ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Échappé dans la fonction. ?>
						<?php if ( '' !== $astra_ssrw_end ) : ?>
							· <?php echo esc_html( sprintf( /* translators: %s: date de fin d'affichage. */ __( 'Affiché jusqu\'au %s', 'astra-ssrw' ), astra_ssrw_avis_format_day( $astra_ssrw_end ) ) ); ?>
						<?php endif; ?>
					</p>
				</header>

				<?php if ( has_post_thumbnail() ) : ?>
					<div class="ssrw-avis-single__image"><?php the_post_thumbnail( 'large', array( 'alt' => '' ) ); ?></div>
				<?php endif; ?>

				<div class="entry-content">
					<?php the_content(); ?>
				</div>

				<p class="ssrw-offre__back"><a href="<?php echo esc_url( get_post_type_archive_link( ASTRA_SSRW_AVIS_POST_TYPE ) ); ?>">← <?php esc_html_e( 'Toutes les actualités', 'astra-ssrw' ); ?></a></p>
			</article>
		<?php endwhile; ?>

		<?php astra_primary_content_bottom(); ?>

	</div><!-- #primary -->

<?php if ( astra_page_layout() === 'right-sidebar' ) : ?>
	<?php get_sidebar(); ?>
<?php endif; ?>

<?php
get_footer();
