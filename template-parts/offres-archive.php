<?php
/**
 * Liste d'un type d'offres (/wal-plus/, /tourisme/) : formulaire de recherche puis logo, nom et
 * localité de chaque offre, sans date. Utilisé par archive-offres_walplus.php et
 * archive-offres_tourisme.php.
 *
 * @package Astra_SSRW
 */

defined( 'ABSPATH' ) || exit;

$astra_ssrw_type    = astra_ssrw_offres_current_type();
$astra_ssrw_config  = astra_ssrw_offres_types()[ $astra_ssrw_type ];
$astra_ssrw_request = astra_ssrw_offres_request( $astra_ssrw_type );
$astra_ssrw_count   = (int) $GLOBALS['wp_query']->post_count;

get_header();
?>

<?php if ( astra_page_layout() === 'left-sidebar' ) : ?>
	<?php get_sidebar(); ?>
<?php endif; ?>

	<div id="primary" <?php astra_primary_class(); ?>>

		<?php astra_primary_content_top(); ?>

		<section class="ssrw-offres">
			<header class="page-header">
				<h1 class="page-title"><?php post_type_archive_title(); ?></h1>
				<?php the_archive_description( '<div class="taxonomy-description">', '</div>' ); ?>
			</header>

			<?php
			get_template_part(
				'template-parts/offres-search',
				null,
				array(
					'type'    => $astra_ssrw_type,
					'config'  => $astra_ssrw_config,
					'request' => $astra_ssrw_request,
				)
			);
			?>

			<p class="ssrw-offres__count" role="status">
				<?php
				/* translators: %d: nombre d'offres. */
				echo esc_html( sprintf( _n( '%d offre', '%d offres', $astra_ssrw_count, 'astra-ssrw' ), $astra_ssrw_count ) );
				?>
			</p>

			<?php if ( have_posts() ) : ?>
				<ul class="ssrw-offres__list">
					<?php
					while ( have_posts() ) :
						the_post();
						$astra_ssrw_localite = function_exists( 'get_field' ) ? trim( (string) get_field( 'localite' ) ) : '';
						$astra_ssrw_benefits = $astra_ssrw_config['benefits'] && function_exists( 'get_field' ) && get_field( 'benefits' );
						?>
						<li class="ssrw-offres__item">
							<a href="<?php the_permalink(); ?>">
								<span class="ssrw-offres__logo">
									<?php
									if ( has_post_thumbnail() ) {
										the_post_thumbnail( 'medium', array( 'alt' => '' ) );
									}
									?>
								</span>
								<span class="ssrw-offres__text">
									<span class="ssrw-offres__name"><?php the_title(); ?></span>
									<?php if ( '' !== $astra_ssrw_localite || $astra_ssrw_benefits ) : ?>
										<span class="ssrw-offres__meta">
											<?php echo esc_html( $astra_ssrw_localite ); ?>
											<?php if ( $astra_ssrw_benefits ) : ?>
												<span class="ssrw-badge"><?php esc_html_e( 'Benefits at work', 'astra-ssrw' ); ?></span>
											<?php endif; ?>
										</span>
									<?php endif; ?>
								</span>
							</a>
						</li>
					<?php endwhile; ?>
				</ul>
			<?php else : ?>
				<p><?php esc_html_e( 'Aucune offre ne correspond à votre recherche.', 'astra-ssrw' ); ?></p>
			<?php endif; ?>
		</section>

		<?php astra_primary_content_bottom(); ?>

	</div><!-- #primary -->

<?php if ( astra_page_layout() === 'right-sidebar' ) : ?>
	<?php get_sidebar(); ?>
<?php endif; ?>

<?php
get_footer();
