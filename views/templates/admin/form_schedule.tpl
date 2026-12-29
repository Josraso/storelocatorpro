<table class="table slp-schedule">
  <thead><tr><th>Día</th><th>Mañana, o todo el día</th><th>Tarde</th></tr></thead>
  <tbody>
    {foreach from=$slp_schedule key=day item=info}
      <tr>
        <td>{$info.name|escape:'html':'UTF-8'}</td>
        {foreach from=$info.ranges key=i item=range}
          <td>
            <input type="time" name="slp_schedule[{$day|intval}][{$i|intval}][o]" value="{$range.o|escape:'html':'UTF-8'}" aria-label="{$info.name|escape:'html':'UTF-8'}, abre"> a
            <input type="time" name="slp_schedule[{$day|intval}][{$i|intval}][c]" value="{$range.c|escape:'html':'UTF-8'}" aria-label="{$info.name|escape:'html':'UTF-8'}, cierra">
          </td>
        {/foreach}
      </tr>
    {/foreach}
  </tbody>
</table>
<button type="button" class="btn btn-default btn-sm" id="slp-copy-days"><i class="icon-copy"></i> Copiar el lunes de martes a viernes</button>
<p class="help-block">Un día sin horas sale como cerrado. Si no pones ninguna, no se enseña horario. Para 24 horas, pon la misma hora de apertura y de cierre.</p>
