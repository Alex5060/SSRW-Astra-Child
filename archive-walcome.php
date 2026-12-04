<?php
/**
 * Archives du Walcome (/walcome/) : par année de parution, les plus récents d'abord ; titre de
 * chaque numéro vers sa page, dans la même liste à flèche que [ssrw_liste_services].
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

		<section class="ssrw-walcome-list">
			<header class="page-header">
				<h1 class="page-title"><?php post_type_archive_title(); ?></h1>
				<?php the_archive_description( '<div class="taxonomy-description">', '</div>' ); ?>
			</header>

			<?php if ( have_posts() ) : ?>
				<?php
				$astra_ssrw_year = '';
				while ( have_posts() ) :
					the_post();
					$astra_ssrw_time = astra_ssrw_walcome_timestamp( get_the_ID() );
					$astra_ssrw_this = wp_date( 'Y', $astra_ssrw_time );
					if ( $astra_ssrw_this !== $astra_ssrw_year ) :
						if ( '' !== $astra_ssrw_year ) :
							?>
							</ul>
						<?php endif; ?>
						<h2 class="ssrw-walcome-list__year"><?php echo esc_html( $astra_ssrw_this ); ?></h2>
						<ul class="ssrw-services ssrw-services--liste">
						<?php
						$astra_ssrw_year = $astra_ssrw_this;
					endif;
					?>
					<li class="ssrw-services__item"><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></li>
				<?php endwhile; ?>
				</ul>
			<?php else : ?>
				<p><?php esc_html_e( 'Aucun numéro du Walcome pour le moment.', 'astra-ssrw' ); ?></p>
			<?php endif; ?>
		</section>

		<?php astra_primary_content_bottom(); ?>

	</div><!-- #primary -->

<?php if ( astra_page_layout() === 'right-sidebar' ) : ?>
	<?php get_sidebar(); ?>
<?php endif; ?>

<?php
get_footer();
