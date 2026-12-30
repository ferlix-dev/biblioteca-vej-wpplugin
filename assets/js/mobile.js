(() => {
  function setup() {
    const byId = id => document.getElementById(id);
    const root = byId('vej-biblioteca-app-root');
    if (!root || !window.HTMLDialogElement || !HTMLDialogElement.prototype.showModal) return;
    const find = sel => root.querySelector(sel);
    const small = matchMedia('(max-width: 767px)');
    const create = (tag, cls, label) => {
      const el = document.createElement(tag);
      el.className = cls;
      if (label) el.textContent = label;
      return el;
    };
    function button(parent, label, action, cls = '') {
      const el = create('button', cls, label);
      el.type = 'button';
      el.addEventListener('click', action);
      parent.append(el);
      return el;
    }
    const sheet = create('dialog', 'vb-sheet');
    sheet.setAttribute('aria-labelledby', 'vb-title');
    root.append(sheet);
    sheet.addEventListener('click', e => {
      if (e.target !== sheet) return;
      const r = sheet.getBoundingClientRect();
      if (e.clientX < r.left || e.clientX > r.right || e.clientY < r.top || e.clientY > r.bottom) sheet.close();
    });
    function prepare(title) {
      const head = create('div', 'vb-head');
      const heading = create('h2','',title);
      heading.id = 'vb-title';
      head.append(heading);
      button(head, 'Cerrar', () => sheet.close());
      sheet.replaceChildren(head);
    }
    const nav = create('nav','vb-mobile vb-tabs');
    nav.setAttribute('aria-label','Secciones de Biblioteca');
    find('.sticky-nav-inner').prepend(nav);
    function go(key) {
      if (sheet.open) sheet.close();
      find('.tab[data-tab="'+key+'"]').click();
      if (byId('sticky-nav-wrapper').getBoundingClientRect().top <= 1) {
        byId('sticky-nav-wrapper').scrollIntoView();
      }
    }
    const tabs = {};
    for (const [key,label] of Object.entries({catalogo:'Catálogo',prestamos:'Préstamos',propuestas:'Propuestas'})) {
      tabs[key] = button(nav,label,()=>go(key));
      tabs[key].setAttribute('aria-controls','panel-'+key);
    }
    tabs.more = button(nav,'Más ▾',()=>{
      prepare('Más en Biblioteca');
      button(sheet,'Reseñas y ranking',()=>go('comunidad'));
      button(sheet,'Próximas iniciativas',()=>go('iniciativas'));
      const actions = [
        ['devolucion','Registrar devolución'],['estado','Cambiar estado'],
        ['adquirir','Adquirir obra'],['carga-masiva','Carga masiva'],
        ['excel','Exportar a Excel'],['baja','Dar de baja']
      ];
      let header = false;
      for (const [key,label] of actions) {
        const original = byId(key==='excel'?'btn-export-all':'btn-open-form-'+key);
        if (!original || original.hidden || original.style.display==='none') continue;
        if (!header) sheet.append(create('h3','','Gestión de biblioteca'));
        header = true;
        button(sheet,label,()=>{ sheet.close(); original.click(); },key==='baja'?'vb-danger':'');
      }
      // Usar el mismo control y su estado de guardado en los dos menús.
      const control = document.querySelector('.vej-appearance-control');
      if (control) {
        const marker = document.createComment('Posición de Apariencia');
        control.before(marker);
        sheet.append(control);
        sheet.addEventListener('close',()=>marker.replaceWith(control),{once:true});
      } else if (!document.documentElement.dataset.memberTheme) {
        button(sheet,'Cambiar tema',()=>{sheet.close();byId('btn-theme-toggle').click();});
      }
      sheet.showModal();
    });
    tabs.more.setAttribute('aria-haspopup','dialog');
    function sync() {
      const current = find('.tabs .tab.active')?.dataset.tab;
      for (const [key,el] of Object.entries(tabs)) {
        if (key === (tabs[current] ? current : 'more')) el.setAttribute('aria-current','page');
        else el.removeAttribute('aria-current');
      }
    }
    new MutationObserver(sync).observe(find('.tabs'), {subtree:true,attributes:true,attributeFilter:['class']});
    sync();

    function review() {
      prepare('Elegir obra para reseñar');
      const search = create('input','');
      search.type = 'search';
      search.placeholder = 'Buscar título o autor';
      search.setAttribute('aria-label',search.placeholder);
      search.autofocus = true;
      const results = create('div','vb-results');
      sheet.append(search,results);
      function update() {
        const q = search.value.toLowerCase().trim();
        results.replaceChildren();
        const data = window.BIBLIOTECA_DATA || {};
        for (const [type,list] of [['libro',data.libros],['propuesta',data.propuestas]]) {
          for (const item of list || []) {
            const name = [item.titulo,item.autor,item.id].filter(Boolean).join(' · ');
            if (!name.toLowerCase().includes(q)) continue;
            button(results,(type==='libro'?'':'Propuesta · ')+name,()=>{
              sheet.close();
              window.VEJ_OPEN_REVIEW_FOR(item.id,item.titulo,type);
            });
          }
        }
        if (!results.childElementCount) results.append(create('p','','No hay coincidencias.'));
      }
      search.addEventListener('input',update);
      update();
      sheet.showModal();
    }
    const loan = () => byId('btn-open-form-prestamo').click();
    for (const [key,label,fn] of [
      ['prestamos','Solicitar préstamo',loan],
      ['propuestas','Proponer obra',()=>byId('btn-open-form-propuesta').click()],
      ['comunidad','Escribir reseña',review]
    ]) {
      const box = create('div','vb-mobile vb-action');
      button(box,label,fn,'vb-primary');
      byId('panel-'+key).querySelector('.section-head').after(box);
    }
    const filters = find('#panel-catalogo .filters');
    const tools = create('div','vb-mobile vb-tools');
    filters.querySelector('.search').after(tools);
    const toggle = button(tools,'Filtros',()=>{
      const open = filters.classList.toggle('vb-open');
      toggle.setAttribute('aria-expanded',String(open));
    });
    toggle.setAttribute('aria-expanded','false');
    const view = button(tools,'Vista',()=>{
      const list = byId('catalog-list').classList.contains('view-mode-list');
      byId('btn-view-catalog-'+(list?'grid':'list')).click();
      viewLabel();
    });
    function viewLabel() {
      const list = byId('catalog-list').classList.contains('view-mode-list');
      view.textContent = list?'▦ Vista':'☰ Vista';
      view.setAttribute('aria-label',list?'Cambiar a cuadrícula':'Cambiar a lista');
    }
    viewLabel();
    button(tools,'Solicitar préstamo',loan,'vb-primary');
    const label = create('label','vb-availability','Disponibilidad');
    const available = create('select','');
    available.id = 'catalog-availability';
    available.add(new Option('Todas',''));
    available.add(new Option('Con ejemplares libres','free'));
    available.add(new Option('Sin ejemplares libres','busy'));
    label.append(available);
    byId('catalog-sort').parentElement.before(label);
    available.addEventListener('change',()=>{
      label.classList.toggle('vb-selected',!!available.value);
      byId('catalog-sort').dispatchEvent(new Event('change'));
    });
    function count() {
      const selected = [...filters.querySelectorAll('select')].filter(s=>s.selectedIndex>0).length;
      toggle.textContent = selected?'Filtros · '+selected:'Filtros';
    }
    filters.addEventListener('change',count);
    small.addEventListener('change',()=>{if (sheet.open) sheet.close();viewLabel();count();});
    root.classList.add('vb-compact');
  }
  if (document.readyState==='loading') document.addEventListener('DOMContentLoaded',setup);
  else setup();
})();
