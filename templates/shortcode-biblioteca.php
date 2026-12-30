<?php
if (!defined('ABSPATH')) {
    exit;
}
?>
<div id="vej-biblioteca-app-root" class="vej-theme-light">
  <header class="hero">
    <div class="hero-bg-logo" aria-hidden="true"></div>
    <div class="wrap hero-wrap">
      <div class="hero-content">
        <p class="eyebrow">VALORES EN JUEGO · BIBLIOTECA</p>
        <h1>Biblioteca <span>VeJ</span></h1>
        <p class="intro">Un espacio para descubrir historias, mundos e ideas.</p>
      </div>
      <div class="hero-stats-box">
        <div class="stats" aria-label="Resumen del catálogo">
          <div class="stat-pill"><strong id="stat-books">0</strong><span>fichas</span></div>
          <div class="stat-pill"><strong id="stat-copies">0</strong><span>ejemplares</span></div>
          <div class="stat-pill"><strong id="stat-proposals">0</strong><span>propuestas</span></div>
        </div>
      </div>
    </div>
  </header>

  <div class="sticky-nav-wrapper" id="sticky-nav-wrapper">
    <div class="wrap sticky-nav-inner">
      <nav class="tabs" aria-label="Secciones">
        <button class="tab active" data-tab="catalogo">Catálogo</button>
        <button class="tab" data-tab="propuestas">Propuestas</button>
        <button class="tab" data-tab="prestamos" id="tab-prestamos">Préstamos</button>
        <button class="tab" data-tab="comunidad">⭐ Reseñas y Ranking</button>
        <button class="tab" data-tab="iniciativas">🚀 Próximas iniciativas</button>
        <div class="nav-actions">
          <button class="theme-toggle-btn" id="btn-theme-toggle" title="Alternar entre modo claro y oscuro" aria-label="Cambiar tema">🌓 <span id="theme-label">Tema</span></button>
          <button class="btn-excel" id="btn-export-all" title="Descargar todo el catálogo en Excel con 4 hojas">📥 Excel</button>
        </div>
      </nav>
      <!-- Sub-barra pegada de acciones -->
      <div class="subnav-actions-bar" id="subnav-actions-bar">
        <div style="display:flex; justify-content:space-between; align-items:center; width:100%; flex-wrap:wrap; gap:8px;">
          <div style="display:flex; align-items:center; gap:8px; font-size:13px;">
            <span id="vej-user-badge"></span>
          </div>
          <div style="display:flex; align-items:center; gap:8px;" id="vej-admin-actions">
            <!-- Botones inyectados dinámicamente según rol en biblioteca.js -->
          </div>
        </div>
      </div>
    </div>
  </div>

  <main class="wrap main">
    <!-- Panel Catálogo -->
    <section id="panel-catalogo" class="panel">
      <div class="section-head">
        <div><p class="eyebrow dark">FONDO DISPONIBLE</p><h2>Catálogo de obras</h2></div>
        <span class="count" id="catalog-count">0 obras</span>
      </div>
      <div class="filters">
        <label class="search">Buscar
          <input id="catalog-search" type="search" placeholder="Título, autor, ISBN, saga…">
        </label>
        <label>Categoría
          <select id="catalog-category"><option value="">Todas</option></select>
        </label>
        <label>Saga
          <select id="catalog-saga"><option value="">Todas las sagas</option></select>
        </label>
        <label>Ordenar por
          <select id="catalog-sort">
            <option value="titulo_asc">📖 Título (A → Z)</option>
            <option value="titulo_desc">📖 Título (Z → A)</option>
            <option value="autor_asc">✍️ Autor (A → Z)</option>
            <option value="categoria_asc">🏷️ Categoría</option>
            <option value="disponibilidad">🟢 Disponibilidad (libres primero)</option>
            <option value="nota_desc">⭐ Mejor valorados (Puntuación)</option>
            <option value="codigo_desc">✨ Novedades (Últimas incorporaciones)</option>
          </select>
        </label>
        <div class="view-toggle-group" id="catalog-view-toggle">
          <button class="btn-view-mode active" id="btn-view-catalog-grid" title="Vista en cuadrícula" data-view="grid">▦ Cuadrícula</button>
          <button class="btn-view-mode" id="btn-view-catalog-list" title="Vista en lista" data-view="list">☰ Lista</button>
        </div>
      </div>
      <div id="catalog-list" class="grid-modern"></div>
      <p id="catalog-empty" class="empty" hidden>No hay fichas que coincidan.</p>
    </section>

    <!-- Panel Propuestas -->
    <section id="panel-propuestas" class="panel" hidden>
      <div class="section-head">
        <div><p class="eyebrow dark">PARTICIPACIÓN</p><h2>Propuestas de la comunidad</h2></div>
        <span class="count" id="proposal-count">0 propuestas</span>
      </div>
      <div class="filters">
        <label class="search">Buscar
          <input id="proposal-search" type="search" placeholder="Título, autor, saga…">
        </label>
        <label>Categoría
          <select id="proposal-category"><option value="">Todas</option></select>
        </label>
        <label>Saga
          <select id="proposal-saga"><option value="">Todas las sagas</option></select>
        </label>
        <label>Estado
          <select id="proposal-status"><option value="">Todos los estados</option><option value="pendiente">Pendiente</option><option value="en_revision">En revisión</option><option value="aceptada">Aceptada</option><option value="aplazada">Aplazada</option></select>
        </label>
        <label>Ordenar por
          <select id="proposal-sort">
            <option value="codigo_desc">✨ Novedades (Recientes)</option>
            <option value="titulo_asc">📖 Título (A → Z)</option>
            <option value="autor_asc">✍️ Autor (A → Z)</option>
            <option value="prioridad">🔥 Prioridad (Alta a Baja)</option>
            <option value="nota_desc">⭐ Valoración comunitaria</option>
          </select>
        </label>
        <div class="view-toggle-group" id="proposal-view-toggle">
          <button class="btn-view-mode active" id="btn-view-proposal-grid" title="Vista en cuadrícula" data-view="grid">▦ Cuadrícula</button>
          <button class="btn-view-mode" id="btn-view-proposal-list" title="Vista en lista" data-view="list">☰ Lista</button>
        </div>
      </div>
      <div id="proposal-list" class="grid-modern"></div>
      <p id="proposal-empty" class="empty" hidden>No hay propuestas que coincidan.</p>
    </section>

    <!-- Panel Préstamos -->
    <section id="panel-prestamos" class="panel" hidden>
      <div class="section-head">
        <div><p class="eyebrow dark" id="loan-eyebrow">DISPONIBILIDAD</p><h2 id="loan-section-title">Ejemplares y préstamos</h2></div>
        <div class="head-actions" style="display:flex; align-items:center; gap:12px; flex-wrap:wrap;">
          <div id="loan-view-toggle-container" style="display:flex; align-items:center; gap:6px;">
            <button class="subtab-loan-btn active" id="btn-subtab-myloans" style="padding:6px 14px; font-size:13px;" data-subtab="mine">📖 Mis Préstamos</button>
            <button class="subtab-loan-btn" id="btn-subtab-globalloans" style="padding:6px 14px; font-size:13px; display:none;" data-subtab="global">📋 Gestión Global</button>
            <button class="subtab-loan-btn" id="btn-subtab-bajas" style="padding:6px 14px; font-size:13px; display:none;" data-subtab="bajas">🗑️ Bajas y Retiradas</button>
          </div>
          <span class="count" id="loan-count"></span>
        </div>
      </div>
      <p class="privacy-note" id="loan-privacy-note">Por privacidad, los préstamos se muestran con alias de socio, nunca con nombres personales.</p>
      
      <div id="loan-overdue-alert-banner" style="display:none; margin-bottom:16px;"></div>

      <div class="filters" id="loan-filters-bar" style="margin-bottom:16px;">
        <label class="search" style="flex:1; min-width:220px;">Buscar préstamo / ejemplar
          <input id="loan-search" type="search" placeholder="Título, ISBN, ejemplar, socio…">
        </label>
        <label id="loan-member-label" style="display:none;">Socio
          <select id="loan-member" style="width:100%; min-width:0;">
            <option value="">Todos los socios</option>
          </select>
        </label>
        <label id="loan-filter-status-label"><span id="loan-status-title">Disponibilidad</span>
          <select id="loan-filter-status">
            <option value="">Todos los estados</option>
            <option value="retrasados">⚠️ Libros no devueltos (Fuera de plazo)</option>
            <option value="disponible">🟢 Disponible</option>
            <option value="prestado">🔴 Prestado</option>
            <option value="en reparación">En reparación</option>
            <option value="extraviado">Extraviado</option>
            <option value="activo">En lectura (activo)</option>
            <option value="pendiente_confirmacion">🔔 Devolución pendiente de confirmación</option>
            <option value="devuelto">Devuelto</option>
            <option value="cerrado_baja" hidden>Cerrado por baja</option>
          </select>
        </label>
        <div class="view-toggle-group" id="loan-groupby-toggle" style="display:none;">
          <button type="button" class="btn-view-mode active" id="btn-loan-group-book" title="Ver por Libro / Ejemplar">📚 Por Libro</button>
          <button type="button" class="btn-view-mode" id="btn-loan-group-socio" title="Ver agrupado por Socio">👥 Por Socio</button>
        </div>
        <div class="view-toggle-group" id="loan-view-toggle">
          <button class="btn-view-mode active" id="btn-view-loan-grid" title="Vista en cuadrícula / tarjetas" data-view="grid">▦ Cuadrícula</button>
          <button class="btn-view-mode" id="btn-view-loan-list" title="Vista en lista / tabla" data-view="list">☰ Lista</button>
        </div>
      </div>

      <div id="loan-cards-grid" class="grid-modern" style="margin-top:16px;"></div>
      <p id="loan-empty" class="empty" hidden>Aún no hay ejemplares registrados.</p>
    </section>

    <!-- Panel Reseñas y Ranking -->
    <section id="panel-comunidad" class="panel" hidden>
      <div class="section-head">
        <div><p class="eyebrow dark">VALORACIONES Y OPINIÓN COLECTIVA</p><h2>⭐ Reseñas y Favoritos de VeJ</h2></div>
        <span class="count" id="community-count">Comunidad</span>
      </div>
      <p style="font-size:15px; color:#475569; margin-bottom:24px; line-height:1.6;">
        Descubre qué opinan los socios de <strong>Valores en Juego</strong> sobre las lecturas del catálogo y las propuestas.
      </p>

      <div style="display:grid; grid-template-columns: repeat(auto-fit, minmax(320px, 1fr)); gap:20px; margin-bottom:28px;">
        <div style="background:var(--card-subtle, #f8fafc); border:1px solid var(--line, #e2e8f0); border-radius:12px; padding:18px;">
          <h3 style="font-size:16px; margin:0 0 12px; display:flex; align-items:center; gap:8px;">🏆 Obras más valoradas en Catálogo</h3>
          <div id="community-top-books" style="display:flex; flex-direction:column; gap:10px;"></div>
        </div>
        <div style="background:var(--card-subtle, #f8fafc); border:1px solid var(--line, #e2e8f0); border-radius:12px; padding:18px;">
          <h3 style="font-size:16px; margin:0 0 12px; display:flex; align-items:center; gap:8px;">🔥 Propuestas más aclamadas por socios</h3>
          <div id="community-top-proposals" style="display:flex; flex-direction:column; gap:10px;"></div>
        </div>
      </div>

      <h3 style="font-size:18px; margin:24px 0 12px;">💬 Muro de Reseñas Recientes de Socios</h3>
      <div id="community-reviews-feed" class="grid-modern" style="grid-template-columns: repeat(auto-fill, minmax(320px, 1fr));"></div>
    </section>

    <!-- Panel Iniciativas -->
    <section id="panel-iniciativas" class="panel" hidden>
      <div class="section-head">
        <div><p class="eyebrow dark">VISIÓN DE FUTURO Y COMUNIDAD</p><h2>Próximas Iniciativas</h2></div>
        <div style="display:flex; align-items:center; gap:12px; flex-wrap:wrap;">
          <button type="button" id="btn-nueva-iniciativa" class="btn-action" style="display:none; background:#10b981; color:white; border:none; padding:6px 14px; border-radius:6px; font-size:12px; font-weight:700; cursor:pointer;">
            ✨ + Nueva Iniciativa
          </button>
          <span class="count" id="iniciativas-count">Roadmap activo</span>
        </div>
      </div>
      <p style="font-size:15px; color:#475569; margin-bottom:24px; line-height:1.6;">
        La Biblioteca VeJ aspira a convertirse en el centro de dinamización cultural y de ocio alternativo para los socios de <strong>Valores en Juego</strong>. Estas son las propuestas y mejoras que queremos poner en marcha:
      </p>

      <div id="iniciativas-grid" class="grid-modern" style="grid-template-columns: repeat(auto-fill, minmax(320px, 1fr));">
      </div>

      <div class="iniciativas-info-box" style="margin-top:32px; padding:18px; border-radius:10px;">
        <h4 style="margin:0 0 8px;">💬 ¿Tienes otra idea o quieres ayudar a dinamizar alguna de estas áreas?</h4>
        <p style="margin:0; font-size:13px;">
          Cualquier socio puede proponer iniciativas planteándolas en los grupos de WhatsApp de la asociación para su revisión conjunta, o en las asambleas y canales de moderación.
        </p>
      </div>
    </section>
  </main>

  <!-- Modal emergente para detalle y formularios -->
  <div id="modal-backdrop" class="modal-backdrop" hidden>
    <div class="modal-card" role="dialog" aria-modal="true" aria-labelledby="modal-title">
      <button class="modal-close" id="modal-close" aria-label="Cerrar ventana">×</button>
      <div id="modal-content"></div>
    </div>
  </div>
</div>