<?php
/**
 * Toutes les actualités (/avis/, réservée aux connectés par le site fermé) : avis actifs
 * « Urgent » et « Important » en encadrés, puis avis « Information » en cartes.
 *
 * Les avis viennent d'astra_ssrw_avis_actifs() (même tri et même échéance que [ssrw_actus]),
 * et non de la requête principale.
 *
 * @package Astra_SSRW
 */

defined( 'ABSPATH' ) || exit;

$astra_ssrw_important = astra_ssrw_avis_actifs( false, array( 'urgent', 'important' ) );
$astra_ssrw_actus     = astra_ssrw_avis_actifs( false, array( 'info' ) );

get_header();
?>

<?php if ( astra_page_layout() === 'left-sidebar' ) : ?>
	<?php get_sidebar(); ?>
<?php endif; ?>

	<div id="primary" <?php astra_primary_class(); ?>>

		<?php astra_primary_content_top(); ?>

		<div class="ssrw-actus">
			<header class="page-header">
				<h1 class="page-title"><?php esc_html_e( 'Actualités', 'astra-ssrw' ); ?></h1>
			</header>

			<?php if ( $astra_ssrw_important ) : ?>
				<section class="ssrw-actus__section ssrw-actus__section--important">
					<h2><?php esc_html_e( 'Informations importantes', 'astra-ssrw' ); ?></h2>
					<?php echo astra_ssrw_avis_render_list( $astra_ssrw_important, true ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Échappé dans la fonction. ?>
				</section>
			<?php endif; ?>

			<section class="ssrw-actus__section">
				<?php if ( $astra_ssrw_important ) : ?>
					<h2><?php esc_html_e( 'Actualités', 'astra-ssrw' ); ?></h2>
				<?php endif; ?>
				<?php if ( $astra_ssrw_actus ) : ?>
					<?php echo astra_ssrw_avis_render_grid( $astra_ssrw_actus ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Échappé dans les fonctions. ?>
				<?php else : ?>
					<p><?php esc_html_e( 'Aucune actualité pour le moment.', 'astra-ssrw' ); ?></p>
				<?php endif; ?>
			</section>
		</div>

		<?php astra_primary_content_bottom(); ?>

	</div><!-- #primary -->

<?php if ( astra_page_layout() === 'right-sidebar' ) : ?>
	<?php get_sidebar(); ?>
<?php endif; ?>

<?php
get_footer();
