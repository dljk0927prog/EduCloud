<?php
/**
 * Build folder/group <option> HTML for move/copy modals.
 */
function render_bulk_target_options(array $folders, array $groups, array $opts = []): string
{
    $excludeFolderId = $opts['exclude_folder_id'] ?? null;
    $folderNameKey = $opts['folder_name_key'] ?? 'folder_name';
    $groupNameKey = $opts['group_name_key'] ?? 'group_name';
    $html = '';

    if (!empty($folders)) {
        $html .= '<optgroup label="📁 ' . htmlspecialchars(Language::get('my_folders')) . '">';
        foreach ($folders as $f) {
            if ($excludeFolderId !== null && (int)$f['id'] === (int)$excludeFolderId) {
                continue;
            }
            $html .= '<option value="folder_' . (int)$f['id'] . '">📁 '
                . htmlspecialchars($f[$folderNameKey] ?? '') . '</option>';
        }
        $html .= '</optgroup>';
    }

    if (!empty($groups)) {
        $html .= '<optgroup label="👥 ' . htmlspecialchars(Language::get('groups')) . '" data-group-optgroup="1">';
        foreach ($groups as $g) {
            $html .= '<option value="group_' . (int)$g['id'] . '">👥 '
                . htmlspecialchars($g[$groupNameKey] ?? '') . '</option>';
        }
        $html .= '</optgroup>';
    }

    return $html;
}
