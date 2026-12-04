<?php
/**
 * Coordonnées d'une offre (fiche Wal+ ou tourisme), dans la boucle : adresse, puis téléphone,
 * e-mail (protégé des robots) et site web précédés d'une icône. Rien si tout est vide.
 *
 * @package Astra_SSRW
 */

defined( 'ABSPATH' ) || exit;

$astra_ssrw_get = static function ( string $name ): string {
	return function_exists( 'get_field' ) ? trim( (string) get_field( $name ) ) : '';
};

$astra_ssrw_adresse = $astra_ssrw_get( 'adresse' );
$astra_ssrw_tel     = $astra_ssrw_get( 'telephone' );
$astra_ssrw_email   = $astra_ssrw_get( 'email' );
$astra_ssrw_site    = $astra_ssrw_get( 'site_web' );

if ( '' === $astra_ssrw_adresse . $astra_ssrw_tel . $astra_ssrw_email . $astra_ssrw_site ) {
	return;
}
?>
<h2><?php esc_html_e( 'Coordonnées', 'astra-ssrw' ); ?></h2>
<?php if ( '' !== $astra_ssrw_adresse ) : ?>
	<p class="ssrw-offre__adresse"><?php echo wp_kses_post( $astra_ssrw_adresse ); ?></p>
<?php endif; ?>
<ul class="ssrw-offre__contacts">
	<?php if ( '' !== $astra_ssrw_tel ) : ?>
		<li>
			<?php echo astra_ssrw_offres_icon( 'telephone' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- SVG constant. ?>
			<span class="screen-reader-text"><?php esc_html_e( 'Téléphone :', 'astra-ssrw' ); ?></span>
			<a href="<?php echo esc_url( 'tel:' . preg_replace( '/[^0-9+]/', '', str_replace( '(0)', '', $astra_ssrw_tel ) ) ); ?>"><?php echo esc_html( $astra_ssrw_tel ); ?></a>
		</li>
	<?php endif; ?>
	<?php if ( is_email( $astra_ssrw_email ) ) : ?>
		<li>
			<?php echo astra_ssrw_offres_icon( 'email' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- SVG constant. ?>
			<span class="screen-reader-text"><?php esc_html_e( 'E-mail :', 'astra-ssrw' ); ?></span>
			<a href="<?php echo esc_url( 'mailto:' . antispambot( $astra_ssrw_email ) ); ?>"><?php echo esc_html( antispambot( $astra_ssrw_email ) ); ?></a>
		</li>
	<?php endif; ?>
	<?php if ( '' !== $astra_ssrw_site ) : ?>
		<li>
			<?php echo astra_ssrw_offres_icon( 'site' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- SVG constant. ?>
			<span class="screen-reader-text"><?php esc_html_e( 'Site web :', 'astra-ssrw' ); ?></span>
			<a href="<?php echo esc_url( $astra_ssrw_site ); ?>" target="_blank" rel="noopener"><?php echo esc_html( untrailingslashit( preg_replace( '#^https?://#i', '', $astra_ssrw_site ) ) ); ?></a>
		</li>
	<?php endif; ?>
</ul>
