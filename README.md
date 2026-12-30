# 📚 Biblioteca VeJ — Plugin de WordPress

Plugin oficial de gestión integral para la **Biblioteca y Recursos Lúdicos** de la Asociación **Valores en Juego** (VeJ). Diseñado como una Single Page Application (SPA) reactiva embebida mediante el shortcode `[biblioteca_vej]`, con backend nativo en WordPress (MySQL + WP REST API).

---

## 📑 Índice de Contenidos
1. [Arquitectura General](#-arquitectura-general)
2. [Modelo de Datos](#-modelo-de-datos)
3. [Roles y Permisos](#-roles-y-permisos)
4. [Flujos Principales del Sistema](#-flujos-principales-del-sistema)
   - [4.1. Ciclo de Vida de Propuestas Comunitarias](#41-ciclo-de-vida-de-propuestas-comunitarias)
   - [4.2. Ciclo de Vida de Préstamos y Devoluciones](#42-ciclo-de-vida-de-préstamos-y-devoluciones)
   - [4.3. Bajas Físicas y Retiradas Justificadas](#43-bajas-físicas-y-retiradas-justificadas)
   - [4.4. Carga Masiva (CSV) y Búsqueda por ISBN](#44-carga-masiva-csv-y-búsqueda-por-isbn)
   - [4.5. Roadmap Comunitario e Iniciativas](#45-roadmap-comunitario-e-iniciativas)
5. [Funcionalidades Básicas](#-funcionalidades-básicas)
6. [Instalación y Despliegue](#-instalación-y-despliegue)
7. [Pruebas a realizar en WordPress](#-pruebas-a-realizar-en-wordpress)
8. [Endpoints de la REST API](#-endpoints-de-la-rest-api)

---

## 🏛️ Arquitectura General

El plugin opera completamente desacoplado de servicios externos para su operativa diaria:
- **Almacenamiento:** 8 tablas relacionales nativas en MySQL con prefijo `{$wpdb->prefix}vej_*`.
- **Backend:** Controladores PHP orientados a objetos (`includes/`) integrados en el ciclo de vida de WordPress mediante Hooks y la WP REST API (`/wp-json/biblioteca-vej/v1/`).
- **Seguridad:** Validación de nonces CSRF (`wp_rest`), autenticación obligatoria y control granular de capacidades (`vej_manage_biblio`).
- **Frontend:** Vista HTML responsiva (`templates/shortcode-biblioteca.php`) enriquecida con JavaScript ES6 modular (`assets/js/biblioteca.js` y `assets/js/vej-forms.js`) y CSS semántico con soporte para Modo Claro y Modo Oscuro (`assets/css/biblioteca.css`).

---

## 🗄️ Modelo de Datos

Al activar el plugin, `VEJ_Activator` ejecuta `dbDelta()` para crear las siguientes 8 tablas relacionales. Si la versión de esquema guardada (`vej_biblio_db_version`) no coincide con la del código, el esquema se actualiza automáticamente al cargar el plugin, sin necesidad de reactivarlo:

```text
                  ┌────────────────────────┐
                  │    vej_ubicaciones     │
                  └───────────┬────────────┘
                              │ 1:N
                              ▼
┌──────────────┐ 1:N ┌─────────────────────┐ 1:N ┌───────────────────┐
│  vej_obras   ├────►│   vej_ejemplares    ├────►│   vej_prestamos   │
└──────┬───────┘     └─────────────────────┘     └───────────────────┘
       │ 1:N
       ├──────────────┐
       ▼              ▼
┌──────────────┐ ┌──────────────┐           ┌────────────────────────┐
│ vej_resenas  │ │  vej_bajas   │           │    vej_iniciativas     │
└──────────────┘ └──────────────┘           └────────────────────────┘
       ▲
       │ 1:N
┌──────┴───────┐
│vej_propuestas│
└──────────────┘
```

### 1. `wp_vej_obras` (Fichas Bibliográficas)
Entidad conceptual de la obra (libro, juego de mesa, etc.).
- `codigo`: Identificador único (`BIB-XXXX`).
- `titulo`, `autor`, `categoria`: Datos bibliográficos principales.
- `saga`, `volumen`: Clasificación de series y tomos.
- `isbn`, `editorial`, `anio_publicacion`, `paginas`: Metadatos editoriales.
- `sinopsis`, `generos` (JSON), `tematicas` (JSON), `imagen_url`: Presentación visual.
- `rating_global` (JSON): Estadísticas agregadas de puntuación comunitaria.
- `origen_propuesta_id`: Vínculo a la propuesta original si nació de la comunidad.

### 2. `wp_vej_ejemplares` (Copias Físicas en Sede)
Representa cada unidad física tangible disponible para préstamo.
- `codigo`: Identificador de la copia física (`EJ-XXXX`).
- `obra_id`, `obra_codigo`, `titulo_cache`: Claves foráneas e indexación rápida.
- `estado`: `Disponible`, `Prestado`, `Pendiente Confirmación`, `En reparación`, `Extraviado`, `Baja`.
- `ubicacion`: Referencia a la estantería o zona física.
- `socio_actual`: Alias del socio que tiene prestado el ejemplar.
- `estado_conservacion`: Estado físico registrado al confirmar la última devolución (`bueno`, `regular`, `deteriorado`).
- `notas_conservacion`, `fecha_alta`: Control de estado material.

### 3. `wp_vej_propuestas` (Propuestas de Adquisición)
Banco de deseos y sugerencias de compra o donación emitidas por los socios.
- `codigo`: Identificador de propuesta (`PROP-XXXX`).
- `titulo`, `autor`, `categoria`, `tipo_documento`, `motivo`: Información de la solicitud.
- `estado`: `pendiente`, `en_revision`, `aceptada`, `aplazada`, `rechazada`, `adquirida`.
- `prioridad`: `alta`, `media`, `baja`, `sin_valorar`.
- `propositor_user_id`, `propositor_alias`: Socio que planteó la idea.
- `obra_catalogada_id`: Enlace a la obra una vez dada de alta en catálogo.

### 4. `wp_vej_prestamos` (Histórico de Circulación)
Registro inmutable de préstamos entre socios y ejemplares.
- `codigo`: Identificador del préstamo (`PRE-XXXX`).
- `ejemplar_id`, `ejemplar_codigo`: Ejemplar involucrado.
- `usuario_id`, `socio_alias`: Socio beneficiario (usuario registrado de WordPress).
- `fecha_prestamo`, `fecha_devolucion_prevista`: Ventana temporal (por defecto 30 días, máximo 90).
- `fecha_devolucion_real`: Momento en que el moderador confirma la recepción física.
- `estado`: `activo`, `pendiente_confirmacion`, `devuelto`.
- `estado_entrega_socio`, `estado_recepcion_moderador`, `alerta_estado`: Estado físico declarado por el socio, comprobado por el moderador y aviso si no coinciden.

### 5. `wp_vej_resenas` (Puntuaciones y Valoraciones)
Opiniones emitidas por los socios tras disfrutar de una lectura o juego.
- `codigo`: Identificador (`REV-XXXX`).
- `objeto_codigo`: Código de la obra (`BIB-XXXX`) o propuesta (`PROP-XXXX`).
- `tipo_objeto`: `libro` o `propuesta`.
- `usuario_id`, `socio_alias`: Autor de la reseña.
- `puntuacion`: Escala numérica de 1 a 5 estrellas.
- `recomendacion`: `imprescindible`, `recomendado`, `entretenido` o `prescindible`.
- `comentario`, `fecha`, `estado_moderacion` (hoy siempre `aprobada`: las reseñas se publican al instante).

### 6. `wp_vej_bajas` (Libro de Retiradas y Expurgo)
Auditoría permanente de elementos desincorporados de la sede.
- `codigo`: Código del elemento retirado (`EJ-XXXX`, `BIB-XXXX`, `PROP-XXXX`).
- `tipo_objeto`: `ejemplar`, `obra`, `propuesta`.
- `titulo`: Nombre del elemento al darse de baja.
- `tipo_baja`: Causa tipificada (`Deterioro / Daño irreparable`, `Pérdida / Extravío`, `Exceso de duplicados / Descarte`, `Desfasado / Reemplazado`).
- `motivo`: Explicación justificada obligatoria.
- `solicitante`: Moderador o administrador responsable.
- `fecha`: Timestamp de la operación.

### 7. `wp_vej_iniciativas` (Roadmap Comunitario)
Proyectos para dinamizar la vida asociativa (Ludoteca, Clubes de Lectura, Cineforum).
- `codigo`: Identificador (`INI-XXXX`).
- `titulo`, `categoria`: Nombre y ámbito.
- `estado`: `estudio`, `planificacion`, `en_marcha`, `consolidada`.
- `descripcion`, `objetivos` (JSON): Metas y alcance.
- `responsable`: Socio o comisión a cargo.
- `color_borde`: Acento visual semántico.

### 8. `wp_vej_ubicaciones` (Catálogo de Espacios)
Ubicaciones físicas dentro de la sede (`Estantería General`, `Vitrina de Juegos`, `Novedades`, etc.).

---

## 👥 Roles y Permisos

Los roles y permisos están explícitamente separados para garantizar la integridad operativa y la custodia física del material:

| Rol en WordPress | Capacidad Requerida | Alcance y Funciones |
| :--- | :--- | :--- |
| **Visitante No Logueado** | Ninguna | Bloqueo total. Se muestra pantalla amigable solicitando iniciar sesión. |
| **Socio Lector** (`subscriber` o cualquier rol autenticado) | `read` | Consulta de catálogo y ranking, solicitud de préstamo de ejemplares libres a su propio nombre, marcado de devoluciones propias, creación de propuestas comunitarias y publicación de una reseña por obra. Solo recibe sus propios préstamos y no ve quién tiene prestado cada ejemplar. |
| **Moderador VeJ** (`moderador_vej`) | `vej_manage_biblio` | Operativa diaria de biblioteca: alta y edición de obras y ejemplares, gestión física de devoluciones en sede, cambio de estado y adquisición de propuestas, gestión de iniciativas comunitarias y carga masiva CSV. **No puede dar de baja elementos definitivos.** |
| **Administrador** (`administrator`) | `manage_options` | **Todo lo del Moderador + Funciones exclusivas:**<br>• **Tramitación de Bajas Definitivas** con motivo justificado (obras y ejemplares).<br>• Visualización de la sub-pestaña de auditoría *«Registro de Bajas y Retiradas»*.<br>• Acceso exclusivo al menú `/wp-admin` ➔ *Biblioteca VeJ* con métricas de base de datos y utilidades técnicas. |

---

## 🔄 Flujos Principales del Sistema

### 4.1. Ciclo de Vida de Propuestas Comunitarias
```text
[Socio propone obra] ──► [Estado: Pendiente]
                               │
           ┌───────────────────┼───────────────────┐
           ▼                   ▼                   ▼
    [En Revisión]         [Rechazada]         [Aplazada]
           │
           ▼
      [Aceptada] (con prioridad alta / media / baja)
           │
           ▼
     [Adquirida] ──► Se genera automáticamente Obra (BIB-XXXX)
                     y primer Ejemplar Físico (EJ-XXXX) en el Catálogo.
```

### 4.2. Ciclo de Vida de Préstamos y Devoluciones (Flujo en 2 Fases)
Garantiza el control de custodia física del material de la asociación:
1. **Solicitud de Préstamo:** El socio pulsa *«📖 Solicitar Préstamo»* sobre un ejemplar disponible. El estado del ejemplar pasa a `Prestado` y se genera un registro en `wp_vej_prestamos` con vencimiento a 30 días. Un socio solo puede pedir préstamos a su nombre; un moderador puede tramitarlos para cualquier socio eligiéndolo en el desplegable de usuarios de WordPress.
2. **Fase 1 (Devolución por el Socio):** Desde *«Mis Préstamos»*, el socio marca *«📦 Devolver Ejemplar»*. Puede dejar opcionalmente una reseña (1 a 5 estrellas). El ejemplar queda en estado `Pendiente Confirmación` y el préstamo en `pendiente_confirmacion`. Un socio solo puede devolver sus propios préstamos.
3. **Fase 2 (Confirmación Física por Moderador):** El moderador comprueba el estado material del libro o juego en la sede y confirma la recepción en la pestaña *«Gestión de Préstamos»*. El ejemplar vuelve a quedar en estado `Disponible` en su estantería y el préstamo se cierra como `devuelto`. Un socio no puede confirmar su propia devolución.

### 4.3. Bajas Físicas y Retiradas Justificadas (Exclusivo de Administrador)
Para preservar la integridad del inventario de la sede, la baja definitiva está reservada a los administradores:
1. El Administrador accede al botón **`🗑 Baja`** en la barra superior o en la vista de gestión.
2. Se abre el modal de baja tipificada (`VEJ_OPEN_FORM_BAJA`).
3. Se selecciona la causa (`Deterioro`, `Pérdida`, `Descarte`, etc.) y se redacta una justificación obligatoria.
4. El sistema actualiza el estado del recurso a `Baja`, cierra sus préstamos abiertos y registra una entrada histórica en `wp_vej_bajas` con auditoría de fecha y responsable.
5. El registro histórico y el contador de bajas solo son consultables por administradores desde la sub-pestaña de préstamos y el panel de control.

### 4.4. Carga Masiva (CSV) y Búsqueda por ISBN
- **Carga Masiva:** Permite subir archivos CSV delimitados por coma o punto y coma para alimentar el Catálogo de Obras o el Banco de Propuestas. Cuenta con descarga de plantillas oficiales y reporte pormenorizado de filas procesadas con éxito o errores. Límites: 1000 filas por envío y 50 ejemplares por fila; las obras o propuestas ya existentes (por ISBN o título) no se duplican.
- **Búsqueda por ISBN:** Al introducir un ISBN-10 o ISBN-13 en los formularios de alta, el botón *«⚡ Buscar datos»* consulta la API de Open Library para autocompletar título, autor, editorial, páginas, año y portada. Las obras y propuestas dadas de alta con ISBN se completan además en segundo plano mediante la tarea programada `vej_enrich_book_event` (WP-Cron).

### 4.5. Roadmap Comunitario e Iniciativas
Panel interactivo con las líneas estratégicas de la asociación. Los moderadores pueden crear nuevas iniciativas o editar las existentes actualizando su fase (*En estudio, Planificación, En marcha, Consolidada*), objetivos y responsables.

---

## ⚡ Funcionalidades Básicas

- **Filtros Reactivos y Búsqueda:** Filtrado instantáneo por categoría, estado de disponibilidad, texto libre en título/autor/sinopsis y ordenación (alfabética, año, mejor valorados).
- **Vistas Alternables:** Selector de visualización en tarjetas (grid) o vista en tabla compacta.
- **Ranking Comunitario:** Módulo que destaca las obras mejor puntuadas por los socios según las reseñas registradas en la base de datos.
- **Exportación Completa a Excel:** Botón para generar un archivo `.xlsx` (con SheetJS 0.20.3 incluido en `assets/js/vendor/`, sin dependencias de CDN) estructurado con hojas independientes: *Catálogo*, *Ejemplares*, *Propuestas*, *Préstamos*, *Histórico de Bajas* e *Iniciativas*.
- **Modo Claro / Modo Oscuro:** Conmutación de tema visual con persistencia en `localStorage`.

---

## 🚀 Instalación y Despliegue

### Requisitos
- WordPress 5.8 o superior.
- PHP 7.4 o superior (compatible con PHP 8.x).
- MySQL 5.7+ o MariaDB 10.3+.

### Despliegue Manual
1. Copiar la carpeta `biblio_plugin/` dentro del directorio de plugins de WordPress:
   ```text
   wp-content/plugins/biblioteca-vej/
   ```
2. Acceder a **WordPress Admin ➔ Plugins** y pulsar **Activar** en *Biblioteca VeJ*.
3. Abrir `/biblioteca/`. Al activar el plugin se publica la página Biblioteca si la ruta está libre. Si la página ya existía se conserva su contenido y estado. En ese caso, añadir el siguiente shortcode solo si falta.
   ```text
   [biblioteca_vej]
   ```

### Desactivación y desinstalación
- **Desactivar** el plugin conserva todos los datos y cancela las tareas programadas pendientes.
- **Borrar** el plugin ejecuta `uninstall.php`, que elimina de forma irreversible las 8 tablas `vej_*`, la opción `vej_biblio_db_version`, el rol «Moderador VeJ» y la capacidad `vej_manage_biblio`. Hacer copia de seguridad antes. En una red multisitio solo limpia el sitio actual.

### Despliegue Automatizado (CI/CD con GitHub Actions)
El archivo `.github/workflows/empaquetar-plugin-wp.yml` empaqueta automáticamente el código en un archivo descargable `biblioteca-vej.zip` en los *Artifacts* de GitHub Actions al abrir una Pull Request hacia `main` desde la rama `dev`.

---

## 🧪 Pruebas a realizar en WordPress

El código PHP solo se ha validado contra un emulador local, por lo que **antes de usar el plugin en producción hay que recorrer esta lista en un WordPress de pruebas**. Marca cada punto al comprobarlo.

### 0. Preparación
- [ ] Usar un sitio de pruebas (nunca producción) con una copia de seguridad previa.
- [ ] Activar el registro de errores en `wp-config.php`:
  ```php
  define('WP_DEBUG', true);
  define('WP_DEBUG_LOG', true);
  define('WP_DEBUG_DISPLAY', false);
  ```
  Tras cada bloque de pruebas, revisar que `wp-content/debug.log` no contiene avisos ni errores del plugin.
- [ ] Crear cuatro cuentas: dos socios (`subscriber`), un **Moderador VeJ** y un administrador.

### 1. Instalación y esquema
- [ ] Subir el ZIP y activar el plugin sin errores.
- [ ] Existen las 8 tablas `{prefijo}vej_*` y la opción `vej_biblio_db_version`.
- [ ] La tabla `vej_ejemplares` tiene la columna `estado_conservacion`.
- [ ] Existe el rol «Moderador VeJ» y el administrador tiene la capacidad `vej_manage_biblio`.
- [ ] Desactivar y reactivar el plugin no pierde datos ni duplica ubicaciones o iniciativas iniciales.
- [ ] La página con `[biblioteca_vej]` carga sin errores en la consola del navegador y sin peticiones a dominios externos (SheetJS se sirve desde el propio plugin).

### 2. Acceso y privacidad
- [ ] Sin sesión: el shortcode pide iniciar sesión y `GET /wp-json/biblioteca-vej/v1/datos` responde 401.
- [ ] Socio: no ve quién tiene prestado un ejemplar ajeno, solo recibe sus préstamos, y no recibe el listado de usuarios ni el histórico de bajas.
- [ ] Moderador: ve todos los préstamos y el listado de usuarios, pero no el histórico de bajas ni el botón de baja.
- [ ] Administrador: ve además el registro de bajas y el menú *Biblioteca VeJ* en `/wp-admin` con los contadores correctos.

### 3. Propuestas
- [ ] Un socio crea una propuesta; aparece como *Pendiente*.
- [ ] Una propuesta con título `O'Brien <b>"prueba"</b>` se muestra como texto y la ficha se abre sin errores (comprobación de XSS).
- [ ] El moderador cambia el estado desde la ficha (cambio rápido): la vista solo se actualiza tras confirmar el servidor.
- [ ] El moderador adquiere una propuesta aceptada: se crea la obra `BIB-XXXX` y su ejemplar `EJ-XXXX`. Adquirirla por segunda vez devuelve error.

### 4. Préstamos y devoluciones
- [ ] Un socio pide prestado desde la ficha de una obra: solo se ofrecen ejemplares de esa obra y el préstamo queda a su nombre.
- [ ] Un ejemplar ya prestado no se puede volver a pedir.
- [ ] El moderador presta a nombre de otro socio eligiéndolo en el desplegable de usuarios de WordPress.
- [ ] «Mis Préstamos» muestra únicamente los préstamos propios, también con socios de nombre parecido (p. ej. «Socio 1» y «Socio 12»).
- [ ] El socio marca la devolución: el ejemplar queda *Pendiente Confirmación*. Otro socio no puede devolverlo (403).
- [ ] El socio no puede confirmar su propia devolución; el moderador sí, y el ejemplar vuelve a *Disponible*.
- [ ] El moderador edita un préstamo activo (socio y fechas); se rechazan fechas incoherentes.
- [ ] Un préstamo vencido muestra la alerta de retraso al socio y al moderador.

### 5. Reseñas

### 6. Catálogo, ejemplares e iniciativas
- [ ] El moderador crea y edita una obra, añade un ejemplar, cambia su estado y ubicación, y crea una ubicación nueva (un nombre repetido da error).
- [ ] «Buscar datos» por ISBN rellena el formulario desde Open Library.
- [ ] Tras dar de alta una obra con ISBN, la portada y los metadatos se completan solos al cabo de unos minutos (tarea programada `vej_enrich_book_event`; requiere que WP-Cron funcione).
- [ ] El moderador crea y edita una iniciativa; la ficha se abre en modal en escritorio y en móvil.
- [ ] Los filtros de categoría, saga y estado se restringen entre sí.

### 7. Carga masiva
- [ ] Cargar la plantilla de catálogo con varias filas, incluyendo dos filas con el mismo título y una obra ya existente: no se duplican obras y se suman ejemplares.
- [ ] Cargar la plantilla de propuestas con un título ya catalogado y otro ya propuesto: ambas filas se omiten con aviso.
- [ ] Una carga de varios cientos de filas termina sin agotar el tiempo de ejecución.

### 8. Bajas (administrador)
- [ ] Dar de baja un ejemplar y una obra con motivo: desaparecen del catálogo, quedan en el registro de bajas y se cierran sus préstamos abiertos.
- [ ] Un moderador que llame a `/bajas` recibe 403.

### 9. Exportación y vista móvil
- [ ] La exportación a Excel genera un `.xlsx` con todas las hojas.
- [ ] En un móvil real: encabezado compacto, filtros a ancho completo y modales desde la parte inferior.

### 10. Pruebas automáticas de permisos
Crear una contraseña de aplicación para cada una de las cuatro cuentas (*Usuarios ➔ Perfil ➔ Contraseñas de aplicación*) y ejecutar, desde el repositorio que contiene `scripts/`:
```bash
export VEJ_BASE_URL="https://misitio/wp-json/biblioteca-vej/v1"
export VEJ_AUTH_SOCIO="login:xxxx xxxx xxxx xxxx"
export VEJ_AUTH_SOCIO2="login:xxxx xxxx xxxx xxxx"
export VEJ_AUTH_MOD="login:xxxx xxxx xxxx xxxx"
export VEJ_AUTH_ADMIN="login:xxxx xxxx xxxx xxxx"
python scripts/test_permisos_plugin.py
```
- [ ] Las 32 comprobaciones pasan. El script crea una obra de prueba y la da de baja al terminar.

### 11. Desinstalación (solo en el sitio de pruebas)
- [ ] Desactivar el plugin conserva todos los datos.
- [ ] **Borrar** el plugin ejecuta `uninstall.php` y elimina las 8 tablas, la opción de versión, las tareas programadas, el rol «Moderador VeJ» y la capacidad `vej_manage_biblio`. Es irreversible: no hacerlo en un sitio con datos que se quieran conservar.

---

## 📡 Endpoints de la REST API

Ruta base: `/wp-json/biblioteca-vej/v1/`

| Método | Endpoint | Permiso Mínimo | Descripción |
| :--- | :--- | :--- | :--- |
| `GET` | `/datos` | Autenticado | Devuelve el estado de la biblioteca filtrado por rol: un socio solo recibe sus préstamos; el listado de usuarios es para moderación y las bajas solo para el administrador. |
| `GET` | `/buscar-isbn` | Autenticado | Consulta metadatos editoriales por ISBN en Open Library. |
| `GET` | `/usuarios` | `vej_manage_biblio` | Lista los usuarios registrados de WordPress para asignar préstamos. |
| `POST` | `/propuestas` | Autenticado | Registra una propuesta comunitaria de un socio. |
| `POST` | `/propuestas/cambiar-estado` | `vej_manage_biblio` | Cambia el estado y la prioridad de una propuesta. |
| `POST` | `/adquisiciones` | `vej_manage_biblio` | Da de alta una obra en el catálogo, directamente o a partir de una propuesta (que pasa a `adquirida`). |
| `POST` | `/obras/editar` | `vej_manage_biblio` | Modifica una ficha bibliográfica. |
| `POST` | `/ejemplares/nuevo` | `vej_manage_biblio` | Añade una copia física asociada a una obra. |
| `POST` | `/ejemplares/editar` | `vej_manage_biblio` | Modifica estado, ubicación o socio de un ejemplar. |
| `POST` | `/prestamos` | Autenticado | Solicita el préstamo de un ejemplar disponible (a nombre de otro socio solo moderación). |
| `POST` | `/prestamos/editar` | `vej_manage_biblio` | Modifica el socio y las fechas de un préstamo activo. |
| `POST` | `/devoluciones` | Autenticado | El socio marca la devolución de un préstamo propio; la moderación confirma la recepción física. |
| `POST` | `/bajas` | `manage_options` (Admin) | Desincorpora un elemento registrando motivo justificado. |
| `POST` | `/iniciativas/guardar` | `vej_manage_biblio` | Crea o actualiza una iniciativa del roadmap. |
| `POST` | `/ubicaciones/nueva` | `vej_manage_biblio` | Añade una nueva estantería o espacio físico. |
| `POST` | `/carga-masiva` | `vej_manage_biblio` | Ingesta masiva de obras o propuestas (máx. 1000 filas). |

## Roles de Biblioteca

Con Biblioteca 1.3.0, Administración 1.7.0 y Socios activos, abre Administración → Biblioteca → Gestionar roles. Solo los administradores generales con `manage_options` pueden guardar cambios. Busca un socio activo por nombre, usuario o número y guarda su rol. El socio debe recargar la biblioteca para actualizar los botones.

- Lector permite consultar el catálogo y solicitar préstamos.
- Moderador añade gestión de catálogo y préstamos.
- Administrador de Biblioteca también gestiona bajas. No concede administración general ni permite asignar roles.

Se conserva el perfil de WordPress. La asignación se almacena por sitio en un dato privado del usuario. Si el socio deja de estar activo, sus permisos de gestión quedan suspendidos y se recuperan si vuelve a estar activo. Los administradores generales mantienen el acceso completo. Los antiguos moderadores conservan su acceso hasta que se les asigne un rol explícito.

## Biblioteca 1.5.0

- Los préstamos y las asignaciones requieren un socio activo de Valores en Juego. El módulo Socios debe estar activo para comprobarlo. Se conservan el historial y las devoluciones.
- POST /resenas solo permite publicar. Una reseña por socio y obra, incluida la propuesta vinculada. El contenido publicado es definitivo.
- La edición de una obra programa la consulta de metadatos por ISBN o por título y autor. Se respetan los campos manuales. Las valoraciones proceden de las reseñas y de Open Library.
- Al crear un ejemplar puede elegirse Disponible, Prestado, En reparación o Extraviado. Prestado requiere socio activo y abre un préstamo de 30 días. Las columnas opcionales del CSV de catálogo son estado, estado_conservacion y notas_conservacion. No se asignan préstamos mediante CSV.
