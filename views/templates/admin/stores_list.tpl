{**
 * Store Locator Pro: listado de tiendas en la configuración
 *}
<div class="panel" id="slp-list">
  <div class="panel-heading"><i class="icon-map-marker"></i> Tiendas <span class="badge">{$slp_total|intval}</span></div>
  <div class="row">
    <div class="col-lg-7">
      <a href="{$slp_add_url|escape:'html':'UTF-8'}" class="btn btn-primary"><i class="icon-plus"></i> Añadir tienda</a>
      <a href="{$slp_front_url|escape:'html':'UTF-8'}" target="_blank" rel="noopener" class="btn btn-default"><i class="icon-eye"></i> Ver en la web</a>
      <a href="{$slp_export_url|escape:'html':'UTF-8'}" class="btn btn-default"><i class="icon-download"></i> Exportar CSV</a>
    </div>
    <form class="col-lg-5" method="post" action="{$slp_url|escape:'html':'UTF-8'}">
      <div class="input-group">
        <input type="text" name="slp_q" value="{$slp_q|escape:'html':'UTF-8'}" placeholder="Nombre, dirección, ciudad o código postal">
        <span class="input-group-btn">
          <button type="submit" class="btn btn-default"><i class="icon-search"></i> Buscar</button>
          {if $slp_q}<a href="{$slp_url|escape:'html':'UTF-8'}" class="btn btn-default">Quitar</a>{/if}
        </span>
      </div>
    </form>
  </div>

  {if $slp_missing}
    <div class="alert alert-warning" style="margin-top:15px">
      <p>Hay {$slp_missing|intval} {if $slp_missing == 1}tienda sin ubicar: no sale{else}tiendas sin ubicar: no salen{/if} en el mapa ni en «cerca de mí».</p>
      <p style="margin-top:10px"><button type="button" class="btn btn-default" id="slp-geocode-all" data-url="{$slp_geocode_url|escape:'html':'UTF-8'}" data-total="{$slp_missing|intval}"><i class="icon-map-marker"></i> Buscar sus coordenadas</button></p>
      <div id="slp-geocode-log" role="status"></div>
    </div>
  {/if}

  {if $slp_stores}
    <div class="table-responsive" style="margin-top:15px">
      <table class="table">
        <thead><tr><th>ID</th><th>Imagen</th><th>Nombre</th><th>Dirección</th><th>Ciudad</th><th>Teléfono</th><th>Mapa</th><th>Horario</th><th>Visible</th><th></th></tr></thead>
        <tbody>
          {foreach from=$slp_stores item=store}
            <tr>
              <td>{$store.id|intval}</td>
              <td>{if $store.image}<img src="{$store.image|escape:'html':'UTF-8'}" alt="" style="max-height:40px">{/if}</td>
              <td><a href="{$store.edit_url|escape:'html':'UTF-8'}"><strong>{$store.name|escape:'html':'UTF-8'}</strong></a></td>
              <td>{$store.address|escape:'html':'UTF-8'}</td>
              <td>{$store.city|escape:'html':'UTF-8'}{if $store.state} ({$store.state|escape:'html':'UTF-8'}){/if}</td>
              <td>{$store.phone|escape:'html':'UTF-8'}</td>
              <td>{if $store.located}<span class="label label-success">Sí</span>{else}<span class="label label-warning">Sin ubicar</span>{/if}</td>
              <td>{if $store.schedule}<span class="label label-success">Sí</span>{else}<span class="label label-default">No</span>{/if}</td>
              <td>
                <form method="post" action="{$slp_list_url|escape:'html':'UTF-8'}">
                  <button type="submit" name="slp_toggle" value="{$store.id|intval}" class="list-action-enable {if $store.active}action-enabled{else}action-disabled{/if}" style="border:0" title="{if $store.active}Ocultar{else}Mostrar{/if}"><i class="{if $store.active}icon-check{else}icon-remove{/if}"></i></button>
                </form>
              </td>
              <td class="text-right" style="white-space:nowrap">
                <form method="post" action="{$slp_list_url|escape:'html':'UTF-8'}" class="slp-delete" data-name="{$store.name|escape:'html':'UTF-8'}">
                  <a href="{$store.edit_url|escape:'html':'UTF-8'}" class="btn btn-default"><i class="icon-pencil"></i> Editar</a>
                  <button type="submit" name="slp_delete" value="{$store.id|intval}" class="btn btn-default"><i class="icon-trash"></i> Borrar</button>
                </form>
              </td>
            </tr>
          {/foreach}
        </tbody>
      </table>
    </div>
    {if $slp_pages}
      <ul class="pagination">
        {foreach from=$slp_pages key=number item=link}
          <li{if $number == $slp_page} class="active"{/if}><a href="{$link|escape:'html':'UTF-8'}">{$number|intval}</a></li>
        {/foreach}
      </ul>
    {/if}
  {elseif $slp_q}
    <div class="alert alert-info" style="margin-top:15px">Ninguna tienda coincide con «{$slp_q|escape:'html':'UTF-8'}».</div>
  {else}
    <div class="alert alert-info" style="margin-top:15px">Todavía no hay tiendas. Añade la primera o impórtalas desde un CSV.</div>
  {/if}
</div>

<form method="post" enctype="multipart/form-data" action="{$slp_url|escape:'html':'UTF-8'}" class="panel">
  <div class="panel-heading"><i class="icon-upload"></i> Importar tiendas desde CSV</div>
  <p>Lo más fácil: exporta el CSV, cámbialo en Excel y vuelve a subirlo. Las tiendas con <code>id_store</code> se actualizan y las que lo lleven vacío se crean. No se borra ninguna.</p>
  <ul>
    <li>Columnas: <code>{$slp_columns|escape:'html':'UTF-8'}</code>. Solo son obligatorias <code>name</code>, <code>address</code> y <code>city</code>; las que no estén en el archivo no se tocan.</li>
    <li>Servicios (<code>services</code>), separados por comas: {foreach from=$slp_services key=code item=name name=srv}<code>{$code|escape:'html':'UTF-8'}</code> ({$name|escape:'html':'UTF-8'}){if !$smarty.foreach.srv.last}, {/if}{/foreach}.</li>
    <li>Horario (<code>schedule</code>), con 1 para el lunes y 7 para el domingo: <code>1=09:00-14:00,17:00-20:30|6=10:00-14:00</code></li>
    <li>País (<code>country</code>): código de dos letras, como <code>ES</code>. Los textos se guardan en {$slp_lang_name|escape:'html':'UTF-8'}; en las tiendas nuevas, en todos los idiomas.</li>
  </ul>
  <input type="file" name="slp_csv" accept=".csv,text/csv">
  <div class="panel-footer"><button type="submit" name="submitSlpImport" value="1" class="btn btn-default pull-right"><i class="process-icon-upload"></i> Importar</button></div>
</form>
