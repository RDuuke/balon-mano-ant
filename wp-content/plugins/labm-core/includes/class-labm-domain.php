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
		array( 'labm_seleccion', 'labm_club' ),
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
		array( 'labm_actualidad', 'labm_seleccion' ),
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
