<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php init_head(); ?>
<?php
if (!function_exists('superman_health_label')) {
    function superman_health_label($value) {
        return ucwords(trim(preg_replace('/\s+/', ' ', str_replace(['_', '-'], ' ', (string) $value))));
    }
}
$smRows = [];
$smPassed = 0;
foreach ($report as $row) {
    $status = (string) ($row['status'] ?? '');
    $ok = in_array($status, ['OK', _l('superman_enabled'), 'PHP 8.5'], true) || is_numeric($status);
    if ($ok) {
        $smPassed++;
    }
    $smRows[] = ['label' => superman_health_label($row['label'] ?? ''), 'status' => $status, 'ok' => $ok];
}
$smTotal = count($smRows);
$smIssues = $smTotal - $smPassed;
?>
<div id="wrapper">
    <div class="content superman-wrap sm-ui">
        <header class="sm-page-head">
            <div class="sm-page-title">
                <span class="sm-page-icon" aria-hidden="true"><i class="fa fa-heartbeat"></i></span>
                <div>
                    <p class="sm-eyebrow"><a href="<?php echo admin_url('superman'); ?>"><?php echo _l('superman_menu_name'); ?></a></p>
                    <h1><?php echo _l('superman_health_check'); ?></h1>
                    <p><?php echo _l('superman_health_help'); ?></p>
                </div>
            </div>
            <div class="sm-page-actions">
                <a href="<?php echo admin_url('superman/health'); ?>" class="btn btn-default"><i class="fa fa-refresh" aria-hidden="true"></i> <?php echo _l('superman_ui_run_again'); ?></a>
            </div>
        </header>

        <?php $this->load->view('superman/partials/nav'); ?>

        <section class="sm-kpis sm-kpis-3" aria-label="<?php echo html_escape(_l('superman_health_check')); ?>">
            <div class="sm-kpi">
                <span class="sm-kpi-label"><?php echo _l('superman_ui_checks_run'); ?></span>
                <strong><?php echo (int) $smTotal; ?></strong>
            </div>
            <div class="sm-kpi">
                <span class="sm-kpi-label"><?php echo _l('superman_ui_checks_passed'); ?></span>
                <strong class="sm-text-success"><?php echo (int) $smPassed; ?></strong>
            </div>
            <div class="sm-kpi<?php echo $smIssues ? ' sm-kpi-alert' : ''; ?>">
                <span class="sm-kpi-label"><?php echo _l('superman_ui_needs_attention'); ?></span>
                <strong class="<?php echo $smIssues ? 'sm-text-danger' : ''; ?>"><?php echo (int) $smIssues; ?></strong>
            </div>
        </section>

        <div class="sm-banner <?php echo $smIssues ? 'sm-banner-danger' : 'sm-banner-success'; ?>" role="status">
            <i class="fa <?php echo $smIssues ? 'fa-exclamation-triangle' : 'fa-check-circle'; ?>" aria-hidden="true"></i>
            <span><?php echo $smIssues ? _l('superman_ui_health_issues') : _l('superman_ui_health_all_good'); ?></span>
        </div>

        <div class="panel_s superman-panel sm-card">
            <?php if (empty($smRows)) { ?>
                <div class="sm-empty"><i class="fa fa-heartbeat" aria-hidden="true"></i><strong><?php echo _l('superman_ui_no_checks'); ?></strong></div>
            <?php } else { ?>
            <ul class="sm-check-list">
                <?php foreach ($smRows as $smRow) { ?>
                    <li class="<?php echo $smRow['ok'] ? 'is-ok' : 'is-bad'; ?>">
                        <span class="sm-check-icon" aria-hidden="true"><i class="fa <?php echo $smRow['ok'] ? 'fa-check' : 'fa-times'; ?>"></i></span>
                        <span class="sm-check-label"><?php echo html_escape($smRow['label']); ?></span>
                        <span class="sm-pill <?php echo $smRow['ok'] ? 'sm-pill-success' : 'sm-pill-danger'; ?>"><?php echo html_escape($smRow['status']); ?></span>
                    </li>
                <?php } ?>
            </ul>
            <?php } ?>
        </div>
    </div>
</div>
<?php init_tail(); ?>
