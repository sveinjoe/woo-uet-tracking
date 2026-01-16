# WooCommerce UET Tracking

为 WooCommerce 集成微软必应 UET (Universal Event Tracking) 追踪代码的 WordPress 插件。

## 功能特性

- **UET 基础代码** - 自动在网站头部注入 Bing UET 基础追踪代码
- **加入购物车追踪** - 追踪用户添加商品到购物车的事件
- **购买完成追踪** - 追踪订单完成事件（包含防重复机制）
- **灵活的价格模式** - 支持自动获取订单金额或使用固定金额
- **后台设置界面** - 通过 WordPress 设置页面轻松配置参数

## 安装

1. 将 `woo-uet-tracking` 文件夹上传到 `wp-content/plugins/` 目录
2. 在 WordPress 后台插件列表中激活 "WooCommerce UET Tracking"
3. 前往 **设置 > Woo UET Tracking** 进行配置

## 配置说明

### 基本设置

进入 **设置 > Woo UET Tracking** 页面，配置以下参数：

| 设置项 | 说明 | 示例 |
|--------|------|------|
| **UET Tag ID** | Bing 广告平台提供的 UET 追踪 ID | `12345678` |
| **Price Mode** | 价格模式选择 | `Auto` 或 `Fixed Value` |
| **Fixed Revenue Value** | 固定金额（仅在固定模式下生效） | `10.00` |
| **Fixed Currency** | 固定货币代码（仅在固定模式下生效） | `USD` |

### 价格模式说明

#### Auto (自动模式)
- **加入购物车**: 自动从商品页面获取商品价格
- **购买完成**: 使用订单实际金额
- 使用 WooCommerce 的货币设置

#### Fixed Value (固定模式)
- **加入购物车**: 使用预设的固定金额
- **购买完成**: 使用预设的固定金额
- 使用预设的货币代码（默认为 USD）

## 技术实现

### UET 基础代码注入

插件通过 `wp_head` 钩子在网站 `<head>` 部分注入 Bing UET 基础追踪代码，确保每个页面都能被正确追踪。

### 加入购物车事件追踪

- 通过 `wp_footer` 钩子在商品详情页注入 JavaScript 代码
- 监听 WooCommerce 的 `added_to_cart` 事件
- 根据价格模式自动获取商品价格或使用固定金额
- 将事件数据推送到 `window.uetq` 队列

### 购买完成事件追踪

- 通过 `woocommerce_thankyou` 钩子在订单感谢页触发
- 使用订单元数据 `_uet_tracked` 标记防止重复追踪
- 根据价格模式获取订单实际金额或使用固定金额
- 发送 `purchase` 事件到 Bing UET

## 系统要求

- WordPress 5.0 或更高版本
- WooCommerce 4.0 或更高版本
- PHP 7.2 或更高版本

## 版本历史

### 1.0.0
- 初始版本发布
- 支持 UET 基础代码注入
- 支持加入购物车事件追踪
- 支持购买完成事件追踪
- 提供后台设置界面

## 使用建议

1. 在配置前，请确保已在 [Microsoft Advertising](https://about.ads.microsoft.com/) 创建 UET 标签
2. 建议在测试环境先验证追踪代码是否正常工作
3. 可通过浏览器的开发者工具查看 `window.uetq` 数组验证事件触发情况

## 安全与隐私

- 插件遵循 WordPress 安全最佳实践
- 所有用户输入都经过 `esc_attr()` 和 `esc_js()` 转义
- 不收集或存储任何用户个人信息

## 许可证

本插件遵循 GPL v2 或更高版本许可证。
