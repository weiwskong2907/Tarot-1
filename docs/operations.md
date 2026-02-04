# 部署与运维手册

## 部署
- PHP ≥8.0，PDO 扩展
- 配置数据库为 SQLite 或 MySQL
- 入口：`public/index.php`

## 运维
- 健康检查：`public/health.php`（支持 JSON）
- 日志位置：`storage/logs/app.log`
- 备份目录：`data/backups`

## 回滚与灾备
- 通过健康检查自动备份快照
- 失败时触发强制重建与回滚

## 指标采集
- 响应时间、错误率、吞吐量、可用性
- 融合到日志与健康检查报表
