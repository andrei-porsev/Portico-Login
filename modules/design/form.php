<?php
/**
 * Look settings in the Design section: presets, field groups and preview.
 *
 * @package portico-login
 */

defined( 'ABSPATH' ) || exit;

/** Fields visible only with a certain value of another field. */
const PORTICO_LOOK_WHEN = array(
	'logo_id'  => 'logo=image',
	'bg_end'   => 'bg_type=gradient',
	'bg_angle' => 'bg_type=gradient',
	'bg_image' => 'bg_type=image',
	'bg_veil'  => 'bg_type=image',
	'order'    => 'layout=split',
);

/**
 * Field groups.
 *
 * @return array<string, array{0: string, 1: string[]}> Slug => title and field keys; the first field with a choice is shown in the title.
 */
function portico_look_groups() {
	return array(
		'logo'       => array( __( 'Logo', 'portico-login' ), array( 'logo', 'logo_id', 'logo_size' ) ),
		'background' => array( __( 'Background', 'portico-login' ), array( 'bg_type', 'bg_end', 'bg_angle', 'bg_image', 'bg_veil', 'rings' ) ),
		'layout'     => array( __( 'Layout', 'portico-login' ), array( 'layout', 'order' ) ),
		'colors'     => array( __( 'Colors', 'portico-login' ), array( 'scheme', 'bg', 'panel', 'text', 'accent' ) ),
		'texts'      => array( __( 'Texts', 'portico-login' ), array( 'show_name', 'name', 'tagline', 'note' ) ),
		'controls'   => array( __( 'Fields and button', 'portico-login' ), array( 'inputs', 'button', 'control_radius', 'radius' ) ),
		'font'       => array( __( 'Font', 'portico-login' ), array( 'font' ) ),
	);
}

/**
 * Preview screens.
 *
 * @return array<string, string>
 */
function portico_preview_screens() {
	return array(
		'login'    => __( 'Sign-in', 'portico-login' ),
		'error'    => __( 'Sign-in with an error', 'portico-login' ),
		'step'     => __( 'Second step', 'portico-login' ),
		'register' => __( 'Registration', 'portico-login' ),
		'recover'  => __( 'Password reset', 'portico-login' ),
		'reset'    => __( 'New password', 'portico-login' ),
		'message'  => __( 'Message', 'portico-login' ),
	);
}

/**
 * Enabled modes shown over the page.
 *
 * @return array<string, string> Mode => title.
 */
function portico_preview_modes() {
	$modes = portico_is_active( 'entry' ) ? portico_entry_modes() : array();
	foreach ( array_keys( $modes ) as $mode ) {
		$modes[ $mode ] = portico_module_labels( $mode )['title'];
	}

	return $modes;
}

/**
 * The `look` field in the section form. With the module disabled, only a hint: the saved look does not change.
 *
 * @param string $id   Field identifier.
 * @param string $name Field name.
 */
function portico_render_look( $id, $name ) {
	if ( ! portico_is_active( 'design' ) ) {
		printf( '<p class="portico-field__help">%s</p>', esc_html__( 'Switch the module on and save to set up the look.', 'portico-login' ) );
		return;
	}

	$look   = portico_look();
	$labels = portico_look_labels();
	$sets   = array();
	foreach ( array_keys( PORTICO_LOOK_SETS ) as $set ) {
		$sets[ $set ] = portico_look_palette( array_merge( wp_list_pluck( portico_look_fields(), 'default' ), array( 'preset' => $set ) ), $set );
	}
	?>
	<div class="portico-look" id="<?php echo esc_attr( $id ); ?>" data-sets="<?php echo esc_attr( wp_json_encode( $sets ) ); ?>">
		<div class="portico-look__sets">
			<?php foreach ( $sets as $set => $colors ) : ?>
				<label class="portico-look__set">
					<input type="radio" name="<?php echo esc_attr( $name ); ?>[preset]" value="<?php echo esc_attr( $set ); ?>"<?php checked( $look['preset'], $set ); ?>>
					<?php portico_look_thumb( $colors ); ?>
					<span><?php echo esc_html( $labels['preset']['choices'][ $set ] ); ?></span>
				</label>
			<?php endforeach; ?>
		</div>
		<div class="portico-look__work">
			<div class="portico-look__groups">
				<?php foreach ( portico_look_groups() as $slug => $group ) : ?>
					<details class="portico-look__group"<?php echo in_array( $slug, array( 'layout', 'colors' ), true ) ? ' open' : ''; ?>>
						<summary><?php echo esc_html( $group[0] ); ?><span class="portico-look__value"></span></summary>
						<div class="portico-look__fields">
							<?php
							foreach ( $group[1] as $key ) {
								portico_look_control( $id, $name, $key, $look, $sets[ $look['preset'] ], $labels[ $key ] );
							}
							?>
						</div>
					</details>
				<?php endforeach; ?>
			</div>
			<div class="portico-look__preview">
				<div class="portico-look__bar">
					<label>
						<?php esc_html_e( 'Screen', 'portico-login' ); ?>
						<select data-preview-screen>
							<?php foreach ( portico_preview_screens() as $screen => $title ) : ?>
								<option value="<?php echo esc_attr( $screen ); ?>"><?php echo esc_html( $title ); ?></option>
							<?php endforeach; ?>
						</select>
					</label>
					<?php if ( portico_preview_modes() ) : ?>
						<label>
							<?php esc_html_e( 'Shown as', 'portico-login' ); ?>
							<select data-preview-mode>
								<option value=""><?php esc_html_e( 'Page', 'portico-login' ); ?></option>
								<?php foreach ( portico_preview_modes() as $mode => $title ) : ?>
									<option value="<?php echo esc_attr( $mode ); ?>"><?php echo esc_html( $title ); ?></option>
								<?php endforeach; ?>
							</select>
						</label>
					<?php endif; ?>
					<div class="portico-look__device" role="group" aria-label="<?php esc_attr_e( 'Preview width', 'portico-login' ); ?>">
						<button type="button" data-preview-device="desktop" aria-pressed="true"><?php esc_html_e( 'Computer', 'portico-login' ); ?></button>
						<button type="button" data-preview-device="phone" aria-pressed="false"><?php esc_html_e( 'Phone', 'portico-login' ); ?></button>
					</div>
				</div>
				<div class="portico-look__stage" data-device="desktop">
					<?php // Without allow-scripts and allow-forms: nothing runs or submits in the preview. ?>
					<iframe title="<?php esc_attr_e( 'Preview of the sign-in screen', 'portico-login' ); ?>" sandbox="allow-same-origin" tabindex="-1"></iframe>
				</div>
				<p class="portico-look__status" role="status"></p>
				<p class="portico-field__help"><?php esc_html_e( 'The preview shows changes that are not saved yet. Nobody signs in here.', 'portico-login' ); ?></p>
				<button class="portico-button portico-look__ghost" type="reset"><?php esc_html_e( 'Undo unsaved changes', 'portico-login' ); ?></button>
			</div>
		</div>
	</div>
	<?php
}

/**
 * Preset thumbnail.
 *
 * @param array $c Colors.
 */
function portico_look_thumb( array $c ) {
	?>
	<svg viewBox="0 0 240 130" aria-hidden="true" focusable="false" fill="none">
		<path d="M0 0h240v130H0z" fill="<?php echo esc_attr( $c['bg'] ); ?>"/>
		<g stroke="<?php echo esc_attr( $c['ring'] ); ?>"><circle cx="66" cy="65" r="17"/><circle cx="66" cy="65" r="31"/><circle cx="66" cy="65" r="48"/></g>
		<path d="M0 65h18" stroke="<?php echo esc_attr( $c['bg-accent'] ); ?>" stroke-width="2"/>
		<circle cx="66" cy="65" r="5" fill="<?php echo esc_attr( $c['control'] ); ?>"/>
		<path d="M132 0h108v130H132z" fill="<?php echo esc_attr( $c['panel'] ); ?>"/>
		<path d="M132 0v130" stroke="<?php echo esc_attr( $c['hair'] ); ?>"/>
		<path d="M152 38h68v13h-68zM152 58h68v13h-68z" stroke="<?php echo esc_attr( $c['control'] ); ?>"/>
		<path d="M152 80h68v13h-68z" fill="<?php echo esc_attr( $c['accent'] ); ?>"/>
	</svg>
	<?php
}

/**
 * One look field.
 *
 * @param string $id     Block identifier.
 * @param string $name   Block name.
 * @param string $key    Setting key.
 * @param array  $look   Look.
 * @param array  $set    Preset colors and sizes are hints in empty fields.
 * @param array  $labels Texts: label, help, choices.
 */
function portico_look_control( $id, $name, $key, array $look, array $set, array $labels ) {
	$field = portico_look_fields()[ $key ];
	$value = $look[ $key ];
	$id   .= '-' . $key;
	$name .= '[' . $key . ']';
	$when  = PORTICO_LOOK_WHEN[ $key ] ?? '';
	$help  = $labels['help'] ?? '';
	$note  = $help ? $id . '-help' : '';
	$tip   = 'bg_end' === $key ? $set['bg'] : ( $set[ $key ] ?? '' );

	list( $on, $wanted ) = $when ? explode( '=', $when ) : array( '', '' );
	printf(
		'<div class="portico-field portico-field--%s"%s%s>',
		esc_attr( $field['type'] ),
		$when ? ' data-when="' . esc_attr( $when ) . '"' : '',
		$when && $look[ $on ] !== $wanted ? ' hidden' : ''
	);
	if ( 'image' === $field['type'] ) {
		printf( '<span class="portico-field__label" id="%s-label">%s</span>', esc_attr( $id ), esc_html( $labels['label'] ) );
	} else {
		printf( '<label class="portico-field__label" for="%s">%s</label>', esc_attr( $id ), esc_html( $labels['label'] ) );
	}

	switch ( $field['type'] ) {
		case 'bool':
			printf( '<input type="hidden" name="%2$s" value=""><input type="checkbox" id="%1$s" name="%2$s" value="1"%3$s>', esc_attr( $id ), esc_attr( $name ), checked( $value, true, false ) );
			break;

		case 'select':
			printf( '<select id="%s" name="%s" data-key="%s" aria-describedby="%s">', esc_attr( $id ), esc_attr( $name ), esc_attr( $key ), esc_attr( $note ) );
			foreach ( $field['choices'] as $choice ) {
				printf( '<option value="%s"%s>%s</option>', esc_attr( $choice ), selected( $value, $choice, false ), esc_html( $labels['choices'][ $choice ] ) );
			}
			echo '</select>';
			break;

		case 'number':
			printf(
				'<input type="number" id="%s" name="%s" value="%s" min="%d" max="%d" placeholder="%s" data-set-key="%s">',
				esc_attr( $id ),
				esc_attr( $name ),
				esc_attr( $value ),
				(int) $field['min'],
				(int) $field['max'],
				'' === $field['default'] ? esc_attr( $tip ) : '',
				'' === $field['default'] ? esc_attr( $key ) : ''
			);
			break;

		case 'color':
			printf(
				'<span class="portico-look__color"><input type="color" value="%4$s" aria-label="%5$s"><input type="text" id="%1$s" name="%2$s" value="%3$s" placeholder="%6$s" data-set-key="%7$s" pattern="#([0-9a-fA-F]{3}|[0-9a-fA-F]{6})" spellcheck="false" autocomplete="off" aria-describedby="%8$s"></span>',
				esc_attr( $id ),
				esc_attr( $name ),
				esc_attr( $value ),
				esc_attr( '' === $value ? $tip : $value ),
				/* translators: %s: name of the color setting. */
				esc_attr( sprintf( __( '%s: palette', 'portico-login' ), $labels['label'] ) ),
				esc_attr( $tip ),
				esc_attr( 'bg_end' === $key ? 'bg' : $key ),
				esc_attr( $note )
			);
			break;

		case 'image':
			?>
			<span class="portico-look__image" role="group" aria-labelledby="<?php echo esc_attr( $id ); ?>-label">
				<input type="hidden" name="<?php echo esc_attr( $name ); ?>" value="<?php echo esc_attr( $value ); ?>">
				<span class="portico-look__picture"><?php echo wp_get_attachment_image( $value, 'medium', false, array( 'alt' => '' ) ); ?></span>
				<button class="portico-button portico-look__ghost" type="button" data-image="choose"><?php esc_html_e( 'Choose image', 'portico-login' ); ?></button>
				<button class="portico-button portico-look__ghost" type="button" data-image="remove"<?php echo $value ? '' : ' hidden'; ?>><?php esc_html_e( 'Remove image', 'portico-login' ); ?></button>
			</span>
			<?php
			break;

		case 'textarea':
			printf( '<textarea id="%s" name="%s" rows="3" maxlength="400" aria-describedby="%s">%s</textarea>', esc_attr( $id ), esc_attr( $name ), esc_attr( $note ), esc_textarea( $value ) );
			break;

		default:
			printf( '<input type="text" id="%s" name="%s" value="%s" maxlength="400" aria-describedby="%s">', esc_attr( $id ), esc_attr( $name ), esc_attr( $value ), esc_attr( $note ) );
	}

	if ( $help ) {
		printf( '<p class="portico-field__help" id="%s">%s</p>', esc_attr( $note ), esc_html( $help ) );
	}
	echo '</div>';
}
