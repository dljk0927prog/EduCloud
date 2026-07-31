# 设置弹窗功能更新

## 概述
为 `principal_dashboard.php` 添加了设置按钮和弹窗，包含主题切换和双语言切换功能。

## 新增功能

### 1. 设置按钮
- **位置**: 顶部导航栏右侧
- **样式**: 使用 `nav-btn secondary` 类，带有⚙️图标
- **功能**: 点击打开设置弹窗

### 2. 设置弹窗
- **触发方式**: 点击设置按钮
- **关闭方式**: 
  - 点击关闭按钮
  - 点击弹窗外部区域
  - 按ESC键

### 3. 主题设置
- **浅色主题**: ☀️ 浅色模式
- **深色主题**: 🌙 深色模式
- **功能**: 
  - 实时切换主题
  - 保存到数据库
  - 本地存储备份
  - 成功通知反馈

### 4. 语言设置
- **支持语言**: 中文、英文
- **功能**: 
  - 实时切换语言
  - 保存到数据库
  - 页面自动刷新
  - 成功通知反馈

## 技术实现

### 1. HTML结构
```html
<!-- 设置按钮 -->
<button class="nav-btn secondary" onclick="openSettingsModal()">
    ⚙️ <?php echo Language::get('settings'); ?>
</button>

<!-- 设置弹窗 -->
<div id="settingsModal" class="modal-overlay">
    <div class="modal" onclick="event.stopPropagation()">
        <!-- 弹窗内容 -->
    </div>
</div>
```

### 2. CSS样式
- **弹窗样式**: 使用现有的 `.modal-overlay` 和 `.modal` 类
- **设置选项**: 新增 `.setting-section`、`.setting-option` 等样式
- **通知消息**: 新增 `.notification` 相关样式
- **响应式设计**: 支持移动端显示

### 3. JavaScript功能
```javascript
// 打开设置弹窗
function openSettingsModal()

// 主题切换
async function changeTheme(theme)

// 语言切换
async function changeLanguage(lang)

// 显示通知
function showNotification(message, type)
```

## 样式特性

### 1. 设置选项样式
- 单选按钮布局
- 悬停效果和动画
- 选中状态高亮
- 图标和文字组合

### 2. 通知系统
- 右上角弹出
- 滑入滑出动画
- 自动隐藏（3秒）
- 不同类型颜色区分

### 3. 响应式设计
- 移动端适配
- 触摸友好
- 键盘导航支持

## 语言支持

### 1. 中文
- `settings` → 设置
- `theme_settings` → 主题设置
- `language_settings` → 语言设置
- `light_theme` → 浅色主题
- `dark_theme` → 深色主题

### 2. 英文
- `settings` → Settings
- `theme_settings` → Theme Settings
- `language_settings` → Language Settings
- `light_theme` → Light Theme
- `dark_theme` → Dark Theme

## 使用方法

### 1. 打开设置
1. 点击顶部导航栏的⚙️设置按钮
2. 设置弹窗将显示

### 2. 切换主题
1. 在"主题设置"部分选择
2. 点击☀️浅色主题或🌙深色主题
3. 主题将立即切换并保存

### 3. 切换语言
1. 在"语言设置"部分选择
2. 点击🇨🇳简体中文或🇺🇸English
3. 语言将切换并刷新页面

## 文件修改

### 1. principal_dashboard.php
- 添加设置按钮到导航栏
- 添加设置弹窗HTML结构
- 添加设置弹窗CSS样式
- 添加JavaScript功能函数
- 添加事件监听器

### 2. 新增文件
- `test_settings_modal.php` - 设置弹窗测试页面

## 测试验证

### 1. 功能测试
- 设置按钮点击
- 弹窗打开/关闭
- 主题切换效果
- 语言切换效果
- 通知消息显示

### 2. 兼容性测试
- 浅色/深色主题
- 中文/英文语言
- 移动端响应式
- 键盘导航支持

## 注意事项

### 1. 依赖文件
- `theme.css` - 主题样式
- `theme_switcher.js` - 主题切换器
- `languages.php` - 语言支持
- `save_theme.php` - 主题保存API
- `change_language.php` - 语言切换API

### 2. 浏览器支持
- 现代浏览器（支持CSS变量）
- 移动端浏览器
- 键盘导航支持

### 3. 性能考虑
- 异步API调用
- 本地存储备份
- 平滑动画过渡
- 自动隐藏通知

## 后续扩展

### 1. 更多设置选项
- 字体大小调整
- 颜色主题定制
- 布局偏好设置
- 通知设置

### 2. 用户偏好
- 个性化设置
- 设置导入/导出
- 云端同步
- 多设备同步

### 3. 高级功能
- 快捷键设置
- 手势操作
- 语音控制
- AI智能推荐
