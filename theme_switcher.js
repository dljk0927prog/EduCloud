// 主题切换器
class ThemeSwitcher {
    constructor() {
        this.currentTheme = 'light';
        this.init();
    }

    // 初始化主题
    async init() {
        await this.loadTheme();
        this.applyTheme();
        this.setupThemeToggle();
    }

    // 从数据库加载主题设置
    async loadTheme() {
        try {
            const response = await fetch('get_theme.php');
            if (response.ok) {
                const data = await response.json();
                this.currentTheme = data.theme || 'light';
            }
        } catch (error) {
            console.log('无法加载主题设置，使用默认主题');
            this.currentTheme = 'light';
        }
    }

    // 应用主题
    applyTheme() {
        document.documentElement.setAttribute('data-theme', this.currentTheme);
        document.body.setAttribute('data-theme', this.currentTheme);
        
        // 保存到本地存储作为备用
        localStorage.setItem('theme', this.currentTheme);
        
        // 更新页面标题图标
        this.updateFavicon();
    }

    // 切换主题
    toggleTheme() {
        this.currentTheme = this.currentTheme === 'light' ? 'dark' : 'light';
        this.applyTheme();
        this.saveTheme();
    }

    // 设置主题
    setTheme(theme) {
        if (['light', 'dark'].includes(theme)) {
            this.currentTheme = theme;
            this.applyTheme();
            this.saveTheme();
        }
    }

    // 保存主题到数据库
    async saveTheme() {
        try {
            const response = await fetch('save_theme.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({ theme: this.currentTheme })
            });
            
            if (!response.ok) {
                console.log('主题保存失败');
            }
        } catch (error) {
            console.log('主题保存出错:', error);
        }
    }

    // 设置主题切换按钮 - 已禁用，只允许在设置中调整
    setupThemeToggle() {
        // 注释掉自动创建主题切换按钮的功能
        // 用户只能在设置页面中调整主题
        /*
        // 查找现有的主题切换按钮
        let toggleBtn = document.getElementById('theme-toggle');
        
        if (!toggleBtn) {
            // 如果没有找到，创建一个
            toggleBtn = document.createElement('button');
            toggleBtn.id = 'theme-toggle';
            toggleBtn.className = 'theme-toggle-btn';
            toggleBtn.innerHTML = this.currentTheme === 'light' ? '🌙' : '☀️';
            toggleBtn.title = this.currentTheme === 'light' ? '切换到夜视模式' : '切换到浅色模式';
            
            // 添加到页面
            const header = document.querySelector('header') || document.querySelector('.header') || document.body;
            header.appendChild(toggleBtn);
        }

        // 添加点击事件
        toggleBtn.addEventListener('click', () => {
            this.toggleTheme();
            toggleBtn.innerHTML = this.currentTheme === 'light' ? '🌙' : '☀️';
            toggleBtn.title = this.currentTheme === 'light' ? '切换到夜视模式' : '切换到浅色模式';
        });
        */
    }

    // 更新页面图标
    updateFavicon() {
        const favicon = document.querySelector('link[rel="icon"]') || document.querySelector('link[rel="shortcut icon"]');
        if (favicon) {
            if (this.currentTheme === 'dark') {
                favicon.href = 'data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100"><text y=".9em" font-size="90">🌙</text></svg>';
            } else {
                favicon.href = 'data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100"><text y=".9em" font-size="90">☀️</text></svg>';
            }
        }
    }

    // 获取当前主题
    getCurrentTheme() {
        return this.currentTheme;
    }

    // 检查是否为深色主题
    isDarkTheme() {
        return this.currentTheme === 'dark';
    }
}

// 自动初始化主题切换器
document.addEventListener('DOMContentLoaded', () => {
    window.themeSwitcher = new ThemeSwitcher();
});

// 导出供其他脚本使用
if (typeof module !== 'undefined' && module.exports) {
    module.exports = ThemeSwitcher;
}
