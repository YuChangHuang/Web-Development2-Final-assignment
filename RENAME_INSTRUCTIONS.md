# 重命名项目文件夹 - 操作指南

## ⚠️ 重要提示

由于文件夹可能正在被使用（IDE、Docker 等），需要先关闭相关程序。

## 方法 1: 手动重命名（推荐）

### 步骤：
1. **关闭所有相关程序**：
   - 关闭 Cursor/VS Code
   - 停止 Docker 容器：`docker compose down`
   - 关闭任何打开该文件夹的程序

2. **在文件资源管理器中重命名**：
   - 打开文件资源管理器
   - 导航到：`E:\OneDrive - Hogeschool Inholland\Y2.2\Web Development 1\`
   - 找到文件夹：`web_development_1_boilerplate-main`
   - 右键点击 → 重命名
   - 输入新名称：`Web-Development-1-Final-Assignment`
   - 按 Enter 确认

3. **重新打开项目**：
   - 在 Cursor/VS Code 中打开新命名的文件夹

## 方法 2: 使用 PowerShell（需要先关闭程序）

在 PowerShell 中执行（确保已关闭 IDE 和 Docker）：

```powershell
# 切换到父目录
cd "E:\OneDrive - Hogeschool Inholland\Y2.2\Web Development 1"

# 停止 Docker 容器（如果正在运行）
docker compose down

# 重命名文件夹
Rename-Item -Path "web_development_1_boilerplate-main" -NewName "Web-Development-1-Final-Assignment"

# 进入新文件夹
cd "Web-Development-1-Final-Assignment"
```

## 方法 3: 使用 Move-Item（如果 Rename-Item 失败）

```powershell
cd "E:\OneDrive - Hogeschool Inholland\Y2.2\Web Development 1"
Move-Item -Path "web_development_1_boilerplate-main" -Destination "Web-Development-1-Final-Assignment"
```

## 重命名后验证

重命名成功后，在新文件夹中执行：

```powershell
# 检查 Git 状态
git status

# 应该显示正常的 Git 仓库状态
```

## 如果遇到问题

如果重命名后 Git 出现问题，可能需要更新远程 URL：

```powershell
# 检查当前远程 URL
git remote -v

# 如果仓库名称改变了，更新远程 URL
git remote set-url origin https://github.com/YOUR_USERNAME/Web-Development-1-Final-Assignment.git
```

## 注意事项

- ✅ 使用连字符 `-` 而不是空格（GitHub 友好）
- ✅ 文件夹名称：`Web-Development-1-Final-Assignment`
- ✅ GitHub 仓库名称应该与文件夹名称一致
- ⚠️ 确保在重命名前提交所有更改
- ⚠️ 重命名后需要重新打开项目文件夹
