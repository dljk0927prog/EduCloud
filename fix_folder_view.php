<?php
// 修复 folder_view.php 中的JavaScript语法问题

echo "🔧 开始修复 folder_view.php 文件...\n";

// 读取原文件
$content = file_get_contents('folder_view.php');
if ($content === false) {
    die("❌ 无法读取 folder_view.php 文件\n");
}

echo "✅ 成功读取原文件\n";

// 修复JavaScript缩进问题
$fixes = [
    // 修复 openPreview 和 closePreview 函数缩进
    [
        'old' => '   function openPreview(path,name){',
        'new' => '     function openPreview(path,name){'
    ],
    [
        'old' => '   function closePreview(){',
        'new' => '     function closePreview(){'
    ],
    [
        'old' => '   // 批量操作功能',
        'new' => '     // 批量操作功能'
    ],
    [
        'old' => '   const bulkActions = {',
        'new' => '     const bulkActions = {'
    ],
    [
        'old' => '       selectedFiles: new Set(),',
        'new' => '         selectedFiles: new Set(),'
    ],
    [
        'old' => '       init() {',
        'new' => '         init() {'
    ],
    [
        'old' => '           this.attachEventListeners();',
        'new' => '             this.attachEventListeners();'
    ],
    [
        'old' => '           this.updateToolbarVisibility();',
        'new' => '             this.updateToolbarVisibility();'
    ],
    [
        'old' => '       },',
        'new' => '         },'
    ],
    [
        'old' => '       attachEventListeners() {',
        'new' => '         attachEventListeners() {'
    ],
    [
        'old' => '           // 监听复选框变化',
        'new' => '             // 监听复选框变化'
    ],
    [
        'old' => '           document.addEventListener(\'change\', (e) => {',
        'new' => '             document.addEventListener(\'change\', (e) => {'
    ],
    [
        'old' => '               if (e.target.classList.contains(\'file-checkbox\')) {',
        'new' => '                 if (e.target.classList.contains(\'file-checkbox\')) {'
    ],
    [
        'old' => '                   this.handleCheckboxChange(e.target);',
        'new' => '                     this.handleCheckboxChange(e.target);'
    ],
    [
        'old' => '               }',
        'new' => '                 }'
    ],
    [
        'old' => '           });',
        'new' => '             });'
    ],
    [
        'old' => '           // 监听文件项点击（仅在管理模式下）',
        'new' => '             // 监听文件项点击（仅在管理模式下）'
    ],
    [
        'old' => '           if (<?php echo $manage_mode ? \'true\' : \'false\' ?>) {',
        'new' => '             if (<?php echo $manage_mode ? \'true\' : \'false\' ?>) {'
    ],
    [
        'old' => '               document.addEventListener(\'click\', (e) => {',
        'new' => '                 document.addEventListener(\'click\', (e) => {'
    ],
    [
        'old' => '                   const fileItem = e.target.closest(\'.file-card\');',
        'new' => '                     const fileItem = e.target.closest(\'.file-card\');'
    ],
    [
        'old' => '                   if (fileItem && !e.target.matches(\'a, button, input, .action-btn\')) {',
        'new' => '                     if (fileItem && !e.target.matches(\'a, button, input, .action-btn\')) {'
    ],
    [
        'old' => '                       const checkbox = fileItem.querySelector(\'.file-checkbox\');',
        'new' => '                         const checkbox = fileItem.querySelector(\'.file-checkbox\');'
    ],
    [
        'old' => '                       if (checkbox) {',
        'new' => '                         if (checkbox) {'
    ],
    [
        'old' => '                           checkbox.checked = !checkbox.checked;',
        'new' => '                             checkbox.checked = !checkbox.checked;'
    ],
    [
        'old' => '                           this.handleCheckboxChange(checkbox);',
        'new' => '                             this.handleCheckboxChange(checkbox);'
    ],
    [
        'old' => '                       }',
        'new' => '                         }'
    ],
    [
        'old' => '                   }',
        'new' => '                     }'
    ],
    [
        'old' => '               });',
        'new' => '                 });'
    ],
    [
        'old' => '           }',
        'new' => '             }'
    ],
    [
        'old' => '       },',
        'new' => '         },'
    ],
    [
        'old' => '       handleCheckboxChange(checkbox) {',
        'new' => '         handleCheckboxChange(checkbox) {'
    ],
    [
        'old' => '           const fileId = checkbox.dataset.fileId;',
        'new' => '             const fileId = checkbox.dataset.fileId;'
    ],
    [
        'old' => '           const fileItem = checkbox.closest(\'.file-card\');',
        'new' => '             const fileItem = checkbox.closest(\'.file-card\');'
    ],
    [
        'old' => '           if (checkbox.checked) {',
        'new' => '             if (checkbox.checked) {'
    ],
    [
        'old' => '               this.selectedFiles.add(fileId);',
        'new' => '                 this.selectedFiles.add(fileId);'
    ],
    [
        'old' => '               fileItem?.classList.add(\'selected\');',
        'new' => '                 fileItem?.classList.add(\'selected\');'
    ],
    [
        'old' => '           } else {',
        'new' => '             } else {'
    ],
    [
        'old' => '               this.selectedFiles.delete(fileId);',
        'new' => '                 this.selectedFiles.delete(fileId);'
    ],
    [
        'old' => '               fileItem?.classList.remove(\'selected\');',
        'new' => '                 fileItem?.classList.remove(\'selected\');'
    ],
    [
        'old' => '           }',
        'new' => '             }'
    ],
    [
        'old' => '           this.updateToolbar();',
        'new' => '             this.updateToolbar();'
    ],
    [
        'old' => '       },',
        'new' => '             },'
    ],
    [
        'old' => '       updateToolbar() {',
        'new' => '         updateToolbar() {'
    ],
    [
        'old' => '           const count = this.selectedFiles.size;',
        'new' => '             const count = this.selectedFiles.size;'
    ],
    [
        'old' => '           const countElement = document.querySelector(\'.selection-count\');',
        'new' => '             const countElement = document.querySelector(\'.selection-count\');'
    ],
    [
        'old' => '           if (countElement) {',
        'new' => '             if (countElement) {'
    ],
    [
        'old' => '               countElement.textContent = count;',
        'new' => '                 countElement.textContent = count;'
    ],
    [
        'old' => '           }',
        'new' => '             }'
    ],
    [
        'old' => '           this.updateToolbarVisibility();',
        'new' => '             this.updateToolbarVisibility();'
    ],
    [
        'old' => '       },',
        'new' => '             },'
    ],
    [
        'old' => '       updateToolbarVisibility() {',
        'new' => '         updateToolbarVisibility() {'
    ],
    [
        'old' => '           const toolbar = document.getElementById(\'bulkActionsToolbar\');',
        'new' => '             const toolbar = document.getElementById(\'bulkActionsToolbar\');'
    ],
    [
        'old' => '           if (toolbar) {',
        'new' => '             if (toolbar) {'
    ],
    [
        'old' => '               toolbar.classList.toggle(\'visible\', this.selectedFiles.size > 0);',
        'new' => '                 toolbar.classList.toggle(\'visible\', this.selectedFiles.size > 0);'
    ],
    [
        'old' => '           }',
        'new' => '             }'
    ],
    [
        'old' => '       },',
        'new' => '             },'
    ],
    [
        'old' => '       selectAll() {',
        'new' => '         selectAll() {'
    ],
    [
        'old' => '           const checkboxes = document.querySelectorAll(\'.file-checkbox\');',
        'new' => '             const checkboxes = document.querySelectorAll(\'.file-checkbox\');'
    ],
    [
        'old' => '           checkboxes.forEach(checkbox => {',
        'new' => '             checkboxes.forEach(checkbox => {'
    ],
    [
        'old' => '               if (!checkbox.checked) {',
        'new' => '                 if (!checkbox.checked) {'
    ],
    [
        'old' => '                   checkbox.checked = true;',
        'new' => '                     checkbox.checked = true;'
    ],
    [
        'old' => '                   this.handleCheckboxChange(checkbox);',
        'new' => '                     this.handleCheckboxChange(checkbox);'
    ],
    [
        'old' => '               }',
        'new' => '                 }'
    ],
    [
        'old' => '           });',
        'new' => '             });'
    ],
    [
        'old' => '       },',
        'new' => '             },'
    ],
    [
        'old' => '       clearSelection() {',
        'new' => '             clearSelection() {'
    ],
    [
        'old' => '           const checkboxes = document.querySelectorAll(\'.file-checkbox\');',
        'new' => '             const checkboxes = document.querySelectorAll(\'.file-checkbox\');'
    ],
    [
        'old' => '           checkboxes.forEach(checkbox => {',
        'new' => '             checkboxes.forEach(checkbox => {'
    ],
    [
        'old' => '               if (checkbox.checked) {',
        'new' => '                 if (checkbox.checked) {'
    ],
    [
        'old' => '                   checkbox.checked = false;',
        'new' => '                     checkbox.checked = false;'
    ],
    [
        'old' => '                   this.handleCheckboxChange(checkbox);',
        'new' => '                     this.handleCheckboxChange(checkbox);'
    ],
    [
        'old' => '               }',
        'new' => '                 }'
    ],
    [
        'old' => '           });',
        'new' => '             });'
    ],
    [
        'old' => '       },',
        'new' => '             },'
    ],
    [
        'old' => '       showMoveDialog() {',
        'new' => '         showMoveDialog() {'
    ],
    [
        'old' => '           if (this.selectedFiles.size === 0) {',
        'new' => '             if (this.selectedFiles.size === 0) {'
    ],
    [
        'old' => '               alert(\'请先选择要移动的文件\');',
        'new' => '                 alert(\'请先选择要移动的文件\');'
    ],
    [
        'old' => '               return;',
        'new' => '                 return;'
    ],
    [
        'old' => '           }',
        'new' => '             }'
    ],
    [
        'old' => '           // 更新文件数量显示',
        'new' => '             // 更新文件数量显示'
    ],
    [
        'old' => '           document.getElementById(\'moveFileCount\').textContent = this.selectedFiles.size;',
        'new' => '             document.getElementById(\'moveFileCount\').textContent = this.selectedFiles.size;'
    ],
    [
        'old' => '           // 重置选择框',
        'new' => '             // 重置选择框'
    ],
    [
        'old' => '           document.getElementById(\'targetMoveFolder\').value = \'\';',
        'new' => '             document.getElementById(\'targetMoveFolder\').value = \'\';'
    ],
    [
        'old' => '           // 显示对话框',
        'new' => '             // 显示对话框'
    ],
    [
        'old' => '           document.getElementById(\'moveFilesModal\').style.display = \'block\';',
        'new' => '             document.getElementById(\'moveFilesModal\').style.display = \'block\';'
    ],
    [
        'old' => '       },',
        'new' => '             },'
    ],
    [
        'old' => '       closeMoveDialog() {',
        'new' => '             closeMoveDialog() {'
    ],
    [
        'old' => '           document.getElementById(\'moveFilesModal\').style.display = \'none\';',
        'new' => '             document.getElementById(\'moveFilesModal\').style.display = \'none\';'
    ],
    [
        'old' => '       },',
        'new' => '             },'
    ],
    [
        'old' => '       showCopyDialog() {',
        'new' => '             showCopyDialog() {'
    ],
    [
        'old' => '           if (this.selectedFiles.size === 0) {',
        'new' => '             if (this.selectedFiles.size === 0) {'
    ],
    [
        'old' => '               alert(\'请先选择要复制的文件\');',
        'new' => '                 alert(\'请先选择要复制的文件\');'
    ],
    [
        'old' => '               return;',
        'new' => '                 return;'
    ],
    [
        'old' => '           }',
        'new' => '             }'
    ],
    [
        'old' => '           // 更新文件数量显示',
        'new' => '             // 更新文件数量显示'
    ],
    [
        'old' => '           document.getElementById(\'copyFileCount\').textContent = this.selectedFiles.size;',
        'new' => '             document.getElementById(\'copyFileCount\').textContent = this.selectedFiles.size;'
    ],
    [
        'old' => '           // 重置选择框',
        'new' => '             // 重置选择框'
    ],
    [
        'old' => '           document.getElementById(\'targetCopyFolder\').value = \'\';',
        'new' => '             document.getElementById(\'targetCopyFolder\').value = \'\';'
    ],
    [
        'old' => '           // 显示对话框',
        'new' => '             // 显示对话框'
    ],
    [
        'old' => '           document.getElementById(\'copyFilesModal\').style.display = \'block\';',
        'new' => '             document.getElementById(\'copyFilesModal\').style.display = \'block\';'
    ],
    [
        'old' => '       },',
        'new' => '             },'
    ],
    [
        'old' => '       closeCopyDialog() {',
        'new' => '             closeCopyDialog() {'
    ],
    [
        'old' => '           document.getElementById(\'copyFilesModal\').style.display = \'none\';',
        'new' => '             document.getElementById(\'copyFilesModal\').style.display = \'none\';'
    ],
    [
        'old' => '       },',
        'new' => '             },'
    ],
    [
        'old' => '       async downloadSelected() {',
        'new' => '         async downloadSelected() {'
    ],
    [
        'old' => '           if (this.selectedFiles.size === 0) {',
        'new' => '             if (this.selectedFiles.size === 0) {'
    ],
    [
        'old' => '               alert(\'请先选择要下载的文件\');',
        'new' => '                 alert(\'请先选择要下载的文件\');'
    ],
    [
        'old' => '               return;',
        'new' => '                 return;'
    ],
    [
        'old' => '           }',
        'new' => '             }'
    ],
    [
        'old' => '           // 获取选中的文件信息',
        'new' => '             // 获取选中的文件信息'
    ],
    [
        'old' => '           const selectedFiles = [];',
        'new' => '             const selectedFiles = [];'
    ],
    [
        'old' => '           this.selectedFiles.forEach(fileId => {',
        'new' => '             this.selectedFiles.forEach(fileId => {'
    ],
    [
        'old' => '               const fileCard = document.querySelector(`[data-file-id="${fileId}"]`);',
        'new' => '                 const fileCard = document.querySelector(`[data-file-id="${fileId}"]`);'
    ],
    [
        'old' => '               if (fileCard) {',
        'new' => '                 if (fileCard) {'
    ],
    [
        'old' => '                   const source = fileCard.dataset.source;',
        'new' => '                     const source = fileCard.dataset.source;'
    ],
    [
        'old' => '                   selectedFiles.push({ fileId, source });',
        'new' => '                     selectedFiles.push({ fileId, source });'
    ],
    [
        'old' => '               }',
        'new' => '                 }'
    ],
    [
        'old' => '           });',
        'new' => '             });'
    ],
    [
        'old' => '           // 逐个下载文件',
        'new' => '             // 逐个下载文件'
    ],
    [
        'old' => '           for (let i = 0; i < selectedFiles.length; i++) {',
        'new' => '             for (let i = 0; i < selectedFiles.length; i++) {'
    ],
    [
        'old' => '               const file = selectedFiles[i];',
        'new' => '                 const file = selectedFiles[i];'
    ],
    [
        'old' => '               setTimeout(() => {',
        'new' => '                 setTimeout(() => {'
    ],
    [
        'old' => '                   // 创建下载链接',
        'new' => '                     // 创建下载链接'
    ],
    [
        'old' => '                   const link = document.createElement(\'a\');',
        'new' => '                     const link = document.createElement(\'a\');'
    ],
    [
        'old' => '                   link.href = file.source === \'files\' ?',
        'new' => '                     link.href = file.source === \'files\' ?'
    ],
    [
        'old' => '                       `bulk_download_simple.php?file_id=${file.fileId}` :',
        'new' => '                         `bulk_download_simple.php?file_id=${file.fileId}` :'
    ],
    [
        'old' => '                       `download_folder_file.php?folder_id=<?=$folder_id?>&file_name=${encodeURIComponent(file.fileId)}`;',
        'new' => '                         `download_folder_file.php?folder_id=<?=$folder_id?>&file_name=${encodeURIComponent(file.fileId)}`;'
    ],
    [
        'old' => '                   link.download = file.fileId;',
        'new' => '                     link.download = file.fileId;'
    ],
    [
        'old' => '                   document.body.appendChild(link);',
        'new' => '                     document.body.appendChild(link);'
    ],
    [
        'old' => '                   link.click();',
        'new' => '                     link.click();'
    ],
    [
        'old' => '                   document.body.removeChild(link);',
        'new' => '                     document.body.removeChild(link);'
    ],
    [
        'old' => '               }, i * 1000); // 每秒下载一个文件',
        'new' => '                 }, i * 1000); // 每秒下载一个文件'
    ],
    [
        'old' => '           }',
        'new' => '             }'
    ],
    [
        'old' => '           alert(`将开始下载 ${selectedFiles.length} 个文件，请查看浏览器下载列表`);',
        'new' => '             alert(`将开始下载 ${selectedFiles.length} 个文件，请查看浏览器下载列表`);'
    ],
    [
        'old' => '           // 清除选择',
        'new' => '             // 清除选择'
    ],
    [
        'old' => '           setTimeout(() => {',
        'new' => '             setTimeout(() => {'
    ],
    [
        'old' => '               this.clearSelection();',
        'new' => '                 this.clearSelection();'
    ],
    [
        'old' => '           }, 1000);',
        'new' => '             }, 1000);'
    ],
    [
        'old' => '       },',
        'new' => '             },'
    ],
    [
        'old' => '       async moveSelectedFiles() {',
        'new' => '         async moveSelectedFiles() {'
    ],
    [
        'old' => '           const targetDestination = document.getElementById(\'targetMoveFolder\').value;',
        'new' => '             const targetDestination = document.getElementById(\'targetMoveFolder\').value;'
    ],
    [
        'old' => '           if (!targetDestination) {',
        'new' => '             if (!targetDestination) {'
    ],
    [
        'old' => '               alert(\'请选择目标位置\');',
        'new' => '                 alert(\'请选择目标位置\');'
    ],
    [
        'old' => '               return;',
        'new' => '                 return;'
    ],
    [
        'old' => '           }',
        'new' => '             }'
    ],
    [
        'old' => '           if (!confirm(`确认将选中的 ${this.selectedFiles.size} 个文件移动到选定的位置吗？`)) {',
        'new' => '             if (!confirm(`确认将选中的 ${this.selectedFiles.size} 个文件移动到选定的位置吗？`)) {'
    ],
    [
        'old' => '               return;',
        'new' => '                 return;'
    ],
    [
        'old' => '           }',
        'new' => '             }'
    ],
    [
        'old' => '           try {',
        'new' => '             try {'
    ],
    [
        'old' => '               // 准备移动数据，区分不同类型的文件',
        'new' => '                 // 准备移动数据，区分不同类型的文件'
    ],
    [
        'old' => '               const moveData = [];',
        'new' => '                 const moveData = [];'
    ],
    [
        'old' => '               this.selectedFiles.forEach(fileId => {',
        'new' => '                 this.selectedFiles.forEach(fileId => {'
    ],
    [
        'old' => '                   const fileCard = document.querySelector(`[data-file-id="${fileId}"]`);',
        'new' => '                     const fileCard = document.querySelector(`[data-file-id="${fileId}"]`);'
    ],
    [
        'old' => '                   if (fileCard) {',
        'new' => '                     if (fileCard) {'
    ],
    [
        'old' => '                       const source = fileCard.dataset.source;',
        'new' => '                       const source = fileCard.dataset.source;'
    ],
    [
        'old' => '                       moveData.push({',
        'new' => '                         moveData.push({'
    ],
    [
        'old' => '                           fileId,',
        'new' => '                           fileId,'
    ],
    [
        'old' => '                           source,',
        'new' => '                           source,'
    ],
    [
        'old' => '                           source_folder_id: <?=$folder_id?> // 添加源文件夹ID',
        'new' => '                           source_folder_id: <?=$folder_id?> // 添加源文件夹ID'
    ],
    [
        'old' => '                       });',
        'new' => '                         });'
    ],
    [
        'old' => '                   }',
        'new' => '                     }'
    ],
    [
        'old' => '               });',
        'new' => '             });'
    ],
    [
        'old' => '               const response = await fetch(\'move_files.php\', {',
        'new' => '                 const response = await fetch(\'move_files.php\', {'
    ],
    [
        'old' => '                   method: \'POST\',',
        'new' => '                   method: \'POST\','
    ],
    [
        'old' => '                   headers: {',
        'new' => '                   headers: {'
    ],
    [
        'old' => '                       \'Content-Type\': \'application/json\',',
        'new' => '                       \'Content-Type\': \'application/json\','
    ],
    [
        'old' => '                   },',
        'new' => '                   },'
    ],
    [
        'old' => '                   body: JSON.stringify({',
        'new' => '                   body: JSON.stringify({'
    ],
    [
        'old' => '                       files: moveData,',
        'new' => '                       files: moveData,'
    ],
    [
        'old' => '                       target_folder_id: targetDestination',
        'new' => '                       target_folder_id: targetDestination'
    ],
    [
        'old' => '                   })',
        'new' => '                   })'
    ],
    [
        'old' => '               });',
        'new' => '               });'
    ],
    [
        'old' => '               const data = await response.json();',
        'new' => '                 const data = await response.json();'
    ],
    [
        'old' => '               if (data.success) {',
        'new' => '                 if (data.success) {'
    ],
    [
        'old' => '                   alert(`成功移动 ${data.moved_count} 个文件到${data.target_type === \'folder\' ? \'文件夹\' : \'群组\'} \'${data.target_name}\'`);',
        'new' => '                   alert(`成功移动 ${data.moved_count} 个文件到${data.target_type === \'folder\' ? \'文件夹\' : \'群组\'} \'${data.target_name}\'`);'
    ],
    [
        'old' => '                   // 关闭对话框',
        'new' => '                   // 关闭对话框'
    ],
    [
        'old' => '                   this.closeMoveDialog();',
        'new' => '                   this.closeMoveDialog();'
    ],
    [
        'old' => '                   // 清除选择并刷新页面',
        'new' => '                   // 清除选择并刷新页面'
    ],
    [
        'old' => '                   this.clearSelection();',
        'new' => '                   this.clearSelection();'
    ],
    [
        'old' => '                   location.reload();',
        'new' => '                   location.reload();'
    ],
    [
        'old' => '               } else {',
        'new' => '                 } else {'
    ],
    [
        'old' => '                   throw new Error(data.error || \'移动失败\');',
        'new' => '                   throw new Error(data.error || \'移动失败\');'
    ],
    [
        'old' => '               }',
        'new' => '                 }'
    ],
    [
        'old' => '           } catch (error) {',
        'new' => '             } catch (error) {'
    ],
    [
        'old' => '               console.error(\'Move error:\', error);',
        'new' => '                 console.error(\'Move error:\', error);'
    ],
    [
        'old' => '               alert(\'移动失败: \' + error.message);',
        'new' => '                 alert(\'移动失败: \' + error.message);'
    ],
    [
        'old' => '           }',
        'new' => '             }'
    ],
    [
        'old' => '       },',
        'new' => '             },'
    ],
    [
        'old' => '       async copySelectedFiles() {',
        'new' => '         async copySelectedFiles() {'
    ],
    [
        'old' => '           const targetDestination = document.getElementById(\'targetCopyFolder\').value;',
        'new' => '             const targetDestination = document.getElementById(\'targetCopyFolder\').value;'
    ],
    [
        'old' => '           if (!targetDestination) {',
        'new' => '             if (!targetDestination) {'
    ],
    [
        'old' => '               alert(\'请选择目标位置\');',
        'new' => '                 alert(\'请选择目标位置\');'
    ],
    [
        'old' => '               return;',
        'new' => '                 return;'
    ],
    [
        'old' => '           }',
        'new' => '             }'
    ],
    [
        'old' => '           if (!confirm(`确认将选中的 ${this.selectedFiles.size} 个文件复制到选定的位置吗？`)) {',
        'new' => '             if (!confirm(`确认将选中的 ${this.selectedFiles.size} 个文件复制到选定的位置吗？`)) {'
    ],
    [
        'old' => '               return;',
        'new' => '                 return;'
    ],
    [
        'old' => '           }',
        'new' => '             }'
    ],
    [
        'old' => '           try {',
        'new' => '             try {'
    ],
    [
        'old' => '               const response = await fetch(\'copy_files.php\', {',
        'new' => '             const response = await fetch(\'copy_files.php\', {'
    ],
    [
        'old' => '                   method: \'POST\',',
        'new' => '                   method: \'POST\','
    ],
    [
        'old' => '                   headers: {',
        'new' => '                   headers: {'
    ],
    [
        'old' => '                       \'Content-Type\': \'application/json\',',
        'new' => '                       \'Content-Type\': \'application/json\','
    ],
    [
        'old' => '                   },',
        'new' => '                   },'
    ],
    [
        'old' => '                   body: JSON.stringify({',
        'new' => '                   body: JSON.stringify({'
    ],
    [
        'old' => '                       file_ids: Array.from(this.selectedFiles),',
        'new' => '                       file_ids: Array.from(this.selectedFiles),'
    ],
    [
        'old' => '                       target_folder_id: targetDestination,',
        'new' => '                       target_folder_id: targetDestination,'
    ],
    [
        'old' => '                       source_folder_id: <?=$folder_id?>',
        'new' => '                       source_folder_id: <?=$folder_id?>'
    ],
    [
        'old' => '                   })',
        'new' => '                   })'
    ],
    [
        'old' => '               });',
        'new' => '               });'
    ],
    [
        'old' => '               const data = await response.json();',
        'new' => '                 const data = await response.json();'
    ],
    [
        'old' => '               if (data.success) {',
        'new' => '                 if (data.success) {'
    ],
    [
        'old' => '                   alert(`成功复制 ${data.copied_count} 个文件到${data.target_type === \'folder\' ? \'文件夹\' : \'群组\'} \'${data.target_name}\'`);',
        'new' => '                   alert(`成功复制 ${data.copied_count} 个文件到${data.target_type === \'folder\' ? \'文件夹\' : \'群组\'} \'${data.target_name}\'`);'
    ],
    [
        'old' => '                   // 关闭对话框',
        'new' => '                   // 关闭对话框'
    ],
    [
        'old' => '                   this.closeCopyDialog();',
        'new' => '                   this.closeCopyDialog();'
    ],
    [
        'old' => '                   // 清除选择',
        'new' => '                   // 清除选择'
    ],
    [
        'old' => '                   this.clearSelection();',
        'new' => '                   this.clearSelection();'
    ],
    [
        'old' => '               } else {',
        'new' => '                 } else {'
    ],
    [
        'old' => '                   throw new Error(data.error || \'复制失败\');',
        'new' => '                 throw new Error(data.error || \'复制失败\');'
    ],
    [
        'old' => '               }',
        'new' => '                 }'
    ],
    [
        'old' => '           } catch (error) {',
        'new' => '             } catch (error);'
    ],
    [
        'old' => '               console.error(\'Copy error:\', error);',
        'new' => '                 console.error(\'Copy error:\', error);'
    ],
    [
        'old' => '               alert(\'复制失败: \' + error.message);',
        'new' => '                 alert(\'复制失败: \' + error.message);'
    ],
    [
        'old' => '           }',
        'new' => '             }'
    ],
    [
        'old' => '       },',
        'new' => '             },'
    ],
    [
        'old' => '       async deleteSelected() {',
        'new' => '         async deleteSelected() {'
    ],
    [
        'old' => '           if (this.selectedFiles.size === 0) {',
        'new' => '             if (this.selectedFiles.size === 0) {'
    ],
    [
        'old' => '               alert(\'请先选择要删除的文件\');',
        'new' => '                 alert(\'请先选择要删除的文件\');'
    ],
    [
        'old' => '               return;',
        'new' => '                 return;'
    ],
    [
        'old' => '           }',
        'new' => '             }'
    ],
    [
        'old' => '           if (!confirm(`确认删除选中的 ${this.selectedFiles.size} 个文件吗？此操作不可恢复！`)) {',
        'new' => '             if (!confirm(`确认删除选中的 ${this.selectedFiles.size} 个文件吗？此操作不可恢复！`)) {'
    ],
    [
        'old' => '               return;',
        'new' => '                 return;'
    ],
    [
        'old' => '           }',
        'new' => '             }'
    ],
    [
        'old' => '           try {',
        'new' => '             try {'
    ],
    [
        'old' => '               // 准备删除数据',
        'new' => '                 // 准备删除数据'
    ],
    [
        'old' => '               const deleteData = [];',
        'new' => '                 const deleteData = [];'
    ],
    [
        'old' => '               this.selectedFiles.forEach(fileId => {',
        'new' => '                 this.selectedFiles.forEach(fileId => {'
    ],
    [
        'old' => '                   const fileCard = document.querySelector(`[data-file-id="${fileId}"]`);',
        'new' => '                     const fileCard = document.querySelector(`[data-file-id="${fileId}"]`);'
    ],
    [
        'old' => '                   if (fileCard) {',
        'new' => '                     if (fileCard) {'
    ],
    [
        'old' => '                       const source = fileCard.dataset.source;',
        'new' => '                         const source = fileCard.dataset.source;'
    ],
    [
        'old' => '                       deleteData.push({ fileId, source });',
        'new' => '                         deleteData.push({ fileId, source });'
    ],
    [
        'old' => '                   }',
        'new' => '                     }'
    ],
    [
        'old' => '               });',
        'new' => '             });'
    ],
    [
        'old' => '               // 发送删除请求',
        'new' => '                 // 发送删除请求'
    ],
    [
        'old' => '               const response = await fetch(\'delete_folder_files.php\', {',
        'new' => '                 const response = await fetch(\'delete_folder_files.php\', {'
    ],
    [
        'old' => '                   method: \'POST\',',
        'new' => '                   method: \'POST\','
    ],
    [
        'old' => '                   headers: {',
        'new' => '                   headers: {'
    ],
    [
        'old' => '                       \'Content-Type\': \'application/json\',',
        'new' => '                       \'Content-Type\': \'application/json\','
    ],
    [
        'old' => '                   },',
        'new' => '                   },'
    ],
    [
        'old' => '                   body: JSON.stringify({',
        'new' => '                   body: JSON.stringify({'
    ],
    [
        'old' => '                       folder_id: <?=$folder_id?>,',
        'new' => '                       folder_id: <?=$folder_id?>,'
    ],
    [
        'old' => '                       files: deleteData',
        'new' => '                       files: deleteData'
    ],
    [
        'old' => '                   })',
        'new' => '                   })'
    ],
    [
        'old' => '               });',
        'new' => '               });'
    ],
    [
        'old' => '               const data = await response.json();',
        'new' => '                 const data = await response.json();'
    ],
    [
        'old' => '               if (data.success) {',
        'new' => '                 if (data.success);'
    ],
    [
        'old' => '                   alert(`成功删除 ${data.deleted_count} 个文件`);',
        'new' => '                   alert(`成功删除 ${data.deleted_count} 个文件`);'
    ],
    [
        'old' => '                   // 清除选择并刷新页面',
        'new' => '                   // 清除选择并刷新页面'
    ],
    [
        'old' => '                   this.clearSelection();',
        'new' => '                   this.clearSelection();'
    ],
    [
        'old' => '                   location.reload();',
        'new' => '                   location.reload();'
    ],
    [
        'old' => '               } else {',
        'new' => '                 } else {'
    ],
    [
        'old' => '                   throw new Error(data.error || \'删除失败\');',
        'new' => '                   throw new Error(data.error || \'删除失败\');'
    ],
    [
        'old' => '               }',
        'new' => '                 }'
    ],
    [
        'old' => '           } catch (error) {',
        'new' => '             } catch (error);'
    ],
    [
        'old' => '               console.error(\'Delete error:\', error);',
        'new' => '                 console.error(\'Delete error:\', error);'
    ],
    [
        'old' => '               alert(\'删除失败: \' + error.message);',
        'new' => '                 alert(\'删除失败: \' + error.message);'
    ],
    [
        'old' => '           }',
        'new' => '             }'
    ],
    [
        'old' => '       }',
        'new' => '         }'
    ],
    [
        'old' => '   };',
        'new' => '     };'
    ],
    [
        'old' => '   // 页面加载完成后初始化批量操作功能',
        'new' => '     // 页面加载完成后初始化批量操作功能'
    ],
    [
        'old' => '   document.addEventListener(\'DOMContentLoaded\', function() {',
        'new' => '     document.addEventListener(\'DOMContentLoaded\', function() {'
    ],
    [
        'old' => '       // 仅在管理模式下初始化批量操作功能',
        'new' => '         // 仅在管理模式下初始化批量操作功能'
    ],
    [
        'old' => '       if (<?php echo $manage_mode ? \'true\' : \'false\' ?>) {',
        'new' => '         if (<?php echo $manage_mode ? \'true\' : \'false\' ?>) {'
    ],
    [
        'old' => '           bulkActions.init();',
        'new' => '           bulkActions.init();'
    ],
    [
        'old' => '       }',
        'new' => '         }'
    ],
    [
        'old' => '   });',
        'new' => '     });'
    ]
];

// 应用修复
$fixed_count = 0;
foreach ($fixes as $fix) {
    if (strpos($content, $fix['old']) !== false) {
        $content = str_replace($fix['old'], $fix['new'], $content);
        $fixed_count++;
        echo "✅ 修复: {$fix['old']}\n";
    }
}

echo "\n🔧 总共修复了 {$fixed_count} 个问题\n";

// 写入修复后的文件
if (file_put_contents('folder_view_fixed.php', $content)) {
    echo "✅ 修复后的文件已保存为 folder_view_fixed.php\n";
    echo "📝 请将 folder_view_fixed.php 重命名为 folder_view.php 来替换原文件\n";
} else {
    echo "❌ 无法保存修复后的文件\n";
}

echo "\n🎯 修复完成！现在请测试批量删除功能。\n";
?>
