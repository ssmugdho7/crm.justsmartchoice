<?php
defined('BASEPATH') or exit('No direct script access allowed');

// Inclusion is owned by the release coordinator. These hooks never run on admin pages.
hooks()->add_action('app_customers_head', 'scaf_client_quality_head', 100);
hooks()->add_action('customers_after_body_start', 'scaf_client_quality_body');
hooks()->add_action('app_customers_footer', 'scaf_client_quality_footer', 100);

function scaf_client_quality_enabled()
{
    return is_client_logged_in() && in_array(active_clients_theme(), ['smartchoice', 'perfex'], true);
}

function scaf_client_quality_head()
{
    if (scaf_client_quality_enabled()) {
        // scaf_asset uses filemtime(), including when minified core assets are enabled.
        scaf_asset('assets/css/client_quality.css');
    }
}

function scaf_client_quality_body()
{
    if (scaf_client_quality_enabled()) {
        $themeClass = json_encode('scaf-client-theme-' . active_clients_theme());
        echo '<script>document.body.classList.add("scaf-client-quality",' . $themeClass . ');</script>';
    }
}

function scaf_client_quality_footer()
{
    if (scaf_client_quality_enabled()) {
        scaf_asset('assets/js/client_quality.js');
    }
}
