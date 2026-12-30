/**
 * Biblioteca VeJ - Formularios Integrados de Operaciones
 * Proporciona modales de interacción nativa (Propuesta, Préstamo, Devolución, Bajas, Edición, Carga Masiva)
 * para WordPress y entornos conectados a la REST API.
 */
(function () {
  "use strict";

  const getData = () => window.BIBLIOTECA_DATA || { libros: [], propuestas: [], ejemplares: [], ubicaciones: [] };
  const esc = (value) =>
    String(value ?? "").replace(
      /[&<>"']/g,
      (c) => ({ "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;" }[c])
    );

  // Obtener sesión activa de WordPress (suministrada vía wp_localize_script VEJ_CONFIG)
  function getActiveSession() {
    if (typeof VEJ_CONFIG !== "undefined" && VEJ_CONFIG.isLoggedIn) {
      return {
        user: VEJ_CONFIG.userAlias || "Socio",
        role: VEJ_CONFIG.userRole || "socio",
        isAdmin: !!VEJ_CONFIG.isAdmin,
        isModerator: !!VEJ_CONFIG.isModerator,
        apiUrl: VEJ_CONFIG.apiUrl || "/wp-json/biblioteca-vej/v1",
        nonce: VEJ_CONFIG.nonce || ""
      };
    }
    // Fallback para pruebas o prototipos locales
    return window.VEJ_ACTIVE_SESSION || {
      user: "Socio",
      role: "socio",
      isAdmin: false,
      isModerator: false,
      apiUrl: "/wp-json/biblioteca-vej/v1",
      nonce: ""
    };
  }

  function getUbicacionesDisponibles() {
    const data = getData();
    const list = data.ubicaciones && data.ubicaciones.length ? data.ubicaciones : ["Estantería General"];
    return Array.from(new Set(list));
  }

  const normalizeUser = value => String(value ?? "").trim().toLowerCase();
  const validUsers = list => Array.isArray(list) ? list.filter(u =>
    u && Number.isSafeInteger(Number(u.id)) && Number(u.id) > 0 && u.login) : [];

  function userOptions(users, selectedVal, selectedId) {
    const target = normalizeUser(selectedVal);
    const matches = selectedId ? users.filter(u => Number(u.id) === Number(selectedId)) :
      users.filter(u => target && (normalizeUser(u.login) === target || normalizeUser(u.nombre) === target));
    const selected = matches.length === 1 ? matches[0] : null;
    const label = selectedId && !matches.length ? "Selecciona un socio activo" : matches.length > 1 ? "Varios socios coinciden. Elige por usuario." : "Selecciona un socio de WordPress";
    return `<option value="">${label}</option>` + users.map(u =>
      `<option value="${Number(u.id)}" ${u === selected ? "selected" : ""}>${esc(u.nombre || u.login)} (@${esc(u.login)})</option>`
    ).join("");
  }

  function renderUsuariosSelectHtml(selectId, selectedVal = "", required = true, selectedId = null) {
    const users = validUsers(getData().usuarios);
    const options = users.length ? userOptions(users, selectedVal, selectedId) :
      '<option value="">Cargando usuarios de WordPress…</option>';
    return `<select id="${esc(selectId)}" data-vej-users data-alias="${esc(selectedVal)}" data-user-id="${esc(selectedId || "")}"
      ${required ? "required" : ""} style="width:100%;padding:8px;color:var(--ink);background:var(--card);border:1px solid var(--line);border-radius:6px">${options}</select>
      <button type="button" class="btn-action" hidden id="${esc(selectId)}-retry">Reintentar carga de usuarios</button>`;
  }

  async function populateUsers(select) {
    const retry = document.getElementById(select.id + "-retry");
    retry.hidden = true;
    retry.onclick = () => populateUsers(select);
    let users = validUsers(getData().usuarios);
    if (!users.length) {
      select.replaceChildren(new Option("Cargando usuarios de WordPress…", ""));
      try {
        const session = getActiveSession();
        const url = new URL(session.apiUrl, location.href);
        if (url.searchParams.has("rest_route")) {
          url.searchParams.set("rest_route", url.searchParams.get("rest_route").replace(/\/+$/, "") + "/usuarios");
        } else url.pathname = url.pathname.replace(/\/+$/, "") + "/usuarios";
        const response = await fetch(url, {credentials:"same-origin",cache:"no-store",headers:{"X-WP-Nonce":session.nonce}});
        if (!response.ok) throw new Error(String(response.status));
        users = validUsers((await response.json()).usuarios);
        if (!select.isConnected) return;
        if (users.length && window.BIBLIOTECA_DATA) window.BIBLIOTECA_DATA.usuarios = users;
      } catch (error) {
        if (!select.isConnected) return;
        select.replaceChildren(new Option(["401","403"].includes(error.message) ?
          "Revisa tu sesión y permisos." : "No se pudieron cargar los usuarios.", ""));
        retry.hidden = false;
        return;
      }
    }
    if (!users.length) {
      select.replaceChildren(new Option("No hay socios activos disponibles.", ""));
      retry.hidden = false;
      return;
    }
    select.innerHTML = userOptions(users, select.dataset.alias, select.dataset.userId);
  }

  function renderUbicacionSelectHtml(selectId, selectedVal = "Estantería General") {
    const ubiList = [...new Set([selectedVal,...getUbicacionesDisponibles()].filter(Boolean))];
    const session = getActiveSession();
    const isModOrAdmin = session.isModerator || session.isAdmin || session.role === "moderador" || session.role === "admin";
    const options = ubiList.map((u) => `<option value="${esc(u)}" ${u === selectedVal ? "selected" : ""}>${esc(u)}</option>`).join("");
    const newOption = isModOrAdmin ? `<option value="__NEW__" style="color:#0284c7; font-weight:700;">➕ Añadir nueva ubicación...</option>` : "";

    return `
      <select id="${selectId}" style="width:100%; padding:8px 10px; border-radius:6px; border:1px solid #cbd5e1; background:white; font-size:13px;" onchange="window.VEJ_ON_UBICACION_CHANGE(this, '${selectId}')">
        ${options}
        ${newOption}
      </select>
      <input type="text" id="${selectId}_custom" placeholder="Escribe el nombre de la nueva ubicación (Ej. Vitrina Novedades)" style="display:none; width:100%; margin-top:6px; padding:8px 10px; border-radius:6px; border:1px dashed #0284c7; background:#f0f9ff; font-size:13px; box-sizing:border-box;">
    `;
  }

  window.VEJ_ON_UBICACION_CHANGE = (selElem, selectId) => {
    const customIn = document.getElementById(`${selectId}_custom`);
    if (selElem.value === "__NEW__") {
      if (customIn) {
        customIn.style.display = "block";
        customIn.required = true;
        customIn.focus();
      }
    } else {
      if (customIn) {
        customIn.style.display = "none";
        customIn.required = false;
        customIn.value = "";
      }
    }
  };

  function getSelectedUbicacionValue(selectId) {
    const sel = document.getElementById(selectId);
    const customIn = document.getElementById(`${selectId}_custom`);
    if (sel && sel.value === "__NEW__" && customIn && customIn.value.trim()) {
      return customIn.value.trim();
    }
    return sel ? sel.value : "Estantería General";
  }

  const categoriasOficiales = [
    "Ciencia ficción",
    "Fantasía",
    "Cómic y novela gráfica",
    "Terror",
    "Juegos y rol",
    "Historia y mitología",
    "Divulgación y ensayo",
    "Otros"
  ];

  function injectWpModal() {
    if (document.getElementById("wp-modal-backdrop")) return;
    const modal = document.createElement("div");
    modal.className = "wp-modal-backdrop";
    modal.id = "wp-modal-backdrop";
    modal.hidden = true;
    modal.innerHTML = `
      <div class="wp-modal-card" role="dialog" aria-modal="true">
        <div class="wp-modal-header">
          <h3 id="wp-modal-title">Formulario</h3>
          <button class="wp-modal-close" id="wp-modal-close">&times;</button>
        </div>
        <div class="wp-modal-body" id="wp-modal-body"></div>
      </div>
    `;
    document.body.appendChild(modal);

    modal.addEventListener("click", (e) => {
      if (e.target.id === "wp-modal-backdrop" || e.target.id === "wp-modal-close") {
        closeWpModal();
      }
    });

    document.addEventListener("keydown", (e) => {
      if (e.key === "Escape" && !modal.hidden) {
        closeWpModal();
      }
    });
  }

  function closeWpModal() {
    const m = document.getElementById("wp-modal-backdrop");
    if (m) m.hidden = true;
    document.body.style.overflow = "";
  }

  function copyFields(prefix, copy = {}) {
    const status = copy.estado || "Disponible";
    const pending = status === "Pendiente Confirmación";
    const choices = pending ? [status] : ["Disponible", "Prestado", "En reparación", "Extraviado"];
    const options = (values,current) => values.map(v => `<option value="${esc(v)}" ${v===current?"selected":""}>${esc(v)}</option>`).join("");
    return `<fieldset class="vej-copy-fields"><legend>Ejemplar físico</legend>
      <div class="wp-form-row">
        <div class="wp-form-group"><label for="${prefix}-estado">Disponibilidad</label>
        <select id="${prefix}-estado" data-copy="${prefix}">${options(choices,status)}</select></div>
        <div class="wp-form-group"><label for="${prefix}-fecha">Fecha de alta</label>
        <input type="date" id="${prefix}-fecha" value="${esc(copy.fecha_alta || '')}"></div>
      </div>
      <div class="wp-form-group" id="${prefix}-prestatario-box" hidden>
        <label for="${prefix}-prestatario">Socio activo *</label>
        ${renderUsuariosSelectHtml(prefix+"-prestatario", copy.alias || "", false, copy.usuario_id)}
        <small>Si no hay préstamo activo, se creará uno de 30 días. Si ya existe, se mantendrán las fechas.</small>
      </div>
      ${pending ? '<small>Confirma la devolución antes de cambiar la disponibilidad.</small>' : ''}
      <div class="wp-form-group"><label for="${prefix}-conservacion">Estado de conservación</label>
        <select id="${prefix}-conservacion"><option value="">Sin evaluar</option>${options(["bueno","regular","deteriorado"],copy.estado_conservacion)}</select>
      </div>
      <div class="wp-form-group"><label for="${prefix}-notas">Notas de conservación · Solo gestión</label>
        <textarea id="${prefix}-notas" rows="2">${esc(copy.notas_conservacion || "")}</textarea>
      </div>
      <small>Si dejas la fecha vacía se usará la fecha de hoy.</small>
    </fieldset>`;
  }

  function copyValues(prefix) {
    const value = key => document.getElementById(prefix+"-"+key).value.trim();
    const estado = value("estado");
    return {estado, fecha_alta:value("fecha"), estado_conservacion:value("conservacion"),
      notas_conservacion:value("notas"), ...(estado==="Prestado" ? {usuario_id:Number(value("prestatario"))} : {})};
  }

  function extraBookFields(prefix, book = {}) {
    const tags = key => Array.isArray(book[key]) ? book[key].join(", ") : "";
    return `<div class="wp-form-row">
      <div class="wp-form-group"><label for="${prefix}-volumen">Volumen</label>
      <input id="${prefix}-volumen" maxlength="50" value="${esc(book.volumen || '')}"></div>
      <div class="wp-form-group"><label for="${prefix}-ficha">Estado de la ficha</label>
      <select id="${prefix}-ficha"><option value="completo">Completa</option><option value="pendiente_de_completar" ${["incompleto","pendiente_de_completar"].includes(book.estado_catalogo)?"selected":""}>Por completar</option></select></div>
    </div>
    <div class="wp-form-group"><label for="${prefix}-generos">Géneros · separados por comas</label>
      <input id="${prefix}-generos" value="${esc(tags("generos"))}"></div>
    <div class="wp-form-group"><label for="${prefix}-tematicas">Temáticas · separadas por comas</label>
      <input id="${prefix}-tematicas" value="${esc(tags("tematicas"))}"></div>`;
  }

  function extraBookValues(prefix) {
    const value = key => document.getElementById(prefix+"-"+key).value.trim();
    return {volumen:value("volumen"), estado_catalogo:value("ficha"), generos:value("generos"), tematicas:value("tematicas")};
  }

  function openWpModal(title, contentHtml) {
    injectWpModal();
    const m = document.getElementById("wp-modal-backdrop");
    const t = document.getElementById("wp-modal-title");
    const b = document.getElementById("wp-modal-body");
    if (!m || !t || !b) return;

    t.textContent = title;
    b.innerHTML = contentHtml;
    b.querySelectorAll("select[data-copy]").forEach(status => {
      const prefix = status.dataset.copy;
      const sync = () => {
        const loan = status.value === "Prestado";
        document.getElementById(prefix+"-prestatario-box").hidden = !loan;
        document.getElementById(prefix+"-prestatario").required = loan;
      };
      status.addEventListener("change", sync);
      sync();
    });
    b.querySelectorAll("select[data-vej-users]").forEach(populateUsers);
    m.hidden = false;
    document.body.style.overflow = "hidden";
  }

  function validOptionalIsbn(input) {
    if (!input.value.trim()) return true;
    const value = input.value.toUpperCase().replace(/[\s\-‐‑–]+/g, "")
      .replace(/^ISBN(?:10|13)?:?(?=97[89]\d{10}$|\d{9}[\dX]$)/, "");
    const sum = [...value].reduce((total, c, i) =>
      total + (c === "X" ? 10 : Number(c)) * (value.length === 10 ? 10-i : i%2 ? 3 : 1), 0);
    if (/^(97[89]\d{10}|\d{9}[\dX])$/.test(value) && sum % (value.length === 10 ? 11 : 10) === 0) return true;
    input.setCustomValidity("Revisa el ISBN y su dígito de control o deja el campo vacío.");
    input.reportValidity();
    input.setCustomValidity("");
    return false;
  }

  // 1. Formulario: Proponer Obra
  function renderFormPropuesta() {
    const session = getActiveSession();
    const catOptions = categoriasOficiales.map((c) => `<option value="${esc(c)}">${esc(c)}</option>`).join("");
    const html = `
      <form id="wp-form-propuesta" class="wp-form">
        <div class="wp-form-group">
          <label>Identidad de la propuesta</label>
          <div class="wp-user-chip">👤 <strong class="wp-current-user-display">${esc(session.user)}</strong> <span style="margin-left:auto; font-size:11px; color:#10b981;">✓ Autenticado</span></div>
        </div>
        <div class="wp-form-group">
          <label for="wp-p-titulo">Título de la obra *</label>
          <input type="text" id="wp-p-titulo" required placeholder="Ej. Elantris, Dune, Berserk...">
        </div>
        <div class="wp-form-group">
          <label for="wp-p-autor">Autor / Creador *</label>
          <input type="text" id="wp-p-autor" required placeholder="Ej. Brandon Sanderson, Frank Herbert...">
        </div>
        <div class="wp-form-row">
          <div class="wp-form-group">
            <label for="wp-p-categoria">Categoría temática</label>
            <select id="wp-p-categoria">${catOptions}</select>
          </div>
          <div class="wp-form-group">
            <label for="wp-p-saga">Saga / Universo (opcional)</label>
            <input type="text" id="wp-p-saga" placeholder="Ej. Cosmere, Crónicas de Dune...">
          </div>
        </div>
        <div class="wp-form-group">
          <label for="wp-p-isbn">ISBN de referencia (opcional)</label>
          <input type="text" id="wp-p-isbn" maxlength="30" placeholder="ISBN-10 o ISBN-13">
        </div>
        <div class="wp-form-group">
          <label for="wp-p-motivo">¿Por qué recomiendas incluir esta lectura? *</label>
          <textarea id="wp-p-motivo" required rows="3" placeholder="Explica brevemente su interés para la comunidad de Valores en Juego..."></textarea>
        </div>
        <div class="wp-modal-footer">
          <button type="button" class="btn-wp-cancel" onclick="document.getElementById('wp-modal-close').click()">Cancelar</button>
          <button type="submit" class="btn-wp-submit">🚀 Guardar propuesta</button>
        </div>
      </form>
    `;
    openWpModal("✨ Proponer nueva obra para la biblioteca", html);

    document.getElementById("wp-form-propuesta")?.addEventListener("submit", (e) => {
      e.preventDefault();
      if (!validOptionalIsbn(document.getElementById("wp-p-isbn"))) return;
      const titulo = document.getElementById("wp-p-titulo").value.trim();
      const autor = document.getElementById("wp-p-autor").value.trim();
      const categoria = document.getElementById("wp-p-categoria").value;
      const saga = document.getElementById("wp-p-saga").value.trim();
      const motivo = document.getElementById("wp-p-motivo").value.trim();

      executeWordPressOperation({
        tipo: "PROPUESTA",
        datos: { titulo, autor, categoria, saga, motivo, isbn: document.getElementById("wp-p-isbn").value.trim(), socio: session.user }
      });
    });
  }

  function renderFormEditarPropuesta(codigo) {
    const session = getActiveSession();
    if (!["moderador", "admin"].includes(session.role)) return;
    const prop = (getData().propuestas || []).find(p => p.id === codigo);
    if (!prop || prop.obra_catalogada_id || !["pendiente","en_revision","aceptada","aplazada"].includes(prop.estado)) return;
    const categorias = [...new Set([prop.categoria, ...categoriasOficiales].filter(Boolean))];
    openWpModal("Editar propuesta", `
      <form id="wp-form-editar-propuesta" class="wp-form">
        <div class="wp-form-group">
          <label for="wp-ep-titulo">Título *</label>
          <input id="wp-ep-titulo" type="text" maxlength="255" required value="${esc(prop.titulo)}">
        </div>
        <div class="wp-form-group">
          <label for="wp-ep-isbn">ISBN de referencia (opcional)</label>
          <input id="wp-ep-isbn" type="text" maxlength="30" value="${esc(prop.isbn ?? prop.isbn_referencia ?? '')}">
        </div>
        <div class="wp-form-group">
          <label for="wp-ep-categoria">Categoría *</label>
          <select id="wp-ep-categoria" required>${categorias.map(c => `<option value="${esc(c)}" ${c === prop.categoria ? "selected" : ""}>${esc(c)}</option>`).join("")}</select>
        </div>
        <p>Con ISBN se consultarán Google Books y Open Library. Sin ISBN se buscará por título y autor en Open Library.</p>
        <div class="wp-modal-footer">
          <button type="button" class="btn-wp-cancel" onclick="document.getElementById('wp-modal-close').click()">Cancelar</button>
          <button type="submit" class="btn-wp-submit">Guardar cambios</button>
        </div>
      </form>`);
    document.getElementById("wp-form-editar-propuesta").addEventListener("submit", e => {
      e.preventDefault();
      const isbn = document.getElementById("wp-ep-isbn");
      if (!validOptionalIsbn(isbn)) return;
      executeWordPressOperation({tipo:"EDITAR_PROPUESTA", datos:{
        codigo, titulo:document.getElementById("wp-ep-titulo").value.trim(),
        isbn:isbn.value.trim(), categoria:document.getElementById("wp-ep-categoria").value
      }});
    });
  }

  // 2. Formulario: Adquirir e Incorporar a Catálogo
  function renderFormAdquirir(preselectedPropId = null) {
    const session = getActiveSession();
    const data = getData();
    const propuestas = data.propuestas || [];
    const propCandidatas = propuestas.filter((p) => p.estado !== "adquirida" && p.estado !== "rechazada");
    const opciones = propCandidatas.length
      ? propCandidatas.map((p) => `<option value="${esc(p.id)}" ${p.id === preselectedPropId ? "selected" : ""}>${esc(p.id)} — ${esc(p.titulo)} (${esc(p.autor)})</option>`).join("")
      : '<option value="">No hay propuestas pendientes (Usa Alta Directa)</option>';

    const catOptions = categoriasOficiales.map((c) => `<option value="${esc(c)}">${esc(c)}</option>`).join("");

    const html = `
      <form id="wp-form-adquirir" class="wp-form">
        <div class="wp-form-group">
          <label>Operación autorizada para Moderación / Biblioteca</label>
          <div class="wp-user-chip">👤 <strong class="wp-current-user-display">${esc(session.user)}</strong> <span style="margin-left:auto; font-size:11px; color:#15803d;">Permiso concedido</span></div>
        </div>
        <div class="wp-form-group">
          <label style="font-weight:700; margin-bottom:8px; display:block;">Origen del libro físico:</label>
          <div style="display:grid; grid-template-columns: 1fr 1fr; gap:12px; margin-bottom:12px;">
            <div id="card-mode-prop" class="adq-mode-card active" onclick="window.VEJ_SWITCH_ADQ_MODE('propuesta')" style="cursor:pointer; border:2px solid #0284c7; background:var(--card-subtle, #f0f9ff); border-radius:10px; padding:12px; transition:all 0.2s;">
              <label style="display:flex; align-items:center; gap:8px; cursor:pointer; font-weight:700; color:var(--accent, #0369a1); margin:0;">
                <input type="radio" name="wp-adq-mode" id="wp-adq-mode-prop" value="propuesta" checked style="accent-color:#0284c7;">
                💡 Desde Propuesta
              </label>
              <p style="font-size:12px; color:var(--muted, #475569); margin:4px 0 0 24px;">Convierte una propuesta existente en libro de catálogo.</p>
            </div>
            <div id="card-mode-direct" class="adq-mode-card" onclick="window.VEJ_SWITCH_ADQ_MODE('directa')" style="cursor:pointer; border:2px solid var(--line, #cbd5e1); background:var(--card, #ffffff); border-radius:10px; padding:12px; transition:all 0.2s;">
              <label style="display:flex; align-items:center; gap:8px; cursor:pointer; font-weight:700; color:var(--ink, #334155); margin:0;">
                <input type="radio" name="wp-adq-mode" id="wp-adq-mode-direct" value="directa" style="accent-color:#0284c7;">
                ⚡ Alta Directa / Donación
              </label>
              <p style="font-size:12px; color:var(--muted, #475569); margin:4px 0 0 24px;">Registra un libro nuevo sin propuesta previa usando ISBN.</p>
            </div>
          </div>
        </div>

        <div id="wp-adq-block-prop">
          <div class="wp-form-group">
            <label for="wp-adq-propuesta">Selecciona la propuesta adquirida *</label>
            <select id="wp-adq-propuesta">${opciones}</select>
          </div>
          <div class="wp-form-group" id="wp-adq-prop-isbn-wrapper">
            <label for="wp-adq-isbn">ISBN del primer ejemplar y del catálogo (opcional)</label>
            <input type="text" id="wp-adq-isbn" placeholder="Ej. 9788466657662">
            <small>Si lo dejas vacío se usará el ISBN de la propuesta.</small>
          </div>
        </div>

        <div id="wp-adq-block-direct" class="adq-block-box" style="display:none; background:var(--card-subtle, #f8fafc); border:1px solid var(--line, #e2e8f0); border-radius:10px; padding:14px; margin-bottom:14px;">
          <div class="wp-form-group">
            <label for="wp-adq-direct-isbn" style="color:var(--accent, #0284c7); font-weight:700;">🔍 ISBN-10 o ISBN-13 (Relleno automático inteligente)</label>
            <div style="display:flex; gap:8px;">
              <input type="text" id="wp-adq-direct-isbn" placeholder="Ej. 9788491817451" style="flex:1;">
              <button type="button" id="btn-fetch-isbn" class="btn-action" style="background:#0284c7; color:white; border:none; padding:8px 14px; font-size:12px; font-weight:600; border-radius:6px; cursor:pointer;" onclick="window.VEJ_FETCH_ISBN_DATA()">
                ⚡ Buscar datos
              </button>
            </div>
            <span id="wp-isbn-status" style="display:block; font-size:11px; color:var(--muted, #64748b); margin-top:4px;">El ISBN identifica el primer ejemplar y la ficha de catálogo. Busca para completar título, autor, editorial y año.</span>
          </div>
          <div class="wp-form-group">
            <label for="wp-adq-titulo">Título de la obra *</label>
            <input type="text" id="wp-adq-titulo" placeholder="Ej. Los desposeídos">
          </div>
          <div class="wp-form-row">
            <div class="wp-form-group">
              <label for="wp-adq-autor">Autor *</label>
              <input type="text" id="wp-adq-autor" placeholder="Ej. Ursula K. Le Guin">
            </div>
            <div class="wp-form-group">
              <label for="wp-adq-categoria">Categoría</label>
              <select id="wp-adq-categoria">${catOptions}</select>
            </div>
          </div>
          <div class="wp-form-row">
            <div class="wp-form-group">
              <label for="wp-adq-editorial">Editorial</label>
              <input type="text" id="wp-adq-editorial" placeholder="Ej. Minotauro, Nova...">
            </div>
            <div class="wp-form-group">
              <label for="wp-adq-saga">Saga / Universo</label>
              <input type="text" id="wp-adq-saga" placeholder="Ej. Ciclo Hainish">
            </div>
          </div>
          <div class="wp-form-group">
            ${extraBookFields("wp-adq")}
          <label for="wp-adq-anio">Año de publicación</label>
          <input id="wp-adq-anio" type="number" min="1" max="9999">
          <label for="wp-adq-paginas">Páginas</label>
          <input id="wp-adq-paginas" type="number" min="1" max="999999">
          <div id="wp-adq-cover"></div>
        </div>
        <div class="wp-form-group">
          <label for="wp-adq-sinopsis">Sinopsis o descripción</label>
            <textarea id="wp-adq-sinopsis" rows="2" placeholder="Resumen breve o notas del libro..."></textarea>
          </div>
        </div>

        <div class="wp-form-group">
          <label for="wp-adq-ubicacion">Ubicación física en la sede *</label>
          ${renderUbicacionSelectHtml("wp-adq-ubicacion", "Estantería General")}
        </div>

        ${copyFields("wp-adq")}
        <div class="wp-modal-footer">
          <button type="button" class="btn-wp-cancel" onclick="document.getElementById('wp-modal-close').click()">Cancelar</button>
          <button type="submit" class="btn-wp-submit" style="background:#15803d;">🛒 Incorporar inmediatamente a Catálogo</button>
        </div>
      </form>
    `;
    openWpModal("🛒 Adquisición y Alta en Catálogo", html);

    window.VEJ_SWITCH_ADQ_MODE = (mode) => {
      const blockProp = document.getElementById("wp-adq-block-prop");
      const blockDirect = document.getElementById("wp-adq-block-direct");
      const propIsbnWrapper = document.getElementById("wp-adq-prop-isbn-wrapper");
      const cardProp = document.getElementById("card-mode-prop");
      const cardDirect = document.getElementById("card-mode-direct");
      const radioProp = document.getElementById("wp-adq-mode-prop");
      const radioDirect = document.getElementById("wp-adq-mode-direct");
      const selProp = document.getElementById("wp-adq-propuesta");

      const isDark = document.documentElement.getAttribute("data-theme") === "dark";
      const bgActive = isDark ? "#1e293b" : "#f0f9ff";
      const bgInactive = isDark ? "#0f172a" : "#ffffff";
      const borderActive = "#0284c7";
      const borderInactive = isDark ? "#334155" : "#cbd5e1";

      if (mode === "directa") {
        if (radioDirect) radioDirect.checked = true;
        if (cardDirect) { cardDirect.style.borderColor = borderActive; cardDirect.style.backgroundColor = bgActive; }
        if (cardProp) { cardProp.style.borderColor = borderInactive; cardProp.style.backgroundColor = bgInactive; }
        if (blockProp) blockProp.style.display = "none";
        if (blockDirect) blockDirect.style.display = "block";
        if (selProp) selProp.required = false;
        document.getElementById("wp-adq-titulo").required = true;
        document.getElementById("wp-adq-autor").required = true;
      } else {
        if (radioProp) radioProp.checked = true;
        if (cardProp) { cardProp.style.borderColor = borderActive; cardProp.style.backgroundColor = bgActive; }
        if (cardDirect) { cardDirect.style.borderColor = borderInactive; cardDirect.style.backgroundColor = bgInactive; }
        if (blockProp) blockProp.style.display = "block";
        if (blockDirect) blockDirect.style.display = "none";
        if (propIsbnWrapper) propIsbnWrapper.style.display = "block";
        if (selProp) selProp.required = true;
        document.getElementById("wp-adq-titulo").required = false;
        document.getElementById("wp-adq-autor").required = false;
      }
    };

    const isbnInput = document.getElementById("wp-adq-direct-isbn");
    const statusSpan = document.getElementById("wp-isbn-status");
    const cover = document.getElementById("wp-adq-cover");
    const lookupButton = document.getElementById("btn-fetch-isbn");
    const category = document.getElementById("wp-adq-categoria");
    let categoryEdited = false;
    category.addEventListener("change", () => { categoryEdited = true; });
    const filled = new Map();
    let sequence = 0;
    let portada = "";
    isbnInput.addEventListener("input", () => {
      sequence++;
      lookupButton.disabled = false;
      for (const [field, value] of filled) if (field.value === value) field.value = "";
      filled.clear();
      if (!categoryEdited) category.selectedIndex = 0;
      portada = "";
      cover.replaceChildren();
      statusSpan.textContent = "";
    });
    window.VEJ_FETCH_ISBN_DATA = async () => {
      const isbnVal = isbnInput.value.trim();
      if (!isbnVal) {
        statusSpan.textContent = "Introduce un ISBN para buscar.";
        return;
      }
      const current = ++sequence;
      lookupButton.disabled = true;
      statusSpan.textContent = "Consultando Google Books y Open Library…";
      try {
        const session = getActiveSession();
        const url = new URL(session.apiUrl, location.href);
        if (url.searchParams.has("rest_route")) {
          url.searchParams.set("rest_route", url.searchParams.get("rest_route").replace(/\/+$/, "") + "/buscar-isbn");
        } else url.pathname = url.pathname.replace(/\/+$/, "") + "/buscar-isbn";
        url.searchParams.set("isbn", isbnVal);
        const resp = await fetch(url, {
          credentials: "same-origin", cache: "no-store",
          headers: { "X-WP-Nonce": session.nonce }
        });
        const json = await resp.json();
        if (current !== sequence || !isbnInput.isConnected) return;
        if (!resp.ok || !json.success || !json.datos) {
          statusSpan.textContent = [401,403].includes(resp.status) ? "Sesión no válida. Vuelve a iniciar sesión." :
            json.message || "No se pudo consultar la ficha. Prueba de nuevo.";
          return;
        }
        const d = json.datos;
        for (const key of ["titulo","autor","editorial","sinopsis","anio","paginas"]) {
          const field = document.getElementById("wp-adq-" + key);
          if (d[key] && (!field.value || field.value === filled.get(field))) {
            field.value = Array.isArray(d[key]) ? d[key].join(", ") : String(d[key]);
            filled.set(field, field.value);
          }
        }
        if (d.categoria && !categoryEdited) {
          const match = [...category.options].find(o => o.value.localeCompare(d.categoria, "es", {sensitivity:"base"}) === 0);
          if (match) category.value = match.value;
        }
        if (d.portada && /^https?:\/\//i.test(d.portada)) {
          portada = d.portada;
          const image = new Image();
          image.alt = "Portada de la edición";
          image.width = 85;
          image.src = portada;
          cover.replaceChildren(image);
        }
        statusSpan.textContent = "Consulta completada. Revisa los datos antes de guardar.";
      } catch {
        if (current === sequence) statusSpan.textContent = "No se pudo conectar. Puedes rellenar la ficha manualmente.";
      } finally {
        if (current === sequence) lookupButton.disabled = false;
      }
    };

    const initMode = (preselectedPropId || propCandidatas.length) ? "propuesta" : "directa";
    window.VEJ_SWITCH_ADQ_MODE(initMode);

    document.getElementById("wp-form-adquirir")?.addEventListener("submit", (e) => {
      e.preventDefault();
      const mode = document.querySelector('input[name="wp-adq-mode"]:checked')?.value || "propuesta";
      if (!validOptionalIsbn(mode === "directa" ? isbnInput : document.getElementById("wp-adq-isbn"))) return;
      const ubicacion = getSelectedUbicacionValue("wp-adq-ubicacion");

      if (mode === "directa") {
        const isbn = document.getElementById("wp-adq-direct-isbn")?.value.trim() || "";
        const titulo = document.getElementById("wp-adq-titulo")?.value.trim() || "";
        const autor = document.getElementById("wp-adq-autor")?.value.trim() || "";
        const categoria = document.getElementById("wp-adq-categoria")?.value || "Fantasía";
        const editorial = document.getElementById("wp-adq-editorial")?.value.trim() || "";
        const saga = document.getElementById("wp-adq-saga")?.value.trim() || "";
        const sinopsis = document.getElementById("wp-adq-sinopsis")?.value.trim() || "";

        executeWordPressOperation({
          tipo: "ADQUISICION",
          datos: {
            tipoAlta: "directa", ...extraBookValues("wp-adq"), ...copyValues("wp-adq"),
            paginas: document.getElementById("wp-adq-paginas").value,
            anio: document.getElementById("wp-adq-anio").value,
            imagen: portada,
            titulo,
            autor,
            categoria,
            editorial,
            saga,
            sinopsis,
            isbn,
            ubicacion,
            aprobador: session.user
          }
        });
      } else {
        const propuesta = document.getElementById("wp-adq-propuesta")?.value;
        const isbn = document.getElementById("wp-adq-isbn")?.value.trim() || "";
        if (!propuesta) {
          alert("⚠️ Debes seleccionar una propuesta válida.");
          return;
        }
        executeWordPressOperation({
          tipo: "ADQUISICION",
          datos: {
            tipoAlta: "propuesta", ...copyValues("wp-adq"),
            propuesta,
            isbn,
            ubicacion,
            aprobador: session.user
          }
        });
      }
    });
  }

  // 3. Formulario: Estado de Propuesta
  function renderFormEstado(preselectedPropId = null) {
    const session = getActiveSession();
    const data = getData();
    const propuestas = data.propuestas || [];
    const opcionesProp = propuestas.map((p) =>
      `<option value="${esc(p.id)}" ${p.id === preselectedPropId ? "selected" : ""}>${esc(p.id)} — ${esc(p.titulo)} (${esc(p.estado)})</option>`
    ).join("");

    const html = `
      <form id="wp-form-estado" class="wp-form">
        <div class="wp-form-group">
          <label>Moderación de Propuestas de la Comunidad</label>
          <div class="wp-user-chip">👤 <strong class="wp-current-user-display">${esc(session.user)}</strong> <span style="margin-left:auto; font-size:11px; color:#0284c7;">Rol Moderación</span></div>
        </div>
        <div class="wp-form-group">
          <label for="wp-st-propuesta">Selecciona la propuesta *</label>
          <select id="wp-st-propuesta">${opcionesProp}</select>
        </div>
        <div class="wp-form-group">
          <label for="wp-st-nuevo">Nuevo estado de la propuesta *</label>
          <select id="wp-st-nuevo">
            <option value="en_revision">🔍 En revisión</option>
            <option value="aceptada" selected>✅ Aceptada (Votada por socios para compra)</option>
            <option value="aplazada">⏳ Aplazada (Para futuras asambleas)</option>
            <option value="rechazada">❌ Rechazada (No encaja en el fondo)</option>
          </select>
        </div>
        <div class="wp-form-group" id="wp-st-prioridad-box">
          <label for="wp-st-prioridad">Prioridad de adquisición en la sede</label>
          <select id="wp-st-prioridad">
            <option value="alta">🔥 Alta (Comprar con prioridad en la siguiente remesa)</option>
            <option value="media" selected>⚡ Media (Planificada en calendario)</option>
            <option value="baja">⏳ Baja (Remanente o sujeta a donaciones)</option>
          </select>
        </div>
        <div class="wp-form-group">
          <label for="wp-st-motivo">Motivo o comentario de la asamblea/moderación *</label>
          <textarea id="wp-st-motivo" required rows="3" placeholder="Indica el motivo de la decisión tomada..."></textarea>
        </div>
        <div class="wp-modal-footer">
          <button type="button" class="btn-wp-cancel" onclick="document.getElementById('wp-modal-close').click()">Cancelar</button>
          <button type="submit" class="btn-wp-submit" style="background:#0284c7;">🔄 Guardar nuevo estado</button>
        </div>
      </form>
    `;
    openWpModal("🔄 Modificar estado de propuesta", html);

    const selectEstado = document.getElementById("wp-st-nuevo");
    const prioridadBox = document.getElementById("wp-st-prioridad-box");
    selectEstado?.addEventListener("change", (e) => {
      if (prioridadBox) prioridadBox.style.display = e.target.value === "aceptada" ? "block" : "none";
    });

    document.getElementById("wp-form-estado")?.addEventListener("submit", (e) => {
      e.preventDefault();
      const propuesta = document.getElementById("wp-st-propuesta").value;
      const nuevoEstado = document.getElementById("wp-st-nuevo").value;
      const prioridad = nuevoEstado === "aceptada" ? document.getElementById("wp-st-prioridad").value : "sin_valorar";
      const motivo = document.getElementById("wp-st-motivo").value.trim();

      executeWordPressOperation({
        tipo: "CAMBIO_ESTADO",
        datos: { propuesta, nuevoEstado, prioridad, motivo, moderador: session.user }
      });
    });
  }

  // 4. Formulario: Baja y Retirada
  function renderFormBaja() {
    const session = getActiveSession();
    const data = getData();
    const librosOptions = (data.libros || []).map((b) => {
      const ejs = (data.ejemplares || []).filter((e) => e.bibliografico === b.id);
      return `<optgroup label="${esc(b.titulo)} (${esc(b.id)})">
        <option value="${esc(b.id)}">📚 Toda la obra: ${esc(b.id)} — ${esc(b.titulo)} (${ejs.length} ejemplares)</option>
        ${ejs.map((e) => `<option value="${esc(e.id)}">&nbsp;&nbsp;&nbsp;&nbsp;📖 Ejemplar individual: ${esc(e.id)}${copyIsbnLabel(e)} (${esc(e.ubicacion || 'General')})</option>`).join("")}
      </optgroup>`;
    }).join("");

    const propuestasOptions = (data.propuestas || []).filter((p) => p.estado !== "rechazada").map((p) =>
      `<option value="${esc(p.id)}">💡 Propuesta: ${esc(p.id)} — ${esc(p.titulo)}</option>`
    ).join("");

    const html = `
      <form id="wp-form-baja" class="wp-form">
        <div class="wp-form-group">
          <label>Registro Histórico de Retirada / Bajas</label>
          <div class="wp-user-chip">👤 <strong class="wp-current-user-display">${esc(session.user)}</strong></div>
        </div>
        <div class="wp-form-group">
          <label for="wp-baja-obra">Elemento que se da de baja *</label>
          <select id="wp-baja-obra" required>
            <option value="">-- Selecciona una obra, ejemplar o propuesta --</option>
            <optgroup label="── OBRAS Y EJEMPLARES DEL CATÁLOGO ──">${librosOptions}</optgroup>
            <optgroup label="── PROPUESTAS COMUNITARIAS ──">${propuestasOptions}</optgroup>
          </select>
        </div>
        <div class="wp-form-group">
          <label for="wp-baja-tipo">Causa tipificada de la retirada *</label>
          <select id="wp-baja-tipo">
            <option value="Deterioro / rotura">Deterioro físico o desgaste grave de páginas/lomo</option>
            <option value="Extravío">Extravío o pérdida</option>
            <option value="Descatalogado">Descatalogado o sustitución por nueva edición</option>
            <option value="Descarte de asamblea">Descarte o rechazo en asamblea comunitaria</option>
          </select>
        </div>
        <div class="wp-form-group">
          <label for="wp-baja-motivo">Motivo justificado detallado *</label>
          <textarea id="wp-baja-motivo" required rows="3" placeholder="Explica detalladamente la razón de la baja. Se registrará de forma permanente en el historial de bajas de la sede..."></textarea>
        </div>
        <div class="wp-modal-footer">
          <button type="button" class="btn-wp-cancel" onclick="document.getElementById('wp-modal-close').click()">Cancelar</button>
          <button type="submit" class="btn-wp-submit" style="background:#ef4444;">🗑 Confirmar registro de baja</button>
        </div>
      </form>
    `;
    openWpModal("🗑 Solicitar baja o retirada de una obra", html);

    document.getElementById("wp-form-baja")?.addEventListener("submit", (e) => {
      e.preventDefault();
      const obra = document.getElementById("wp-baja-obra").value;
      const tipo = document.getElementById("wp-baja-tipo").value;
      const motivo = document.getElementById("wp-baja-motivo").value.trim();

      executeWordPressOperation({
        tipo: "BAJA",
        datos: { obra, tipo, motivo, solicitante: session.user }
      });
    });
  }

  // 5. Formulario: Solicitar Préstamo
  function renderFormPrestamo(preselectedEjemplarId = null, preselectedBookId = null) {
    const session = getActiveSession();
    const data = getData();
    const ejemplares = data.ejemplares || [];

    // Si viene preseleccionado un libro o un ejemplar específico, acotar al libro correspondiente
    let targetBookId = preselectedBookId;
    if (!targetBookId && preselectedEjemplarId) {
      const foundEj = ejemplares.find((e) => e.id === preselectedEjemplarId);
      if (foundEj) {
        targetBookId = foundEj.bibliografico;
      }
    }

    // Filtrar ejemplares disponibles: si hay obra concreta asociada, mostrar ÚNICAMENTE los de esa obra
    let ejemplaresDisponibles = ejemplares.filter((e) => (e.estado || "").toLowerCase().includes("disponible"));
    let targetBook = null;

    if (targetBookId) {
      const obraCandidates = data.libros || [];
      targetBook = obraCandidates.find((b) => b.id === targetBookId);
      ejemplaresDisponibles = ejemplaresDisponibles.filter((e) => e.bibliografico === targetBookId);
    }

    const opciones = ejemplaresDisponibles.length
      ? ejemplaresDisponibles.map((e) =>
          `<option value="${esc(e.id)}" ${e.id === preselectedEjemplarId ? "selected" : ""}>${esc(e.id)} — ${esc(e.titulo)}${copyIsbnLabel(e)} (📍 ${esc(e.ubicacion)})</option>`
        ).join("")
      : (targetBook 
          ? `<option value="">⚠️ No hay copias disponibles de "${esc(targetBook.titulo)}" actualmente</option>`
          : '<option value="">⚠️ No hay ningún ejemplar disponible actualmente</option>');

    const today = new Date().toISOString().slice(0, 10);
    const isModOrAdmin = session.isAdmin || session.isModerator || session.role === "admin" || session.role === "moderador";
    const html = `
      <form id="wp-form-prestamo" class="wp-form">
        ${targetBook ? `
          <div class="wp-form-group" style="background:var(--card-subtle, #f0fdf4); border:1px solid #bbf7d0; padding:10px 12px; border-radius:8px;">
            <div style="font-size:11px; font-weight:700; color:#15803d; text-transform:uppercase; margin-bottom:2px;">📖 Obra seleccionada</div>
            <div style="font-size:14px; font-weight:700; color:var(--ink, #1e293b);">${esc(targetBook.titulo)}</div>
            <div style="font-size:12px; color:var(--muted, #64748b);">${esc(targetBook.autor || '')} · Código: <code>${esc(targetBook.id)}</code></div>
          </div>
        ` : ''}
        <div class="wp-form-group">
          <label for="wp-pr-socio">Socio prestatario *</label>
          ${isModOrAdmin ? `
            ${renderUsuariosSelectHtml("wp-pr-socio", session.user, true, window.VEJ_CONFIG?.userId)}
            <small style="color:var(--muted, #64748b); font-size:11px; margin-top:4px; display:block;">🛡️ Como moderador/administrador puedes registrar el préstamo en nombre de un socio activo.</small>
          ` : `
            <div class="wp-user-chip">👤 <strong class="wp-current-user-display">${esc(session.user)}</strong> <span style="margin-left:auto; font-size:11px; color:#3b82f6;">Alias registrado</span></div>
            <input type="hidden" id="wp-pr-socio" value="${esc(session.user)}">
          `}
        </div>
        <div class="wp-form-group">
          <label for="wp-pr-ejemplar">Ejemplar físico a retirar en la sede *</label>
          <select id="wp-pr-ejemplar" required ${ejemplaresDisponibles.length === 0 ? "disabled" : ""}>${opciones}</select>
          ${targetBook ? `<small style="color:var(--muted, #64748b); font-size:11px; margin-top:4px; display:block;">ℹ️ Solo se muestran las copias físicas disponibles correspondientes a esta obra.</small>` : ''}
        </div>
        <div class="wp-form-row">
          <div class="wp-form-group">
            <label for="wp-pr-fecha">Fecha de recogida en sede</label>
            <input type="date" id="wp-pr-fecha" value="${today}" required>
          </div>
          <div class="wp-form-group">
            <label for="wp-pr-duracion">Plazo de lectura previsto</label>
            <select id="wp-pr-duracion">
              <option value="15">15 días</option>
              <option value="30" selected>30 días (1 mes estándar)</option>
              <option value="45">45 días (Obras extensas / sagas)</option>
            </select>
          </div>
        </div>
        <div class="wp-modal-footer">
          <button type="button" class="btn-wp-cancel" onclick="document.getElementById('wp-modal-close').click()">Cancelar</button>
          <button type="submit" class="btn-wp-submit" ${ejemplaresDisponibles.length === 0 ? 'disabled style="opacity:0.6;"' : ""}>📖 Confirmar solicitud de préstamo</button>
        </div>
      </form>
    `;
    openWpModal("📖 Solicitar préstamo de ejemplar", html);

    document.getElementById("wp-form-prestamo")?.addEventListener("submit", (e) => {
      e.preventDefault();
      const ejemplar = document.getElementById("wp-pr-ejemplar").value;
      const userId = isModOrAdmin ? Number(document.getElementById("wp-pr-socio").value) : null;
      if (isModOrAdmin && !userId) return;
      const fecha = document.getElementById("wp-pr-fecha").value;
      const duracion = parseInt(document.getElementById("wp-pr-duracion").value, 10);

      if (!ejemplar) {
        alert("⚠️ Selecciona un ejemplar disponible.");
        return;
      }

      executeWordPressOperation({
        tipo: "PRESTAMO",
        datos: { ejemplar, fecha, duracion, ...(isModOrAdmin ? { usuario_id: userId } : {}) }
      });
    });
  }

  // 6. Formulario: Devolución
  function renderFormDevolucion(preselectedEjemplarId = null, accion = null) {
    const session = getActiveSession();
    const data = getData();
    const isSocio = !session.isModerator && !session.isAdmin && session.role === "socio";
    const userPrefix = (session.user || "").toLowerCase().trim();
    const ejemplares = data.ejemplares || [];

    const candidatos = ejemplares.filter((e) => {
      const st = (e.estado || "").toLowerCase();
      const esPrestado = st.includes("prestado") || st.includes("confirmación");
      if (isSocio) {
        return esPrestado && (typeof e.mio === "boolean" ? e.mio : (e.alias || "").toLowerCase().trim() === userPrefix);
      }
      return esPrestado;
    });

    const opciones = candidatos.length
      ? candidatos.map((e) =>
          `<option value="${esc(e.id)}" ${e.id === preselectedEjemplarId ? "selected" : ""}>${esc(e.id)} — ${esc(e.titulo)}${copyIsbnLabel(e)} [${esc(e.alias || "Sin prestatario")}] (${esc(e.estado)})</option>`
        ).join("")
      : `<option value="">${isSocio ? "No tienes libros prestados pendientes de devolución" : "No hay libros prestados en este momento"}</option>`;

    const accionReal = accion || (isSocio ? "devolver" : "confirmar");
    const prestamos = data.prestamos || [];
    
    // Obtener estado reportado por el socio si el moderador está confirmando
    function getEstadoReportadoSocio(ejId) {
      const pres = prestamos.find(p => p.ejemplar === ejId && (p.estado === "pendiente_confirmacion" || p.estado === "activo"));
      return pres ? (pres.estado_entrega_socio || "bueno") : null;
    }

    const initEj = preselectedEjemplarId || (candidatos[0] ? candidatos[0].id : null);
    const initSocioEstado = accionReal === "confirmar" ? getEstadoReportadoSocio(initEj) : null;

    const html = `
      <form id="wp-form-devolucion" class="wp-form">
        <div class="wp-form-group">
          <label>${accionReal === "confirmar" ? "Moderación: Confirmación de recepción física en sede" : "Devolución de ejemplar"}</label>
          <div class="wp-user-chip">👤 <strong class="wp-current-user-display">${esc(session.user)}</strong> <span style="margin-left:auto; font-size:11px; color:${accionReal === "confirmar" ? "#0284c7" : "#15803d"};">${accionReal === "confirmar" ? "Rol Gestión" : "Socio Activo"}</span></div>
        </div>
        <div class="wp-form-group">
          <label for="wp-dev-ejemplar">Ejemplar devuelto *</label>
          <select id="wp-dev-ejemplar" required ${candidatos.length === 0 ? "disabled" : ""}>${opciones}</select>
        </div>
        ${accionReal === "confirmar" ? `
          <div id="wp-dev-socio-report-box" style="padding:10px 14px; background:#f0f9ff; border:1px solid #bae6fd; border-radius:8px; font-size:12px; margin-bottom:12px;">
            <strong style="color:#0369a1;">📋 Declaración del socio lector:</strong>
            <span id="wp-dev-socio-estado-txt" style="margin-left:4px; font-weight:700; color:#0c4a6e;">${initSocioEstado ? (initSocioEstado === "bueno" ? "Excelente / Perfecto estado" : (initSocioEstado === "regular" ? "Buen estado con signos normales" : "Deteriorado")) : "No especificado"}</span>
          </div>
          <div id="wp-dev-diff-alert" style="display:none; padding:10px 14px; background:#fef2f2; border:1px solid #f87171; border-left:4px solid #dc2626; border-radius:8px; font-size:12px; color:#991b1b; margin-bottom:12px;">
            <strong>⚠️ Atención moderador:</strong> El estado que vas a registrar difiere del declarado por el socio. Quedará registrada una nota de discrepancia en la ficha del préstamo.
          </div>
        ` : ""}
        <div class="wp-form-group">
          <label for="wp-dev-estado">${accionReal === "confirmar" ? "Verificación física del estado por moderación *" : "Estado de conservación tras la lectura *"}</label>
          <select id="wp-dev-estado">
            <option value="bueno" selected>Excelente / Perfecto estado</option>
            <option value="regular">Buen estado con signos normales de uso</option>
            <option value="deteriorado">Deteriorado (precisa reparación de lomo o cubierta)</option>
          </select>
        </div>
        <div class="wp-modal-footer">
          <button type="button" class="btn-wp-cancel" onclick="document.getElementById('wp-modal-close').click()">Cancelar</button>
          <button type="submit" class="btn-wp-submit" style="background:${accionReal === "confirmar" ? "#0284c7" : "#15803d"};">
            ${accionReal === "confirmar" ? "📋 Confirmar recepción y dejar Disponible" : "🔄 Entregar libro en sede"}
          </button>
        </div>
      </form>
    `;
    openWpModal(accionReal === "confirmar" ? "📋 Confirmar recepción de libro físico" : "🔄 Devolver libro a la biblioteca", html);

    if (accionReal === "confirmar") {
      const selectEj = document.getElementById("wp-dev-ejemplar");
      const selectEst = document.getElementById("wp-dev-estado");
      const diffAlert = document.getElementById("wp-dev-diff-alert");
      const txtSocio = document.getElementById("wp-dev-socio-estado-txt");

      const checkDiff = () => {
        const curEj = selectEj ? selectEj.value : null;
        const socioEst = getEstadoReportadoSocio(curEj);
        if (txtSocio) {
          txtSocio.textContent = socioEst ? (socioEst === "bueno" ? "Excelente / Perfecto estado" : (socioEst === "regular" ? "Buen estado con signos normales" : "Deteriorado")) : "No especificado";
        }
        if (diffAlert && selectEst) {
          const modEst = selectEst.value;
          const hasDiff = socioEst && modEst !== socioEst;
          diffAlert.style.display = hasDiff ? "block" : "none";
        }
      };

      selectEj?.addEventListener("change", checkDiff);
      selectEst?.addEventListener("change", checkDiff);
      checkDiff();
    }

    document.getElementById("wp-form-devolucion")?.addEventListener("submit", (e) => {
      e.preventDefault();
      const ejemplar = document.getElementById("wp-dev-ejemplar").value;
      const estado = document.getElementById("wp-dev-estado").value;
      if (!ejemplar) return;

      executeWordPressOperation({
        tipo: "DEVOLUCION",
        datos: { ejemplar, estado_fisico: estado, socio: session.user, receptor: session.user, accion: accionReal }
      });
    });
  }

  // 7. Formulario: Editar Obra
  function renderFormEditarObra(codigoObra) {
    const session = getActiveSession();
    const data = getData();
    const obra = (data.libros || []).find((b) => b.id === codigoObra);
    if (!obra) {
      alert("⚠️ No se ha encontrado la obra a editar.");
      return;
    }

    const catOptions = [...new Set([obra.categoria,...categoriasOficiales].filter(Boolean))].map((c) =>
      `<option value="${esc(c)}" ${c === obra.categoria ? "selected" : ""}>${esc(c)}</option>`
    ).join("");

    const html = `
      <form id="wp-form-editar-obra" class="wp-form">
        <div class="wp-form-group">
          <label>Gestión de Catálogo (Rol: ${esc(String(session.role || '').toUpperCase())})</label>
          <div class="wp-user-chip">👤 <strong class="wp-current-user-display">${esc(session.user)}</strong> <span style="margin-left:auto; font-size:11px; color:#0284c7;">Permiso de edición</span></div>
        </div>
        <div class="wp-form-group">
          <label for="wp-ed-titulo">Título de la obra *</label>
          <input type="text" id="wp-ed-titulo" value="${esc(obra.titulo)}" required>
        </div>
        <div class="wp-form-row">
          <div class="wp-form-group">
            <label for="wp-ed-autor">Autor / Creador *</label>
            <input type="text" id="wp-ed-autor" value="${esc(obra.autor)}" required>
          </div>
          <div class="wp-form-group">
            <label for="wp-ed-categoria">Categoría</label>
            <select id="wp-ed-categoria">${catOptions}</select>
          </div>
        </div>
        <div class="wp-form-row">
          <div class="wp-form-group">
            <label for="wp-ed-saga">Saga / Universo</label>
            <input type="text" id="wp-ed-saga" value="${esc(obra.saga || '')}">
          </div>
          <div class="wp-form-group">
            <label for="wp-ed-editorial">Editorial</label>
            <input type="text" id="wp-ed-editorial" value="${esc(obra.editorial || '')}">
          </div>
        </div>
        <div class="wp-form-row">
          <div class="wp-form-group">
            <label for="wp-ed-isbn">ISBN del catálogo</label>
            <input type="text" id="wp-ed-isbn" value="${esc(obra.isbn || '')}">
            <small>Modificarlo no cambia el ISBN de los ejemplares.</small>
          </div>
          <div class="wp-form-group">
            <label for="wp-ed-anio">Año de publicación</label>
            <input type="number" id="wp-ed-anio" min="1" max="9999" value="${esc(obra.anio || '')}">
          </div>
        </div>
        <div class="wp-form-group">
          <label for="wp-ed-paginas">Páginas</label>
          <input type="number" id="wp-ed-paginas" min="1" max="999999" value="${esc(obra.paginas || '')}">
        </div>
        ${extraBookFields("wp-ed",obra)}
        <div class="wp-form-group">
          <label for="wp-ed-imagen">URL de la Portada</label>
          <input type="url" id="wp-ed-imagen" value="${esc(obra.imagen || '')}">
        </div>
        <div class="wp-form-group">
          <label for="wp-ed-sinopsis">Sinopsis</label>
          <textarea id="wp-ed-sinopsis" rows="3">${esc(obra.sinopsis || '')}</textarea>
        </div>
        <div class="wp-modal-footer">
          <button type="button" class="btn-wp-cancel" onclick="document.getElementById('wp-modal-close').click()">Cancelar</button>
          <button type="submit" class="btn-wp-submit" style="background:#0284c7;">💾 Guardar cambios de la obra</button>
        </div>
      </form>
    `;
    openWpModal(`✏️ Editar Ficha de Catálogo (${obra.id})`, html);

    document.getElementById("wp-form-editar-obra")?.addEventListener("submit", (e) => {
      e.preventDefault();
      if (!validOptionalIsbn(document.getElementById("wp-ed-isbn"))) return;
      executeWordPressOperation({
        tipo: "EDITAR_OBRA",
        datos: {
          codigo: obra.id,
          titulo: document.getElementById("wp-ed-titulo").value.trim(),
          autor: document.getElementById("wp-ed-autor").value.trim(),
          categoria: document.getElementById("wp-ed-categoria").value,
          saga: document.getElementById("wp-ed-saga").value.trim(),
          editorial: document.getElementById("wp-ed-editorial").value.trim(),
          isbn: document.getElementById("wp-ed-isbn").value.trim(),
          anio: document.getElementById("wp-ed-anio").value,
          paginas: document.getElementById("wp-ed-paginas").value, ...extraBookValues("wp-ed"),
          imagen: document.getElementById("wp-ed-imagen").value.trim(),
          sinopsis: document.getElementById("wp-ed-sinopsis").value.trim(),
          editor: session.user
        }
      });
    });
  }

  // 8. Formulario: Editar Ejemplar
  function copyIsbnField(prefix, value) {
    return `<div class="wp-form-group">
      <label for="${prefix}-isbn">ISBN de este ejemplar (opcional)</label>
      <input type="text" id="${prefix}-isbn" maxlength="30" value="${esc(value || '')}" placeholder="ISBN-10 o ISBN-13">
      <small>Comprueba la edición o deja el campo vacío. El ISBN del catálogo se mantiene.</small>
    </div>`;
  }

  function copyIsbnLabel(copy) {
    return copy?.isbn ? ` · ISBN ${esc(copy.isbn)}` : "";
  }

  function renderFormEditarEjemplar(codigoEjemplar) {
    const session = getActiveSession();
    const data = getData();
    const ej = (data.ejemplares || []).find((c) => c.id === codigoEjemplar);
    if (!ej) {
      alert("⚠️ No se ha encontrado el ejemplar a editar.");
      return;
    }

    const html = `
      <form id="wp-form-editar-ejemplar" class="wp-form">
        <div class="wp-form-group">
          <label>Gestión de Ejemplar Físico (Rol: ${esc(String(session.role || '').toUpperCase())})</label>
          <div class="wp-user-chip">👤 <strong class="wp-current-user-display">${esc(session.user)}</strong> <span style="margin-left:auto; font-size:11px; color:#0284c7;">Permiso de edición</span></div>
        </div>
        <div class="wp-form-group">
          <label>Obra asociada</label>
          <input type="text" value="${esc(ej.titulo)} (${esc(ej.bibliografico)})" disabled style="background:#f1f5f9;">
        </div>
        ${copyIsbnField("wp-ej", ej.isbn)}
        <div class="wp-form-group">
          <label for="wp-ej-ubicacion">Ubicación en sede *</label>
          ${renderUbicacionSelectHtml("wp-ej-ubicacion", ej.ubicacion || "Estantería General")}
        </div>
        ${copyFields("wp-ej", ej)}
        <div class="wp-modal-footer">
          <button type="button" class="btn-wp-cancel" onclick="document.getElementById('wp-modal-close').click()">Cancelar</button>
          <button type="submit" class="btn-wp-submit" style="background:#0284c7;">💾 Actualizar ejemplar</button>
        </div>
      </form>
    `;
    openWpModal(`✏️ Editar Ejemplar Físico (${ej.id})`, html);

    document.getElementById("wp-form-editar-ejemplar")?.addEventListener("submit", (e) => {
      e.preventDefault();
      const isbn = document.getElementById("wp-ej-isbn");
      if (!validOptionalIsbn(isbn)) return;
      const ubicacion = getSelectedUbicacionValue("wp-ej-ubicacion");
      executeWordPressOperation({
        tipo: "EDITAR_EJEMPLAR",
        datos: { codigo: ej.id, ubicacion, isbn: isbn.value.trim(), ...copyValues("wp-ej"), editor: session.user }
      });
    });
  }

  // 9. Formulario: Nuevo Ejemplar para Obra Existente
  function renderFormNuevoEjemplar(codigoObra) {
    const session = getActiveSession();
    const data = getData();
    const obra = (data.libros || []).find((b) => b.id === codigoObra);
    if (!obra) {
      alert("⚠️ No se ha encontrado la obra para asociar ejemplar.");
      return;
    }

    const html = `
      <form id="wp-form-nuevo-ejemplar" class="wp-form">
        <div class="wp-form-group">
          <label>Añadir Ejemplar Físico Adicional</label>
          <div class="wp-user-chip">👤 <strong class="wp-current-user-display">${esc(session.user)}</strong></div>
        </div>
        <div class="wp-form-group">
          <label>Obra</label>
          <input type="text" value="${esc(obra.titulo)} (${esc(obra.id)})" disabled style="background:#f1f5f9;">
        </div>
        ${copyIsbnField("wp-newej", obra.isbn)}
        <div class="wp-form-group">
          <label for="wp-newej-ubicacion">Ubicación en sede *</label>
          ${renderUbicacionSelectHtml("wp-newej-ubicacion", "Estantería General")}
        </div>
        ${copyFields("wp-newej")}
        <div class="wp-modal-footer">
          <button type="button" class="btn-wp-cancel" onclick="document.getElementById('wp-modal-close').click()">Cancelar</button>
          <button type="submit" class="btn-wp-submit" style="background:#15803d;">➕ Crear ejemplar físico</button>
        </div>
      </form>
    `;
    openWpModal("➕ Añadir ejemplar a obra", html);

    document.getElementById("wp-form-nuevo-ejemplar")?.addEventListener("submit", (e) => {
      e.preventDefault();
      const isbn = document.getElementById("wp-newej-isbn");
      if (!validOptionalIsbn(isbn)) return;
      const ubicacion = getSelectedUbicacionValue("wp-newej-ubicacion");
      executeWordPressOperation({
        tipo: "NUEVO_EJEMPLAR",
        datos: { obra_codigo: obra.id, ubicacion, isbn: isbn.value.trim(), ...copyValues("wp-newej"), editor: session.user }
      });
    });
  }

  // 10. Formulario: Editar Préstamo Activo
  function renderFormEditarPrestamo(codigoEjemplar) {
    const session = getActiveSession();
    const data = getData();
    const prestamo = (data.prestamos || []).find((p) => p.ejemplar === codigoEjemplar && p.estado === "activo");
    if (!prestamo) {
      alert("⚠️ No hay un préstamo activo registrado para este ejemplar.");
      return;
    }

    const html = `
      <form id="wp-form-editar-prestamo" class="wp-form">
        <div class="wp-form-group">
          <label>Gestión de Préstamo (Rol: ${esc(String(session.role || '').toUpperCase())})</label>
          <div class="wp-user-chip">👤 <strong class="wp-current-user-display">${esc(session.user)}</strong> <span style="margin-left:auto; font-size:11px; color:#0284c7;">Control de prestatario</span></div>
        </div>
        <div class="wp-form-group">
          <label>Ejemplar y Título</label>
          <input type="text" value="${esc(prestamo.ejemplar)} — ${esc(prestamo.titulo)}${copyIsbnLabel(prestamo)}" disabled style="background:#f1f5f9;">
        </div>
        <div class="wp-form-group">
          <label for="wp-ep-socio">Socio prestatario activo *</label>
          ${renderUsuariosSelectHtml("wp-ep-socio", prestamo.socio_alias || "", true, prestamo.usuario_id)}
          <small style="color:var(--muted, #64748b); font-size:11px; margin-top:4px; display:block;">ℹ️ Selecciona el usuario oficial registrado en WordPress al que está asignado el préstamo.</small>
        </div>
        <div class="wp-form-row">
          <div class="wp-form-group">
            <label for="wp-ep-inicio">Fecha de inicio del préstamo *</label>
            <input type="date" id="wp-ep-inicio" value="${esc(prestamo.fecha_prestamo)}" required>
          </div>
          <div class="wp-form-group">
            <label for="wp-ep-prevista">Fecha límite de devolución *</label>
            <input type="date" id="wp-ep-prevista" value="${esc(prestamo.fecha_devolucion_prevista)}" required>
          </div>
        </div>
        <div class="wp-modal-footer">
          <button type="button" class="btn-wp-cancel" onclick="document.getElementById('wp-modal-close').click()">Cancelar</button>
          <button type="submit" class="btn-wp-submit" style="background:#0284c7;">💾 Guardar datos del préstamo</button>
        </div>
      </form>
    `;
    openWpModal(`📋 Modificar Préstamo (${codigoEjemplar})`, html);

    document.getElementById("wp-form-editar-prestamo")?.addEventListener("submit", (e) => {
      e.preventDefault();
      executeWordPressOperation({
        tipo: "EDITAR_PRESTAMO",
        datos: {
          ejemplar_codigo: codigoEjemplar,
          usuario_id: Number(document.getElementById("wp-ep-socio").value),
          fecha_prestamo: document.getElementById("wp-ep-inicio").value,
          fecha_devolucion_prevista: document.getElementById("wp-ep-prevista").value,
          editor: session.user
        }
      });
    });
  }

  // 11. Formulario: Carga Masiva CSV
  function renderFormCargaMasiva() {
    const session = getActiveSession();
    const html = `
      <form id="wp-form-carga-masiva" class="wp-form">
        <div class="wp-form-group">
          <label>Carga Masiva de Obras y Ejemplares (Rol: ${esc(String(session.role || '').toUpperCase())})</label>
          <div class="wp-user-chip">👤 <strong class="wp-current-user-display">${esc(session.user)}</strong> <span style="margin-left:auto; font-size:11px; color:#d97706;">Integración con Base de Datos</span></div>
        </div>
        <div class="wp-form-group">
          <label for="wp-bulk-destino">Destino de la carga masiva *</label>
          <select id="wp-bulk-destino">
            <option value="catalogo" selected>📚 Catálogo oficial (Crea fichas BIB-XXXX y ejemplares EJ-XXXX)</option>
            <option value="propuestas">💡 Propuestas comunitarias (Crea propuestas PROP-XXXX para asamblea)</option>
          </select>
        </div>
        <div class="wp-form-group">
          <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:6px;">
            <label for="wp-bulk-file" style="margin:0;">Selecciona un archivo CSV o pega su contenido:</label>
            <button type="button" id="btn-download-csv-template" style="background:#f59e0b; color:white; border:none; padding:4px 10px; border-radius:6px; font-size:11px; font-weight:700; cursor:pointer;">
              📄 Descargar plantilla CSV
            </button>
          </div>
          <small>En catálogo puedes indicar Disponible, En reparación o Extraviado en la columna estado. Para prestar una copia, selecciona al socio desde la ficha.</small>
          <input type="file" id="wp-bulk-file" accept=".csv,text/csv,text/plain" style="margin-bottom:8px;">
          <textarea id="wp-bulk-preview" rows="8" placeholder="titulo,autor,categoria,saga,volumen,isbn,editorial,ejemplares,ubicacion,sinopsis,motivo,estado,estado_conservacion,notas_conservacion\nElantris,Brandon Sanderson,Fantasía,Cosmere,1,9788466657662,Nova,1,Estantería Fantasía,Ciudad de los dioses,..."></textarea>
        </div>
        <div class="wp-modal-footer">
          <button type="button" class="btn-wp-cancel" onclick="document.getElementById('wp-modal-close').click()">Cancelar</button>
          <button type="submit" class="btn-wp-submit" style="background:#d97706;">🚀 Iniciar Carga Masiva</button>
        </div>
      </form>
    `;
    openWpModal("📁 Carga Masiva desde CSV", html);

    document.getElementById("btn-download-csv-template")?.addEventListener("click", () => {
      const templateContent = `titulo,autor,categoria,saga,volumen,isbn,editorial,ejemplares,ubicacion,sinopsis,motivo,estado,estado_conservacion,notas_conservacion\nElantris,Brandon Sanderson,Fantasía,Cosmere,1,9788466657662,Nova,2,Estantería Fantasía,"Historia de la ciudad de Elantris y sus maldiciones.","Fantasía autoconclusiva ideal para iniciar el Cosmere.",Disponible,bueno,\nFundación,Isaac Asimov,Ciencia ficción,Trilogía de la Fundación,1,9788497599245,DeBolsillo,1,Estantería CiFi,"Psicohistoria y el declive del Imperio Galáctico.","Un clásico esencial de la ciencia ficción para la sede.",Disponible,bueno,`;
      const blob = new Blob(["\uFEFF" + templateContent], { type: "text/csv;charset=utf-8;" });
      const url = URL.createObjectURL(blob);
      const a = document.createElement("a");
      a.href = url;
      a.download = "plantilla_carga_masiva_biblioteca.csv";
      document.body.appendChild(a);
      a.click();
      document.body.removeChild(a);
      URL.revokeObjectURL(url);
    });document.getElementById("wp-bulk-file")?.addEventListener("change", (e) => {
      const file = e.target.files[0];
      if (file) {
        const reader = new FileReader();
        reader.onload = (evt) => {
          document.getElementById("wp-bulk-preview").value = evt.target.result;
        };
        reader.readAsText(file, "UTF-8");
      }
    });

    document.getElementById("wp-form-carga-masiva")?.addEventListener("submit", (e) => {
      e.preventDefault();
      const rawText = document.getElementById("wp-bulk-preview").value.trim();
      const destino = document.getElementById("wp-bulk-destino").value;

      if (!rawText) {
        alert("⚠️ Por favor selecciona un archivo CSV o pega el contenido en el cuadro de texto.");
        return;
      }

      // Mantener intactos el ISBN y las columnas tras títulos o autores con comas.
      const delimiter = rawText.split(/\r?\n/,1)[0].includes(";") ? ";" : ",";
      const rows = [];
      let row = [], cell = "", quoted = false;
      for (let i=0; i<=rawText.length; i++) {
        const c = rawText[i] ?? "\n";
        if (c === '"') {
          if (quoted && rawText[i+1] === '"') { cell += '"'; i++; }
          else if (quoted || !cell.trim()) quoted = !quoted;
          else cell += c;
        } else if (!quoted && (c === delimiter || c === "\n" || c === "\r")) {
          row.push(cell.trim());
          cell = "";
          if (c !== delimiter) {
            if (row.some(Boolean)) rows.push(row);
            row = [];
          }
        } else cell += c;
      }
      if (quoted || rows.length < 2) {
        alert("Revisa las comillas del CSV y comprueba que haya cabecera y datos.");
        return;
      }
      const headers = rows.shift().map(h => h.toLowerCase());
      if (rows.some(values => values.length > headers.length)) {
        alert("Hay filas con columnas de más. Pon entre comillas los textos que incluyan el separador.");
        return;
      }
      const filas = rows.map(values => Object.fromEntries(headers.map((h,i) => [h, values[i] || ""])));

      if (filas.length === 0) {
        alert("⚠️ El archivo no contiene filas de datos para procesar.");
        return;
      }

      executeWordPressOperation({
        tipo: "CARGA_MASIVA",
        datos: { filas, destino, editor: session.user }
      });
    });
  }

  // 12. Formulario: Crear/Editar Iniciativa
  function renderFormIniciativa(codigo = null) {
    const session = getActiveSession();
    const data = getData();
    const iniciativas = data.iniciativas || [];
    const isEdit = !!codigo;
    const ini = isEdit ? iniciativas.find((i) => i.codigo === codigo) : null;

    if (isEdit && !ini) {
      alert("⚠️ No se ha encontrado la iniciativa a editar.");
      return;
    }

    const objetivosText = ini && Array.isArray(ini.objetivos) ? ini.objetivos.join("\n") : "";

    const html = `
      <form id="wp-form-iniciativa" class="wp-form">
        <div class="wp-form-group">
          <label>${isEdit ? 'Editar Iniciativa: ' + esc(ini.codigo) : 'Nueva Iniciativa de la Asociación'} (Rol: ${esc(String(session.role || '').toUpperCase())})</label>
          <div class="wp-user-chip">👤 <strong class="wp-current-user-display">${esc(session.user)}</strong> <span style="margin-left:auto; font-size:11px; color:#10b981;">Roadmap Comunitario</span></div>
        </div>
        <div class="wp-form-group">
          <label for="wp-ini-titulo">Título de la iniciativa *</label>
          <input type="text" id="wp-ini-titulo" value="${esc(ini?.titulo || '')}" required placeholder="Ej. 🎲 Ludoteca en Sede, 🎬 Cineclub...">
        </div>
        <div class="wp-form-row">
          <div class="wp-form-group">
            <label for="wp-ini-categoria">Categoría / Área *</label>
            <input type="text" id="wp-ini-categoria" value="${esc(ini?.categoria || 'Lúdica y Juegos')}" required placeholder="Ej. Lúdica y Juegos, Cultural...">
          </div>
          <div class="wp-form-group">
            <label for="wp-ini-estado">Fase actual del proyecto *</label>
            <select id="wp-ini-estado">
              <option value="estudio" ${ini?.estado === 'estudio' ? 'selected' : ''}>💡 En estudio (debate comunitario)</option>
              <option value="planificacion" ${ini?.estado === 'planificacion' || !ini ? 'selected' : ''}>📋 En planificación (preparando recursos)</option>
              <option value="en_marcha" ${ini?.estado === 'en_marcha' ? 'selected' : ''}>🚀 En marcha / Piloto activo</option>
              <option value="consolidada" ${ini?.estado === 'consolidada' ? 'selected' : ''}>✅ Consolidada en sede</option>
            </select>
          </div>
        </div>
        <div class="wp-form-row">
          <div class="wp-form-group">
            <label for="wp-ini-responsable">Comisión o Socio responsable</label>
            <input type="text" id="wp-ini-responsable" value="${esc(ini?.responsable || '')}" placeholder="Ej. Comisión de Juegos, Comisión Cultural...">
          </div>
          <div class="wp-form-group">
            <label for="wp-ini-color">Color temático (Hexadecimal)</label>
            <input type="text" id="wp-ini-color" value="${esc(ini?.color_borde || '#10b981')}" placeholder="#10b981">
          </div>
        </div>
        <div class="wp-form-group">
          <label for="wp-ini-descripcion">Descripción y propósito del proyecto *</label>
          <textarea id="wp-ini-descripcion" required rows="3" placeholder="Resume en qué consiste la iniciativa y cómo beneficia a los socios...">${esc(ini?.descripcion || '')}</textarea>
        </div>
        <div class="wp-form-group">
          <label for="wp-ini-objetivos">Líneas de acción / Objetivos conseguidos (un punto por línea)</label>
          <textarea id="wp-ini-objetivos" rows="3" placeholder="Objetivo 1\nObjetivo 2\nObjetivo 3">${esc(objetivosText)}</textarea>
        </div>
        <div class="wp-modal-footer">
          <button type="button" class="btn-wp-cancel" onclick="document.getElementById('wp-modal-close').click()">Cancelar</button>
          <button type="submit" class="btn-wp-submit" style="background:#10b981;">💾 Guardar Iniciativa en BBDD</button>
        </div>
      </form>
    `;
    openWpModal(isEdit ? "✏️ Editar Iniciativa Comunitaria" : "✨ + Nueva Iniciativa para la Sede", html);

    document.getElementById("wp-form-iniciativa")?.addEventListener("submit", (e) => {
      e.preventDefault();
      const rawObj = document.getElementById("wp-ini-objetivos").value.split("\n").map((s) => s.trim()).filter(Boolean);
      executeWordPressOperation({
        tipo: "GUARDAR_INICIATIVA",
        datos: {
          codigo: ini?.codigo || null,
          titulo: document.getElementById("wp-ini-titulo").value.trim(),
          categoria: document.getElementById("wp-ini-categoria").value.trim(),
          estado: document.getElementById("wp-ini-estado").value,
          responsable: document.getElementById("wp-ini-responsable").value.trim(),
          color_borde: document.getElementById("wp-ini-color").value.trim() || "#10b981",
          descripcion: document.getElementById("wp-ini-descripcion").value.trim(),
          objetivos: rawObj,
          editor: session.user
        }
      });
    });
  }

  // Motor centralizado de envío de operaciones REST
  function executeWordPressOperation(payload) {
    const modalBody = document.getElementById("wp-modal-body");
    if (!modalBody) return;

    modalBody.innerHTML = `
      <div style="text-align:center; padding: 24px 0;">
        <div style="font-size:2rem; margin-bottom:12px;">⏳</div>
        <p style="font-size:15px; color:#1e293b; margin:0;"><strong>Guardando operación en la base de datos...</strong></p>
        <p style="font-size:12px; color:#64748b; margin:4px 0 0;">Conectando con WordPress REST API...</p>
      </div>
    `;

    const session = getActiveSession();
    const base = session.apiUrl.replace(/\/+$/, "");
    let endpoint = "";
    let reqBody = {};

    if (payload.tipo === "PROPUESTA") {
      endpoint = "/propuestas";
      reqBody = payload.datos;
    } else if (payload.tipo === "EDITAR_PROPUESTA") {
      endpoint = "/propuestas/editar";
      reqBody = payload.datos;
    } else if (payload.tipo === "CAMBIO_ESTADO") {
      endpoint = "/propuestas/cambiar-estado";
      reqBody = payload.datos;
    } else if (payload.tipo === "PRESTAMO") {
      endpoint = "/prestamos";
      reqBody = payload.datos;
    } else if (payload.tipo === "DEVOLUCION") {
      endpoint = "/devoluciones";
      reqBody = payload.datos;
    } else if (payload.tipo === "ADQUISICION") {
      endpoint = "/adquisiciones";
      reqBody = payload.datos;
    } else if (payload.tipo === "BAJA") {
      endpoint = "/bajas";
      reqBody = payload.datos;
    } else if (payload.tipo === "RESENA") {
      endpoint = "/resenas";
      reqBody = payload.datos;
    } else if (payload.tipo === "EDITAR_OBRA") {
      endpoint = "/obras/editar";
      reqBody = payload.datos;
    } else if (payload.tipo === "EDITAR_EJEMPLAR") {
      endpoint = "/ejemplares/editar";
      reqBody = payload.datos;
    } else if (payload.tipo === "NUEVO_EJEMPLAR") {
      endpoint = "/ejemplares/nuevo";
      reqBody = payload.datos;
    } else if (payload.tipo === "EDITAR_PRESTAMO") {
      endpoint = "/prestamos/editar";
      reqBody = payload.datos;
    } else if (payload.tipo === "CARGA_MASIVA") {
      endpoint = "/carga-masiva";
      reqBody = payload.datos;
    } else if (payload.tipo === "GUARDAR_INICIATIVA") {
      endpoint = "/iniciativas/guardar";
      reqBody = payload.datos;
    }

    const headers = { "Content-Type": "application/json" };
    if (session.nonce) {
      headers["X-WP-Nonce"] = session.nonce;
    }

    fetch(`${base}${endpoint}`, {
      method: "POST",
      headers: headers,
      body: JSON.stringify(reqBody)
    })
      .then((r) => r.json().then((data) => ({ status: r.status, ok: r.ok, body: data })))
      .then(({ status, ok, body }) => {
        if (!ok) {
          throw new Error(body.error || body.message || "La solicitud fue rechazada por el servidor.");
        }

        const showProposal = ["PROPUESTA", "EDITAR_PROPUESTA"].includes(payload.tipo) && body.success === true && body.id && window.VEJ_SHOW_PROPOSAL;
        if (showProposal) showProposal(body.id);
        const msg = body.mensaje || body.success || "Operación procesada con éxito";
        const erroresList = body.errores && body.errores.length ? body.errores : [];

        modalBody.innerHTML = `
          <div class="wp-success-box" style="background:#f0fdf4; border:1px solid #86efac; border-radius:10px; padding:20px; text-align:center;">
            <div style="font-size:2.2rem; margin-bottom:8px;">✅</div>
            <h3 style="color:#15803d; margin:0 0 8px; font-size:18px;">¡Operación guardada en base de datos!</h3>
            <p style="color:#166534; font-size:14px; margin:0 0 16px;">${esc(msg)}</p>

            ${
              erroresList.length
                ? `
              <div style="text-align:left; background:#fffbeb; border:1px solid #fde68a; border-radius:8px; padding:12px; margin-bottom:16px; max-height:160px; overflow-y:auto; font-size:12px;">
                <strong style="color:#b45309;">⚠️ Incidencias registradas durante la carga:</strong>
                <ul style="margin:6px 0 0; padding-left:18px; color:#92400e;">
                  ${erroresList.map((err) => `<li>${esc(err)}</li>`).join("")}
                </ul>
              </div>
            `
                : ""
            }

            <button type="button" class="btn-wp-submit" id="btn-wp-success-reload" style="background:#15803d; padding:10px 24px; font-size:14px;">
              ${showProposal ? "Ver propuestas" : "🔄 Recargar vista para ver cambios"}
            </button>
          </div>
        `;

        document.getElementById("btn-wp-success-reload")?.addEventListener("click", () => {
          closeWpModal();
          if (!showProposal) window.location.reload();
        });
      })
      .catch((err) => {
        modalBody.innerHTML = `
          <div class="wp-error-box" style="background:#fef2f2; border:1px solid #fca5a5; border-radius:10px; padding:20px; text-align:center;">
            <div style="font-size:2.2rem; margin-bottom:8px;">❌</div>
            <h3 style="color:#b91c1c; margin:0 0 8px; font-size:18px;">No se pudo completar la operación</h3>
            <p style="color:#991b1b; font-size:13px; margin:0 0 16px;">${esc(err.message)}</p>
            <button type="button" class="btn-wp-cancel" onclick="document.getElementById('wp-modal-close').click();">Cerrar</button>
          </div>
        `;
      });
  }

  // Barra de herramientas contextual integrada en el shortcode
  function setupActionsToolbar() {
    const session = getActiveSession();
    const isModOrAdmin = session.isModerator || session.isAdmin || session.role === "moderador" || session.role === "admin";

    // Refrescar visibilidad de botones de moderador en la vista (ej. + Nueva Iniciativa)
    if (window.VEJ_RENDER_INICIATIVAS) {
      window.VEJ_RENDER_INICIATIVAS();
    }

    // Configurar badge de usuario en sub-barra
    const userBadge = document.getElementById("vej-user-badge");
    if (userBadge) {
      const roleLabel = isModOrAdmin ? (session.isAdmin ? "Administrador" : "Moderador") : "Socio Lector";
      userBadge.innerHTML = `👤 Conectado como: <strong>${esc(session.user)}</strong> <span style="font-size:11px; color:#64748b; background:var(--card, #fff); padding:2px 8px; border-radius:4px; border:1px solid var(--line, #cbd5e1); margin-left:4px;">${roleLabel}</span>`;
    }

    // Inyectar botones según rol
    const adminActionsContainer = document.getElementById("vej-admin-actions");
    if (adminActionsContainer) {
      const isAdminUser = session.isAdmin || session.role === "admin";
      adminActionsContainer.innerHTML = `
        <button class="btn-wp-form" id="btn-open-form-propuesta" style="padding:6px 12px; font-size:12px; font-weight:700; border-radius:6px; cursor:pointer;">✨ Proponer obra</button>
        <button class="btn-wp-form" id="btn-open-form-prestamo" style="padding:6px 12px; font-size:12px; font-weight:700; border-radius:6px; cursor:pointer;">📖 Solicitar préstamo</button>
        ${
          isModOrAdmin
            ? `
          <button class="btn-wp-form" id="btn-open-form-devolucion" style="background:#0891b2; color:white; border:none; padding:6px 12px; font-size:12px; font-weight:700; border-radius:6px; cursor:pointer;">🔄 Devolución</button>
          <button class="btn-wp-form" id="btn-open-form-estado" style="background:#0284c7; color:white; border:none; padding:6px 12px; font-size:12px; font-weight:700; border-radius:6px; cursor:pointer;">🔄 Estado</button>
          <button class="btn-wp-form" id="btn-open-form-adquirir" style="background:#15803d; color:white; border:none; padding:6px 12px; font-size:12px; font-weight:700; border-radius:6px; cursor:pointer;">🛒 Adquirir</button>
          <button class="btn-wp-form" id="btn-open-form-carga-masiva" style="background:#d97706; color:white; border:none; padding:6px 12px; font-size:12px; font-weight:700; border-radius:6px; cursor:pointer;" title="Carga masiva por archivo CSV a Catálogo o Propuestas">📁 Carga Masiva</button>
        `
            : ""
        }
        ${
          isAdminUser
            ? `
          <button class="btn-wp-form btn-wp-baja" id="btn-open-form-baja" style="background:#ef4444; color:white; border:none; padding:6px 12px; font-size:12px; font-weight:700; border-radius:6px; cursor:pointer;" title="Función exclusiva de Administrador">🗑 Baja</button>
        `
            : ""
        }
      `;

      document.getElementById("btn-open-form-propuesta")?.addEventListener("click", renderFormPropuesta);
      document.getElementById("btn-open-form-prestamo")?.addEventListener("click", renderFormPrestamo);
      if (isModOrAdmin) {
        document.getElementById("btn-open-form-devolucion")?.addEventListener("click", () => renderFormDevolucion(null, "confirmar"));
        document.getElementById("btn-open-form-estado")?.addEventListener("click", () => renderFormEstado());
        document.getElementById("btn-open-form-adquirir")?.addEventListener("click", () => renderFormAdquirir());
        document.getElementById("btn-open-form-carga-masiva")?.addEventListener("click", renderFormCargaMasiva);
      }
      if (session.isAdmin) {
        document.getElementById("btn-open-form-baja")?.addEventListener("click", renderFormBaja);
      }
    }
  }

  // Publicar funciones en window para que biblioteca.js las invoque directamente
  window.VEJ_SIMULATE_ISSUE = executeWordPressOperation;
  window.VEJ_OPEN_FORM_EDITAR_PROPUESTA = renderFormEditarPropuesta;
  window.VEJ_OPEN_FORM_PROPUESTA = renderFormPropuesta;
  window.VEJ_OPEN_FORM_PRESTAMO = renderFormPrestamo;
  window.VEJ_OPEN_FORM_DEVOLUCION = renderFormDevolucion;
  window.VEJ_OPEN_FORM_ESTADO = renderFormEstado;
  window.VEJ_OPEN_FORM_ADQUIRIR = renderFormAdquirir;
  window.VEJ_OPEN_FORM_BAJA = renderFormBaja;
  window.VEJ_OPEN_FORM_EDITAR_OBRA = renderFormEditarObra;
  window.VEJ_OPEN_FORM_EDITAR_EJEMPLAR = renderFormEditarEjemplar;
  window.VEJ_OPEN_FORM_NUEVO_EJEMPLAR = renderFormNuevoEjemplar;
  window.VEJ_OPEN_FORM_EDITAR_PRESTAMO = renderFormEditarPrestamo;
  window.VEJ_OPEN_FORM_CARGA_MASIVA = renderFormCargaMasiva;
  window.VEJ_OPEN_FORM_INICIATIVA = renderFormIniciativa;

  // Inicializar al cargar el DOM
  if (document.readyState === "loading") {
    document.addEventListener("DOMContentLoaded", () => {
      injectWpModal();
      setupActionsToolbar();
    });
  } else {
    injectWpModal();
    setupActionsToolbar();
  }
})();