<?php defined('BASEPATH') or exit('No direct script access allowed');
$scCurrentUrl = parse_url(current_full_url()) ?: [];
$scCurrentPath = rtrim($scCurrentUrl['path'] ?? '', '/');
$scHomePaths = [rtrim((string) parse_url(site_url(), PHP_URL_PATH), '/'), rtrim((string) parse_url(site_url('clients'), PHP_URL_PATH), '/')];
// Keep list navigation active on its detail and creation routes.
foreach (['project' => 'projects', 'ticket' => 'tickets', 'open_ticket' => 'tickets'] as $detail => $list) {
    $prefix = rtrim((string) parse_url(site_url('clients/' . $detail), PHP_URL_PATH), '/');
    if ($scCurrentPath === $prefix || strpos($scCurrentPath, $prefix . '/') === 0) {
        $scCurrentPath = rtrim((string) parse_url(site_url('clients/' . $list), PHP_URL_PATH), '/');
        break;
    }
}
$scNavIsActive = static function ($href) use ($scCurrentUrl, $scCurrentPath, $scHomePaths) {
    $target = parse_url($href);
    if ($target === false || (isset($target['host']) && strcasecmp($target['host'], $scCurrentUrl['host'] ?? '') !== 0)) {
        return false;
    }
    $path = rtrim($target['path'] ?? '', '/');
    if (in_array($path, $scHomePaths, true)) {
        return in_array($scCurrentPath, $scHomePaths, true);
    }

    return $path !== '' && ($scCurrentPath === $path || strpos($scCurrentPath, $path . '/') === 0);
};
?>
<style id="smart-choice-client-navigation-fix">
/* Apply the customer shortcut list before the header paints, including module links.
   Other destinations remain available to the customer sidebar script. */
.navbar.header.sc-customer-shortcuts #theme-navbar-collapse>.navbar-nav>li:not(.customers-nav-item-online-shopping):not(.customers-nav-item-projects):not(.customers-nav-item-estimates):not(.customers-nav-item-support):not(.customers-nav-item-google-meet):not(.customers-nav-item-profile){display:none!important}
.navbar.header.sc-customer-shortcuts #theme-navbar-collapse>.navbar-nav{justify-content:flex-end!important;gap:8px!important;flex-wrap:nowrap!important}
.navbar.header .navbar-header{min-height:64px;display:flex;align-items:center;}
.navbar.header .navbar-brand.logo{height:64px!important;min-width:240px;padding:3px 10px!important;display:flex!important;align-items:center!important;}
.navbar.header .navbar-brand.logo img,.navbar.header .navbar-brand img{display:block!important;height:58px!important;max-height:58px!important;width:auto!important;max-width:250px!important;object-fit:contain!important;margin:0!important;}
@media(max-width:767px){.navbar.header .navbar-brand.logo{min-width:190px;height:58px!important}.navbar.header .navbar-brand.logo img,.navbar.header .navbar-brand img{height:52px!important;max-height:52px!important;max-width:205px!important}}
</style>
<nav class="navbar navbar-default header<?= is_client_logged_in() ? ' sc-customer-shortcuts' : ''; ?>">
    <div class="container">
        <!-- Brand and toggle get grouped for better mobile display -->
        <div class="navbar-header">
            <script>if(window.self!==window.top||window.flutter_inappwebview){document.documentElement.classList.add('sc-app-shell');}</script>
            <?php if (is_client_logged_in()) { ?>
            <a class="sc-mobile-back" href="<?= site_url('clients'); ?>" aria-label="<?= e(_l('go_back')); ?>" title="<?= e(_l('go_back')); ?>"><i class="fa-solid fa-arrow-left" aria-hidden="true"></i></a>
            <?php } ?>
            <button type="button" class="navbar-toggle collapsed" data-toggle="collapse"
                data-target="#theme-navbar-collapse" aria-expanded="false" aria-controls="theme-navbar-collapse"
                aria-label="<?= e(_l('sc_customer_toggle_navigation')); ?>">
                <span class="sr-only"><?= e(_l('sc_customer_toggle_navigation')); ?></span>
                <span class="icon-bar"></span>
                <span class="icon-bar"></span>
                <span class="icon-bar"></span>
            </button>
            <?php get_dark_company_logo('', 'navbar-brand logo'); ?>
        </div>
        <!-- Collect the nav links, forms, and other content for toggling -->
        <div class="collapse navbar-collapse" id="theme-navbar-collapse">
            <ul class="nav navbar-nav navbar-right">
                <?php hooks()->do_action('customers_navigation_start'); ?>
                <?php foreach ($menu as $item_id => $item) { $scItemActive = $scNavIsActive($item['href']); ?>
                <li class="customers-nav-item-<?= e($item_id); ?><?= $scItemActive ? ' active' : ''; ?>"
                    <?= _attributes_to_string($item['li_attributes'] ?? []); ?>>
                    <a href="<?= e($item['href']); ?>"
                        <?= _attributes_to_string(array_merge($item['href_attributes'] ?? [], $scItemActive ? ['aria-current' => 'page'] : [])); ?>>
                        <?php
                     $portalIconMap = [
                         'home' => 'fa-solid fa-house', 'projects' => 'fa-solid fa-diagram-project',
                         'invoices' => 'fa-solid fa-file-invoice-dollar', 'contracts' => 'fa-solid fa-file-signature',
                         'estimates' => 'fa-solid fa-calculator', 'proposals' => 'fa-regular fa-file-lines',
                         'knowledge-base' => 'fa-solid fa-book-open', 'tickets' => 'fa-solid fa-headset',
                         'support' => 'fa-solid fa-headset', 'appointments' => 'fa-solid fa-calendar-check',
                         'online-shopping' => 'fa-solid fa-cart-shopping', 'customer-books' => 'fa-solid fa-book'
                     ];
                     $navIcon = !empty($item['icon']) ? $item['icon'] : ($portalIconMap[$item_id] ?? 'fa-regular fa-circle');
                     echo '<i class="' . e($navIcon) . '"></i> ';
                    echo e($item['name']);
                    ?>
                    </a>
                </li>
                <?php } ?>
                <?php hooks()->do_action('customers_navigation_end'); ?>
                <?php if (is_client_logged_in()) { ?>
                <li class="dropdown customers-nav-item-profile">
                    <a href="#" class="dropdown-toggle" data-toggle="dropdown" role="button" aria-haspopup="true"
                        aria-expanded="false" aria-label="<?= e(_l('sc_customer_account_menu')); ?>">
                        <img src="<?= e(contact_profile_image_url($contact->id, 'thumb')); ?>
" data-toggle="tooltip" data-title="<?= e($contact->firstname . ' ' . $contact->lastname); ?>"
                            data-placement="bottom" class="client-profile-image-small" alt="">
                    </a>
                    <ul class="dropdown-menu animated fadeIn">
                        <li class="customers-nav-item-edit-profile">
                            <a
                                href="<?= site_url('clients/profile'); ?>">
                                <?= _l('clients_nav_profile'); ?>
                            </a>
                        </li>
                        <?php if ($contact->is_primary == 1) { ?>
                        <?php if (can_loggged_in_user_manage_contacts()) { ?>
                        <li class="customers-nav-item-edit-profile">
                            <a
                                href="<?= site_url('contacts'); ?>">
                                <?= _l('clients_nav_contacts'); ?>
                            </a>
                        </li>
                        <?php } ?>
                        <li class="customers-nav-item-company-info">
                            <a
                                href="<?= site_url('clients/company'); ?>">
                                <?= _l('client_company_info'); ?>
                            </a>
                        </li>
                        <?php } ?>
                        <?php if (can_logged_in_contact_update_credit_card()) { ?>
                        <li class="customers-nav-item-stripe-card">
                            <a
                                href="<?= site_url('clients/credit_card'); ?>">
                                <?= _l('credit_card'); ?>
                            </a>
                        </li>
                        <?php } ?>
                        <?php if (is_gdpr() && get_option('show_gdpr_in_customers_menu') == '1') { ?>
                        <li class="customers-nav-item-announcements">
                            <a
                                href="<?= site_url('clients/gdpr'); ?>">
                                <?= _l('gdpr_short'); ?>
                            </a>
                        </li>
                        <?php } ?>
                        <li class="customers-nav-item-announcements">
                            <a
                                href="<?= site_url('clients/announcements'); ?>">
                                <?= _l('announcements'); ?>
                                <?php if ($total_undismissed_announcements != 0) { ?>
                                <span
                                    class="badge"><?= e($total_undismissed_announcements); ?></span>
                                <?php } ?>
                            </a>
                        </li>
                        <?php if (! is_language_disabled()) {
                            ?>
                        <li class="dropdown-submenu pull-left customers-nav-item-languages">
                            <a href="#" class="sc-language-toggle" role="button" aria-haspopup="true" aria-expanded="false">
                                <?= _l('language'); ?>
                            </a>
                            <ul class="dropdown-menu dropdown-menu-left sc-language-options" aria-label="<?= e(_l('language')); ?>">
                                <?php foreach ($this->app->get_available_languages() as $user_lang) { ?>
                                <li <?php if (get_contact_language() == $user_lang) {
                                    echo 'class="active"';
                                } ?>>
                                    <a
                                        href="<?= site_url('clients/change_language/' . $user_lang); ?>">
                                        <?= e(ucfirst($user_lang)); ?>
                                    </a>
                                </li>
                                <?php } ?>
                            </ul>
                        </li>
                        <?php
                        } ?>
                        <?= hooks()->do_action('customers_navigation_before_logout'); ?>
                        <li class="customers-nav-item-logout">
                            <a
                                href="<?= site_url('authentication/logout'); ?>">
                                <?= _l('clients_nav_logout'); ?>
                            </a>
                        </li>
                    </ul>
                </li>
                <?php } ?>
                <?php hooks()->do_action('customers_navigation_after_profile'); ?>
            </ul>
        </div>
        <!-- /.navbar-collapse -->
    </div>
    <!-- /.container-fluid -->
</nav>
