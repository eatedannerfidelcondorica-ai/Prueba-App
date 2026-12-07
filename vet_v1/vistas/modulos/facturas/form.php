<?php require __DIR__ . '/../../inc/layout_inicio.php'; ?>
<?= encabezado('Comercial', 'Emitir factura', 'fas fa-file-invoice-dollar', 'Agregue servicios y productos. Los precios se toman del catálogo y los productos descuentan stock.') ?>
<?= alertaError($error) ?>
<form method="POST" class="needs-validation" novalidate action="<?= e(url('factura_crear')) ?>" id="formFactura"><?= csrfCampo() ?>
<div class="row g-4">
    <div class="col-xl-8">
        <section class="card card-custom panel mb-4">
            <h3><i class="fas fa-user"></i>Cliente</h3>
            <div class="row">
                <div class="col-md-6 mb-3"><label class="req form-label small fw-semibold">Mascota (propietario)</label><select name="id_mascota" class="form-select" required><?= opcionesMascotas($mascotas, $datos['id_mascota'] ?? '') ?></select></div>
                <div class="col-md-6 mb-3"><label class="form-label small fw-semibold">Veterinario que atendió</label><select name="id_veterinario" class="form-select"><?= opcionesVeterinarios($veterinarios, $datos['id_veterinario'] ?? '', 'No aplica') ?></select></div>
                <div class="col-md-4 mb-3"><label class="form-label small fw-semibold">NIT / CI</label><input name="nit_factura" class="form-control" inputmode="numeric" pattern="\d{4,15}" value="<?= e($datos['nit_factura'] ?? '') ?>"></div>
                <div class="col-md-8 mb-3"><label class="form-label small fw-semibold">Razón social</label><input name="razon_social" class="form-control" value="<?= e($datos['razon_social'] ?? '') ?>"></div>
            </div>
        </section>
        <section class="card card-custom panel">
            <h3><i class="fas fa-list"></i>Detalle</h3>
            <table class="table align-middle items-table" id="tablaItems"><thead><tr><th>Ítem</th><th style="width:90px">Cant.</th><th style="width:120px">P. unit.</th><th style="width:110px">Desc. (Bs)</th><th style="width:120px" class="text-end">Importe</th><th></th></tr></thead><tbody></tbody></table>
            <button type="button" class="btn btn-outline-primary btn-sm" id="btnAgregar"><i class="fas fa-plus"></i> Agregar ítem</button>
        </section>
    </div>
    <div class="col-xl-4">
        <section class="card card-custom panel">
            <h3><i class="fas fa-calculator"></i>Totales</h3>
            <ul class="list-compact mb-3">
                <li>Subtotal <strong id="tSub">Bs 0.00</strong></li>
                <li>IVA (13 %) <strong id="tIva">Bs 0.00</strong></li>
                <li class="fs-5">Total <strong id="tTot" class="text-success">Bs 0.00</strong></li>
            </ul>
            <div class="mb-2"><label class="req form-label small fw-semibold">Método de pago</label><select name="metodo_pago" class="form-select"><?= opcionesLista($metodos, $datos['metodo_pago'] ?? 'Efectivo') ?></select></div>
            <div class="mb-2"><label class="form-label small fw-semibold">Pago recibido ahora (Bs)</label><input type="number" step="0.01" min="0" name="pago_inicial" id="pagoInicial" class="form-control" value="<?= e($datos['pago_inicial'] ?? '') ?>" placeholder="Vacío = queda pendiente"><div class="form-hint">Si es menor al total, la factura queda en estado "Parcial".</div></div>
            <div class="mb-2"><input name="referencia" class="form-control" placeholder="Referencia (N° transacción QR, etc.)" value="<?= e($datos['referencia'] ?? '') ?>"></div>
            <div class="mb-3"><textarea name="observaciones" class="form-control" rows="2" placeholder="Observaciones"><?= e($datos['observaciones'] ?? '') ?></textarea></div>
            <button class="btn btn-accento w-100"><i class="fas fa-check"></i> Emitir factura</button>
            <a href="<?= e(url('facturas')) ?>" class="btn btn-light w-100 mt-2">Cancelar</a>
        </section>
    </div>
</div>
</form>
<?php
$catalogoItems = [];
foreach ($servicios as $s) $catalogoItems[] = ['k' => 'servicio:' . $s['id_servicio'], 'g' => 'Servicios · ' . $s['categoria'], 'n' => $s['nombre_servicio'], 'p' => (float)$s['precio_base'], 's' => null];
foreach ($productos as $p) $catalogoItems[] = ['k' => 'producto:' . $p['id_producto'], 'g' => 'Productos', 'n' => $p['nombre'], 'p' => (float)$p['precio_venta'], 's' => (int)$p['stock']];
$scriptsExtra = '<script>const CATALOGO=' . json_encode($catalogoItems, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) . ', IVA=' . IVA_PORCENTAJE . ';</script>' . <<<'JS'
<script>
(function(){
  const tbody=document.querySelector('#tablaItems tbody');
  const fmt=n=>'Bs '+n.toFixed(2);
  function opciones(){let h='<option value="">Seleccione servicio o producto…</option>',g='';
    CATALOGO.forEach(c=>{if(c.g!==g){if(g)h+='</optgroup>';h+='<optgroup label="'+c.g+'">';g=c.g;}
      h+='<option value="'+c.k+'" data-p="'+c.p+'" data-s="'+(c.s??'')+'">'+c.n+(c.s!==null?' (stock '+c.s+')':'')+'</option>';});
    return h+'</optgroup>';}
  function fila(){const tr=document.createElement('tr');
    tr.innerHTML='<td><select class="form-select item-sel" required>'+opciones()+'</select><input type="hidden" name="item_tipo[]"><input type="hidden" name="item_id[]"></td>'+
      '<td><input type="number" min="1" value="1" name="item_cantidad[]" class="form-control item-cant"></td><td class="item-pu">—</td>'+
      '<td><input type="number" min="0" step="0.01" value="0" name="item_descuento[]" class="form-control item-desc"></td><td class="text-end item-imp">Bs 0.00</td>'+
      '<td><button type="button" class="btn btn-sm btn-outline-danger item-del" title="Quitar"><i class="fas fa-times"></i></button></td>';
    tbody.appendChild(tr);}
  function recalcular(){let sub=0;
    tbody.querySelectorAll('tr').forEach(tr=>{const s=tr.querySelector('.item-sel'),o=s.selectedOptions[0];
      const [t,id]=(s.value||':').split(':');tr.querySelector('[name="item_tipo[]"]').value=t;tr.querySelector('[name="item_id[]"]').value=id;
      const p=o&&o.dataset.p?parseFloat(o.dataset.p):0,c=parseInt(tr.querySelector('.item-cant').value||0),d=parseFloat(tr.querySelector('.item-desc').value||0);
      const st=o&&o.dataset.s!==''&&o.dataset.s!==undefined?parseInt(o.dataset.s):null; const cant=tr.querySelector('.item-cant');
      cant.classList.toggle('is-invalid',st!==null&&c>st); if(st!==null)cant.max=st; else cant.removeAttribute('max');
      const imp=Math.max(p*c-d,0);tr.querySelector('.item-pu').textContent=s.value?fmt(p):'—';tr.querySelector('.item-imp').textContent=fmt(imp);sub+=imp;});
    const iva=Math.round(sub*IVA*100)/100;document.getElementById('tSub').textContent=fmt(sub);document.getElementById('tIva').textContent=fmt(iva);document.getElementById('tTot').textContent=fmt(sub+iva);
    document.getElementById('pagoInicial').max=(sub+iva).toFixed(2);}
  document.getElementById('btnAgregar').addEventListener('click',()=>{fila();recalcular();});
  tbody.addEventListener('input',recalcular);tbody.addEventListener('change',recalcular);
  tbody.addEventListener('click',e=>{if(e.target.closest('.item-del')){e.target.closest('tr').remove();recalcular();}});
  fila();recalcular();
})();
</script>
JS;
require __DIR__ . '/../../inc/layout_fin.php'; ?>
