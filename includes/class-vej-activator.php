<?php
if (!defined('ABSPATH')) {
    exit;
}

class VEJ_Activator {

    // Solo durante la activación explícita, nunca durante migraciones de la base de datos.
    public static function ensure_library_page() {
        if (get_page_by_path('biblioteca', OBJECT, array('page'))) {
            return;
        }

        if (wp_unique_post_slug('biblioteca', 0, 'publish', 'page', 0) !== 'biblioteca') {
            wp_die('La ruta /biblioteca/ está ocupada. Revisa las páginas y los adjuntos antes de activar Biblioteca VeJ.');
        }

        $id = wp_insert_post(array(
            'post_type'      => 'page',
            'post_parent'    => 0,
            'post_title'     => 'Biblioteca',
            'post_name'      => 'biblioteca',
            'post_status'    => 'publish',
            'post_content'   => '[biblioteca_vej]',
            'comment_status' => 'closed',
            'ping_status'    => 'closed',
        ), true);

        if (is_wp_error($id) || !$id) {
            wp_die('No se pudo crear la página Biblioteca. Revisa los permisos y vuelve a activar el plugin.');
        }
    }

    public static function activate() {
        global $wpdb;

        require_once ABSPATH . 'wp-admin/includes/upgrade.php';

        $charset_collate = $wpdb->get_charset_collate();

        // 1. Tabla de Ubicaciones Físicas
        $table_ubicaciones = $wpdb->prefix . 'vej_ubicaciones';
        $sql_ubicaciones = "CREATE TABLE {$table_ubicaciones} (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            nombre varchar(100) NOT NULL,
            descripcion text NULL,
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY  (id),
            UNIQUE KEY uk_nombre (nombre)
        ) {$charset_collate};";
        dbDelta($sql_ubicaciones);

        // 2. Tabla de Obras (Catálogo bibliográfico)
        $table_obras = $wpdb->prefix . 'vej_obras';
        $sql_obras = "CREATE TABLE {$table_obras} (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            codigo varchar(20) NOT NULL,
            titulo varchar(255) NOT NULL,
            autor varchar(255) NOT NULL,
            categoria varchar(100) NOT NULL,
            saga varchar(150) NULL,
            volumen varchar(50) NULL,
            isbn varchar(30) NULL,
            editorial varchar(150) NULL,
            anio_publicacion int(11) NULL,
            paginas int(11) NULL,
            estado_catalogo varchar(50) DEFAULT 'completo',
            sinopsis text NULL,
            generos longtext NULL,
            tematicas longtext NULL,
            imagen_url varchar(500) NULL,
            rating_global longtext NULL,
            origen_propuesta_id bigint(20) unsigned NULL,
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            updated_at datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY  (id),
            UNIQUE KEY uk_codigo (codigo),
            KEY ix_isbn (isbn),
            KEY ix_titulo (titulo(191)),
            KEY ix_autor (autor(191)),
            KEY ix_categoria (categoria(50))
        ) {$charset_collate};";
        dbDelta($sql_obras);

        // 3. Tabla de Ejemplares Físicos
        $table_ejemplares = $wpdb->prefix . 'vej_ejemplares';
        $sql_ejemplares = "CREATE TABLE {$table_ejemplares} (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            codigo varchar(20) NOT NULL,
            obra_id bigint(20) unsigned NOT NULL,
            obra_codigo varchar(20) NOT NULL,
            titulo_cache varchar(255) NOT NULL,
            isbn varchar(30) NULL,
            estado varchar(50) DEFAULT 'Disponible',
            ubicacion varchar(100) DEFAULT 'Estantería General',
            socio_actual varchar(100) NULL,
            estado_conservacion varchar(50) NULL,
            notas_conservacion text NULL,
            fecha_alta date NOT NULL,
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY  (id),
            UNIQUE KEY uk_codigo (codigo),
            KEY ix_obra_id (obra_id),
            KEY ix_estado (estado)
        ) {$charset_collate};";
        dbDelta($sql_ejemplares);

        // 4. Tabla de Propuestas Comunitarias
        $table_propuestas = $wpdb->prefix . 'vej_propuestas';
        $sql_propuestas = "CREATE TABLE {$table_propuestas} (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            codigo varchar(20) NOT NULL,
            titulo varchar(255) NOT NULL,
            autor varchar(255) NOT NULL,
            categoria varchar(100) NOT NULL,
            saga varchar(150) NULL,
            volumen varchar(50) NULL,
            tipo_documento varchar(50) DEFAULT 'Libro',
            estado varchar(50) DEFAULT 'pendiente',
            prioridad varchar(50) DEFAULT 'sin_valorar',
            motivo text NULL,
            isbn_referencia varchar(30) NULL,
            editorial varchar(150) NULL,
            anio_publicacion int(11) NULL,
            paginas int(11) NULL,
            sinopsis text NULL,
            generos longtext NULL,
            tematicas longtext NULL,
            imagen_url varchar(500) NULL,
            rating_global longtext NULL,
            propositor_user_id bigint(20) unsigned NULL,
            propositor_alias varchar(100) NOT NULL,
            obra_catalogada_id bigint(20) unsigned NULL,
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            updated_at datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY  (id),
            UNIQUE KEY uk_codigo (codigo),
            KEY ix_estado (estado),
            KEY ix_prioridad (prioridad),
            KEY ix_titulo (titulo(191))
        ) {$charset_collate};";
        dbDelta($sql_propuestas);

        // 5. Tabla de Préstamos
        $table_prestamos = $wpdb->prefix . 'vej_prestamos';
        $sql_prestamos = "CREATE TABLE {$table_prestamos} (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            codigo varchar(20) NOT NULL,
            ejemplar_id bigint(20) unsigned NOT NULL,
            ejemplar_codigo varchar(20) NOT NULL,
            usuario_id bigint(20) unsigned NOT NULL,
            socio_alias varchar(100) NOT NULL,
            fecha_prestamo date NOT NULL,
            fecha_devolucion_prevista date NOT NULL,
            fecha_devolucion_real date NULL,
            estado varchar(50) DEFAULT 'activo',
            estado_entrega_socio varchar(50) NULL,
            estado_recepcion_moderador varchar(50) NULL,
            alerta_estado text NULL,
            observaciones text NULL,
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY  (id),
            UNIQUE KEY uk_codigo (codigo),
            KEY ix_ejemplar_id (ejemplar_id),
            KEY ix_usuario_id (usuario_id),
            KEY ix_estado (estado)
        ) {$charset_collate};";
        dbDelta($sql_prestamos);

        // 6. Tabla de Reseñas de Socios
        $table_resenas = $wpdb->prefix . 'vej_resenas';
        $sql_resenas = "CREATE TABLE {$table_resenas} (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            codigo varchar(20) NOT NULL,
            tipo_objeto varchar(50) DEFAULT 'libro',
            objeto_codigo varchar(50) NOT NULL,
            titulo varchar(255) NOT NULL,
            obra_id bigint(20) unsigned NULL,
            obra_codigo varchar(20) NULL,
            propuesta_codigo varchar(20) NULL,
            usuario_id bigint(20) unsigned NOT NULL,
            socio_alias varchar(100) NOT NULL,
            puntuacion tinyint(3) unsigned NOT NULL,
            recomendacion varchar(50) DEFAULT 'recomendado',
            comentario text NULL,
            fecha date NOT NULL,
            estado_moderacion varchar(50) DEFAULT 'aprobada',
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY  (id),
            UNIQUE KEY uk_codigo (codigo),
            KEY ix_objeto_codigo (objeto_codigo),
            KEY ix_obra_codigo (obra_codigo),
            KEY ix_propuesta_codigo (propuesta_codigo),
            KEY ix_usuario_id (usuario_id)
        ) {$charset_collate};";
        dbDelta($sql_resenas);

        // 7. Tabla de Histórico de Bajas y Retiradas
        $table_bajas = $wpdb->prefix . 'vej_bajas';
        $sql_bajas = "CREATE TABLE {$table_bajas} (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            codigo varchar(50) NOT NULL,
            tipo_objeto varchar(50) NOT NULL,
            titulo varchar(255) NOT NULL,
            tipo_baja varchar(100) NOT NULL,
            motivo text NOT NULL,
            solicitante varchar(100) NOT NULL,
            fecha datetime DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY  (id),
            KEY ix_codigo (codigo),
            KEY ix_tipo_objeto (tipo_objeto)
        ) {$charset_collate};";
        dbDelta($sql_bajas);

        // 8. Tabla de Próximas Iniciativas y Roadmap
        $table_iniciativas = $wpdb->prefix . 'vej_iniciativas';
        $sql_iniciativas = "CREATE TABLE {$table_iniciativas} (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            codigo varchar(20) NOT NULL,
            titulo varchar(255) NOT NULL,
            categoria varchar(100) NOT NULL,
            estado varchar(50) DEFAULT 'estudio',
            descripcion text NOT NULL,
            objetivos longtext NULL,
            responsable varchar(150) NULL,
            color_borde varchar(20) DEFAULT '#10b981',
            orden int(11) DEFAULT 0,
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            updated_at datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY  (id),
            UNIQUE KEY uk_codigo (codigo)
        ) {$charset_collate};";
        dbDelta($sql_iniciativas);

        self::seed_initial_data();
        self::register_roles_and_capabilities();
        if (version_compare((string)get_option('vej_biblio_db_version', '0'), '1.2.0', '<')) {
            if (!self::migrate_copy_isbns()) return;
        }
        update_option('vej_biblio_db_version', VEJ_BIBLIO_DB_VERSION);
    }

    // Solo la primera copia registrada hereda el ISBN histórico. Las demás pueden ser otras ediciones.
    private static function migrate_copy_isbns() {
        global $wpdb;
        $copies = $wpdb->prefix . 'vej_ejemplares';
        $books = $wpdb->prefix . 'vej_obras';
        $rows = $wpdb->get_results("SELECT e.id, o.isbn FROM {$copies} e
            JOIN (SELECT obra_id, MIN(id) AS primero FROM {$copies} GROUP BY obra_id) f ON e.id = f.primero
            JOIN {$books} o ON e.obra_id = o.id
            WHERE e.isbn IS NULL AND o.isbn IS NOT NULL AND o.isbn <> ''", ARRAY_A);
        if ($wpdb->last_error || !is_array($rows)) return false;
        foreach ($rows as $row) {
            $isbn = VEJ_Enricher::isbn($row['isbn']);
            if ($isbn !== '' && $wpdb->update($copies, array('isbn'=>$isbn), array('id'=>$row['id'], 'isbn'=>null)) === false) {
                return false;
            }
        }
        return true;
    }

    public static function maybe_upgrade() {
        if (get_option('vej_biblio_db_version') !== VEJ_BIBLIO_DB_VERSION) {
            self::activate();
        }
    }

    private static function register_roles_and_capabilities() {
        // Asignar capacidad 'vej_manage_biblio' al rol de Administrador
        $admin_role = get_role('administrator');
        if ($admin_role && !$admin_role->has_cap('vej_manage_biblio')) {
            $admin_role->add_cap('vej_manage_biblio');
        }

        // Crear rol específico de Moderador VeJ con la capacidad 'vej_manage_biblio' (sin manage_options)
        if (!get_role('moderador_vej')) {
            add_role('moderador_vej', 'Moderador VeJ', array(
                'read'              => true,
                'edit_posts'        => true,
                'vej_manage_biblio' => true,
            ));
        } else {
            $mod_role = get_role('moderador_vej');
            if ($mod_role && !$mod_role->has_cap('vej_manage_biblio')) {
                $mod_role->add_cap('vej_manage_biblio');
            }
        }
    }

    private static function seed_initial_data() {
        global $wpdb;

        $table_ubicaciones = $wpdb->prefix . 'vej_ubicaciones';
        $count_ubi = (int) $wpdb->get_var("SELECT COUNT(*) FROM {$table_ubicaciones}");
        if ($count_ubi === 0) {
            $default_ubicaciones = array(
                'Estantería General',
                'Estantería Fantasía',
                'Estantería CiFi',
                'Estantería Préstamos',
                'Depósito / Sede',
            );
            foreach ($default_ubicaciones as $ubi) {
                $wpdb->insert($table_ubicaciones, array('nombre' => $ubi));
            }
        }

        $table_iniciativas = $wpdb->prefix . 'vej_iniciativas';
        $count_ini = (int) $wpdb->get_var("SELECT COUNT(*) FROM {$table_iniciativas}");
        if ($count_ini === 0) {
            $default_iniciativas = array(
                array(
                    'codigo'      => 'INI-0001',
                    'titulo'      => '🎲 Ludoteca en Biblioteca',
                    'categoria'   => 'Lúdica y Juegos',
                    'estado'      => 'planificacion',
                    'descripcion' => 'Integrar la colección de juegos de mesa, manuales de rol y material lúdico bajo el mismo catálogo de la biblioteca.',
                    'objetivos'   => wp_json_encode(array(
                        'Filtros por número de jugadores, duración, edad y complejidad (BGG)',
                        'Doble modalidad: juego libre en la sede y préstamo a domicilio para socios',
                        'Control de inventario de piezas y estado físico tras cada devolución'
                    ), JSON_UNESCAPED_UNICODE),
                    'responsable' => 'Comisión de Juegos de Mesa',
                    'color_borde' => '#10b981',
                    'orden'       => 1
                ),
                array(
                    'codigo'      => 'INI-0002',
                    'titulo'      => '📖 Club de Lectura VeJ',
                    'categoria'   => 'Comunidad y Debate',
                    'estado'      => 'planificacion',
                    'descripcion' => 'Fomentar la lectura compartida mediante ciclos temáticos y tertulias bimensuales entre los socios.',
                    'objetivos'   => wp_json_encode(array(
                        'Votación comunitaria de la siguiente lectura entre las propuestas aceptadas',
                        'Fichas de debate y guía de lectura con contexto literario del autor',
                        'Espacio de discusión en Discord/WordPress sin spoilers previo al encuentro'
                    ), JSON_UNESCAPED_UNICODE),
                    'responsable' => 'Comisión Cultural',
                    'color_borde' => '#3b82f6',
                    'orden'       => 2
                ),
                array(
                    'codigo'      => 'INI-0003',
                    'titulo'      => '🎬 Cineclub & Videoclub Físico',
                    'categoria'   => 'Audiovisual y Género',
                    'estado'      => 'estudio',
                    'descripcion' => 'Recuperar la experiencia comunitaria del cine de género fantástico, ciencia ficción, culto y animación.',
                    'objetivos'   => wp_json_encode(array(
                        'Ciclos de proyecciones vinculados a sagas y novelas de la biblioteca (ej. Ciclo Dune, Cyberpunk)',
                        'Fondo de Videoclub físico en Blu-ray y DVD para préstamo exclusivo de socios',
                        'Cinefórum presencial con charla coloquio tras cada sesión'
                    ), JSON_UNESCAPED_UNICODE),
                    'responsable' => 'Comisión Audiovisual',
                    'color_borde' => '#8b5cf6',
                    'orden'       => 3
                )
            );

            foreach ($default_iniciativas as $ini) {
                $wpdb->insert($table_iniciativas, $ini);
            }
        }
    }
}