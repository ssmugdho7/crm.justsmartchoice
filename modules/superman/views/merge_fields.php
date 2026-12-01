<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php init_head(); ?>
<?php
if (!function_exists('superman_front_label')) {
    function superman_front_label($value) {
        return ucwords(trim(preg_replace('/\s+/', ' ', str_replace(['_', '-'], ' ', (string) $value))));
    }
}
$smModules = [];
$smSources = [];
foreach ($merge_catalog as $row) {
    $smModules[superman_front_label($row['module'] ?? '')] = true;
    $smSources[superman_front_label($row['source'] ?? '')] = true;
}
unset($smModules[''], $smSources['']);
ksort($smModules);
ksort($smSources);
$smTotal = count($merge_catalog);
?>
<div id="wrapper">
    <div class="content superman-wrap sm-ui">
        <header class="sm-page-head">
            <div class="sm-page-title">
                <span class="sm-page-icon" aria-hidden="true"><i class="fa fa-tags"></i></span>
                <div>
                    <p class="sm-eyebrow"><a href="<?php echo admin_url('superman'); ?>"><?php echo _l('superman_menu_name'); ?></a></p>
                    <h1><?php echo _l('superman_merge_catalog'); ?></h1>
                    <p><?php echo _l('superman_merge_catalog_help'); ?></p>
                </div>
            </div>
            <div class="sm-page-actions">
                <a href="<?php echo admin_url('superman/merge_fields'); ?>" class="btn btn-default"><i class="fa fa-refresh" aria-hidden="true"></i> <?php echo _l('superman_refresh_merge_fields'); ?></a>
                <a href="<?php echo admin_url('superman/merge_fields?find=1'); ?>" class="btn btn-primary"><i class="fa fa-search-plus" aria-hidden="true"></i> <?php echo _l('superman_find_more_fields'); ?></a>
            </div>
        </header>

        <?php $this->load->view('superman/partials/nav'); ?>

        <?php if (!empty($find_mode)) { ?><div class="sm-banner sm-banner-info" role="status"><i class="fa fa-info-circle" aria-hidden="true"></i><span><?php echo _l('superman_find_more_fields_help'); ?></span></div><?php } ?>

        <div class="panel_s superman-panel sm-card">
            <div class="sm-toolbar sm-toolbar-top">
                <label class="sm-search">
                    <i class="fa fa-search" aria-hidden="true"></i>
                    <input type="search" class="form-control superman-table-search" placeholder="<?php echo html_escape(_l('superman_ui_search_merge')); ?>" aria-label="<?php echo html_escape(_l('superman_ui_search_merge')); ?>">
                </label>
                <?php if (count($smModules) > 1) { ?>
                <select class="form-control sm-filter" data-sm-filter="module" aria-label="<?php echo html_escape(_l('module')); ?>">
                    <option value=""><?php echo _l('superman_ui_all_modules'); ?></option>
                    <?php foreach (array_keys($smModules) as $smModule) { ?><option value="<?php echo html_escape(strtolower($smModule)); ?>"><?php echo html_escape($smModule); ?></option><?php } ?>
                </select>
                <?php } ?>
                <?php if (count($smSources) > 1) { ?>
                <select class="form-control sm-filter" data-sm-filter="source" aria-label="<?php echo html_escape(_l('source')); ?>">
                    <option value=""><?php echo _l('superman_ui_all_sources'); ?></option>
                    <?php foreach (array_keys($smSources) as $smSource) { ?><option value="<?php echo html_escape(strtolower($smSource)); ?>"><?php echo html_escape($smSource); ?></option><?php } ?>
                </select>
                <?php } ?>
                <span class="sm-count" data-sm-count aria-live="polite"><?php echo (int) $smTotal; ?> <?php echo _l('superman_ui_shown'); ?></span>
            </div>
            <div class="superman-table-wrap sm-scroll-y">
                <?php if (empty($merge_catalog)) { ?>
                    <div class="sm-empty"><i class="fa fa-tags" aria-hidden="true"></i><strong><?php echo _l('superman_no_fields_found'); ?></strong><span><?php echo _l('superman_find_more_fields_help'); ?></span></div>
                <?php } else { ?>
                <table class="table superman-table superman-searchable-table sm-table sm-table-merge">
                    <thead>
                        <tr>
                            <th><?php echo _l('module'); ?></th>
                            <th><?php echo _l('field'); ?></th>
                            <th><?php echo _l('superman_merge_tag'); ?></th>
                            <th><?php echo _l('source'); ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($merge_catalog as $row) { ?>
                            <?php $smModule = superman_front_label($row['module'] ?? ''); $smSource = superman_front_label($row['source'] ?? ''); ?>
                            <tr data-sm-module="<?php echo html_escape(strtolower($smModule)); ?>" data-sm-source="<?php echo html_escape(strtolower($smSource)); ?>">
                                <td data-label="<?php echo html_escape(_l('module')); ?>"><?php echo html_escape($smModule); ?></td>
                                <td data-label="<?php echo html_escape(_l('field')); ?>"><span class="sm-cell-main"><?php echo html_escape(superman_front_label($row['field'] ?? '')); ?></span></td>
                                <td data-label="<?php echo html_escape(_l('superman_merge_tag')); ?>"><span class="sm-code-row"><code class="sm-code"><?php echo html_escape($row['merge_tag'] ?? ''); ?></code><button type="button" class="btn btn-default btn-xs superman-copy sm-icon-btn" data-copy="<?php echo html_escape($row['merge_tag'] ?? ''); ?>" title="<?php echo html_escape(_l('copy')); ?>" aria-label="<?php echo html_escape(_l('copy') . ' ' . ($row['merge_tag'] ?? '')); ?>"><i class="fa fa-copy" aria-hidden="true"></i></button></span></td>
                                <td data-label="<?php echo html_escape(_l('source')); ?>"><span class="sm-pill"><?php echo html_escape($smSource); ?></span></td>
                            </tr>
                        <?php } ?>
                    </tbody>
                </table>
                <div class="sm-empty" data-sm-empty hidden><i class="fa fa-search" aria-hidden="true"></i><strong><?php echo _l('superman_ui_no_results'); ?></strong><span><?php echo _l('superman_ui_no_results_help'); ?></span></div>
                <?php } ?>
            </div>
        </div>
    </div>
</div>
<script>window.SUPERMAN_I18N = <?php echo json_encode(['copied' => _l('superman_ui_copied'), 'shown' => _l('superman_ui_shown')], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>;</script>
<?php init_tail(); ?>
