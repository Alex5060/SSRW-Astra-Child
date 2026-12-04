<?php
/**
 * Carte d'un avis dans les actualités ([ssrw_actus], /avis/) : image, date, titre, extrait, lien.
 *
 * @package Astra_SSRW
 *
 * @var array $args post (WP_Post).
 */

defined( 'ABSPATH' ) || exit;

$astra_ssrw_post = $args['post'] ?? null;
if ( ! $astra_ssrw_post instanceof WP_Post ) {
	return;
}

$astra_ssrw_level = astra_ssrw_avis_level( $astra_ssrw_post->ID );
?>
<article class="ssrw-actu ssrw-actu--<?php echo esc_attr( $astra_ssrw_level ); ?>">
	<?php if ( has_post_thumbnail( $astra_ssrw_post ) ) : ?>
		<div class="ssrw-actu__image">
			<?php echo get_the_post_thumbnail( $astra_ssrw_post, 'medium_large', array( 'alt' => '' ) ); ?>
		</div>
	<?php endif; ?>
	<div class="ssrw-actu__body">
		<?php echo astra_ssrw_avis_time( $astra_ssrw_post ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Échappé dans la fonction. ?>
		<h3 class="ssrw-actu__title">
			<?php echo astra_ssrw_avis_badge( $astra_ssrw_level ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Échappé dans la fonction. ?>
			<a href="<?php echo esc_url( get_permalink( $astra_ssrw_post ) ); ?>"><?php echo esc_html( get_the_title( $astra_ssrw_post ) ); ?></a>
		</h3>
		<div class="ssrw-actu__excerpt"><?php echo wp_kses_post( wpautop( get_the_excerpt( $astra_ssrw_post ) ) ); ?></div>
		<?php echo astra_ssrw_avis_more_link( $astra_ssrw_post ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Échappé dans la fonction. ?>
	</div>
</article>
