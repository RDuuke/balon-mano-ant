<?php
/**
 * Registro del dominio persistente de LABM.
 *
 * @package LABM_Core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Version del esquema de capacidades. */
const LABM_CORE_CAPABILITIES_VERSION = '8';
/** Version del vocabulario administrativo de documentos. */
const LABM_CORE_DOCUMENT_TYPES_VERSION = '1';
/** Version de las rutas publicas del dominio. */
const LABM_CORE_REWRITE_VERSION = '1';
/** Tamano del lienzo cuadrado de los logos de clubes. */
const LABM_CORE_CLUB_LOGO_SIZE = 1000;
/** Margen interno del lienzo normalizado de los logos de clubes. */
const LABM_CORE_CLUB_LOGO_PADDING = 100;
/** Meta interna que guarda la fuente del logo normalizado. */
const LABM_CORE_CLUB_LOGO_SOURCE_META = '_labm_club_logo_source_id';
/** Meta interna que guarda el adjunto del logo normalizado. */
const LABM_CORE_CLUB_LOGO_VARIANT_META = '_labm_club_logo_variant_id';

/** Carga traducciones del plugin. */
function labm_core_load_textdomain() {
	load_plugin_textdomain( 'labm-core', false, dirname( plugin_basename( __DIR__ ) ) . '/languages' );
}
add_action( 'init', 'labm_core_load_textdomain', 1 );

/** Registra tipos de contenido y taxonomias del dominio. */
function labm_core_register_content_types() {
	$types = array(
		'labm_actualidad' => array( __( 'Actualidad', 'labm-core' ), __( 'Entrada de actualidad', 'labm-core' ), 'labm_actualidad', 'labm_actualidades' ),
		'labm_seleccion'  => array( __( 'Selecciones', 'labm-core' ), __( 'Selección', 'labm-core' ), 'labm_seleccion', 'labm_selecciones' ),
		'labm_club'       => array( __( 'Clubes', 'labm-core' ), __( 'Club', 'labm-core' ), 'labm_club', 'labm_clubes' ),
		'labm_documento'  => array( __( 'Documentos', 'labm-core' ), __( 'Documento', 'labm-core' ), 'labm_documento', 'labm_documentos' ),
		'labm_org_item' => array( __( 'Organigrama', 'labm-core' ), __( 'Item del organigrama', 'labm-core' ), 'labm_org_item', 'labm_org_items' ),
	);

	foreach ( $types as $post_type => $names ) {
		$singular = $names[2];
		$plural   = $names[3];
		$supports = array( 'title', 'editor', 'excerpt', 'thumbnail' );
		if ( 'labm_club' !== $post_type ) {
			$supports[] = 'custom-fields';
		}
		if ( 'labm_org_item' === $post_type ) {
			$supports[] = 'page-attributes';
		}
		register_post_type(
			$post_type,
			array(
				'labels'          => array(
					'name'          => $names[0],
					'singular_name' => $names[1],
					'menu_name'     => $names[0],
					'all_items'     => sprintf( __( 'Todos los %s', 'labm-core' ), strtolower( $names[0] ) ),
					'add_new'       => __( 'Añadir nuevo', 'labm-core' ),
					'add_new_item'  => sprintf(
						/* translators: %s: singular content type label. */
						__( 'Añadir %s', 'labm-core' ),
						$names[1]
					),
				),
				'public'          => 'labm_org_item' !== $post_type,
				'show_ui'         => true,
				'show_in_menu'    => true,
				'show_in_rest'    => true,
				'publicly_queryable' => 'labm_org_item' !== $post_type,
				'has_archive'     => 'labm_org_item' !== $post_type,
				'rewrite'         => array(
					'slug' => 'labm_seleccion' === $post_type ? 'selecciones' : substr( $post_type, 5 ),
				),
				'supports'        => $supports,
				'capability_type' => array( $singular, $plural ),
				'map_meta_cap'    => true,
				'menu_icon'      => 'labm_org_item' === $post_type ? 'dashicons-networking' : null,
			)
		);
	}

	register_taxonomy(
		'labm_modalidad',
		array( 'labm_seleccion' ),
		array(
			'labels'       => array(
				'name'          => __( 'Modalidades', 'labm-core' ),
				'singular_name' => __( 'Modalidad', 'labm-core' ),
			),
			'public'       => true,
			'hierarchical' => true,
			'show_in_rest' => true,
		)
	);

	register_taxonomy(
		'labm_categoria',
		array( 'labm_actualidad' ),
		array(
			'labels'       => array(
				'name'          => __( 'Categorías', 'labm-core' ),
				'singular_name' => __( 'Categoría', 'labm-core' ),
			),
			'public'       => true,
			'hierarchical' => true,
			'show_in_rest' => true,
		)
	);

	register_taxonomy(
		'labm_documento_categoria',
		array( 'labm_documento' ),
		array(
			'labels'            => array(
				'name'          => __( 'Categorías de documentos', 'labm-core' ),
				'singular_name' => __( 'Categoría de documento', 'labm-core' ),
			),
			'public'            => true,
			'hierarchical'      => true,
			'show_in_rest'      => true,
			'show_admin_column' => true,
			'meta_box_cb'       => false,
			'capabilities'      => array(
				'manage_terms' => 'manage_labm_documento_types',
				'edit_terms'   => 'manage_labm_documento_types',
				'delete_terms' => 'manage_labm_documento_types',
				'assign_terms' => 'assign_labm_documento_types',
			),
		)
	);

	register_taxonomy(
		'labm_org_grupo',
		array( 'labm_org_item' ),
		array(
			'labels'            => array(
				'name'          => __( 'Grupos del organigrama', 'labm-core' ),
				'singular_name' => __( 'Grupo del organigrama', 'labm-core' ),
			),
			'public'            => false,
			'show_ui'           => true,
			'show_in_rest'      => true,
			'hierarchical'      => true,
			'show_admin_column' => true,
			'rewrite'           => false,
		)
	);

}
add_action( 'init', 'labm_core_register_content_types', 5 );

/** Oculta el editor genérico de metadatos en Documentos, que usa controles dedicados. */
function labm_core_hide_document_custom_fields_meta_box() {
	remove_meta_box( 'postcustom', 'labm_documento', 'normal' );
}
add_action( 'add_meta_boxes_labm_documento', 'labm_core_hide_document_custom_fields_meta_box', 100 );

/** Muestra una ayuda contextual para los campos personalizados técnicos. */
function labm_core_render_editor_guidance_notice() {
	$screen = get_current_screen();
	if ( ! $screen || ! in_array( $screen->base, array( 'post', 'post-new' ), true ) ) {
		return;
	}

	$guidance = array(
		'labm_actualidad' => array(
			__( 'Datos adicionales de Actualidad', 'labm-core' ),
			__( 'Usa solo Fecha del evento (labm_fecha_evento) cuando la noticia anuncie una fecha. El campo es opcional y debe escribirse como fecha calendario.', 'labm-core' ),
		),
		'labm_seleccion' => array(
			__( 'Datos adicionales de Selecciones', 'labm-core' ),
			__( 'Usa solo Modalidad detallada (labm_modalidad_detalle) cuando necesites ampliar la clasificación. La modalidad principal se elige en la taxonomía Modalidades.', 'labm-core' ),
		),
	);

	if ( empty( $guidance[ $screen->post_type ] ) ) {
		return;
	}

	$notice = $guidance[ $screen->post_type ];
	echo '<div class="notice notice-info inline"><p><strong>' . esc_html( $notice[0] ) . '</strong> ' . esc_html( $notice[1] ) . '</p></div>';
}
add_action( 'admin_notices', 'labm_core_render_editor_guidance_notice', 20 );

/**
 * Valida una fecha ISO real.
 *
 * @param mixed $value Valor recibido.
 * @return bool
 */
function labm_core_validate_iso_date( $value ) {
	if ( ! is_string( $value ) ) {
		return false;
	}
	$date = DateTimeImmutable::createFromFormat( '!Y-m-d', $value );
	return $date instanceof DateTimeImmutable && $date->format( 'Y-m-d' ) === $value;
}

/**
 * Sanitiza una fecha ISO o devuelve cadena vacia.
 *
 * @param mixed $value Valor recibido.
 * @return string
 */
function labm_core_sanitize_iso_date( $value ) {
	return labm_core_validate_iso_date( $value ) ? $value : '';
}

/**
 * Normaliza un identificador editorial o devuelve un error verificable.
 *
 * @param mixed $value Valor editorial.
 * @return string|WP_Error
 */
function labm_core_validate_identifier( $value ) {
	$identifier = sanitize_title( (string) $value );
	return '' !== $identifier ? $identifier : new WP_Error( 'labm_invalid_identifier', __( 'El identificador no contiene caracteres vÃ¡lidos.', 'labm-core' ) );
}

/**
 * Valida los campos minimos antes de publicar una entidad.
 *
 * @param string $post_type Tipo de contenido.
 * @param array  $data Datos propuestos.
 * @return true|WP_Error
 */
function labm_core_validate_publishable( $post_type, $data ) {
	$required = 'labm_documento' === $post_type
		? array( 'post_title', 'labm_documento_pdf_id' )
		: ( 'labm_org_item' === $post_type ? array( 'post_title' ) : array( 'post_title', 'post_content' ) );
	$missing  = array();
	foreach ( $required as $field ) {
		if ( empty( trim( (string) ( $data[ $field ] ?? '' ) ) ) ) {
			$missing[] = $field;
		}
	}
	return $missing ? new WP_Error( 'labm_incomplete_content', __( 'Completa los campos obligatorios antes de publicar.', 'labm-core' ), $missing ) : true;
}

/**
 * Comprueba compatibilidad antes de liberar, sin mutar contenido.
 *
 * @param array $requirements Versiones minimas.
 * @param array $runtime Versiones observadas.
 * @return true|WP_Error
 */
function labm_core_validate_runtime_compatibility( $requirements, $runtime ) {
	foreach (
		array(
			'php'       => 'PHP',
			'wordpress' => 'WordPress',
		) as $key => $label
	) {
		if ( empty( $requirements[ $key ] ) || empty( $runtime[ $key ] ) || version_compare( $runtime[ $key ], $requirements[ $key ], '<' ) ) {
			return new WP_Error( 'labm_incompatible_runtime', sprintf( ' %s incompatible: se requiere %s y se detectÃ³ %s. La liberaciÃ³n fue bloqueada.', $label, (string) ( $requirements[ $key ] ?? '?' ), (string) ( $runtime[ $key ] ?? '?' ) ) );
		}
	}
	return true;
}

/**
 * Autoriza metadatos usando la capacidad de edicion del contenido.
 *
 * @param bool   $allowed Valor previo.
 * @param string $meta_key Clave.
 * @param int    $post_id ID del contenido.
 * @return bool
 */
function labm_core_auth_post_meta( $allowed, $meta_key, $post_id ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed
	return current_user_can( 'edit_post', $post_id );
}

/**
 * Sanea la URL externa opcional de un club.
 *
 * @param string $value URL propuesta.
 * @return string
 */
function labm_core_sanitize_club_url( $value ) {
	$url = esc_url_raw( trim( (string) $value ), array( 'http', 'https' ) );
	if ( '' === $url ) {
		return '';
	}

	$parts = wp_parse_url( $url );
	if ( ! is_array( $parts ) || empty( $parts['scheme'] ) || empty( $parts['host'] ) ) {
		return '';
	}

	return $url;
}

/** Registra metadatos editables por REST. */
function labm_core_register_meta() {
	$fields = array(
		'labm_actualidad' => array( 'labm_fecha_evento' => 'labm_core_sanitize_iso_date' ),
		'labm_seleccion'  => array( 'labm_modalidad_detalle' => 'sanitize_text_field' ),
		'labm_club'       => array( 'labm_club_url' => 'labm_core_sanitize_club_url' ),
		'labm_documento'  => array(),
		'labm_org_item' => array(),
	);

	foreach ( $fields as $post_type => $meta_fields ) {
		foreach ( $meta_fields as $key => $sanitize_callback ) {
			register_post_meta(
				$post_type,
				$key,
				array(
					'type'              => 'string',
					'single'            => true,
					'show_in_rest'      => true,
					'sanitize_callback' => $sanitize_callback,
					'auth_callback'     => 'labm_core_auth_post_meta',
				)
			);
		}
	}

	register_post_meta(
		'labm_documento',
		'labm_documento_pdf_id',
		array(
			'type'              => 'integer',
			'single'            => true,
			'default'           => 0,
			'show_in_rest'      => array(
				'schema' => array(
					'type'    => 'integer',
					'minimum' => 0,
				),
			),
			'sanitize_callback' => 'absint',
			'auth_callback'     => 'labm_core_auth_post_meta',
		)
	);

	register_post_meta(
		'labm_documento',
		'labm_documento_fecha',
		array(
			'type'              => 'string',
			'single'            => true,
			'default'           => '',
			'show_in_rest'      => array(
				'schema' => array(
					'type'    => 'string',
					'pattern' => '^(?:\\d{4}-\\d{2}-\\d{2})?$',
				),
			),
			'sanitize_callback' => 'labm_core_sanitize_iso_date',
			'auth_callback'     => 'labm_core_auth_post_meta',
		)
	);
}
add_action( 'init', 'labm_core_register_meta', 6 );

/** Registra el campo de URL externa en el editor de Clubes. */
function labm_core_register_club_url_meta_box() {
	add_meta_box(
		'labm-club-url',
		__( 'Enlace del club', 'labm-core' ),
		'labm_core_render_club_url_meta_box',
		'labm_club',
		'side',
		'high'
	);
}
add_action( 'add_meta_boxes_labm_club', 'labm_core_register_club_url_meta_box' );

/** Renderiza el campo opcional de URL externa de un club. */
function labm_core_render_club_url_meta_box( $post ) {
	$url = (string) get_post_meta( $post->ID, 'labm_club_url', true );
	wp_nonce_field( 'labm_save_club_url', '_labm_club_url_nonce' );
	?>
	<p>
		<label for="labm-club-url-field"><strong><?php esc_html_e( 'URL externa', 'labm-core' ); ?></strong></label>
		<input class="widefat" type="url" id="labm-club-url-field" name="labm_club_url" value="<?php echo esc_attr( $url ); ?>" placeholder="https://ejemplo.org/" aria-describedby="labm-club-url-help">
	</p>
	<p id="labm-club-url-help" class="description"><?php esc_html_e( 'Opcional. Si lo dejas vacío, el logo y el nombre no enlazarán a ninguna página desde el Inicio.', 'labm-core' ); ?></p>
	<?php
}

/** Guarda la URL externa opcional de un club desde el editor. */
function labm_core_save_club_url( $post_id, $post ) {
	if ( ! $post instanceof WP_Post || 'labm_club' !== $post->post_type ) {
		return;
	}
	if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
		return;
	}
	if ( wp_is_post_revision( $post_id ) || ! isset( $_POST['_labm_club_url_nonce'] ) ) {
		return;
	}
	$nonce = sanitize_text_field( wp_unslash( $_POST['_labm_club_url_nonce'] ) );
	if ( ! wp_verify_nonce( $nonce, 'labm_save_club_url' ) || ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}

	$raw_url = isset( $_POST['labm_club_url'] ) && is_string( $_POST['labm_club_url'] ) ? wp_unslash( $_POST['labm_club_url'] ) : '';
	$url     = labm_core_sanitize_club_url( $raw_url );
	if ( '' === $url ) {
		delete_post_meta( $post_id, 'labm_club_url' );
		return;
	}
	update_post_meta( $post_id, 'labm_club_url', $url );
}
add_action( 'save_post_labm_club', 'labm_core_save_club_url', 10, 2 );

/**
 * Devuelve los componentes de color de un pixel GD.
 *
 * @param GdImage $image Imagen GD.
 * @param int      $x Coordenada horizontal.
 * @param int      $y Coordenada vertical.
 * @return array
 */
function labm_core_club_logo_pixel( $image, $x, $y ) {
	$index = imagecolorat( $image, $x, $y );
	$color = imagecolorsforindex( $image, $index );
	return array(
		'red'   => (int) $color['red'],
		'green' => (int) $color['green'],
		'blue'  => (int) $color['blue'],
		'alpha' => (int) $color['alpha'],
	);
}

/**
 * Comprueba si dos colores estan suficientemente proximos.
 *
 * @param array $left Color izquierdo.
 * @param array $right Color derecho.
 * @param int   $tolerance Tolerancia por componente.
 * @return bool
 */
function labm_core_club_logo_colors_match( $left, $right, $tolerance = 18 ) {
	return abs( $left['red'] - $right['red'] ) <= $tolerance
		&& abs( $left['green'] - $right['green'] ) <= $tolerance
		&& abs( $left['blue'] - $right['blue'] ) <= $tolerance
		&& abs( $left['alpha'] - $right['alpha'] ) <= $tolerance;
}

/**
 * Devuelve el cuadro que contiene el contenido no perteneciente al fondo.
 *
 * @param GdImage $image Imagen GD.
 * @param int      $width Ancho de la imagen.
 * @param int      $height Alto de la imagen.
 * @return array
 */
function labm_core_club_logo_content_bounds( $image, $width, $height ) {
	$corners = array(
		labm_core_club_logo_pixel( $image, 0, 0 ),
		labm_core_club_logo_pixel( $image, $width - 1, 0 ),
		labm_core_club_logo_pixel( $image, 0, $height - 1 ),
		labm_core_club_logo_pixel( $image, $width - 1, $height - 1 ),
	);
	$transparent_background = true;
	foreach ( $corners as $corner ) {
		if ( $corner['alpha'] < 120 ) {
			$transparent_background = false;
			break;
		}
	}
	$background = $corners[0];
	$solid_background = ! $transparent_background;
	if ( $solid_background ) {
		foreach ( $corners as $corner ) {
			if ( ! labm_core_club_logo_colors_match( $background, $corner ) ) {
				$solid_background = false;
				break;
			}
		}
	}
	if ( ! $transparent_background && ! $solid_background ) {
		return array( 0, 0, $width, $height, false );
	}

	$step  = max( 1, (int) ceil( max( $width, $height ) / 1200 ) );
	$left  = $width;
	$top   = $height;
	$right = -1;
	$bottom = -1;
	for ( $y = 0; $y < $height; $y += $step ) {
		for ( $x = 0; $x < $width; $x += $step ) {
			$pixel = labm_core_club_logo_pixel( $image, $x, $y );
			$is_background = $transparent_background
				? $pixel['alpha'] >= 120
				: labm_core_club_logo_colors_match( $background, $pixel );
			if ( $is_background ) {
				continue;
			}
			$left   = min( $left, $x );
			$top    = min( $top, $y );
			$right  = max( $right, $x );
			$bottom = max( $bottom, $y );
		}
	}
	if ( $right < $left || $bottom < $top ) {
		return array( 0, 0, $width, $height, $transparent_background );
	}
	return array( $left, $top, $right - $left + 1, $bottom - $top + 1, $transparent_background );
}

/**
 * Crea el archivo PNG cuadrado y normalizado de un logo de club.
 *
 * @param int $source_id ID del adjunto original.
 * @param int $club_id ID del club.
 * @return int|WP_Error ID del nuevo adjunto o error.
 */
function labm_core_create_club_logo_variant( $source_id, $club_id ) {
	$source_file = get_attached_file( $source_id );
	if ( ! is_string( $source_file ) || '' === $source_file || ! is_readable( $source_file ) || ! function_exists( 'imagecreatefromstring' ) ) {
		return new WP_Error( 'labm_club_logo_unavailable', __( 'No se pudo leer el logo del club.', 'labm-core' ) );
	}
	$source_data = file_get_contents( $source_file ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- El origen es un archivo local de uploads.
	$source      = false === $source_data ? false : imagecreatefromstring( $source_data );
	if ( ! $source ) {
		return new WP_Error( 'labm_club_logo_unsupported', __( 'El formato del logo del club no puede normalizarse.', 'labm-core' ) );
	}

	$source_width  = imagesx( $source );
	$source_height = imagesy( $source );
	$bounds       = labm_core_club_logo_content_bounds( $source, $source_width, $source_height );
	$left         = $bounds[0];
	$top          = $bounds[1];
	$content_width  = $bounds[2];
	$content_height = $bounds[3];
	$transparent  = $bounds[4];
	$canvas       = imagecreatetruecolor( LABM_CORE_CLUB_LOGO_SIZE, LABM_CORE_CLUB_LOGO_SIZE );
	if ( ! $canvas ) {
		imagedestroy( $source );
		return new WP_Error( 'labm_club_logo_canvas', __( 'No se pudo crear el lienzo del logo.', 'labm-core' ) );
	}
	imagealphablending( $canvas, false );
	imagesavealpha( $canvas, true );
	$background = $transparent
		? imagecolorallocatealpha( $canvas, 255, 255, 255, 127 )
		: imagecolorallocate( $canvas, 255, 255, 255 );
	imagefilledrectangle( $canvas, 0, 0, LABM_CORE_CLUB_LOGO_SIZE - 1, LABM_CORE_CLUB_LOGO_SIZE - 1, $background );

	$available = LABM_CORE_CLUB_LOGO_SIZE - ( 2 * LABM_CORE_CLUB_LOGO_PADDING );
	$scale     = min( $available / $content_width, $available / $content_height );
	$target_width  = max( 1, (int) round( $content_width * $scale ) );
	$target_height = max( 1, (int) round( $content_height * $scale ) );
	$target_left   = (int) round( ( LABM_CORE_CLUB_LOGO_SIZE - $target_width ) / 2 );
	$target_top    = (int) round( ( LABM_CORE_CLUB_LOGO_SIZE - $target_height ) / 2 );
	imagecopyresampled( $canvas, $source, $target_left, $target_top, $left, $top, $target_width, $target_height, $content_width, $content_height );

	$upload = wp_upload_dir();
	if ( ! empty( $upload['error'] ) || ! wp_mkdir_p( $upload['path'] ) ) {
		imagedestroy( $source );
		imagedestroy( $canvas );
		return new WP_Error( 'labm_club_logo_upload_dir', __( 'No se pudo preparar el almacenamiento del logo.', 'labm-core' ) );
	}
	$base_name = sanitize_title( get_the_title( $club_id ) );
	if ( '' === $base_name ) {
		$base_name = 'club-' . $club_id;
	}
	$filename  = wp_unique_filename( $upload['path'], $base_name . '-logo-1000x1000.png' );
	$file      = trailingslashit( $upload['path'] ) . $filename;
	$saved     = imagepng( $canvas, $file, 6 );
	imagedestroy( $source );
	imagedestroy( $canvas );
	if ( ! $saved || ! is_readable( $file ) ) {
		if ( is_file( $file ) ) {
			wp_delete_file( $file );
		}
		return new WP_Error( 'labm_club_logo_save', __( 'No se pudo guardar el logo normalizado.', 'labm-core' ) );
	}

	if ( ! function_exists( 'wp_insert_attachment' ) || ! function_exists( 'wp_generate_attachment_metadata' ) ) {
		require_once ABSPATH . 'wp-admin/includes/image.php';
	}
	$attachment_id = wp_insert_attachment(
		array(
			'post_mime_type' => 'image/png',
			/* translators: %s: club title. */
			'post_title'     => sprintf( __( '%s — logo normalizado', 'labm-core' ), get_the_title( $club_id ) ),
			'post_status'    => 'inherit',
			'post_parent'    => $club_id,
		),
		$file,
		$club_id,
		true
	);
	if ( is_wp_error( $attachment_id ) ) {
		wp_delete_file( $file );
		return $attachment_id;
	}
	$metadata = wp_generate_attachment_metadata( $attachment_id, $file );
	if ( is_array( $metadata ) ) {
		wp_update_attachment_metadata( $attachment_id, $metadata );
	}
	return (int) $attachment_id;
}

/**
 * Elimina la variante normalizada asociada a un club.
 *
 * @param int $club_id ID del club.
 * @return void
 */
function labm_core_delete_club_logo_variant( $club_id ) {
	$variant_id = absint( get_post_meta( $club_id, LABM_CORE_CLUB_LOGO_VARIANT_META, true ) );
	if ( $variant_id > 0 && 'attachment' === get_post_type( $variant_id ) ) {
		wp_delete_attachment( $variant_id, true );
	}
	delete_post_meta( $club_id, LABM_CORE_CLUB_LOGO_SOURCE_META );
	delete_post_meta( $club_id, LABM_CORE_CLUB_LOGO_VARIANT_META );
}

/**
 * Sincroniza el logo normalizado de un club al guardar su contenido.
 *
 * @param int     $post_id ID del club.
 * @param WP_Post $post Objeto del club.
 * @return void
 */
function labm_core_sync_club_logo( $post_id, $post ) {
	if ( ! $post instanceof WP_Post || 'labm_club' !== $post->post_type || wp_is_post_revision( $post_id ) ) {
		return;
	}
	$source_id  = absint( get_post_thumbnail_id( $post_id ) );
	$variant_id = absint( get_post_meta( $post_id, LABM_CORE_CLUB_LOGO_VARIANT_META, true ) );
	$stored_source_id = absint( get_post_meta( $post_id, LABM_CORE_CLUB_LOGO_SOURCE_META, true ) );
	if ( ! $source_id || ! wp_attachment_is_image( $source_id ) ) {
		if ( $variant_id ) {
			labm_core_delete_club_logo_variant( $post_id );
		}
		return;
	}
	if ( $source_id === $stored_source_id && $variant_id && wp_attachment_is_image( $variant_id ) && get_attached_file( $variant_id ) ) {
		return;
	}
	$new_variant_id = labm_core_create_club_logo_variant( $source_id, $post_id );
	if ( is_wp_error( $new_variant_id ) ) {
		return;
	}
	if ( $variant_id && $variant_id !== $new_variant_id ) {
		wp_delete_attachment( $variant_id, true );
	}
	update_post_meta( $post_id, LABM_CORE_CLUB_LOGO_SOURCE_META, $source_id );
	update_post_meta( $post_id, LABM_CORE_CLUB_LOGO_VARIANT_META, $new_variant_id );
}
add_action( 'save_post_labm_club', 'labm_core_sync_club_logo', 20, 2 );

/**
 * Normaliza los logos de todos los clubes existentes.
 *
 * @return int Numero de logos procesados.
 */
function labm_core_normalize_existing_club_logos() {
	$clubs = get_posts(
		array(
			'post_type'      => 'labm_club',
			'post_status'    => 'any',
			'posts_per_page' => -1,
			'fields'         => 'all',
		)
	);
	$processed = 0;
	foreach ( $clubs as $club ) {
		$before = absint( get_post_meta( $club->ID, LABM_CORE_CLUB_LOGO_VARIANT_META, true ) );
		labm_core_sync_club_logo( $club->ID, $club );
		$after = absint( get_post_meta( $club->ID, LABM_CORE_CLUB_LOGO_VARIANT_META, true ) );
		if ( $after && $after !== $before ) {
			++$processed;
		}
	}
	return $processed;
}

/**
 * Limpia la variante interna cuando se elimina un club.
 *
 * @param int $post_id ID del contenido eliminado.
 * @return void
 */
function labm_core_cleanup_club_logo_on_delete( $post_id ) {
	if ( 'labm_club' === get_post_type( $post_id ) ) {
		labm_core_delete_club_logo_variant( $post_id );
	}
}
add_action( 'before_delete_post', 'labm_core_cleanup_club_logo_on_delete' );

/** Sincroniza el logo cuando cambia la imagen destacada fuera del guardado del club. */
function labm_core_sync_club_logo_after_thumbnail_change( $meta_id, $post_id, $meta_key ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundInExtendedClassAfterLastUsed
	if ( '_thumbnail_id' !== $meta_key || 'labm_club' !== get_post_type( $post_id ) ) {
		return;
	}
	$post = get_post( $post_id );
	if ( $post instanceof WP_Post ) {
		labm_core_sync_club_logo( $post_id, $post );
	}
}
add_action( 'added_post_meta', 'labm_core_sync_club_logo_after_thumbnail_change', 20, 3 );
add_action( 'updated_post_meta', 'labm_core_sync_club_logo_after_thumbnail_change', 20, 3 );

/**
 * Impide que usuarios sin gobierno alteren el vocabulario de documentos.
 *
 * Las operaciones internas sin usuario conservan compatibilidad con activación y CLI.
 *
 * @param string|WP_Error $term Nombre propuesto o error previo.
 * @param string          $taxonomy Taxonomía objetivo.
 * @return string|WP_Error
 */
function labm_core_authorize_document_type_mutation( $term, $taxonomy ) {
	// phpcs:ignore WordPress.WP.Capabilities.Unknown -- Capacidad registrada por labm_core_ensure_capabilities().
	if ( 'labm_documento_categoria' === $taxonomy && get_current_user_id() && ! current_user_can( 'manage_labm_documento_types' ) ) {
		return new WP_Error( 'labm_document_type_forbidden', __( 'No tienes permisos para administrar los tipos de documento.', 'labm-core' ) );
	}
	return $term;
}
add_filter( 'pre_insert_term', 'labm_core_authorize_document_type_mutation', 10, 2 );

/** Siembra idempotentemente los tipos administrativos de documento. */
function labm_core_document_admin_seed_types() {
	if ( ! taxonomy_exists( 'labm_documento_categoria' ) ) {
		return;
	}

	$types = array(
		'documento-general' => __( 'Documento general', 'labm-core' ),
		'acta'              => __( 'Acta', 'labm-core' ),
		'certificado'       => __( 'Certificado', 'labm-core' ),
		'circular'          => __( 'Circular', 'labm-core' ),
		'resolucion'        => __( 'Resolución', 'labm-core' ),
		'reglamento'        => __( 'Reglamento', 'labm-core' ),
		'informe'           => __( 'Informe', 'labm-core' ),
		'convocatoria'      => __( 'Convocatoria', 'labm-core' ),
		'otro'              => __( 'Otro', 'labm-core' ),
	);

	foreach ( $types as $slug => $name ) {
		if ( ! term_exists( $slug, 'labm_documento_categoria' ) ) {
			wp_insert_term( $name, 'labm_documento_categoria', array( 'slug' => $slug ) );
		}
	}
	update_option( 'labm_core_document_types_version', LABM_CORE_DOCUMENT_TYPES_VERSION, false );
}

/** Siembra el vocabulario solo cuando cambia su versión declarada. */
function labm_core_ensure_document_types() {
	if ( LABM_CORE_DOCUMENT_TYPES_VERSION === get_option( 'labm_core_document_types_version' ) ) {
		return;
	}
	labm_core_document_admin_seed_types();
}
add_action( 'init', 'labm_core_ensure_document_types', 21 );

/** Concede capacidades de dominio a roles editoriales autorizados. */
function labm_core_ensure_capabilities() {
	$selection = get_post_type_object( 'labm_seleccion' );
	if ( $selection ) {
		foreach ( array( 'administrator', 'editor' ) as $role_name ) {
			$role = get_role( $role_name );
			if ( ! $role ) {
				continue;
			}
			foreach ( array_unique( (array) $selection->cap ) as $capability ) {
				if ( ! $role->has_cap( $capability ) ) {
					$role->add_cap( $capability );
				}
			}
		}
	}

	$capabilities_ready = true;
	foreach ( array( 'administrator', 'editor' ) as $role_name ) {
		$role = get_role( $role_name );
		if ( ! $role || ! $role->has_cap( 'edit_labm_slides' ) || ! $role->has_cap( 'edit_labm_aliados' ) || ! $role->has_cap( 'assign_labm_documento_types' ) || ( 'administrator' === $role_name && ! $role->has_cap( 'manage_labm_documento_types' ) ) ) {
			$capabilities_ready = false;
			break;
		}
	}
	if ( LABM_CORE_CAPABILITIES_VERSION === get_option( 'labm_core_capabilities_version' ) && $capabilities_ready ) {
		return;
	}

	foreach ( array( 'administrator', 'editor' ) as $role_name ) {
		$role = get_role( $role_name );
		if ( ! $role ) {
			continue;
		}
		foreach (
			array(
				'edit_labm_horario',
				'read_labm_horario',
				'delete_labm_horario',
				'edit_labm_horarios',
				'edit_others_labm_horarios',
				'delete_labm_horarios',
				'publish_labm_horarios',
				'read_private_labm_horarios',
				'delete_private_labm_horarios',
				'delete_published_labm_horarios',
				'delete_others_labm_horarios',
				'edit_private_labm_horarios',
				'edit_published_labm_horarios',
			) as $retired_capability
		) {
			$role->remove_cap( $retired_capability );
		}
		foreach ( array( 'labm_actualidad', 'labm_seleccion', 'labm_club', 'labm_documento', 'labm_org_item', 'labm_slide', 'labm_aliado' ) as $post_type ) {
			$object = get_post_type_object( $post_type );
			if ( $object ) {
				foreach ( array_unique( (array) $object->cap ) as $capability ) {
					$role->add_cap( $capability );
				}
			}
		}
		$role->add_cap( 'assign_labm_documento_types' );
		if ( 'administrator' === $role_name ) {
			$role->add_cap( 'manage_labm_documento_types' );
		} else {
			$role->remove_cap( 'manage_labm_documento_types' );
		}
	}
	update_option( 'labm_core_capabilities_version', LABM_CORE_CAPABILITIES_VERSION, false );
}
add_action( 'init', 'labm_core_ensure_capabilities', 20 );

/** Actualiza reglas solo cuando cambia la version declarada. */
function labm_core_ensure_rewrite_rules() {
	if ( LABM_CORE_REWRITE_VERSION === get_option( 'labm_core_rewrite_version' ) ) {
		return;
	}
	flush_rewrite_rules( false );
	update_option( 'labm_core_rewrite_version', LABM_CORE_REWRITE_VERSION, false );
}
add_action( 'init', 'labm_core_ensure_rewrite_rules', 30 );

/** Activa registro, capacidades y reglas de URL. */
function labm_core_activate() {

	labm_core_register_content_types();
	labm_core_register_home_content_types();
	labm_core_register_meta();
	labm_core_register_home_meta();
	delete_option( 'labm_core_capabilities_version' );
	delete_option( 'labm_core_document_types_version' );
	delete_option( 'labm_core_rewrite_version' );
	labm_core_ensure_capabilities();
	labm_core_document_admin_seed_types();
	flush_rewrite_rules();
}
