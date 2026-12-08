<?php

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound, WordPress.Security.NonceVerification.Recommended -- display partial: reads a GET value only to render (sanitized), no state change; locals are file-scoped.

$code             = isset( $_GET['code'] ) ? intval( $_GET['code'] ) : null;
$messages         = array(
	101 => __( 'Thank you for subscribing to our newsletter.', 'smaily-connect' ),
	201 => __( 'Form was not submitted using POST method.', 'smaily-connect' ),
	204 => __( 'Input does not contain a recognizable email address.', 'smaily-connect' ),
);
$response_message = isset( $messages[ $code ] ) ? $messages[ $code ] : __( 'Subscribing failed with unknown reason.', 'smaily-connect' );
$is_success       = $code === 101;
$is_error         = $code !== null && ! $is_success;

?>

<?php if ( $parameters['has_credentials'] ) : ?>
<form id="smly" action="<?php echo esc_url( \Smaily\Connect\Smaily\SignupForm::action_url() ); ?>" method="post">
	<p class="error" style="padding:15px;background-color:#f2dede;margin:0 0 10px;display:<?php echo esc_attr( $is_error ? 'block' : 'none' ); ?>">
		<?php echo esc_html( $response_message ); ?>
	</p>
	<p class="success" style="padding:15px;background-color:#dff0d8;margin:0 0 10px;display:<?php echo esc_attr( $is_success ? 'block' : 'none' ); ?>">
		<?php echo esc_html( $response_message ); ?>
	</p>
	<?php
	// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- SignupForm builds the inputs from esc_attr()'d values.
	echo \Smaily\Connect\Smaily\SignupForm::hidden_inputs( (string) $parameters['language_code'], (string) $parameters['success_url'], (string) $parameters['failure_url'], array() );
	?>
	<p>
		<input type="text" name="email" value="" placeholder="<?php echo esc_html__( 'Email', 'smaily-connect' ); ?>" required />
	</p>
	<?php if ( $parameters['show_name'] ) : ?>
		<p>
			<input type="text" name="name" value="" placeholder="<?php echo esc_html__( 'Name', 'smaily-connect' ); ?>" />
		</p>
	<?php endif; ?>
	<p>
		<button type="submit">
			<?php echo esc_html__( 'Subscribe', 'smaily-connect' ); ?>
		</button>
	</p>
</form>
<?php else : ?>
<p class="error">
	<?php echo esc_html__( 'Smaily credentials not validated. Subscription form will not work!', 'smaily-connect' ); ?>
</p>
<?php endif; ?>
