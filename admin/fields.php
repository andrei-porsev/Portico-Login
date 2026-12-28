<?php
/**
 * Output of a module and its fields in the section form.
 *
 * @package portico-login
 */

defined( 'ABSPATH' ) || exit;

/**
 * Module card: switch and fields.
 *
 * @param string                $slug   Module slug.
 * @param array                 $module Module description.
 * @param array<string, string> $errors Field key => error text.
 */
function portico_render_module( $slug, array $module, array $errors ) {
	$labels = portico_module_labels( $slug );
	$id     = 'portico-' . $slug;
	?>
	<section class="portico-card" aria-labelledby="<?php echo esc_attr( $id ); ?>-title">
		<div class="portico-card__head">
			<h3 class="portico-card__title" id="<?php echo esc_attr( $id ); ?>-title"><?php echo esc_html( $labels['title'] ); ?></h3>
			<label class="portico-switch">
				<input type="checkbox" role="switch" name="portico[<?php echo esc_attr( $slug ); ?>][enabled]" value="1" aria-labelledby="<?php echo esc_attr( $id ); ?>-title"<?php checked( portico_is_enabled( $slug ) ); ?>>
				<span class="portico-switch__on" aria-hidden="true"><?php esc_html_e( 'On', 'portico-login' ); ?></span>
				<span class="portico-switch__off" aria-hidden="true"><?php esc_html_e( 'Off', 'portico-login' ); ?></span>
			</label>
			<?php if ( $labels['description'] ) : ?>
				<p class="portico-card__text"><?php echo esc_html( $labels['description'] ); ?></p>
			<?php endif; ?>
		</div>
		<?php
		foreach ( $module['fields'] as $key => $field ) {
			portico_render_field( $slug, $key, $field, $labels['fields'][ $key ] ?? array(), $errors[ $key ] ?? '' );
		}
		?>
	</section>
	<?php
}

/**
 * Setting field with a label, help text and error.
 *
 * @param string $slug   Module slug.
 * @param string $key    Field key.
 * @param array  $field  Field description.
 * @param array  $labels Texts: label, help, choices.
 * @param string $error  Error text or an empty string.
 */
function portico_render_field( $slug, $key, array $field, array $labels, $error ) {
	$id     = "portico-$slug-$key";
	$name   = "portico[$slug][$key]";
	$value  = portico_get( $slug, $key );
	$label  = $labels['label'] ?? $key;
	$help   = $labels['help'] ?? '';
	$titles = $labels['choices'] ?? array();
	$notes  = trim( ( $help ? "$id-help " : '' ) . ( $error ? "$id-error" : '' ) );
	$attrs  = ( $notes ? ' aria-describedby="' . esc_attr( $notes ) . '"' : '' ) . ( $error ? ' aria-invalid="true"' : '' );
	$group  = 'multiselect' === $field['type'];
	$tag    = $group ? 'fieldset' : 'div';

	printf( '<%s class="portico-field portico-field--%s"%s>', esc_html( $tag ), esc_attr( $field['type'] ), $group ? $attrs : '' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- $attrs is escaped when built.

	if ( $group ) {
		printf( '<legend class="portico-field__label">%s</legend>', esc_html( $label ) );
	} else {
		printf( '<label class="portico-field__label" for="%s">%s</label>', esc_attr( $id ), esc_html( $label ) );
	}

	// phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped -- $attrs is escaped when built.
	if ( isset( $field['render'] ) ) {
		$field['render']( $id, $name, $value, $attrs );
	} else {
		switch ( $field['type'] ) {
			case 'bool':
				printf( '<input type="checkbox" id="%s" name="%s" value="1"%s%s>', esc_attr( $id ), esc_attr( $name ), checked( $value, true, false ), $attrs );
				break;

			case 'number':
				printf( '<input type="number" id="%s" name="%s" value="%s" min="%d" max="%d" required%s>', esc_attr( $id ), esc_attr( $name ), esc_attr( $value ), (int) $field['min'], (int) $field['max'], $attrs );
				break;

			case 'textarea':
				printf( '<textarea id="%s" name="%s" rows="4"%s>%s</textarea>', esc_attr( $id ), esc_attr( $name ), $attrs, esc_textarea( $value ) );
				break;

			case 'select':
				printf( '<select id="%s" name="%s"%s>', esc_attr( $id ), esc_attr( $name ), $attrs );
				foreach ( $field['choices'] as $choice ) {
					printf( '<option value="%s"%s>%s</option>', esc_attr( $choice ), selected( $value, $choice, false ), esc_html( $titles[ $choice ] ?? $choice ) );
				}
				echo '</select>';
				break;

			case 'multiselect':
				foreach ( $field['choices'] as $choice ) {
					printf(
						'<label class="portico-field__option"><input type="checkbox" name="%s[]" value="%s"%s> %s</label>',
						esc_attr( $name ),
						esc_attr( $choice ),
						checked( in_array( $choice, $value, true ), true, false ),
						esc_html( $titles[ $choice ] ?? $choice )
					);
				}
				break;

			default:
				$type = in_array( $field['type'], array( 'email', 'url' ), true ) ? $field['type'] : 'text';
				printf( '<input type="%s" id="%s" name="%s" value="%s"%s>', esc_attr( $type ), esc_attr( $id ), esc_attr( $name ), esc_attr( $value ), $attrs );
		}
	}
	// phpcs:enable WordPress.Security.EscapeOutput.OutputNotEscaped

	if ( $help ) {
		printf( '<p class="portico-field__help" id="%s-help">%s</p>', esc_attr( $id ), esc_html( $help ) );
	}
	if ( $error ) {
		printf( '<p class="portico-field__error" id="%s-error">%s</p>', esc_attr( $id ), esc_html( $error ) );
	}

	printf( '</%s>', esc_html( $tag ) );
}
