<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<div class="modal fade superman-modal" id="supermanMappingModal" tabindex="-1" role="dialog" aria-labelledby="supermanMappingModalLabel">
  <div class="modal-dialog modal-lg" role="document"><div class="modal-content">
    <?php echo form_open(admin_url('superman/save_mapping')); ?>
    <div class="modal-header">
      <button type="button" class="close" data-dismiss="modal" aria-label="<?php echo html_escape(_l('close')); ?>"><span aria-hidden="true">&times;</span></button>
      <h4 class="modal-title" id="supermanMappingModalLabel"><?php echo _l('superman_add_mapping'); ?></h4>
      <p class="sm-modal-sub"><?php echo _l('superman_ui_mapping_modal_help'); ?></p>
    </div>
    <div class="modal-body">
      <fieldset class="sm-fieldset">
        <legend><?php echo _l('superman_source'); ?></legend>
        <div class="row">
          <div class="col-sm-6 form-group"><label for="sm_map_source_module"><?php echo _l('superman_source_module'); ?></label><select name="source_module" id="sm_map_source_module" class="selectpicker superman-field-source" data-width="100%" data-live-search="true"><?php foreach($modules as $key=>$label){ ?><option value="<?php echo html_escape($key); ?>"><?php echo html_escape($label); ?></option><?php } ?></select></div>
          <div class="col-sm-6 form-group"><label for="sm_map_source_field"><?php echo _l('superman_source_field'); ?></label><input name="source_field" id="sm_map_source_field" class="form-control" placeholder="Email"></div>
        </div>
      </fieldset>
      <fieldset class="sm-fieldset">
        <legend><?php echo _l('superman_destination'); ?></legend>
        <div class="row">
          <div class="col-sm-6 form-group"><label for="sm_map_destination_module"><?php echo _l('superman_destination_module'); ?></label><select name="destination_module" id="sm_map_destination_module" class="selectpicker" data-width="100%" data-live-search="true"><?php foreach($modules as $key=>$label){ ?><option value="<?php echo html_escape($key); ?>"><?php echo html_escape($label); ?></option><?php } ?></select></div>
          <div class="col-sm-6 form-group"><label for="sm_map_destination_field"><?php echo _l('superman_destination_field'); ?></label><input name="destination_field" id="sm_map_destination_field" class="form-control" placeholder="Customer Email"></div>
        </div>
      </fieldset>
      <fieldset class="sm-fieldset">
        <legend><?php echo _l('superman_ui_details'); ?></legend>
        <div class="row">
          <div class="col-sm-6 form-group"><label for="sm_map_merge_tag"><?php echo _l('superman_merge_tag'); ?></label><input name="merge_tag" id="sm_map_merge_tag" class="form-control" placeholder="{client_email}" aria-describedby="sm_map_merge_tag_help"><p class="sm-help" id="sm_map_merge_tag_help"><?php echo _l('superman_ui_merge_tag_help'); ?></p></div>
          <div class="col-sm-6 form-group"><label for="sm_map_group"><?php echo _l('superman_group'); ?></label><input name="map_group" id="sm_map_group" class="form-control" value="Custom Flow"></div>
          <div class="col-sm-6 form-group"><label for="sm_map_priority"><?php echo _l('superman_priority'); ?></label><input name="priority" id="sm_map_priority" type="number" class="form-control" value="10" aria-describedby="sm_map_priority_help"><p class="sm-help" id="sm_map_priority_help"><?php echo _l('superman_ui_priority_help'); ?></p></div>
          <div class="col-sm-6 form-group sm-check-stack">
            <div class="checkbox checkbox-primary"><input type="checkbox" name="overwrite_existing" id="overwrite_existing"><label for="overwrite_existing"><?php echo _l('superman_overwrite_existing'); ?></label></div>
            <div class="checkbox checkbox-primary"><input type="checkbox" name="is_active" id="map_active" checked><label for="map_active"><?php echo _l('superman_active'); ?></label></div>
          </div>
          <div class="col-sm-12 form-group"><label for="sm_map_notes"><?php echo _l('superman_notes'); ?></label><textarea name="notes" id="sm_map_notes" class="form-control" rows="3"></textarea></div>
        </div>
      </fieldset>
    </div>
    <div class="modal-footer"><button type="button" class="btn btn-default" data-dismiss="modal"><?php echo _l('cancel'); ?></button><button type="submit" class="btn btn-primary"><i class="fa fa-save" aria-hidden="true"></i> <?php echo _l('save'); ?></button></div>
    <?php echo form_close(); ?>
  </div></div>
</div>


<div class="modal fade superman-modal superman-preview-modal" id="supermanPreviewModal" tabindex="-1" role="dialog" aria-labelledby="supermanPreviewModalLabel">
  <div class="modal-dialog" role="document">
    <div class="modal-content">
      <div class="modal-header superman-preview-modal-header">
        <button type="button" class="close" data-dismiss="modal" aria-label="<?php echo html_escape(_l('close')); ?>"><span aria-hidden="true">&times;</span></button>
        <h4 class="modal-title" id="supermanPreviewModalLabel"><i class="fa fa-eye" aria-hidden="true"></i> <?php echo _l('superman_preview_combination'); ?></h4>
      </div>
      <div class="modal-body">
        <div id="superman-preview-modal-content" class="superman-preview-result superman-preview-empty-state">
          <div class="superman-preview-icon"><i class="fa fa-link" aria-hidden="true"></i></div>
          <h4><?php echo _l('superman_preview_combination'); ?></h4>
          <p><?php echo _l('superman_no_fields_selected'); ?></p>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-default" data-dismiss="modal"><?php echo _l('close'); ?></button>
      </div>
    </div>
  </div>
</div>

<div class="modal fade superman-modal" id="supermanTokenModal" tabindex="-1" role="dialog" aria-labelledby="supermanTokenModalLabel">
  <div class="modal-dialog" role="document"><div class="modal-content">
    <?php echo form_open(admin_url('superman/save_token')); ?>
    <div class="modal-header">
      <button type="button" class="close" data-dismiss="modal" aria-label="<?php echo html_escape(_l('close')); ?>"><span aria-hidden="true">&times;</span></button>
      <h4 class="modal-title" id="supermanTokenModalLabel"><?php echo _l('superman_add_token'); ?></h4>
      <p class="sm-modal-sub"><?php echo _l('superman_ui_tokens_help'); ?></p>
    </div>
    <div class="modal-body">
      <?php echo render_input('token_name', 'superman_token_name'); ?>
      <?php echo render_input('token_key', 'superman_token_key', '{customer_project_address}', 'text', ['aria-describedby' => 'sm_token_key_help']); ?>
      <p class="sm-help sm-help-tight" id="sm_token_key_help"><?php echo _l('superman_ui_merge_tag_help'); ?></p>
      <div class="row">
        <div class="col-sm-6 form-group"><label for="sm_token_source_module"><?php echo _l('superman_source_module'); ?></label><select name="source_module" id="sm_token_source_module" class="selectpicker" data-width="100%" data-live-search="true"><?php foreach($modules as $key=>$label){ ?><option value="<?php echo html_escape($key); ?>"><?php echo html_escape($label); ?></option><?php } ?></select></div>
        <div class="col-sm-6"><?php echo render_input('source_field', 'superman_source_field'); ?></div>
      </div>
      <?php echo render_textarea('description', 'description'); ?>
      <div class="checkbox checkbox-primary"><input type="checkbox" name="is_active" id="token_active" checked><label for="token_active"><?php echo _l('superman_active'); ?></label></div>
    </div>
    <div class="modal-footer"><button type="button" class="btn btn-default" data-dismiss="modal"><?php echo _l('cancel'); ?></button><button type="submit" class="btn btn-primary"><i class="fa fa-save" aria-hidden="true"></i> <?php echo _l('save'); ?></button></div>
    <?php echo form_close(); ?>
  </div></div>
</div>


<div class="modal fade superman-modal" id="supermanImportModal" tabindex="-1" role="dialog" aria-labelledby="supermanImportModalLabel">
  <div class="modal-dialog" role="document"><div class="modal-content">
    <?php echo form_open_multipart(admin_url('superman/import_mappings')); ?>
    <div class="modal-header">
      <button type="button" class="close" data-dismiss="modal" aria-label="<?php echo html_escape(_l('close')); ?>"><span aria-hidden="true">&times;</span></button>
      <h4 class="modal-title" id="supermanImportModalLabel"><?php echo _l('import'); ?> <?php echo _l('superman_mappings'); ?></h4>
    </div>
    <div class="modal-body">
      <p class="sm-help"><?php echo _l('superman_import_help'); ?></p>
      <div class="form-group">
        <label for="sm_mapping_file"><?php echo _l('superman_ui_csv_file'); ?></label>
        <input type="file" name="mapping_file" id="sm_mapping_file" class="form-control" accept=".csv" required>
      </div>
      <p class="no-margin"><a href="<?php echo admin_url('superman/sample_header'); ?>"><i class="fa fa-download" aria-hidden="true"></i> <?php echo _l('superman_sample_header'); ?></a></p>
    </div>
    <div class="modal-footer"><button type="button" class="btn btn-default" data-dismiss="modal"><?php echo _l('cancel'); ?></button><button type="submit" class="btn btn-primary"><i class="fa fa-upload" aria-hidden="true"></i> <?php echo _l('import'); ?></button></div>
    <?php echo form_close(); ?>
  </div></div>
</div>
