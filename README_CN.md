# 访客管理系统 (VMS) 使用说明书

企业级、可用于生产环境的访客管理系统，采用 PHP（无框架）、MySQL、HTML5、CSS3、JavaScript、Bootstrap 5 与 PDO 开发。

---

## 一、功能概览

| 功能 | 说明 |
|------|------|
| **管理后台仪表盘** | 总访客数、待审核、已批准、今日访客等统计 |
| **访客管理** | 添加/批准/拒绝/删除访客，列表支持 DataTables 排序与搜索 |
| **黑名单** | 添加、查看、移除黑名单；访客登记时自动校验，命中则拒绝 |
| **活动日志** | 记录登录、增删改访客、黑名单操作等，支持按用户/日期/动作筛选与分页 |
| **邮件通知** | 登记确认、批准（含二维码链接）、拒绝（含原因）邮件 |
| **多语言** | 默认英文，支持中文；通过导航栏或 URL `?lang=zh` 切换 |
| **深色模式** | 导航栏开关，记忆用户选择（localStorage） |
| **安全** | PDO 预编译、CSRF、会话超时、XSS 转义、敏感目录访问限制 |

---

## 二、角色与权限

系统内置三种角色，权限区分如下：

| 功能 | 管理员 (admin) | 安保 (security) | 员工 (staff) |
|------|----------------|-----------------|--------------|
| 仪表盘 | ✅ 查看 | ✅ 查看 | ✅ 查看 |
| 访客列表 | ✅ 查看 | ✅ 查看 | ✅ 查看 |
| 添加访客 | ✅ | ✅ | ✅ |
| 批准/拒绝/删除访客 | ✅ | ✅ | ❌（仅查看，操作列显示 —） |
| 黑名单 | ✅ 查看 + **添加** + **移除** | ✅ 查看 + **添加**（不能移除） | ❌ 无菜单、直接访问无权限 |
| 活动日志 | ✅ 查看与筛选 | ❌ 无菜单、直接访问无权限 | ❌ 无菜单、直接访问无权限 |
| **用户管理** | ✅ **增改 security/staff 账号** | ❌ | ❌ |
| **扫码签到/签退** | ✅ | ✅ | ✅ |
| 退出登录 | ✅ | ✅ | ✅ |

- **管理员**：全部权限；唯一能**移除**黑名单条目、查看活动日志、**管理用户**（添加/编辑 security、staff 账号，可改角色与启用状态）。
- **安保**：可批准/拒绝/删除访客；可**添加**黑名单、查看黑名单，但**不能移除**黑名单；不能查看活动日志、不能管理用户。
- **员工**：仅可添加访客、查看访客列表，不能审批、不能进黑名单与活动日志、不能管理用户。

---

## 三、环境要求

- **PHP** 7.4 及以上（需启用 PDO MySQL）
- **MySQL** 5.7+ 或 **MariaDB**
- **Web 服务器**：推荐 Apache，并启用 mod_rewrite

---

## 四、安装步骤

### 1. 放置项目

将项目放到网站根目录下，例如：`htdocs/visitor` 或 `www/visitor`。

### 2. 创建数据库与表

- 打开 **phpMyAdmin** 或 MySQL 命令行。
- 执行项目根目录下的 **`database.sql`** 全部内容。
- 若需使用 **二维码签到/签退** 功能，再执行 **`database_qr_upgrade.sql`**（为 `visitors` 表增加 `qr_token`、`photo` 等字段）。

**命令行示例：**
```bash
mysql -u root -p vms_db < database.sql
mysql -u root -p vms_db < database_qr_upgrade.sql
```

或在 phpMyAdmin 的「SQL」标签中粘贴 `database.sql` 内容后执行。

### 3. 修改配置

- **数据库配置** `config/database.php`：填写你的 MySQL 信息  
  - `DB_HOST`：主机（一般为 `localhost`）  
  - `DB_NAME`：数据库名（脚本中为 `vms_db`）  
  - `DB_USER`：用户名  
  - `DB_PASS`：密码  

- **应用配置** `config/app.php`：  
  - `APP_URL`：网站访问地址，例如 `http://localhost/visitor`  
  - 可选：`SESSION_LIFETIME`（会话超时秒数）、`APP_TIMEZONE`（时区）

### 4. 设置管理员密码（建议执行一次）

在项目根目录执行：

```bash
php setup/set_admin_password.php
```

执行后，管理员 **admin** 的密码将被设为 **Admin@123**。  
生产环境中建议执行后限制或删除对 `setup/` 目录的访问。

### 5. 访问系统

- **前台访客登记**：浏览器打开 `http://localhost/visitor/`，会跳转到访客登记页。
- **管理员登录**：打开 `http://localhost/visitor/login.php`  
  - 用户名：**admin**  
  - 密码：**Admin@123**（若已执行上述脚本）  
登录后进入管理后台仪表盘。

---

## 五、目录结构说明

```
visitor/
├── config/               # 配置
│   ├── app.php           # 应用 URL、会话、CSRF、语言等
│   └── database.php      # 数据库连接信息
├── includes/             # 核心类与布局（请勿通过浏览器直接访问）
│   ├── init.php          # 启动：加载配置、会话、语言
│   ├── Database.php      # PDO 数据库连接
│   ├── Session.php       # 会话与 CSRF、超时
│   ├── Auth.php          # 登录与权限判断
│   ├── Language.php      # 多语言加载
│   ├── MailService.php   # 邮件发送（登记/批准/拒绝）
│   ├── LogService.php    # 活动日志写入
│   ├── helpers.php       # 通用函数（如防 XSS 的 e()）
│   ├── QRHelper.php      # 二维码生成（token、保存到 uploads/qrcodes/）
│   ├── phpqrcode.php     # 二维码库（单文件）
│   ├── layout_admin.php  # 后台公共布局（侧栏、顶栏、深色模式、语言）
│   └── layout_footer.php  # 后台页脚与脚本
├── js/
│   └── qr-scanner.js     # 前端扫码逻辑（html5-qrcode 调用、调用 scan_process API）
├── lang/                 # 语言包
│   ├── en.php            # 英文
│   └── zh.php            # 中文
├── assets/css/
│   └── style.css         # 样式与深色模式变量
├── admin/                # 后台页面
│   ├── index.php         # 仪表盘
│   ├── visitors.php      # 访客列表与操作
│   ├── blacklist.php     # 黑名单管理
│   ├── activity_log.php  # 活动日志
│   └── users.php         # 用户管理（仅管理员）
├── setup/
│   └── set_admin_password.php   # 一键设置 admin 密码
├── index.php             # 首页（未登录跳登记，已登录跳后台）
├── login.php             # 登录
├── logout.php            # 退出
├── register.php          # 访客登记（含黑名单校验、邮件与自动生成二维码）
├── scan.php              # 扫码页（摄像头扫描访客二维码，签到/签退）
├── scan_process.php      # 扫码处理 API（校验 token、执行签到/签退）
├── badge.php             # 访客证打印页（含二维码、照片、公司、日期、状态）
├── database.sql          # 数据库结构及示例数据
├── database_qr_upgrade.sql # 二维码功能所需字段升级脚本
├── .htaccess             # 禁止直接访问 includes/config/lang/setup
├── README.md             # 英文说明
└── README_CN.md          # 本说明书（中文）
```

---

## 六、默认与示例数据

- **用户**：`admin`、`security1`、`staff1`。执行 `set_admin_password.php` 后，admin 密码为 **Admin@123**，其他账号可自行在数据库中修改或扩展脚本。
- **访客**：两条示例记录（Jane Doe、Bob Smith）。
- **活动日志**：两条示例记录。

---

## 七、邮件功能说明

- 默认使用 PHP 的 `mail()` 函数。正式环境建议配置服务器邮件或改用 SMTP（如 PHPMailer）。
- 发送时机：  
  - 访客提交登记 → 发送**登记确认**邮件  
  - 管理员批准 → 发送**批准**邮件（含来访日期、接待人、二维码链接）  
  - 管理员拒绝 → 发送**拒绝**邮件（可含拒绝原因）

---

## 八、二维码与扫码签到

### 8.1 功能说明

- **登记/批准时自动生成二维码**：访客登记或管理员批准时，系统会为访客生成唯一 `qr_token`，并生成二维码图片保存到 `uploads/qrcodes/visitor_{id}.png`。二维码内容为 token，用于扫码时在服务端安全校验。
- **扫码页（scan.php）**：仅登录用户可访问。使用设备摄像头扫描访客二维码；扫描成功后自动向 `scan_process.php` 提交 token，由服务端完成签到或签退。
- **签到/签退逻辑**：
  - 状态为「已批准」或「待审核」→ 自动**签到**（`status` 设为 `checked_in`，`check_in` 记录当前时间）。
  - 状态为「已签到」→ 自动**签退**（`status` 设为 `checked_out`，`check_out` 记录当前时间）。
  - 已签退的访客再次扫码会提示「已签退」。
- **访客证（badge.php）**：通过访客列表的「证卡」进入，可打印；打印时按钮等会被隐藏（仅打印证卡内容）。

### 8.2 摄像头扫码使用说明

1. 使用 **HTTPS 或 localhost**：浏览器要求摄像头在安全上下文中使用（多数情况下 localhost 可用）。
2. 登录后台后，侧栏点击「扫码」或仪表盘点击「Open scanner」进入扫码页。
3. 首次进入会请求「摄像头」权限，请选择「允许」。
4. 将访客证上的二维码对准摄像头，保持稳定；识别成功后会显示签到/签退结果，并播放短提示音（如浏览器支持）。
5. 若无法打开摄像头：请检查浏览器权限、是否使用 HTTPS，或尝试更换浏览器（推荐 Chrome/Edge）。

### 8.3 安全说明

- 扫码处理接口 `scan_process.php` 仅接受 POST，且必须已登录（Session 校验）。
- 所有根据 token 查询访客、更新状态的操作均使用 PDO 预编译，防止 SQL 注入与 URL 篡改。

---

## 九、安全与使用建议

- 所有数据库操作均使用 PDO 预编译，防止 SQL 注入。
- 表单带 CSRF 令牌；会话超时后需重新登录。
- 页面输出均经 `e()` 转义，降低 XSS 风险。
- 黑名单校验在**服务端**完成，登记时自动拒绝命中黑名单的证件号。
- 请勿将 `config/`、`includes/`、`lang/`、`setup/` 暴露为可访问 URL；项目自带 `.htaccess` 可禁止直接访问这些目录。

---

## 十、常见问题

**Q：登录后提示会话过期或反复跳转？**  
A：已修复“首次访问误判超时”的逻辑。若仍异常，可清除浏览器中该站点的 Cookie 后重试。

**Q：如何改为中文界面？**  
A：在任意页面点击导航栏的「语言」下拉，选择「中文」，或访问带 `?lang=zh` 的地址（如 `http://localhost/visitor/register.php?lang=zh`）。

**Q：如何开启深色模式？**  
A：点击导航栏中的月亮图标切换；选择会保存在浏览器中，下次访问自动生效。

**Q：如何添加黑名单？**  
A：登录后台 → 侧栏「Blacklist」→ 点击「Add to Blacklist」，填写姓名、证件号、原因后保存。之后访客登记时若证件号在黑名单中，将无法提交并看到拒绝提示。

---

本系统可按需修改与扩展，供企业或机构内部使用。
