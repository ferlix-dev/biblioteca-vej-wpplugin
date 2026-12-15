<?php
if (!defined('ABSPATH')) {
    exit;
}

class VEJ_Importer {

    public static function import_rows($destino, $filas) {
        global $wpdb;

        $t_obras = $wpdb->prefix . 'vej_obras';
        $t_ejemplares = $wpdb->prefix . 'vej_ejemplares';
        $t_propuestas = $wpdb->prefix . 'vej_propuestas';

        $total_recibidas = count($filas);
        $procesadas = 0;
        $errores = array();

        $current_user = wp_get_current_user();
        $alias = $current_user->display_name ?: $current_user->user_login;
        $user_id = $current_user->ID;

        // Índices en memoria para detectar duplicados sin consultar la base de datos en cada fila
        $obras_por_titulo = array();
        $obras_por_isbn = array();
        foreach ($wpdb->get_results("SELECT id, codigo, titulo, isbn FROM {$t_obras} WHERE estado_catalogo != 'baja' ORDER BY id ASC", ARRAY_A) ?: array() as $ob) {
            $ref = array('id' => $ob['id'], 'codigo' => $ob['codigo']);
            $clave_t = VEJ_Rest_Api::normalize_text($ob['titulo']);
            if (!isset($obras_por_titulo[$clave_t])) {
                $obras_por_titulo[$clave_t] = $ref;
            }
            $clave_i = preg_replace('/[^\dXx]/', '', (string) $ob['isbn']);
            if ($clave_i !== '' && !isset($obras_por_isbn[$clave_i])) {
                $obras_por_isbn[$clave_i] = $ref;
            }
        }
        $props_por_titulo = array();
        if ($destino !== 'catalogo') {
            foreach ($wpdb->get_col("SELECT titulo FROM {$t_propuestas} WHERE estado != 'baja' AND estado != 'rechazada'") ?: array() as $tit) {
                $props_por_titulo[VEJ_Rest_Api::normalize_text($tit)] = true;
            }
        }

        foreach ($filas as $idx => $r) {
            $num_fila = $idx + 1;
            if (!is_array($r)) {
                $errores[] = "Fila {$num_fila}: formato de fila no válido.";
                continue;
            }

            $titulo = sanitize_text_field($r['titulo'] ?? $r['título'] ?? '');
            $autor = sanitize_text_field($r['autor'] ?? '');
            $categoria_raw = sanitize_text_field($r['categoria'] ?? $r['categoría'] ?? 'Ficción');
            $categoria = class_exists('VEJ_Rest_Api') ? VEJ_Rest_Api::normalizar_categoria($categoria_raw) : $categoria_raw;
            $saga = sanitize_text_field($r['saga'] ?? '');
            $volumen = sanitize_text_field($r['volumen'] ?? '');
            $isbn = sanitize_text_field($r['isbn'] ?? '');
            $editorial = sanitize_text_field($r['editorial'] ?? '');
            $ubicacion = sanitize_text_field($r['ubicacion'] ?? $r['ubicación'] ?? 'Estantería General');
            $sinopsis = sanitize_textarea_field($r['sinopsis'] ?? '');
            $motivo = sanitize_textarea_field($r['motivo'] ?? '');

            // 1. Título obligatorio para todos
            if (empty($titulo)) {
                $errores[] = "Fila {$num_fila}: Título obligatorio omitido.";
                continue;
            }

            // Normalizar ISBN
            $isbn_limpio = preg_replace('/[^\dXx]/', '', (string)$isbn);

            if ($destino === 'catalogo') {
                // Para catálogo, el autor es obligatorio
                if (empty($autor)) {
                    $errores[] = "Fila {$num_fila} ('{$titulo}'): Autor obligatorio omitido para carga en Catálogo.";
                    continue;
                }

                // Parsear ejemplares con fallback seguro a 1
                $ejemplares_num = 1;
                if (!empty($r['ejemplares'])) {
                    $val_ej = filter_var($r['ejemplares'], FILTER_VALIDATE_INT);
                    if ($val_ej !== false && $val_ej > 0) {
                        $ejemplares_num = min($val_ej, 50);
                    }
                }

                // Comprobar si la obra ya existe (por ISBN o por Título normalizado)
                $norm_t = VEJ_Rest_Api::normalize_text($titulo);
                $obra_existente = null;
                if (!empty($isbn_limpio) && isset($obras_por_isbn[$isbn_limpio])) {
                    $obra_existente = $obras_por_isbn[$isbn_limpio];
                } elseif (isset($obras_por_titulo[$norm_t])) {
                    $obra_existente = $obras_por_titulo[$norm_t];
                }

                $obra_id = null;
                $obra_code = '';

                if ($obra_existente) {
                    $obra_id = $obra_existente['id'];
                    $obra_code = $obra_existente['codigo'];
                } else {
                    $nueva_obra = VEJ_Rest_Api::insertar_con_codigo($t_obras, 'BIB', array(
                        'titulo'          => $titulo,
                        'autor'           => $autor,
                        'categoria'       => $categoria,
                        'saga'            => $saga,
                        'volumen'         => $volumen,
                        'isbn'            => $isbn_limpio,
                        'editorial'       => $editorial,
                        'sinopsis'        => $sinopsis,
                        'estado_catalogo' => 'completo'
                    ));
                    if ($nueva_obra === false) {
                        $errores[] = "Fila {$num_fila} ('{$titulo}'): Error de base de datos al crear la obra.";
                        continue;
                    }
                    $obra_id = $nueva_obra['id'];
                    $obra_code = $nueva_obra['codigo'];

                    $ref = array('id' => $obra_id, 'codigo' => $obra_code);
                    $obras_por_titulo[$norm_t] = $ref;
                    if (!empty($isbn_limpio)) {
                        $obras_por_isbn[$isbn_limpio] = $ref;
                    }

                    // Enriquecimiento asíncrono si tiene ISBN
                    if (!empty($isbn_limpio)) {
                        wp_schedule_single_event(time() + 1, 'vej_enrich_book_event', array('obra', $obra_code, $isbn_limpio, $titulo));
                    }
                }

                // Dar de alta las copias físicas en vej_ejemplares
                $ej_creados = 0;
                for ($i = 0; $i < $ejemplares_num; $i++) {
                    $nuevo_ej = VEJ_Rest_Api::insertar_con_codigo($t_ejemplares, 'EJ', array(
                        'obra_id'       => $obra_id,
                        'obra_codigo'   => $obra_code,
                        'titulo_cache'  => $titulo,
                        'estado'        => 'Disponible',
                        'ubicacion'     => $ubicacion,
                        'fecha_alta'    => current_time('Y-m-d')
                    ));
                    if ($nuevo_ej !== false) {
                        $ej_creados++;
                    }
                }
                if ($ej_creados < $ejemplares_num) {
                    $errores[] = "Fila {$num_fila} ('{$titulo}'): Solo se crearon {$ej_creados} de {$ejemplares_num} ejemplares por un error de base de datos.";
                    continue;
                }

                $procesadas++;

            } else {
                // Destino: Propuestas Comunitarias
                $norm_t = VEJ_Rest_Api::normalize_text($titulo);

                // Comprobar si ya existe en catálogo
                if (isset($obras_por_titulo[$norm_t])) {
                    $errores[] = "Fila {$num_fila} ('{$titulo}'): Omitida porque la obra ya existe en el Catálogo.";
                    continue;
                }

                // Comprobar si ya existe en propuestas
                if (isset($props_por_titulo[$norm_t])) {
                    $errores[] = "Fila {$num_fila} ('{$titulo}'): Omitida por duplicado en la lista de propuestas activas.";
                    continue;
                }

                $nueva_prop = VEJ_Rest_Api::insertar_con_codigo($t_propuestas, 'PROP', array(
                    'titulo'             => $titulo,
                    'autor'              => $autor,
                    'categoria'          => $categoria,
                    'saga'               => $saga,
                    'volumen'            => $volumen,
                    'isbn_referencia'    => $isbn_limpio,
                    'editorial'          => $editorial,
                    'motivo'             => $motivo,
                    'propositor_user_id' => $user_id,
                    'propositor_alias'   => $alias,
                    'estado'             => 'pendiente',
                    'prioridad'          => 'sin_valorar'
                ));
                if ($nueva_prop === false) {
                    $errores[] = "Fila {$num_fila} ('{$titulo}'): Error de base de datos al crear la propuesta.";
                    continue;
                }
                $prop_code = $nueva_prop['codigo'];
                $props_por_titulo[$norm_t] = true;

                if (!empty($isbn_limpio)) {
                    wp_schedule_single_event(time() + 1, 'vej_enrich_book_event', array('propuesta', $prop_code, $isbn_limpio, $titulo));
                }

                $procesadas++;
            }
        }

        return array(
            'success'    => true,
            'total'      => $total_recibidas,
            'procesadas' => $procesadas,
            'errores'    => $errores,
            'mensaje'    => "Carga masiva finalizada: {$procesadas} procesadas con éxito de {$total_recibidas}."
        );
    }
}