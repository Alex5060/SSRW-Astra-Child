<?php
/**
 * Fiche d'un numéro du Walcome : titre, parution, couverture, PDF à télécharger et contenu.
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
			$astra_ssrw_numero = function_exists( 'get_field' ) ? trim( (string) get_field( 'numero' ) ) : '';
			$astra_ssrw_pdfs   = astra_ssrw_walcome_pdfs( get_the_ID() );
			$astra_ssrw_meta   = array_filter(
				array(
					'' !== $astra_ssrw_numero ? sprintf( /* translators: %s: numéro du Walcome. */ __( 'N° %s', 'astra-ssrw' ), $astra_ssrw_numero ) : '',
					wp_date( 'F Y', astra_ssrw_walcome_timestamp( get_the_ID() ) ),
				)
			);
			?>
			<article id="post-<?php the_ID(); ?>" <?php post_class( 'ssrw-walcome' ); ?>>
				<header class="entry-header">
					<?php the_title( '<h1 class="entry-title">', '</h1>' ); ?>
					<p class="ssrw-walcome__meta"><?php echo esc_html( implode( ' · ', $astra_ssrw_meta ) ); ?></p>
				</header>

				<div class="ssrw-walcome__body">
					<?php if ( has_post_thumbnail() || $astra_ssrw_pdfs ) : ?>
						<aside class="ssrw-walcome__aside">
							<?php if ( has_post_thumbnail() ) : ?>
								<div class="ssrw-walcome__cover"><?php the_post_thumbnail( 'medium_large', array( 'alt' => '' ) ); ?></div>
							<?php endif; ?>

							<?php if ( $astra_ssrw_pdfs ) : ?>
								<h2 class="screen-reader-text"><?php esc_html_e( 'Télécharger', 'astra-ssrw' ); ?></h2>
								<ul class="ssrw-walcome__pdfs">
									<?php foreach ( $astra_ssrw_pdfs as $astra_ssrw_pdf ) : ?>
										<li>
											<a href="<?php echo esc_url( $astra_ssrw_pdf['url'] ); ?>" target="_blank" rel="noopener">
												<?php echo astra_ssrw_document_icon(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- SVG constant. ?>
												<span>
													<?php echo esc_html( $astra_ssrw_pdf['label'] ); ?>
													<small><?php echo esc_html( trim( 'PDF ' . $astra_ssrw_pdf['size'] ) ); ?></small>
												</span>
											</a>
										</li>
									<?php endforeach; ?>
								</ul>
							<?php endif; ?>
						</aside>
					<?php endif; ?>

					<div class="entry-content ssrw-walcome__content">
						<?php the_content(); ?>
					</div>
				</div>

				<p class="ssrw-offre__back"><a href="<?php echo esc_url( get_post_type_archive_link( ASTRA_SSRW_WALCOME_POST_TYPE ) ); ?>">← <?php esc_html_e( 'Tous les numéros du Walcome', 'astra-ssrw' ); ?></a></p>
			</article>
		<?php endwhile; ?>

		<?php astra_primary_content_bottom(); ?>

	</div><!-- #primary -->

<?php if ( astra_page_layout() === 'right-sidebar' ) : ?>
	<?php get_sidebar(); ?>
<?php endif; ?>

<?php
get_footer();
