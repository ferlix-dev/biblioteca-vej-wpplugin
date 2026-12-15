(() => {
  // Obtener sesión activa unificada
  function getSession() {
    if (typeof VEJ_CONFIG !== "undefined" && VEJ_CONFIG.isLoggedIn) {
      return {
        user: VEJ_CONFIG.userAlias || "Socio",
        role: VEJ_CONFIG.userRole || "socio",
        isAdmin: !!VEJ_CONFIG.isAdmin,
        isModerator: !!VEJ_CONFIG.isModerator
      };
    }
    return window.VEJ_ACTIVE_SESSION || {
      user: "Socio",
      role: "socio",
      isAdmin: false,
      isModerator: false
    };
  }

  // Sincronizar sesión activa si WordPress proporciona VEJ_CONFIG
  if (typeof VEJ_CONFIG !== "undefined" && VEJ_CONFIG.isLoggedIn) {
    window.VEJ_ACTIVE_SESSION = getSession();
  }

  const getApiEndpoint = (path) => {
    if (typeof VEJ_CONFIG !== "undefined" && VEJ_CONFIG.apiUrl) {
      return VEJ_CONFIG.apiUrl.replace(/\/+$/, "") + path;
    }
    return "/wp-json/biblioteca-vej/v1" + path;
  };

  const getApiHeaders = () => {
    const headers = { "Content-Type": "application/json" };
    if (typeof VEJ_CONFIG !== "undefined" && VEJ_CONFIG.nonce) {
      headers["X-WP-Nonce"] = VEJ_CONFIG.nonce;
    }
    return headers;
  };

  const data = window.BIBLIOTECA_DATA || {libros:[], propuestas:[], ejemplares:[]};
  const $ = id => document.getElementById(id);
  const esc = value => String(value ?? "").replace(/[&<>"']/g, c => ({"&":"&amp;","<":"&lt;",">":"&gt;",'"':"&quot;","'":"&#39;"}[c]));
  const escJs = value => esc(JSON.stringify(String(value ?? "")).slice(1, -1).replace(/'/g, "\\'"));
  const cssUrl = url => esc(`url('${String(url ?? "").replace(/['"()\\\s<>]/g, c => "%" + c.charCodeAt(0).toString(16).padStart(2, "0"))}')`);
  const safeColor = (value, fallback = "#10b981") => /^#[0-9a-fA-F]{3,8}$/.test(String(value ?? "")) ? value : fallback;

  // Sistema de reseñas comunitarias de VeJ: proceden exclusivamente de la base de datos viva
  function getStoredReviews() {
    return [];
  }

  function saveStoredReviews(revs) {
    // Las reseñas se persisten directamente en MySQL/SQLite vía REST API
  }

  let communityReviews = [];

  function getRatingForCode(code) {
    const matching = communityReviews.filter(r => r.codigo === code);
    if (!matching.length) return null;
    const sum = matching.reduce((acc, r) => acc + r.puntuacion, 0);
    return {
      promedio: (sum / matching.length).toFixed(1),
      total: matching.length,
      resenas: matching
    };
  }
  
  const statusLabel = s => ({
    pendiente: "Pendiente",
    en_revision: "En revisión",
    aceptada: "Aceptada",
    aplazada: "Aplazada",
    rechazada: "Rechazada",
    adquirida: "Adquirida",
    completo: "Completo",
    pendiente_de_completar: "Por completar",
    disponible: "Disponible",
    prestado: "Prestado"
  }[s] || String(s || "Sin estado").replaceAll("_"," "));

  const statusClass = s => ({
    pendiente: "status-pendiente",
    en_revision: "status-revision",
    aceptada: "status-aceptada",
    aplazada: "status-aplazada",
    adquirida: "status-adquirida",
    rechazada: "status-rechazada",
    disponible: "status-disponible",
    prestado: "status-prestado"
  }[s] || "status-default");

  // Paleta de colores para placeholder de portada según categoría
  function getCoverGradient(category) {
    const map = {
      "Ciencia ficción": "linear-gradient(135deg, #1d3557, #457b9d)",
      "Fantasía": "linear-gradient(135deg, #4a154b, #6b2d5c)",
      "Terror": "linear-gradient(135deg, #2b0c0c, #5c1d1d)",
      "Cómic y novela gráfica": "linear-gradient(135deg, #b85b3f, #d97736)",
      "Juegos y rol": "linear-gradient(135deg, #1b4332, #2d6a4f)",
      "Historia y mitología": "linear-gradient(135deg, #5c4d3c, #8c7355)",
      "Divulgación y ensayo": "linear-gradient(135deg, #2c3e50, #34495e)"
    };
    return map[category] || "linear-gradient(135deg, #202a35, #3a4a5b)";
  }

  // Llenar y refrescar dinámicamente categorías y sagas en catálogo y propuestas de forma conectada
  function updateCategorySelectors() {
    // 1. Catálogo: sincronización conectada
    const catSelect = $("catalog-category");
    const sagaSelect = $("catalog-saga");
    const selectedCat = (catSelect?.value || "").trim().toLowerCase();
    const selectedSaga = (sagaSelect?.value || "").trim().toLowerCase();

    // Sagas disponibles en catálogo (si hay categoría seleccionada, solo las de esa categoría)
    if (sagaSelect) {
      const booksForSagas = selectedCat 
        ? data.libros.filter(x => (x.categoria || "").trim().toLowerCase() === selectedCat)
        : data.libros;
      const catalogSagas = [...new Set(booksForSagas.map(x => (x.saga || "").trim()).filter(Boolean))].sort((a,b) => a.localeCompare(b, "es", { sensitivity: "base" }));
      
      let htmlSagas = `<option value="">Todas las sagas</option>`;
      catalogSagas.forEach(s => {
        const isSel = s.toLowerCase() === selectedSaga;
        htmlSagas += `<option value="${esc(s)}" ${isSel ? 'selected' : ''}>${esc(s)}</option>`;
      });
      sagaSelect.innerHTML = htmlSagas;
    }

    // Categorías disponibles en catálogo (si hay saga seleccionada, solo las de esa saga)
    if (catSelect) {
      const booksForCats = selectedSaga
        ? data.libros.filter(x => (x.saga || "").trim().toLowerCase() === selectedSaga)
        : data.libros;
      const catalogCategories = [...new Set(booksForCats.map(x => x.categoria).filter(Boolean))].sort((a,b) => a.localeCompare(b, "es", { sensitivity: "base" }));

      let htmlCats = `<option value="">Todas las categorías</option>`;
      catalogCategories.forEach(cat => {
        const isSel = cat.toLowerCase() === selectedCat;
        htmlCats += `<option value="${esc(cat)}" ${isSel ? 'selected' : ''}>${esc(cat)}</option>`;
      });
      catSelect.innerHTML = htmlCats;
    }

    // 2. Propuestas: sincronización conectada
    const propSelect = $("proposal-category");
    const propSagaSelect = $("proposal-saga");
    const propStatusSelect = $("proposal-status");
    const selectedPropCat = (propSelect?.value || "").trim().toLowerCase();
    const selectedPropSaga = (propSagaSelect?.value || "").trim().toLowerCase();
    const selectedPropStatus = (propStatusSelect?.value || "").trim();

    if (propSagaSelect) {
      let propsForSagas = data.propuestas;
      if (selectedPropCat) {
        propsForSagas = propsForSagas.filter(x => (x.categoria || "").trim().toLowerCase() === selectedPropCat);
      }
      if (selectedPropStatus) {
        propsForSagas = propsForSagas.filter(x => (x.estado || "").trim() === selectedPropStatus);
      }
      const proposalSagas = [...new Set(propsForSagas.map(x => (x.saga || "").trim()).filter(Boolean))].sort((a,b) => a.localeCompare(b, "es", { sensitivity: "base" }));

      let htmlPropSagas = `<option value="">Todas las sagas</option>`;
      proposalSagas.forEach(s => {
        const isSel = s.toLowerCase() === selectedPropSaga;
        htmlPropSagas += `<option value="${esc(s)}" ${isSel ? 'selected' : ''}>${esc(s)}</option>`;
      });
      propSagaSelect.innerHTML = htmlPropSagas;
    }

    if (propSelect) {
      let propsForCats = data.propuestas;
      if (selectedPropSaga) {
        propsForCats = propsForCats.filter(x => (x.saga || "").trim().toLowerCase() === selectedPropSaga);
      }
      if (selectedPropStatus) {
        propsForCats = propsForCats.filter(x => (x.estado || "").trim() === selectedPropStatus);
      }
      const proposalCategories = [...new Set(propsForCats.map(x => x.categoria).filter(Boolean))].sort((a,b) => a.localeCompare(b, "es", { sensitivity: "base" }));

      let htmlPropCats = `<option value="">Todas las categorías</option>`;
      proposalCategories.forEach(cat => {
        const isSel = cat.toLowerCase() === selectedPropCat;
        htmlPropCats += `<option value="${esc(cat)}" ${isSel ? 'selected' : ''}>${esc(cat)}</option>`;
      });
      propSelect.innerHTML = htmlPropCats;
    }
  }

  updateCategorySelectors();

  $("stat-books").textContent = data.libros.length;
  $("stat-copies").textContent = data.ejemplares.length;
  $("stat-proposals").textContent = data.propuestas.length;

  function getFilteredBooks(){
    const q = ($("catalog-search")?.value || "").trim().toLocaleLowerCase("es");
    const cat = ($("catalog-category")?.value || "").trim().toLocaleLowerCase("es");
    const saga = ($("catalog-saga")?.value || "").trim().toLocaleLowerCase("es");
    const sortBy = $("catalog-sort")?.value || "titulo_asc";

    let rows = data.libros.filter(x => {
      const xCat = (x.categoria || "").trim().toLocaleLowerCase("es");
      const matchCat = !cat || xCat === cat;
      const xSaga = (x.saga || "").trim().toLocaleLowerCase("es");
      const matchSaga = !saga || xSaga === saga;
      const searchTarget = [x.titulo, x.autor, x.categoria, x.isbn, x.saga, x.editorial, ...(x.generos || []), ...(x.tematicas || [])].join(" ").toLocaleLowerCase("es");
      const matchSearch = !q || searchTarget.includes(q);
      return matchCat && matchSaga && matchSearch;
    });

    // Ordenación configurable
    rows.sort((a, b) => {
      if (sortBy === "titulo_asc") {
        return (a.titulo || "").localeCompare(b.titulo || "", "es");
      } else if (sortBy === "titulo_desc") {
        return (b.titulo || "").localeCompare(a.titulo || "", "es");
      } else if (sortBy === "autor_asc") {
        return (a.autor || "").localeCompare(b.autor || "", "es");
      } else if (sortBy === "categoria_asc") {
        return (a.categoria || "").localeCompare(b.categoria || "", "es");
      } else if (sortBy === "disponibilidad") {
        const copiesA = (data.ejemplares || []).filter(c => c.bibliografico === a.id);
        const copiesB = (data.ejemplares || []).filter(c => c.bibliografico === b.id);
        const dispA = copiesA.filter(c => c.estado && c.estado.toLowerCase().includes("disponible")).length;
        const dispB = copiesB.filter(c => c.estado && c.estado.toLowerCase().includes("disponible")).length;
        return dispB - dispA || copiesB.length - copiesA.length;
      } else if (sortBy === "nota_desc") {
        const rateA = getRatingForCode(a.id) ? parseFloat(getRatingForCode(a.id).promedio) : (a.rating_global ? parseFloat(a.rating_global.puntuacion || 0) : 0);
        const rateB = getRatingForCode(b.id) ? parseFloat(getRatingForCode(b.id).promedio) : (b.rating_global ? parseFloat(b.rating_global.puntuacion || 0) : 0);
        return rateB - rateA;
      } else if (sortBy === "codigo_desc") {
        return (b.id || "").localeCompare(a.id || "", undefined, { numeric: true });
      }
      return 0;
    });

    return rows;
  }

  function getFilteredProposals(){
    const q = ($("proposal-search")?.value || "").trim().toLocaleLowerCase("es");
    const status = ($("proposal-status")?.value || "").trim();
    const cat = ($("proposal-category")?.value || "").trim().toLocaleLowerCase("es");
    const saga = ($("proposal-saga")?.value || "").trim().toLocaleLowerCase("es");
    const sortBy = $("proposal-sort")?.value || "codigo_desc";

    let rows = data.propuestas.filter(x => {
      const xCat = (x.categoria || "").trim().toLocaleLowerCase("es");
      const matchCat = !cat || xCat === cat;
      const xSaga = (x.saga || "").trim().toLocaleLowerCase("es");
      const matchSaga = !saga || xSaga === saga;
      const matchStatus = !status || x.estado === status;
      const searchTarget = [x.titulo, x.autor, x.categoria, x.saga, x.motivo, x.sinopsis, ...(x.generos || []), ...(x.tematicas || [])].join(" ").toLocaleLowerCase("es");
      const matchSearch = !q || searchTarget.includes(q);
      return matchCat && matchSaga && matchStatus && matchSearch;
    });

    // Ordenación de propuestas
    rows.sort((a, b) => {
      if (sortBy === "titulo_asc") {
        return (a.titulo || "").localeCompare(b.titulo || "", "es");
      } else if (sortBy === "autor_asc") {
        return (a.autor || "").localeCompare(b.autor || "", "es");
      } else if (sortBy === "prioridad") {
        const prioMap = { "alta": 3, "media": 2, "baja": 1 };
        const pA = prioMap[a.prioridad] || 0;
        const pB = prioMap[b.prioridad] || 0;
        return pB - pA;
      } else if (sortBy === "nota_desc") {
        const rateA = getRatingForCode(a.id) ? parseFloat(getRatingForCode(a.id).promedio) : 0;
        const rateB = getRatingForCode(b.id) ? parseFloat(getRatingForCode(b.id).promedio) : 0;
        return rateB - rateA;
      } else if (sortBy === "codigo_desc") {
        return (b.id || "").localeCompare(a.id || "", undefined, { numeric: true });
      }
      return 0;
    });

    return rows;
  }

  function renderBooks(){
    const rows = getFilteredBooks();
    $("catalog-count").textContent = `${rows.length} de ${data.libros.length}`;
    $("catalog-list").innerHTML = rows.map(x => {
      const coverBg = x.imagen ? cssUrl(x.imagen) : getCoverGradient(x.categoria);
      const hasImg = Boolean(x.imagen);
      const tags = [...(x.generos || []), ...(x.tematicas || [])].slice(0, 3);
      const commRating = getRatingForCode(x.id);
      const globRating = x.rating_global;
      const copies = (data.ejemplares || []).filter(c => c.bibliografico === x.id);
      const hasAvailable = copies.some(c => c.estado && c.estado.toLowerCase().includes('disponible'));
      const availLabel = copies.length 
        ? (hasAvailable ? `🟢 Disponible (${copies.filter(c => c.estado && c.estado.toLowerCase().includes('disponible')).length}/${copies.length})` : `🔴 Prestado (0/${copies.length})`)
        : '⚪ Sin ejemplar';

      return `
        <article class="card-item" data-id="${esc(x.id)}" data-type="libro">
          <div class="card-cover ${hasImg ? 'has-image' : ''}" style="background:${coverBg}">
            <span class="cover-code">${esc(x.id)}</span>
            <div class="cover-icon">${hasImg ? '🖼️' : '📖'}</div>
          </div>
          <div class="card-body">
            <div class="card-top">
              <span class="tag-cat">${esc(x.categoria)}</span>
              <span class="badge ${hasAvailable ? 'badge-ok' : (copies.length ? 'badge-warn' : 'badge-neutral')}" style="${hasAvailable ? 'background:#dcfce7; color:#15803d;' : 'background:#fee2e2; color:#b91c1c;'}">${availLabel}</span>
            </div>
            <h3 class="card-title">${esc(x.titulo)}</h3>
            <p class="card-author">${esc(x.autor)}</p>
            ${x.saga ? `<p class="card-saga">📚 ${esc(x.saga)}${x.volumen ? ` · Vol. ${esc(x.volumen)}` : ''}</p>` : ''}
            ${tags.length ? `<div class="card-tags">${tags.map(t=>`<span class="pill">${esc(t)}</span>`).join("")}</div>` : ''}

            <!-- Bloque de doble valoración: VeJ vs Global -->
            <div style="display:flex; gap:10px; align-items:center; margin-top:12px; padding:6px 10px; background:var(--card-subtle, #f8fafc); border-radius:6px; font-size:12px; border:1px solid var(--line, #e2e8f0);">
              <div title="Puntuación dada por socios de Valores en Juego" style="display:flex; align-items:center; gap:4px; font-weight:600; color:#d97706;">
                <span>⭐ ${commRating ? commRating.promedio : '—'}</span>
                <span style="font-weight:400; font-size:11px; color:#64748b;">(${commRating ? commRating.total : 0} VeJ)</span>
              </div>
              <span style="color:#cbd5e1;">|</span>
              <div title="Puntuación en la red abierta Open Library" style="display:flex; align-items:center; gap:4px; color:#0284c7;">
                <span>🌐 ${esc(globRating ? globRating.puntuacion : '—')}</span>
                <span style="font-weight:400; font-size:11px; color:#64748b;">(${esc(globRating ? globRating.votos : 0)})</span>
              </div>
            </div>
          </div>
        </article>
      `;
    }).join("");
    $("catalog-empty").hidden = rows.length !== 0;
  }

  function renderProposals(){
    const rows = getFilteredProposals();
    $("proposal-count").textContent = `${rows.length} de ${data.propuestas.length}`;
    $("proposal-list").innerHTML = rows.map(x => {
      const coverBg = x.imagen ? cssUrl(x.imagen) : getCoverGradient(x.categoria);
      const hasImg = Boolean(x.imagen);
      const tags = [...(x.generos || []), ...(x.tematicas || [])].slice(0, 3);
      const hasPrio = x.prioridad && x.prioridad !== "sin_valorar";
      const prioLabel = x.prioridad === "alta" ? "🔥 Alta" : x.prioridad === "media" ? "⚡ Media" : "⏳ Baja";
      const commRating = getRatingForCode(x.id);
      const globRating = x.rating_global;

      return `
        <article class="card-item" data-id="${esc(x.id)}" data-type="propuesta">
          <div class="card-cover ${hasImg ? 'has-image' : ''}" style="background:${coverBg}">
            <span class="cover-code">${esc(x.id)}</span>
            <div class="cover-icon">${hasImg ? '🖼️' : '💡'}</div>
          </div>
          <div class="card-body">
            <div class="card-top">
              <span class="tag-cat">${esc(x.categoria)}</span>
              <div style="display:flex; gap:4px; align-items:center;">
                ${hasPrio ? `<span class="badge-prio prio-${esc(x.prioridad)}">${esc(prioLabel)}</span>` : ''}
                <span class="badge ${statusClass(x.estado)}">${esc(statusLabel(x.estado))}</span>
              </div>
            </div>
            <h3 class="card-title">${esc(x.titulo)}</h3>
            <p class="card-author">${esc(x.autor)}</p>
            ${x.saga ? `<p class="card-saga">📚 ${esc(x.saga)}${x.volumen ? ` · Vol. ${esc(x.volumen)}` : ''}</p>` : ''}
            ${tags.length ? `<div class="card-tags">${tags.map(t=>`<span class="pill">${esc(t)}</span>`).join("")}</div>` : ''}

            <!-- Bloque de doble valoración: VeJ vs Global -->
            <div style="display:flex; gap:10px; align-items:center; margin-top:10px; padding:6px 10px; background:var(--card-subtle, #f8fafc); border-radius:6px; font-size:12px; border:1px solid var(--line, #e2e8f0);">
              <div title="Socios que ya la han leído y recomiendan comprarla" style="display:flex; align-items:center; gap:4px; font-weight:600; color:#d97706;">
                <span>⭐ ${commRating ? commRating.promedio : '—'}</span>
                <span style="font-weight:400; font-size:11px; color:#64748b;">(${commRating ? commRating.total : 0} VeJ)</span>
              </div>
              <span style="color:#cbd5e1;">|</span>
              <div title="Puntuación en Open Library" style="display:flex; align-items:center; gap:4px; color:#0284c7;">
                <span>🌐 ${esc(globRating ? globRating.puntuacion : '—')}</span>
                <span style="font-weight:400; font-size:11px; color:#64748b;">(${esc(globRating ? globRating.votos : 0)})</span>
              </div>
            </div>

            ${x.motivo ? `<p class="card-snippet" style="margin-top:8px;">${esc(x.motivo)}</p>` : ''}
          </div>
        </article>
      `;
    }).join("");
    $("proposal-empty").hidden = rows.length !== 0;
  }

  let activeSubtabLoans = "mine"; // "mine" | "global"
  let loanViewMode = localStorage.getItem("vej_view_loan") || "grid";
  let loanGroupBy = "book"; // "book" | "socio"

  function normalizeUser(str) {
    return (str || "")
      .toLowerCase()
      .replace(/\s*\([^)]*\)/g, "") // quitar sufijos como (Lector), (Moderador), etc.
      .replace(/[^\wáéíóúñ\d]/g, " ")
      .trim();
  }

  function getFilteredLoans() {
    const session = getSession();
    const q = ($("loan-search")?.value || "").trim().toLowerCase();
    const stFilter = $("loan-filter-status")?.value || "";
    const today = new Date().toISOString().slice(0, 10);

    if (activeSubtabLoans === "mine") {
      const allLoans = data.prestamos || [];
      const sessionUserNorm = normalizeUser(session.user);
      return allLoans.filter(l => {
        const socioNorm = normalizeUser(l.socio_alias);
        // El servidor marca los préstamos propios (mio); sin esa marca, coincidencia exacta del alias normalizado
        const matchesUser = typeof l.mio === "boolean" ? l.mio : socioNorm === sessionUserNorm;
        if (!matchesUser) return false;
        if (stFilter) {
          if (stFilter === "retrasados") {
            const isVencido = l.estado === "activo" && l.fecha_devolucion_prevista && (new Date(l.fecha_devolucion_prevista) < new Date(today));
            if (!isVencido) return false;
          } else if (l.estado !== stFilter) {
            return false;
          }
        }
        if (q && ![l.titulo, l.ejemplar, l.autor, l.categoria, l.socio_alias].join(" ").toLowerCase().includes(q)) return false;
        return true;
      });
    } else {
      const copies = data.ejemplares || [];
      const prestamosMap = {};
      (data.prestamos || []).forEach(p => {
        if (p.estado === "activo") prestamosMap[p.ejemplar] = p;
      });

      return copies.filter(c => {
        const prestamoActivo = prestamosMap[c.id];
        const isPrestado = c.estado.toLowerCase().includes("prestado");
        const isPendConfirm = c.estado.toLowerCase().includes("confirmación");
        const isOverdue = prestamoActivo && prestamoActivo.fecha_devolucion_prevista && (new Date(prestamoActivo.fecha_devolucion_prevista) < new Date(today));

        if (stFilter) {
          if (stFilter === "retrasados" && !isOverdue) return false;
          if (stFilter === "confirmacion" && !isPendConfirm) return false;
          if (stFilter === "disponible" && (isPrestado || isPendConfirm)) return false;
          if (stFilter === "prestado" && !isPrestado) return false;
          if (stFilter === "activo" && (!prestamoActivo || prestamoActivo.estado !== "activo")) return false;
        }
        if (q && ![c.titulo, c.id, c.ubicacion, c.alias, c.estado].join(" ").toLowerCase().includes(q)) return false;
        return true;
      });
    }
  }

  function renderLoans(){
    const session = getSession();
    const isSocio = !session.isAdmin && !session.isModerator && session.role === "socio";
    const isModOrAdmin = session.isAdmin || session.isModerator || session.role === "admin" || session.role === "moderador";
    const tabBtn = $("tab-prestamos");
    const eyebrow = $("loan-eyebrow");
    const title = $("loan-section-title");
    const privacy = $("loan-privacy-note");
    const toggleContainer = $("loan-view-toggle-container");
    const cardsGrid = $("loan-cards-grid");
    const listTable = $("loan-list");

    const groupbyToggle = $("loan-groupby-toggle");
    if (isSocio) {
      activeSubtabLoans = "mine";
      if (toggleContainer) toggleContainer.style.display = "none";
      if (groupbyToggle) groupbyToggle.style.display = "none";
      if (tabBtn) tabBtn.textContent = "📖 Mis Préstamos";
      if (eyebrow) eyebrow.textContent = "TU HISTORIAL DE LECTURA";
      if (title) title.textContent = "Mis ejemplares prestados";
      if (privacy) privacy.textContent = `Mostrando los préstamos activos y el histórico asociados a tu usuario (${session.user}).`;
    } else {
      if (toggleContainer) toggleContainer.style.display = "inline-flex";
      if (groupbyToggle) groupbyToggle.style.display = (activeSubtabLoans === "global") ? "inline-flex" : "none";
      if (tabBtn) tabBtn.textContent = "📋 Préstamos y Ejemplares";
      if (activeSubtabLoans === "mine") {
        if (eyebrow) eyebrow.textContent = "TU HISTORIAL PERSONAL";
        if (title) title.textContent = `Mis préstamos personales (${session.user})`;
        if (privacy) privacy.textContent = `Viendo tus lecturas en curso e histórico como usuario ${session.user}.`;
      } else if (activeSubtabLoans === "bajas") {
        if (eyebrow) eyebrow.textContent = "HISTORIAL DE RETIRADAS Y DESCARTE";
        if (title) title.textContent = "Registro de Bajas y Retiradas de la Biblioteca";
        if (privacy) privacy.textContent = "Historial auditable para moderadores y administradores con motivos justificados de retirada de ejemplares físicos, obras descatalogadas y propuestas descartadas.";
      } else {
        if (eyebrow) eyebrow.textContent = "PANEL DE MODERACIÓN Y CONTROL";
        if (title) title.textContent = "Gestión global de ejemplares y préstamos";
        if (privacy) privacy.textContent = "Vista de moderación y administración: inventario general de ejemplares y control de devoluciones.";
      }
    }

    // Actualizar botones de agrupación por libro o por socio
    $("btn-loan-group-book")?.classList.toggle("active", loanGroupBy === "book");
    $("btn-loan-group-socio")?.classList.toggle("active", loanGroupBy === "socio");

    // Actualizar visibilidad y estado de sub-pestañas según rol
    const btnMine = $("btn-subtab-myloans");
    const btnGlobal = $("btn-subtab-globalloans");
    const btnBajas = $("btn-subtab-bajas");
    if (btnMine) btnMine.style.display = "";
    if (btnGlobal) btnGlobal.style.display = isModOrAdmin ? "" : "none";
    if (btnBajas) btnBajas.style.display = (session.isAdmin || session.role === "admin") ? "" : "none";

    if (btnMine && btnGlobal) {
      btnMine.classList.toggle("active", activeSubtabLoans === "mine");
      btnGlobal.classList.toggle("active", activeSubtabLoans === "global");
      if (btnBajas) btnBajas.classList.toggle("active", activeSubtabLoans === "bajas");
    }

    // Control de vista: toggle cuadrícula o lista (unificado con .view-mode-list igual que Catálogo y Propuestas)
    const isList = (loanViewMode === "list");
    if (cardsGrid) {
      cardsGrid.classList.toggle("view-mode-list", isList);
    }
    $("btn-view-loan-grid")?.classList.toggle("active", !isList);
    $("btn-view-loan-list")?.classList.toggle("active", isList);

    const today = new Date().toISOString().slice(0, 10);
    const prestamosActivosMap = {};
    (data.prestamos || []).forEach(p => {
      if (p.estado === "activo") prestamosActivosMap[p.ejemplar] = p;
    });

    // 1. Detección y Renderizado de Alertas de Libros No Devueltos (Vencidos)
    const alertBanner = $("loan-overdue-alert-banner");
    if (alertBanner) {
      if (isSocio) {
        // Alerta en la vista de socio: si tiene préstamos activos cuyo plazo ha vencido
        const userPrefix = session.user.toLowerCase().trim();
        const myOverdueLoans = (data.prestamos || []).filter(p => {
          const matchesUser = typeof p.mio === "boolean" ? p.mio : normalizeUser(p.socio_alias) === normalizeUser(session.user);
          const isAct = p.estado === "activo";
          const isVencido = p.fecha_devolucion_prevista && (new Date(p.fecha_devolucion_prevista) < new Date(today));
          return matchesUser && isAct && isVencido;
        });

        if (myOverdueLoans.length > 0) {
          alertBanner.style.display = "block";
          alertBanner.innerHTML = `
            <div style="background:#fef2f2; border:1px solid #f87171; border-left:5px solid #dc2626; border-radius:8px; padding:12px 16px; color:#991b1b; display:flex; align-items:flex-start; gap:12px; box-shadow:0 1px 3px rgba(0,0,0,0.05);">
              <span style="font-size:1.4rem; line-height:1;">⚠️</span>
              <div style="flex:1;">
                <strong style="font-size:14px; display:block; margin-bottom:2px; color:#991b1b;">
                  ¡Atención ${esc(session.user)}! Tienes ${myOverdueLoans.length} ${myOverdueLoans.length === 1 ? 'libro con el plazo de devolución superado' : 'libros con el plazo de devolución superado'}:
                </strong>
                <ul style="margin:6px 0 0; padding-left:18px; font-size:13px; line-height:1.5;">
                  ${myOverdueLoans.map(ol => `
                    <li>
                      <strong>${esc(ol.titulo)}</strong> (Ejemplar <code>${esc(ol.ejemplar)}</code>) — Venció el ${esc(ol.fecha_devolucion_prevista)}.
                    </li>
                  `).join("")}
                </ul>
                <div style="font-size:12px; margin-top:8px; color:#b91c1c;">
                  💡 Por favor, devuelve ${myOverdueLoans.length === 1 ? 'el ejemplar' : 'los ejemplares'} en la sede o pulsa en <em>"🔄 Devolver a biblioteca"</em> para que otros socios puedan solicitarlo.
                </div>
              </div>
            </div>
          `;
        } else {
          alertBanner.style.display = "none";
          alertBanner.innerHTML = "";
        }
      } else {
        // Alerta en panel de gestión de Moderadores y Admins: global de libros no devueltos en la biblioteca
        const allOverdueLoans = (data.prestamos || []).filter(p => {
          const isAct = p.estado === "activo";
          const isVencido = p.fecha_devolucion_prevista && (new Date(p.fecha_devolucion_prevista) < new Date(today));
          return isAct && isVencido;
        });

        if (allOverdueLoans.length > 0) {
          alertBanner.style.display = "block";
          alertBanner.innerHTML = `
            <div style="background:#fffbeb; border:1px solid #fcd34d; border-left:5px solid #d97706; border-radius:8px; padding:12px 16px; color:#92400e; display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:12px; box-shadow:0 1px 3px rgba(0,0,0,0.05);">
              <div style="display:flex; align-items:center; gap:12px;">
                <span style="font-size:1.5rem;">🚨</span>
                <div>
                  <strong style="font-size:14px; color:#b45309; display:block;">
                    Alerta de Moderación: ${allOverdueLoans.length} ${allOverdueLoans.length === 1 ? 'ejemplar no ha sido devuelto en plazo' : 'ejemplares no han sido devueltos en plazo'}
                  </strong>
                  <span style="font-size:12px; color:#78350f;">
                    ${allOverdueLoans.map(ol => `<strong>${esc(ol.socio_alias)}</strong> (${esc(ol.ejemplar)})`).join(" · ")}
                  </span>
                </div>
              </div>
              <div style="display:flex; gap:8px;">
                <button type="button" class="btn-action-small" style="background:#fef3c7; border:1px solid #f59e0b; color:#b45309; font-weight:700; padding:6px 12px; cursor:pointer;" onclick="const s = $('loan-filter-status'); if(s){ s.value='retrasados'; renderLoans(); }">
                  ⚠️ Filtrar libros no devueltos
                </button>
              </div>
            </div>
          `;
        } else {
          alertBanner.style.display = "none";
          alertBanner.innerHTML = "";
        }
      }
    }

    if (activeSubtabLoans === "mine") {
      const myLoans = getFilteredLoans();
      $("loan-count").textContent = `${myLoans.length} préstamos`;

      // Render unificado para Cuadrícula y Lista (aprovechando CSS responsive idéntico a Catálogo)
      cardsGrid.innerHTML = myLoans.map(l => {
        const isAct = l.estado === "activo";
        const isPendConfirm = l.estado === "pendiente_confirmacion";
        const isDevuelto = l.estado === "devuelto";
        const bookObj = (data.libros || []).find(b => b.id === l.obra_codigo || b.titulo === l.titulo);
        const img = l.imagen || bookObj?.imagen;
        const coverBg = img ? cssUrl(img) : getCoverGradient(l.categoria || bookObj?.categoria || "Otros");
        const hasImg = Boolean(img);

        let diasRestantes = null;
        let esVencido = false;
        let diasTexto = "";

        if (isAct && l.fecha_devolucion_prevista) {
          const diffMs = new Date(l.fecha_devolucion_prevista) - new Date(today);
          diasRestantes = Math.ceil(diffMs / (1000 * 60 * 60 * 24));
          if (diasRestantes < 0) {
            esVencido = true;
            diasTexto = `⚠️ Vencido hace ${Math.abs(diasRestantes)} días`;
          } else if (diasRestantes === 0) {
            diasTexto = "⏳ Vence hoy";
          } else {
            diasTexto = `⏳ Quedan ${diasRestantes} días`;
          }
        }

        const borderCol = isPendConfirm ? '#f59e0b' : (isAct ? (esVencido ? '#ef4444' : '#10b981') : '#64748b');

        return `
          <article class="card-item" style="border-top: 4px solid ${borderCol};">
            <div class="card-cover ${hasImg ? 'has-image' : ''}" style="background:${coverBg}">
              <span class="cover-code">${esc(l.ejemplar)}</span>
              <div class="cover-icon">${hasImg ? '🖼️' : '📖'}</div>
            </div>
            <div class="card-body">
              <div class="card-top">
                <span class="tag-cat">${esc(l.categoria || bookObj?.categoria || 'Lectura')}</span>
                <span class="badge ${isPendConfirm ? 'status-en-revision' : (isAct ? (esVencido ? 'status-rechazada' : 'status-disponible') : 'status-prestado')}">
                  ${isPendConfirm ? '⏳ Devolución en comprobación' : (isAct ? (esVencido ? '⚠️ Retrasado' : '🟢 En lectura') : 'Devuelto')}
                </span>
              </div>
              <h3 class="card-title">${esc(l.titulo)}</h3>
              <p class="card-author">${esc(l.autor || bookObj?.autor || '')}</p>

              <div style="padding:8px 12px; background:var(--card-subtle, #f8fafc); border-radius:8px; font-size:12px; line-height:1.5; border:1px solid var(--line, #e2e8f0); min-width:210px;">
                <div>📅 <strong>Préstamo:</strong> ${esc(l.fecha_prestamo || '—')}</div>
                ${!isDevuelto ? `<div>🎯 <strong>Vencimiento:</strong> <span style="font-weight:600; color:${esVencido ? '#ef4444' : 'inherit'}">${esc(l.fecha_devolucion_prevista || '—')}</span></div>` : ''}
                ${isAct ? `<div style="margin-top:2px; font-weight:600; color:${esVencido ? '#ef4444' : '#059669'};">${esc(diasTexto)}</div>` : ''}
                ${isPendConfirm ? `<div style="margin-top:2px; font-weight:600; color:#d97706;">🔔 Has marcado la devolución. Pendiente de verificación en sede por moderación.</div>` : ''}
                ${isDevuelto ? `<div style="margin-top:2px; color:#64748b;">✅ <strong>Devuelto:</strong> ${esc(l.fecha_devolucion || '—')}</div>` : ''}
              </div>

              <div style="display:flex; gap:8px; align-items:center; flex-wrap:wrap;">
                ${isAct ? `
                  <button class="btn-action" style="padding:6px 14px; font-size:12px; background:#0891b2; color:white; border:none; border-radius:6px; cursor:pointer;" onclick="if(window.VEJ_OPEN_FORM_DEVOLUCION) window.VEJ_OPEN_FORM_DEVOLUCION('${escJs(l.ejemplar)}', 'devolver');">
                    🔄 Devolver a biblioteca
                  </button>
                  <button class="btn-action" style="padding:6px 14px; font-size:12px; background:transparent; border:1px solid var(--line, #cbd5e1); color:var(--ink, #334155); border-radius:6px; cursor:pointer;" onclick="window.VEJ_OPEN_REVIEW_FOR('${escJs(l.ejemplar)}', '${escJs(l.titulo)}', 'libro')">
                    ⭐ Valorar
                  </button>
                ` : isPendConfirm ? `
                  <span style="font-size:12px; color:#d97706; font-weight:600; padding:6px 12px; background:#fef3c7; border-radius:6px; border:1px solid #fde68a;">
                    ⏳ Entrega registrada
                  </span>
                  <button class="btn-action" style="padding:6px 14px; font-size:12px; background:transparent; border:1px solid var(--line, #cbd5e1); color:var(--ink, #334155); border-radius:6px; cursor:pointer;" onclick="window.VEJ_OPEN_REVIEW_FOR('${escJs(l.ejemplar)}', '${escJs(l.titulo)}', 'libro')">
                    ⭐ Dejar reseña
                  </button>
                ` : `
                  <button class="btn-action" style="padding:6px 14px; font-size:12px; background:transparent; border:1px solid var(--line, #cbd5e1); color:var(--ink, #334155); border-radius:6px; cursor:pointer;" onclick="window.VEJ_OPEN_REVIEW_FOR('${escJs(l.ejemplar)}', '${escJs(l.titulo)}', 'libro')">
                    ⭐ Dejar / Ver reseña
                  </button>
                `}
              </div>
            </div>
          </article>
        `;
      }).join("");

      $("loan-empty").textContent = "Aún no tienes ningún ejemplar en préstamo ni en tu histórico de lectura.";
      $("loan-empty").hidden = myLoans.length !== 0;

    } else if (activeSubtabLoans === "bajas") {
      // VISTA DE BAJAS Y RETIRADAS (Para Moderadores y Administradores)
      const bajasList = data.bajas || [];
      $("loan-count").textContent = `${bajasList.length} retiradas registradas`;

      if (!bajasList.length) {
        cardsGrid.innerHTML = "";
        $("loan-empty").textContent = "No hay registros de bajas o retiradas en la base de datos.";
        $("loan-empty").hidden = false;
      } else {
        $("loan-empty").hidden = true;
        cardsGrid.innerHTML = bajasList.map(b => {
          const isProp = b.tipo_objeto === "propuesta";
          const isEj = b.tipo_objeto === "ejemplar";
          const tipoLabel = isProp ? "💡 Propuesta descartada" : (isEj ? "📖 Ejemplar físico" : "📚 Obra descatalogada");
          const tipoColor = isProp ? "#6366f1" : (isEj ? "#f59e0b" : "#ef4444");

          return `
            <article class="card-item" style="border-top: 4px solid ${tipoColor}; background:var(--card-bg, white);">
              <div class="card-cover" style="background:linear-gradient(135deg, #1e293b, #0f172a); color:white;">
                <span class="cover-code">${esc(b.codigo)}</span>
                <div class="cover-icon">🗑️</div>
              </div>
              <div class="card-body">
                <div class="card-top">
                  <span class="tag-cat" style="background:#fee2e2; color:#991b1b;">Retirada / Baja</span>
                  <span class="badge" style="background:#f1f5f9; color:#475569; border:1px solid #cbd5e1;">${esc(tipoLabel)}</span>
                </div>
                <h3 class="card-title">${esc(b.titulo)}</h3>
                <p class="card-author" style="color:#64748b; font-size:12px;">Ref: <code>${esc(b.codigo)}</code> · Causa: <strong>${esc(b.tipo_baja || 'Retirada')}</strong></p>

                <div style="padding:10px 12px; background:#fff1f2; border-radius:8px; font-size:12px; line-height:1.5; border:1px solid #fecdd3; color:#881337; margin-top:8px;">
                  <strong style="display:block; margin-bottom:4px; color:#9f1239;">📋 Motivo justificado registrado:</strong>
                  "${esc(b.motivo)}"
                </div>

                <div style="margin-top:10px; font-size:11px; color:#64748b; display:flex; justify-content:space-between; flex-wrap:wrap; gap:6px;">
                  <span>👤 <strong>Tramitado por:</strong> ${esc(b.solicitante)}</span>
                  <span>📅 <strong>Fecha:</strong> ${esc(b.fecha ? b.fecha.slice(0, 16) : '—')}</span>
                </div>
              </div>
            </article>
          `;
        }).join("");
      }

    } else {
      // Vista Global de Moderación / Administración: Inventario y Préstamos de la asociación
      const globalCopies = getFilteredLoans();
      
      if (loanGroupBy === "socio") {
        // AGRUPACIÓN POR SOCIO: Muestra qué libros tiene cada socio
        const prestadosOPendientes = globalCopies.filter(c => {
          const st = c.estado.toLowerCase();
          return st.includes("prestado") || st.includes("confirmación") || c.alias;
        });

        // Agrupar por alias de socio
        const sociosMap = {};
        prestadosOPendientes.forEach(c => {
          const sAlias = (c.alias || "Socio sin asignar").trim();
          if (!sociosMap[sAlias]) sociosMap[sAlias] = [];
          sociosMap[sAlias].push(c);
        });

        const sociosKeys = Object.keys(sociosMap);
        $("loan-count").textContent = `${sociosKeys.length} socios con préstamos activos (${prestadosOPendientes.length} libros)`;

        if (!sociosKeys.length) {
          cardsGrid.innerHTML = "";
          $("loan-empty").textContent = "Actualmente no hay socios con libros prestados en lectura.";
          $("loan-empty").hidden = false;
        } else {
          $("loan-empty").hidden = true;
          cardsGrid.innerHTML = sociosKeys.map(socioName => {
            const list = sociosMap[socioName];
            return `
              <article class="card-item" style="border-top: 4px solid #0284c7; padding:18px;">
                <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:14px; border-bottom:1px solid var(--line, #e2e8f0); padding-bottom:10px;">
                  <div style="display:flex; align-items:center; gap:8px;">
                    <span style="font-size:1.4rem;">👤</span>
                    <div>
                      <h3 style="margin:0; font-size:17px; color:var(--ink, #0f172a); font-weight:700;">${esc(socioName)}</h3>
                      <span style="font-size:12px; color:var(--muted, #64748b);">${list.length} ${list.length === 1 ? 'ejemplar en préstamo' : 'ejemplares en préstamo'}</span>
                    </div>
                  </div>
                  <span class="badge status-disponible" style="background:#e0f2fe; color:#0369a1; border-color:#bae6fd;">
                    Lector Activo
                  </span>
                </div>

                <div style="display:flex; flex-direction:column; gap:10px;">
                  ${list.map(c => {
                    const pActivo = prestamosActivosMap[c.id];
                    const isPend = c.estado.toLowerCase().includes("confirmación") || (pActivo && pActivo.estado === "pendiente_confirmacion");
                    const diffMs = (pActivo && pActivo.fecha_devolucion_prevista) ? (new Date(pActivo.fecha_devolucion_prevista) - new Date(today)) : null;
                    const esVencido = diffMs !== null && diffMs < 0;
                    const bookObj = (data.libros || []).find(b => b.id === c.bibliografico || b.titulo === c.titulo);

                    return `
                      <div style="display:flex; justify-content:space-between; align-items:center; gap:10px; padding:10px 12px; background:var(--card-subtle, #f8fafc); border-radius:8px; border:1px solid var(--line, #e2e8f0); flex-wrap:wrap;">
                        <div style="display:flex; align-items:center; gap:12px;">
                          ${bookObj?.imagen ? `<img src="${esc(bookObj.imagen)}" style="width:36px; height:50px; object-fit:cover; border-radius:4px; box-shadow:0 1px 3px rgba(0,0,0,0.15);">` : `<span style="font-size:24px;">📖</span>`}
                          <div>
                            <strong style="font-size:14px; color:var(--ink, #1e293b); display:block;">${esc(c.titulo)}</strong>
                            <div style="font-size:11px; color:var(--muted, #64748b);">
                              <code>${esc(c.id)}</code> · Ubicación: ${esc(c.ubicacion || 'General')}
                              ${pActivo?.fecha_devolucion_prevista ? ` · <span style="color:${esVencido ? '#ef4444' : 'inherit'}; font-weight:${esVencido ? '700' : 'normal'};">Vence: ${esc(pActivo.fecha_devolucion_prevista)}</span>` : ''}
                            </div>
                          </div>
                        </div>

                        <div style="display:flex; align-items:center; gap:6px; flex-wrap:wrap;">
                          <span class="badge ${isPend ? 'status-en-revision' : (esVencido ? 'status-rechazada' : 'status-prestado')}" style="font-size:11px;">
                            ${isPend ? '🔔 Devolución pendiente' : (esVencido ? '⚠️ Retrasado' : '🔴 Prestado')}
                          </span>
                          <button class="btn-action-small" style="background:#0284c7; color:white; border:none; padding:5px 10px; font-size:11px; font-weight:600; border-radius:4px; cursor:pointer;" onclick="if(window.VEJ_OPEN_FORM_DEVOLUCION) window.VEJ_OPEN_FORM_DEVOLUCION('${escJs(c.id)}', 'confirmar');">
                            ${isPend ? '✅ Confirmar' : '🔄 Recepcionar'}
                          </button>
                          <button class="btn-action-small" style="background:#f8fafc; border:1px solid #cbd5e1; color:#0369a1; padding:5px 8px; font-size:11px; font-weight:600; border-radius:4px; cursor:pointer;" title="Editar préstamo o cambiar socio prestatario" onclick="if(window.VEJ_OPEN_FORM_EDITAR_PRESTAMO) window.VEJ_OPEN_FORM_EDITAR_PRESTAMO('${escJs(c.id)}', '${escJs(pActivo?.id || '')}');">
                            ✏️ Editar Préstamo
                          </button>
                          <button class="btn-action-small" style="background:#f8fafc; border:1px solid #cbd5e1; color:#0369a1; padding:5px 8px; font-size:11px; font-weight:600; border-radius:4px; cursor:pointer;" title="Ver todos los socios que han tenido este ejemplar" onclick="if(window.VEJ_OPEN_EJEMPLAR_HISTORY) window.VEJ_OPEN_EJEMPLAR_HISTORY('${escJs(c.id)}', '${escJs(c.titulo)}');">
                            📜 Historial
                          </button>
                        </div>
                      </div>
                    `;
                  }).join("")}
                </div>
              </article>
            `;
          }).join("");
        }

      } else {
        // AGRUPACIÓN POR LIBRO / EJEMPLAR (Vista habitual)
        $("loan-count").textContent = `${globalCopies.length} ejemplares en inventario`;

        cardsGrid.innerHTML = globalCopies.map(c => {
          const pActivo = prestamosActivosMap[c.id];
          const isPrestado = c.estado.toLowerCase().includes("prestado");
          const isPendConfirm = c.estado.toLowerCase().includes("confirmación") || (pActivo && pActivo.estado === "pendiente_confirmacion");
          const bookObj = (data.libros || []).find(b => b.id === c.bibliografico || b.titulo === c.titulo);
          const img = bookObj?.imagen;
          const coverBg = img ? cssUrl(img) : getCoverGradient(bookObj?.categoria || "Otros");
          const hasImg = Boolean(img);

          let diasRestantes = null;
          let esVencido = false;
          let diasTexto = "";

          if (pActivo && pActivo.fecha_devolucion_prevista) {
            const diffMs = new Date(pActivo.fecha_devolucion_prevista) - new Date(today);
            diasRestantes = Math.ceil(diffMs / (1000 * 60 * 60 * 24));
            if (diasRestantes < 0) {
              esVencido = true;
              diasTexto = `⚠️ Vencido hace ${Math.abs(diasRestantes)} días`;
            } else if (diasRestantes === 0) {
              diasTexto = "⏳ Vence hoy";
            } else {
              diasTexto = `⏳ Quedan ${diasRestantes} días`;
            }
          }

          const borderCol = isPendConfirm ? '#f59e0b' : (isPrestado ? (esVencido ? '#ef4444' : '#f59e0b') : '#10b981');

          return `
            <article class="card-item" style="border-top: 4px solid ${borderCol};">
              <div class="card-cover ${hasImg ? 'has-image' : ''}" style="background:${coverBg}">
                <span class="cover-code">${esc(c.id)}</span>
                <div class="cover-icon">${hasImg ? '🖼️' : '📦'}</div>
              </div>
              <div class="card-body">
                <div class="card-top">
                  <span class="tag-cat">${esc(c.ubicacion || 'General')}</span>
                  <span class="badge ${isPendConfirm ? 'status-en-revision' : (isPrestado ? (esVencido ? 'status-rechazada' : 'status-prestado') : 'status-disponible')}">
                    ${isPendConfirm ? '🔔 Devolución pendiente' : (isPrestado ? (esVencido ? '⚠️ Retrasado' : '🔴 Prestado') : '🟢 Disponible')}
                  </span>
                </div>
                <h3 class="card-title">${esc(c.titulo)}</h3>
                <p class="card-author">${esc(bookObj?.autor || (c.bibliografico ? `Ref: ${c.bibliografico}` : ''))}</p>

                <div style="padding:8px 12px; background:var(--card-subtle, #f8fafc); border-radius:8px; font-size:12px; line-height:1.5; border:1px solid var(--line, #e2e8f0); min-width:210px;">
                  <div>📍 <strong>Ubicación:</strong> ${esc(c.ubicacion || 'General')}</div>
                  <div>👤 <strong>Estado / Prestatario:</strong> <strong style="color:var(--ink, #1e293b);">${esc(c.alias || (isPrestado || isPendConfirm ? 'Prestado a socio' : 'Disponible en sede'))}</strong></div>
                  ${isPendConfirm ? `
                    <div style="margin-top:4px; font-weight:700; color:#d97706; background:#fef3c7; padding:6px 8px; border-radius:4px; border:1px solid #fde68a;">
                      ⚠️ El socio ha marcado este ejemplar como devuelto. Requiere confirmación física en sede.
                      ${pActivo?.estado_entrega_socio ? `<div style="font-size:11px; margin-top:2px; color:#92400e; font-weight:600;">Estado declarado por socio: <em>${esc(pActivo.estado_entrega_socio)}</em></div>` : ''}
                    </div>
                  ` : ''}
                  ${pActivo?.alerta_estado ? `
                    <div style="margin-top:4px; font-size:11px; color:#b91c1c; background:#fee2e2; padding:4px 8px; border-radius:4px; border:1px solid #fecdd3;">
                      ${esc(pActivo.alerta_estado)}
                    </div>
                  ` : ''}
                  ${pActivo?.fecha_devolucion_prevista && !isPendConfirm ? `
                    <div style="margin-top:2px;">🎯 <strong>Vencimiento:</strong> <span style="font-weight:600; color:${esVencido ? '#ef4444' : 'inherit'}">${esc(pActivo.fecha_devolucion_prevista)}</span></div>
                    ${diasTexto ? `<div style="font-weight:600; color:${esVencido ? '#ef4444' : '#d97706'}; font-size:11px;">${esc(diasTexto)}</div>` : ''}
                  ` : ''}
                </div>

                <div style="display:flex; gap:8px; align-items:center; flex-wrap:wrap;">
                  ${isPendConfirm ? `
                    <button class="btn-action" style="padding:6px 14px; font-size:12px; background:#d97706; color:white; border:none; border-radius:6px; cursor:pointer; font-weight:700;" onclick="if(window.VEJ_OPEN_FORM_DEVOLUCION) window.VEJ_OPEN_FORM_DEVOLUCION('${escJs(c.id)}', 'confirmar');">
                      ✅ Confirmar recepción física
                    </button>
                  ` : isPrestado ? `
                    <button class="btn-action" style="padding:6px 14px; font-size:12px; background:#0284c7; color:white; border:none; border-radius:6px; cursor:pointer;" onclick="if(window.VEJ_OPEN_FORM_DEVOLUCION) window.VEJ_OPEN_FORM_DEVOLUCION('${escJs(c.id)}', 'confirmar');">
                      🔄 Recepcionar
                    </button>
                    <button class="btn-action-small" style="font-size:11px; padding:4px 8px; background:#f0f9ff; border:1px solid #7dd3fc; color:#0369a1; border-radius:4px; cursor:pointer;" title="Modificar socio prestatario o fechas" onclick="if(window.VEJ_OPEN_FORM_EDITAR_PRESTAMO) window.VEJ_OPEN_FORM_EDITAR_PRESTAMO('${escJs(c.id)}', '${escJs(pActivo?.id || '')}');">
                      📋 Editar Préstamo
                    </button>
                  ` : `
                    <span style="font-size:12px; color:#10b981; font-weight:600; padding:6px 10px; background:#dcfce7; border-radius:6px;">✓ En estantería</span>
                  `}
                  <button class="btn-action-small" style="font-size:11px; padding:4px 8px; background:#f8fafc; border:1px solid #cbd5e1; color:#0369a1; border-radius:4px; cursor:pointer;" title="Ver qué socios han tenido este ejemplar" onclick="if(window.VEJ_OPEN_EJEMPLAR_HISTORY) window.VEJ_OPEN_EJEMPLAR_HISTORY('${escJs(c.id)}', '${escJs(c.titulo)}');">
                    📜 Historial
                  </button>
                  <button class="btn-action-small" style="font-size:11px; padding:4px 8px; background:#f8fafc; border:1px solid #cbd5e1; color:#0369a1; border-radius:4px; cursor:pointer;" onclick="if(window.VEJ_OPEN_FORM_EDITAR_EJEMPLAR) window.VEJ_OPEN_FORM_EDITAR_EJEMPLAR('${escJs(c.id)}');">
                    ✏️ Ejemplar
                  </button>
                </div>
              </div>
            </article>
          `;
        }).join("");

        $("loan-empty").textContent = "No hay ejemplares registrados que coincidan con la búsqueda.";
        $("loan-empty").hidden = globalCopies.length !== 0;
      }
    }
  }

  // Renderizado de la pestaña de Comunidad, Reseñas y Ranking
  function renderCommunity() {
    const topBooksContainer = $("community-top-books");
    const topPropsContainer = $("community-top-proposals");
    const feedContainer = $("community-reviews-feed");
    const countLabel = $("community-count");

    if (countLabel) countLabel.textContent = `${communityReviews.length} reseñas`;

    // 1. Top Obras de Catálogo
    if (topBooksContainer) {
      const booksWithScores = data.libros.map(b => {
        const rating = getRatingForCode(b.id);
        const score = rating ? parseFloat(rating.promedio) : 0;
        const total = rating ? rating.total : 0;
        return { ...b, score, total, glob: b.rating_global ? b.rating_global.puntuacion : null };
      }).sort((a,b) => b.score - a.score || ((b.glob || 0) - (a.glob || 0)));

      topBooksContainer.innerHTML = booksWithScores.slice(0, 4).map((b, idx) => `
        <div style="display:flex; justify-content:space-between; align-items:center; padding:8px 12px; background:var(--card, white); border-radius:8px; border:1px solid var(--line, #e2e8f0); cursor:pointer;" onclick="window.VEJ_OPEN_DETAIL('${escJs(b.id)}', 'libro')">
          <div style="display:flex; align-items:center; gap:10px;">
            <span style="font-weight:700; color:#0284c7; font-size:14px;">#${idx+1}</span>
            <div>
              <strong style="font-size:13px; display:block;">${esc(b.titulo)}</strong>
              <span style="font-size:11px; color:#64748b;">${esc(b.autor)}</span>
            </div>
          </div>
          <div style="text-align:right;">
            <span style="font-weight:700; color:#d97706; font-size:13px;">⭐ ${b.score ? b.score.toFixed(1) : '—'}</span>
            <span style="display:block; font-size:10px; color:#64748b;">🌐 ${esc(b.glob !== null ? b.glob : '—')} OpenLib</span>
          </div>
        </div>
      `).join("");
    }

    // 2. Top Propuestas más aclamadas
    if (topPropsContainer) {
      const propsWithScores = data.propuestas.map(p => {
        const rating = getRatingForCode(p.id);
        const score = rating ? parseFloat(rating.promedio) : 0;
        const total = rating ? rating.total : 0;
        return { ...p, score, total, glob: p.rating_global ? p.rating_global.puntuacion : null };
      }).sort((a,b) => b.total - a.total || b.score - a.score || ((b.glob || 0) - (a.glob || 0)));

      topPropsContainer.innerHTML = propsWithScores.slice(0, 4).map((p, idx) => `
        <div style="display:flex; justify-content:space-between; align-items:center; padding:8px 12px; background:var(--card, white); border-radius:8px; border:1px solid var(--line, #e2e8f0); cursor:pointer;" onclick="window.VEJ_OPEN_DETAIL('${escJs(p.id)}', 'propuesta')">
          <div style="display:flex; align-items:center; gap:10px;">
            <span style="font-weight:700; color:#10b981; font-size:14px;">#${idx+1}</span>
            <div>
              <strong style="font-size:13px; display:block;">${esc(p.titulo)}</strong>
              <span style="font-size:11px; color:#64748b;">${esc(p.autor)}</span>
            </div>
          </div>
          <div style="text-align:right;">
            <span style="font-weight:700; color:#d97706; font-size:13px;">⭐ ${p.score ? p.score.toFixed(1) : '—'}</span>
            <span style="display:block; font-size:10px; color:#64748b;">🌐 ${esc(p.glob !== null ? p.glob : '—')} OpenLib</span>
          </div>
        </div>
      `).join("");
    }

    // 3. Muro de Reseñas Recientes
    if (feedContainer) {
      feedContainer.innerHTML = communityReviews.map(r => {
        const stars = "⭐".repeat(r.puntuacion);
        const isProp = r.tipo === "propuesta";
        return `
          <article class="card-item" style="border-top: 3px solid ${isProp ? '#10b981' : '#0284c7'};">
            <div class="card-body" style="padding:16px;">
              <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:8px;">
                <span class="badge ${isProp ? 'status-revision' : 'status-aceptada'}" style="font-size:11px;">
                  ${isProp ? '💡 Sobre Propuesta' : '📖 Sobre Catálogo'}
                </span>
                <span style="font-size:11px; color:#64748b;">${esc(r.fecha || 'Reciente')}</span>
              </div>
              <h4 style="margin:0 0 4px; font-size:15px; cursor:pointer;" onclick="window.VEJ_OPEN_DETAIL('${escJs(r.codigo)}', '${escJs(r.tipo)}')">
                ${esc(r.titulo)} <span style="font-size:11px; color:#64748b;">(${esc(r.codigo)})</span>
              </h4>
              <div style="display:flex; align-items:center; gap:6px; margin:6px 0;">
                <span style="font-size:14px;">${stars}</span>
                <span style="font-size:12px; font-weight:600; color:#475569;">· ${esc(r.socio)}</span>
              </div>
              <p style="font-size:13px; color:var(--ink, #334155); line-height:1.5; margin:8px 0 0; font-style:italic;">
                "${esc(r.comentario)}"
              </p>
            </div>
          </article>
        `;
      }).join("");
    }
  }

  // Modal de historial de préstamos por ejemplar físico
  function openEjemplarHistoryModal(ejemplarCodigo, tituloObra) {
    const historyList = (data.prestamos || []).filter(p => p.ejemplar === ejemplarCodigo);
    const prestamoActivo = historyList.find(p => p.estado !== "devuelto");
    const prestamosPasados = historyList.filter(p => p.estado === "devuelto");
    const bookObj = (data.libros || []).find(b => b.titulo === tituloObra || (data.ejemplares || []).find(c => c.id === ejemplarCodigo)?.bibliografico === b.id);
    const coverBg = bookObj?.imagen ? cssUrl(bookObj.imagen) : getCoverGradient(bookObj?.categoria || "Otros");
    const hasImg = Boolean(bookObj?.imagen);

    // Socios únicos que lo han tenido
    const uniqueSocios = Array.from(new Set(historyList.map(p => p.socio_alias).filter(Boolean)));

    const content = `<div class="modal-header ${hasImg ? 'has-image' : ''}" style="background:${coverBg}">
        <div class="modal-hero-layout">
          ${hasImg ? `<img src="${esc(bookObj.imagen)}" alt="Portada de ${esc(tituloObra)}" class="modal-cover-img">` : ''}
          <div>
            <span class="modal-id">Historial de Ejemplar: ${esc(ejemplarCodigo)}</span>
            <h2 id="modal-title">${esc(tituloObra)}</h2>
            <p class="modal-author">${esc(bookObj?.autor || 'Valores en Juego')} · ${historyList.length} ${historyList.length === 1 ? 'préstamo registrado' : 'préstamos registrados'}</p>
          </div>
        </div>
      </div>
      <div class="modal-body">
        <div style="background:var(--card-subtle, #f8fafc); border:1px solid var(--line, #e2e8f0); border-radius:8px; padding:12px 16px; margin-bottom:16px;">
          <div style="font-size:13px; font-weight:700; color:var(--ink, #0f172a); margin-bottom:4px;">
            👥 Socios lectores que han tenido este ejemplar (${uniqueSocios.length}):
          </div>
          <div style="display:flex; flex-wrap:wrap; gap:6px; margin-top:6px;">
            ${uniqueSocios.length ? uniqueSocios.map(s => `
              <span style="display:inline-flex; align-items:center; gap:4px; font-size:12px; font-weight:600; padding:3px 8px; background:var(--card, white); border:1px solid var(--line, #cbd5e1); border-radius:12px; color:var(--ink, #1e293b);">
                👤 ${esc(s)}
              </span>
            `).join("") : '<span style="font-size:12px; color:var(--muted, #64748b);">Aún no ha sido prestado a ningún socio.</span>'}
          </div>
        </div>

        <h4 style="margin:0 0 10px; font-size:14px; color:var(--ink, #0f172a); display:flex; align-items:center; gap:6px;">
          <span>📜 Cronología de préstamos del ejemplar <code>${esc(ejemplarCodigo)}</code>:</span>
        </h4>

        ${historyList.length ? `
          <div style="display:flex; flex-direction:column; gap:8px; max-height:280px; overflow-y:auto; padding-right:4px;">
            ${historyList.map(h => {
              const isAct = h.estado === 'activo';
              const isPend = h.estado === 'pendiente_confirmacion';
              const borderCol = isPend ? '#f59e0b' : (isAct ? '#3b82f6' : '#10b981');
              return `
                <div style="display:flex; justify-content:space-between; align-items:center; padding:10px 14px; background:var(--card, white); border-radius:8px; border:1px solid var(--line, #e2e8f0); border-left:4px solid ${borderCol}; font-size:12px; gap:10px; flex-wrap:wrap;">
                  <div>
                    <div style="display:flex; align-items:center; gap:8px;">
                      <span style="font-size:1.1rem;">👤</span>
                      <strong style="font-size:13px; color:var(--ink, #0f172a);">${esc(h.socio_alias || 'Socio Lector')}</strong>
                      <span style="font-size:11px; color:var(--muted, #64748b);">[${esc(h.codigo || h.id)}]</span>
                    </div>
                    <div style="font-size:11px; color:var(--muted, #64748b); margin-top:4px;">
                      📅 Prestado: <strong>${esc(h.fecha_prestamo || '—')}</strong> · Devolución: <strong>${esc(h.fecha_devolucion || h.fecha_devolucion_prevista || '—')}</strong>
                    </div>
                  </div>
                  <div>
                    <span class="badge ${isPend ? 'status-en-revision' : (isAct ? 'status-prestado' : 'status-disponible')}" style="font-size:11px;">
                      ${isPend ? '🔔 En comprobación' : (isAct ? '🔴 En lectura activa' : '🟢 Devuelto')}
                    </span>
                  </div>
                </div>
              `;
            }).join("")}
          </div>
        ` : `
          <p style="font-size:12px; color:var(--muted, #64748b); margin:8px 0; font-style:italic;">No constan registros de préstamo pasados para esta copia.</p>
        `}

        <div class="modal-actions-box" style="margin-top:20px; padding-top:14px;">
          <div style="display:flex; justify-content:space-between; align-items:center;">
            <button type="button" class="btn-action" style="background:var(--card-subtle, #f1f5f9); color:var(--ink, #0f172a); border:1px solid var(--line, #cbd5e1); padding:8px 16px; font-size:12px;" onclick="closeModal();">
              Cerrar
            </button>
            ${prestamoActivo ? `
              <button type="button" class="btn-action" style="background:#0284c7; color:white; border:none; padding:8px 16px; font-size:12px;" onclick="closeModal(); if(window.VEJ_OPEN_FORM_EDITAR_PRESTAMO) window.VEJ_OPEN_FORM_EDITAR_PRESTAMO('${escJs(ejemplarCodigo)}');">
                📋 Editar préstamo activo
              </button>
            ` : ''}
          </div>
        </div>
      </div>
    `;

    $("modal-content").innerHTML = content;
    $("modal-backdrop").hidden = false;
    document.body.style.overflow = "hidden";
  }
  window.VEJ_OPEN_EJEMPLAR_HISTORY = openEjemplarHistoryModal;

  // Exponer renderLoans y updateExcelButtonVisibility globalmente para que wp-simulation.js pueda avisar de cambios de rol
  window.VEJ_REFRESH_LOANS = () => {
    updateExcelButtonVisibility();
    renderLoans();
  };

  // Modal de detalle y acciones
  function openDetailModal(id, type) {
    const item = (type === "libro" ? data.libros : data.propuestas).find(x => x.id === id);
    if (!item) return;

    window.location.hash = `${type}/${id}`;

    const coverBg = item.imagen ? cssUrl(item.imagen) : getCoverGradient(item.categoria);
    const hasImg = Boolean(item.imagen);
    const tags = [...(item.generos || []), ...(item.tematicas || [])];
    const isBook = type === "libro";
    const bookCopies = isBook ? (data.ejemplares || []).filter(c => c.bibliografico === item.id) : [];
    const isSocio = (window.VEJ_ACTIVE_SESSION && window.VEJ_ACTIVE_SESSION.role === "socio");
    const isModOrAdmin = (window.VEJ_ACTIVE_SESSION && (window.VEJ_ACTIVE_SESSION.role === "moderador" || window.VEJ_ACTIVE_SESSION.role === "admin"));

    // Historial de préstamos de esta obra
    const bookCopiesIds = new Set(bookCopies.map(c => c.id));
    const bookLoansHistory = isBook ? (data.prestamos || []).filter(p => {
      return (p.obra_id === item.id) || bookCopiesIds.has(p.ejemplar) || (p.titulo && item.titulo && p.titulo.toLowerCase().trim() === item.titulo.toLowerCase().trim());
    }) : [];

    const content = `
      <div class="modal-header ${hasImg ? 'has-image' : ''}" style="background:${coverBg}">
        <div class="modal-hero-layout">
          ${hasImg ? `<img src="${esc(item.imagen)}" alt="Portada de ${esc(item.titulo)}" class="modal-cover-img">` : ''}
          <div>
            <span class="modal-id">${esc(item.id)}</span>
            <h2 id="modal-title">${esc(item.titulo)}</h2>
            <p class="modal-author">${esc(item.autor)}</p>
          </div>
        </div>
      </div>
      <div class="modal-body">
        <div class="modal-meta-grid">
          <div><strong>Categoría:</strong> ${esc(item.categoria)}</div>
          <div><strong>Estado:</strong> <span class="badge ${statusClass(item.estado)}">${esc(statusLabel(item.estado))}</span></div>
          ${item.saga ? `<div><strong>Saga:</strong> ${esc(item.saga)}${item.volumen ? ` (Vol. ${esc(item.volumen)})` : ''}</div>` : ''}
          ${item.editorial ? `<div><strong>Editorial:</strong> ${esc(item.editorial)}</div>` : ''}
          ${item.anio ? `<div><strong>Año:</strong> ${esc(item.anio)}</div>` : ''}
          ${item.isbn ? `<div><strong>ISBN:</strong> ${esc(item.isbn)}</div>` : ''}
          ${item.paginas ? `<div><strong>Páginas:</strong> ${esc(item.paginas)}</div>` : ''}
          ${isBook ? `<div><strong>Ejemplares físicos:</strong> ${bookCopies.length} (${bookCopies.filter(c => c.estado === 'Disponible').length} disponibles)</div>` : ''}
          ${!isBook && item.tipo ? `<div><strong>Tipo:</strong> ${esc(item.tipo)}</div>` : ''}
          ${!isBook && item.prioridad ? `<div><strong>Prioridad:</strong> <span class="badge-prio prio-${esc(item.prioridad)}">${esc(item.prioridad === 'alta' ? '🔥 Alta' : item.prioridad === 'media' ? '⚡ Media' : item.prioridad === 'baja' ? '⏳ Baja' : 'Sin valorar')}</span></div>` : ''}
        </div>

        ${isBook ? `
          <!-- Bloque de Disponibilidad y Préstamo -->
          <div class="modal-availability-box ${bookCopies.some(c => c.estado && c.estado.toLowerCase().includes('disponible')) ? 'available' : 'unavailable'}">
            <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px;">
              <div>
                <div style="display:flex; align-items:center; gap:8px;">
                  <span class="availability-title ${bookCopies.some(c => c.estado && c.estado.toLowerCase().includes('disponible')) ? 'title-available' : 'title-unavailable'}">
                    ${bookCopies.some(c => c.estado && c.estado.toLowerCase().includes('disponible')) ? '🟢 Ejemplar disponible para préstamo' : '🔴 Todos los ejemplares están actualmente prestados'}
                  </span>
                  <span class="availability-counter-badge">
                    ${bookCopies.filter(c => c.estado && c.estado.toLowerCase().includes('disponible')).length} de ${bookCopies.length} disponibles
                  </span>
                </div>
                <div class="availability-subtitle">
                  ${bookCopies.some(c => c.estado && c.estado.toLowerCase().includes('disponible')) 
                    ? `Ubicación en sede: <strong>${esc(bookCopies.find(c => c.estado && c.estado.toLowerCase().includes('disponible'))?.ubicacion || 'Estantería General')}</strong>`
                    : 'Puedes consultar con la asociación o solicitarlo en cuanto un socio lo devuelva.'}
                </div>
              </div>

              <div style="display:flex; gap:8px; align-items:center; flex-wrap:wrap;">
                ${bookCopies.some(c => c.estado && c.estado.toLowerCase().includes('disponible')) ? `
                  <button type="button" class="btn-action" style="background:#15803d; color:white; border:none; padding:8px 18px; font-size:13px; font-weight:600; border-radius:6px; cursor:pointer; display:inline-flex; align-items:center; gap:6px;" onclick="closeModal(); if(window.VEJ_OPEN_FORM_PRESTAMO) window.VEJ_OPEN_FORM_PRESTAMO('${escJs(bookCopies.find(c => c.estado && c.estado.toLowerCase().includes('disponible'))?.id)}', '${escJs(item.id)}');">
                    📖 Pedir prestado
                  </button>
                ` : `
                  <button type="button" class="btn-action btn-disabled-action" disabled>
                    ⏳ No disponible temporalmente
                  </button>
                `}
                ${isModOrAdmin ? `
                  <button type="button" class="btn-action" style="background:#0284c7; color:white; border:none; padding:8px 14px; font-size:12px; font-weight:600; border-radius:6px; cursor:pointer; display:inline-flex; align-items:center; gap:4px;" onclick="closeModal(); if(window.VEJ_OPEN_FORM_EDITAR_OBRA) window.VEJ_OPEN_FORM_EDITAR_OBRA('${escJs(item.id)}');">
                    ✏️ Editar Obra
                  </button>
                  <button type="button" class="btn-action btn-add-ejemplar" onclick="closeModal(); if(window.VEJ_OPEN_FORM_NUEVO_EJEMPLAR) window.VEJ_OPEN_FORM_NUEVO_EJEMPLAR('${escJs(item.id)}');">
                    ➕ Añadir Ejemplar
                  </button>
                ` : ''}
              </div>
            </div>

            <!-- Listado de ejemplares físicos con edición para admin/mod -->
            <div class="modal-copies-section">
              <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:6px;">
                <strong>Ejemplares físicos de esta obra en la sede:</strong>
              </div>
              <div style="display:flex; flex-direction:column; gap:6px;">
                ${bookCopies.map(c => `
                  <div class="modal-copy-row">
                    <div>
                      <strong>${esc(c.id)}</strong> (${esc(c.ubicacion || 'General')}) — <span class="badge ${statusClass(c.estado)}">${esc(c.estado)}</span>
                    </div>
                    ${isModOrAdmin ? `
                      <div style="display:flex; gap:4px; align-items:center;">
                        ${c.alias ? `
                          <button type="button" class="btn-action-small" style="font-size:11px; padding:3px 8px; background:#f0f9ff; border:1px solid #7dd3fc; color:#0369a1; border-radius:4px; cursor:pointer;" onclick="closeModal(); if(window.VEJ_OPEN_FORM_EDITAR_PRESTAMO) window.VEJ_OPEN_FORM_EDITAR_PRESTAMO('${escJs(c.id)}');">
                            📋 Editar préstamo
                          </button>
                        ` : ''}
                        <button type="button" class="btn-action-small" style="font-size:11px; padding:3px 8px; background:var(--card-subtle, #f8fafc); border:1px solid var(--line, #cbd5e1); color:var(--ink, #0369a1); border-radius:4px; cursor:pointer;" onclick="closeModal(); if(window.VEJ_OPEN_FORM_EDITAR_EJEMPLAR) window.VEJ_OPEN_FORM_EDITAR_EJEMPLAR('${escJs(c.id)}');">
                          ✏️ Ejemplar
                        </button>
                      </div>
                    ` : ''}
                  </div>
                `).join("")}
              </div>
            </div>

            ${isModOrAdmin ? `
              <!-- Enlace directo para moderadores/admins al histórico en Préstamos -->
              <div class="modal-copies-section" style="margin-top:10px; display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:8px;">
                <span style="font-size:11px; color:var(--muted, #64748b);">
                  📜 <strong>Historial de préstamos:</strong> Reservado a moderación para evitar scroll infinito en catálogo.
                </span>
                <button type="button" class="btn-action-small" style="background:#f0f9ff; border:1px solid #bae6fd; color:#0284c7; font-size:11px; padding:4px 10px; cursor:pointer; font-weight:600;" onclick="closeModal(); if(window.VEJ_SWITCH_TAB) window.VEJ_SWITCH_TAB('prestamos', '${escJs(item.titulo)}');">
                  🔍 Ver historial en Préstamos →
                </button>
              </div>
            ` : ''}
          </div>
        ` : ''}

        ${tags.length ? `
          <div class="modal-tags">
            <strong>Etiquetas:</strong>
            ${tags.map(t => `<span class="pill">${esc(t)}</span>`).join(" ")}
          </div>
        ` : ''}

        ${item.sinopsis ? `
          <div class="modal-notes">
            <h4>📖 Sinopsis oficial</h4>
            <p>${esc(item.sinopsis)}</p>
          </div>
        ` : ''}

        ${(!isBook && item.motivo && item.motivo !== item.sinopsis) ? `
          <div class="modal-notes modal-proposal-motivo" style="margin-top:12px; border-left:3px solid #6366f1; padding:10px 14px; border-radius:0 8px 8px 0;">
            <h4 style="margin:0 0 4px; font-size:13px;">💡 Motivo de la propuesta</h4>
            <p style="margin:0; font-size:13px; line-height:1.5;">${esc(item.motivo)}</p>
          </div>
        ` : ''}

        ${(!isBook && isModOrAdmin) ? `
          <!-- Panel de Moderación para cambio de Estado y Prioridad directo desde la ficha -->
          <div class="modal-notes modal-quick-mod-panel" style="margin-top:16px; border-radius:10px; padding:16px;">
            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:12px; flex-wrap:wrap; gap:8px;">
              <h4 style="margin:0; font-size:14px; display:flex; align-items:center; gap:6px;">
                <span>⚖️ Moderación de Propuesta</span>
                <span class="quick-mod-chip">Solo Moderador/Admin</span>
              </h4>
              <span class="quick-mod-current-status">Estado actual: <strong>${esc(statusLabel(item.estado))}</strong></span>
            </div>
            
            <form id="form-quick-moderation" onsubmit="event.preventDefault(); window.VEJ_SUBMIT_QUICK_STATUS('${escJs(item.id)}');" style="display:grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap:12px; align-items:end;">
              <div>
                <label for="quick-mod-status" class="quick-mod-label">Nuevo Estado:</label>
                <select id="quick-mod-status" onchange="window.VEJ_TOGGLE_QUICK_PRIO()" class="quick-mod-select">
                  <option value="pendiente" ${item.estado === 'pendiente' ? 'selected' : ''}>⏳ Pendiente</option>
                  <option value="en_revision" ${item.estado === 'en_revision' ? 'selected' : ''}>🔍 En revisión</option>
                  <option value="aceptada" ${item.estado === 'aceptada' ? 'selected' : ''}>✅ Aceptada (Aprobada para compra)</option>
                  <option value="aplazada" ${item.estado === 'aplazada' ? 'selected' : ''}>⏸️ Aplazada</option>
                  <option value="rechazada" ${item.estado === 'rechazada' ? 'selected' : ''}>❌ Rechazada</option>
                </select>
              </div>

              <div id="quick-mod-prio-wrapper" style="display:${item.estado === 'aceptada' ? 'block' : 'none'};">
                <label for="quick-mod-prio" class="quick-mod-label" style="color:#15803d;">Prioridad de Adquisición:</label>
                <select id="quick-mod-prio" class="quick-mod-select" style="border-color:#86efac;">
                  <option value="alta" ${item.prioridad === 'alta' ? 'selected' : ''}>🔥 Alta (Máxima preferencia)</option>
                  <option value="media" ${(!item.prioridad || item.prioridad === 'media') ? 'selected' : ''}>⚡ Media (Habitual)</option>
                  <option value="baja" ${item.prioridad === 'baja' ? 'selected' : ''}>⏳ Baja (Remanente)</option>
                </select>
              </div>

              <div style="grid-column: 1 / -1;">
                <label for="quick-mod-motivo" class="quick-mod-label">Motivo u observaciones (opcional):</label>
                <input type="text" id="quick-mod-motivo" placeholder="Ej. Aprobada en asamblea para próxima adquisición..." class="quick-mod-input">
              </div>

              <div style="grid-column: 1 / -1; display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px; margin-top:4px;">
                ${item.estado !== 'adquirida' ? `
                  <button type="button" class="btn-action" style="background:#15803d; color:white; border:none; padding:8px 16px; font-size:13px; font-weight:600; border-radius:6px; cursor:pointer; display:inline-flex; align-items:center; gap:6px;" onclick="closeModal(); if(window.VEJ_OPEN_FORM_ADQUIRIR) window.VEJ_OPEN_FORM_ADQUIRIR('${escJs(item.id)}');">
                    🛒 Adquirir directamente a Catálogo
                  </button>
                ` : `
                  <span style="font-size:12px; color:#15803d; font-weight:600;">✅ Ya incorporada a Catálogo</span>
                `}
                <button type="submit" class="btn-action" style="background:#0284c7; color:white; border:none; padding:8px 18px; font-size:13px; font-weight:600; border-radius:6px; cursor:pointer;">
                  🔄 Actualizar estado y prioridad
                </button>
              </div>
            </form>
          </div>
        ` : ''}

        <!-- Bloque de Reseñas y Valoraciones Comunitarias -->
        <div class="modal-notes" style="margin-top:16px; border:1px solid var(--line, #e2e8f0); background:var(--card-subtle, #f8fafc); border-radius:10px; padding:16px;">
          <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:12px; flex-wrap:wrap; gap:10px;">
            <div>
              <h4 style="margin:0; font-size:15px; display:flex; align-items:center; gap:8px;">
                <span>⭐ Opiniones y Valoración</span>
                <span style="font-weight:400; font-size:13px; color:#64748b;">(Comunidad VeJ)</span>
              </h4>
              <div style="font-size:12px; color:#64748b; margin-top:2px;">
                Nota media socios: <strong style="color:#d97706;">${getRatingForCode(item.id) ? `${getRatingForCode(item.id).promedio} ⭐ (${getRatingForCode(item.id).total} opiniones)` : 'Sin valoraciones aún'}</strong> · Global OpenLib: <strong>${item.rating_global ? `${esc(item.rating_global.puntuacion)} 🌐 (${esc(item.rating_global.votos)} votos)` : '—'}</strong>
              </div>
            </div>
            <button class="btn-action" style="background:#0284c7; color:white; border:none; padding:6px 14px; font-size:12px; font-weight:600; border-radius:6px; cursor:pointer;" onclick="window.VEJ_OPEN_REVIEW_FOR('${escJs(item.id)}', '${escJs(item.titulo)}', '${isBook ? 'libro' : 'propuesta'}')">
              ⭐ ${isBook ? 'Valorar lectura / Ya lo leí' : '⭐ Ya la he leído / Recomendar compra'}
            </button>
          </div>

          <!-- Listado de opiniones existentes -->
          ${(getRatingForCode(item.id) && getRatingForCode(item.id).resenas.length) ? `
            <div style="display:flex; flex-direction:column; gap:10px; margin-top:12px;">
              ${getRatingForCode(item.id).resenas.map(r => `
                <div style="padding:10px; background:var(--card, white); border-radius:8px; border:1px solid var(--line, #e2e8f0); font-size:13px;">
                  <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:4px;">
                    <span style="font-weight:600; color:var(--ink, #1e293b);">${esc(r.socio)}</span>
                    <span style="color:#d97706;">${"⭐".repeat(r.puntuacion)}</span>
                  </div>
                  <p style="margin:0; color:var(--ink, #334155); line-height:1.4; font-style:italic;">"${esc(r.comentario)}"</p>
                </div>
              `).join("")}
            </div>
          ` : `
            <p style="font-size:13px; color:#64748b; margin:8px 0 0; font-style:italic;">¿Ya te has leído esta obra? Sé el primer socio en valorarla y compartir tus impresiones.</p>
          `}
        </div>

        <div class="modal-actions-box">
          <p class="modal-info-note">ℹ️ Para gestionar préstamos, bajas o devoluciones, utiliza los formularios integrados de WordPress.</p>
          <div class="modal-action-buttons">
            <button class="btn-action" data-modal-action="share" data-id="${esc(item.id)}">🔗 Compartir enlace de esta ficha</button>
          </div>
          <div id="modal-feedback" class="modal-feedback" hidden></div>
        </div>
      </div>
    `;

    $("modal-content").innerHTML = content;
    $("modal-backdrop").hidden = false;
    document.body.style.overflow = "hidden";
  }

  function closeModal() {
    $("modal-backdrop").hidden = true;
    document.body.style.overflow = "";
    if (window.location.hash.startsWith("#libro/") || window.location.hash.startsWith("#propuesta/")) {
      history.replaceState(null, null, " ");
    }
  }
  window.closeModal = closeModal;

  // Gestión de clics para abrir modales y botones
  document.addEventListener("click", e => {
    // Cerrar modal
    if (e.target.id === "modal-close" || e.target.id === "modal-backdrop") {
      closeModal();
      return;
    }

    // Botones dentro de tarjetas
    const btn = e.target.closest("button[data-action]");
    if (btn) {
      e.stopPropagation();
      const action = btn.dataset.action;
      const id = btn.dataset.id;
      const type = btn.dataset.type;

      if (action === "detail") {
        openDetailModal(id, type);
      } else if (action === "vote") {
        openDetailModal(id, "propuesta");
        triggerSimulatedAction("vote", id);
      } else if (action === "loan") {
        openDetailModal(id, "libro");
        triggerSimulatedAction("loan", id);
      } else if (action === "loan-copy") {
        alert(`Solicitud de préstamo enviada para el ejemplar ${id} (${btn.dataset.title}). En WordPress esto vinculará directamente tu alias de socio autenticado.`);
      } else if (action === "return-copy") {
        if (confirm(`¿Confirmas la devolución del ejemplar ${id} (${btn.dataset.title})?`)) {
          alert(`Devolución registrada para ${id}. Se actualizará en cuanto se apruebe el flujo.`);
        }
      } else if (action === "return-with-review" || action === "open-review") {
        openReviewModal(id, btn.dataset.title);
      }
      return;
    }

    // Botones dentro del modal
    const modalBtn = e.target.closest("button[data-modal-action]");
    if (modalBtn) {
      const action = modalBtn.dataset.modalAction;
      const id = modalBtn.dataset.id;
      triggerSimulatedAction(action, id);
      return;
    }

    // Clic en la tarjeta abre el detalle
    const card = e.target.closest(".card-item");
    if (card) {
      openDetailModal(card.dataset.id, card.dataset.type);
    }
  });

  // Escuchar tecla ESC para cerrar modal
  document.addEventListener("keydown", e => {
    if (e.key === "Escape" && !$("modal-backdrop").hidden) {
      closeModal();
    }
  });

  // Simulación de respuesta inmediata de acciones (preparado para conectar con endpoint WP / GitHub)
  function triggerSimulatedAction(action, id) {
    const box = $("modal-feedback");
    if (!box) return;
    box.hidden = false;

    if (action === "vote") {
      box.className = "modal-feedback success";
      box.innerHTML = `<strong>⭐ ¡Apoyo registrado!</strong> Has indicado que te interesa la obra <code>${esc(id)}</code>.`;
    } else if (action === "loan") {
      box.className = "modal-feedback info";
      box.innerHTML = `<strong>📖 Solicitud de préstamo en curso:</strong> Se ha iniciado la reserva de <code>${esc(id)}</code> para tu usuario.`;
    } else if (action === "edit") {
      box.className = "modal-feedback info";
      box.innerHTML = `<strong>✏️ Corrección de ficha:</strong> Puedes abrir un Issue en GitHub o en WordPress para proponer cambios sobre <code>${esc(id)}</code>.`;
    } else if (action === "delete") {
      box.className = "modal-feedback warning";
      box.innerHTML = `<strong>🗑 Solicitud de baja:</strong> Se registrará una solicitud de retirada motivada para <code>${esc(id)}</code> pendiente de moderación.`;
    } else if (action === "share") {
      const url = window.location.href;
      navigator.clipboard?.writeText(url);
      box.className = "modal-feedback success";
      box.innerHTML = `<strong>🔗 Enlace copiado al portapapeles:</strong> Puedes pegarlo en WhatsApp o redes.`;
    }
  }

  window.VEJ_OPEN_DETAIL = (id, type) => {
    openDetailModal(id, type);
  };

  window.VEJ_OPEN_REVIEW_FOR = (codigo, titulo, tipo) => {
    openReviewModal(codigo, titulo, tipo);
  };

  // Modal para reseña y valoración (desde devolución, catálogo o propuestas)
  // Reseña del usuario en sesión para una obra (una por socio y obra)
  function getMyReview(codigo) {
    const session = window.VEJ_ACTIVE_SESSION || getSession();
    const me = normalizeUser(session.user);
    return communityReviews.find(r => r.codigo === codigo && (typeof r.mia === "boolean" ? r.mia : normalizeUser(r.socio) === me)) || null;
  }

  function openReviewModal(codigo, titulo, tipo = "libro") {
    const session = window.VEJ_ACTIVE_SESSION || { user: "Socio 07", role: "socio" };
    const isProp = tipo === "propuesta";
    const previa = getMyReview(codigo);
    if (previa && !previa.editable) {
      $("modal-content").innerHTML = `
        <div class="modal-header" style="background:linear-gradient(135deg, #0284c7, #0369a1); color:white; padding:20px;">
          <span class="modal-id">Tu reseña</span>
          <h2 id="modal-title" style="margin:4px 0;">⭐ Ya has reseñado esta obra</h2>
          <p class="modal-author" style="margin:0; opacity:0.9;">${esc(titulo)} (${esc(codigo)})</p>
        </div>
        <div class="modal-body" style="padding:20px;">
          <p style="font-size:14px; margin-bottom:12px;">Solo se admite una reseña por socio y obra, y el plazo de 24 horas para editarla ha terminado.</p>
          <p style="font-size:14px; margin-bottom:6px;"><strong>${"⭐".repeat(previa.puntuacion)}</strong> · ${esc(previa.fecha)}</p>
          <p style="font-size:13px; white-space:pre-wrap; margin-bottom:16px;">${esc(previa.comentario)}</p>
          <div style="display:flex; justify-content:flex-end;">
            <button type="button" class="btn-action" onclick="document.getElementById('modal-backdrop').hidden=true; document.body.style.overflow='';">Cerrar</button>
          </div>
        </div>`;
      $("modal-backdrop").hidden = false;
      document.body.style.overflow = "hidden";
      return;
    }
    const content = `
      <div class="modal-header" style="background:${isProp ? 'linear-gradient(135deg, #059669, #10b981)' : 'linear-gradient(135deg, #0284c7, #0369a1)'}; color:white; padding:20px;">
        <span class="modal-id">${isProp ? 'Valoración de Propuesta' : 'Reseña de Obra'}</span>
        <h2 id="modal-title" style="margin:4px 0;">⭐ ${isProp ? '¿Ya has leído esta obra?' : 'Reseña de lectura'}</h2>
        <p class="modal-author" style="margin:0; opacity:0.9;">${esc(titulo)} (${esc(codigo)})</p>
      </div>
      <div class="modal-body" style="padding:20px;">
        <p style="font-size:14px; color:var(--ink, #334155); margin-bottom:16px;">
          ${isProp 
            ? 'Si ya has leído este libro con anterioridad (en digital, de tu colección personal, etc.), tu opinión es fundamental para que la asociación decida adquirirlo.' 
            : 'Tu valoración y comentario ayudarán a otros socios de <strong>Valores en Juego</strong> a descubrir esta obra y enriquecerán nuestro catálogo.'}
        </p>
        <p style="font-size:13px; color:var(--muted, #64748b); margin-bottom:16px;">
          ${previa ? '✏️ Estás editando tu reseña. Puedes modificarla durante las 24 horas siguientes a su publicación.' : 'ℹ️ Solo puedes publicar una reseña por obra. Podrás editarla durante las 24 horas siguientes.'}
        </p>
        <form id="form-review-submit" onsubmit="event.preventDefault(); window.VEJ_SUBMIT_REVIEW('${escJs(codigo)}', '${escJs(titulo)}', '${escJs(tipo)}');">
          <div style="margin-bottom:14px;">
            <label style="display:block; font-size:13px; font-weight:600; margin-bottom:6px;">Puntuación de la lectura:</label>
            <div style="display:flex; gap:12px; font-size:24px; cursor:pointer;" id="star-rating-box">
              <span class="star-btn" data-val="1">★</span>
              <span class="star-btn" data-val="2">★</span>
              <span class="star-btn" data-val="3">★</span>
              <span class="star-btn" data-val="4">★</span>
              <span class="star-btn" data-val="5">★</span>
            </div>
            <input type="hidden" id="review-stars-val" value="5">
          </div>

          <div style="margin-bottom:14px;">
            <label style="display:block; font-size:13px; font-weight:600; margin-bottom:6px;">${isProp ? '¿Recomiendas comprarlo para la biblioteca?' : '¿Recomiendas este libro a otros socios?'}</label>
            <select id="review-recommend-val" style="width:100%; padding:8px; border-radius:6px; border:1px solid var(--line, #cbd5e1); background:var(--card, white); color:var(--ink, #1e293b);">
              <option value="imprescindible" selected>⭐ Totalmente imprescindible (Compra prioritaria)</option>
              <option value="recomendado">👍 Muy recomendado</option>
              <option value="entretenido">🙂 Entretenido para pasar el rato</option>
              <option value="prescindible">😐 Prescindible / No me convenció</option>
            </select>
          </div>

          <div style="margin-bottom:16px;">
            <label style="display:block; font-size:13px; font-weight:600; margin-bottom:6px;">Tu opinión / reseña (sin spoilers):</label>
            <textarea id="review-comment-val" rows="4" placeholder="${isProp ? 'Explica brevemente por qué merece la pena incorporarlo al fondo de VeJ...' : 'Escribe aquí qué te ha transmitido la obra, qué destacarías de su trama o personajes...'}" style="width:100%; padding:10px; border-radius:6px; border:1px solid var(--line, #cbd5e1); background:var(--card, white); color:var(--ink, #1e293b); font-family:inherit; font-size:13px;" required></textarea>
          </div>

          <div style="display:flex; justify-content:flex-end; gap:8px;">
            <button type="button" class="btn-action" onclick="document.getElementById('modal-backdrop').hidden=true;" style="background:transparent; border:1px solid var(--line, #cbd5e1); color:var(--ink, #475569);">Cancelar</button>
            <button type="submit" class="btn-action" style="background:${isProp ? '#059669' : '#0284c7'}; color:white; border:none; padding:8px 18px; font-weight:600;">✨ ${previa ? 'Guardar cambios' : 'Enviar reseña'} como ${esc(session.user)}</button>
          </div>
          <div id="review-feedback" style="margin-top:12px;" hidden></div>
        </form>
      </div>
    `;

    $("modal-content").innerHTML = content;
    $("modal-backdrop").hidden = false;
    document.body.style.overflow = "hidden";

    // Interactividad de estrellas
    const stars = document.querySelectorAll("#star-rating-box .star-btn");
    const inputVal = document.getElementById("review-stars-val");
    const updateStars = (val) => {
      inputVal.value = val;
      stars.forEach((s, idx) => {
        s.style.color = idx < val ? "#f59e0b" : "#cbd5e1";
      });
    };
    updateStars(previa ? previa.puntuacion : 5);
    stars.forEach(s => {
      s.addEventListener("click", () => updateStars(parseInt(s.dataset.val, 10)));
    });
    if (previa) {
      $("review-recommend-val").value = previa.recomendacion || "recomendado";
      $("review-comment-val").value = previa.comentario || "";
    }
  }

  window.VEJ_SUBMIT_REVIEW = (codigo, titulo, tipo) => {
    const session = window.VEJ_ACTIVE_SESSION || { user: "Socio 07", role: "socio" };
    const box = $("review-feedback");
    const stars = parseInt($("review-stars-val")?.value || "5", 10);
    const recomendacion = $("review-recommend-val")?.value || "recomendado";
    const comentario = $("review-comment-val")?.value.trim() || "";
    const starsEmoji = "⭐".repeat(stars);

    const submitBtn = document.querySelector("#form-review-submit button[type=submit]");
    if (submitBtn) submitBtn.disabled = true;
    const fail = msg => {
      if (submitBtn) submitBtn.disabled = false;
      box.hidden = false;
      box.className = "modal-feedback error";
      box.textContent = "⚠️ " + msg;
    };

    // Enviar a la REST API de WordPress / SQLite; el servidor decide si es alta o edición
    fetch(getApiEndpoint("/resenas"), {
      method: "POST",
      headers: getApiHeaders(),
      body: JSON.stringify({
        codigo: codigo,
        titulo: titulo,
        puntuacion: stars,
        recomendacion: recomendacion,
        comentario: comentario,
        socio: session.user,
        tipo: tipo
      })
    }).then(r => r.json().then(res => ({ ok: r.ok, res }))).then(({ ok, res }) => {
      if (!ok || !res.success) {
        return fail(res.message || res.mensaje || "No se pudo guardar la reseña.");
      }
      const previa = getMyReview(codigo);
      if (previa) {
        Object.assign(previa, { puntuacion: stars, recomendacion: recomendacion, comentario: comentario });
      } else {
        communityReviews.unshift({
          id: res.id,
          codigo: codigo,
          titulo: titulo,
          socio: session.user,
          puntuacion: stars,
          recomendacion: recomendacion,
          comentario: comentario,
          tipo: tipo || "libro",
          fecha: new Date().toISOString().slice(0, 10),
          mia: true,
          editable: true
        });
      }
      box.hidden = false;
      box.className = "modal-feedback success";
      box.innerHTML = `<strong>🎉 ¡Reseña ${res.editada ? "actualizada" : "registrada"} con éxito!</strong><br>Has valorado con <strong>${starsEmoji}</strong>. Tu opinión ya cuenta para el ranking de Valores en Juego.`;
      setTimeout(() => {
        closeModal();
        renderBooks();
        renderProposals();
        renderCommunity();
      }, 1200);
    }).catch(() => fail("No se pudo conectar con el servidor. Inténtalo de nuevo."));
  };

  window.VEJ_TOGGLE_QUICK_PRIO = () => {
    const stSelect = $("quick-mod-status");
    const prioWrap = $("quick-mod-prio-wrapper");
    if (stSelect && prioWrap) {
      prioWrap.style.display = stSelect.value === "aceptada" ? "block" : "none";
    }
  };

  window.VEJ_SUBMIT_QUICK_STATUS = (propId) => {
    const session = window.VEJ_ACTIVE_SESSION || { user: "Bibliotecario VeJ", role: "admin" };
    const nuevoEstado = $("quick-mod-status")?.value || "pendiente";
    const prioridad = nuevoEstado === "aceptada" ? ($("quick-mod-prio")?.value || "media") : "sin_valorar";
    const motivo = $("quick-mod-motivo")?.value.trim() || "";

    const box = $("modal-feedback");
    const showBox = (cls, html) => {
      if (!box) return;
      box.hidden = false;
      box.className = "modal-feedback " + cls;
      box.innerHTML = html;
    };

    // Guardar cambio mediante la REST API de WordPress; la vista solo se actualiza si el servidor confirma
    fetch(getApiEndpoint("/propuestas/cambiar-estado"), {
      method: "POST",
      headers: getApiHeaders(),
      body: JSON.stringify({
        propuesta: propId,
        nuevoEstado: nuevoEstado,
        prioridad: prioridad,
        motivo: motivo,
        moderador: session.user
      })
    }).then(r => r.json().catch(() => ({})).then(res => ({ ok: r.ok, res }))).then(({ ok, res }) => {
      if (!ok) {
        throw new Error(res.error || res.message || "El servidor rechazó el cambio de estado.");
      }
      const prop = (data.propuestas || []).find(p => p.id === propId);
      if (prop) {
        prop.estado = nuevoEstado;
        if (nuevoEstado === "aceptada") {
          prop.prioridad = prioridad;
        }
      }
      showBox("success", `<strong>🔄 Estado y prioridad actualizados:</strong> Propuesta <code>${esc(propId)}</code> pasa a <strong>${esc(statusLabel(nuevoEstado))}</strong>${nuevoEstado === 'aceptada' ? ` con prioridad <strong>${esc(prioridad)}</strong>` : ''}.`);
      setTimeout(() => {
        closeModal();
        renderProposals();
        renderCommunity();
      }, 1000);
    }).catch(err => {
      showBox("warning", `<strong>❌ No se pudo cambiar el estado:</strong> ${esc(err.message)}`);
    });
  };

  // Comprobar si hay Deep Linking en la URL al cargar (ej. #propuesta/PROP-0010)
  function checkUrlHash() {
    const hash = window.location.hash.slice(1);
    if (!hash) return;
    const [type, id] = hash.split("/");
    if ((type === "libro" || type === "propuesta") && id) {
      // Activar la pestaña adecuada
      const targetTab = type === "libro" ? "catalogo" : "propuestas";
      document.querySelectorAll(".tab").forEach(x => x.classList.toggle("active", x.dataset.tab === targetTab));
      ["catalogo","propuestas","prestamos","iniciativas"].forEach(t => {
        const p = $("panel-"+t);
        if (p) p.hidden = (t !== targetTab);
      });
      openDetailModal(id, type);
    }
  }

  // Excel maps
  function mapBooksForExcel(list){
    return list.map(b => ({
      "ID": b.id,
      "Título": b.titulo,
      "Autoría": b.autor,
      "Categoría": b.categoria,
      "Saga": b.saga || "—",
      "Volumen": b.volumen ?? "—",
      "Editorial": b.editorial || "—",
      "Año": b.anio || "—",
      "ISBN": b.isbn || "—",
      "Páginas": b.paginas || "—",
      "Estado Catálogo": statusLabel(b.estado),
      "Portada (URL)": b.imagen || "—",
      "Sinopsis": b.sinopsis || "—"
    }));
  }

  function mapProposalsForExcel(list){
    return list.map(p => ({
      "ID": p.id,
      "Título": p.titulo,
      "Autoría": p.autor,
      "Categoría": p.categoria,
      "Saga": p.saga || "—",
      "Volumen": p.volumen ?? "—",
      "ISBN Referencia": p.isbn || "—",
      "Editorial": p.editorial || "—",
      "Año": p.anio || "—",
      "Páginas": p.paginas || "—",
      "Estado": statusLabel(p.estado),
      "Prioridad": p.prioridad === "alta" ? "Alta" : p.prioridad === "media" ? "Media" : p.prioridad === "baja" ? "Baja" : "Sin valorar",
      "Tipo": p.tipo || "—",
      "Portada (URL)": p.imagen || "—",
      "Sinopsis Oficial": p.sinopsis || "—",
      "Motivo Propuesta": p.motivo || "—"
    }));
  }

  function mapLoansForExcel(list){
    return list.map(c => ({
      "ID Ejemplar": c.id,
      "Título Obra": c.titulo,
      "ID Bibliográfico": c.bibliografico || "—",
      "Ubicación": c.ubicacion || "—",
      "Disponibilidad": c.estado,
      "Alias Socio": c.alias || "—"
    }));
  }

  function mapLoansBySocioForExcel(){
    const allLoans = data.prestamos || [];
    const copiasMap = {};
    (data.ejemplares || []).forEach(e => { copiasMap[e.id] = e; });

    // Todos los préstamos históricos y activos organizados por socio
    return allLoans.map(l => {
      const ej = copiasMap[l.ejemplar] || {};
      return {
        "Socio Lector": l.socio_alias || "Sin asignar",
        "ID Préstamo": l.id,
        "Código Ejemplar": l.ejemplar,
        "Título del Libro": l.titulo,
        "Ubicación Ejemplar": ej.ubicacion || "General",
        "Fecha Préstamo": l.fecha_prestamo || "—",
        "Fecha Prevista Devolución": l.fecha_devolucion_prevista || "—",
        "Fecha Devolución Real": l.fecha_devolucion || "—",
        "Estado Préstamo": l.estado === "activo" ? "Activo (En poder del socio)" : (l.estado === "pendiente_confirmacion" ? "Pendiente Confirmación" : "Devuelto")
      };
    }).sort((a,b) => (a["Socio Lector"] || "").localeCompare(b["Socio Lector"] || ""));
  }

  function downloadExcel(sheetsObj, filename){
    if (window.XLSX) {
      const wb = XLSX.utils.book_new();
      for (const [name, rows] of Object.entries(sheetsObj)) {
        const ws = XLSX.utils.json_to_sheet(rows.length ? rows : [{"Información": "No hay datos que coincidan con la búsqueda actual"}]);
        XLSX.utils.book_append_sheet(wb, ws, name.slice(0, 31));
      }
      try {
        const wbout = XLSX.write(wb, { bookType: "xlsx", type: "array" });
        const MIME_XLSX = "application/vnd.openxmlformats-officedocument.spreadsheetml.sheet;charset=UTF-8";
        const blob = new Blob([wbout], { type: MIME_XLSX });
        const url = URL.createObjectURL(blob);
        const a = document.createElement("a");
        a.href = url;
        a.download = `${filename}.xlsx`;
        document.body.appendChild(a);
        a.click();
        document.body.removeChild(a);
        setTimeout(() => URL.revokeObjectURL(url), 1000);
        return;
      } catch(e) {
        XLSX.writeFile(wb, `${filename}.xlsx`);
        return;
      }
    }
    const firstKey = Object.keys(sheetsObj)[0];
    const rows = sheetsObj[firstKey] || [];
    if (!rows.length) return alert("No hay datos visibles para descargar.");
    const headers = Object.keys(rows[0]);
    const lines = [headers.map(h => `"${String(h).replace(/"/g, '""')}"`).join(";")];
    for (const r of rows) {
      lines.push(headers.map(h => `"${String(r[h] ?? '').replace(/"/g, '""')}"`).join(";"));
    }
    const blob = new Blob(["\uFEFF" + lines.join("\r\n")], { type: "text/csv;charset=utf-8;" });
    const url = URL.createObjectURL(blob);
    const a = document.createElement("a");
    a.href = url;
    a.download = `${filename}.csv`;
    a.click();
    URL.revokeObjectURL(url);
  }

  // Helper global para cambiar de pestaña programáticamente
  window.VEJ_SWITCH_TAB = (tabName, filterValue = null) => {
    document.querySelectorAll(".tab").forEach(x => x.classList.toggle("active", x.dataset.tab === tabName));
    ["catalogo","propuestas","prestamos","comunidad","iniciativas"].forEach(t => {
      const p = $("panel-"+t);
      if (p) p.hidden = (t !== tabName);
    });
    if (tabName === "prestamos") {
      activeSubtabLoans = "global";
      if (filterValue && $("loan-search")) {
        $("loan-search").value = filterValue;
      }
      renderLoans();
    } else if (tabName === "comunidad") {
      renderCommunity();
    } else if (tabName === "iniciativas") {
      renderIniciativas();
    }
  };

  document.querySelectorAll(".tab").forEach(btn=>btn.addEventListener("click",()=>{
    document.querySelectorAll(".tab").forEach(x=>x.classList.toggle("active",x===btn));
    ["catalogo","propuestas","prestamos","comunidad","iniciativas"].forEach(t=>{
      const p = $("panel-"+t);
      if (p) p.hidden = (t !== btn.dataset.tab);
    });
    if (btn.dataset.tab === "prestamos") {
      const session = getSession();
      const isModOrAdmin = session.isAdmin || session.isModerator || session.role === "admin" || session.role === "moderador";
      activeSubtabLoans = isModOrAdmin ? "global" : "mine";
      renderLoans();
    } else if (btn.dataset.tab === "comunidad") {
      renderCommunity();
    } else if (btn.dataset.tab === "iniciativas") {
      renderIniciativas();
    }
  }));

  function handleCatalogFilterChange() {
    updateCategorySelectors();
    renderBooks();
  }

  function handleProposalFilterChange() {
    updateCategorySelectors();
    renderProposals();
  }

  ["catalog-search","catalog-sort"].filter($).forEach(id => {
    $(id).addEventListener("input", renderBooks);
    $(id).addEventListener("change", renderBooks);
  });
  ["catalog-category","catalog-saga"].filter($).forEach(id => {
    $(id).addEventListener("input", handleCatalogFilterChange);
    $(id).addEventListener("change", handleCatalogFilterChange);
  });

  ["proposal-search","proposal-sort"].filter($).forEach(id => {
    $(id).addEventListener("input", renderProposals);
    $(id).addEventListener("change", renderProposals);
  });
  ["proposal-status","proposal-category","proposal-saga"].filter($).forEach(id => {
    $(id).addEventListener("input", handleProposalFilterChange);
    $(id).addEventListener("change", handleProposalFilterChange);
  });
  ["loan-search","loan-filter-status"].filter($).forEach(id => {
    $(id).addEventListener("input", renderLoans);
    $(id).addEventListener("change", renderLoans);
  });

  // Sub-pestañas de Préstamos para Moderador / Admin
  $("btn-subtab-myloans")?.addEventListener("click", () => {
    activeSubtabLoans = "mine";
    renderLoans();
  });
  $("btn-subtab-globalloans")?.addEventListener("click", () => {
    activeSubtabLoans = "global";
    renderLoans();
  });
  $("btn-subtab-bajas")?.addEventListener("click", () => {
    activeSubtabLoans = "bajas";
    renderLoans();
  });

  // Control de exportación a Excel: solo disponible para Moderador y Admin
  function updateExcelButtonVisibility() {
    const session = window.VEJ_ACTIVE_SESSION || { user: "Socio 07", role: "socio" };
    const btnAll = $("btn-export-all");
    if (btnAll) {
      const canExport = session.role === "moderador" || session.role === "admin";
      btnAll.style.display = canExport ? "inline-flex" : "none";
    }
  }

  const btnAll = $("btn-export-all");
  if(btnAll) btnAll.addEventListener("click", () => {
    const session = window.VEJ_ACTIVE_SESSION || { user: "Socio 07", role: "socio" };
    if (session.role !== "moderador" && session.role !== "admin") {
      alert("La exportación de datos en Excel está reservada a Moderadores y Administradores de la biblioteca.");
      return;
    }
    downloadExcel({
      "Catálogo": mapBooksForExcel(data.libros),
      "Propuestas": mapProposalsForExcel(data.propuestas),
      "Préstamos (Por Libro)": mapLoansForExcel(data.ejemplares),
      "Préstamos (Por Socio)": mapLoansBySocioForExcel()
    }, "biblioteca-vej-gestion-completa");
  });

  const metaRepo = (document.querySelector('meta[name="github-repository"]') || {}).content;
  const repo = (metaRepo && !metaRepo.includes("USUARIO")) ? metaRepo : "ferlix-dev/biblioteca-vej";
  if(repo){
    if($("github-link")) $("github-link").href=`https://github.com/${repo}`;
    if($("issue-link")) $("issue-link").href=`https://github.com/${repo}/issues/new?template=proponer-obra.yml`;
  }

  // Gestión de Modo Oscuro / Claro
  const themeToggle = $("btn-theme-toggle");
  const themeLabel = $("theme-label");

  function getPreferredTheme() {
    const saved = localStorage.getItem("vej_theme");
    if (saved === "dark" || saved === "light") return saved;
    return window.matchMedia && window.matchMedia("(prefers-color-scheme: dark)").matches ? "dark" : "light";
  }

  function applyTheme(theme) {
    if (theme === "dark") {
      document.documentElement.setAttribute("data-theme", "dark");
      if (themeToggle) {
        themeToggle.innerHTML = "☀️ <span id=\"theme-label\">Claro</span>";
        themeToggle.title = "Cambiar a modo claro";
      }
    } else {
      document.documentElement.setAttribute("data-theme", "light");
      if (themeToggle) {
        themeToggle.innerHTML = "🌙 <span id=\"theme-label\">Oscuro</span>";
        themeToggle.title = "Cambiar a modo oscuro";
      }
    }
  }

  // Inicializar tema según preferencia del navegador o guardada
  const initialTheme = getPreferredTheme();
  applyTheme(initialTheme);

  if (themeToggle) {
    themeToggle.addEventListener("click", () => {
      const current = document.documentElement.getAttribute("data-theme") || getPreferredTheme();
      const next = current === "dark" ? "light" : "dark";
      localStorage.setItem("vej_theme", next);
      applyTheme(next);
    });
  }

  // Escuchar cambios en la preferencia del sistema operativo si no se ha fijado manualmente
  if (window.matchMedia) {
    window.matchMedia("(prefers-color-scheme: dark)").addEventListener("change", e => {
      if (!localStorage.getItem("vej_theme")) {
        applyTheme(e.matches ? "dark" : "light");
      }
    });
  }

  // Gestión de Modo de Vista (Cuadrícula / Lista)
  let catalogViewMode = localStorage.getItem("vej_view_catalog") || "grid";
  let proposalViewMode = localStorage.getItem("vej_view_proposal") || "grid";

  function applyViewMode(type, mode) {
    if (type === "catalog") {
      catalogViewMode = mode;
      localStorage.setItem("vej_view_catalog", mode);
      const listEl = $("catalog-list");
      if (listEl) {
        listEl.classList.toggle("view-mode-list", mode === "list");
      }
      $("btn-view-catalog-grid")?.classList.toggle("active", mode === "grid");
      $("btn-view-catalog-list")?.classList.toggle("active", mode === "list");
    } else if (type === "proposal") {
      proposalViewMode = mode;
      localStorage.setItem("vej_view_proposal", mode);
      const listEl = $("proposal-list");
      if (listEl) {
        listEl.classList.toggle("view-mode-list", mode === "list");
      }
      $("btn-view-proposal-grid")?.classList.toggle("active", mode === "grid");
      $("btn-view-proposal-list")?.classList.toggle("active", mode === "list");
    } else if (type === "loan") {
      loanViewMode = mode;
      localStorage.setItem("vej_view_loan", mode);
      $("btn-view-loan-grid")?.classList.toggle("active", mode === "grid");
      $("btn-view-loan-list")?.classList.toggle("active", mode === "list");
      renderLoans();
    }
  }

  $("btn-view-catalog-grid")?.addEventListener("click", () => applyViewMode("catalog", "grid"));
  $("btn-view-catalog-list")?.addEventListener("click", () => applyViewMode("catalog", "list"));
  $("btn-view-proposal-grid")?.addEventListener("click", () => applyViewMode("proposal", "grid"));
  $("btn-view-proposal-list")?.addEventListener("click", () => applyViewMode("proposal", "list"));
  $("btn-view-loan-grid")?.addEventListener("click", () => applyViewMode("loan", "grid"));
  $("btn-view-loan-list")?.addEventListener("click", () => applyViewMode("loan", "list"));

  // Conmutador de agrupación en Préstamos: Por Libro vs Por Socio
  $("btn-loan-group-book")?.addEventListener("click", () => {
    loanGroupBy = "book";
    renderLoans();
  });
  $("btn-loan-group-socio")?.addEventListener("click", () => {
    loanGroupBy = "socio";
    renderLoans();
  });

  // =========================================================================
  // Ficha detallada de Iniciativa en Modal
  // =========================================================================
  function openIniciativaModal(codigo) {
    const lista = data.iniciativas || [];
    const ini = lista.find(item => item.codigo === codigo);
    if (!ini) return;

    const session = window.VEJ_ACTIVE_SESSION || (typeof VEJ_CONFIG !== "undefined" ? {
      user: VEJ_CONFIG.userAlias,
      role: VEJ_CONFIG.userRole,
      isAdmin: VEJ_CONFIG.isAdmin,
      isModerator: VEJ_CONFIG.isModerator
    } : { user: "Socio", role: "socio" });

    const canManage = session.isModerator || session.isAdmin || session.role === "moderador" || session.role === "admin";

    const estadoMap = {
      estudio: { label: "💡 En estudio", cls: "badge-ini-estudio", desc: "La propuesta está siendo analizada por el equipo de dinamización y moderación de VeJ." },
      planificacion: { label: "📋 En planificación", cls: "badge-ini-planificacion", desc: "Aprobada para avanzar. Se están definiendo recursos, logística y calendario." },
      en_marcha: { label: "🚀 En marcha / Piloto", cls: "badge-ini-marcha", desc: "Activa actualmente con pruebas piloto y participación de socios." },
      consolidada: { label: "✅ Consolidada en sede", cls: "badge-ini-consolidada", desc: "Servicio o actividad establecida de forma permanente en la sede de la asociación." }
    };

    const est = estadoMap[ini.estado] || { label: ini.estado, cls: "badge-ini-estudio", desc: "" };
    const objetivos = Array.isArray(ini.objetivos) ? ini.objetivos : [];
    const col = safeColor(ini.color_borde);

    const content = `
      <div class="modal-header" style="background: linear-gradient(135deg, ${col} 0%, #0f172a 100%); color: #fff; padding: 22px;">
        <div style="display:flex; align-items:center; gap:8px; margin-bottom:6px; flex-wrap:wrap;">
          <span class="modal-id" style="background:rgba(255,255,255,0.2); color:#fff; padding:2px 8px; border-radius:4px; font-size:0.75rem; font-weight:700;">${esc(ini.codigo)}</span>
          <span class="tag-cat" style="background:rgba(255,255,255,0.15); color:#fff; padding:2px 8px; border-radius:4px; font-size:0.75rem;">${esc(ini.categoria || 'Comunidad')}</span>
          <span class="badge ${est.cls}" style="font-size:0.75rem;">${esc(est.label)}</span>
        </div>
        <h2 id="modal-title" style="margin:4px 0 8px; font-size:1.45rem; line-height:1.25; color:#fff;">${esc(ini.titulo)}</h2>
        ${ini.responsable ? `<p class="modal-author" style="margin:0; opacity:0.9; font-size:0.85rem;">👤 <strong>Responsable:</strong> ${esc(ini.responsable)}</p>` : ''}
      </div>
      <div class="modal-body" style="padding: 22px;">
        <div style="background: var(--paper, #f8fafc); border:1px solid var(--line, #e2e8f0); border-radius:8px; padding:12px 14px; margin-bottom:16px; font-size:0.88rem; color:var(--ink, #1e293b);">
          <strong>Fase del proyecto:</strong> ${esc(est.label)} — <em>${esc(est.desc)}</em>
        </div>

        <div class="modal-notes" style="margin-bottom:18px;">
          <h4 style="margin:0 0 8px; font-size:0.95rem; color:var(--ink, #0f172a);">📖 Descripción completa de la iniciativa</h4>
          <p style="margin:0; white-space:pre-line; line-height:1.65; font-size:0.92rem; background:var(--card-subtle, #f8fafc); padding:12px 14px; border-left:3px solid ${col}; border-radius:0 6px 6px 0;">
            ${esc(ini.descripcion)}
          </p>
        </div>

        ${objetivos.length ? `
          <div class="modal-notes" style="margin-bottom:18px;">
            <h4 style="margin:0 0 8px; font-size:0.95rem; color:var(--ink, #0f172a);">🎯 Objetivos e hitos planificados</h4>
            <ul style="padding-left:20px; margin:0; line-height:1.65; font-size:0.92rem; color:var(--ink, #334155);">
              ${objetivos.map(obj => `<li style="margin-bottom:4px;">${esc(obj)}</li>`).join("")}
            </ul>
          </div>
        ` : ''}

        <div class="modal-actions-box" style="margin-top:20px; padding-top:14px; display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px;">
          <button type="button" class="btn-action" onclick="document.getElementById('modal-backdrop').hidden=true; document.body.style.overflow='';" style="background:var(--paper, #f1f5f9); border:1px solid var(--line, #cbd5e1); color:var(--ink, #475569);">
            Cerrar ficha
          </button>
          ${canManage ? `
            <button type="button" class="btn-action" style="background:${col}; color:#fff; border:none;" onclick="document.getElementById('modal-backdrop').hidden=true; document.body.style.overflow=''; if(window.VEJ_OPEN_FORM_INICIATIVA) window.VEJ_OPEN_FORM_INICIATIVA('${escJs(ini.codigo)}');">
              ✏️ Modificar iniciativa
            </button>
          ` : ''}
        </div>
      </div>
    `;

    $("modal-content").innerHTML = content;
    $("modal-backdrop").hidden = false;
    document.body.style.overflow = "hidden";
  }
  window.VEJ_OPEN_INICIATIVA_MODAL = openIniciativaModal;

  // =========================================================================
  // Renderizado dinámico de Próximas Iniciativas
  // =========================================================================
  function renderIniciativas() {
    const grid = $("iniciativas-grid");
    if (!grid) return;

    const session = window.VEJ_ACTIVE_SESSION || (typeof VEJ_CONFIG !== "undefined" ? {
      user: VEJ_CONFIG.userAlias,
      role: VEJ_CONFIG.userRole,
      isAdmin: VEJ_CONFIG.isAdmin,
      isModerator: VEJ_CONFIG.isModerator
    } : { user: "Socio", role: "socio" });const canManage = session.isModerator || session.isAdmin || session.role === "moderador" || session.role === "admin";

const btnNueva = $("btn-nueva-iniciativa");
if (btnNueva) {
  btnNueva.style.setProperty("display", canManage ? "inline-flex" : "none", "important");
  btnNueva.onclick = () => {
    if (window.VEJ_OPEN_FORM_INICIATIVA) window.VEJ_OPEN_FORM_INICIATIVA();
  };
}

const lista = data.iniciativas || [];
const countEl = $("iniciativas-count");
if (countEl) countEl.textContent = `${lista.length} activas`;

if (!lista.length) {
  grid.innerHTML = '<p class="empty" style="grid-column: 1/-1;">No hay iniciativas activas en este momento.</p>';
  return;
}

const estadoMap = {
  estudio: { label: "💡 En estudio", cls: "badge-ini-estudio" },
  planificacion: { label: "📋 En planificación", cls: "badge-ini-planificacion" },
  en_marcha: { label: "🚀 En marcha / Piloto", cls: "badge-ini-marcha" },
  consolidada: { label: "✅ Consolidada en sede", cls: "badge-ini-consolidada" }
};

grid.innerHTML = lista.map(ini => {
  const est = estadoMap[ini.estado] || { label: ini.estado, cls: "badge-ini-estudio" };
  const objetivos = Array.isArray(ini.objetivos) ? ini.objetivos : [];
  const col = safeColor(ini.color_borde);
  
  // Truncado de descripción para tarjeta compacta
  const descRaw = (ini.descripcion || "").trim();
  const descSnippet = descRaw.length > 130 ? descRaw.substring(0, 127) + "..." : descRaw;
  
  return `
        <article class="card-item card-iniciativa" style="border-top: 5px solid ${col} !important; display:flex; flex-direction:column; justify-content:space-between; cursor:pointer;" onclick="window.VEJ_OPEN_INICIATIVA_MODAL('${escJs(ini.codigo)}');">
          <div class="card-body" style="flex:1 1 auto; display:flex; flex-direction:column;">
            <div class="card-top">
              <span class="tag-cat tag-ini-cat">${esc(ini.categoria || 'Comunidad')}</span>
              <span class="badge ${est.cls}">${esc(est.label)}</span>
            </div>
            <h3 class="card-title" style="margin-top:8px; font-size:1.1rem; line-height:1.3;">${esc(ini.titulo)}</h3>
            <p class="card-snippet card-ini-desc" style="font-size:13px; line-height:1.55; margin:8px 0; flex:1 1 auto;">
              ${esc(descSnippet)}
            </p>

            ${objetivos.length ? `
              <div style="font-size:12px; color:var(--muted); margin:6px 0; font-weight:600;">
                🎯 ${objetivos.length} ${objetivos.length === 1 ? 'objetivo planificado' : 'objetivos planificados'}
              </div>
            ` : ''}

            ${ini.responsable ? `
              <div class="card-ini-resp" style="font-size:11px; margin-top:6px; padding-top:6px;">
                👤 <strong>Responsable:</strong> ${esc(ini.responsable)}
              </div>
            ` : ''}
          </div>

          <div class="card-actions" style="padding:10px 16px 14px; border-top:1px solid var(--line, #e2e8f0); display:flex; justify-content:space-between; align-items:center; gap:8px;" onclick="event.stopPropagation();">
            <button type="button" class="btn-action" style="flex:1; justify-content:center; font-size:0.8rem; padding:6px 10px;" onclick="window.VEJ_OPEN_INICIATIVA_MODAL('${escJs(ini.codigo)}');">
              👁️ Ver ficha completa
            </button>
            ${canManage ? `
              <button type="button" class="btn-action-small btn-ini-edit" style="font-size:0.78rem; padding:6px 10px;" title="Editar iniciativa" onclick="if(window.VEJ_OPEN_FORM_INICIATIVA) window.VEJ_OPEN_FORM_INICIATIVA('${escJs(ini.codigo)}');">
                ✏️
              </button>
            ` : ''}
          </div>
        </article>
      `;
}).join("");
}

// Exponer renderIniciativas globalmente para wp-simulation.js
window.VEJ_RENDER_INICIATIVAS = renderIniciativas;

// Sincronización en tiempo real con la REST API de WordPress / SQLite
// Si el servidor REST API está disponible, refresca el catálogo y propuestas con la base de datos viva
if (window.location.protocol.startsWith("http")) {
  fetch(getApiEndpoint("/datos"))
    .then(r => r.json())
    .then(dbData => {
      if (dbData && (dbData.libros || dbData.catalogo)) {
        data.libros = dbData.libros || dbData.catalogo || [];
        data.ejemplares = dbData.ejemplares || [];
        data.propuestas = dbData.propuestas || [];
        data.prestamos = dbData.prestamos || [];
        data.bajas = dbData.bajas || [];
        data.iniciativas = dbData.iniciativas || [];
        data.ubicaciones = dbData.ubicaciones || [];
        window.BIBLIOTECA_DATA = data;
        // Si estamos conectados a la REST API viva, las reseñas maestras vienen de la BBDD
        communityReviews = dbData.resenas || [];
        
        // Actualizar contadores
        if ($("stat-books")) $("stat-books").textContent = data.libros.length;
        if ($("stat-copies")) $("stat-copies").textContent = data.ejemplares.length;
        if ($("stat-proposals")) $("stat-proposals").textContent = data.propuestas.length;
        
        // Repoblar selectores de categorías con los datos actualizados de SQLite
        updateCategorySelectors();
        
        renderBooks();
        renderProposals();
        renderLoans();
        renderCommunity();
        renderIniciativas();
      }
    })
    .catch(() => {
      // Fallback transparente a datos estáticos si se abre directamente como file:///
    });
}

applyViewMode("catalog", catalogViewMode);
applyViewMode("proposal", proposalViewMode);
applyViewMode("loan", loanViewMode);
renderBooks();
renderProposals();
updateExcelButtonVisibility();
renderLoans();
renderCommunity();
renderIniciativas();
checkUrlHash();
})();