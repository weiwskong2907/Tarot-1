# Tarot Platform

## 概览
- 功能覆盖：用户注册与登录、令牌鉴权、预约与支付、咨询会话、评价反馈、系统设置与特性开关、Tarot 读牌引擎（多语言、缓存、A/B 实验）、结构化日志与健康检查。
- 技术要点：Service-Controller 架构、SQLite/MySQL 兼容、输入校验、速率限制、JSON 日志与可观测性、A/B 实验分流与指标统计。

## 快速开始
- 初始化 SQLite 数据库与种子数据：

```bash
php init_sqlite.php
```

- 运行开发服务器（示例）：

```bash
php -S localhost:8000 -t public
```

- 健康检查（CLI 或 Web）：
  - CLI：`php public/health.php json`
  - Web：`http://localhost:8000/health.php?key=tarot_secret_key&format=html`

## 目录与关键文件
- 入口与路由：[index.php](file:///c:/Users/User/Desktop/Tarot-1/public/index.php)
- 路由与限流：[Router.php](file:///c:/Users/User/Desktop/Tarot-1/core/Router.php), [RateLimiter.php](file:///c:/Users/User/Desktop/Tarot-1/core/RateLimiter.php)
- 响应与日志：[Response.php](file:///c:/Users/User/Desktop/Tarot-1/core/Response.php), [Logger.php](file:///c:/Users/User/Desktop/Tarot-1/core/Logger.php)
- 数据库单例：[Database.php](file:///c:/Users/User/Desktop/Tarot-1/core/Database.php)
- 输入校验：[Validator.php](file:///c:/Users/User/Desktop/Tarot-1/core/Validator.php)
- 设置与特性开关：[SettingService.php](file:///c:/Users/User/Desktop/Tarot-1/Modules/Settings/SettingService.php)
- 用户模块：[UserController.php](file:///c:/Users/User/Desktop/Tarot-1/Modules/User/UserController.php), [UserService.php](file:///c:/Users/User/Desktop/Tarot-1/Modules/User/UserService.php)
- 预约与支付：[BookingController.php](file:///c:/Users/User/Desktop/Tarot-1/Modules/Booking/BookingController.php), [BookingService.php](file:///c:/Users/User/Desktop/Tarot-1/Modules/Booking/BookingService.php), [PaymentService.php](file:///c:/Users/User/Desktop/Tarot-1/Modules/Payment/PaymentService.php)
- 咨询与评价：[ConsultationController.php](file:///c:/Users/User/Desktop/Tarot-1/Modules/Consultation/ConsultationController.php), [ConsultationService.php](file:///c:/Users/User/Desktop/Tarot-1/Modules/Consultation/ConsultationService.php), [ReviewController.php](file:///c:/Users/User/Desktop/Tarot-1/Modules/Review/ReviewController.php), [ReviewService.php](file:///c:/Users/User/Desktop/Tarot-1/Modules/Review/ReviewService.php)
- Tarot 引擎：[TarotController.php](file:///c:/Users/User/Desktop/Tarot-1/Modules/Tarot/TarotController.php), [TarotService.php](file:///c:/Users/User/Desktop/Tarot-1/Modules/Tarot/TarotService.php)
- SQLite 初始化与数据： [init_sqlite.php](file:///c:/Users/User/Desktop/Tarot-1/init_sqlite.php), [seed.php](file:///c:/Users/User/Desktop/Tarot-1/seed.php)
- 健康检查与指标：[health.php](file:///c:/Users/User/Desktop/Tarot-1/public/health.php)
- 日志位置：`storage/logs/app.log`（JSON 行日志）

## API 列表
- 用户
  - POST `/api/register` 注册
  - POST `/api/login` 登录，返回 `token`
- 预约与支付
  - GET `/api/slots` 查询可用时段（可选 `reader_id`）
  - POST `/api/bookings` 创建预约：`{slot_id, user_id}`
  - POST `/api/bookings/pay` 发起支付：`{booking_id, user_id}`
  - GET `/api/payment/callback` 模拟支付回调：`?ref=...&status=success|failed`
- 咨询
  - POST `/api/consultations` 启动咨询：`{booking_id, user_id}`
  - POST `/api/consultations/messages` 发送消息：`{consultation_id, sender_id, content, type?}`
  - GET `/api/consultations/messages?id=...` 历史消息
  - POST `/api/consultations/end` 结束咨询：`{consultation_id, user_id}`
- 评价
  - POST `/api/reviews` 创建评价：`{booking_id, user_id, rating(1-5), comment?}`
  - GET `/api/reviews?limit=10` 列表
- Tarot
  - GET `/api/tarot/spreads` 展开列表
  - GET `/api/tarot/spread?id=...` 展开详情
  - POST `/api/tarot/reading` 读牌：`{spread_id, question?}`（需要 Bearer 鉴权）
  - GET `/api/tarot/reading?id=...` 查看读牌结果（需要 Bearer 鉴权）
- 设置与管理
  - POST `/api/admin/settings` 批量更新设置：`{settings: {key: value}}`
  - GET `/api/admin/bookings` 查看所有预约
  - GET `/api/settings` 读取部分设置

## 鉴权与限流
- 鉴权：`Authorization: Bearer <token>`，由登录接口返回；服务端在 `user_tokens` 表中校验未过期令牌。
- 限流：按路径维度计数，默认每分钟 100 次。可通过设置覆盖（见 SettingService）。

## 输入校验
- Int、String、Enum 校验覆盖核心控制器，非法参数返回 422。
- 示例位置：[BookingController](file:///c:/Users/User/Desktop/Tarot-1/Modules/Booking/BookingController.php), [ConsultationController](file:///c:/Users/User/Desktop/Tarot-1/Modules/Consultation/ConsultationController.php), [ReviewController](file:///c:/Users/User/Desktop/Tarot-1/Modules/Review/ReviewController.php), [TarotController](file:///c:/Users/User/Desktop/Tarot-1/Modules/Tarot/TarotController.php)

## 设置与特性开关
- SettingService 支持：
  - `get(key, default)`、`set(key, value)`、`getFlag(key, default)`（布尔开关）、`variant(experiment, seed)`（分桶）
- 关键设置键：
  - 支付：`payment_enable`（true/false）
  - 限流：`rate_limit_per_minute`（整数）
  - Tarot 缓存：`tarot_cache_ttl_seconds`（默认 60）
  - 实验开关：`tarot_ab_enabled`（true/false）
  - 分流策略：`tarot_ab_split_strategy`（`sticky`|`random`）
  - 分桶比例：`exp_tarot_rev_ratio`（0.0–1.0）
  - 强制变体（停用实验时生效）：`tarot_reading_variant`（`A`|`B`）
  - B 组逆位概率：`tarot_reversed_probability`（默认 0.3）

## Tarot A/B 实验
- 分流策略：
  - sticky：按用户 ID 哈希稳定分配 A/B
  - random：按 `exp_tarot_rev_ratio` 随机分桶
- 指标记录：
  - TarotService 记录 `tarot_reading`：`variant`、`reversed_probability`、`reversed_ratio`
  - TarotController 记录 `tarot_response`：`variant`、`duration_ms`、`status`
- 健康报告 A/B 指标：
  - 每变体的样本数、逆位比例均值
  - 每变体的延迟 P50/P95/P99 与错误率

## 日志与健康
- 日志：`storage/logs/app.log`（每行一个 JSON 事件）
  - 响应事件：`response`（duration、status、path、req_id）
  - Tarot 事件：`tarot_reading`、`tarot_response`
- 健康报告：[health.php](file:///c:/Users/User/Desktop/Tarot-1/public/health.php)
  - 输出服务器、文件系统、数据库、Tarot 数据完整性、服务实例化
  - 统计性能分位与错误率，A/B 指标聚合

## 测试
- 单元测试：

```bash
php tests/unit/test_tarot_cache.php
php tests/unit/test_tarot_service.php
php tests/unit/test_setting_flags.php
```

- 集成/E2E：

```bash
php tests/integration/test_ab_variant.php
php tests/integration/test_e2e_booking_flow.php
```

## 安全与兼容
- 统一移除数据库方言差异（NOW、FOR UPDATE、datetime('now')），兼容 SQLite/MySQL。
- 所有控制器对关键参数进行校验，避免越权与非法输入。
- 不在日志中记录敏感信息（口令、完整令牌等）。

## 常见操作
- 更新系统设置（示例）：

```json
POST /api/admin/settings
{
  "settings": {
    "payment_enable": true,
    "rate_limit_per_minute": 100,
    "tarot_ab_enabled": true,
    "tarot_ab_split_strategy": "sticky",
    "exp_tarot_rev_ratio": 0.5,
    "tarot_reversed_probability": 0.3
  }
}
```

## 说明
- 本项目以 Service-Controller 分层组织业务逻辑，避免控制器内含复杂事务处理。
- Tarot 多语言字段支持英文/中文混合缺省回退。
- SQLite 初始化脚本会重置并重建数据库，谨慎在生产环境使用。
