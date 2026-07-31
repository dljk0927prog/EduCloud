<?php
/**
 * Unified Move/Copy file modals.
 *
 * $bmc_config keys:
 * - move_select_id, copy_select_id (required)
 * - target_label_key, placeholder_key, move_suffix_key, copy_suffix_key (Language keys)
 * - move_options_html, copy_options_html (inner select options HTML)
 */
if (empty($bmc_config) || !is_array($bmc_config)) {
    return;
}
$c = $bmc_config;
$targetLabel = Language::get($c['target_label_key'] ?? 'target_folder');
$placeholder = Language::get($c['placeholder_key'] ?? 'please_select_folder');
$moveSuffix = Language::get($c['move_suffix_key'] ?? 'files_to_move_suffix');
$copySuffix = Language::get($c['copy_suffix_key'] ?? 'files_to_copy_suffix');
$moveSelectId = $c['move_select_id'];
$copySelectId = $c['copy_select_id'];
?>
<!-- 移动文件对话框（统一模板） -->
<div id="moveFilesModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h3>📁 <?php echo Language::get('move_files_to_folder'); ?></h3>
            <button type="button" class="modal-close" onclick="bulkActions.closeMoveDialog()">×</button>
        </div>
        <div class="modal-body">
            <p><?php echo Language::get('select_target_folder_for_files'); ?>
                <span id="moveFileCount">0</span> <?php echo $moveSuffix; ?></p>
            <div class="folder-selection">
                <label for="<?php echo htmlspecialchars($moveSelectId); ?>"><?php echo $targetLabel; ?>：</label>
                <select id="<?php echo htmlspecialchars($moveSelectId); ?>" class="form-select" required>
                    <option value=""><?php echo $placeholder; ?></option>
                    <?php echo $c['move_options_html'] ?? ''; ?>
                </select>
            </div>
            <div class="file-list-preview">
                <h4><?php echo Language::get('selected_files'); ?>：</h4>
                <div id="selectedFilesList" class="selected-files-list"></div>
            </div>
        </div>
        <div class="modal-footer">
            <button type="button" class="modal-cancel" onclick="bulkActions.closeMoveDialog()"><?php echo Language::get('cancel'); ?></button>
            <button type="button" class="modal-confirm" onclick="bulkActions.moveSelectedFiles()"><?php echo Language::get('confirm_move'); ?></button>
        </div>
    </div>
</div>

<!-- 复制文件对话框（统一模板） -->
<div id="copyFilesModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h3>📋 <?php echo Language::get('copy_files_to_folder'); ?></h3>
            <button type="button" class="modal-close" onclick="bulkActions.closeCopyDialog()">×</button>
        </div>
        <div class="modal-body">
            <p><?php echo Language::get('select_target_folder_for_files'); ?>
                <span id="copyFileCount">0</span> <?php echo $copySuffix; ?></p>
            <div class="folder-selection">
                <label for="<?php echo htmlspecialchars($copySelectId); ?>"><?php echo $targetLabel; ?>：</label>
                <select id="<?php echo htmlspecialchars($copySelectId); ?>" class="form-select" required>
                    <option value=""><?php echo $placeholder; ?></option>
                    <?php echo $c['copy_options_html'] ?? ''; ?>
                </select>
            </div>
            <div class="file-list-preview">
                <h4><?php echo Language::get('selected_files'); ?>：</h4>
                <div id="selectedCopyFilesList" class="selected-files-list"></div>
            </div>
        </div>
        <div class="modal-footer">
            <button type="button" class="modal-cancel" onclick="bulkActions.closeCopyDialog()"><?php echo Language::get('cancel'); ?></button>
            <button type="button" class="modal-confirm" onclick="bulkActions.copySelectedFiles()"><?php echo Language::get('confirm_copy'); ?></button>
        </div>
    </div>
</div>
