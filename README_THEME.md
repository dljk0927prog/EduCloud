# 🌙 夜视模式功能说明

## 功能概述
本系统现已支持夜视模式（深色模式）功能，用户可以在浅色模式和深色模式之间自由切换，提供更好的视觉体验和护眼效果。

## 主要特性

### 🎨 双主题模式
- **浅色模式**：明亮清晰的界面，适合白天使用
- **夜视模式**：护眼深色界面，适合夜间使用

### ⚡ 即时切换
- **设置页面**：主题和语言切换点击即可生效，无需保存按钮
- **浮动按钮**：页面右下角提供快速主题切换按钮
- **自动保存**：所有主题设置自动保存到数据库

### 🌐 多语言支持
- 支持简体中文和英文
- 语言切换立即生效，页面自动刷新

## 文件结构

### 核心文件
- `theme.css` - 主题样式定义文件
- `theme_switcher.js` - 主题切换器JavaScript类
- `get_theme.php` - 获取当前主题API
- `save_theme.php` - 保存主题设置API

### 已支持主题的页面
- ✅ `settings.php` - 设置页面（主题和语言立即生效）
- ✅ `admin_dashboard.php` - 管理员仪表板
- ✅ `dashboard.php` - 用户仪表板
- ✅ `login.php` - 登录页面
- ✅ `register.php` - 注册页面
- ✅ `all_files.php` - 所有文件页面
- ✅ `test_theme.php` - 主题测试页面
- ✅ `all_users.php` - 所有用户页面
- ✅ `all_groups.php` - 所有群组页面
- ✅ `all_user_files.php` - 所有用户文件页面
- ✅ `all_folders.php` - 所有文件夹页面
- ✅ `group_view.php` - 群组视图页面
- ✅ `folder_view.php` - 文件夹视图页面
- ✅ `index.php` - 首页
- ✅ `share.php` - 分享页面
- ✅ `view_files.php` - 文件查看页面

### 待支持主题的页面
- `group_files.php` - 群组文件页面
- `group_members.php` - 群组成员页面
- `group_folder_view.php` - 群组文件夹视图页面
- `group_folders.php` - 群组文件夹页面
- `language_settings.php` - 语言设置页面

## 使用方法

### 方法1：设置页面切换
1. 访问 `settings.php` 页面
2. 在"主题设置"部分选择浅色模式或夜视模式
3. 主题立即生效，无需保存按钮

### 方法2：快速切换按钮
1. 在任何支持主题的页面右下角找到浮动主题切换按钮
2. 点击按钮即可在浅色和深色模式间切换

### 方法3：语言切换
1. 在设置页面的"语言设置"部分选择语言
2. 语言立即切换，页面自动刷新

## 技术实现

### CSS变量系统
使用CSS自定义属性（CSS Variables）实现主题切换：
```css
:root {
    --bg-primary: #ffffff;
    --text-primary: #333;
    /* 浅色模式默认值 */
}

[data-theme="dark"] {
    --bg-primary: #1a1a1a;
    --text-primary: #ffffff;
    /* 深色模式覆盖值 */
}
```

### JavaScript主题切换器
`ThemeSwitcher` 类提供完整的主题管理功能：
- 异步加载用户主题偏好
- 动态应用主题到DOM
- 自动保存主题设置
- 管理浮动切换按钮

### 数据库存储
主题设置保存在 `settings` 表中：
```sql
CREATE TABLE settings (
    id INT PRIMARY KEY AUTO_INCREMENT,
    setting_key VARCHAR(100) UNIQUE,
    setting_value TEXT
);
```

## 如何为新页面添加主题支持

### 步骤1：PHP后端
在页面开头添加主题获取代码：
```php
<?php
// 获取当前主题设置
$current_theme = "light"; // 默认主题
$res = $conn->query("SELECT setting_value FROM settings WHERE setting_key = 'theme_mode'");
if ($res && $row = $res->fetch_assoc()) {
    $current_theme = $row['setting_value'];
}
?>
```

### 步骤2：HTML头部
在 `<head>` 中添加主题样式表：
```html
<link href="theme.css" rel="stylesheet">
```

### 步骤3：Body标签
在 `<body>` 标签上设置主题属性：
```html
<body data-theme="<?php echo $current_theme; ?>">
```

### 步骤4：JavaScript
在 `</body>` 标签前添加主题切换器：
```html
<script src="theme_switcher.js"></script>
```

## 样式覆盖

### 自定义样式
如果页面有自定义样式，可以使用CSS变量：
```css
.my-element {
    background-color: var(--bg-primary);
    color: var(--text-primary);
    border: 1px solid var(--border-color);
}
```

### 主题特定样式
使用主题选择器添加特定样式：
```css
[data-theme="dark"] .my-element {
    /* 深色模式特定样式 */
}
```

## 浏览器兼容性

- ✅ Chrome 49+
- ✅ Firefox 31+
- ✅ Safari 9.1+
- ✅ Edge 15+

## 故障排除

### 主题不生效
1. 检查是否正确引入了 `theme.css`
2. 确认 `<body>` 标签有 `data-theme` 属性
3. 检查浏览器控制台是否有JavaScript错误

### 样式不完整
1. 确保页面样式使用了CSS变量
2. 检查是否有内联样式覆盖了主题样式
3. 验证CSS选择器优先级

### 设置不保存
1. 检查数据库连接
2. 确认 `settings` 表存在
3. 查看服务器错误日志

## 版本日志

### v1.3.0 (当前版本)
- ✅ 添加 `all_users.php` 主题支持
- ✅ 添加 `all_groups.php` 主题支持
- ✅ 添加 `all_user_files.php` 主题支持
- ✅ 添加 `all_folders.php` 主题支持
- ✅ 添加 `group_view.php` 主题支持
- ✅ 添加 `folder_view.php` 主题支持
- ✅ 添加 `index.php` 主题支持
- ✅ 添加 `share.php` 主题支持
- ✅ 添加 `view_files.php` 主题支持

### v1.2.0
- ✅ 设置页面主题和语言切换立即生效
- ✅ 添加 `admin_dashboard.php` 主题支持
- ✅ 添加 `login.php` 和 `register.php` 主题支持
- ✅ 添加 `all_files.php` 主题支持

### v1.1.0
- ✅ 添加浮动主题切换按钮
- ✅ 完善主题切换器功能
- ✅ 添加主题测试页面

### v1.0.0
- ✅ 基础主题系统实现
- ✅ CSS变量定义
- ✅ 主题切换器类
- ✅ 数据库存储支持
