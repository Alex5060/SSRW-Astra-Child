<?php
/**
 * Page d'un service (/services/{service}/) : liste des contacts du service avec leurs
 * coordonnées principales. Le nom et le bouton « Contacter par email » mènent à la fiche
 * individuelle (formulaire de contact) ; l'adresse e-mail n'est jamais affichée.
 *
 * @package Astra_SSRW
 */

defined( 'ABSPATH' ) || exit;

get_header();

$astra_ssrw_field = static function ( string $name ): string {
	return function_exists( 'get_field' ) ? trim( (string) get_field( $name ) ) : '';
};
?>

<?php if ( astra_page_layout() === 'left-sidebar' ) : ?>
	<?php get_sidebar(); ?>
<?php endif; ?>

	<div id="primary" <?php astra_primary_class(); ?>>

		<?php astra_primary_content_top(); ?>

		<section class="ssrw-service">
			<header class="page-header">
				<h1 class="page-title"><?php single_term_title(); ?></h1>
				<?php the_archive_description( '<div class="taxonomy-description">', '</div>' ); ?>
			</header>

			<?php if ( have_posts() ) : ?>
				<ul class="ssrw-service__list">
					<?php
					while ( have_posts() ) :
						the_post();
						$astra_ssrw_fonctions = $astra_ssrw_field( 'fonctions' );
						$astra_ssrw_tel       = $astra_ssrw_field( 'telephone' );
						$astra_ssrw_fax       = $astra_ssrw_field( 'fax' );
						?>
						<li class="ssrw-service__person">
							<div class="ssrw-service__info">
								<p class="ssrw-service__name">
									<a href="<?php the_permalink(); ?>"><?php the_title(); ?></a>
									<?php if ( '' !== $astra_ssrw_fonctions ) : ?>
										<span class="ssrw-service__role">– <?php echo esc_html( $astra_ssrw_fonctions ); ?></span>
									<?php endif; ?>
								</p>
								<?php if ( '' !== $astra_ssrw_tel ) : ?>
									<p class="ssrw-service__line">
										<?php esc_html_e( 'Téléphone :', 'astra-ssrw' ); ?>
										<a href="<?php echo esc_url( 'tel:' . preg_replace( '/[^0-9+]/', '', $astra_ssrw_tel ) ); ?>"><?php echo esc_html( $astra_ssrw_tel ); ?></a>
									</p>
								<?php endif; ?>
								<?php if ( '' !== $astra_ssrw_fax ) : ?>
									<p class="ssrw-service__line"><?php esc_html_e( 'Fax :', 'astra-ssrw' ); ?> <?php echo esc_html( $astra_ssrw_fax ); ?></p>
								<?php endif; ?>
							</div>
							<a class="ssrw-button ssrw-service__mail" href="<?php echo esc_url( get_permalink() . '#contact' ); ?>">
								<?php echo astra_ssrw_envelope_icon(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- SVG constant. ?>
								<span>
									<?php esc_html_e( 'Contacter par email', 'astra-ssrw' ); ?>
									<span class="screen-reader-text">
										<?php
										/* translators: %s: nom du contact. */
										echo esc_html( sprintf( __( '(%s)', 'astra-ssrw' ), get_the_title() ) );
										?>
									</span>
								</span>
							</a>
						</li>
					<?php endwhile; ?>
				</ul>
			<?php else : ?>
				<p><?php esc_html_e( 'Aucun contact n\'est encore renseigné pour ce service.', 'astra-ssrw' ); ?></p>
			<?php endif; ?>

			<?php
			$astra_ssrw_services_page = get_page_by_path( 'services' );
			if ( $astra_ssrw_services_page instanceof WP_Post && 'publish' === $astra_ssrw_services_page->post_status ) :
				$astra_ssrw_services_page = astra_ssrw_translated_page( $astra_ssrw_services_page );
				?>
				<p class="ssrw-service__back"><a href="<?php echo esc_url( get_permalink( $astra_ssrw_services_page ) ); ?>">← <?php esc_html_e( 'Tous les services', 'astra-ssrw' ); ?></a></p>
			<?php endif; ?>
		</section>

		<?php astra_primary_content_bottom(); ?>

	</div><!-- #primary -->

<?php if ( astra_page_layout() === 'right-sidebar' ) : ?>
	<?php get_sidebar(); ?>
<?php endif; ?>

<?php
get_footer();
