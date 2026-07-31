/**
 * 批量下载功能组件
 */
class BulkDownloader {
    constructor(options = {}) {
        this.selectedFiles = new Set();
        this.options = {
            containerSelector: options.containerSelector || '.file-container',
            checkboxClass: options.checkboxClass || 'file-checkbox',
            fileItemClass: options.fileItemClass || 'file-item',
            toolbarId: options.toolbarId || 'bulkDownloadToolbar',
            downloadType: options.downloadType || 'files',
            ...options
        };
        
        this.init();
    }
    
    init() {
        this.createToolbar();
        this.attachEventListeners();
        this.updateToolbarVisibility();
    }
    
    createToolbar() {
        // 检查是否已存在工具栏
        if (document.getElementById(this.options.toolbarId)) {
            return;
        }
        
        const toolbar = document.createElement('div');
        toolbar.id = this.options.toolbarId;
        toolbar.className = 'bulk-download-toolbar';
        toolbar.innerHTML = `
            <div class="toolbar-content">
                <div class="selection-info">
                    <span class="selection-count">0</span> 个文件已选择
                </div>
                <div class="toolbar-actions">
                    <button class="toolbar-btn select-all-btn" onclick="bulkDownloader.selectAll()">
                        <span>☑️</span>
                        <span>全选</span>
                    </button>
                    <button class="toolbar-btn clear-selection-btn" onclick="bulkDownloader.clearSelection()">
                        <span>❌</span>
                        <span>清除选择</span>
                    </button>
                    <button class="toolbar-btn download-btn" onclick="bulkDownloader.downloadSelected()">
                        <span>📥</span>
                        <span>下载选中</span>
                    </button>
                </div>
            </div>
        `;
        
        // 添加样式
        if (!document.getElementById('bulkDownloadStyles')) {
            const styles = document.createElement('style');
            styles.id = 'bulkDownloadStyles';
            styles.textContent = this.getToolbarStyles();
            document.head.appendChild(styles);
        }
        
        // 插入到页面中
        const container = document.querySelector(this.options.containerSelector);
        if (container) {
            container.parentNode.insertBefore(toolbar, container);
        } else {
            document.body.appendChild(toolbar);
        }
    }
    
    getToolbarStyles() {
        return `
            .bulk-download-toolbar {
                position: fixed;
                bottom: 20px;
                left: 50%;
                transform: translateX(-50%);
                background: var(--card-bg);
                border-radius: 16px;
                box-shadow: var(--shadow-extra);
                border: 2px solid var(--border-color);
                padding: 15px 25px;
                z-index: 9995;
                display: none;
                animation: slideUpFade 0.3s ease;
                backdrop-filter: blur(20px);
                max-width: 90vw;
            }
            
            .bulk-download-toolbar.visible {
                display: block;
            }
            
            .toolbar-content {
                display: flex;
                align-items: center;
                gap: 20px;
                flex-wrap: wrap;
            }
            
            .selection-info {
                font-size: 14px;
                font-weight: 500;
                color: var(--text-primary);
            }
            
            .selection-count {
                color: var(--accent-color);
                font-weight: 600;
            }
            
            .toolbar-actions {
                display: flex;
                gap: 10px;
                flex-wrap: wrap;
            }
            
            .toolbar-btn {
                background: var(--gradient-secondary);
                color: var(--button-text);
                border: none;
                border-radius: 10px;
                padding: 8px 16px;
                font-size: 13px;
                font-weight: 500;
                cursor: pointer;
                transition: all 0.3s ease;
                display: flex;
                align-items: center;
                gap: 6px;
                font-family: inherit;
            }
            
            .toolbar-btn:hover {
                transform: translateY(-2px);
                box-shadow: var(--shadow-medium);
            }
            
            .download-btn {
                background: var(--gradient-primary);
            }
            
            .clear-selection-btn {
                background: var(--gradient-danger);
            }
            
            .file-checkbox {
                width: 16px;
                height: 16px;
                cursor: pointer;
                margin-right: 8px;
                accent-color: var(--accent-color);
            }
            
            .file-item.selected {
                background: rgba(var(--accent-rgb), 0.1) !important;
                border: 2px solid var(--accent-color) !important;
            }
            
            @keyframes slideUpFade {
                from {
                    opacity: 0;
                    transform: translateX(-50%) translateY(20px);
                }
                to {
                    opacity: 1;
                    transform: translateX(-50%) translateY(0);
                }
            }
            
            /* 深色模式 */
            [data-theme="dark"] .bulk-download-toolbar {
                background: linear-gradient(135deg, #2a2a2a, #1f1f1f);
                border: 2px solid #404040;
                box-shadow: 0 20px 60px rgba(0, 0, 0, 0.8),
                            0 0 0 1px rgba(255, 255, 255, 0.1);
            }
            
            /* 响应式设计 */
            @media (max-width: 768px) {
                .bulk-download-toolbar {
                    bottom: 15px;
                    left: 15px;
                    right: 15px;
                    transform: none;
                    padding: 12px 15px;
                }
                
                .toolbar-content {
                    flex-direction: column;
                    gap: 12px;
                    text-align: center;
                }
                
                .toolbar-actions {
                    justify-content: center;
                }
                
                .toolbar-btn {
                    padding: 10px 16px;
                    font-size: 14px;
                }
            }
            
            @media (max-width: 480px) {
                .toolbar-btn span:last-child {
                    display: none;
                }
                
                .toolbar-btn {
                    padding: 8px 12px;
                }
            }
        `;
    }
    
    attachEventListeners() {
        // 监听复选框变化
        document.addEventListener('change', (e) => {
            if (e.target.classList.contains(this.options.checkboxClass)) {
                this.handleCheckboxChange(e.target);
            }
        });
        
        // 监听文件项点击
        document.addEventListener('click', (e) => {
            const fileItem = e.target.closest(`.${this.options.fileItemClass}`);
            if (fileItem && !e.target.matches('a, button, input, .action-btn')) {
                const checkbox = fileItem.querySelector(`.${this.options.checkboxClass}`);
                if (checkbox) {
                    checkbox.checked = !checkbox.checked;
                    this.handleCheckboxChange(checkbox);
                }
            }
        });
    }
    
    handleCheckboxChange(checkbox) {
        const fileId = checkbox.dataset.fileId;
        const fileItem = checkbox.closest(`.${this.options.fileItemClass}`);
        
        if (checkbox.checked) {
            this.selectedFiles.add(fileId);
            fileItem?.classList.add('selected');
        } else {
            this.selectedFiles.delete(fileId);
            fileItem?.classList.remove('selected');
        }
        
        this.updateToolbar();
    }
    
    updateToolbar() {
        const count = this.selectedFiles.size;
        const countElement = document.querySelector('.selection-count');
        
        if (countElement) {
            countElement.textContent = count;
        }
        
        this.updateToolbarVisibility();
    }
    
    updateToolbarVisibility() {
        const toolbar = document.getElementById(this.options.toolbarId);
        if (toolbar) {
            toolbar.classList.toggle('visible', this.selectedFiles.size > 0);
        }
    }
    
    selectAll() {
        const checkboxes = document.querySelectorAll(`.${this.options.checkboxClass}`);
        checkboxes.forEach(checkbox => {
            if (!checkbox.checked) {
                checkbox.checked = true;
                this.handleCheckboxChange(checkbox);
            }
        });
    }
    
    clearSelection() {
        const checkboxes = document.querySelectorAll(`.${this.options.checkboxClass}`);
        checkboxes.forEach(checkbox => {
            if (checkbox.checked) {
                checkbox.checked = false;
                this.handleCheckboxChange(checkbox);
            }
        });
    }
    
    async downloadSelected() {
        if (this.selectedFiles.size === 0) {
            alert('请先选择要下载的文件');
            return;
        }
        
        const downloadBtn = document.querySelector('.download-btn');
        const originalText = downloadBtn.innerHTML;
        
        try {
            // 显示加载状态
            downloadBtn.innerHTML = '<span>⏳</span><span>准备下载...</span>';
            downloadBtn.disabled = true;
            
            const response = await fetch('bulk_download.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    file_ids: Array.from(this.selectedFiles),
                    type: this.options.downloadType
                })
            });
            
            const data = await response.json();
            
            if (data.success) {
                // 创建下载链接
                const link = document.createElement('a');
                link.href = `bulk_download.php?file=${data.download_url}`;
                link.download = data.download_url;
                document.body.appendChild(link);
                link.click();
                document.body.removeChild(link);
                
                // 显示成功消息
                this.showMessage('下载已开始，请查看浏览器下载列表', 'success');
                
                // 清除选择
                setTimeout(() => {
                    this.clearSelection();
                }, 1000);
                
            } else {
                throw new Error(data.error || '下载失败');
            }
            
        } catch (error) {
            console.error('Download error:', error);
            this.showMessage('下载失败: ' + error.message, 'error');
        } finally {
            // 恢复按钮状态
            downloadBtn.innerHTML = originalText;
            downloadBtn.disabled = false;
        }
    }
    
    showMessage(message, type = 'info') {
        // 创建消息提示
        const messageEl = document.createElement('div');
        messageEl.className = `download-message ${type}`;
        messageEl.textContent = message;
        messageEl.style.cssText = `
            position: fixed;
            top: 20px;
            right: 20px;
            background: ${type === 'success' ? 'var(--success-color)' : 'var(--danger-color)'};
            color: white;
            padding: 12px 20px;
            border-radius: 8px;
            box-shadow: var(--shadow-large);
            z-index: 10000;
            animation: slideInRight 0.3s ease;
        `;
        
        document.body.appendChild(messageEl);
        
        // 3秒后自动移除
        setTimeout(() => {
            messageEl.style.animation = 'slideOutRight 0.3s ease';
            setTimeout(() => {
                if (messageEl.parentNode) {
                    messageEl.parentNode.removeChild(messageEl);
                }
            }, 300);
        }, 3000);
    }
    
    // 添加复选框到文件项
    addCheckboxToFileItems() {
        const fileItems = document.querySelectorAll(`.${this.options.fileItemClass}`);
        fileItems.forEach(item => {
            if (!item.querySelector(`.${this.options.checkboxClass}`)) {
                const fileId = item.dataset.fileId || item.querySelector('[data-file-id]')?.dataset.fileId;
                if (fileId) {
                    const checkbox = document.createElement('input');
                    checkbox.type = 'checkbox';
                    checkbox.className = this.options.checkboxClass;
                    checkbox.dataset.fileId = fileId;
                    
                    // 插入到文件项的开头
                    item.insertBefore(checkbox, item.firstChild);
                }
            }
        });
    }
}

// 创建全局实例
let bulkDownloader = null;

// 初始化函数
function initBulkDownloader(options = {}) {
    if (bulkDownloader) {
        bulkDownloader = null;
    }
    
    bulkDownloader = new BulkDownloader(options);
    
    // 为现有文件项添加复选框
    setTimeout(() => {
        bulkDownloader.addCheckboxToFileItems();
    }, 100);
    
    return bulkDownloader;
}

// 添加样式动画
const animationStyles = document.createElement('style');
animationStyles.textContent = `
    @keyframes slideInRight {
        from { opacity: 0; transform: translateX(100%); }
        to { opacity: 1; transform: translateX(0); }
    }
    
    @keyframes slideOutRight {
        from { opacity: 1; transform: translateX(0); }
        to { opacity: 0; transform: translateX(100%); }
    }
`;
document.head.appendChild(animationStyles);

// 导出供外部使用
window.BulkDownloader = BulkDownloader;
window.initBulkDownloader = initBulkDownloader;
