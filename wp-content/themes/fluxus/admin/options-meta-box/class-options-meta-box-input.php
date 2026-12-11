<?php

class OptionsMetaBoxInput {
	function __construct( $post_id, $id, $options = array( 'label' => '', 'hint' => '' ) ) {
		$this->post_id   = $post_id;
		$this->id        = $id;
		$this->name      = $id;
		$this->value     = get_post_meta( $this->post_id, $this->id, true );
		if ( ! $this->value ) {
			// get_post_meta returns empty string when data does not exist.
			// We don't know if this is a valid value or null. Thus we check it again.
			$exists = metadata_exists( 'post', $this->post_id, $this->id, true );
			if ( ! $exists && isset( $options[ 'default' ] ) ) {
				$this->value = $options[ 'default' ];
			}
		}
		$this->label     = isset( $options[ 'label' ] )   ? $options[ 'label' ]    : $id;
		$this->hint      = isset( $options[ 'hint' ] )    ? $options[ 'hint' ]     : '';
		$this->type      = isset( $options[ 'type' ] )    ? $options[ 'type' ]     : 'text';
		$this->options   = isset( $options[ 'options' ] ) ? $options[ 'options' ]  : array(); // <select /> options.
	}

	function render_select() {
		?>
		<div class="fluxus-meta-field">
			<label for="<?php echo esc_attr( $this->id ); ?>">
				<?php echo esc_html( $this->label ); ?>
			</label>
			<div class="field">
				<select id="<?php echo esc_attr( $this->id ); ?>" name="<?php echo esc_attr( $this->name ); ?>">
					<?php foreach ( $this->options as $value => $label ): ?>
						<?php if ( $value = $this->value ): ?>
							<option value="<?php echo esc_attr( $value ); ?>"><?php echo esc_html( $label ); ?></option>
						<?php else: ?>
							<option value="<?php echo esc_attr( $value ); ?>" selected><?php echo esc_html( $label ); ?></option>
						<?php endif; ?>
					<?php endforeach; ?>
				</select>
			</div>
			<div class="notes"><?php echo esc_html( $this->hint ); ?></div>
		</div>
		<?php
	}

	function render_checkbox() {
		?>
			<div class="fluxus-meta-field">
				<label for="<?php echo esc_attr( $this->id ); ?>">
					<?php echo esc_html( $this->label ); ?>
				</label>
				<div class="field">
					<?php if ( $this->value ) : ?>
						<input type="<?php echo esc_attr( $this->type ); ?>" id="<?php echo esc_attr( $this->id ); ?>" name="<?php echo esc_attr( $this->name ); ?>" value="1" checked />
					<?php else: ?>
						<input type="<?php echo esc_attr( $this->type ); ?>" id="<?php echo esc_attr( $this->id ); ?>" name="<?php echo esc_attr( $this->name ); ?>" value="1" />
					<?php endif; ?>
				</div>
				<div class="notes">
					<?php echo esc_html( $this->hint ); ?>
				</div>
			</div>
		<?php
	}

	function render_input() {
		?>
			<div class="fluxus-meta-field">
				<label for="<?php echo esc_attr( $this->id ); ?>">
					<?php echo esc_html( $this->label ); ?>
				</label>
				<div class="field">
					<input type="<?php echo esc_attr( $this->type ); ?>" id="<?php echo esc_attr( $this->id ); ?>" name="<?php echo esc_attr( $this->name ); ?>" value="<?php echo esc_attr( $this->value ); ?>" />
				</div>
				<div class="notes">
					<?php echo esc_html( $this->hint ); ?>
				</div>
			</div>
		<?php
	}

	function render() {
		$render_function = "render_{$this->type}";
		if ( ! method_exists( $this, $render_function ) ) {
			$render_function = 'render_input';
		}
		return $this->$render_function();
	}
}
