/* =====================================================================
   JEFES DIRECTOS POR ROL
   Para cada rol (T_ROLES) define su(s) jefe(s) directo(s) (T_ROLES_JEFES_DIRECTOS).
   Usa el nucleo SP.* de solicitudes-proveedores (api, drawer, toast, iconos).
   ===================================================================== */
(function (window, $) {
  'use strict';

  const SP = window.SP;
  const st = { roles: [], texto: '', soloSinJefe: false, $root: null };

  $(function () {
    st.$root = $('#sp-root');
    pintarShell();
    cargar();
  });

  function pintarShell() {
    st.$root.html(
      '<header class="sp-header"><div><h1 class="sp-header__title">Jefes directos por rol</h1>' +
      '<p class="sp-header__sub">Defina a que rol reporta cada rol. Ejemplo: Auxiliar de compras &rarr; Gerente de compras.</p></div></header>' +
      '<div class="sp-toolbar"><div class="sp-search sp-toolbar__grow">' + SP.icono('search') +
      '<input type="search" class="sp-input" placeholder="Buscar rol o jefe" data-texto aria-label="Buscar"></div>' +
      '<div class="sp-chips"><button type="button" class="sp-chip" data-sin-jefe aria-pressed="false">Sin jefe asignado</button></div></div>' +
      '<div class="sp-card"><div class="sp-table-wrap"><table class="sp-table"><thead><tr>' +
        '<th>Rol</th><th>Jefe(s) directo(s)</th><th class="sp-num">Roles a cargo</th><th style="width:1%"></th>' +
      '</tr></thead><tbody data-filas></tbody></table></div></div>'
    );
    st.$root.find('[data-filas]').html('<tr><td colspan="4"><div class="sp-skeleton" style="height:120px"></div></td></tr>');

    st.$root.on('input', '[data-texto]', SP.debounce(function () {
      st.texto = $.trim($(this).val()).toLowerCase();
      pintarFilas();
    }, 150));
    st.$root.on('click', '[data-sin-jefe]', function () {
      st.soloSinJefe = !st.soloSinJefe;
      $(this).attr('aria-pressed', st.soloSinJefe);
      pintarFilas();
    });
    st.$root.on('click', '[data-editar]', function () {
      const id = +$(this).data('editar');
      abrirFormulario(st.roles.filter(function (r) { return +r.ID === id; })[0]);
    });
  }

  function cargar() {
    SP.api('listar').then(function (d) {
      st.roles = d.roles;
      pintarFilas();
    }, function (err) {
      st.$root.find('[data-filas]').html('<tr><td colspan="4">' + SP.vacio('No fue posible cargar los roles', err.message, 'alert') + '</td></tr>');
    });
  }

  function pintarFilas() {
    const lista = st.roles.filter(function (r) {
      if (st.soloSinJefe && r.JEFES.length) { return false; }
      const hay = (r.TITULO + ' ' + r.JEFES.map(function (j) { return j.TITULO; }).join(' ')).toLowerCase();
      return !st.texto || hay.indexOf(st.texto) !== -1;
    });
    const $f = st.$root.find('[data-filas]');
    if (!lista.length) {
      $f.html('<tr><td colspan="4">' + SP.vacio('Sin resultados', 'Ajuste la busqueda o el filtro.', 'search') + '</td></tr>');
      return;
    }
    $f.html(lista.map(function (r) {
      const jefes = r.JEFES.length
        ? r.JEFES.map(function (j) { return '<span class="sp-tag sp-tag--brand">' + SP.esc(j.TITULO) + '</span>'; }).join(' ')
        : '<span class="sp-cell-sub">Sin jefe asignado</span>';
      return '<tr>' +
        '<td><div class="sp-cell-main">' + SP.esc(r.TITULO) + '</div></td>' +
        '<td><div class="sp-chips">' + jefes + '</div></td>' +
        '<td class="sp-num">' + r.SUBORDINADOS + '</td>' +
        '<td><button type="button" class="sp-btn sp-btn--sm" data-editar="' + r.ID + '">' + SP.icono('edit') + 'Asignar</button></td></tr>';
    }).join(''));
  }

  function abrirFormulario(rol) {
    if (!rol) { return; }
    const actuales = rol.JEFES.map(function (j) { return +j.ID; });
    const opciones = st.roles.filter(function (r) { return +r.ID !== +rol.ID; });

    const drawer = SP.drawer.abrir({
      angosto: true,
      titulo: 'Jefes directos',
      subtitulo: SP.esc(rol.TITULO),
      cuerpo:
        '<form data-form novalidate>' +
        '<div class="sp-field"><span class="sp-label">Seleccione el/los rol(es) que son jefe directo de este rol</span>' +
        '<input type="hidden" name="jefes" value="">' +
        '<div class="sp-search" style="margin:8px 0">' + SP.icono('search') + '<input type="search" class="sp-input" placeholder="Buscar rol" data-buscar aria-label="Buscar rol"></div>' +
        '<div data-lista style="max-height:55vh;overflow:auto">' +
          opciones.map(function (r) {
            return '<label class="sp-switch" data-item="' + SP.esc(r.TITULO.toLowerCase()) + '" style="display:flex;padding:6px 0">' +
              '<input type="checkbox" value="' + r.ID + '"' + (actuales.indexOf(+r.ID) !== -1 ? ' checked' : '') + '><span></span>' + SP.esc(r.TITULO) + '</label>';
          }).join('') +
        '</div></div></form>',
      pie: '<button type="button" class="sp-btn sp-btn--ghost" data-cerrar>Cancelar</button>' +
           '<button type="button" class="sp-btn sp-btn--primary" data-guardar>' + SP.icono('check') + 'Guardar</button>'
    });

    const $form = drawer.$el.find('[data-form]');
    $form.on('submit', function (e) { e.preventDefault(); });
    $form.on('input', '[data-buscar]', function () {
      const q = $.trim($(this).val()).toLowerCase();
      $form.find('[data-item]').each(function () {
        $(this).toggle(!q || String($(this).data('item')).indexOf(q) !== -1);
      });
    });

    drawer.$el.on('click', '[data-guardar]', function () {
      const $b = $(this);
      const jefes = $form.find('[data-lista] input:checked').map(function () { return this.value; }).get();
      SP.boton.cargando($b, 'Guardando...');
      SP.api('guardar', { rol_id: rol.ID, jefes: jefes.join(',') }).then(function (d) {
        st.roles = d.roles;
        drawer.cerrar();
        pintarFilas();
        SP.toast('Jefes directos de "' + rol.TITULO + '" guardados', 'ok');
      }, function (err) {
        SP.boton.restaurar($b);
        SP.mostrarErrores($form, err.errores);
        SP.toast((err.errores && err.errores.jefes) || err.message, 'error');
      });
    });
  }

})(window, jQuery);
