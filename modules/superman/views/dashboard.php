<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php init_head(); ?>
<?php
$CI = &get_instance();
$CI->load->model('superman/superman_model');
if (!function_exists('superman_front_label')) {
    function superman_front_label($value) {
        return ucwords(trim(preg_replace('/\s+/', ' ', str_replace(['_', '-'], ' ', (string)$value))));
    }
}
$smMappingCount = count($mappings);
$smActiveMappings = 0;
$smGroups = [];
foreach ($mappings as $smMap) {
    if (!empty($smMap['is_active'])) {
        $smActiveMappings++;
    }
    $smGroupLabel = superman_front_label($smMap['map_group']);
    if ($smGroupLabel !== '') {
        $smGroups[$smGroupLabel] = true;
    }
}
ksort($smGroups);
$smInactiveMappings = $smMappingCount - $smActiveMappings;
$smAutomationOn = get_option('superman_enable_automation') == '1';
$smAutofillOn = get_option('superman_enable_form_autofill') == '1';
$smTabs = [
    'builder' => ['label' => _l('superman_ui_tab_builder'), 'icon' => 'fa fa-object-group', 'count' => null],
    'mappings' => ['label' => _l('superman_ui_tab_mappings'), 'icon' => 'fa fa-random', 'count' => $smMappingCount],
    'combinations' => ['label' => _l('superman_ui_tab_combinations'), 'icon' => 'fa fa-link', 'count' => count($flow_sets)],
    'tokens' => ['label' => _l('superman_custom_tokens'), 'icon' => 'fa fa-code', 'count' => count($tokens)],
    'profiles' => ['label' => _l('superman_saved_profiles'), 'icon' => 'fa fa-history', 'count' => count($profiles)],
];
$smI18n = [
    'copied' => _l('superman_ui_copied'),
    'preview' => _l('superman_preview_combination'),
    'noFields' => _l('superman_no_fields_found'),
    'needTwo' => _l('superman_ui_need_two_fields'),
    'previewIntro' => _l('superman_ui_preview_intro'),
    'connectsTo' => _l('superman_connects_to'),
    'finalField' => _l('superman_final_field'),
    'remove' => _l('superman_ui_remove_field'),
    'fieldsSelected' => _l('superman_ui_fields_selected'),
    'shown' => _l('superman_ui_shown'),
    'selected' => _l('superman_ui_selected'),
    'selectFirst' => _l('superman_ui_select_rows_first'),
    'added' => _l('superman_ui_field_added'),
];
?>
<div id="wrapper">
  <div class="content superman-wrap sm-ui">
    <header class="sm-page-head">
      <div class="sm-page-title">
        <span class="sm-page-icon" aria-hidden="true"><i class="fa fa-bolt"></i></span>
        <div>
          <h1><?php echo _l('superman_menu_name'); ?></h1>
          <p><?php echo _l('superman_dashboard_subtitle'); ?></p>
        </div>
      </div>
      <div class="sm-page-actions">
        <button type="button" class="btn btn-default" data-toggle="modal" data-target="#supermanTokenModal"><i class="fa fa-code" aria-hidden="true"></i> <?php echo _l('superman_add_token'); ?></button>
        <button type="button" class="btn btn-primary" data-toggle="modal" data-target="#supermanMappingModal"><i class="fa fa-plus" aria-hidden="true"></i> <?php echo _l('superman_add_mapping'); ?></button>
      </div>
    </header>

    <?php $this->load->view('superman/partials/nav'); ?>

    <section class="sm-kpis" aria-label="<?php echo html_escape(_l('superman_quick_status')); ?>">
      <div class="sm-kpi">
        <span class="sm-kpi-label"><?php echo _l('superman_mappings'); ?></span>
        <strong><?php echo (int) $smMappingCount; ?></strong>
        <small><?php echo (int) $smActiveMappings; ?> <?php echo _l('superman_active'); ?> · <?php echo (int) $smInactiveMappings; ?> <?php echo _l('superman_inactive'); ?></small>
      </div>
      <div class="sm-kpi">
        <span class="sm-kpi-label"><?php echo _l('superman_custom_tokens'); ?></span>
        <strong><?php echo count($tokens); ?></strong>
        <small><?php echo _l('superman_ui_kpi_tokens_help'); ?></small>
      </div>
      <div class="sm-kpi">
        <span class="sm-kpi-label"><?php echo _l('superman_ui_tab_combinations'); ?></span>
        <strong><?php echo count($flow_sets); ?></strong>
        <small><?php echo _l('superman_active_from_start'); ?></small>
      </div>
      <div class="sm-kpi">
        <span class="sm-kpi-label"><?php echo _l('superman_merge_fields'); ?></span>
        <strong><?php echo count($merge_catalog); ?></strong>
        <small><a href="<?php echo admin_url('superman/merge_fields'); ?>"><?php echo _l('superman_ui_browse_catalog'); ?> <i class="fa fa-angle-right" aria-hidden="true"></i></a></small>
      </div>
      <div class="sm-kpi">
        <span class="sm-kpi-label"><?php echo _l('superman_automation'); ?></span>
        <strong class="sm-kpi-status <?php echo $smAutomationOn ? 'is-on' : 'is-off'; ?>"><span class="sm-dot" aria-hidden="true"></span><?php echo $smAutomationOn ? _l('superman_enabled') : _l('superman_disabled'); ?></strong>
        <small><?php echo _l('superman_form_autofill'); ?>: <?php echo $smAutofillOn ? _l('superman_enabled') : _l('superman_disabled'); ?></small>
      </div>
    </section>

    <div class="sm-tabs" role="tablist" aria-label="<?php echo html_escape(_l('superman_control_center')); ?>">
      <?php $smFirst = true; foreach ($smTabs as $smKey => $smTab) { ?>
        <button type="button" role="tab" class="sm-tab<?php echo $smFirst ? ' active' : ''; ?>" id="superman-tab-btn-<?php echo $smKey; ?>" data-sm-tab="<?php echo $smKey; ?>" aria-controls="superman-tab-<?php echo $smKey; ?>" aria-selected="<?php echo $smFirst ? 'true' : 'false'; ?>" tabindex="<?php echo $smFirst ? '0' : '-1'; ?>">
          <i class="<?php echo $smTab['icon']; ?>" aria-hidden="true"></i>
          <span><?php echo html_escape($smTab['label']); ?></span>
          <?php if ($smTab['count'] !== null) { ?><span class="sm-tab-count"><?php echo (int) $smTab['count']; ?></span><?php } ?>
        </button>
      <?php $smFirst = false; } ?>
    </div>

    <!-- Builder -->
    <section class="sm-tab-panel active" id="superman-tab-builder" role="tabpanel" aria-labelledby="superman-tab-btn-builder">
      <div class="panel_s superman-panel sm-card">
        <div class="sm-card-head">
          <div>
            <h2><?php echo _l('superman_visual_builder'); ?></h2>
            <p><?php echo _l('superman_ui_builder_help'); ?></p>
          </div>
          <div class="sm-card-actions">
            <button type="button" class="btn btn-default btn-sm" id="superman-clear-canvas"><i class="fa fa-eraser" aria-hidden="true"></i> <?php echo _l('clear'); ?></button>
          </div>
        </div>
        <div class="sm-card-body">
          <div class="superman-builder-grid superman-builder-grid-v125 sm-builder">
            <div class="superman-source-accordion sm-sources" aria-label="<?php echo html_escape(_l('superman_ui_field_sources')); ?>">
              <?php $bankIndex = 0; foreach ($field_groups as $groupKey => $group) { $bankIndex++; ?>
                <?php
                  $groupTitle = superman_front_label($group['title'] ?? $groupKey);
                  $groupIcon = $group['icon'] ?? 'fa fa-database';
                  $isOpen = $bankIndex <= 2;
                  $bankBodyId = 'superman-bank-' . preg_replace('/[^a-z0-9_-]/i', '', (string) $groupKey);
                ?>
                <div class="superman-field-bank superman-collapsible-bank <?php echo $isOpen ? 'is-open' : ''; ?>" data-bank="<?php echo html_escape($groupKey); ?>">
                  <button type="button" class="superman-bank-toggle" aria-expanded="<?php echo $isOpen ? 'true' : 'false'; ?>" aria-controls="<?php echo $bankBodyId; ?>">
                    <span><i class="<?php echo html_escape($groupIcon); ?>" aria-hidden="true"></i> <?php echo html_escape($groupTitle); ?></span>
                    <span class="sm-bank-meta"><span class="sm-tab-count"><?php echo count($group['items'] ?? []); ?></span><i class="fa fa-chevron-down superman-bank-arrow" aria-hidden="true"></i></span>
                  </button>
                  <div class="superman-bank-body" id="<?php echo $bankBodyId; ?>" <?php echo $isOpen ? '' : 'style="display:none;"'; ?>>
                    <input type="search" class="form-control superman-bank-search" placeholder="<?php echo html_escape(_l('search') . ' ' . $groupTitle); ?>" aria-label="<?php echo html_escape(_l('search') . ' ' . $groupTitle); ?>">
                    <div class="superman-chip-list">
                      <?php if (empty($group['items'])) { ?>
                        <div class="sm-empty-inline"><?php echo _l('superman_no_fields_found'); ?></div>
                      <?php } ?>
                      <?php foreach (($group['items'] ?? []) as $item) { ?>
                        <div class="superman-field-chip" draggable="true" tabindex="0" role="button" title="<?php echo html_escape(_l('superman_ui_chip_hint')); ?>" data-module="<?php echo html_escape($item['module']); ?>" data-field="<?php echo html_escape($item['field']); ?>">
                          <span><?php echo html_escape($item['field_label']); ?></span>
                          <small><?php echo html_escape($item['module_label']); ?></small>
                        </div>
                      <?php } ?>
                    </div>
                  </div>
                </div>
              <?php } ?>
            </div>
            <div class="sm-canvas">
              <div class="sm-canvas-head">
                <strong><?php echo _l('superman_center_drop_box'); ?></strong>
                <span class="sm-canvas-count" data-sm-canvas-count aria-live="polite">0 <?php echo _l('superman_ui_fields_selected'); ?></span>
              </div>
              <div class="superman-drop-zone" id="superman-drop-zone">
                <div class="superman-drop-empty">
                  <i class="fa fa-arrows-to-dot" aria-hidden="true"></i>
                  <strong><?php echo _l('superman_ui_drop_title'); ?></strong>
                  <span><?php echo _l('superman_center_drop_help'); ?></span>
                </div>
              </div>
            </div>
          </div>
        </div>
        <?php echo form_open(admin_url('superman/save_visual_flow'), ['id'=>'superman-visual-flow-form', 'class' => 'sm-card-foot sm-flow-form']); ?>
          <input type="hidden" name="flow_payload" id="superman-flow-payload">
          <div class="sm-flow-name">
            <?php echo render_input('flow_name', 'superman_flow_name', 'Custom Field Combination ' . date('Y-m-d H:i')); ?>
            <p class="sm-help"><?php echo _l('superman_ui_need_two_fields'); ?></p>
          </div>
          <div class="superman-flow-actions">
            <button type="button" class="btn btn-default" id="superman-preview-canvas"><i class="fa fa-eye" aria-hidden="true"></i> <?php echo _l('superman_preview_combination'); ?></button>
            <button type="submit" class="btn superman-btn" aria-label="<?php echo html_escape(_l('superman_save_visual_combination')); ?>"><i class="fa fa-save" aria-hidden="true"></i> <?php echo _l('superman_save_visual_combination'); ?></button>
          </div>
        <?php echo form_close(); ?>
      </div>
    </section>

    <!-- Automation maps -->
    <section class="sm-tab-panel" id="superman-tab-mappings" role="tabpanel" aria-labelledby="superman-tab-btn-mappings">
      <div class="panel_s superman-panel sm-card">
        <div class="sm-card-head">
          <div>
            <h2><?php echo _l('superman_default_automation'); ?></h2>
            <p><?php echo _l('superman_rule_two'); ?></p>
          </div>
          <div class="sm-card-actions">
            <a href="<?php echo admin_url('superman/export_mappings'); ?>" class="btn btn-default btn-sm"><i class="fa fa-download" aria-hidden="true"></i> <?php echo _l('export'); ?></a>
            <a href="<?php echo admin_url('superman/sample_header'); ?>" class="btn btn-default btn-sm"><i class="fa fa-table" aria-hidden="true"></i> <?php echo _l('superman_sample_header'); ?></a>
            <button type="button" class="btn btn-default btn-sm" data-toggle="modal" data-target="#supermanImportModal"><i class="fa fa-upload" aria-hidden="true"></i> <?php echo _l('import'); ?></button>
          </div>
        </div>
        <div class="sm-toolbar superman-table-tools">
          <label class="sm-search">
            <i class="fa fa-search" aria-hidden="true"></i>
            <input type="search" class="form-control superman-table-search" placeholder="<?php echo html_escape(_l('superman_ui_search_mappings')); ?>" aria-label="<?php echo html_escape(_l('superman_ui_search_mappings')); ?>">
          </label>
          <select class="form-control sm-filter" data-sm-filter="status" aria-label="<?php echo html_escape(_l('superman_status')); ?>">
            <option value=""><?php echo _l('superman_ui_all_statuses'); ?></option>
            <option value="active"><?php echo _l('superman_active'); ?></option>
            <option value="inactive"><?php echo _l('superman_inactive'); ?></option>
          </select>
          <?php if (count($smGroups) > 1) { ?>
          <select class="form-control sm-filter" data-sm-filter="group" aria-label="<?php echo html_escape(_l('superman_group')); ?>">
            <option value=""><?php echo _l('superman_ui_all_groups'); ?></option>
            <?php foreach (array_keys($smGroups) as $smGroupLabel) { ?><option value="<?php echo html_escape(strtolower($smGroupLabel)); ?>"><?php echo html_escape($smGroupLabel); ?></option><?php } ?>
          </select>
          <?php } ?>
          <span class="sm-count" data-sm-count aria-live="polite"><?php echo (int) $smMappingCount; ?> <?php echo _l('superman_ui_shown'); ?></span>
        </div>
        <div class="superman-table-wrap">
          <table class="table superman-table sm-table sm-table-mappings">
            <thead><tr>
              <th class="sm-col-check"><input type="checkbox" class="superman-check-all" aria-label="<?php echo html_escape(_l('superman_ui_select_all')); ?>"></th>
              <th><?php echo _l('superman_source'); ?></th>
              <th><?php echo _l('superman_destination'); ?></th>
              <th><?php echo _l('superman_merge_tag'); ?></th>
              <th><?php echo _l('superman_group'); ?></th>
              <th><?php echo _l('superman_status'); ?></th>
              <th class="sm-col-actions"><span class="sr-only"><?php echo _l('options'); ?></span></th>
            </tr></thead>
            <tbody>
            <?php foreach ($mappings as $map) { ?>
              <?php $smLocked = (int)$map['is_locked_default'] !== 0; ?>
              <tr data-sm-status="<?php echo $map['is_active'] ? 'active' : 'inactive'; ?>" data-sm-group="<?php echo html_escape(strtolower(superman_front_label($map['map_group']))); ?>">
                <td class="sm-col-check">
                  <?php if (!$smLocked) { ?><input type="checkbox" name="ids[]" form="superman-bulk-form" value="<?php echo (int)$map['id']; ?>" aria-label="<?php echo html_escape(_l('superman_ui_select_row')); ?>"><?php } else { ?><i class="fa fa-lock sm-lock" title="<?php echo html_escape(_l('superman_ui_locked_help')); ?>" aria-label="<?php echo html_escape(_l('superman_ui_locked_help')); ?>"></i><?php } ?>
                </td>
                <td data-label="<?php echo html_escape(_l('superman_source')); ?>"><span class="sm-cell-main"><?php echo html_escape(superman_front_label($map['source_module'])); ?></span><span class="sm-cell-sub"><?php echo html_escape(superman_front_label($map['source_field'])); ?></span></td>
                <td data-label="<?php echo html_escape(_l('superman_destination')); ?>"><span class="sm-cell-main"><i class="fa fa-long-arrow-right sm-arrow" aria-hidden="true"></i><?php echo html_escape(superman_front_label($map['destination_module'])); ?></span><span class="sm-cell-sub"><?php echo html_escape(superman_front_label($map['destination_field'])); ?></span></td>
                <td data-label="<?php echo html_escape(_l('superman_merge_tag')); ?>"><code class="sm-code"><?php echo html_escape($map['merge_tag']); ?></code></td>
                <td data-label="<?php echo html_escape(_l('superman_group')); ?>"><?php echo html_escape(superman_front_label($map['map_group'])); ?></td>
                <td data-label="<?php echo html_escape(_l('superman_status')); ?>"><?php echo $map['is_active'] ? '<span class="sm-pill sm-pill-success">'._l('superman_active').'</span>' : '<span class="sm-pill">'._l('superman_inactive').'</span>'; ?></td>
                <td class="superman-actions sm-col-actions">
                  <?php echo form_open(admin_url('superman/toggle_mapping/'.$map['id']), ['class' => 'superman-inline-form']); ?><button type="submit" class="btn btn-default btn-xs"><?php echo $map['is_active'] ? _l('disable') : _l('enable'); ?></button><?php echo form_close(); ?>
                  <?php if (!$smLocked) { ?><a href="<?php echo admin_url('superman/delete_mapping/'.$map['id']); ?>" class="btn btn-danger btn-xs _delete" title="<?php echo html_escape(_l('delete')); ?>" aria-label="<?php echo html_escape(_l('delete')); ?>"><i class="fa fa-trash" aria-hidden="true"></i></a><?php } else { ?><span class="sm-pill sm-pill-muted" title="<?php echo html_escape(_l('superman_ui_locked_help')); ?>"><?php echo _l('superman_default'); ?></span><?php } ?>
                </td>
              </tr>
            <?php } ?>
            </tbody>
          </table>
          <?php if (empty($mappings)) { ?>
            <div class="sm-empty"><i class="fa fa-random" aria-hidden="true"></i><strong><?php echo _l('superman_ui_no_mappings'); ?></strong><span><?php echo _l('superman_rule_three'); ?></span><button type="button" class="btn btn-primary btn-sm" data-toggle="modal" data-target="#supermanMappingModal"><i class="fa fa-plus" aria-hidden="true"></i> <?php echo _l('superman_add_mapping'); ?></button></div>
          <?php } ?>
          <div class="sm-empty" data-sm-empty hidden><i class="fa fa-search" aria-hidden="true"></i><strong><?php echo _l('superman_ui_no_results'); ?></strong><span><?php echo _l('superman_ui_no_results_help'); ?></span></div>
        </div>
        <?php echo form_open(admin_url('superman/bulk_delete_mappings'), ['id' => 'superman-bulk-form', 'class' => 'sm-card-foot sm-bulk-bar']); ?>
          <span class="sm-help"><i class="fa fa-lock" aria-hidden="true"></i> <?php echo _l('superman_ui_locked_help'); ?></span>
          <span class="sm-bulk-actions">
            <span class="sm-count" data-sm-selected aria-live="polite">0 <?php echo _l('superman_ui_selected'); ?></span>
            <button type="submit" class="btn btn-danger btn-sm" data-sm-bulk-delete disabled><i class="fa fa-trash" aria-hidden="true"></i> <?php echo _l('superman_mass_delete'); ?></button>
          </span>
        <?php echo form_close(); ?>
      </div>
    </section>

    <!-- Ready built combinations -->
    <section class="sm-tab-panel" id="superman-tab-combinations" role="tabpanel" aria-labelledby="superman-tab-btn-combinations">
      <div class="panel_s superman-panel sm-card">
        <div class="sm-card-head">
          <div>
            <h2><?php echo _l('superman_active_combinations'); ?></h2>
            <p><?php echo _l('superman_preview_help'); ?></p>
          </div>
        </div>
        <div class="sm-card-body">
          <?php if (empty($flow_sets)) { ?>
            <div class="sm-empty"><i class="fa fa-link" aria-hidden="true"></i><strong><?php echo _l('superman_no_fields_selected'); ?></strong></div>
          <?php } ?>
          <div class="sm-flow-grid">
            <?php foreach ($flow_sets as $set) { ?>
              <article class="superman-flow-card sm-flow-card">
                <header>
                  <h3><?php echo html_escape(superman_front_label($set['name'] ?? 'Field Combination')); ?></h3>
                  <span class="sm-pill sm-pill-success"><?php echo html_escape(superman_front_label($set['status'] ?? 'Active')); ?></span>
                </header>
                <ol class="sm-chain">
                  <?php foreach (($set['fields'] ?? []) as $smField) { ?><li><?php echo html_escape(superman_front_label($smField)); ?></li><?php } ?>
                </ol>
                <footer>
                  <span class="sm-help"><?php echo count($set['fields'] ?? []); ?> <?php echo _l('superman_ui_fields'); ?></span>
                  <button type="button" class="btn btn-default btn-xs superman-preview-flow" data-flow="<?php echo html_escape(json_encode($set)); ?>">
                    <i class="fa fa-eye" aria-hidden="true"></i> <?php echo _l('superman_preview_combination'); ?>
                  </button>
                </footer>
              </article>
            <?php } ?>
          </div>
        </div>
      </div>
    </section>

    <!-- Custom tokens -->
    <section class="sm-tab-panel" id="superman-tab-tokens" role="tabpanel" aria-labelledby="superman-tab-btn-tokens">
      <div class="panel_s superman-panel sm-card" id="tokens">
        <div class="sm-card-head">
          <div>
            <h2><?php echo _l('superman_custom_tokens'); ?></h2>
            <p><?php echo _l('superman_ui_tokens_help'); ?></p>
          </div>
          <div class="sm-card-actions">
            <button type="button" class="btn btn-primary btn-sm" data-toggle="modal" data-target="#supermanTokenModal"><i class="fa fa-plus" aria-hidden="true"></i> <?php echo _l('superman_add_token'); ?></button>
          </div>
        </div>
        <?php if (!empty($tokens)) { ?>
        <div class="sm-toolbar">
          <label class="sm-search">
            <i class="fa fa-search" aria-hidden="true"></i>
            <input type="search" class="form-control superman-table-search" placeholder="<?php echo html_escape(_l('superman_ui_search_tokens')); ?>" aria-label="<?php echo html_escape(_l('superman_ui_search_tokens')); ?>">
          </label>
          <span class="sm-count" data-sm-count aria-live="polite"><?php echo count($tokens); ?> <?php echo _l('superman_ui_shown'); ?></span>
        </div>
        <?php } ?>
        <div class="superman-table-wrap">
          <?php if (empty($tokens)) { ?>
            <div class="sm-empty"><i class="fa fa-code" aria-hidden="true"></i><strong><?php echo _l('superman_no_tokens'); ?></strong><span><?php echo _l('superman_ui_tokens_help'); ?></span><button type="button" class="btn btn-primary btn-sm" data-toggle="modal" data-target="#supermanTokenModal"><i class="fa fa-plus" aria-hidden="true"></i> <?php echo _l('superman_add_token'); ?></button></div>
          <?php } else { ?>
          <table class="table superman-table sm-table sm-table-tokens">
            <thead><tr>
              <th><?php echo _l('name'); ?></th>
              <th><?php echo _l('superman_source'); ?></th>
              <th><?php echo _l('superman_token'); ?></th>
              <th><?php echo _l('superman_status'); ?></th>
              <th class="sm-col-actions"><span class="sr-only"><?php echo _l('options'); ?></span></th>
            </tr></thead>
            <tbody>
            <?php foreach ($tokens as $token) { ?>
              <tr>
                <td data-label="<?php echo html_escape(_l('name')); ?>"><span class="sm-cell-main"><?php echo html_escape(superman_front_label($token['token_name'])); ?></span><?php if (!empty($token['description'])) { ?><span class="sm-cell-sub"><?php echo html_escape($token['description']); ?></span><?php } ?></td>
                <td data-label="<?php echo html_escape(_l('superman_source')); ?>"><span class="sm-cell-main"><?php echo html_escape(superman_front_label($token['source_module'])); ?></span><span class="sm-cell-sub"><?php echo html_escape(superman_front_label($token['source_field'])); ?></span></td>
                <td data-label="<?php echo html_escape(_l('superman_token')); ?>"><span class="sm-code-row"><code class="sm-code"><?php echo html_escape($token['token_key']); ?></code><button type="button" class="btn btn-default btn-xs superman-copy sm-icon-btn" data-copy="<?php echo html_escape($token['token_key']); ?>" title="<?php echo html_escape(_l('copy')); ?>" aria-label="<?php echo html_escape(_l('copy') . ' ' . $token['token_key']); ?>"><i class="fa fa-copy" aria-hidden="true"></i></button></span></td>
                <td data-label="<?php echo html_escape(_l('superman_status')); ?>"><?php echo !isset($token['is_active']) || $token['is_active'] ? '<span class="sm-pill sm-pill-success">'._l('superman_active').'</span>' : '<span class="sm-pill">'._l('superman_inactive').'</span>'; ?></td>
                <td class="sm-col-actions"><a href="<?php echo admin_url('superman/delete_token/'.$token['id']); ?>" class="btn btn-danger btn-xs _delete" title="<?php echo html_escape(_l('delete')); ?>" aria-label="<?php echo html_escape(_l('delete')); ?>"><i class="fa fa-trash" aria-hidden="true"></i></a></td>
              </tr>
            <?php } ?>
            </tbody>
          </table>
          <div class="sm-empty" data-sm-empty hidden><i class="fa fa-search" aria-hidden="true"></i><strong><?php echo _l('superman_ui_no_results'); ?></strong><span><?php echo _l('superman_ui_no_results_help'); ?></span></div>
          <?php } ?>
        </div>
      </div>
    </section>

    <!-- Saved profiles -->
    <section class="sm-tab-panel" id="superman-tab-profiles" role="tabpanel" aria-labelledby="superman-tab-btn-profiles">
      <div class="panel_s superman-panel sm-card">
        <div class="sm-card-head">
          <div>
            <h2><?php echo _l('superman_saved_profiles'); ?></h2>
            <p><?php echo _l('superman_rule_four'); ?></p>
          </div>
          <div class="sm-card-actions">
            <a href="<?php echo admin_url('superman/settings'); ?>" class="btn btn-default btn-sm"><i class="fa fa-shield" aria-hidden="true"></i> <?php echo _l('superman_backup_restore'); ?></a>
          </div>
        </div>
        <div class="sm-card-body">
          <?php if (empty($profiles)) { ?>
            <div class="sm-empty"><i class="fa fa-history" aria-hidden="true"></i><strong><?php echo _l('superman_no_profiles'); ?></strong><span><?php echo _l('superman_rule_four'); ?></span></div>
          <?php } else { ?>
          <ul class="sm-list">
            <?php foreach ($profiles as $profile) { ?>
              <li class="superman-profile-row">
                <span><i class="fa fa-history sm-list-icon" aria-hidden="true"></i> <?php echo html_escape(superman_front_label($profile['profile_name'])); ?></span>
                <?php echo form_open(admin_url('superman/restore_profile/'.$profile['id']), ['class' => 'superman-inline-form', 'data-sm-confirm' => html_escape(_l('superman_ui_restore_confirm'))]); ?><button type="submit" class="btn btn-default btn-xs"><i class="fa fa-undo" aria-hidden="true"></i> <?php echo _l('superman_restore'); ?></button><?php echo form_close(); ?>
              </li>
            <?php } ?>
          </ul>
          <?php } ?>
        </div>
      </div>
    </section>
  </div>
</div>
<script>window.SUPERMAN_I18N = <?php echo json_encode($smI18n, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>;</script>
<?php $this->load->view('superman/partials/modals', ['modules'=>$modules]); ?>
<?php init_tail(); ?>
