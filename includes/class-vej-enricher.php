<?php
if (!defined('ABSPATH')) {
    exit;
}

class VEJ_Enricher {

    private static function consultar_open_library($isbn, $timeout = 10) {
        $clean_isbn = preg_replace('/[^\dXx]/', '', (string)$isbn);
        if (empty($clean_isbn)) {
            return null;
        }

        $url = add_query_arg(array('bibkeys' => 'ISBN:' . $clean_isbn, 'jscmd' => 'data', 'format' => 'json'), 'https://openlibrary.org/api/books');
        $response = wp_safe_remote_get($url, array('timeout' => $timeout));

        if (is_wp_error($response) || wp_remote_retrieve_response_code($response) !== 200) {
            return null;
        }

        $data = json_decode(wp_remote_retrieve_body($response), true);
        $key = 'ISBN:' . $clean_isbn;

        if (empty($data[$key]) || !is_array($data[$key])) {
            return null;
        }

        $info = $data[$key];
        $cover_url = '';
        if (!empty($info['cover']['large'])) {
            $cover_url = $info['cover']['large'];
        } elseif (!empty($info['cover']['medium'])) {
            $cover_url = $info['cover']['medium'];
        }

        $autores = array();
        if (!empty($info['authors']) && is_array($info['authors'])) {
            foreach ($info['authors'] as $a) {
                if (!empty($a['name'])) {
                    $autores[] = sanitize_text_field($a['name']);
                }
            }
        }

        $anio = null;
        if (!empty($info['publish_date']) && preg_match('/\b(19\d\d|20\d\d)\b/', (string) $info['publish_date'], $m)) {
            $anio = (int)$m[1];
        }

        return array(
            'isbn'      => $clean_isbn,
            'titulo'    => !empty($info['title']) ? sanitize_text_field($info['title']) : '',
            'autor'     => implode(', ', $autores),
            'editorial' => !empty($info['publishers'][0]['name']) ? sanitize_text_field($info['publishers'][0]['name']) : '',
            'paginas'   => !empty($info['number_of_pages']) ? (int)$info['number_of_pages'] : null,
            'anio'      => $anio,
            'portada'   => esc_url_raw((string) $cover_url, array('http', 'https')),
        );
    }

    public static function buscar_datos_por_isbn($isbn) {
        $datos = self::consultar_open_library($isbn, 10);
        if (!$datos) {
            return null;
        }
        $datos['sinopsis'] = '';
        $datos['rating_global'] = self::obtener_rating_open_library($datos['isbn'], $datos['titulo']);
        return $datos;
    }

    public static function obtener_rating_open_library($isbn, $titulo = '') {
        $clean_isbn = preg_replace('/[^\dXx]/', '', (string)$isbn);
        $q = !empty($clean_isbn) ? $clean_isbn : trim((string) $titulo);
        if (empty($q)) {
            return null;
        }

        $search_url = add_query_arg(array('q' => rawurlencode($q), 'limit' => 1), 'https://openlibrary.org/search.json');
        $resp = wp_safe_remote_get($search_url, array('timeout' => 8));
        if (is_wp_error($resp) || wp_remote_retrieve_response_code($resp) !== 200) {
            return null;
        }

        $body = wp_remote_retrieve_body($resp);
        $data = json_decode($body, true);
        if (empty($data['docs'][0]['key'])) {
            return null;
        }

        $work_key = (string) $data['docs'][0]['key'];
        if (!preg_match('#^/works/OL\d+W$#', $work_key)) {
            return null;
        }
        $ratings_url = 'https://openlibrary.org' . $work_key . '/ratings.json';
        $r_resp = wp_safe_remote_get($ratings_url, array('timeout' => 8));
        if (is_wp_error($r_resp) || wp_remote_retrieve_response_code($r_resp) !== 200) {
            return null;
        }

        $r_body = wp_remote_retrieve_body($r_resp);
        $r_data = json_decode($r_body, true);
        if (!empty($r_data['summary']['average']) && !empty($r_data['summary']['count'])) {
            return array(
                'puntuacion' => round((float)$r_data['summary']['average'], 1),
                'votos'      => (int)$r_data['summary']['count'],
                'fuente'     => 'Open Library'
            );
        }

        return null;
    }

    public static function handle_enrich_book_event($tipo, $codigo, $isbn, $titulo) {
        if ($tipo !== 'obra' && $tipo !== 'propuesta') {
            return;
        }
        $datos = self::consultar_open_library($isbn, 15);
        if (!$datos) {
            return;
        }

        $rating = self::obtener_rating_open_library($datos['isbn'], $titulo);

        $update_data = array();
        if ($datos['portada']) $update_data['imagen_url'] = $datos['portada'];
        if ($datos['paginas']) $update_data['paginas'] = $datos['paginas'];
        if ($datos['editorial']) $update_data['editorial'] = $datos['editorial'];
        if ($datos['anio']) $update_data['anio_publicacion'] = $datos['anio'];
        if ($rating) $update_data['rating_global'] = wp_json_encode($rating);

        if (!empty($update_data)) {
            global $wpdb;
            $table = $wpdb->prefix . ($tipo === 'obra' ? 'vej_obras' : 'vej_propuestas');
            $wpdb->update($table, $update_data, array('codigo' => $codigo));
        }
    }
}