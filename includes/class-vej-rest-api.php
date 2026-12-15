<?php
if (!defined('ABSPATH')) {
    exit;
}

class VEJ_Rest_Api {

    public static function normalizar_categoria($cat) {
        $clean = trim((string)$cat);
        if (empty($clean)) {
            return 'Otros';
        }

        $oficiales = array(
            'ciencia ficcion'        => 'Ciencia ficción',
            'ciencia ficción'        => 'Ciencia ficción',
            'fantasia'               => 'Fantasía',
            'fantasía'               => 'Fantasía',
            'comic'                  => 'Cómic y novela gráfica',
            'cómic'                  => 'Cómic y novela gráfica',
            'comic y novela grafica' => 'Cómic y novela gráfica',
            'cómic y novela gráfica' => 'Cómic y novela gráfica',
            'novela grafica'         => 'Cómic y novela gráfica',
            'novela gráfica'         => 'Cómic y novela gráfica',
            'terror'                 => 'Terror',
            'juegos'                 => 'Juegos y rol',
            'rol'                    => 'Juegos y rol',
            'juegos y rol'           => 'Juegos y rol',
            'historia'               => 'Historia y mitología',
            'mitologia'              => 'Historia y mitología',
            'mitología'              => 'Historia y mitología',
            'historia y mitologia'   => 'Historia y mitología',
            'historia y mitología'   => 'Historia y mitología',
            'divulgacion'            => 'Divulgación y ensayo',
            'divulgación'            => 'Divulgación y ensayo',
            'ensayo'                 => 'Divulgación y ensayo',
            'divulgacion y ensayo'   => 'Divulgación y ensayo',
            'divulgación y ensayo'   => 'Divulgación y ensayo',
            'otros'                  => 'Otros'
        );

        $lower = mb_strtolower($clean, 'UTF-8');
        if (isset($oficiales[$lower])) {
            return $oficiales[$lower];
        }

        foreach ($oficiales as $key => $canon) {
            if (mb_strpos($lower, $key) !== false) {
                return $canon;
            }
        }

        return $clean;
    }

    public static function register_routes() {
        $namespace = 'biblioteca-vej/v1';

        // 1. Obtener datos completos de la biblioteca
        register_rest_route($namespace, '/datos', array(
            'methods'             => 'GET',
            'callback'            => array(__CLASS__, 'get_datos'),
            'permission_callback' => array(__CLASS__, 'check_logged_in'),
        ));

        // 2. Propuestas
        register_rest_route($namespace, '/propuestas', array(
            'methods'             => 'POST',
            'callback'            => array(__CLASS__, 'crear_propuesta'),
            'permission_callback' => array(__CLASS__, 'check_logged_in'),
        ));
        register_rest_route($namespace, '/propuestas/cambiar-estado', array(
            'methods'             => 'POST',
            'callback'            => array(__CLASS__, 'cambiar_estado_propuesta'),
            'permission_callback' => array(__CLASS__, 'check_moderator_permission'),
        ));

        // 3. Adquisición y Alta en Catálogo
        register_rest_route($namespace, '/adquisiciones', array(
            'methods'             => 'POST',
            'callback'            => array(__CLASS__, 'adquisiciones'),
            'permission_callback' => array(__CLASS__, 'check_moderator_permission'),
        ));

        // 4. Préstamos
        register_rest_route($namespace, '/prestamos', array(
            'methods'             => 'POST',
            'callback'            => array(__CLASS__, 'solicitar_prestamo'),
            'permission_callback' => array(__CLASS__, 'check_logged_in'),
        ));
        register_rest_route($namespace, '/devoluciones', array(
            'methods'             => 'POST',
            'callback'            => array(__CLASS__, 'devolver_prestamo'),
            'permission_callback' => array(__CLASS__, 'check_logged_in'),
        ));
        register_rest_route($namespace, '/prestamos/editar', array(
            'methods'             => 'POST',
            'callback'            => array(__CLASS__, 'editar_prestamo'),
            'permission_callback' => array(__CLASS__, 'check_moderator_permission'),
        ));

        // 5. Obras y Ejemplares (Edición/Alta moderador)
        register_rest_route($namespace, '/obras/editar', array(
            'methods'             => 'POST',
            'callback'            => array(__CLASS__, 'editar_obra'),
            'permission_callback' => array(__CLASS__, 'check_moderator_permission'),
        ));
        register_rest_route($namespace, '/ejemplares/editar', array(
            'methods'             => 'POST',
            'callback'            => array(__CLASS__, 'editar_ejemplar'),
            'permission_callback' => array(__CLASS__, 'check_moderator_permission'),
        ));
        register_rest_route($namespace, '/ejemplares/nuevo', array(
            'methods'             => 'POST',
            'callback'            => array(__CLASS__, 'nuevo_ejemplar'),
            'permission_callback' => array(__CLASS__, 'check_moderator_permission'),
        ));

        // 6. Reseñas
        register_rest_route($namespace, '/resenas', array(
            'methods'             => 'POST',
            'callback'            => array(__CLASS__, 'guardar_resena'),
            'permission_callback' => array(__CLASS__, 'check_logged_in'),
        ));

        // 7. Bajas y Retiradas (Exclusivo de Administrador)
        register_rest_route($namespace, '/bajas', array(
            'methods'             => 'POST',
            'callback'            => array(__CLASS__, 'registrar_baja'),
            'permission_callback' => array(__CLASS__, 'check_admin_permission'),
        ));

        // 8. Iniciativas
        register_rest_route($namespace, '/iniciativas/guardar', array(
            'methods'             => 'POST',
            'callback'            => array(__CLASS__, 'guardar_iniciativa'),
            'permission_callback' => array(__CLASS__, 'check_moderator_permission'),
        ));

        // 9. Carga Masiva CSV
        register_rest_route($namespace, '/carga-masiva', array(
            'methods'             => 'POST',
            'callback'            => array(__CLASS__, 'procesar_carga_masiva'),
            'permission_callback' => array(__CLASS__, 'check_moderator_permission'),
        ));

        // 10. Ubicaciones
        register_rest_route($namespace, '/ubicaciones/nueva', array(
            'methods'             => 'POST',
            'callback'            => array(__CLASS__, 'nueva_ubicacion'),
            'permission_callback' => array(__CLASS__, 'check_moderator_permission'),
        ));

        // 11. Búsqueda y Enriquecimiento en Vivo por ISBN
        register_rest_route($namespace, '/buscar-isbn', array(
            'methods'             => 'GET',
            'callback'            => array(__CLASS__, 'buscar_isbn'),
            'permission_callback' => array(__CLASS__, 'check_logged_in'),
        ));

        // 12. Listado de Usuarios/Socios de WordPress para Moderación
        register_rest_route($namespace, '/usuarios', array(
            'methods'             => 'GET',
            'callback'            => array(__CLASS__, 'get_usuarios'),
            'permission_callback' => array(__CLASS__, 'check_moderator_permission'),
        ));
    }

    public static function check_logged_in() {
        return is_user_logged_in();
    }

    public static function check_moderator_permission() {
        return current_user_can('vej_manage_biblio') || current_user_can('manage_options');
    }

    public static function check_admin_permission() {
        return current_user_can('manage_options');
    }

    private static function alias_de($user) {
        return $user->display_name ?: $user->user_login;
    }

    private static function resolver_socio($alias) {
        $alias = trim((string) $alias);
        if ($alias === '') {
            return null;
        }
        $user = get_user_by('login', $alias);
        if ($user) {
            return $user;
        }
        $candidatos = get_users(array(
            'search'         => $alias,
            'search_columns' => array('display_name'),
            'number'         => 5,
        ));
        foreach ($candidatos as $c) {
            if (strcasecmp($c->display_name, $alias) === 0) {
                return $c;
            }
        }
        return null;
    }

    private static function es_fecha($fecha) {
        if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', (string) $fecha, $m)) {
            return false;
        }
        return checkdate((int) $m[2], (int) $m[3], (int) $m[1]);
    }

    // Inserta la fila y deriva su código del id autoincremental, de modo que
    // dos altas simultáneas nunca generan el mismo código.
    public static function insertar_con_codigo($tabla, $prefijo, $datos) {
        global $wpdb;
        $datos['codigo'] = 'T' . substr(md5(uniqid((string) wp_rand(), true)), 0, 19);
        if ($wpdb->insert($tabla, $datos) === false) {
            return false;
        }
        $id = (int) $wpdb->insert_id;
        $codigo = sprintf('%s-%04d', $prefijo, $id);
        if ($wpdb->update($tabla, array('codigo' => $codigo), array('id' => $id)) === false) {
            $wpdb->delete($tabla, array('id' => $id));
            return false;
        }
        return array('id' => $id, 'codigo' => $codigo);
    }

    private static function error_bd($mensaje = 'No se pudo guardar el cambio en la base de datos. Inténtalo de nuevo.') {
        return new WP_Error('db_error', $mensaje, array('status' => 500));
    }

    private static function existe($tabla, $codigo) {
        global $wpdb;
        return (bool) $wpdb->get_var($wpdb->prepare("SELECT id FROM {$tabla} WHERE codigo = %s", $codigo));
    }

    private static function listar_usuarios($limite = 500) {
        $usuarios = array();
        $wp_users = get_users(array(
            'fields'  => array('ID', 'user_login', 'display_name'),
            'number'  => $limite,
            'orderby' => 'display_name',
            'order'   => 'ASC'
        ));
        foreach ($wp_users as $u) {
            $usuarios[] = array(
                'id'     => (int) $u->ID,
                'login'  => $u->user_login,
                'nombre' => $u->display_name ?: $u->user_login
            );
        }
        return $usuarios;
    }

    public static function normalize_text($text) {
        $text = mb_strtolower(trim((string)$text), 'UTF-8');
        $translit = array(
            'á'=>'a','é'=>'e','í'=>'i','ó'=>'o','ú'=>'u','ü'=>'u','ñ'=>'n',
            'à'=>'a','è'=>'e','ì'=>'i','ò'=>'o','ù'=>'u'
        );
        $text = strtr($text, $translit);
        $text = preg_replace('/[^\w\s]/u', '', $text);
        return preg_replace('/\s+/', ' ', $text);
    }

    // 1. GET /datos
    public static function get_datos($request) {
        global $wpdb;

        $t_obras = $wpdb->prefix . 'vej_obras';
        $t_ejemplares = $wpdb->prefix . 'vej_ejemplares';
        $t_propuestas = $wpdb->prefix . 'vej_propuestas';
        $t_prestamos = $wpdb->prefix . 'vej_prestamos';
        $t_resenas = $wpdb->prefix . 'vej_resenas';
        $t_bajas = $wpdb->prefix . 'vej_bajas';
        $t_iniciativas = $wpdb->prefix . 'vej_iniciativas';
        $t_ubicaciones = $wpdb->prefix . 'vej_ubicaciones';

        $es_mod = self::check_moderator_permission();
        $yo = wp_get_current_user();
        $mi_alias = self::alias_de($yo);

        $obras_raw = $wpdb->get_results("SELECT * FROM {$t_obras} WHERE estado_catalogo != 'baja' ORDER BY id ASC", ARRAY_A);
        $obras = array();
        foreach ($obras_raw as $r) {
            $r['id'] = $r['codigo'];
            $r['imagen'] = $r['imagen_url'] ?? '';
            $r['anio'] = $r['anio_publicacion'] ?? null;
            $r['generos'] = !empty($r['generos']) ? json_decode($r['generos'], true) : array();
            $r['tematicas'] = !empty($r['tematicas']) ? json_decode($r['tematicas'], true) : array();
            $r['rating_global'] = !empty($r['rating_global']) ? json_decode($r['rating_global'], true) : array();
            $obras[] = $r;
        }

        $ejemplares_raw = $wpdb->get_results("SELECT * FROM {$t_ejemplares} WHERE estado != 'Baja' ORDER BY id ASC", ARRAY_A);
        $ejemplares = array();
        foreach ($ejemplares_raw as $ej) {
            $ejemplares[] = array(
                'id'            => $ej['codigo'],
                'bibliografico' => $ej['obra_codigo'],
                'titulo'        => $ej['titulo_cache'],
                'ubicacion'     => $ej['ubicacion'],
                'estado'        => $ej['estado'],
                'alias'         => ($es_mod || $ej['socio_actual'] === $mi_alias) ? $ej['socio_actual'] : null,
                'mio'           => !empty($ej['socio_actual']) && $ej['socio_actual'] === $mi_alias
            );
        }

        $propuestas_raw = $wpdb->get_results("SELECT * FROM {$t_propuestas} WHERE estado != 'baja' AND estado != 'rechazada' ORDER BY id ASC", ARRAY_A);
        $propuestas = array();
        foreach ($propuestas_raw as $r) {
            $r['id'] = $r['codigo'];
            $r['imagen'] = $r['imagen_url'] ?? '';
            $r['anio'] = $r['anio_publicacion'] ?? null;
            $r['generos'] = !empty($r['generos']) ? json_decode($r['generos'], true) : array();
            $r['tematicas'] = !empty($r['tematicas']) ? json_decode($r['tematicas'], true) : array();
            $r['rating_global'] = !empty($r['rating_global']) ? json_decode($r['rating_global'], true) : array();
            $propuestas[] = $r;
        }

        $prestamos_raw = $wpdb->get_results("
            SELECT 
                p.codigo AS id,
                p.ejemplar_codigo AS ejemplar,
                e.obra_codigo AS obra_id,
                COALESCE(NULLIF(o.titulo, ''), NULLIF(e.titulo_cache, ''), 'Ejemplar') AS titulo,
                p.socio_alias,
                p.usuario_id,
                p.fecha_prestamo,
                p.fecha_devolucion_prevista,
                p.fecha_devolucion_real AS fecha_devolucion,
                p.estado,
                p.estado_entrega_socio,
                p.estado_recepcion_moderador,
                p.alerta_estado,
                o.autor,
                o.categoria,
                COALESCE(o.imagen_url, '') AS imagen
            FROM {$t_prestamos} p
            LEFT JOIN {$t_ejemplares} e ON p.ejemplar_codigo = e.codigo
            LEFT JOIN {$t_obras} o ON e.obra_codigo = o.codigo
            ORDER BY p.id DESC
        ", ARRAY_A);
        $prestamos = array();
        foreach ($prestamos_raw ?: array() as $p) {
            $es_mio = ((int) $p['usuario_id'] === (int) $yo->ID) || $p['socio_alias'] === $mi_alias;
            unset($p['usuario_id']);
            $p['mio'] = $es_mio;
            if ($es_mod || $es_mio) {
                $prestamos[] = $p;
            }
        }

        $resenas_raw = $wpdb->get_results("SELECT *, TIMESTAMPDIFF(SECOND, created_at, NOW()) AS edad_seg FROM {$t_resenas} WHERE estado_moderacion = 'aprobada' ORDER BY id DESC", ARRAY_A);
        $resenas = array();
        foreach ($resenas_raw ?: array() as $r) {
            $es_mia = (int) $r['usuario_id'] === (int) $yo->ID;
            $resenas[] = array(
                'mia'           => $es_mia,
                'editable'      => $es_mia && (int) $r['edad_seg'] < DAY_IN_SECONDS,
                'id'            => $r['codigo'],
                'tipo'          => $r['tipo_objeto'] ?? 'libro',
                'codigo'        => $r['objeto_codigo'] ?? $r['obra_codigo'],
                'titulo'        => $r['titulo'] ?? '',
                'socio'         => $r['socio_alias'],
                'puntuacion'    => (int) $r['puntuacion'],
                'recomendacion' => $r['recomendacion'] ?? 'recomendado',
                'comentario'    => $r['comentario'] ?? '',
                'fecha'         => $r['fecha']
            );
        }

        $bajas = self::check_admin_permission()
            ? $wpdb->get_results("SELECT * FROM {$t_bajas} ORDER BY id DESC", ARRAY_A)
            : array();

        $iniciativas_raw = $wpdb->get_results("SELECT * FROM {$t_iniciativas} ORDER BY orden ASC, id ASC", ARRAY_A);
        $iniciativas = array();
        foreach ($iniciativas_raw as $ini) {
            $ini['objetivos'] = !empty($ini['objetivos']) ? json_decode($ini['objetivos'], true) : array();
            $iniciativas[] = $ini;
        }

        $ubicaciones = $wpdb->get_col("SELECT nombre FROM {$t_ubicaciones} ORDER BY id ASC");
        if (empty($ubicaciones)) {
            $ubicaciones = array('Estantería General');
        }

        // Listado de socios (usuarios registrados de WordPress) para moderación
        $usuarios = $es_mod ? self::listar_usuarios() : array();

        return rest_ensure_response(array(
            'libros'      => $obras,
            'catalogo'    => $obras,
            'ejemplares'  => $ejemplares,
            'propuestas'  => $propuestas,
            'prestamos'   => $prestamos,
            'resenas'     => $resenas,
            'bajas'       => $bajas,
            'iniciativas' => $iniciativas,
            'ubicaciones' => $ubicaciones,
            'usuarios'    => $usuarios,
        ));
    }

    // 2. POST /propuestas
    public static function crear_propuesta($request) {
        global $wpdb;
        $params = $request->get_json_params() ?: $request->get_params();

        $titulo = sanitize_text_field($params['titulo'] ?? '');
        $autor = sanitize_text_field($params['autor'] ?? '');
        $categoria = self::normalizar_categoria(sanitize_text_field($params['categoria'] ?? 'Otros'));
        $saga = sanitize_text_field($params['saga'] ?? '');
        $motivo = sanitize_textarea_field($params['motivo'] ?? '');

        if (empty($titulo)) {
            return new WP_Error('missing_title', 'El título de la propuesta es obligatorio.', array('status' => 400));
        }

        $current_user = wp_get_current_user();
        $user_id = $current_user->ID;
        $alias = $current_user->display_name ?: $current_user->user_login;

        $t_propuestas = $wpdb->prefix . 'vej_propuestas';
        $ok = self::insertar_con_codigo($t_propuestas, 'PROP', array(
            'titulo'             => $titulo,
            'autor'              => $autor,
            'categoria'          => $categoria,
            'saga'               => $saga,
            'motivo'             => $motivo,
            'propositor_user_id' => $user_id,
            'propositor_alias'   => $alias,
            'estado'             => 'pendiente',
            'prioridad'          => 'sin_valorar'
        ));
        if ($ok === false) {
            return new WP_Error('db_error', 'No se pudo guardar la propuesta. Inténtalo de nuevo.', array('status' => 500));
        }
        $next_code = $ok['codigo'];

        return rest_ensure_response(array(
            'success' => true,
            'mensaje' => "Propuesta {$next_code} guardada con éxito en la base de datos.",
            'id'      => $next_code
        ));
    }

    // POST /propuestas/cambiar-estado
    public static function cambiar_estado_propuesta($request) {
        global $wpdb;
        $params = $request->get_json_params() ?: $request->get_params();

        $prop_codigo = sanitize_text_field($params['propuesta'] ?? '');
        $nuevo_estado = sanitize_text_field($params['nuevoEstado'] ?? '');
        $prioridad = sanitize_text_field($params['prioridad'] ?? 'sin_valorar');

        if (empty($prop_codigo) || empty($nuevo_estado)) {
            return new WP_Error('missing_params', 'Faltan parámetros obligatorios.', array('status' => 400));
        }
        if (!in_array($nuevo_estado, array('pendiente', 'en_revision', 'aceptada', 'aplazada', 'rechazada'), true)) {
            return new WP_Error('invalid_state', 'Estado de propuesta no válido.', array('status' => 400));
        }

        $t_propuestas = $wpdb->prefix . 'vej_propuestas';
        if (!self::existe($t_propuestas, $prop_codigo)) {
            return new WP_Error('not_found', "Propuesta {$prop_codigo} no encontrada.", array('status' => 404));
        }
        $cambios = array('estado' => $nuevo_estado);
        if ($nuevo_estado === 'aceptada' && in_array($prioridad, array('alta', 'media', 'baja'), true)) {
            $cambios['prioridad'] = $prioridad;
        }
        if ($wpdb->update($t_propuestas, $cambios, array('codigo' => $prop_codigo)) === false) {
            return self::error_bd();
        }

        return rest_ensure_response(array(
            'success'   => true,
            'mensaje'   => "Propuesta {$prop_codigo} actualizada a {$nuevo_estado}.",
            'propuesta' => $prop_codigo,
            'estado'    => $nuevo_estado,
            'prioridad' => $prioridad
        ));
    }

    // 3. POST /adquisiciones
    public static function adquisiciones($request) {
        global $wpdb;
        $params = $request->get_json_params() ?: $request->get_params();

        $prop_codigo = sanitize_text_field($params['propuesta'] ?? '');
        $tipo_alta = sanitize_text_field($params['tipoAlta'] ?? ($prop_codigo ? 'propuesta' : 'directa'));
        $isbn = sanitize_text_field($params['isbn'] ?? '');
        $ubicacion = sanitize_text_field($params['ubicacion'] ?? 'Estantería General') ?: 'Estantería General';

        $t_obras = $wpdb->prefix . 'vej_obras';
        $t_ejemplares = $wpdb->prefix . 'vej_ejemplares';
        $t_propuestas = $wpdb->prefix . 'vej_propuestas';

        if ($tipo_alta === 'directa' || empty($prop_codigo)) {
            $titulo = sanitize_text_field($params['titulo'] ?? '');
            $autor = sanitize_text_field($params['autor'] ?? 'Autor Desconocido');
            $categoria = self::normalizar_categoria(sanitize_text_field($params['categoria'] ?? 'Fantasía'));
            $saga = sanitize_text_field($params['saga'] ?? '');
            $editorial = sanitize_text_field($params['editorial'] ?? '');
            $sinopsis = sanitize_textarea_field($params['sinopsis'] ?? 'Incorporación directa al fondo de la biblioteca.');
            $imagen_url = esc_url_raw($params['imagen'] ?? '');

            if (empty($titulo)) {
                return new WP_Error('missing_title', 'El título de la obra es obligatorio.', array('status' => 400));
            }

            $nueva_obra = self::insertar_con_codigo($t_obras, 'BIB', array(
                'titulo'          => $titulo,
                'autor'           => $autor,
                'categoria'       => $categoria,
                'saga'            => $saga,
                'editorial'       => $editorial,
                'isbn'            => $isbn,
                'sinopsis'        => $sinopsis,
                'imagen_url'      => $imagen_url,
                'estado_catalogo' => 'completo'
            ));
            if ($nueva_obra === false) {
                return self::error_bd('No se pudo dar de alta la obra. Inténtalo de nuevo.');
            }
            $obra_id = $nueva_obra['id'];
            $bib_code = $nueva_obra['codigo'];

            $nuevo_ej = self::insertar_con_codigo($t_ejemplares, 'EJ', array(
                'obra_id'      => $obra_id,
                'obra_codigo'  => $bib_code,
                'titulo_cache' => $titulo,
                'ubicacion'    => $ubicacion,
                'estado'       => 'Disponible',
                'fecha_alta'   => current_time('Y-m-d')
            ));
            if ($nuevo_ej === false) {
                $wpdb->delete($t_obras, array('id' => $obra_id));
                return self::error_bd('No se pudo dar de alta el ejemplar; la obra no se ha creado. Inténtalo de nuevo.');
            }
            $ej_code = $nuevo_ej['codigo'];

            if (!empty($isbn)) {
                wp_schedule_single_event(time() + 1, 'vej_enrich_book_event', array('obra', $bib_code, $isbn, $titulo));
            }

            return rest_ensure_response(array(
                'success'  => true,
                'mensaje'  => "Alta directa completada: Obra {$bib_code} ('{$titulo}') y ejemplar {$ej_code} añadidos.",
                'obra'     => $bib_code,
                'ejemplar' => $ej_code
            ));
        } else {
            $prop = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$t_propuestas} WHERE codigo = %s", $prop_codigo), ARRAY_A);
            if (!$prop) {
                return new WP_Error('not_found', "Propuesta {$prop_codigo} no encontrada.", array('status' => 404));
            }

            if ($prop['estado'] === 'adquirida') {
                return new WP_Error('already_acquired', "La propuesta {$prop_codigo} ya fue adquirida.", array('status' => 409));
            }

            $nueva_obra = self::insertar_con_codigo($t_obras, 'BIB', array(
                'titulo'              => $prop['titulo'],
                'autor'               => $prop['autor'],
                'categoria'           => $prop['categoria'],
                'saga'                => $prop['saga'],
                'volumen'             => $prop['volumen'],
                'editorial'           => $prop['editorial'],
                'isbn'                => $isbn ?: $prop['isbn_referencia'],
                'sinopsis'            => $prop['sinopsis'] ?: $prop['motivo'],
                'imagen_url'          => $prop['imagen_url'],
                'origen_propuesta_id' => $prop['id'],
                'estado_catalogo'     => 'completo'
            ));
            if ($nueva_obra === false) {
                return self::error_bd('No se pudo dar de alta la obra. Inténtalo de nuevo.');
            }
            $obra_id = $nueva_obra['id'];
            $bib_code = $nueva_obra['codigo'];

            $nuevo_ej = self::insertar_con_codigo($t_ejemplares, 'EJ', array(
                'obra_id'      => $obra_id,
                'obra_codigo'  => $bib_code,
                'titulo_cache' => $prop['titulo'],
                'ubicacion'    => $ubicacion,
                'estado'       => 'Disponible',
                'fecha_alta'   => current_time('Y-m-d')
            ));
            if ($nuevo_ej === false) {
                $wpdb->delete($t_obras, array('id' => $obra_id));
                return self::error_bd('No se pudo dar de alta el ejemplar; la obra no se ha creado. Inténtalo de nuevo.');
            }
            $ej_code = $nuevo_ej['codigo'];

            if ($wpdb->update($t_propuestas, array('estado' => 'adquirida', 'obra_catalogada_id' => $obra_id), array('codigo' => $prop_codigo)) === false) {
                return self::error_bd("Obra {$bib_code} y ejemplar {$ej_code} creados, pero no se pudo marcar la propuesta {$prop_codigo} como adquirida.");
            }

            $final_isbn = $isbn ?: $prop['isbn_referencia'];
            if (!empty($final_isbn)) {
                wp_schedule_single_event(time() + 1, 'vej_enrich_book_event', array('obra', $bib_code, $final_isbn, $prop['titulo']));
            }

            return rest_ensure_response(array(
                'success'  => true,
                'mensaje'  => "Propuesta {$prop_codigo} adquirida: Creada obra {$bib_code} y ejemplar {$ej_code}.",
                'obra'     => $bib_code,
                'ejemplar' => $ej_code
            ));
        }
    }

    // 4. POST /prestamos
    public static function solicitar_prestamo($request) {
        global $wpdb;
        $params = $request->get_json_params() ?: $request->get_params();

        $ej_code = sanitize_text_field($params['ejemplar'] ?? $params['ejemplar_codigo'] ?? '');
        $socio_user = wp_get_current_user();
        // Solo moderación puede registrar un préstamo a nombre de otro socio
        if (self::check_moderator_permission() && !empty($params['prestatario'])) {
            $socio_user = self::resolver_socio(sanitize_text_field($params['prestatario']));
            if (!$socio_user) {
                return new WP_Error('invalid_user', 'El socio prestatario indicado no es un usuario registrado.', array('status' => 400));
            }
        }
        $user_id = $socio_user->ID;
        $prestatario = self::alias_de($socio_user);
        $duracion = max(1, min(90, (int) ($params['duracion'] ?? 30)));

        $t_ejemplares = $wpdb->prefix . 'vej_ejemplares';
        $t_prestamos = $wpdb->prefix . 'vej_prestamos';

        $ej = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$t_ejemplares} WHERE codigo = %s", $ej_code), ARRAY_A);
        if (!$ej) {
            return new WP_Error('not_found', "Ejemplar {$ej_code} no existe.", array('status' => 404));
        }

        // Reserva atómica: solo se presta si sigue disponible
        $reservado = $wpdb->query($wpdb->prepare(
            "UPDATE {$t_ejemplares} SET estado = 'Prestado', socio_actual = %s WHERE codigo = %s AND estado = 'Disponible'",
            $prestatario, $ej_code
        ));
        if (!$reservado) {
            return new WP_Error('not_available', "El ejemplar {$ej_code} no está disponible para préstamo.", array('status' => 409));
        }

        $hoy = current_time('Y-m-d');
        $prevista = gmdate('Y-m-d', strtotime("+{$duracion} days", strtotime($hoy . ' 00:00:00 UTC')));

        $ok = self::insertar_con_codigo($t_prestamos, 'PRE', array(
            'ejemplar_id'               => $ej['id'],
            'ejemplar_codigo'           => $ej_code,
            'usuario_id'                => $user_id,
            'socio_alias'               => $prestatario,
            'fecha_prestamo'            => $hoy,
            'fecha_devolucion_prevista' => $prevista,
            'estado'                    => 'activo'
        ));
        if ($ok === false) {
            $wpdb->update($t_ejemplares, array('estado' => 'Disponible', 'socio_actual' => null), array('codigo' => $ej_code));
            return new WP_Error('db_error', 'No se pudo registrar el préstamo. Inténtalo de nuevo.', array('status' => 500));
        }
        $pre_code = $ok['codigo'];

        return rest_ensure_response(array(
            'success' => true,
            'mensaje' => "Préstamo {$pre_code} concedido y registrado para {$prestatario}.",
            'id'      => $pre_code
        ));
    }

    // POST /devoluciones
    public static function devolver_prestamo($request) {
        global $wpdb;
        $params = $request->get_json_params() ?: $request->get_params();

        $ej_code = sanitize_text_field($params['ejemplar'] ?? $params['ejemplar_codigo'] ?? '');
        $accion = sanitize_text_field($params['accion'] ?? 'devolver');
        $estado_fisico = sanitize_text_field($params['estado_fisico'] ?? 'bueno');
        if (!in_array($estado_fisico, array('bueno', 'regular', 'deteriorado'), true)) {
            return new WP_Error('invalid_state', 'Estado de conservación no válido.', array('status' => 400));
        }
        $current_user = wp_get_current_user();
        $usuario = self::alias_de($current_user);
        $es_mod = self::check_moderator_permission();

        $t_ejemplares = $wpdb->prefix . 'vej_ejemplares';
        $t_prestamos = $wpdb->prefix . 'vej_prestamos';

        if ($accion === 'confirmar' && $es_mod) {
            // Comprobar lo que indicó el socio en su entrega previa
            $pres_row = $wpdb->get_row($wpdb->prepare(
                "SELECT id, socio_alias, estado_entrega_socio FROM {$t_prestamos} WHERE ejemplar_codigo = %s AND (estado = 'activo' OR estado = 'pendiente_confirmacion') ORDER BY id DESC LIMIT 1",
                $ej_code
            ), ARRAY_A);

            $alerta_discrepancia = null;
            if ($pres_row && !empty($pres_row['estado_entrega_socio'])) {
                $estado_socio = $pres_row['estado_entrega_socio'];
                if ($estado_socio !== $estado_fisico) {
                    $alerta_discrepancia = sprintf(
                        "⚠️ Discrepancia de estado detectada: el socio (%s) indicó '%s', pero el moderador ha verificado físicamente '%s'.",
                        $pres_row['socio_alias'], $estado_socio, $estado_fisico
                    );
                }
            }

            if (!self::existe($t_ejemplares, $ej_code)) {
                return new WP_Error('not_found', "Ejemplar {$ej_code} no existe.", array('status' => 404));
            }
            $ok_ej = $wpdb->update($t_ejemplares, array('estado' => 'Disponible', 'socio_actual' => null, 'estado_conservacion' => $estado_fisico), array('codigo' => $ej_code));
            if ($ok_ej === false) {
                return self::error_bd('No se pudo confirmar la devolución. Inténtalo de nuevo.');
            }
            $ok_pre = $wpdb->query($wpdb->prepare(
                "UPDATE {$t_prestamos} SET estado = 'devuelto', fecha_devolucion_real = %s, estado_recepcion_moderador = %s, alerta_estado = %s WHERE ejemplar_codigo = %s AND (estado = 'activo' OR estado = 'pendiente_confirmacion')",
                current_time('Y-m-d'), $estado_fisico, (string) $alerta_discrepancia, $ej_code
            ));
            if ($ok_pre === false) {
                return self::error_bd("El ejemplar {$ej_code} quedó disponible, pero no se pudo cerrar su préstamo. Revísalo en Gestión Global.");
            }

            $msg = "Devolución del ejemplar {$ej_code} confirmada por {$usuario}. Ejemplar disponible en sede (Estado: {$estado_fisico}).";
            if ($alerta_discrepancia) {
                $msg .= " {$alerta_discrepancia}";
            }

            return rest_ensure_response(array(
                'success' => true,
                'mensaje' => $msg,
                'alerta_discrepancia' => $alerta_discrepancia
            ));
        } else {
            // Un socio solo puede devolver sus propios préstamos activos
            $prestamo_id = $es_mod
                ? $wpdb->get_var($wpdb->prepare(
                    "SELECT id FROM {$t_prestamos} WHERE ejemplar_codigo = %s AND estado = 'activo' ORDER BY id DESC LIMIT 1",
                    $ej_code
                ))
                : $wpdb->get_var($wpdb->prepare(
                    "SELECT id FROM {$t_prestamos} WHERE ejemplar_codigo = %s AND estado = 'activo' AND (usuario_id = %d OR socio_alias = %s) ORDER BY id DESC LIMIT 1",
                    $ej_code, $current_user->ID, $usuario
                ));
            if (!$prestamo_id) {
                return new WP_Error('not_your_loan', "No tienes un préstamo activo del ejemplar {$ej_code}.", array('status' => 403));
            }

            $ok_pre = $wpdb->query($wpdb->prepare(
                "UPDATE {$t_prestamos} SET estado = 'pendiente_confirmacion', estado_entrega_socio = %s WHERE id = %d",
                $estado_fisico, $prestamo_id
            ));
            if ($ok_pre === false
                || $wpdb->update($t_ejemplares, array('estado' => 'Pendiente Confirmación'), array('codigo' => $ej_code)) === false) {
                return self::error_bd('No se pudo registrar la devolución. Inténtalo de nuevo.');
            }
            return rest_ensure_response(array(
                'success' => true,
                'mensaje' => "Has marcado como devuelto el ejemplar {$ej_code} (Estado reportado: {$estado_fisico}). Notificado a moderación para confirmar recepción física."
            ));
        }
    }

    // POST /prestamos/editar
    public static function editar_prestamo($request) {
        global $wpdb;
        $params = $request->get_json_params() ?: $request->get_params();

        $ej_code = sanitize_text_field($params['ejemplar_codigo'] ?? '');
        $nuevo_socio = sanitize_text_field($params['socio_alias'] ?? '');
        $f_pres = sanitize_text_field($params['fecha_prestamo'] ?? '');
        $f_prev = sanitize_text_field($params['fecha_devolucion_prevista'] ?? '');

        $socio_user = self::resolver_socio($nuevo_socio);
        if (!$socio_user) {
            return new WP_Error('invalid_user', 'No se permite registrar un préstamo sin un socio prestatario válido.', array('status' => 400));
        }
        $nuevo_socio = self::alias_de($socio_user);
        if (!self::es_fecha($f_pres) || !self::es_fecha($f_prev) || $f_prev < $f_pres) {
            return new WP_Error('invalid_date', 'Las fechas del préstamo no son válidas.', array('status' => 400));
        }

        $t_prestamos = $wpdb->prefix . 'vej_prestamos';
        $t_ejemplares = $wpdb->prefix . 'vej_ejemplares';

        $activo = $wpdb->get_var($wpdb->prepare("SELECT id FROM {$t_prestamos} WHERE ejemplar_codigo = %s AND estado = 'activo' LIMIT 1", $ej_code));
        if (!$activo) {
            return new WP_Error('not_found', "El ejemplar {$ej_code} no tiene ningún préstamo activo que editar.", array('status' => 404));
        }
        $ok_pre = $wpdb->query($wpdb->prepare(
            "UPDATE {$t_prestamos} SET socio_alias = %s, usuario_id = %d, fecha_prestamo = %s, fecha_devolucion_prevista = %s WHERE ejemplar_codigo = %s AND estado = 'activo'",
            $nuevo_socio, $socio_user->ID, $f_pres, $f_prev, $ej_code
        ));
        if ($ok_pre === false
            || $wpdb->update($t_ejemplares, array('socio_actual' => $nuevo_socio, 'estado' => 'Prestado'), array('codigo' => $ej_code)) === false) {
            return self::error_bd();
        }

        return rest_ensure_response(array(
            'success' => true,
            'mensaje' => "Préstamo del ejemplar {$ej_code} actualizado para {$nuevo_socio}."
        ));
    }

    // 5. POST /obras/editar
    public static function editar_obra($request) {
        global $wpdb;
        $params = $request->get_json_params() ?: $request->get_params();

        $codigo = sanitize_text_field($params['codigo'] ?? '');
        $titulo = sanitize_text_field($params['titulo'] ?? '');
        $autor = sanitize_text_field($params['autor'] ?? '');
        $categoria = self::normalizar_categoria(sanitize_text_field($params['categoria'] ?? ''));
        $saga = sanitize_text_field($params['saga'] ?? '');
        $editorial = sanitize_text_field($params['editorial'] ?? '');
        $isbn = sanitize_text_field($params['isbn'] ?? '');
        $sinopsis = sanitize_textarea_field($params['sinopsis'] ?? '');
        $imagen_url = esc_url_raw($params['imagen'] ?? '');

        if (empty($codigo) || empty($titulo)) {
            return new WP_Error('missing_data', 'Código y título son obligatorios.', array('status' => 400));
        }

        $t_obras = $wpdb->prefix . 'vej_obras';
        $t_ejemplares = $wpdb->prefix . 'vej_ejemplares';

        if (!self::existe($t_obras, $codigo)) {
            return new WP_Error('not_found', "Obra {$codigo} no encontrada.", array('status' => 404));
        }
        $ok = $wpdb->update($t_obras, array(
            'titulo'     => $titulo,
            'autor'      => $autor,
            'categoria'  => $categoria,
            'saga'       => $saga,
            'editorial'  => $editorial,
            'isbn'       => $isbn,
            'sinopsis'   => $sinopsis,
            'imagen_url' => $imagen_url
        ), array('codigo' => $codigo));
        if ($ok === false
            || $wpdb->update($t_ejemplares, array('titulo_cache' => $titulo), array('obra_codigo' => $codigo)) === false) {
            return self::error_bd();
        }

        return rest_ensure_response(array(
            'success' => true,
            'mensaje' => "Obra {$codigo} ('{$titulo}') actualizada con éxito."
        ));
    }

    // POST /ejemplares/editar
    public static function editar_ejemplar($request) {
        global $wpdb;
        $params = $request->get_json_params() ?: $request->get_params();

        $codigo = sanitize_text_field($params['codigo'] ?? '');
        $ubicacion = sanitize_text_field($params['ubicacion'] ?? 'Estantería General');
        $estado = sanitize_text_field($params['estado'] ?? 'Disponible');
        $prestatario = sanitize_text_field($params['prestatario'] ?? '');

        if (empty($codigo)) {
            return new WP_Error('missing_code', 'Código de ejemplar obligatorio.', array('status' => 400));
        }

        $t_ejemplares = $wpdb->prefix . 'vej_ejemplares';
        $t_prestamos = $wpdb->prefix . 'vej_prestamos';

        if (!self::existe($t_ejemplares, $codigo)) {
            return new WP_Error('not_found', "Ejemplar {$codigo} no existe.", array('status' => 404));
        }

        $ok = true;
        if (stripos($estado, 'prestado') !== false) {
            if (empty($prestatario)) {
                return new WP_Error('no_user', 'No se puede cambiar el estado a Prestado sin indicar socio.', array('status' => 400));
            }
            $socio_user = self::resolver_socio($prestatario);
            if (!$socio_user) {
                return new WP_Error('invalid_user', 'El socio prestatario indicado no es un usuario registrado.', array('status' => 400));
            }
            $prestatario = self::alias_de($socio_user);
            $ok = $wpdb->update($t_ejemplares, array('ubicacion' => $ubicacion, 'estado' => 'Prestado', 'socio_actual' => $prestatario), array('codigo' => $codigo));
        } elseif (stripos($estado, 'disponible') !== false) {
            $ok = $wpdb->update($t_ejemplares, array('ubicacion' => $ubicacion, 'estado' => 'Disponible', 'socio_actual' => null), array('codigo' => $codigo));
            if ($ok !== false) {
                $ok = $wpdb->query($wpdb->prepare("UPDATE {$t_prestamos} SET estado = 'devuelto', fecha_devolucion_real = %s WHERE ejemplar_codigo = %s AND estado = 'activo'", current_time('Y-m-d'), $codigo));
            }
        } elseif (in_array($estado, array('Pendiente Confirmación', 'En reparación', 'Extraviado'), true)) {
            $ok = $wpdb->update($t_ejemplares, array('ubicacion' => $ubicacion, 'estado' => $estado), array('codigo' => $codigo));
        } else {
            return new WP_Error('invalid_state', 'Estado de ejemplar no válido.', array('status' => 400));
        }
        if ($ok === false) {
            return self::error_bd();
        }

        return rest_ensure_response(array(
            'success' => true,
            'mensaje' => "Ejemplar {$codigo} actualizado correctamente."
        ));
    }

    // POST /ejemplares/nuevo
    public static function nuevo_ejemplar($request) {
        global $wpdb;
        $params = $request->get_json_params() ?: $request->get_params();

        $obra_codigo = sanitize_text_field($params['obra_codigo'] ?? '');
        $ubicacion = sanitize_text_field($params['ubicacion'] ?? 'Estantería General') ?: 'Estantería General';

        $t_obras = $wpdb->prefix . 'vej_obras';
        $t_ejemplares = $wpdb->prefix . 'vej_ejemplares';

        $obra = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$t_obras} WHERE codigo = %s", $obra_codigo), ARRAY_A);
        if (!$obra) {
            return new WP_Error('not_found', "Obra {$obra_codigo} no encontrada.", array('status' => 404));
        }

        $nuevo_ej = self::insertar_con_codigo($t_ejemplares, 'EJ', array(
            'obra_id'      => $obra['id'],
            'obra_codigo'  => $obra_codigo,
            'titulo_cache' => $obra['titulo'],
            'ubicacion'    => $ubicacion,
            'estado'       => 'Disponible',
            'fecha_alta'   => current_time('Y-m-d')
        ));
        if ($nuevo_ej === false) {
            return self::error_bd('No se pudo dar de alta el ejemplar. Inténtalo de nuevo.');
        }
        $ej_code = $nuevo_ej['codigo'];

        return rest_ensure_response(array(
            'success' => true,
            'mensaje' => "Nuevo ejemplar físico {$ej_code} creado para {$obra_codigo} ('{$obra['titulo']}')."
        ));
    }

    // 6. POST /resenas
    public static function guardar_resena($request) {
        global $wpdb;
        $params = $request->get_json_params() ?: $request->get_params();

        $codigo_obj = sanitize_text_field($params['codigo'] ?? $params['obra_codigo'] ?? '');
        $puntuacion = max(1, min(5, (int) ($params['puntuacion'] ?? 5)));
        $recomendacion = sanitize_text_field($params['recomendacion'] ?? 'recomendado');
        if (!in_array($recomendacion, array('imprescindible', 'recomendado', 'entretenido', 'prescindible'), true)) {
            $recomendacion = 'recomendado';
        }
        if (empty($codigo_obj)) {
            return new WP_Error('missing_code', 'No se indicó la obra o propuesta a reseñar.', array('status' => 400));
        }
        $comentario = sanitize_textarea_field($params['comentario'] ?? '');
        $tipo = sanitize_text_field($params['tipo'] ?? 'libro');
        $titulo = sanitize_text_field($params['titulo'] ?? '');

        $current_user = wp_get_current_user();
        $user_id = $current_user->ID;
        $socio = $current_user->display_name ?: $current_user->user_login;

        $t_resenas = $wpdb->prefix . 'vej_resenas';
        $t_obras = $wpdb->prefix . 'vej_obras';
        $t_propuestas = $wpdb->prefix . 'vej_propuestas';

        $obra_id = null;
        $obra_cod = null;
        $prop_cod = null;

        if (strpos($codigo_obj, 'PROP-') === 0 || $tipo === 'propuesta') {
            $tipo = 'propuesta';
            $prop_cod = $codigo_obj;
            $titulo = $wpdb->get_var($wpdb->prepare("SELECT titulo FROM {$t_propuestas} WHERE codigo = %s", $codigo_obj));
            if ($titulo === null) {
                return new WP_Error('not_found', "Propuesta {$codigo_obj} no encontrada.", array('status' => 404));
            }
        } else {
            $tipo = 'libro';
            $obra_cod = $codigo_obj;
            $obra = $wpdb->get_row($wpdb->prepare("SELECT id, titulo FROM {$t_obras} WHERE codigo = %s", $codigo_obj), ARRAY_A);
            if (!$obra) {
                return new WP_Error('not_found', "Obra {$codigo_obj} no encontrada.", array('status' => 404));
            }
            $obra_id = $obra['id'];
            $titulo = $obra['titulo'];
        }

        // Bloqueo por socio y obra: dos envíos simultáneos no pueden crear dos reseñas
        $bloqueo = 'vej_res_' . (int) $user_id . '_' . md5($codigo_obj);
        if (!$wpdb->get_var($wpdb->prepare("SELECT GET_LOCK(%s, 5)", $bloqueo))) {
            return new WP_Error('busy', 'Ya se está guardando una reseña tuya de esta obra. Inténtalo de nuevo.', array('status' => 409));
        }
        try {
            return self::guardar_resena_bloqueada($t_resenas, $user_id, $socio, $codigo_obj, $tipo, $titulo, $obra_id, $obra_cod, $prop_cod, $puntuacion, $recomendacion, $comentario);
        } finally {
            $wpdb->query($wpdb->prepare("SELECT RELEASE_LOCK(%s)", $bloqueo));
        }
    }

    private static function guardar_resena_bloqueada($t_resenas, $user_id, $socio, $codigo_obj, $tipo, $titulo, $obra_id, $obra_cod, $prop_cod, $puntuacion, $recomendacion, $comentario) {
        global $wpdb;

        // Una sola reseña por socio y obra; editable durante las primeras 24 horas
        $previa = $wpdb->get_row($wpdb->prepare(
            "SELECT id, codigo, TIMESTAMPDIFF(SECOND, created_at, NOW()) AS edad_seg FROM {$t_resenas} WHERE usuario_id = %d AND objeto_codigo = %s ORDER BY id ASC LIMIT 1",
            $user_id, $codigo_obj
        ), ARRAY_A);
        if ($previa) {
            if ((int) $previa['edad_seg'] >= DAY_IN_SECONDS) {
                return new WP_Error('review_locked', 'Ya has reseñado esta obra y el plazo de 24 horas para editar tu reseña ha terminado.', array('status' => 403));
            }
            $ok = $wpdb->update($t_resenas, array(
                'puntuacion'    => $puntuacion,
                'recomendacion' => $recomendacion,
                'comentario'    => $comentario
            ), array('id' => (int) $previa['id']));
            if ($ok === false) {
                return new WP_Error('db_error', 'No se pudo actualizar la reseña.', array('status' => 500));
            }
            return rest_ensure_response(array(
                'success' => true,
                'editada' => true,
                'id'      => $previa['codigo'],
                'mensaje' => "Reseña {$previa['codigo']} actualizada."
            ));
        }

        $nueva = self::insertar_con_codigo($t_resenas, 'REV', array(
            'tipo_objeto'       => $tipo,
            'objeto_codigo'     => $codigo_obj,
            'titulo'            => $titulo,
            'obra_id'           => $obra_id,
            'obra_codigo'       => $obra_cod,
            'propuesta_codigo'  => $prop_cod,
            'usuario_id'        => $user_id,
            'socio_alias'       => $socio,
            'puntuacion'        => $puntuacion,
            'recomendacion'     => $recomendacion,
            'comentario'        => $comentario,
            'fecha'             => current_time('Y-m-d'),
            'estado_moderacion' => 'aprobada'
        ));
        if ($nueva === false) {
            return self::error_bd('No se pudo guardar la reseña. Inténtalo de nuevo.');
        }
        $rev_code = $nueva['codigo'];

        return rest_ensure_response(array(
            'success' => true,
            'id'      => $rev_code,
            'mensaje' => "Reseña {$rev_code} registrada con éxito."
        ));
    }

    // 7. POST /bajas
    public static function registrar_baja($request) {
        global $wpdb;
        $params = $request->get_json_params() ?: $request->get_params();

        $obra = sanitize_text_field($params['obra'] ?? $params['codigo'] ?? '');
        $tipo = sanitize_text_field($params['tipo'] ?? $params['tipo_baja'] ?? 'Deterioro / rotura');
        $motivo = sanitize_textarea_field($params['motivo'] ?? 'Sin motivo especificado');

        if (empty($obra)) {
            return new WP_Error('missing_code', 'No se especificó ninguna obra o ejemplar para dar de baja.', array('status' => 400));
        }

        $current_user = wp_get_current_user();
        $solicitante = $current_user->display_name ?: $current_user->user_login;

        $t_bajas = $wpdb->prefix . 'vej_bajas';
        $t_obras = $wpdb->prefix . 'vej_obras';
        $t_ejemplares = $wpdb->prefix . 'vej_ejemplares';
        $t_propuestas = $wpdb->prefix . 'vej_propuestas';
        $t_prestamos = $wpdb->prefix . 'vej_prestamos';

        $no_existe = new WP_Error('not_found', "No existe ningún registro con el código {$obra}.", array('status' => 404));
        $pasos = array();

        if (strpos($obra, 'PROP-') === 0) {
            $tipo_objeto = 'propuesta';
            $pr = $wpdb->get_row($wpdb->prepare("SELECT titulo FROM {$t_propuestas} WHERE codigo = %s", $obra), ARRAY_A);
            if (!$pr) return $no_existe;
            $titulo = $pr['titulo'];
            $pasos[] = $wpdb->update($t_propuestas, array('estado' => 'rechazada'), array('codigo' => $obra));
            $msg = "Propuesta {$obra} ('{$titulo}') descartada.";
        } elseif (strpos($obra, 'EJ-') === 0) {
            $tipo_objeto = 'ejemplar';
            $ej = $wpdb->get_row($wpdb->prepare("SELECT titulo_cache FROM {$t_ejemplares} WHERE codigo = %s", $obra), ARRAY_A);
            if (!$ej) return $no_existe;
            $titulo = $ej['titulo_cache'];
            $pasos[] = $wpdb->update($t_ejemplares, array('estado' => 'Baja', 'socio_actual' => null), array('codigo' => $obra));
            $pasos[] = $wpdb->query($wpdb->prepare("UPDATE {$t_prestamos} SET estado = 'cerrado_baja' WHERE ejemplar_codigo = %s AND estado IN ('activo', 'pendiente_confirmacion')", $obra));
            $msg = "Ejemplar físico {$obra} ('{$titulo}') dado de baja.";
        } elseif (strpos($obra, 'BIB-') === 0) {
            $tipo_objeto = 'obra';
            $ob = $wpdb->get_row($wpdb->prepare("SELECT titulo FROM {$t_obras} WHERE codigo = %s", $obra), ARRAY_A);
            if (!$ob) return $no_existe;
            $titulo = $ob['titulo'];
            $pasos[] = $wpdb->query($wpdb->prepare("UPDATE {$t_prestamos} SET estado = 'cerrado_baja' WHERE ejemplar_codigo IN (SELECT codigo FROM {$t_ejemplares} WHERE obra_codigo = %s) AND estado IN ('activo', 'pendiente_confirmacion')", $obra));
            $pasos[] = $wpdb->update($t_ejemplares, array('estado' => 'Baja', 'socio_actual' => null), array('obra_codigo' => $obra));
            $pasos[] = $wpdb->update($t_obras, array('estado_catalogo' => 'baja'), array('codigo' => $obra));
            $msg = "Obra {$obra} ('{$titulo}') y todos sus ejemplares retirados del catálogo.";
        } else {
            return new WP_Error('invalid_code', 'El código indicado no corresponde a una obra, ejemplar o propuesta.', array('status' => 400));
        }
        if (in_array(false, $pasos, true)) {
            return self::error_bd('La baja no se pudo completar. Revisa el estado del registro e inténtalo de nuevo.');
        }

        $ok = $wpdb->insert($t_bajas, array(
            'codigo'      => $obra,
            'tipo_objeto' => $tipo_objeto,
            'titulo'      => $titulo,
            'tipo_baja'   => $tipo,
            'motivo'      => $motivo,
            'solicitante' => $solicitante,
            'fecha'       => current_time('mysql')
        ));
        if ($ok === false) {
            return self::error_bd("{$msg} Pero no se pudo anotar en el histórico de bajas.");
        }

        return rest_ensure_response(array('success' => true, 'mensaje' => $msg));
    }

    // 8. POST /iniciativas/guardar
    public static function guardar_iniciativa($request) {
        global $wpdb;
        $params = $request->get_json_params() ?: $request->get_params();

        $codigo = sanitize_text_field($params['codigo'] ?? '');
        $titulo = sanitize_text_field($params['titulo'] ?? '');
        $categoria = self::normalizar_categoria(sanitize_text_field($params['categoria'] ?? ''));
        $estado = sanitize_text_field($params['estado'] ?? 'estudio');
        if (!in_array($estado, array('estudio', 'planificacion', 'en_marcha', 'consolidada'), true)) {
            $estado = 'estudio';
        }
        $descripcion = sanitize_textarea_field($params['descripcion'] ?? '');
        $responsable = sanitize_text_field($params['responsable'] ?? '');
        $color_borde = sanitize_hex_color((string) ($params['color_borde'] ?? '')) ?: '#10b981';
        $objetivos = '[]';
        if (isset($params['objetivos']) && is_array($params['objetivos'])) {
            $limpios = array();
            foreach (array_slice($params['objetivos'], 0, 50) as $obj) {
                $obj = is_scalar($obj) ? sanitize_text_field((string) $obj) : '';
                if ($obj !== '') {
                    $limpios[] = $obj;
                }
            }
            $objetivos = wp_json_encode($limpios, JSON_UNESCAPED_UNICODE);
        }

        if (empty($titulo)) {
            return new WP_Error('missing_title', 'El título de la iniciativa es obligatorio.', array('status' => 400));
        }

        $t_iniciativas = $wpdb->prefix . 'vej_iniciativas';

        if (!empty($codigo)) {
            if (!self::existe($t_iniciativas, $codigo)) {
                return new WP_Error('not_found', "Iniciativa {$codigo} no encontrada.", array('status' => 404));
            }
            $ok = $wpdb->update($t_iniciativas, array(
                'titulo'      => $titulo,
                'categoria'   => $categoria,
                'estado'      => $estado,
                'descripcion' => $descripcion,
                'responsable' => $responsable,
                'color_borde' => $color_borde,
                'objetivos'   => $objetivos
            ), array('codigo' => $codigo));
            if ($ok === false) {
                return self::error_bd();
            }

            return rest_ensure_response(array('success' => true, 'codigo' => $codigo, 'mensaje' => "Iniciativa {$codigo} actualizada."));
        } else {
            $nueva = self::insertar_con_codigo($t_iniciativas, 'INI', array(
                'titulo'      => $titulo,
                'categoria'   => $categoria,
                'estado'      => $estado,
                'descripcion' => $descripcion,
                'responsable' => $responsable,
                'color_borde' => $color_borde,
                'objetivos'   => $objetivos
            ));
            if ($nueva === false) {
                return self::error_bd('No se pudo crear la iniciativa. Inténtalo de nuevo.');
            }
            $new_code = $nueva['codigo'];
            $wpdb->update($t_iniciativas, array('orden' => $nueva['id']), array('id' => $nueva['id']));

            return rest_ensure_response(array('success' => true, 'codigo' => $new_code, 'mensaje' => "Nueva iniciativa {$new_code} creada."));
        }
    }

    // 9. POST /carga-masiva
    public static function procesar_carga_masiva($request) {
        $params = $request->get_json_params() ?: $request->get_params();
        $destino = sanitize_text_field($params['destino'] ?? 'catalogo');
        $filas = $params['filas'] ?? array();

        if (!is_array($filas) || empty($filas)) {
            return new WP_Error('empty_data', 'No se proporcionaron filas para importar.', array('status' => 400));
        }
        if (!in_array($destino, array('catalogo', 'propuestas'), true)) {
            return new WP_Error('invalid_target', 'Destino de carga no válido.', array('status' => 400));
        }
        if (count($filas) > 1000) {
            return new WP_Error('too_many_rows', 'La carga masiva admite un máximo de 1000 filas por envío.', array('status' => 400));
        }

        $resultado = VEJ_Importer::import_rows($destino, $filas);
        return rest_ensure_response($resultado);
    }

    // 10. POST /ubicaciones/nueva
    public static function nueva_ubicacion($request) {
        global $wpdb;
        $params = $request->get_json_params() ?: $request->get_params();
        $nombre = sanitize_text_field($params['nombre'] ?? '');
        $descripcion = sanitize_text_field($params['descripcion'] ?? '');

        if (empty($nombre)) {
            return new WP_Error('missing_name', 'El nombre de la ubicación es obligatorio.', array('status' => 400));
        }

        $t_ubicaciones = $wpdb->prefix . 'vej_ubicaciones';
        if ($wpdb->get_var($wpdb->prepare("SELECT id FROM {$t_ubicaciones} WHERE nombre = %s", $nombre))) {
            return new WP_Error('duplicate', "La ubicación '{$nombre}' ya existe.", array('status' => 409));
        }
        if ($wpdb->insert($t_ubicaciones, array('nombre' => $nombre, 'descripcion' => $descripcion)) === false) {
            return self::error_bd('No se pudo crear la ubicación. Inténtalo de nuevo.');
        }

        $ubicaciones = $wpdb->get_col("SELECT nombre FROM {$t_ubicaciones} ORDER BY id ASC");
        return rest_ensure_response(array('success' => true, 'ubicaciones' => $ubicaciones, 'mensaje' => "Ubicación '{$nombre}' añadida."));
    }

    // 11. GET /buscar-isbn
    public static function buscar_isbn($request) {
        $isbn = sanitize_text_field($request->get_param('isbn') ?? '');
        if (empty($isbn)) {
            return new WP_Error('missing_isbn', 'Parámetro isbn requerido.', array('status' => 400));
        }

        $datos = VEJ_Enricher::buscar_datos_por_isbn($isbn);
        if ($datos) {
            return rest_ensure_response(array(
                'success' => true,
                'datos'   => $datos
            ));
        } else {
            return new WP_Error('not_found', 'No se encontraron datos bibliográficos para este ISBN.', array('status' => 404));
        }
    }

    // 12. GET /usuarios (Consulta directa a la tabla de usuarios de WordPress)
    public static function get_usuarios($request) {
        return rest_ensure_response(array(
            'success'  => true,
            'usuarios' => self::listar_usuarios()
        ));
    }
}