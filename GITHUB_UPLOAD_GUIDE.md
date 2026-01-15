# GitHub 上传指南

## 步骤 1: 重命名项目文件夹

**重要提示**: GitHub 仓库名称不能包含空格，建议使用连字符或下划线。

### 选项 A: 使用连字符（推荐）
```powershell
# 在项目父目录执行
Rename-Item -Path "web_development_1_boilerplate-main" -NewName "Web-Development-1-Final-Assignment"
```

### 选项 B: 使用下划线
```powershell
Rename-Item -Path "web_development_1_boilerplate-main" -NewName "Web_Development_1_Final_Assignment"
```

### 选项 C: 使用驼峰命名
```powershell
Rename-Item -Path "web_development_1_boilerplate-main" -NewName "WebDevelopment1FinalAssignment"
```

**注意**: 重命名后，需要重新打开项目文件夹。

## 步骤 2: 在 GitHub 上创建新仓库

1. 登录 GitHub (https://github.com)
2. 点击右上角的 "+" 按钮，选择 "New repository"
3. 填写仓库信息：
   - **Repository name**: `Web-Development-1-Final-Assignment` (或您选择的其他名称)
   - **Description**: "Ride Lab - PHP MVC Web Application for bike fitting and comparison"
   - **Visibility**: 选择 Public 或 Private
   - **不要**勾选 "Initialize this repository with a README"（因为我们已经有了）
4. 点击 "Create repository"

## 步骤 3: 连接本地仓库到 GitHub

在项目文件夹中打开 PowerShell 或终端，执行以下命令：

```powershell
# 添加远程仓库（将 YOUR_USERNAME 替换为您的 GitHub 用户名）
git remote add origin https://github.com/YOUR_USERNAME/Web-Development-1-Final-Assignment.git

# 或者使用 SSH（如果您配置了 SSH 密钥）
# git remote add origin git@github.com:YOUR_USERNAME/Web-Development-1-Final-Assignment.git

# 查看远程仓库配置
git remote -v
```

## 步骤 4: 推送代码到 GitHub

```powershell
# 推送主分支到 GitHub
git branch -M main
git push -u origin main
```

如果这是第一次推送，GitHub 可能会要求您登录。

## 步骤 5: 验证上传

1. 访问您的 GitHub 仓库页面
2. 确认所有文件都已上传
3. 检查 README.md 是否正确显示

## 常见问题

### 问题 1: 认证失败
如果遇到认证问题，可以使用 GitHub CLI 或 Personal Access Token：

```powershell
# 使用 GitHub CLI 登录
gh auth login

# 或者使用 Personal Access Token
# 在 GitHub Settings > Developer settings > Personal access tokens 创建 token
# 然后在推送时使用 token 作为密码
```

### 问题 2: 需要更新远程 URL
如果仓库名称更改了：

```powershell
git remote set-url origin https://github.com/YOUR_USERNAME/NEW_REPO_NAME.git
```

### 问题 3: 推送被拒绝
如果远程仓库有内容而本地没有：

```powershell
git pull origin main --allow-unrelated-histories
git push -u origin main
```

## 后续更新

以后如果有代码更改，使用以下命令更新 GitHub：

```powershell
git add .
git commit -m "描述您的更改"
git push
```

## 项目信息

- **项目名称**: Web Development 1 Final Assignment
- **应用名称**: Ride Lab
- **技术栈**: PHP, MySQL, Bootstrap 5, Docker
- **架构**: MVC Pattern with Repository and Service Layers
