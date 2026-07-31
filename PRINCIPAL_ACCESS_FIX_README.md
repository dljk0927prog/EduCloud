# 校长访问权限修复说明

## 问题描述
用户反馈校长在点击"所有用户"和"所有文件"时会被重定向到登录界面，并且希望校长能够浏览所有人创建的文件夹，但无法修改。

## 修复内容

### 1. 修复页面访问权限

#### all_users.php
- **问题**: 只允许管理员访问 (`role !== 'admin'`)
- **修复**: 允许校长和管理员访问 (`in_array($_SESSION['user']['role'], ['admin', 'principal'])`)
- **隐藏功能**: 校长看不到以下功能：
  - 创建老师按钮
  - 管理用户按钮
  - 编辑用户弹窗
  - 创建老师弹窗
  - 用户权限管理列
  - 用户操作列

#### all_files.php
- **问题**: 只允许管理员访问 (`role !== 'admin'`)
- **修复**: 允许校长和管理员访问 (`in_array($_SESSION['user']['role'], ['admin', 'principal'])`)
- **隐藏功能**: 校长看不到以下功能：
  - 文件删除按钮
  - 批量操作工具栏
  - 移动文件对话框
  - 复制文件对话框

#### all_folders.php
- **问题**: 校长只能看到自己创建的文件夹
- **修复**: 校长可以看到所有文件夹 (`$user_role === 'admin' || $user_role === 'principal'`)
- **隐藏功能**: 校长看不到以下功能：
  - 创建文件夹按钮
  - 管理文件夹按钮
  - 创建文件夹弹窗
  - 文件夹删除按钮
  - 批量操作工具栏
  - 管理模式提示

#### all_groups.php
- **问题**: 校长只能看到自己加入的群组
- **修复**: 校长可以看到所有群组 (`$user_role === 'admin' || $user_role === 'principal'`)
- **隐藏功能**: 校长看不到以下功能：
  - 创建群组按钮
  - 加入群组按钮
  - 管理群组按钮
  - 创建群组弹窗
  - 加入群组弹窗
  - 群组删除按钮

### 2. 修复返回仪表板链接问题

#### 问题描述
校长在所有文件页面点击"返回仪表板"时会被重定向到登录界面。

#### 根本原因
`all_files.php` 中的返回仪表板链接是硬编码的 `admin_dashboard.php`，没有根据用户角色动态设置。

#### 修复方案
```php
// 修复前（硬编码）
<a href="admin_dashboard.php" class="btn">← 返回仪表板</a>

// 修复后（动态链接）
<a href="<?= $dashboardLink ?>" class="btn">← 返回仪表板</a>
```

#### 修复状态
- ✅ `all_users.php` - 已使用动态链接
- ✅ `all_files.php` - 已修复为动态链接
- ✅ `all_folders.php` - 已使用动态链接
- ✅ `all_groups.php` - 已使用动态链接

### 3. 权限控制原则

校长角色的权限设置遵循以下原则：
- **查看权限**: 可以查看所有用户、文件、文件夹、群组
- **修改权限**: 完全禁止修改、删除、创建操作
- **界面隐藏**: 隐藏所有可能导致误操作的功能按钮和弹窗
- **导航正确**: 返回仪表板链接根据用户角色动态设置

### 4. 技术实现

#### 权限检查
```php
// 允许校长和管理员访问
if (!isset($_SESSION['user']) || !in_array($_SESSION['user']['role'], ['admin', 'principal'])) {
    header("Location: login.php");
    exit();
}
```

#### 功能隐藏
```php
<?php if ($_SESSION['user']['role'] !== 'principal'): ?>
    <!-- 只有非校长用户才能看到的功能 -->
<?php endif; ?>
```

#### 查询逻辑
```php
// 校长和管理员可以看到所有内容
if ($user_role === 'admin' || $user_role === 'principal') {
    // 查询所有内容
} else {
    // 查询用户相关的内容
}
```

#### 动态仪表板链接
```php
// 根据角色设置正确的仪表板链接
$user_role = $_SESSION['user']['role'];
switch ($user_role) {
    case 'admin':
        $dashboardLink = 'admin_dashboard.php';
        break;
    case 'teacher':
        $dashboardLink = 'teacher_dashboard.php';
        break;
    case 'principal':
        $dashboardLink = 'principal_dashboard.php';
        break;
    default:
        $dashboardLink = 'dashboard.php';
        break;
}
```

### 5. 测试验证

创建了测试脚本：
- `test_principal_access.php` - 验证校长访问权限
- `test_dashboard_links.php` - 验证返回仪表板链接

### 6. 文件修改清单

已修改的文件：
1. `all_users.php` - 修复访问权限，隐藏管理功能
2. `all_files.php` - 修复访问权限，隐藏删除和批量操作功能，修复返回仪表板链接
3. `all_folders.php` - 修复查询逻辑，隐藏创建和管理功能
4. `all_groups.php` - 修复查询逻辑，隐藏创建和管理功能

### 7. 使用说明

1. **校长登录**: 使用校长账户登录系统
2. **访问页面**: 从校长仪表板点击相应按钮
3. **查看内容**: 可以浏览所有用户、文件、文件夹、群组
4. **权限限制**: 无法进行任何修改操作
5. **返回仪表板**: 点击"返回仪表板"按钮会正确跳转到校长仪表板

### 8. 注意事项

- 确保校长账户的角色设置为 `principal`
- 如果仍有权限问题，检查会话状态和角色设置
- 所有修改都保持了向后兼容性，不影响管理员和普通用户的功能
- 返回仪表板链接现在根据用户角色动态设置，不会再出现重定向问题

## 总结

通过以上修复，校长现在可以：
✅ 访问所有用户页面（只读）
✅ 访问所有文件页面（只读）
✅ 访问所有文件夹页面（只读）
✅ 访问所有群组页面（只读）
✅ 看到完整的系统内容概览
✅ 正确返回校长仪表板（不再重定向到登录界面）
❌ 无法进行任何修改操作

这完全符合用户的需求：校长可以浏览所有人创建的文件夹，但无法修改，并且返回仪表板功能正常工作。
