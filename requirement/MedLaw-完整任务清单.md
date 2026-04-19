# MedLaw 完整任务清单（基于 AnkinLaw 参考页方案）

来源文档：`requirement/MedLaw 基于 AnkinLaw 参考页的 WordPress 主题级 UI 布局系统与分阶段实施方案.md`  
目标：将方案落为可执行开发任务，覆盖信息架构、主题、插件、API、安全 intake、双语、QA 与上线。
执行环境策略：`本地 Docker dev 为唯一日常开发/验证环境；生产阶段采用 AWS Lightsail 单机 + SSH 迁移发布（沿用 glplawsuits.com-wp 方式）`。

## 1. 项目范围与原则

- 建站模式：`Block Theme + MU Plugin + 自定义关系表 + 安全 Case Review 表`
- 内容对象：`Topic / Product / Injury / Litigation / Update / FAQ / Profile`
- 双语策略：`/en/` 与 `/zh/`，初期中文沿用英文 slug
- 设计原则：`article-first, cards-second`
- 合规底线：不形成律师关系、不构成法律建议、不得出现赔偿保证类表达
- 环境原则：`先本地开发闭环，再通过 SSH 迁移到 Lightsail；未提供生产域名/主机前，不执行真实线上发布`

## 2. 角色分工（责任口径）

- `PM`：排期、范围控制、风险协调
- `WP Theme Dev`：主题、模板、patterns、前台渲染
- `WP Backend Dev`：CPT/Taxonomy/关系表/API/Case Review
- `Security Engineer`：加密、审计、权限、上传安全
- `Content Strategist`：信息架构、内容蓝图、术语表
- `Legal Reviewer`：免责声明、同意文案、法律风险语句审定
- `QA/SEO`：无障碍、功能、SEO、发布回归

## 3. 里程碑与阶段门禁

| 里程碑 | 时间参考 | 出口门禁（Gate） |
|---|---|---|
| M1 架构冻结 | Week 1 | 页面类型、对象模型、免责声明规则完成签字 |
| M2 主题骨架可用 | Week 2 | `theme.json` + 全站容器/排版/导航稳定 |
| M3 模板体系可编辑 | Week 3 | 固定模板可替换内容且不可破坏结构 |
| M4 数据模型可运营 | Week 4 | 后台可建对象并维护关系与排序 |
| M5 API 联通 | Week 5 | 首页/专题自动拉取关联内容 |
| M6 安全 intake 上线候选 | Week 6 | 字段级加密、审计日志、附件私有化通过 |
| M7 双语工作流闭环 | Week 7 | `/en/` `/zh/` 与审校流程跑通 |
| M8 发布准备完成 | Week 8 | 安全/SEO/a11y/法律审查全部通过，且 Lightsail SSH 迁移路径可执行 |

## 4. WBS 完整任务清单

说明：`T` 为任务编号；`依赖` 表示前置任务；`验收` 为完成定义（DoD）。

| ID | 模块 | 任务 | 主要交付 | 依赖 | 预计人天 | 验收标准 |
|---|---|---|---|---|---:|---|
| T-0001 | 启动治理 | 建立项目章程、范围与禁改条款 | 项目章程文档 | - | 0.5 | 范围与排除项被确认 |
| T-0002 | 启动治理 | 固定分支与 PR 命名规范 | `CONTRIBUTING` 约定 | T-0001 | 0.5 | 全员按命名执行 |
| T-0003 | 启动治理 | 建立“法律文案冻结”流程 | 审核流程图 | T-0001 | 0.5 | 文案变更需 legal 审批 |
| T-0004 | 启动治理 | 明确环境拓扑（local dev -> Lightsail prod） | 环境说明（Docker 本地 + SSH 迁移） | T-0001 | 0.5 | 本地开发入口、未来生产迁移路径与权限清晰 |
| T-0005 | 启动治理 | 确认标准 WP 或 Bedrock 路径 | 目录规范 | T-0004 | 0.5 | 仓库目录一次性定稿 |
| T-0101 | IA/内容模型 | 冻结页面清单（Home/Topic/Product/Injury/Litigation/Update/About/Case Review） | 页面清单 | T-0001 | 0.5 | 页面职责无冲突 |
| T-0102 | IA/内容模型 | 冻结内容对象与关系图谱 | 对象关系图 | T-0101 | 1 | Topic/Product/Injury/Litigation/Update/FAQ 关系明确 |
| T-0103 | IA/内容模型 | 冻结 taxonomy 体系与命名 | taxonomy 字典 | T-0102 | 1 | 命名统一、无重叠 |
| T-0104 | IA/内容模型 | 定义关系表字段与 relation_type 枚举 | `wp_medlaw_relations` 设计 | T-0102 | 1 | 可支持 N:N+排序 |
| T-0105 | IA/内容模型 | 输出页面蓝图（各模板内容骨架） | 页面蓝图文档 | T-0101 | 1 | 每类页均有固定章节 |
| T-0106 | IA/内容模型 | 冻结 tone guide 与禁用词 | tone guide | T-0003 | 1 | 禁用词与替代表达明确 |
| T-0107 | IA/内容模型 | 冻结 disclaimer 与 consent 主文案 | 法律文案基线 | T-0003 | 1 | Legal reviewer 签字 |
| T-0201 | 主题基础 | 初始化主题骨架（style/functions/theme.json/templates/parts/patterns/assets） | 主题目录 | T-0005 | 1 | 主题可激活 |
| T-0202 | 主题基础 | 建立容器与栅格 token | `theme.json` 布局 token | T-0201 | 1 | 桌面/平板/手机布局稳定 |
| T-0203 | 主题基础 | 建立字体、字号、行高、间距 token | `theme.json` typography/spacing | T-0202 | 1 | 长文阅读密度合格 |
| T-0204 | 主题基础 | 建立色板与边框/阴影策略 | color token | T-0202 | 0.5 | 页面无广告站观感 |
| T-0205 | 主题基础 | 实现全站 Header Shell（含语言切换位） | `parts/header.html` | T-0201 | 1 | 导航与语言入口稳定 |
| T-0206 | 主题基础 | 实现全站 Footer Shell（含免责声明位） | `parts/footer.html` | T-0201,T-0107 | 1 | Footer 合规文本固定 |
| T-0207 | 主题基础 | 配置编辑器样式与限制（editor styles） | 编辑器样式文件 | T-0203 | 0.5 | 编辑器接近前台效果 |
| T-0208 | 主题基础 | 配置全局 spacing/section rhythm | 节奏规范 | T-0203 | 0.5 | 页面垂直节奏一致 |
| T-0301 | 模板/Pattern | 开发 `front-page.html` 基础骨架 | 首页模板 | T-0205,T-0206 | 1 | 首页结构符合蓝图 |
| T-0302 | 模板/Pattern | 开发 `page-about.html` | About 模板 | T-0205,T-0206 | 0.5 | 结构锁定可编辑 |
| T-0303 | 模板/Pattern | 开发 `page-case-review.html` | Case Review 页面模板 | T-0205,T-0206 | 0.5 | 可挂载 intake 区块 |
| T-0304 | 模板/Pattern | 开发 `archive-med_topic.html` | Topic 归档模板 | T-0201,T-0101 | 0.5 | 支持专题列表 |
| T-0305 | 模板/Pattern | 开发 `single-med_topic.html` | Topic 详情模板 | T-0304 | 1 | 文章主栏+侧栏稳定 |
| T-0306 | 模板/Pattern | 开发 `single-med_product.html` | Product 模板 | T-0305 | 1 | 支持 key facts/FAQ |
| T-0307 | 模板/Pattern | 开发 `single-med_injury.html` | Injury 模板 | T-0305 | 1 | 结构完整 |
| T-0308 | 模板/Pattern | 开发 `single-med_litigation.html` | Litigation 模板 | T-0305 | 1 | 结构完整 |
| T-0309 | 模板/Pattern | 开发 `archive-med_update.html` | Update 归档模板 | T-0201 | 0.5 | 可分页、可过滤 |
| T-0310 | 模板/Pattern | 开发 `single-med_update.html` | Update 详情模板 | T-0309 | 0.5 | 支持来源/时间信息 |
| T-0311 | 模板/Pattern | 建立 `hero-editorial` pattern | Pattern 文件 | T-0301 | 0.5 | 可复用、样式稳定 |
| T-0312 | 模板/Pattern | 建立 `topic-grid-three-up` pattern | Pattern 文件 | T-0301 | 0.5 | 三栏响应式稳定 |
| T-0313 | 模板/Pattern | 建立 `authority-grid-four-up` pattern | Pattern 文件 | T-0301 | 0.5 | 四栏响应式稳定 |
| T-0314 | 模板/Pattern | 建立 `article-with-rail` pattern | Pattern 文件 | T-0305 | 1 | 桌面 8/4 或 7/5 |
| T-0315 | 模板/Pattern | 建立 `faq-accordion` pattern/区块 | Pattern/Block | T-0305 | 1 | 键盘可访问、可 schema |
| T-0316 | 模板/Pattern | 建立 `update-rail` pattern | Pattern 文件 | T-0301 | 0.5 | 可接 Query Loop |
| T-0317 | 模板/Pattern | 建立 `case-review-teaser` pattern | Pattern 文件 | T-0305 | 0.5 | 文案可替换 |
| T-0318 | 模板/Pattern | 建立 `closing-cta-band` pattern | Pattern 文件 | T-0301 | 0.5 | CTA 不超过层级限制 |
| T-0319 | 模板/Pattern | 建立 `footer-disclaimer-bilingual` pattern | Pattern 文件 | T-0107,T-0206 | 0.5 | 双语免责声明同步 |
| T-0320 | 模板/Pattern | 实施 template locking 策略 | 锁定配置 | T-0311~T-0319 | 1 | 编辑器不可破坏结构 |
| T-0401 | MU Plugin | 创建 `mu-plugins/medlaw-core` 引导结构 | 插件骨架 | T-0005 | 1 | 插件自动加载稳定 |
| T-0402 | MU Plugin | 注册 CPT：topic/product/injury/litigation/update/faq/profile | PostTypes 模块 | T-0401,T-0102 | 1.5 | 后台可创建各对象 |
| T-0403 | MU Plugin | 注册 Taxonomy（8类） | Taxonomies 模块 | T-0401,T-0103 | 1 | 分类可分配和筛选 |
| T-0404 | MU Plugin | 创建关系表 migration：`wp_medlaw_relations` | Migration 脚本 | T-0401,T-0104 | 1 | 激活后自动建表 |
| T-0405 | MU Plugin | 关系写入/读取服务层 | Relationships 服务 | T-0404 | 1.5 | 支持 N:N、排序 |
| T-0406 | MU Plugin | 后台关系编辑面板（meta box） | AdminMeta 模块 | T-0405 | 1.5 | 编辑可维护关联顺序 |
| T-0407 | MU Plugin | Query helper（related 内容聚合） | Query 模块 | T-0405 | 1 | 前台可按对象聚合 |
| T-0408 | MU Plugin | 内容发布态约束与数据校验 | Validation 逻辑 | T-0402,T-0403 | 0.5 | 非法关系无法保存 |
| T-0409 | MU Plugin | 后台列表优化（筛选、列） | Admin 列表增强 | T-0402,T-0403 | 0.5 | 编辑效率可接受 |
| T-0501 | REST API | 注册 `/medlaw/v1/topics` 与详情路由 | Routes: topics | T-0402,T-0407 | 1 | 仅公开已发布内容 |
| T-0502 | REST API | 注册 `/products` 与详情路由 | Routes: products | T-0402,T-0407 | 1 | 支持 topic/filter |
| T-0503 | REST API | 注册 `/injuries/{slug}` 路由 | Routes: injuries | T-0402,T-0407 | 0.5 | 可返回关联对象 |
| T-0504 | REST API | 注册 `/litigations/{slug}` 路由 | Routes: litigations | T-0402,T-0407 | 0.5 | 可返回关联对象 |
| T-0505 | REST API | 注册 `/updates` 路由 | Routes: updates | T-0402,T-0407 | 0.5 | 首页可自动聚合更新 |
| T-0506 | REST API | 注册 `/faqs` 与 `/search` 路由 | FAQ/Search routes | T-0402,T-0407 | 0.5 | 查询稳定且可分页 |
| T-0507 | REST API | API 缓存策略（对象缓存+失效策略） | 缓存层 | T-0501~T-0506 | 1 | 命中率和时效符合预期 |
| T-0508 | REST API | 前台模板绑定 API 数据 | 模板数据适配层 | T-0310,T-0501~T-0506 | 1.5 | 首页和详情页动态化 |
| T-0601 | Case Review | 建表：`wp_medlaw_case_reviews` | Migration | T-0401 | 1 | 自定义表创建成功 |
| T-0602 | Case Review | 建表：`wp_medlaw_case_review_audit` | Migration | T-0401 | 0.5 | 审计表创建成功 |
| T-0603 | Case Review | 实现字段级加密模块（libsodium） | Encryption 模块 | T-0601 | 2 | 敏感字段落库为密文 |
| T-0604 | Case Review | 密钥版本与轮换策略 | Key version 机制 | T-0603 | 1 | 支持解密历史数据 |
| T-0605 | Case Review | `POST /case-reviews` 提交接口 | 提交路由 | T-0603 | 1.5 | 返回 submission id |
| T-0606 | Case Review | 提交限流、honeypot、字段校验 | Validation 模块 | T-0605 | 1 | 异常流可控 |
| T-0607 | Case Review | `POST /case-reviews/{id}/attachments` 签名上传 | 上传路由 | T-0601 | 1.5 | 附件默认私有 |
| T-0608 | Case Review | 通知服务（仅 ID + 后台链接） | Notification 模块 | T-0605 | 0.5 | 邮件无敏感正文 |
| T-0609 | Case Review | 后台 capability：`review_case_submissions` | 权限模块 | T-0601 | 0.5 | 仅授权用户可访问 |
| T-0610 | Case Review | 后台审查界面（列表/详情/状态） | Admin review screen | T-0609,T-0605 | 1.5 | 可审查并更新状态 |
| T-0611 | Case Review | 审计日志记录（查看/下载/状态变更） | AuditLog 模块 | T-0602,T-0610 | 1 | 审计记录完整 |
| T-0612 | Case Review | Case Review 前端分步表单区块 | 自定义区块 | T-0303,T-0605 | 2 | 5步流程可用 |
| T-0613 | Case Review | thanks 页面 noindex 与合规文案 | 页面规则 | T-0107,T-0612 | 0.5 | noindex 与文案生效 |
| T-0614 | Case Review | 安全回归（注入、越权、上传） | 安全测试报告 | T-0601~T-0613 | 1.5 | 关键漏洞清零 |
| T-0701 | 双语/I18n | 所有主题字符串 i18n 化 | 国际化文本 | T-0201 | 1 | 未硬编码展示文案 |
| T-0702 | 双语/I18n | MU Plugin 字符串 i18n 化 | 国际化文本 | T-0401 | 0.5 | 插件文本可翻译 |
| T-0703 | 双语/I18n | 集成 WPML/Polylang 并验证内容映射 | 多语言插件配置 | T-0701,T-0702 | 1.5 | `/en/` `/zh/` 路由可用 |
| T-0704 | 双语/I18n | 语言切换组件（Header+Footer） | 语言切换 UI | T-0205,T-0206,T-0703 | 0.5 | 全站可见且可切换 |
| T-0705 | 双语/I18n | 建立术语表 `docs/content/glossary.md` | 术语表文件 | T-0106 | 0.5 | 关键术语统一 |
| T-0706 | 双语/I18n | 建立翻译审校流程与状态字段 | 工作流文档/字段 | T-0703,T-0705 | 1 | 可追踪“待更新”状态 |
| T-0707 | 双语/I18n | `hreflang` 与 canonical 策略实现 | SEO 标记 | T-0703 | 0.5 | 搜索引擎识别正确 |
| T-0801 | QA/a11y | 首页、专题、产品、更新页面功能回归 | 功能测试报告 | T-0508,T-0310 | 1.5 | 核心链路通过 |
| T-0802 | QA/a11y | 表单与 intake 提交回归 | 表单测试报告 | T-0612 | 1 | 正常流与异常流通过 |
| T-0803 | QA/a11y | 可访问性审计（键盘/ARIA/对比度/lang） | a11y 报告 | T-0315,T-0703 | 1.5 | 无 P1/P2 阻断 |
| T-0804 | QA/a11y | SEO 审计（title/meta/schema/hreflang/internal links） | SEO 报告 | T-0707,T-0508 | 1 | 关键项通过 |
| T-0805 | QA/a11y | 性能基线（LCP/CLS/JS 负载） | 性能报告 | T-0508 | 1 | 首页与关键模板达标 |
| T-0806 | QA/a11y | 安全审计复检（2FA/WAF/权限） | 安全复检报告 | T-0614 | 1 | 红线项清零 |
| T-0807 | QA/a11y | 法律文案全站复核 | 法律复核清单 | T-0107,T-0319,T-0613 | 1 | 全站文案签字 |
| T-0808 | QA/a11y | UAT（编辑、审校、发布、撤回） | UAT 记录 | T-0409,T-0706 | 1 | 编辑流可用 |
| T-0901 | 上线 | 发布 checklist 固化（回滚、告警、联系人、Lightsail SSH 迁移） | 发布清单 | T-0801~T-0808 | 0.5 | 具备回滚路径与 SSH 迁移步骤 |
| T-0902 | 上线 | Lightsail SSH 迁移发布与 smoke test | 发布记录 | T-0901 | 0.5 | 关键页面在线稳定 |
| T-0903 | 上线 | 上线后 72h 监控（表单、错误、性能） | 监控报告 | T-0902 | 1 | 无重大事故 |
| T-0904 | 上线 | 迭代 backlog 归档（V1.1） | 后续需求池 | T-0903 | 0.5 | 次级需求可排期 |

## 5. 并行执行建议（压缩周期）

- 轨道 A：`T-0101` 到 `T-0320`（内容蓝图+主题模板）
- 轨道 B：`T-0401` 到 `T-0508`（内容插件+API）
- 轨道 C：`T-0601` 到 `T-0614`（安全 intake）
- 轨道 D：`T-0701` 到 `T-0808`（双语+QA）
- 轨道 E：`T-0901` 到 `T-0904`（Lightsail SSH 迁移发布+监控归档）

并行约束：
- `T-0603` 加密模块完成前，不允许接入真实敏感数据。
- `T-0107` 文案未签字前，不允许上线页脚/表单终稿。
- `T-0806` 安全复检通过前，不允许正式发布。

## 6. 发布门禁（Go/No-Go）

- `Gate-1` 架构：对象模型、关系模型、模板蓝图全部冻结。
- `Gate-2` 合规：免责声明、同意文本、禁用词清单已签字。
- `Gate-3` 安全：字段级加密、权限隔离、审计日志、附件私有化均通过。
- `Gate-4` 质量：功能、a11y、SEO、性能报告无阻断项。
- `Gate-5` 运维：回滚预案、联系人、监控告警渠道可用。
- `Gate-6` 迁移：本地到 Lightsail 的 SSH 迁移 runbook、脚本与 smoke 流程可执行。

## 7. PR 切分建议（与任务清单对应）

- PR-1 `docs/architecture-freeze`：`T-0001` 到 `T-0107`
- PR-2 `feat/theme-foundation`：`T-0201` 到 `T-0320`
- PR-3 `feat/content-model-api`：`T-0401` 到 `T-0508`
- PR-4 `feat/case-review-security`：`T-0601` 到 `T-0614`
- PR-5 `feat/i18n-workflow`：`T-0701` 到 `T-0707`
- PR-6 `chore/qa-launch`：`T-0801` 到 `T-0904`

## 8. 最小可上线范围（MVP）

- 模板：Home + Topic + Product + Case Review
- 数据：Topic/Product/Injury/Update/FAQ
- 安全：字段级加密 + 附件私有化 + 审计日志
- 双语：`/en/` `/zh/` 的基础切换与核心页面双语
- 质量：安全/SEO/a11y 三类审计通过
- 环境：本地 Docker 可完整验收，生产通过 Lightsail SSH 迁移发布

以上即该方案对应的完整可执行任务清单，可直接拆分为项目管理工具中的 Epic/Story/Task。
