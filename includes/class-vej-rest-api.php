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
            'permission_callback' => array(__CLASS__, 'check_library_access'),
        ));

        // 2. Propuestas
        register_rest_route($namespace, '/propuestas', array(
            'methods'             => 'POST',
            'callback'            => array(__CLASS__, 'crear_propuesta'),
            'permission_callback' => array(__CLASS__, 'check_library_access'),
        ));
        register_rest_route($namespace, '/propuestas/editar', array(
            'methods'             => 'POST',
            'callback'            => array(__CLASS__, 'editar_propuesta'),
            'permission_callback' => array(__CLASS__, 'check_moderator_permission'),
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
            'permission_callback' => array(__CLASS__, 'check_library_access'),
        ));
        register_rest_route($namespace, '/devoluciones', array(
            'methods'             => 'POST',
            'callback'            => array(__CLASS__, 'devolver_prestamo'),
            'permission_callback' => array(__CLASS__, 'check_library_access'),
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
            'permission_callback' => array(__CLASS__, 'check_library_access'),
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

        register_rest_route($namespace, '/enriquecer', array(
            'methods' => 'POST',
            'callback' => array(__CLASS__, 'enriquecer'),
            'permission_callback' => array(__CLASS__, 'check_moderator_permission'),
        ));

        // 11. Búsqueda y Enriquecimiento en Vivo por ISBN
        register_rest_route($namespace, '/buscar-isbn', array(
            'methods'             => 'GET',
            'callback'            => array(__CLASS__, 'buscar_isbn'),
            'permission_callback' => array(__CLASS__, 'check_library_access'),
        ));

        // 12. Listado de Usuarios/Socios de WordPress para Moderación
        register_rest_route($namespace, '/usuarios', array(
            'methods'             => 'GET',
            'callback'            => array(__CLASS__, 'get_usuarios'),
            'permission_callback' => array(__CLASS__, 'check_moderator_permission'),
        ));
    }

    public static function check_library_access() {
        return VEJ_Biblio_Access::can_open();
    }

    public static function check_moderator_permission() {
        return in_array(VEJ_Biblio_Access::role(wp_get_current_user()), array('moderador','admin'), true);
    }

    public static function check_admin_permission() {
        return VEJ_Biblio_Access::role(wp_get_current_user()) === 'admin';
    }

    private static function alias_de($user) {
        return $user->display_name ?: $user->user_login;
    }

    private static function socio_activo($user) {
        return VEJ_Biblio_Access::member($user) && VEJS_Socios::status($user->ID) === 'active';
    }

    private static function prestatario($params, $legacy_key) {
        if (array_key_exists('usuario_id', $params)) {
            $id = filter_var($params['usuario_id'], FILTER_VALIDATE_INT, array('options'=>array('min_range'=>1)));
            $user = $id ? get_userdata($id) : null;
        } else {
            $user = self::resolver_socio(sanitize_text_field($params[$legacy_key] ?? ''));
        }
        return self::socio_activo($user) ? $user : null;
    }

    private static function resolver_socio($alias) {
        $alias = trim((string) $alias);
        if ($alias === '') {
            return null;
        }
        $user = get_user_by('login', $alias);
        if ($user && is_user_member_of_blog($user->ID)) {
            return $user;
        }
        $candidatos = get_users(array(
            'search'         => $alias,
            'search_columns' => array('display_name'),
            'number'         => 5,
        ));
        $match = null;
        foreach ($candidatos as $c) {
            if (mb_strtolower(trim($c->display_name),'UTF-8') === mb_strtolower($alias,'UTF-8')) {
                if ($match) return null;
                $match = $c;
            }
        }
        return $match;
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

    private static function listar_usuarios() {
        $usuarios = array();
        $wp_users = get_users(array(
            'fields'  => 'all_with_meta',
            'number'  => -1,
            'orderby' => 'display_name',
            'order'   => 'ASC'
        ));
        foreach ($wp_users as $u) {
            if (!self::socio_activo($u)) continue;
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

        $obras_raw = $wpdb->get_results("SELECT * FROM {$t_obras} WHERE estado_catalogo != 'baja' ORDER BY id ASC", ARRAY_A);
        $by_origin = $by_book = $linked = array();
        $obras = array();
        foreach ($obras_raw as $r) {
            $by_book[$r['id']] = $r['codigo'];
            if (!empty($r['origen_propuesta_id'])) $by_origin[$r['origen_propuesta_id']] = $r['codigo'];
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
                'isbn'          => $ej['isbn'] ?? '',
                'ubicacion'     => $ej['ubicacion'],
                'estado'        => $ej['estado'],
                'fecha_alta' => $ej['fecha_alta'] ?? '',
                'estado_conservacion' => $ej['estado_conservacion'] ?? '',
                'notas_conservacion' => $es_mod ? ($ej['notas_conservacion'] ?? '') : '',
                'alias'         => $ej['socio_actual'] ?? null
            );
        }

        $propuestas_raw = $wpdb->get_results("SELECT * FROM {$t_propuestas} WHERE estado != 'baja' AND estado != 'rechazada' ORDER BY id ASC", ARRAY_A);
        $propuestas = array();
        foreach ($propuestas_raw as $r) {
            $book = $by_origin[$r['id']] ?? $by_book[$r['obra_catalogada_id'] ?? 0] ?? null;
            if ($book) {
                $linked[$r['codigo']] = $book;
                $linked[$book] = $r['codigo'];
            }
            $r['id'] = $r['codigo'];
            $r['imagen'] = $r['imagen_url'] ?? '';
            $r['anio'] = $r['anio_publicacion'] ?? null;
            $r['generos'] = !empty($r['generos']) ? json_decode($r['generos'], true) : array();
            $r['tematicas'] = !empty($r['tematicas']) ? json_decode($r['tematicas'], true) : array();
            $r['rating_global'] = !empty($r['rating_global']) ? json_decode($r['rating_global'], true) : array();
            $r['isbn'] = $r['isbn_referencia'] ?? '';
            $propuestas[] = $r;
        }

        $prestamos_raw = $wpdb->get_results("
            SELECT 
                p.codigo AS id,
                p.ejemplar_codigo AS ejemplar,
                e.obra_codigo AS obra_id,
                COALESCE(e.isbn, '') AS isbn,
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
        $borrowers = array();
        foreach ($prestamos_raw ?: array() as $p) {
            $p['usuario_id'] = (int)$p['usuario_id'];
            $es_mio = $p['usuario_id'] === (int)$yo->ID;
            if (in_array($p['estado'], array('activo','pendiente_confirmacion'), true)
                && !isset($borrowers[$p['ejemplar']])) {
                $borrowers[$p['ejemplar']] = $p['usuario_id'];
            }
            if (!$es_mod) unset($p['usuario_id']);
            $p['mio'] = $es_mio;
            if ($es_mod || $es_mio) {
                $prestamos[] = $p;
            }
        }

        foreach ($ejemplares as &$copy) {
            $borrower = $borrowers[$copy['id']] ?? 0;
            $copy['mio'] = $borrower && $borrower === (int)$yo->ID;
            if ($es_mod) $copy['usuario_id'] = $borrower ?: null;
            elseif (!$copy['mio']) $copy['alias'] = null;
        }
        unset($copy);

        $resenas_raw = $wpdb->get_results("SELECT * FROM {$t_resenas} WHERE estado_moderacion = 'aprobada' ORDER BY id DESC", ARRAY_A);
        $resenas = array();
        foreach ($resenas_raw ?: array() as $r) {
            $es_mia = (int) $r['usuario_id'] === (int) $yo->ID;
            $review_code = !empty($r['objeto_codigo']) ? $r['objeto_codigo'] : ($r['obra_codigo'] ?: $r['propuesta_codigo']);
            $resenas[] = array(
                'mia'           => $es_mia,
                'codigo_vinculado' => $linked[$review_code] ?? null,
                'id'            => $r['codigo'],
                'tipo'          => $r['tipo_objeto'] ?? 'libro',
                'codigo'        => $review_code,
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
            'vinculos_resenas' => $linked,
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
        $isbn = sanitize_text_field($params['isbn'] ?? '');
        if ($isbn !== '' && !VEJ_Enricher::isbn($isbn)) {
            return new WP_Error('invalid_isbn','Revisa el ISBN o deja el campo vacío.',array('status'=>400));
        }
        $ok = self::insertar_con_codigo($t_propuestas, 'PROP', array(
            'isbn_referencia' => VEJ_Enricher::isbn($isbn),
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
            'mensaje' => "Propuesta {$next_code} guardada con éxito en la base de datos. " . VEJ_Enricher::after_save('propuesta', $next_code),
            'id'      => $next_code
        ));
    }

    // POST /propuestas/editar
    public static function editar_propuesta($request) {
        global $wpdb;
        $params = $request->get_json_params() ?: $request->get_params();
        $codigo = sanitize_text_field($params['codigo'] ?? '');
        $table = $wpdb->prefix . 'vej_propuestas';
        $row = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$table} WHERE codigo = %s", $codigo), ARRAY_A);
        if (!$row) {
            return new WP_Error('not_found', 'Propuesta no encontrada.', array('status'=>404));
        }
        if (!empty($row['obra_catalogada_id']) || !in_array($row['estado'], array('pendiente','en_revision','aceptada','aplazada'), true)) {
            return new WP_Error('closed_proposal', 'La propuesta está cerrada. Si ya se adquirió, edita la obra en el catálogo.', array('status'=>409));
        }
        $titulo = sanitize_text_field($params['titulo'] ?? $row['titulo']);
        $categoria = sanitize_text_field($params['categoria'] ?? $row['categoria']);
        $isbn = sanitize_text_field($params['isbn'] ?? $row['isbn_referencia'] ?? '');
        if ($titulo === '' || $categoria === '') {
            return new WP_Error('missing_data', 'El título y la categoría son obligatorios.', array('status'=>400));
        }
        if ($isbn !== '' && !VEJ_Enricher::isbn($isbn)) {
            return new WP_Error('invalid_isbn', 'Revisa el ISBN o deja el campo vacío.', array('status'=>400));
        }
        $fields = array('titulo'=>$titulo, 'isbn_referencia'=>VEJ_Enricher::isbn($isbn),
            'categoria'=>$categoria === $row['categoria'] ? $categoria : self::normalizar_categoria($categoria));
        $where = array('id'=>$row['id'], 'estado'=>$row['estado'], 'updated_at'=>$row['updated_at'],
            'obra_catalogada_id'=>$row['obra_catalogada_id']);
        $saved = $wpdb->update($table, $fields, $where);
        if ($saved === false) return self::error_bd();
        if (!$saved) {
            $current = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$table} WHERE codigo = %s", $codigo), ARRAY_A);
            if (!$current || array_diff_assoc($fields + $where, $current)) {
                return new WP_Error('changed', 'La propuesta ha cambiado. Recarga la ficha.', array('status'=>409));
            }
        }
        $replace = array_intersect_key($row, array_flip(array('imagen_url','editorial','paginas','anio_publicacion','rating_global','sinopsis')));
        return rest_ensure_response(array('success'=>true, 'id'=>$codigo,
            'mensaje'=>'Propuesta actualizada. ' . VEJ_Enricher::after_save('propuesta', $codigo, $replace)));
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

    private static function bibliografia($params) {
        $fields = array();
        foreach (array('anio'=>9999,'paginas'=>999999) as $key=>$max) {
            if (!array_key_exists($key,$params)) continue;
            $value = trim((string)$params[$key]);
            if ($value !== '' && (!ctype_digit($value) || (int)$value<1 || (int)$value>$max)) {
                return new WP_Error('invalid_number','Revisa el año y el número de páginas.',array('status'=>400));
            }
            $fields[$key==='anio' ? 'anio_publicacion' : $key] = $value==='' ? null : (int)$value;
        }
        if (isset($params['volumen'])) $fields['volumen'] = sanitize_text_field($params['volumen']);
        foreach (array('generos','tematicas') as $key) {
            if (!isset($params[$key])) continue;
            $tags = is_array($params[$key]) ? $params[$key] : preg_split('/[,;]+/', $params[$key]);
            $fields[$key] = wp_json_encode(array_values(array_unique(array_filter(array_map('sanitize_text_field',$tags),'strlen'))));
        }
        if (isset($params['estado_catalogo'])) {
            if (!in_array($params['estado_catalogo'],array('completo','incompleto','pendiente_de_completar'),true)) return new WP_Error('bad_status','Estado de catálogo no válido.',array('status'=>400));
            $fields['estado_catalogo'] = $params['estado_catalogo'];
        }
        return $fields;
    }

    private static function copy_fields($params, $new=true) {
        $fields = array();
        if (array_key_exists('isbn', $params)) {
            $raw = sanitize_text_field($params['isbn']);
            $fields['isbn'] = VEJ_Enricher::isbn($raw);
            if ($raw !== '' && !$fields['isbn']) {
                return new WP_Error('invalid_isbn','Revisa el ISBN del ejemplar o deja el campo vacío.',array('status'=>400));
            }
        }
        $status = sanitize_text_field($params['estado'] ?? 'Disponible');
        $valid = array('Disponible','Prestado','En reparación','Extraviado');
        if (!$new) $valid[] = 'Pendiente Confirmación';
        if (!in_array($status,$valid,true)) return new WP_Error('invalid_state','Estado no válido para el ejemplar.',array('status'=>400));
        $fields['estado'] = $status;
        if ($new || isset($params['fecha_alta'])) {
            $date = sanitize_text_field($params['fecha_alta'] ?? '') ?: current_time('Y-m-d');
            if (!self::es_fecha($date)) return new WP_Error('invalid_date','Fecha de alta incorrecta.',array('status'=>400));
            $fields['fecha_alta'] = $date;
        }
        if (isset($params['estado_conservacion'])) {
            $condition = $params['estado_conservacion'];
            if (!in_array($condition,array('','bueno','regular','deteriorado'),true)) return new WP_Error('invalid_condition','Revisa el estado de conservación.',array('status'=>400));
            $fields['estado_conservacion'] = $condition;
        }
        if (isset($params['notas_conservacion'])) $fields['notas_conservacion'] = sanitize_textarea_field($params['notas_conservacion']);
        if ($status==='Prestado') {
            $user = self::prestatario($params,'prestatario');
            if (!$user) return new WP_Error('invalid_user','Selecciona un socio activo.',array('status'=>400));
            $fields['socio_actual'] = self::alias_de($user);
            $fields['usuario_id'] = (int)$user->ID;
        }
        return $fields;
    }

    private static function create_copy($base,$fields) {
        global $wpdb;
        $id = $fields['usuario_id'] ?? null;
        unset($fields['usuario_id']);
        if ($id && $wpdb->query('START TRANSACTION')===false) return false;
        $copy = self::insertar_con_codigo($wpdb->prefix.'vej_ejemplares','EJ',$base+$fields);
        if (!$id) return $copy;
        $today = current_time('Y-m-d');
        if (!$copy || !self::insertar_con_codigo($wpdb->prefix.'vej_prestamos','PRE',array(
            'ejemplar_id'=>$copy['id'],'ejemplar_codigo'=>$copy['codigo'],'usuario_id'=>$id,
            'socio_alias'=>$fields['socio_actual'],'fecha_prestamo'=>$today,
            'fecha_devolucion_prevista'=>gmdate('Y-m-d',strtotime($today.' +30 days UTC')),'estado'=>'activo'
        ))) {
            $wpdb->query('ROLLBACK');
            return false;
        }
        return $wpdb->query('COMMIT')===false ? false : $copy;
    }

    // 3. POST /adquisiciones
    public static function adquisiciones($request) {
        global $wpdb;
        $params = $request->get_json_params() ?: $request->get_params();

        $prop_codigo = sanitize_text_field($params['propuesta'] ?? '');
        $tipo_alta = sanitize_text_field($params['tipoAlta'] ?? ($prop_codigo ? 'propuesta' : 'directa'));
        $copy_fields = self::copy_fields($params);
        if (is_wp_error($copy_fields)) return $copy_fields;
        $ubicacion = sanitize_text_field($params['ubicacion'] ?? 'Estantería General') ?: 'Estantería General';

        $t_obras = $wpdb->prefix . 'vej_obras';
        $t_ejemplares = $wpdb->prefix . 'vej_ejemplares';
        $t_propuestas = $wpdb->prefix . 'vej_propuestas';

        $isbn = $copy_fields['isbn'] ?? '';
        if ($tipo_alta === 'directa' || empty($prop_codigo)) {
            $titulo = sanitize_text_field($params['titulo'] ?? '');
            $autor = sanitize_text_field($params['autor'] ?? 'Autor Desconocido');
            $categoria = self::normalizar_categoria(sanitize_text_field($params['categoria'] ?? 'Fantasía'));
            $saga = sanitize_text_field($params['saga'] ?? '');
            $editorial = sanitize_text_field($params['editorial'] ?? '');
            $sinopsis = sanitize_textarea_field($params['sinopsis'] ?? '');
            $imagen_url = esc_url_raw($params['imagen'] ?? '', array('https','http'));

            if (empty($titulo)) {
                return new WP_Error('missing_title', 'El título de la obra es obligatorio.', array('status' => 400));
            }

            $extra_fields = self::bibliografia($params);
            if (is_wp_error($extra_fields)) return $extra_fields;
            $nueva_obra = self::insertar_con_codigo($t_obras, 'BIB', $extra_fields + array(
                'titulo'          => $titulo,
                'autor'           => $autor,
                'categoria'       => $categoria,
                'saga'            => $saga,
                'editorial'       => $editorial,
                'isbn'            => $isbn,
                'sinopsis'        => $sinopsis,
                'imagen_url'      => $imagen_url,
                'paginas'         => absint($params['paginas'] ?? 0) ?: null,
                'anio_publicacion'=> absint($params['anio'] ?? 0) ?: null,
                'estado_catalogo' => 'completo'
            ));
            if ($nueva_obra === false) {
                return self::error_bd('No se pudo dar de alta la obra. Inténtalo de nuevo.');
            }
            $obra_id = $nueva_obra['id'];
            $bib_code = $nueva_obra['codigo'];

            $nuevo_ej = self::create_copy(array(
                'obra_id'      => $obra_id,
                'obra_codigo'  => $bib_code,
                'isbn'         => $isbn,
                'titulo_cache' => $titulo,
                'ubicacion'    => $ubicacion), $copy_fields);
            if ($nuevo_ej === false) {
                $wpdb->delete($t_obras, array('id' => $obra_id));
                return self::error_bd('No se pudo dar de alta el ejemplar; la obra no se ha creado. Inténtalo de nuevo.');
            }
            $ej_code = $nuevo_ej['codigo'];

            $extra = VEJ_Enricher::after_save('obra', $bib_code);

            return rest_ensure_response(array(
                'success'  => true,
                'mensaje'  => "Alta directa completada: Obra {$bib_code} ('{$titulo}') y ejemplar {$ej_code} añadidos. {$extra}",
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

            $reference = VEJ_Enricher::isbn($prop['isbn_referencia'] ?? '');
            $final_isbn = $isbn !== '' ? $isbn : $reference;
            $same = $final_isbn === $reference;
            $nueva_obra = self::insertar_con_codigo($t_obras, 'BIB', array(
                'titulo'              => $prop['titulo'],
                'paginas'             => $same ? $prop['paginas'] : null,
                'anio_publicacion'    => $same ? $prop['anio_publicacion'] : null,
                'rating_global'       => $prop['rating_global'],
                'generos'             => $prop['generos'],
                'tematicas'           => $prop['tematicas'],
                'autor'               => $prop['autor'],
                'categoria'           => $prop['categoria'],
                'saga'                => $prop['saga'],
                'volumen'             => $prop['volumen'],
                'editorial'           => $same ? $prop['editorial'] : '',
                'isbn'                => $final_isbn,
                'sinopsis'            => $prop['sinopsis'] ?? '',
                'imagen_url'          => $same ? $prop['imagen_url'] : '',
                'origen_propuesta_id' => $prop['id'],
                'estado_catalogo'     => 'completo'
            ));
            if ($nueva_obra === false) {
                return self::error_bd('No se pudo dar de alta la obra. Inténtalo de nuevo.');
            }
            $obra_id = $nueva_obra['id'];
            $bib_code = $nueva_obra['codigo'];

            $nuevo_ej = self::create_copy(array(
                'obra_id'      => $obra_id,
                'obra_codigo'  => $bib_code,
                'isbn'         => $final_isbn,
                'titulo_cache' => $prop['titulo'],
                'ubicacion'    => $ubicacion), $copy_fields);
            if ($nuevo_ej === false) {
                $wpdb->delete($t_obras, array('id' => $obra_id));
                return self::error_bd('No se pudo dar de alta el ejemplar; la obra no se ha creado. Inténtalo de nuevo.');
            }
            $ej_code = $nuevo_ej['codigo'];

            if ($wpdb->update($t_propuestas, array('estado' => 'adquirida', 'obra_catalogada_id' => $obra_id), array('codigo' => $prop_codigo)) === false) {
                return self::error_bd("Obra {$bib_code} y ejemplar {$ej_code} creados, pero no se pudo marcar la propuesta {$prop_codigo} como adquirida.");
            }

            $extra = $final_isbn !== '' ? VEJ_Enricher::schedule_edition($bib_code,$final_isbn,$prop['titulo'])
                : VEJ_Enricher::after_save('obra', $bib_code);

            return rest_ensure_response(array(
                'success'  => true,
                'mensaje'  => "Propuesta {$prop_codigo} adquirida: Creada obra {$bib_code} y ejemplar {$ej_code}. {$extra}",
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
        if (self::check_moderator_permission() && (array_key_exists('usuario_id',$params) || !empty($params['prestatario']))) {
            $socio_user = self::prestatario($params, 'prestatario');
            if (!$socio_user) {
                return new WP_Error('invalid_user', 'Selecciona un socio activo.', array('status' => 400));
            }
        }
        if (!self::socio_activo($socio_user)) {
            return new WP_Error('inactive_member', 'Solo los socios activos pueden recibir préstamos.', array('status'=>403));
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
                    "SELECT id FROM {$t_prestamos} WHERE ejemplar_codigo = %s AND estado = 'activo' AND usuario_id = %d ORDER BY id DESC LIMIT 1",
                    $ej_code, $current_user->ID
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
        $f_pres = sanitize_text_field($params['fecha_prestamo'] ?? '');
        $f_prev = sanitize_text_field($params['fecha_devolucion_prevista'] ?? '');

        $socio_user = self::prestatario($params,'socio_alias');
        if (!$socio_user) {
            return new WP_Error('invalid_user', 'Selecciona un socio activo.', array('status' => 400));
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

        $original = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$t_obras} WHERE codigo = %s", $codigo), ARRAY_A);
        if (!$original || $original['estado_catalogo']==='baja') {
            return new WP_Error('not_found', "Obra {$codigo} no encontrada.", array('status'=>404));
        }
        if (!array_key_exists('isbn',$params)) $isbn = (string)$original['isbn'];
        if ($isbn !== '' && !VEJ_Enricher::isbn($isbn)) {
            return new WP_Error('invalid_isbn','Revisa el ISBN y su dígito de control.',array('status'=>400));
        }
        $isbn = VEJ_Enricher::isbn($isbn);
        $fields = self::bibliografia($params);
        if (is_wp_error($fields)) return $fields;
        $fields += array('titulo'=>$titulo,'isbn'=>$isbn);
        if (($params['categoria'] ?? '') === $original['categoria']) $categoria = $original['categoria'];
        foreach (array('autor'=>$autor,'categoria'=>$categoria,'saga'=>$saga,'editorial'=>$editorial,
                       'sinopsis'=>$sinopsis,'imagen'=>$imagen_url) as $key=>$value) {
            if (array_key_exists($key,$params)) $fields[$key==='imagen' ? 'imagen_url' : $key] = $value;
        }
        $ok = $wpdb->update($t_obras, $fields, array('codigo'=>$codigo));
        if ($ok === false
            || $wpdb->update($t_ejemplares, array('titulo_cache' => $titulo), array('obra_codigo' => $codigo)) === false) {
            return self::error_bd();
        }

        // Al cambiar de edición solo se sustituyen los valores heredados, nunca los que acaba de escribir el moderador.
        $replace = array();
        if ($isbn !== '' && $isbn !== VEJ_Enricher::isbn($original['isbn'] ?? '')) {
            foreach (array('imagen_url','paginas','editorial','anio_publicacion','rating_global') as $key) {
                if (!isset($fields[$key]) || (string)$fields[$key]===(string)($original[$key] ?? '')) {
                    $replace[$key] = $original[$key] ?? null;
                }
            }
        }
        $extra = VEJ_Enricher::schedule_edition($codigo,$isbn,$titulo,$replace);
        return rest_ensure_response(array(
            'success' => true,
            'mensaje' => "Obra {$codigo} ('{$titulo}') actualizada con éxito. {$extra}"
        ));
    }

    // POST /ejemplares/editar
    public static function editar_ejemplar($request) {
        global $wpdb;
        $params = $request->get_json_params() ?: $request->get_params();

        $codigo = sanitize_text_field($params['codigo'] ?? '');
        $ubicacion = sanitize_text_field($params['ubicacion'] ?? 'Estantería General');
        $estado = sanitize_text_field($params['estado'] ?? 'Disponible');

        if (empty($codigo)) {
            return new WP_Error('missing_code', 'Código de ejemplar obligatorio.', array('status' => 400));
        }

        $t_ejemplares = $wpdb->prefix . 'vej_ejemplares';
        $t_prestamos = $wpdb->prefix . 'vej_prestamos';

        if (!self::existe($t_ejemplares, $codigo)) {
            return new WP_Error('not_found', "Ejemplar {$codigo} no existe.", array('status' => 404));
        }

        $details = self::copy_fields($params,false);
        if (is_wp_error($details)) return $details;
        // Una corrección parcial del ISBN nunca debe devolver un ejemplar prestado.
        if (isset($details['isbn']) && !isset($params['estado'])) {
            $saved = $wpdb->update($t_ejemplares, array('isbn'=>$details['isbn']), array('codigo'=>$codigo));
            if ($saved === false) return self::error_bd();
            return rest_ensure_response(array('success'=>true,'mensaje'=>'ISBN del ejemplar actualizado.'));
        }
        $borrower_id = $details['usuario_id'] ?? null;
        unset($details['usuario_id']);
        $details['ubicacion'] = $ubicacion;
        $ok = true;
        if ($estado === 'Prestado') {
            $prestatario = $details['socio_actual'];
            // Mantener la copia y el préstamo sincronizados, incluso con alias duplicados.
            if ($wpdb->query('START TRANSACTION') === false) return self::error_bd();
            $copy_id = $wpdb->get_var($wpdb->prepare("SELECT id FROM {$t_ejemplares} WHERE codigo=%s AND estado NOT IN ('Baja','Pendiente Confirmación') FOR UPDATE", $codigo));
            $open = $wpdb->get_row($wpdb->prepare("SELECT id, estado FROM {$t_prestamos} WHERE ejemplar_codigo=%s AND estado IN ('activo','pendiente_confirmacion') ORDER BY id DESC LIMIT 1 FOR UPDATE", $codigo), ARRAY_A);
            if (!$copy_id || $wpdb->last_error || ($open && $open['estado'] !== 'activo')) {
                $wpdb->query('ROLLBACK');
                return self::error_bd('Comprueba la ficha y las devoluciones pendientes antes de asignar el ejemplar.');
            }
            $loan = array('usuario_id'=>$borrower_id, 'socio_alias'=>$prestatario);
            if ($open) {
                $saved = $wpdb->update($t_prestamos, $loan, array('id'=>$open['id']));
            } else {
                $today = current_time('Y-m-d');
                $saved = self::insertar_con_codigo($t_prestamos, 'PRE', $loan + array(
                    'ejemplar_id'=>$copy_id, 'ejemplar_codigo'=>$codigo, 'fecha_prestamo'=>$today,
                    'fecha_devolucion_prevista'=>gmdate('Y-m-d',strtotime($today.' +30 days UTC')), 'estado'=>'activo'
                ));
            }
            if ($saved === false || $wpdb->update($t_ejemplares, $details, array('codigo'=>$codigo)) === false) {
                $wpdb->query('ROLLBACK');
                return self::error_bd();
            }
            $ok = $wpdb->query('COMMIT');
        } else {
            if ($wpdb->query('START TRANSACTION')===false) return self::error_bd();
            $current = $wpdb->get_var($wpdb->prepare("SELECT estado FROM {$t_ejemplares} WHERE codigo=%s FOR UPDATE",$codigo));
            $open = $wpdb->get_var($wpdb->prepare("SELECT estado FROM {$t_prestamos} WHERE ejemplar_codigo=%s AND estado IN ('activo','pendiente_confirmacion') LIMIT 1 FOR UPDATE",$codigo));
            if (!$current || $wpdb->last_error || $current==='Baja' ||
                (($open==='pendiente_confirmacion' || $current==='Pendiente Confirmación' || $estado==='Pendiente Confirmación') && $current!==$estado)
                || ($open==='activo' && $estado!=='Disponible')) {
                $wpdb->query('ROLLBACK');
                return new WP_Error('loan_pending','Resuelve el préstamo o la devolución antes de cambiar el estado.',array('status'=>409));
            }
            if ($estado!=='Pendiente Confirmación') $details['socio_actual'] = null;
            $ok = $wpdb->update($t_ejemplares,$details,array('codigo'=>$codigo));
            if ($ok!==false && $open==='activo') {
                $ok = $wpdb->update($t_prestamos,array('estado'=>'devuelto','fecha_devolucion_real'=>current_time('Y-m-d')),array('ejemplar_codigo'=>$codigo,'estado'=>'activo'));
            }
            if ($ok===false) $wpdb->query('ROLLBACK');
            else $ok = $wpdb->query('COMMIT');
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
        $copy_fields = self::copy_fields($params);
        if (is_wp_error($copy_fields)) return $copy_fields;
        $ubicacion = sanitize_text_field($params['ubicacion'] ?? 'Estantería General') ?: 'Estantería General';

        $t_obras = $wpdb->prefix . 'vej_obras';
        $t_ejemplares = $wpdb->prefix . 'vej_ejemplares';

        $obra = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$t_obras} WHERE codigo = %s AND estado_catalogo != 'baja'", $obra_codigo), ARRAY_A);
        if (!$obra) {
            return new WP_Error('not_found', "Obra {$obra_codigo} no encontrada.", array('status' => 404));
        }

        // Clientes anteriores sin campo ISBN reciben el valor sugerido. Un vacío explícito se respeta.
        if (!isset($copy_fields['isbn'])) $copy_fields['isbn'] = VEJ_Enricher::isbn($obra['isbn'] ?? '');
        $nuevo_ej = self::create_copy(array(
            'obra_id'      => $obra['id'],
            'obra_codigo'  => $obra_codigo,
            'titulo_cache' => $obra['titulo'],
            'ubicacion'    => $ubicacion), $copy_fields);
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

        // Usar el ID de la propuesta para compartir bloqueo incluso durante la adquisición.
        if (strpos($codigo_obj, 'PROP-') === 0) {
            $tipo = 'propuesta';
            $prop = $wpdb->get_row($wpdb->prepare("SELECT id, codigo, titulo FROM {$t_propuestas} WHERE codigo=%s", $codigo_obj), ARRAY_A);
            if (!$prop) return new WP_Error('not_found','Propuesta no encontrada.',array('status'=>404));
            $prop_cod = $codigo_obj = $prop['codigo'];
            $titulo = $prop['titulo'];
            $origin = $prop['id'];
        } else {
            $tipo = 'libro';
            $obra = $wpdb->get_row($wpdb->prepare("SELECT id, codigo, titulo, origen_propuesta_id FROM {$t_obras} WHERE codigo=%s",$codigo_obj), ARRAY_A);
            if (!$obra) return new WP_Error('not_found','Obra no encontrada.',array('status'=>404));
            $obra_cod = $codigo_obj = $obra['codigo'];
            $obra_id = $obra['id'];
            $titulo = $obra['titulo'];
            $origin = $obra['origen_propuesta_id'] ?: $wpdb->get_var($wpdb->prepare("SELECT id FROM {$t_propuestas} WHERE obra_catalogada_id=%d LIMIT 1",$obra_id));
            if ($wpdb->last_error) return self::error_bd();
        }
        $bloqueo = 'vej_res_' . (int)$user_id . '_' . md5($origin ? 'prop:'.$origin : $codigo_obj);
        if (!$wpdb->get_var($wpdb->prepare("SELECT GET_LOCK(%s, 5)", $bloqueo))) {
            return new WP_Error('busy', 'Ya se está guardando una reseña tuya de esta obra. Inténtalo de nuevo.', array('status' => 409));
        }
        try {
            return self::guardar_resena_bloqueada($origin, $t_resenas, $user_id, $socio, $codigo_obj, $tipo, $titulo, $obra_id, $obra_cod, $prop_cod, $puntuacion, $recomendacion, $comentario);
        } finally {
            $wpdb->query($wpdb->prepare("SELECT RELEASE_LOCK(%s)", $bloqueo));
        }
    }

    private static function guardar_resena_bloqueada($origin, $t_resenas, $user_id, $socio, $codigo_obj, $tipo, $titulo, $obra_id, $obra_cod, $prop_cod, $puntuacion, $recomendacion, $comentario) {
        global $wpdb;

        $other = $codigo_obj;
        if ($origin) {
            $related = $wpdb->get_row($wpdb->prepare(
                "SELECT p.codigo AS propuesta, o.codigo AS obra FROM {$wpdb->prefix}vej_propuestas p
                 LEFT JOIN {$wpdb->prefix}vej_obras o ON o.id=p.obra_catalogada_id OR o.origen_propuesta_id=p.id
                 WHERE p.id=%d LIMIT 1", $origin), ARRAY_A);
            if ($wpdb->last_error) return self::error_bd();
            $other = $related[$tipo==='libro' ? 'propuesta' : 'obra'] ?? $codigo_obj;
        }
        $previa = $wpdb->get_var($wpdb->prepare(
            "SELECT id FROM {$t_resenas} WHERE usuario_id=%d AND COALESCE(NULLIF(objeto_codigo,''),obra_codigo,propuesta_codigo) IN (%s,%s) LIMIT 1",
            $user_id,$codigo_obj,$other));
        if ($wpdb->last_error) return self::error_bd();
        if ($previa) {
            return new WP_Error('review_locked','Ya has publicado una reseña de esta obra o de su propuesta. Las reseñas son definitivas.',array('status'=>409));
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

    public static function enriquecer($request) {
        $type = sanitize_text_field($request->get_param('tipo') ?? '');
        $code = sanitize_text_field($request->get_param('codigo') ?? '');
        $result = VEJ_Enricher::complete($type,$code);
        if (is_wp_error($result)) return $result;
        return rest_ensure_response(array('success'=>true,'mensaje'=>$result));
    }

    // 11. GET /buscar-isbn
    public static function buscar_isbn($request) {
        $isbn = sanitize_text_field($request->get_param('isbn') ?? '');
        if (empty($isbn)) {
            return new WP_Error('missing_isbn', 'Parámetro isbn requerido.', array('status' => 400));
        }

        $datos = VEJ_Enricher::buscar_datos_por_isbn($isbn);
        if (is_wp_error($datos)) return $datos;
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