# 用户设置页面语言和主题切换功能更新

## 概述
根据用户需求，为 `user_settings.php` 添加了语言切换功能，并优化了主题切换功能，现在两个功能都是点击后立即生效，无需额外的提交按钮。

## 新增功能

### 1. 语言切换功能
- **支持语言**: 中文 (🇨🇳) 和 English (🇺🇸)
- **切换方式**: 点击语言选项即可立即切换
- **存储方式**: 使用 session 和 cookie 保存语言偏好
- **页面刷新**: 语言切换后自动刷新页面以应用新语言

### 2. 主题切换优化
- **切换方式**: 点击主题选项即可立即切换
- **实时更新**: 无需页面刷新，主题立即生效
- **视觉反馈**: 选中状态和悬停效果

## 修改内容

### 1. user_settings.php 主要更新

#### HTML结构更新
- 移除了主题设置的表单包装
- 添加了语言设置部分
- 主题和语言选项都使用 `data-*` 属性存储值

```php
<!-- 主题设置 -->
<div class="section">
    <h2>🎨 主题设置</h2>
    <div class="form-group">
        <label>选择主题</label>
        <div class="theme-preview">
            <label class="theme-option light <?php echo $current_theme === 'light' ? 'selected' : ''; ?>" data-theme="light">
                <div class="theme-icon">☀️</div>
                <div>浅色主题</div>
            </label>
            
            <label class="theme-option dark <?php echo $current_theme === 'dark' ? 'selected' : ''; ?>" data-theme="dark">
                <div class="theme-icon">🌙</div>
                <div>深色主题</div>
            </label>
        </div>
    </div>
</div>

<!-- 语言设置 -->
<div class="section">
    <h2>🌐 语言设置</h2>
    <div class="form-group">
        <label>选择语言</label>
        <div class="language-preview">
            <label class="language-option <?php echo $current_language === 'zh' ? 'selected' : ''; ?>" data-language="zh">
                <div class="language-icon">🇨🇳</div>
                <div>中文</div>
            </label>
            
            <label class="language-option <?php echo $current_language === 'en' ? 'selected' : ''; ?>" data-language="en">
                <div class="language-icon">🇺🇸</div>
                <div>English</div>
            </label>
        </div>
    </div>
</div>
```

#### CSS样式新增
- 为语言选项添加了完整的样式
- 与主题选项保持一致的视觉风格

```css
/* 语言选项样式 */
.language-preview {
    display: flex;
    gap: 20px;
    margin-top: 15px;
}

.language-option {
    flex: 1;
    padding: 20px;
    border-radius: 12px;
    text-align: center;
    cursor: pointer;
    border: 2px solid transparent;
    transition: all 0.3s ease;
    background: var(--bg-secondary);
    color: var(--text-primary);
}

.language-option:hover {
    transform: translateY(-3px);
    box-shadow: 0 8px 25px rgba(0, 0, 0, 0.15);
}

.language-option.selected {
    border-color: var(--accent-color);
    box-shadow: 0 0 0 3px rgba(78, 154, 241, 0.2);
}

.language-option .language-icon {
    font-size: 2em;
    margin-bottom: 10px;
}
```

#### JavaScript功能实现
- 主题切换：点击后立即通过AJAX更新数据库和页面
- 语言切换：点击后立即通过AJAX更新session，然后刷新页面
- 消息提示：操作成功或失败时显示相应的提示信息

```javascript
// 主题选择交互 - 点击后立即切换
document.querySelectorAll('.theme-option').forEach(option => {
    option.addEventListener('click', function() {
        const theme = this.getAttribute('data-theme');
        
        // 移除其他选项的选中状态
        document.querySelectorAll('.theme-option').forEach(opt => opt.classList.remove('selected'));
        // 添加当前选项的选中状态
        this.classList.add('selected');
        
        // 立即切换主题
        switchTheme(theme);
    });
});

// 语言选择交互 - 点击后立即切换
document.querySelectorAll('.language-option').forEach(option => {
    option.addEventListener('click', function() {
        const language = this.getAttribute('data-language');
        
        // 移除其他选项的选中状态
        document.querySelectorAll('.language-option').forEach(opt => opt.classList.remove('selected'));
        // 添加当前选项的选中状态
        this.classList.add('selected');
        
        // 立即切换语言
        switchLanguage(language);
    });
});
```

### 2. update_settings.php 更新

#### 新增功能
- 支持AJAX主题更新请求
- 返回JSON格式的响应
- 保持向后兼容性

```php
// 处理主题更新
if (isset($_POST['change_theme'])) {
    $new_theme = $_POST['theme'] ?? '';
    $valid_themes = ['light', 'dark'];
    
    if (in_array($new_theme, $valid_themes)) {
        $stmt = $conn->prepare("REPLACE INTO settings (setting_key, setting_value) VALUES ('theme_mode', ?)");
        $stmt->bind_param("s", $new_theme);
        
        if ($stmt->execute()) {
            $stmt->close();
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['success' => true, 'message' => '主题更新成功']);
            exit();
        } else {
            $stmt->close();
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['success' => false, 'message' => '主题更新失败：' . $stmt->error]);
            exit();
        }
    } else {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['success' => false, 'message' => '无效的主题值']);
        exit();
    }
}
```

## 技术实现

### 1. 主题切换流程
1. 用户点击主题选项
2. JavaScript捕获点击事件
3. 发送AJAX请求到 `update_settings.php`
4. 更新数据库中的主题设置
5. 立即更新页面的 `data-theme` 属性
6. 显示成功消息

### 2. 语言切换流程
1. 用户点击语言选项
2. JavaScript捕获点击事件
3. 发送AJAX请求到 `change_language.php`
4. 更新session和cookie中的语言设置
5. 显示成功消息
6. 延迟1秒后自动刷新页面

### 3. 消息提示系统
- 动态创建消息元素
- 自动插入到页面顶部
- 3秒后自动消失
- 支持成功和错误两种状态

## 用户体验优化

### 1. 即时反馈
- 点击后立即看到选中状态变化
- 操作结果立即显示提示消息
- 主题切换无需页面刷新

### 2. 视觉一致性
- 主题和语言选项使用相同的样式
- 悬停和选中效果保持一致
- 图标和文字布局统一

### 3. 操作简化
- 移除了不必要的提交按钮
- 一次点击完成所有操作
- 减少了用户的操作步骤

## 响应式设计

### 移动端适配
- 在小屏幕设备上，选项垂直排列
- 触摸友好的点击区域
- 保持视觉效果的完整性

```css
@media (max-width: 768px) {
    .theme-preview,
    .language-preview {
        flex-direction: column;
    }
}
```

## 测试建议

### 1. 功能测试
- [ ] 主题切换立即生效
- [ ] 语言切换后页面刷新
- [ ] 选中状态正确显示
- [ ] 消息提示正常显示

### 2. 兼容性测试
- [ ] 不同浏览器正常工作
- [ ] 移动设备触摸正常
- [ ] 深色/浅色主题切换

### 3. 错误处理测试
- [ ] 网络错误时的提示
- [ ] 无效数据时的处理
- [ ] 未登录状态的检查

## 总结

通过这次更新，我们实现了：

1. **语言切换功能**: 支持中英文切换，点击即生效
2. **主题切换优化**: 点击后立即切换，无需额外按钮
3. **即时反馈**: 操作结果立即显示，用户体验更佳
4. **代码优化**: 使用AJAX异步处理，提高响应速度
5. **向后兼容**: 保持原有功能的正常工作

这些改进让用户设置页面更加直观和易用，用户可以快速切换语言和主题，获得更好的个性化体验。
