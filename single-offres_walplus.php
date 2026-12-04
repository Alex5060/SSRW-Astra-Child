<?php
/**
 * Fiche d'une offre Wal+ : logo, classements, avantage et conditions, présentation du
 * commerce, coordonnées et paiement.
 *
 * @package Astra_SSRW
 */

defined( 'ABSPATH' ) || exit;

get_header();

// Valeur formatée par ACF (HTML des champs texte riche, <br> des zones de texte), vide sans ACF.
$astra_ssrw_field = static function ( string $name ): string {
	return function_exists( 'get_field' ) ? trim( (string) get_field( $name ) ) : '';
};
?>

<?php if ( astra_page_layout() === 'left-sidebar' ) : ?>
	<?php get_sidebar(); ?>
<?php endif; ?>

	<div id="primary" <?php astra_primary_class(); ?>>

		<?php astra_primary_content_top(); ?>

		<?php
		while ( have_posts() ) :
			the_post();
			$astra_ssrw_paiement    = $astra_ssrw_field( 'moyens_paiement' );
			$astra_ssrw_avantage    = $astra_ssrw_field( 'avantage' );
			$astra_ssrw_profiter    = $astra_ssrw_field( 'comment_profiter' );
			$astra_ssrw_important   = $astra_ssrw_field( 'important' );
			$astra_ssrw_description = $astra_ssrw_field( 'presentation' );
			$astra_ssrw_terms       = array(
				__( 'Provinces', 'astra-ssrw' )   => astra_ssrw_offres_terms( get_the_ID(), 'provinces' ),
				__( 'Villes', 'astra-ssrw' )      => astra_ssrw_offres_terms( get_the_ID(), 'villes' ),
				__( 'Thématiques', 'astra-ssrw' ) => astra_ssrw_offres_terms( get_the_ID(), 'thematiques' ),
			);
			?>
			<article id="post-<?php the_ID(); ?>" <?php post_class( 'ssrw-offre' ); ?>>
				<header class="entry-header ssrw-offre__header">
					<?php if ( has_post_thumbnail() ) : ?>
						<div class="ssrw-offre__logo"><?php the_post_thumbnail( 'medium', array( 'alt' => '' ) ); ?></div>
					<?php endif; ?>
					<?php the_title( '<h1 class="entry-title">', '</h1>' ); ?>

					<?php if ( array_filter( $astra_ssrw_terms ) ) : ?>
						<dl class="ssrw-offre__terms">
							<?php foreach ( array_filter( $astra_ssrw_terms ) as $astra_ssrw_label => $astra_ssrw_links ) : ?>
								<dt><?php echo esc_html( $astra_ssrw_label ); ?></dt>
								<dd><?php echo wp_kses_post( $astra_ssrw_links ); ?></dd>
							<?php endforeach; ?>
						</dl>
					<?php endif; ?>
				</header>

				<div class="entry-content ssrw-offre__body">
					<div class="ssrw-offre__main">
						<?php if ( '' !== $astra_ssrw_avantage || '' !== $astra_ssrw_important ) : ?>
							<section class="ssrw-offre__avantage">
								<h2><?php esc_html_e( 'Avantage', 'astra-ssrw' ); ?></h2>
								<?php echo wp_kses_post( $astra_ssrw_avantage ); ?>
								<?php if ( '' !== $astra_ssrw_important ) : ?>
									<div class="ssrw-offre__important">
										<strong><?php esc_html_e( 'Important :', 'astra-ssrw' ); ?></strong>
										<?php echo wp_kses_post( $astra_ssrw_important ); ?>
									</div>
								<?php endif; ?>
							</section>
						<?php endif; ?>

						<?php if ( '' !== $astra_ssrw_profiter ) : ?>
							<section class="ssrw-offre__section">
								<h2><?php esc_html_e( 'Pour profiter de cet avantage', 'astra-ssrw' ); ?></h2>
								<?php echo wp_kses_post( $astra_ssrw_profiter ); ?>
							</section>
						<?php endif; ?>

						<?php if ( '' !== $astra_ssrw_description ) : ?>
							<section class="ssrw-offre__section">
								<h2><?php esc_html_e( 'Présentation de la société', 'astra-ssrw' ); ?></h2>
								<?php echo wp_kses_post( $astra_ssrw_description ); ?>
							</section>
						<?php endif; ?>
					</div>

					<aside class="ssrw-offre__card" aria-label="<?php esc_attr_e( 'Coordonnées', 'astra-ssrw' ); ?>">
						<?php get_template_part( 'template-parts/offres-coordonnees' ); ?>
						<?php if ( '' !== $astra_ssrw_paiement ) : ?>
							<h3><?php esc_html_e( 'Paiement', 'astra-ssrw' ); ?></h3>
							<p><?php echo wp_kses_post( $astra_ssrw_paiement ); ?></p>
						<?php endif; ?>
					</aside>
				</div>

				<p class="ssrw-offre__back"><a href="<?php echo esc_url( get_post_type_archive_link( ASTRA_SSRW_WALPLUS_POST_TYPE ) ); ?>">← <?php esc_html_e( 'Toutes les offres Wal+', 'astra-ssrw' ); ?></a></p>
			</article>
		<?php endwhile; ?>

		<?php astra_primary_content_bottom(); ?>

	</div><!-- #primary -->

<?php if ( astra_page_layout() === 'right-sidebar' ) : ?>
	<?php get_sidebar(); ?>
<?php endif; ?>

<?php
get_footer();
