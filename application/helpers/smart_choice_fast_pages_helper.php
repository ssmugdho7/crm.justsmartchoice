<?php

defined('BASEPATH') or exit('No direct script access allowed');

/*
 * Pages react at once: the click shows the shape of the next page (sc-fast-pages.js), and the browser
 * loads the likely next page while the pointer rests on its link (speculation rules).
 */
hooks()->add_action('app_admin_head', 'smartchoice_enqueue_fast_pages');
hooks()->add_action('app_customers_head', 'smartchoice_enqueue_fast_pages');

/**
 * The browser loads this page ahead: nobody has opened it yet, and maybe nobody will.
 */
function smartchoice_is_loading_ahead()
{
    return stripos($_SERVER['HTTP_SEC_PURPOSE'] ?? '', 'prefetch') !== false;
}

/**
 * Pages that only show something. A page that changes something when it is opened (a ticket is marked as
 * read, an article counts its views, a file is made) must never be in here.
 */
function smartchoice_pages_ahead()
{
    $admin   = parse_url(admin_url(), PHP_URL_PATH);
    $clients = parse_url(site_url('clients'), PHP_URL_PATH);

    if (is_staff_logged_in()) {
        return [
            $admin,
            $admin . '(clients|projects|tasks|leads|tickets|invoices|estimates|proposals|payments|credit_notes|invoice_items|contracts|expenses|subscriptions|staff)',
            $admin . 'clients/client/:id(\\d+)',
            $admin . 'projects/view/:id(\\d+)',
        ];
    }

    return is_client_logged_in() ? [
        $clients,
        $clients . '/(projects|invoices|estimates|proposals|contracts|subscriptions|tickets|files|calendar|profile)',
        $clients . '/project/:id(\\d+)',
    ] : [];
}

function smartchoice_enqueue_fast_pages()
{
    echo '<link rel="stylesheet" href="' . html_escape(smartchoice_theme_asset_url('assets/css/sc-fast-pages.css')) . '">' . PHP_EOL;
    echo '<script defer src="' . html_escape(smartchoice_theme_asset_url('assets/js/sc-fast-pages.js')) . '"></script>' . PHP_EOL;

    if ($pages = smartchoice_pages_ahead()) {
        echo '<script type="speculationrules">' . json_encode(['prefetch' => [[
            'source'    => 'document',
            'where'     => ['and' => [['href_matches' => $pages], ['not' => ['selector_matches' => '[target=_blank],[download],._delete,[onclick]']]]],
            'eagerness' => 'moderate',
        ]]], JSON_HEX_TAG | JSON_UNESCAPED_SLASHES) . '</script>' . PHP_EOL;
    }
}

/**
 * The page a form or a delete button goes back to. A page that was loaded ahead is noted apart: resting the
 * pointer on a link is no visit.
 */
function smartchoice_remember_page($url)
{
    $session = get_instance()->session;

    if (! smartchoice_is_loading_ahead()) {
        $session->set_userdata('_prev_url', $url);

        return;
    }

    $ahead = array_diff((array) $session->userdata('_urls_ahead'), [$url, '']);
    $session->set_userdata('_urls_ahead', array_slice(array_merge($ahead, [$url]), -10));
}

/**
 * The page somebody is on, when it was loaded ahead: then only the browser knows that it was opened.
 */
function smartchoice_opened_ahead()
{
    $from = $_SERVER['HTTP_REFERER'] ?? '';

    return $from !== '' && in_array($from, (array) get_instance()->session->userdata('_urls_ahead'), true) ? $from : null;
}
