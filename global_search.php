<?php
// 全局搜索组件
if (!isset($_SESSION['user'])) {
    return; // 未登录用户不显示搜索
}
?>

<style>
.search-container {
    position: fixed;
    top: 20px;
    left: 50%;
    transform: translateX(-50%);
    z-index: 9996;
    width: 100%;
    max-width: 500px;
    padding: 0 20px;
}

.search-box {
    position: relative;
    width: 100%;
}

.search-input {
    width: 100%;
    padding: 14px 50px 14px 20px;
    border: 2px solid var(--border-color);
    border-radius: 25px;
    background: rgba(255, 255, 255, 0.95);
    backdrop-filter: blur(20px);
    color: var(--text-primary);
    font-size: 14px;
    transition: all 0.3s ease;
    font-family: 'Poppins', sans-serif;
    box-shadow: var(--shadow-medium);
}

.search-input:focus {
    outline: none;
    border-color: var(--accent-color);
    box-shadow: 0 0 0 3px rgba(var(--accent-rgb), 0.1), var(--shadow-large);
    background: rgba(255, 255, 255, 1);
}

.search-input::placeholder {
    color: var(--text-secondary);
}

.search-icon {
    position: absolute;
    right: 18px;
    top: 50%;
    transform: translateY(-50%);
    color: var(--text-secondary);
    font-size: 16px;
    pointer-events: none;
}

.search-loading {
    position: absolute;
    right: 18px;
    top: 50%;
    transform: translateY(-50%);
    width: 16px;
    height: 16px;
    border: 2px solid var(--border-color);
    border-top: 2px solid var(--accent-color);
    border-radius: 50%;
    animation: spin 1s linear infinite;
    display: none;
}

.search-results {
    position: absolute;
    top: 100%;
    left: 0;
    right: 0;
    background: var(--card-bg);
    border-radius: 16px;
    box-shadow: var(--shadow-extra);
    border: 2px solid var(--border-color);
    max-height: 400px;
    overflow-y: auto;
    margin-top: 8px;
    display: none;
    animation: slideDown 0.3s ease;
    backdrop-filter: blur(20px);
}

.search-results-header {
    padding: 15px 20px;
    border-bottom: 1px solid var(--border-color);
    font-size: 12px;
    color: var(--text-secondary);
    font-weight: 500;
    background: var(--gradient-card);
    border-radius: 16px 16px 0 0;
}

.search-result-item {
    padding: 12px 20px;
    border-bottom: 1px solid var(--border-color);
    cursor: pointer;
    transition: all 0.3s ease;
    display: flex;
    align-items: center;
    gap: 12px;
}

.search-result-item:hover {
    background: var(--bg-hover);
}

.search-result-item:last-child {
    border-bottom: none;
    border-radius: 0 0 16px 16px;
}

.search-result-icon {
    font-size: 18px;
    width: 24px;
    text-align: center;
    flex-shrink: 0;
}

.search-result-content {
    flex: 1;
    min-width: 0;
}

.search-result-title {
    font-weight: 500;
    color: var(--text-primary);
    font-size: 14px;
    margin-bottom: 2px;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
}

.search-result-description {
    font-size: 12px;
    color: var(--text-secondary);
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
}

.search-no-results {
    padding: 30px 20px;
    text-align: center;
    color: var(--text-secondary);
}

.search-no-results-icon {
    font-size: 32px;
    margin-bottom: 10px;
    opacity: 0.5;
}

.search-type-filter {
    display: flex;
    gap: 5px;
    padding: 10px 15px;
    border-bottom: 1px solid var(--border-color);
    background: var(--gradient-card);
}

.search-type-btn {
    padding: 4px 8px;
    border: 1px solid var(--border-color);
    border-radius: 6px;
    background: transparent;
    color: var(--text-secondary);
    font-size: 11px;
    cursor: pointer;
    transition: all 0.3s ease;
    font-family: inherit;
}

.search-type-btn.active {
    background: var(--accent-color);
    color: var(--button-text);
    border-color: var(--accent-color);
}

.search-type-btn:hover {
    background: var(--bg-hover);
}

.search-shortcut {
    position: absolute;
    right: 60px;
    top: 50%;
    transform: translateY(-50%);
    font-size: 11px;
    color: var(--text-secondary);
    background: var(--bg-secondary);
    padding: 2px 6px;
    border-radius: 4px;
    border: 1px solid var(--border-color);
    pointer-events: none;
}

/* 动画 */
@keyframes slideDown {
    from {
        opacity: 0;
        transform: translateY(-10px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

@keyframes spin {
    0% { transform: translateY(-50%) rotate(0deg); }
    100% { transform: translateY(-50%) rotate(360deg); }
}

/* 深色模式 */
[data-theme="dark"] .search-input {
    background: rgba(42, 42, 42, 0.95);
    border-color: #404040;
}

[data-theme="dark"] .search-input:focus {
    background: rgba(42, 42, 42, 1);
}

[data-theme="dark"] .search-results {
    background: linear-gradient(135deg, #2a2a2a, #1f1f1f);
    border: 2px solid #404040;
    box-shadow: 0 20px 60px rgba(0, 0, 0, 0.8),
                0 0 0 1px rgba(255, 255, 255, 0.1);
}

[data-theme="dark"] .search-results-header {
    background: linear-gradient(135deg, #333333, #262626);
}

[data-theme="dark"] .search-type-filter {
    background: linear-gradient(135deg, #333333, #262626);
}

/* 响应式设计 */
@media (max-width: 768px) {
    .search-container {
        max-width: calc(100% - 40px);
        padding: 0 20px;
    }
    
    .search-input {
        padding: 12px 45px 12px 16px;
        font-size: 14px;
    }
    
    .search-shortcut {
        display: none;
    }
}

@media (max-width: 480px) {
    .search-container {
        max-width: calc(100% - 20px);
        padding: 0 10px;
    }
}
</style>

<div class="search-container">
    <div class="search-box">
        <input type="text" 
               class="search-input" 
               id="globalSearchInput" 
               placeholder="🔍 搜索文件、群组、用户..." 
               autocomplete="off">
        <span class="search-shortcut">Ctrl+K</span>
        <span class="search-icon" id="searchIcon">🔍</span>
        <div class="search-loading" id="searchLoading"></div>
        
        <div class="search-results" id="searchResults">
            <div class="search-type-filter">
                <button class="search-type-btn active" data-type="all">全部</button>
                <button class="search-type-btn" data-type="files">文件</button>
                <button class="search-type-btn" data-type="groups">群组</button>
                <button class="search-type-btn" data-type="folders">文件夹</button>
                <?php if ($_SESSION['user']['role'] === 'admin'): ?>
                <button class="search-type-btn" data-type="users">用户</button>
                <?php endif; ?>
            </div>
            <div class="search-results-header" id="searchResultsHeader">
                搜索结果
            </div>
            <div id="searchResultsList">
                <!-- 搜索结果将在这里显示 -->
            </div>
        </div>
    </div>
</div>

<script>
class GlobalSearch {
    constructor() {
        this.searchInput = document.getElementById('globalSearchInput');
        this.searchResults = document.getElementById('searchResults');
        this.searchResultsList = document.getElementById('searchResultsList');
        this.searchResultsHeader = document.getElementById('searchResultsHeader');
        this.searchIcon = document.getElementById('searchIcon');
        this.searchLoading = document.getElementById('searchLoading');
        this.typeButtons = document.querySelectorAll('.search-type-btn');
        
        this.currentType = 'all';
        this.searchTimeout = null;
        this.isSearching = false;
        
        this.init();
    }
    
    init() {
        // 搜索输入事件
        this.searchInput.addEventListener('input', (e) => {
            this.handleSearch(e.target.value);
        });
        
        // 聚焦显示结果
        this.searchInput.addEventListener('focus', () => {
            if (this.searchInput.value.trim()) {
                this.showResults();
            }
        });
        
        // 键盘快捷键
        document.addEventListener('keydown', (e) => {
            if ((e.ctrlKey || e.metaKey) && e.key === 'k') {
                e.preventDefault();
                this.searchInput.focus();
            }
            
            if (e.key === 'Escape') {
                this.hideResults();
                this.searchInput.blur();
            }
        });
        
        // 类型筛选按钮
        this.typeButtons.forEach(btn => {
            btn.addEventListener('click', () => {
                this.setActiveType(btn.dataset.type);
                if (this.searchInput.value.trim()) {
                    this.performSearch(this.searchInput.value.trim());
                }
            });
        });
        
        // 点击外部关闭
        document.addEventListener('click', (e) => {
            if (!e.target.closest('.search-container')) {
                this.hideResults();
            }
        });
    }
    
    handleSearch(query) {
        clearTimeout(this.searchTimeout);
        
        if (!query.trim()) {
            this.hideResults();
            return;
        }
        
        this.searchTimeout = setTimeout(() => {
            this.performSearch(query.trim());
        }, 300); // 防抖延迟
    }
    
    async performSearch(query) {
        if (this.isSearching) return;
        
        this.isSearching = true;
        this.showLoading();
        
        try {
            const response = await fetch(`search_api.php?q=${encodeURIComponent(query)}&type=${this.currentType}&limit=10`);
            const data = await response.json();
            
            if (data.error) {
                throw new Error(data.error);
            }
            
            this.displayResults(data.results, query);
            
        } catch (error) {
            console.error('Search error:', error);
            this.displayError('搜索失败，请重试');
        } finally {
            this.isSearching = false;
            this.hideLoading();
        }
    }
    
    displayResults(results, query) {
        this.searchResultsHeader.textContent = `找到 ${results.length} 个结果`;
        
        if (results.length === 0) {
            this.searchResultsList.innerHTML = `
                <div class="search-no-results">
                    <div class="search-no-results-icon">🔍</div>
                    <div>未找到相关内容</div>
                </div>
            `;
        } else {
            this.searchResultsList.innerHTML = results.map(result => `
                <div class="search-result-item" onclick="window.location.href='${result.action_url}'">
                    <span class="search-result-icon">${result.icon}</span>
                    <div class="search-result-content">
                        <div class="search-result-title">${this.highlightQuery(result.title, query)}</div>
                        <div class="search-result-description">${result.description}</div>
                    </div>
                </div>
            `).join('');
        }
        
        this.showResults();
    }
    
    displayError(message) {
        this.searchResultsList.innerHTML = `
            <div class="search-no-results">
                <div class="search-no-results-icon">❌</div>
                <div>${message}</div>
            </div>
        `;
        this.showResults();
    }
    
    highlightQuery(text, query) {
        const regex = new RegExp(`(${query.replace(/[.*+?^${}()|[\]\\]/g, '\\$&')})`, 'gi');
        return text.replace(regex, '<strong style="color: var(--accent-color); background: rgba(var(--accent-rgb), 0.1); padding: 1px 2px; border-radius: 2px;">$1</strong>');
    }
    
    setActiveType(type) {
        this.currentType = type;
        this.typeButtons.forEach(btn => {
            btn.classList.toggle('active', btn.dataset.type === type);
        });
    }
    
    showResults() {
        this.searchResults.style.display = 'block';
    }
    
    hideResults() {
        this.searchResults.style.display = 'none';
    }
    
    showLoading() {
        this.searchIcon.style.display = 'none';
        this.searchLoading.style.display = 'block';
    }
    
    hideLoading() {
        this.searchIcon.style.display = 'block';
        this.searchLoading.style.display = 'none';
    }
}

// 初始化搜索功能
document.addEventListener('DOMContentLoaded', function() {
    new GlobalSearch();
});
</script>
