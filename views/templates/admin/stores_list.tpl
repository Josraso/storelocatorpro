{**
 * Store Locator Pro - Admin Stores List
 *}

<div class="panel">
    <div class="panel-heading">
        <i class="icon-list"></i>
        {l s='Stores Management' mod='storelocatorpro'}
        <span class="badge">{$total_stores}</span>
    </div>

    <div class="panel-body">
        <div class="row">
            <div class="col-lg-12">
                <a href="{$add_store_link|escape:'html':'UTF-8'}" class="btn btn-primary">
                    <i class="icon-plus"></i>
                    {l s='Add New Store' mod='storelocatorpro'}
                </a>
                <a href="{$frontend_url|escape:'html':'UTF-8'}" 
                   target="_blank" 
                   class="btn btn-default">
                    <i class="icon-eye"></i>
                    {l s='View Frontend' mod='storelocatorpro'}
                </a>
            </div>
        </div>

        {if $stores && count($stores) > 0}
        <div class="table-responsive" style="margin-top: 20px;">
            <table class="table table-striped">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>{l s='Name' mod='storelocatorpro'}</th>
                        <th>{l s='City' mod='storelocatorpro'}</th>
                        <th>{l s='Postcode' mod='storelocatorpro'}</th>
                        <th>{l s='Phone' mod='storelocatorpro'}</th>
                        <th>{l s='Status' mod='storelocatorpro'}</th>
                        <th>{l s='Actions' mod='storelocatorpro'}</th>
                    </tr>
                </thead>
                <tbody>
                    {foreach $stores as $store}
                    <tr>
                        <td>{$store.id_store}</td>
                        <td><strong>{$store.name|escape:'html':'UTF-8'}</strong></td>
                        <td>{$store.city|escape:'html':'UTF-8'}</td>
                        <td>{$store.postcode|escape:'html':'UTF-8'}</td>
                        <td>{$store.phone|escape:'html':'UTF-8'}</td>
                        <td>
                            {if $store.active}
                            <span class="badge badge-success">{l s='Active' mod='storelocatorpro'}</span>
                            {else}
                            <span class="badge badge-danger">{l s='Inactive' mod='storelocatorpro'}</span>
                            {/if}
                        </td>
                        <td>
                            <div class="btn-group">
                                <a href="#" class="btn btn-default btn-xs">
                                    <i class="icon-edit"></i>
                                    {l s='Edit' mod='storelocatorpro'}
                                </a>
                                <a href="#" class="btn btn-default btn-xs">
                                    <i class="icon-trash"></i>
                                    {l s='Delete' mod='storelocatorpro'}
                                </a>
                            </div>
                        </td>
                    </tr>
                    {/foreach}
                </tbody>
            </table>
        </div>
        {else}
        <div class="alert alert-info" style="margin-top: 20px;">
            <i class="icon-info"></i>
            {l s='No stores found. Add your first store!' mod='storelocatorpro'}
        </div>
        {/if}
    </div>
</div>

<div class="panel">
    <div class="panel-heading">
        <i class="icon-info-circle"></i>
        {l s='Quick Help' mod='storelocatorpro'}
    </div>
    <div class="panel-body">
        <ul>
            <li>{l s='Add stores manually or import from CSV' mod='storelocatorpro'}</li>
            <li>{l s='Coordinates are auto-calculated if you provide a valid address' mod='storelocatorpro'}</li>
            <li>{l s='Enable geolocation to allow proximity search' mod='storelocatorpro'}</li>
            <li>{l s='Customers can search by city, postal code, or store name' mod='storelocatorpro'}</li>
        </ul>
    </div>
</div>

        {if $stores && count($stores) > 0}
        <div class="table-responsive" style="margin-top: 20px;">
            <table class="table table-striped">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>{l s='Name' mod='storelocatorpro'}</th>
                        <th>{l s='City' mod='storelocatorpro'}</th>
                        <th>{l s='Postcode' mod='storelocatorpro'}</th>
                        <th>{l s='Phone' mod='storelocatorpro'}</th>
                        <th>{l s='Status' mod='storelocatorpro'}</th>
                        <th>{l s='Actions' mod='storelocatorpro'}</th>
                    </tr>
                </thead>
                <tbody>
                    {foreach $stores as $store}
                    <tr>
                        <td>{$store.id_store}</td>
                        <td><strong>{$store.name|escape:'html':'UTF-8'}</strong></td>
                        <td>{$store.city|escape:'html':'UTF-8'}</td>
                        <td>{$store.postcode|escape:'html':'UTF-8'}</td>
                        <td>{$store.phone|escape:'html':'UTF-8'}</td>
                        <td>
                            {if $store.active}
                            <span class="badge badge-success">{l s='Active' mod='storelocatorpro'}</span>
                            {else}
                            <span class="badge badge-danger">{l s='Inactive' mod='storelocatorpro'}</span>
                            {/if}
                        </td>
                        <td>
                            <div class="btn-group">
                                <a href="#" class="btn btn-default btn-xs">
                                    <i class="icon-edit"></i>
                                    {l s='Edit' mod='storelocatorpro'}
                                </a>
                                <a href="#" class="btn btn-default btn-xs">
                                    <i class="icon-trash"></i>
                                    {l s='Delete' mod='storelocatorpro'}
                                </a>
                            </div>
                        </td>
                    </tr>
                    {/foreach}
                </tbody>
            </table>
        </div>
        {else}
        <div class="alert alert-info" style="margin-top: 20px;">
            <i class="icon-info"></i>
            {l s='No stores found. Add your first store!' mod='storelocatorpro'}
        </div>
        {/if}
    </div>
</div>

<div class="panel">
    <div class="panel-heading">
        <i class="icon-info-circle"></i>
        {l s='Quick Help' mod='storelocatorpro'}
    </div>
    <div class="panel-body">
        <ul>
            <li>{l s='Add stores manually or import from CSV' mod='storelocatorpro'}</li>
            <li>{l s='Coordinates are auto-calculated if you provide a valid address' mod='storelocatorpro'}</li>
            <li>{l s='Enable geolocation to allow proximity search' mod='storelocatorpro'}</li>
            <li>{l s='Customers can search by city, postal code, or store name' mod='storelocatorpro'}</li>
        </ul>
    </div>
</div>