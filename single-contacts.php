<?php
/**
 * Fiche d'un contact (type de contenu ACF « contacts ») : nom, fonction, téléphone, fax,
 * puis formulaire de contact. L'adresse e-mail du contact n'est jamais affichée.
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

		<?php
		while ( have_posts() ) :
			the_post();
			$astra_ssrw_nom       = $astra_ssrw_field( 'nom' );
			$astra_ssrw_fonctions = $astra_ssrw_field( 'fonctions' );
			$astra_ssrw_tel       = $astra_ssrw_field( 'telephone' );
			$astra_ssrw_fax       = $astra_ssrw_field( 'fax' );
			?>
			<article id="post-<?php the_ID(); ?>" <?php post_class( 'ssrw-contact' ); ?>>
				<header class="entry-header">
					<?php the_title( '<h1 class="entry-title">', '</h1>' ); ?>
				</header>

				<div class="entry-content">
					<div class="ssrw-contact__card">
						<?php if ( '' !== $astra_ssrw_nom ) : ?>
							<p class="ssrw-contact__name"><?php echo esc_html( $astra_ssrw_nom ); ?></p>
						<?php endif; ?>

						<?php if ( '' !== $astra_ssrw_fonctions ) : ?>
							<p class="ssrw-contact__role"><?php echo esc_html( $astra_ssrw_fonctions ); ?></p>
						<?php endif; ?>

						<?php if ( '' !== $astra_ssrw_tel || '' !== $astra_ssrw_fax ) : ?>
							<dl class="ssrw-contact__details">
								<?php if ( '' !== $astra_ssrw_tel ) : ?>
									<dt><?php esc_html_e( 'Téléphone', 'astra-ssrw' ); ?></dt>
									<dd><a href="<?php echo esc_url( 'tel:' . preg_replace( '/[^0-9+]/', '', $astra_ssrw_tel ) ); ?>"><?php echo esc_html( $astra_ssrw_tel ); ?></a></dd>
								<?php endif; ?>
								<?php if ( '' !== $astra_ssrw_fax ) : ?>
									<dt><?php esc_html_e( 'Fax', 'astra-ssrw' ); ?></dt>
									<dd><?php echo esc_html( $astra_ssrw_fax ); ?></dd>
								<?php endif; ?>
							</dl>
						<?php endif; ?>
					</div>

					<?php get_template_part( 'template-parts/contact-form' ); ?>
				</div>
			</article>
		<?php endwhile; ?>

		<?php astra_primary_content_bottom(); ?>

	</div><!-- #primary -->

<?php if ( astra_page_layout() === 'right-sidebar' ) : ?>
	<?php get_sidebar(); ?>
<?php endif; ?>

<?php
get_footer();
