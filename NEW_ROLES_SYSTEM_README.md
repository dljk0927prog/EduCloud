# 🎭 新角色系统说明文档

## 📋 概述

本系统现在支持四种不同的用户角色，每种角色都有不同的权限和仪表板：

- **👨‍💼 管理员 (admin)** - 完全控制权限
- **👨‍🏫 老师 (teacher)** - 有限权限，需要管理员授权
- **👨‍🏫 校长 (principal)** - 只读权限，可查看所有内容
- **👤 普通用户 (user)** - 标准用户权限

## 🔐 角色权限详情

### 👨‍💼 管理员 (admin)
- ✅ 访问所有功能
- ✅ 修改所有内容
- ✅ 删除所有内容
- ✅ 管理用户角色和权限
- ✅ 仪表板：`admin_dashboard.php`

### 👨‍🏫 老师 (teacher)
- ✅ 访问个人内容
- ✅ 访问加入的群组
- ⚠️ 修改权限：由管理员控制（默认关闭）
- ❌ 删除权限：仅限个人内容
- ✅ 仪表板：`teacher_dashboard.php`

**老师修改权限控制：**
- 默认情况下，老师无法修改群组内容
- 管理员可以在用户管理页面授予/撤销修改权限
- 权限状态在老师仪表板中清晰显示

### 👨‍🏫 校长 (principal)
- ✅ 查看所有内容（只读）
- ❌ 无法修改任何内容
- ❌ 无法删除任何内容
- ✅ 仪表板：`principal_dashboard.php`

**校长功能：**
- 查看系统统计信息
- 浏览所有用户、文件、文件夹、群组
- 查看用户角色分布
- 监控系统整体状态

### 👤 普通用户 (user)
- ✅ 访问个人内容
- ✅ 访问加入的群组
- ✅ 修改个人内容
- ✅ 删除个人内容
- ✅ 仪表板：`dashboard.php`

## 🚀 使用方法

### 1. 数据库更新
首先运行数据库更新脚本：
```bash
php update_database_for_roles.php
```

### 2. 创建新角色用户
在用户管理页面 (`all_users.php`) 中：
1. 点击"管理用户"按钮
2. 编辑用户，选择新角色
3. 对于老师角色，可以设置修改权限

### 3. 测试角色系统
运行测试脚本验证系统：
```bash
php test_new_roles.php
```

## 🎨 仪表板特色

### 校长仪表板
- 🎨 紫色渐变主题
- 📊 系统整体统计
- 👥 用户角色分布
- 📄 最近活动概览
- 🔍 只读浏览功能

### 老师仪表板
- 🔵 蓝色渐变主题
- 👥 个人群组管理
- 📄 群组文件浏览
- ⚠️ 权限状态显示
- 🔒 条件编辑功能

### 管理员仪表板
- 🟢 绿色主题
- 🛠️ 完整管理功能
- 👥 用户管理
- 📊 系统监控

## 🔧 技术实现

### 数据库结构
```sql
ALTER TABLE users ADD COLUMN teacher_edit_permission BOOLEAN DEFAULT FALSE;
```

### 权限检查逻辑
```php
// 检查老师修改权限
$permission_stmt = $conn->prepare("SELECT teacher_edit_permission FROM users WHERE id = ?");
$permission_stmt->bind_param("i", $user_id);
$permission_stmt->execute();
$can_edit = $permission_stmt->get_result()->fetch_assoc()['teacher_edit_permission'];
```

### 角色路由
```php
switch ($row['role']) {
    case 'admin':
        header("Location: admin_dashboard.php");
        break;
    case 'teacher':
        header("Location: teacher_dashboard.php");
        break;
    case 'principal':
        header("Location: principal_dashboard.php");
        break;
    default:
        header("Location: dashboard.php");
        break;
}
```

## 📱 响应式设计

所有仪表板都支持：
- 🖥️ 桌面端完整功能
- 📱 移动端优化布局
- 🎨 主题切换支持
- 🌍 多语言支持

## 🔒 安全特性

- 角色权限严格验证
- 数据库查询参数化
- 会话状态检查
- 权限边界控制

## 🧪 测试建议

1. **创建测试用户**：为每个角色创建测试账号
2. **权限测试**：测试各种权限组合
3. **界面测试**：验证不同角色的仪表板显示
4. **功能测试**：确保权限限制正确工作

## 📝 注意事项

- 修改用户角色后需要重新登录
- 老师权限变更立即生效
- 校长无法访问管理功能
- 所有角色都支持主题切换

## 🆘 故障排除

### 常见问题
1. **权限不生效**：检查数据库字段是否正确添加
2. **仪表板无法访问**：验证角色设置和登录状态
3. **界面显示异常**：检查CSS和JavaScript文件

### 调试工具
- `test_new_roles.php` - 角色系统测试
- `update_database_for_roles.php` - 数据库更新
- 浏览器开发者工具 - 前端调试

---

**🎉 新角色系统已准备就绪！请按照说明进行配置和测试。**
