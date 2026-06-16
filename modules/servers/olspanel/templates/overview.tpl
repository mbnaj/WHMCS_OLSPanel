<div class="row">

    <div class="col-md-6">

        <div class="panel panel-default card mb-3">
            <div class="panel-heading card-header">
                <h3 class="panel-title card-title m-0">Package/Domain</h3>
            </div>
            <div class="panel-body card-body">


                <h5 class="card-title mb-3">
                    <i class="fa fa-archive text-success mr-2"></i>
                    {$groupname} - {$product}
                </h5>
                <i class="fa fa-globe text-primary"></i> {$domain}
                <br />
                <!-- Server IP -->

                <i class="fa fa-sitemap text-secondary mr-2"></i>
                <strong>Server IP:</strong> {$serverdata.ipaddress}


                {if $serverdata.nameserver1 || $serverdata.nameserver2 || $serverdata.nameserver3 || $serverdata.nameserver4 || $serverdata.nameserver5}
                    <p class="mb-2">
                        <i class="fa fa-server"></i> <strong>{$LANG.domainnameservers}:</strong>

                        <br />

                        {if $serverdata.nameserver1}{$serverdata.nameserver1} ({$serverdata.nameserver1ip})<br />{/if}
                        {if $serverdata.nameserver2}{$serverdata.nameserver2} ({$serverdata.nameserver2ip})<br />{/if}
                        {if $serverdata.nameserver3}{$serverdata.nameserver3} ({$serverdata.nameserver3ip})<br />{/if}
                        {if $serverdata.nameserver4}{$serverdata.nameserver4} ({$serverdata.nameserver4ip})<br />{/if}
                        {if $serverdata.nameserver5}{$serverdata.nameserver5} ({$serverdata.nameserver5ip})<br />{/if}

                    </p>
                {/if}



            </div>
        </div>

    </div>

    <div class="col-md-6">


        <div class="panel card panel-default mb-3">
            <div class="panel-heading card-header">
                <h3 class="panel-title card-title m-0">Usage Statistics</h3>
            </div>
            <div class="panel-body card-body text-center">

                <!-- Package Name -->


                <!-- Disk Usage -->
                <p class="mb-1">
                    {* Use the _display variables for human-readable text like "16.0 KB" *}
                    <strong> {$LANG.clientareadiskusage}:</strong> {$diskusage_display} / {$disklimit_display}
                </p>
                <!-- This parent div is required for the bar to show -->
                <div class="progress mb-3">
                    <div class="progress-bar" role="progressbar" style="width: {$diskpercent}%;" aria-valuenow="{$diskpercent}" aria-valuemin="0" aria-valuemax="100">
                        {$diskpercent}%
                    </div>
                </div>

                <!-- Bandwidth Usage -->
                <p class="mb-1">
                    {* Use the _display variables for human-readable text like "0 Bytes" *}
                    <strong>{$LANG.clientareabwusage}:</strong> {$bwusage_display} / {$bwlimit_display}
                </p>
                <!-- This parent div is required for the bar to show -->
                <div class="progress">
                    <div class="progress-bar" role="progressbar" style="width: {$bwpercent}%;" aria-valuenow="{$bwpercent}" aria-valuemin="0" aria-valuemax="100">
                        {$bwpercent}%
                    </div>
                </div>

                {if $domain}
                    <br />
                    <a href="http://{$domain}" target="_blank" class="btn btn-primary btn-sm" style="margin-right:10px">
                        <i class="fa fa-external-link mr-1"></i> {$LANG.visitwebsite}
                    </a>

                {/if}


            </div>
        </div>
    </div>

</div>
</div>


<div class="panel card panel-default mb-3">
    <div class="panel-heading card-header">
        <h3 class="panel-title card-title m-0">Quick Shortcuts</h3>
    </div>
    <div class="panel-body card-body text-center">

        <div class="row panel-feature-row">

            <div class="col-sm-9 col-md-3 col-lg-3">
                <a href="clientarea.php?action=productdetails&amp;id={$serviceid}&amp;modop=custom&amp;a=SingleSignOn" target="_blank" class="olspanel-btn">
                    <img src="modules/servers/olspanel/templates/icon/user.svg" alt="Login">
                    <span>Login OLSPanel</span>
                </a>
            </div>

            <div class="col-sm-9 col-md-3 col-lg-3">
                <a href="clientarea.php?action=productdetails&amp;id={$serviceid}&amp;modop=custom&amp;a=SingleSignOn&amp;app=file_manager" target="_blank" class="olspanel-btn">
                    <img src="modules/servers/olspanel/templates/icon/folder.svg" alt="File Manager">
                    <span>File Manager</span>
                </a>
            </div>

            <div class="col-sm-9 col-md-3 col-lg-3">
                <a href="clientarea.php?action=productdetails&amp;id={$serviceid}&amp;modop=custom&amp;a=SingleSignOn&amp;app=database_list" target="_blank" class="olspanel-btn">
                    <img src="modules/servers/olspanel/templates/icon/database.svg" alt="Database">
                    <span>Database</span>
                </a>
            </div>

            <div class="col-sm-9 col-md-3 col-lg-3">
                <a href="clientarea.php?action=productdetails&amp;id={$serviceid}&amp;modop=custom&amp;a=SingleSignOn&amp;app=domain" target="_blank" class="olspanel-btn">
                    <img src="modules/servers/olspanel/templates/icon/domain.svg" alt="Add Domain">
                    <span>Add Domain</span>
                </a>
            </div>

            <div class="col-sm-9 col-md-3 col-lg-3">
                <a href="clientarea.php?action=productdetails&amp;id={$serviceid}&amp;modop=custom&amp;a=SingleSignOn&amp;app=email_accounts" target="_blank" class="olspanel-btn">
                    <img src="modules/servers/olspanel/templates/icon/mail.svg" alt="Email">
                    <span>Email</span>
                </a>
            </div>


        </div>

    </div>
</div>

<!-- Action Buttons (Horizontal Layout, OLSPanel Style) -->




<div class="panel card panel-default mb-3">
    <div class="panel-heading card-header">
        <h3 class="panel-title card-title m-0">Billing Overview</h3>
    </div>
    <div class="panel-body card-body">

        <div class="row">
            <div class="col-md-5">
                <div class="row" id="recurringAmount">
                    <div class="col-xs-6 col-6 text-right">
                        {$LANG.recurringamount}
                    </div>
                    <div class="col-xs-6 col-6">
                        {$recurringamount}
                    </div>
                </div>
                <div class="row" id="billingCycle">
                    <div class="col-xs-6 col-6 text-right">
                        {$LANG.orderbillingcycle}
                    </div>
                    <div class="col-xs-6 col-6">
                        {$billingcycle}
                    </div>
                </div>
                <div class="row" id="paymentMethod">
                    <div class="col-xs-6 col-6 text-right">
                        {$LANG.orderpaymentmethod}
                    </div>
                    <div class="col-xs-6 col-6">
                        {$paymentmethod}
                    </div>
                </div>
            </div>
            <div class="col-md-7">
                <div class="row" id="registrationDate">
                    <div class="col-xs-6 col-6 col-xl-5 text-right">
                        {$LANG.clientareahostingregdate}
                    </div>
                    <div class="col-xs-6 col-6 col-xl-7">
                        {$regdate}
                    </div>
                </div>
                <div class="row" id="nextDueDate">
                    <div class="col-xs-6 col-6 col-xl-5 text-right">
                        {$LANG.clientareahostingnextduedate}
                    </div>
                    <div class="col-xs-6 col-6 col-xl-7">
                        {$nextduedate}
                    </div>
                </div>
            </div>
        </div>


        <br />


        {if $packagesupgrade}
            <div class="col-sm-4">
                <a href="upgrade.php?type=package&amp;id={$id}" class="btn btn-success btn-block">
                    {$LANG.upgrade}
                </a>
            </div>
        {/if}

        <div class="col-sm-4">
            <a href="clientarea.php?action=cancel&amp;id={$id}" class="btn btn-danger btn-block{if $pendingcancellation}disabled{/if}">
                {if $pendingcancellation}
                    {$LANG.cancellationrequested}
                {else}
                    {$LANG.cancel}
                {/if}
            </a>
        </div>


    </div>
</div>








<style>
    .olspanel-btn {
        display: flex;
        align-items: center;
        padding: 20px 18px;
        /* Medium size padding */
        border: 1px solid #ddd;
        border-radius: 6px;
        text-decoration: none;
        background: #fff;
        color: #333;
        transition: all 0.2s ease;
        margin-bottom: 12px;
        /* Add space below each button */
        font-size: 14px;
        /* Slightly larger text for medium button */
    }

    .olspanel-btn img {
        height: 24px;
        /* Medium icon size */
        margin-right: 5px;
    }

    .olspanel-btn:hover {
        background: #f7f7f7;
        box-shadow: 0px 3px 8px rgba(0, 0, 0, 0.1);
        border-color: #ccc;
        color: #000;
        text-decoration: none;
    }
</style>