# 测试策略与覆盖率

## 目标
- 覆盖率 ≥90%，关键路径 100%
- 单元、集成、端到端测试齐备

## 现有测试
- 单元：TarotService、RateLimiter
- 集成：健康检查 JSON 输出

## 建议补齐
- 用户认证与令牌过期
- 预订→支付→咨询全链路
- 设置更新与灰度开关

## 执行方式
```bash
php tests/unit/test_tarot_service.php
php tests/unit/test_rate_limiter.php
php tests/integration/test_health.php
```

## 度量与报告
- 收集用例执行时间与通过率
- 后续接入覆盖率工具（phpdbg/xdebug）
