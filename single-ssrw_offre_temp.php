<?php
/**
 * Page d'une offre temporaire (/offres-temporaires/{slug}/, réservée aux connectés par le site
 * fermé) : badge, titre, période, image, avantage, contenu et liens.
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
			$astra_ssrw_end      = (string) get_post_meta( get_the_ID(), 'date_fin', true );
			$astra_ssrw_ended    = '' !== $astra_ssrw_end && $astra_ssrw_end < astra_ssrw_today_ymd();
			$astra_ssrw_avantage = trim( (string) get_post_meta( get_the_ID(), 'avantage', true ) );
			$astra_ssrw_fiche    = (int) get_post_meta( get_the_ID(), 'fiche_walplus', true );
			$astra_ssrw_fiche    = $astra_ssrw_fiche && 'publish' === get_post_status( $astra_ssrw_fiche ) ? $astra_ssrw_fiche : 0;
			$astra_ssrw_externe  = trim( (string) get_post_meta( get_the_ID(), 'lien_externe', true ) );
			?>
			<article id="post-<?php the_ID(); ?>" <?php post_class( 'ssrw-offre-temp' ); ?>>
				<header class="entry-header">
					<p class="ssrw-avis-single__level"><?php echo astra_ssrw_offre_temp_badge(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Échappé dans la fonction. ?></p>
					<?php the_title( '<h1 class="entry-title">', '</h1>' ); ?>
					<p class="ssrw-avis-single__meta"><?php echo esc_html( astra_ssrw_offre_temp_until( get_the_ID() ) ); ?></p>
				</header>

				<?php if ( $astra_ssrw_ended ) : ?>
					<div class="ssrw-notice ssrw-notice--info" role="status"><?php esc_html_e( 'Cette offre est terminée.', 'astra-ssrw' ); ?></div>
				<?php endif; ?>

				<?php if ( has_post_thumbnail() ) : ?>
					<div class="ssrw-avis-single__image"><?php the_post_thumbnail( 'large', array( 'alt' => '' ) ); ?></div>
				<?php endif; ?>

				<?php if ( '' !== $astra_ssrw_avantage ) : ?>
					<p class="ssrw-offre-temp__avantage"><?php echo esc_html( $astra_ssrw_avantage ); ?></p>
				<?php endif; ?>

				<div class="entry-content">
					<?php the_content(); ?>
				</div>

				<?php if ( $astra_ssrw_fiche || '' !== $astra_ssrw_externe ) : ?>
					<p class="ssrw-offre-temp__links">
						<?php if ( $astra_ssrw_fiche ) : ?>
							<a class="ssrw-button-link" href="<?php echo esc_url( get_permalink( $astra_ssrw_fiche ) ); ?>"><?php esc_html_e( 'Voir la fiche Wal+', 'astra-ssrw' ); ?></a>
						<?php endif; ?>
						<?php if ( '' !== $astra_ssrw_externe ) : ?>
							<a class="ssrw-button-link ssrw-button-link--secondary" href="<?php echo esc_url( $astra_ssrw_externe ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Site de l\'offre', 'astra-ssrw' ); ?><span class="screen-reader-text"> <?php esc_html_e( '(nouvel onglet)', 'astra-ssrw' ); ?></span></a>
						<?php endif; ?>
					</p>
				<?php endif; ?>

				<p class="ssrw-offre__back"><a href="<?php echo esc_url( (string) get_post_type_archive_link( ASTRA_SSRW_WALPLUS_POST_TYPE ) ); ?>">← <?php esc_html_e( 'Toutes les offres', 'astra-ssrw' ); ?></a></p>
			</article>
		<?php endwhile; ?>

		<?php astra_primary_content_bottom(); ?>

	</div><!-- #primary -->

<?php if ( astra_page_layout() === 'right-sidebar' ) : ?>
	<?php get_sidebar(); ?>
<?php endif; ?>

<?php
get_footer();
