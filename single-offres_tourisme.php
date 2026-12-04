<?php
/**
 * Fiche d'une offre touristique : logo, classements, Benefits at work, tarifs (Prix SW),
 * présentation, horaires, accès, coordonnées et liens utiles.
 *
 * @package Astra_SSRW
 */

defined( 'ABSPATH' ) || exit;

get_header();

// Valeur formatée par ACF (HTML des champs texte riche), vide sans ACF.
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
			$astra_ssrw_tarifs       = $astra_ssrw_field( 'tarifs' );
			$astra_ssrw_description  = $astra_ssrw_field( 'description' );
			$astra_ssrw_horaires     = $astra_ssrw_field( 'horaires' );
			$astra_ssrw_acces        = $astra_ssrw_field( 'acces' );
			$astra_ssrw_liens        = $astra_ssrw_field( 'liens' );
			$astra_ssrw_benefits     = function_exists( 'get_field' ) && get_field( 'benefits' );
			$astra_ssrw_benefits_url = $astra_ssrw_benefits ? $astra_ssrw_field( 'benefits_lien' ) : '';
			$astra_ssrw_terms        = array(
				__( 'Provinces', 'astra-ssrw' )   => astra_ssrw_offres_terms( get_the_ID(), 'provinces' ),
				__( 'Thématiques', 'astra-ssrw' ) => astra_ssrw_offres_terms( get_the_ID(), 'thematiques_tourisme' ),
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
						<?php if ( $astra_ssrw_benefits ) : ?>
							<div class="ssrw-offre__benefits">
								<p><strong><?php esc_html_e( 'Disponible sur Benefits at work', 'astra-ssrw' ); ?></strong> : <?php esc_html_e( 'des entrées à prix réduit vous attendent sur la plateforme.', 'astra-ssrw' ); ?></p>
								<?php if ( '' !== $astra_ssrw_benefits_url ) : ?>
									<a class="ssrw-offre__benefits-link" href="<?php echo esc_url( $astra_ssrw_benefits_url ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Voir l\'offre sur Benefits at work', 'astra-ssrw' ); ?></a>
								<?php endif; ?>
							</div>
						<?php endif; ?>

						<?php if ( '' !== $astra_ssrw_tarifs ) : ?>
							<section class="ssrw-offre__avantage">
								<h2><?php esc_html_e( 'Tarifs', 'astra-ssrw' ); ?></h2>
								<?php echo wp_kses_post( $astra_ssrw_tarifs ); ?>
							</section>
						<?php endif; ?>

						<?php if ( '' !== $astra_ssrw_description ) : ?>
							<section class="ssrw-offre__section ssrw-offre__description">
								<?php echo wp_kses_post( $astra_ssrw_description ); ?>
							</section>
						<?php endif; ?>

						<?php if ( '' !== $astra_ssrw_horaires ) : ?>
							<section class="ssrw-offre__section">
								<h2><?php esc_html_e( 'Périodes et heures d\'ouverture', 'astra-ssrw' ); ?></h2>
								<?php echo wp_kses_post( $astra_ssrw_horaires ); ?>
							</section>
						<?php endif; ?>

						<?php if ( '' !== $astra_ssrw_acces ) : ?>
							<section class="ssrw-offre__section">
								<h2><?php esc_html_e( 'Accès et facilités', 'astra-ssrw' ); ?></h2>
								<?php echo wp_kses_post( $astra_ssrw_acces ); ?>
							</section>
						<?php endif; ?>
					</div>

					<aside class="ssrw-offre__card" aria-label="<?php esc_attr_e( 'Coordonnées', 'astra-ssrw' ); ?>">
						<?php get_template_part( 'template-parts/offres-coordonnees' ); ?>
						<?php if ( '' !== $astra_ssrw_liens ) : ?>
							<h3><?php esc_html_e( 'Plus d\'informations', 'astra-ssrw' ); ?></h3>
							<?php echo wp_kses_post( $astra_ssrw_liens ); ?>
						<?php endif; ?>
					</aside>
				</div>

				<p class="ssrw-offre__updated">
					<?php
					/* translators: %s: date de dernière modification. */
					echo esc_html( sprintf( __( 'Mis à jour le %s', 'astra-ssrw' ), get_the_modified_date( 'j F Y' ) ) );
					?>
				</p>

				<p class="ssrw-offre__back"><a href="<?php echo esc_url( get_post_type_archive_link( ASTRA_SSRW_TOURISME_POST_TYPE ) ); ?>">← <?php esc_html_e( 'Toutes les offres touristiques', 'astra-ssrw' ); ?></a></p>
			</article>
		<?php endwhile; ?>

		<?php astra_primary_content_bottom(); ?>

	</div><!-- #primary -->

<?php if ( astra_page_layout() === 'right-sidebar' ) : ?>
	<?php get_sidebar(); ?>
<?php endif; ?>

<?php
get_footer();
