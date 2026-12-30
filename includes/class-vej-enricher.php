<?php
if (!defined('ABSPATH')) exit;

class VEJ_Enricher {
    public static function isbn($value) {
        $s = strtoupper(preg_replace('/[\s\-‐‑–]+/u', '', (string)$value));
        $s = preg_replace('/^ISBN(?:10|13)?:?((?:97[89]\d{10}|\d{9}[\dX]))$/', '$1', $s);
        if (!preg_match('/^(97[89]\d{10}|\d{9}[\dX])$/D', $s)) return '';
        $sum = 0;
        $len = strlen($s);
        for ($i=0; $i<$len; $i++) {
            $digit = $s[$i] === 'X' ? 10 : (int)$s[$i];
            $sum += $digit * ($len === 10 ? 10-$i : ($i%2 ? 3 : 1));
        }
        return $sum % ($len === 10 ? 11 : 10) === 0 ? $s : '';
    }

    private static function remote($path, $query = array(), $fresh=false) {
        $url = 'https://openlibrary.org'.$path;
        if ($query) $url .= '?'.http_build_query($query, '', '&', PHP_QUERY_RFC3986);
        $key = 'vej_ol_'.md5($url);
        $cached = $fresh ? false : get_transient($key);
        if (is_array($cached)) return $cached;
        $error = new WP_Error('provider_unavailable', 'Open Library no ha respondido correctamente. Reintenta más tarde.', array('status'=>503));
        if (get_transient('vej_ol_pause')) return $error;
        static $last = 0;
        $wait = 1.05 - (microtime(true)-$last);
        if ($wait > 0) usleep((int)($wait*1000000));
        $last = microtime(true);
        $resp = wp_safe_remote_get($url, array('timeout'=>4, 'limit_response_size'=>524288,
            'user-agent'=>'BibliotecaVeJ/'.VEJ_BIBLIO_VERSION.' (+'.home_url('/').')',
            'headers'=>array('Accept'=>'application/json')));
        if (is_wp_error($resp)) return $error;
        $status = (int)wp_remote_retrieve_response_code($resp);
        if ($status === 429) set_transient('vej_ol_pause', 1, 120);
        if ($status === 404) return array();
        if ($status !== 200) return $error;
        $json = json_decode(wp_remote_retrieve_body($resp), true);
        if (!is_array($json)) return $error;
        set_transient($key, $json, $json ? 86400 : 600);
        return $json;
    }

    private static function description($record) {
        $text = $record['description'] ?? '';
        if (is_array($text)) $text = $text['value'] ?? '';
        return is_string($text) ? trim(sanitize_textarea_field($text)) : '';
    }

    private static function synopsis($info, $doc, $fresh) {
        $text = self::description($info);
        if ($text !== '') return $text;

        // Solo usar identificadores de Open Library de una coincidencia inequívoca.
        $work = $doc['key'] ?? '';
        $edition = $info['key'] ?? '';
        $found_work = is_string($work) && preg_match('~^/works/OL[0-9]+W$~D', $work);
        if ($found_work) {
            $record = self::remote($work.'.json', array(), $fresh);
            if (is_wp_error($record)) return $record;
            $text = self::description($record);
            if ($text !== '') return $text;
        }
        if (!is_string($edition) || !preg_match('~^/books/OL[0-9]+M$~D', $edition)) return '';
        $record = self::remote($edition.'.json', array(), $fresh);
        if (is_wp_error($record)) return $record;
        $text = self::description($record);
        if ($text !== '' || $found_work || count((array)($record['works'] ?? array())) !== 1) return $text;
        $work = $record['works'][0]['key'] ?? '';
        if (!is_string($work) || !preg_match('~^/works/OL[0-9]+W$~D', $work)) return '';
        $record = self::remote($work.'.json', array(), $fresh);
        return is_wp_error($record) ? $record : self::description($record);
    }

    // La clave solo se usa en servidor. La constante de wp-config.php tiene prioridad.
    public static function consultar_google_books($isbn, $timeout = 10) {
        $code = self::isbn($isbn);
        if (!$code) return new WP_Error('invalid_isbn','ISBN no válido.',array('status'=>400));
        $key = trim((string)(defined('VEJ_GOOGLE_BOOKS_API_KEY') ? VEJ_GOOGLE_BOOKS_API_KEY : get_option('vej_google_books_api_key', '')));
        $pause = 'vej_gb_pause_' . md5($key);
        $error = new WP_Error('provider_unavailable','Google Books no está disponible.',array('status'=>503));
        if (get_transient($pause)) return $error;
        $url = 'https://www.googleapis.com/books/v1/volumes?q=isbn:' . $code;
        if ($key !== '') $url .= '&key=' . rawurlencode($key);
        $response = wp_safe_remote_get($url, array(
            'timeout'=>max(1, (int)$timeout), 'redirection'=>0, 'limit_response_size'=>1048576,
            'headers'=>array('Accept'=>'application/json')
        ));
        if (is_wp_error($response)) return $error;
        $status = (int)wp_remote_retrieve_response_code($response);
        if ($status === 429) set_transient($pause, 1, 120);
        if ($status !== 200) return $error;
        $body = json_decode(wp_remote_retrieve_body($response), true);
        if (!is_array($body) || isset($body['error'])) return $error;
        $v = $body['items'][0]['volumeInfo'] ?? null;
        if (!is_array($v)) return array();

        $title = sanitize_text_field($v['title'] ?? '');
        $subtitle = sanitize_text_field($v['subtitle'] ?? '');
        if ($subtitle !== '' && $subtitle !== $title) $title = $title === '' ? $subtitle : $title . ': ' . $subtitle;
        $authors = array_filter(array_map('sanitize_text_field', (array)($v['authors'] ?? array())));
        $year = preg_match('/\b(19\d\d|20\d\d)\b/', sanitize_text_field($v['publishedDate'] ?? ''), $m) ? (int)$m[1] : null;
        $pages = (int)($v['pageCount'] ?? 0);
        $desc = is_string($v['description'] ?? null) ? $v['description'] : '';
        $desc = preg_replace('~<br\s*/?>|</p>~i', "\n", $desc);
        $cover = '';
        foreach (array('extraLarge','large','medium','small','thumbnail') as $size) {
            $link = $v['imageLinks'][$size] ?? '';
            if (!is_string($link) || !preg_match('~^https?://~i', $link)) continue;
            $link = preg_replace('~^http://~i', 'https://', $link);
            $cover = esc_url_raw(remove_query_arg('edge', $link), array('https'));
            if ($cover !== '') break;
        }
        $result = array(
            'titulo'=>$title, 'autor'=>implode(', ', $authors),
            'editorial'=>sanitize_text_field($v['publisher'] ?? ''),
            'anio'=>$year, 'paginas'=>$pages > 0 ? $pages : null,
            'sinopsis'=>trim(sanitize_textarea_field(wp_strip_all_tags($desc))),
            'portada'=>$cover, 'categoria'=>sanitize_text_field($v['categories'][0] ?? '')
        );
        return array_filter($result) ? array('isbn'=>$code) + $result : array();
    }

    private static function obtener_rating_open_library($doc) {
        $votes = (int)($doc['ratings_count'] ?? 0);
        $score = (float)($doc['ratings_average'] ?? 0);
        if ($votes <= 0 || $score <= 0 || $score > 5) return null;
        return array('puntuacion'=>round($score,1), 'votos'=>$votes, 'fuente'=>'Open Library');
    }

    private static function lookup($isbn, $title='', $author='', $fresh=false, $need_synopsis=true) {
        $code = self::isbn($isbn);
        if (!$code && trim((string)$isbn) !== '') {
            return new WP_Error('invalid_isbn','Revisa el ISBN y su dígito de control.',array('status'=>400));
        }
        $google = $code ? self::consultar_google_books($code) : array();
        $google_failed = is_wp_error($google);
        if ($google_failed) $google = array();

        // La búsqueda de Open Library siempre aporta la posibilidad de valorar la obra.
        // Evitar consultas a la edición o a la descripción cuando Google ya las cubre.
        $need_details = empty($google['portada']) || empty($google['editorial']) || empty($google['anio'])
            || empty($google['paginas']) || empty($google['titulo']) || empty($google['autor']);
        $need_text = $need_synopsis && empty($google['sinopsis']);
        $open = self::lookup_open_library($code, $title, $author, $fresh, $need_text, $need_details || $need_text);
        if (is_wp_error($open)) {
            if (!$google) {
                if ($google_failed && $open->get_error_code()==='not_found') {
                    return new WP_Error('provider_unavailable','No se ha podido completar la búsqueda. Inténtalo más tarde.',array('status'=>503));
                }
                return $open;
            }
            $google['rating_global'] = null;
            if ($open->get_error_code()==='provider_unavailable') $google['partial_error'] = $open;
            return $google;
        }
        $open['categoria'] = '';
        foreach ($google as $field=>$value) {
            if ($value !== '' && $value !== null) $open[$field] = $value;
        }
        return $open;
    }

    private static function lookup_open_library($code, $title, $author, $fresh, $need_synopsis, $need_details) {
        $info = array();
        $partial = null;
        if ($code) {
            if ($need_details) {
                $key = 'ISBN:'.$code;
                $books = self::remote('/api/books', array('bibkeys'=>$key,'jscmd'=>'data','format'=>'json'), $fresh);
                if (is_wp_error($books)) $partial = $books;
                elseif (is_array($books[$key] ?? null)) $info = $books[$key];
            }
            $query = array('isbn'=>$code);
        } else {
            if (!trim((string)$title) || !trim((string)$author)) {
                return new WP_Error('missing_metadata','Se necesita un ISBN o el título y el autor.',array('status'=>400));
            }
            $query = array('title'=>$title, 'author'=>$author);
        }
        $query['fields'] = 'key,title,author_name,cover_i,ratings_average,ratings_count';
        $query['limit'] = 5;
        $search = self::remote('/search.json', $query, $fresh);
        $doc = array();
        if (is_wp_error($search)) {
            if (!$info) return $search;
            $partial = $search;
        } else {
            $matches = array();
            foreach (($search['docs'] ?? array()) as $candidate) {
                if (empty($candidate['title'])) continue;
                if (!$code) {
                    $names = array_map(array('VEJ_Rest_Api','normalize_text'),(array)($candidate['author_name'] ?? array()));
                    if (VEJ_Rest_Api::normalize_text($title) !== VEJ_Rest_Api::normalize_text($candidate['title'])
                        || !in_array(VEJ_Rest_Api::normalize_text($author),$names,true)) continue;
                }
                $matches[] = $candidate;
            }
            if (count($matches) === 1) $doc = $matches[0];
        }
        if (!$info && !$doc && $partial) return $partial;
        if (!$info && !$doc) return new WP_Error('not_found','No se encontró una coincidencia inequívoca en Open Library.',array('status'=>404));
        $authors = array_column((array)($info['authors'] ?? array()),'name');
        $cover = $info['cover']['large'] ?? $info['cover']['medium'] ?? '';
        if (!$cover && !empty($doc['cover_i'])) $cover = 'https://covers.openlibrary.org/b/id/'.absint($doc['cover_i']).'-L.jpg';
        $year = preg_match('/\b(1[0-9]{3}|20\d\d)\b/',(string)($info['publish_date'] ?? ''),$m) ? (int)$m[1] : null;
        $rating = self::obtener_rating_open_library($doc);
        $desc = $need_synopsis ? self::synopsis($info, $doc, $fresh) : '';
        $result = array(
            'isbn'=>$code, 'titulo'=>sanitize_text_field($info['title'] ?? $doc['title'] ?? ''),
            'autor'=>sanitize_text_field(implode(', ', $authors ?: (array)($doc['author_name'] ?? array()))),
            'editorial'=>sanitize_text_field($info['publishers'][0]['name'] ?? ''),
            'paginas'=>absint($info['number_of_pages'] ?? 0) ?: null, 'anio'=>$year,
            'portada'=>esc_url_raw($cover,array('https','http')), 'rating_global'=>$rating,
            'sinopsis'=>is_wp_error($desc) ? '' : $desc,
        );
        if ($partial) $result['partial_error'] = $partial;
        if (is_wp_error($desc)) $result['partial_error'] = $desc;
        return $result;
    }

    public static function buscar_datos_por_isbn($isbn) {
        if (!self::isbn($isbn)) return new WP_Error('invalid_isbn','ISBN no válido.',array('status'=>400));
        $result = self::lookup($isbn);
        if (is_array($result)) unset($result['partial_error']);
        return $result;
    }

    public static function schedule($type, $code, $delay=1, $attempt=0) {
        $args = array($type, $code, '', '', $attempt);
        return wp_next_scheduled('vej_enrich_book_event', $args)
            || wp_schedule_single_event(time()+$delay, 'vej_enrich_book_event', $args);
    }

    public static function schedule_edition($codigo, $isbn, $titulo, $replace=null) {
        $args = array('obra', $codigo, $isbn, $titulo);
        if (is_array($replace)) $args = array_merge($args,array(0,$replace));
        if (wp_next_scheduled('vej_enrich_book_event', $args)
            || wp_schedule_single_event(time() + 1, 'vej_enrich_book_event', $args)) {
            return 'Enriquecimiento programado.';
        }
        return 'No se pudo programar el enriquecimiento. Usa Completar ficha.';
    }

    // Los eventos de versiones anteriores pasan cuatro argumentos. Releer siempre la ficha actual.
    public static function handle_enrich_book_event($tipo, $codigo, $isbn='', $titulo='', $attempt=0, $replace=null) {
        $result = self::complete($tipo, $codigo, $isbn, true, $replace);
        if (is_wp_error($result) && $result->get_error_code()==='provider_unavailable' && $attempt<2) {
            $args = array($tipo, $codigo, $isbn, $titulo, $attempt + 1, $replace);
            wp_schedule_single_event(time() + 180 * ($attempt + 1), 'vej_enrich_book_event', $args);
        }
    }

    public static function after_save($type,$code,$replace=null) {
        $result = self::complete($type,$code,'',false,$replace);
        if (!is_wp_error($result)) return $result;
        if ($result->get_error_code()==='provider_unavailable') {
            if ($replace === null) {
                $queued = self::schedule($type,$code,180);
            } else {
                $args = array($type,$code,'','',0,$replace);
                $queued = wp_next_scheduled('vej_enrich_book_event',$args)
                    || wp_schedule_single_event(time()+180,'vej_enrich_book_event',$args);
            }
            if (!$queued) return $result->get_error_message();
            return 'Consulta incompleta. Se ha programado un reintento.';
        }
        return $result->get_error_message();
    }

    public static function complete($type,$code,$expected_isbn='', $cron=false, $replace=null) {
        global $wpdb;
        if (!in_array($type,array('obra','propuesta'),true) || !$code) {
            return new WP_Error('invalid_record','Ficha no válida.',array('status'=>400));
        }
        $book = $type === 'obra';
        $table = $wpdb->prefix.($book ? 'vej_obras' : 'vej_propuestas');
        $row = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$table} WHERE codigo = %s",$code),ARRAY_A);
        if (!$row || ($row['estado_catalogo'] ?? $row['estado'] ?? '')==='baja' || ($row['estado'] ?? '')==='rechazada') {
            return new WP_Error('missing_record','Ficha no disponible.',array('status'=>404));
        }
        $field = $book ? 'isbn' : 'isbn_referencia';
        $refresh = $book && $expected_isbn !== '';
        if ($refresh && (self::isbn($expected_isbn)==='' || self::isbn($expected_isbn)!==self::isbn($row[$field] ?? ''))) {
            return 'La edición ya no coincide con la tarea pendiente.';
        }
        // Una edición de propuesta solicita datos actuales incluso si el ISBN sigue igual.
        $proposal_edit = !$book && is_array($replace);
        if ($proposal_edit && (!empty($row['obra_catalogada_id']) || $row['estado']==='adquirida')) {
            return 'La propuesta ya se ha adquirido.';
        }
        // Las fichas antiguas pueden contener identificadores no válidos.
        $need_synopsis = trim((string)($row['sinopsis'] ?? '')) === '';
        $data = self::lookup(self::isbn($row[$field] ?? ''),$row['titulo'],$row['autor'],$proposal_edit,$need_synopsis);
        if (is_wp_error($data)) return $data;
        $values = array('imagen_url'=>$data['portada'],'editorial'=>$data['editorial'],'paginas'=>$data['paginas'],
            'anio_publicacion'=>$data['anio'],
            'rating_global'=>$data['rating_global'] ? wp_json_encode($data['rating_global']) : null);
        // También en WP-Cron. Nunca sustituir una sinopsis existente o escrita durante la consulta.
        if ($need_synopsis) $values['sinopsis'] = $data['sinopsis'];
        $values['autor'] = $data['autor'];
        $values['titulo'] = $data['titulo'];
        if (!empty($data['categoria'])) $values['categoria'] = VEJ_Rest_Api::normalizar_categoria($data['categoria']);
        $update = array();
        $where = array('id'=>$row['id'],'updated_at'=>$row['updated_at'], $field=>$row[$field] ?? null);
        if ($proposal_edit) {
            $where += array('titulo'=>$row['titulo'], 'autor'=>$row['autor'], 'estado'=>$row['estado']);
        }
        foreach ($values as $column=>$value) {
            // En tareas diferidas no hay procedencia fiable para los campos ya rellenados.
            // La valoración externa es el único campo que se puede renovar en segundo plano.
            $can_refresh = $column === 'rating_global' || (!$cron && $proposal_edit && in_array($column,array('paginas','anio_publicacion','imagen_url','editorial'),true));
            $inherited = $can_refresh && ($refresh || $proposal_edit) && ($replace===null || (array_key_exists($column,$replace) && (string)$replace[$column]===(string)($row[$column] ?? '')));
            if ($value && $value !== ($row[$column] ?? null) && ($inherited || ($column==='sinopsis' && $need_synopsis) || empty($row[$column]) || ($column==='rating_global' && $row[$column]==='[]'))) {
                $update[$column] = $value;
                $where[$column] = $row[$column] ?? null;
            }
        }
        $note = $need_synopsis && !$data['sinopsis'] ? ' Sin sinopsis disponible.' : '';
        if (!$update && empty($data['partial_error'])) return 'No se han encontrado datos adicionales para esta ficha.' . $note;
        if (!$update) return $data['partial_error'];
        $saved = $wpdb->update($table,$update,$where);
        if ($saved===false) return new WP_Error('db_error','No se pudieron guardar los metadatos.',array('status'=>500));
        if (!$saved) return 'La ficha ha cambiado. Recarga para consultar sus datos.';
        if (isset($data['partial_error'])) {
            if ($cron) return $data['partial_error'];
            $queued = self::schedule($type,$code,180);
            return 'Datos parciales guardados.' . ($queued ? ' Se ha programado un reintento.' : ' Vuelve a completar la ficha más tarde.');
        }
        return 'Ficha actualizada con los datos disponibles.' . $note;
    }
}
