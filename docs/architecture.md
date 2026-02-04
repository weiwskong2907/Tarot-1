# 系统架构总览

## 架构与模块
- Web 入口： [index.php](file:///c:/Users/User/Desktop/Tarot-1/public/index.php)
- 路由层： [Router.php](file:///c:/Users/User/Desktop/Tarot-1/core/Router.php)
- 中间件： [Middleware.php](file:///c:/Users/User/Desktop/Tarot-1/core/Middleware.php)、[RateLimiter.php](file:///c:/Users/User/Desktop/Tarot-1/core/RateLimiter.php)
- 数据层： [Database.php](file:///c:/Users/User/Desktop/Tarot-1/core/Database.php)
- 响应与日志： [Response.php](file:///c:/Users/User/Desktop/Tarot-1/core/Response.php)、[Logger.php](file:///c:/Users/User/Desktop/Tarot-1/core/Logger.php)
- 配置与设置： [SettingService.php](file:///c:/Users/User/Desktop/Tarot-1/Modules/Settings/SettingService.php)
- 业务模块：用户、预订、支付、咨询、Tarot

## 数据存储
- 默认 SQLite，支持 MySQL
- Tarot 单一事实源： `data/tarot_cards.json` 同步至数据库

## 关键路径
- 认证：Middleware 验证 Bearer Token
- 预订→支付→咨询→通知：各模块服务协作
- Tarot：数据读取、占卜、健康自愈

## 可用性与安全
- 速率限制：IP+路由粒度
- 结构化日志：JSON 行日志
- 健康自愈：自动备份与恢复
