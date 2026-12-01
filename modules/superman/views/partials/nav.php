<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php
$supermanSegment = '';
$supermanCI = &get_instance();
if (isset($supermanCI->uri)) {
    $supermanSegment = strtolower((string) $supermanCI->uri->segment(3));
}
if ($supermanSegment === 'index') {
    $supermanSegment = '';
}
$supermanNavItems = [
    ['key' => '', 'label' => _l('superman_control_center'), 'url' => admin_url('superman'), 'icon' => 'fa fa-bolt'],
    ['key' => 'merge_fields', 'label' => _l('superman_merge_catalog'), 'url' => admin_url('superman/merge_fields'), 'icon' => 'fa fa-tags'],
    ['key' => 'health', 'label' => _l('superman_health_check'), 'url' => admin_url('superman/health'), 'icon' => 'fa fa-heartbeat'],
    ['key' => 'settings', 'label' => _l('superman_settings_title'), 'url' => admin_url('superman/settings'), 'icon' => 'fa fa-sliders'],
];
?>
<nav class="superman-module-nav sm-nav" aria-label="<?php echo html_escape(_l('superman_menu_name')); ?>">
    <?php foreach ($supermanNavItems as $item) { ?>
        <?php $isActive = ($item['key'] === $supermanSegment); ?>
        <a href="<?php echo $item['url']; ?>" class="superman-nav-btn sm-nav-link<?php echo $isActive ? ' active' : ''; ?>"<?php echo $isActive ? ' aria-current="page"' : ''; ?>>
            <i class="<?php echo html_escape($item['icon']); ?>" aria-hidden="true"></i>
            <span><?php echo html_escape($item['label']); ?></span>
        </a>
    <?php } ?>
</nav>
