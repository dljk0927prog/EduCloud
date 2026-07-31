# 🐛 调试模式使用说明

## 概述

本系统已集成完整的调试功能，可以帮助您诊断和解决各种问题，特别是批量删除功能的问题。

## 🚀 快速开始

### 1. 访问调试页面

- **调试测试页面**: `debug_test.php` - 测试各种调试功能
- **日志查看器**: `debug_log_viewer.php` - 实时查看和分析调试日志
- **调试配置**: `debug_config.php` - 配置调试选项

### 2. 开启调试模式

调试模式已经默认开启，您可以通过以下方式确认：

```php
// 在 debug_config.php 中
define('DEBUG_MODE', true);  // 总开关
define('DEBUG_DISPLAY_ERRORS', true);  // 显示PHP错误
```

## 📋 调试功能详解

### 1. PHP调试功能

#### 错误报告
- 自动显示所有PHP错误和警告
- 错误信息会同时记录到日志文件
- 支持自定义错误处理

#### 日志记录
- 自动记录页面访问信息
- 记录数据库查询和参数
- 记录文件操作和API调用
- 记录用户操作和会话信息

#### 性能监控
- 监控数据库查询执行时间
- 监控API响应时间
- 监控文件操作性能

### 2. JavaScript调试功能

#### 控制台日志
- 详细的批量操作日志
- 文件选择状态跟踪
- 操作执行过程记录

#### 可视化调试信息
- 右上角实时显示调试信息
- 操作状态和结果反馈
- 错误和警告信息突出显示

### 3. 日志管理

#### 日志文件
- 位置: `debug.log`
- 格式: `[时间] [级别] 消息 - 数据`
- 级别: ERROR, WARNING, INFO, ALL

#### 日志查看器功能
- 实时日志监控
- 按级别分类查看
- 搜索和过滤功能
- 自动刷新选项
- 日志下载和清空

## 🔍 问题诊断指南

### 批量删除问题诊断

#### 1. 检查JavaScript状态
访问 `debug_test.php` 并点击"检查folder_view.php"按钮，查看：
- bulkActions对象是否正确初始化
- 文件选择状态
- 事件绑定情况

#### 2. 检查控制台日志
按F12打开开发者工具，查看控制台：
- 是否有JavaScript错误
- 批量操作日志输出
- 网络请求状态

#### 3. 检查调试日志
访问 `debug_log_viewer.php` 查看：
- 错误日志标签页
- 用户操作记录
- 文件操作日志

#### 4. 检查网络请求
在开发者工具的Network标签页：
- 查看delete_folder_files.php的请求
- 检查请求参数和响应
- 确认请求是否发送

### 常见问题排查

#### 问题1: 批量删除没有反应
**排查步骤:**
1. 检查是否在"管理模式"
2. 确认文件是否被选中
3. 查看控制台是否有错误
4. 检查调试日志中的错误信息

#### 问题2: 文件选择状态异常
**排查步骤:**
1. 检查复选框的data-file-id属性
2. 确认bulkActions.selectedFiles状态
3. 查看handleCheckboxChange函数执行

#### 问题3: 网络请求失败
**排查步骤:**
1. 检查delete_folder_files.php是否存在
2. 确认文件权限和路径
3. 查看PHP错误日志
4. 检查数据库连接状态

## 🛠️ 调试工具使用

### 1. 调试测试页面 (debug_test.php)

#### 功能测试
- 系统状态检查
- 数据库连接测试
- 文件系统权限检查
- JavaScript调试功能测试

#### 批量删除测试
- 模拟文件选择
- 测试删除请求
- 检查页面元素状态

### 2. 日志查看器 (debug_log_viewer.php)

#### 实时监控
- 自动刷新日志
- 按级别过滤
- 搜索特定内容
- 统计信息显示

#### 日志操作
- 下载日志文件
- 清空日志内容
- 导出错误报告

### 3. 调试配置 (debug_config.php)

#### 配置选项
```php
// 基础设置
define('DEBUG_MODE', true);                    // 总开关
define('DEBUG_LOG_LEVEL', 'ALL');              // 日志级别

// 数据库调试
define('DEBUG_DB_QUERIES', true);              // 记录查询
define('DEBUG_DB_PARAMS', true);               // 记录参数

// 文件操作调试
define('DEBUG_FILE_OPERATIONS', true);         // 记录文件操作

// API调试
define('DEBUG_API_CALLS', true);               // 记录API调用
```

## 📱 移动端调试

### 1. 移动端调试工具
- 使用Chrome开发者工具的移动设备模拟
- 检查触摸事件和响应式布局
- 测试不同屏幕尺寸下的显示效果

### 2. 移动端特定问题
- 触摸事件绑定
- 响应式布局适配
- 移动端性能优化

## 🔧 高级调试技巧

### 1. 自定义调试函数

```php
// 记录特定操作
debug_log('批量删除操作', [
    'selected_files' => $selected_files,
    'user_id' => $user_id,
    'timestamp' => date('Y-m-d H:i:s')
], 'INFO');

// 记录性能数据
$start_time = microtime(true);
// ... 执行操作 ...
$execution_time = debug_performance('批量删除', $start_time);
```

### 2. 条件调试

```php
// 只在特定条件下开启调试
if (isset($_GET['debug']) && $_GET['debug'] === 'true') {
    debug_log('调试模式已开启', ['user' => $username]);
}
```

### 3. 调试数据导出

```php
// 导出调试数据为JSON
$debug_data = [
    'timestamp' => date('Y-m-d H:i:s'),
    'user_agent' => $_SERVER['HTTP_USER_AGENT'],
    'session_data' => $_SESSION,
    'request_data' => $_REQUEST
];

header('Content-Type: application/json');
echo json_encode($debug_data, JSON_PRETTY_PRINT);
```

## 🚨 注意事项

### 1. 生产环境
- 生产环境中建议关闭调试模式
- 设置 `DEBUG_MODE = false`
- 关闭错误显示 `DEBUG_DISPLAY_ERRORS = false`

### 2. 日志文件管理
- 定期清理日志文件
- 监控日志文件大小
- 设置日志轮转策略

### 3. 性能影响
- 调试模式会略微影响性能
- 大量日志记录可能影响磁盘I/O
- 建议在问题解决后关闭详细日志

## 📞 技术支持

如果遇到调试相关的问题：

1. 检查调试日志文件 `debug.log`
2. 查看浏览器控制台错误信息
3. 确认调试配置是否正确
4. 检查文件权限和路径

## 🔄 更新日志

- **v1.0**: 基础调试功能
- **v1.1**: 添加JavaScript调试
- **v1.2**: 集成日志查看器
- **v1.3**: 增强批量操作调试

---

**提示**: 调试模式是强大的问题诊断工具，合理使用可以快速定位和解决问题。建议在开发阶段保持开启状态，生产环境根据需要进行调整。
