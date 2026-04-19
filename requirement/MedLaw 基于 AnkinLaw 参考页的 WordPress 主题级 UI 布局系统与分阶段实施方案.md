# MedLaw 基于 AnkinLaw 参考页的 WordPress 主题级 UI 布局系统与分阶段实施方案

## 执行摘要

MedLaw 的目标不是再做一个传统律师获客页，而是做成“内容驱动 + 法律转化”的双语法律信息平台：首页需要承载专题入口、结构化信息、个案评估路径、自动聚合更新与清晰免责声明，整体语气必须专业、冷静、医学素养强、法律表述谨慎，而且要避免首页拥挤、过多弹窗、煽动性措辞与典型 mass-tort 广告视觉。fileciteturn0file1

对 `ankinlaw.com` 的代表性页面做站内研究后，可以看到一个高度稳定的内容模式：先用问题或资格门槛切入，再立刻给出目录；正文采用长篇、问题驱动的 H2/H3 结构；中段嵌入结果证明、FAQ、相关主题入口；转化表单的隐私和联系同意文字直接放在表单下方；页面底部再通过相关 practice areas、knowledge center 和补充 FAQ 扩展内链网络。这个模式在主力服务页、知识中心页和单一产品诉讼页上都高度一致。citeturn2view0turn3view1turn8view0turn9view0

因此，MedLaw 的正确实施方向很明确：**借 Ankin 的信息架构骨架，不借它的情绪强度。** 也就是：

- 采用 **长篇文章式版式**，而不是“全站卡片化”；
- 用 **问题驱动的标题系统** 组织内容，而不是抽象概念堆叠；
- 用 **专题—产品—伤害—诉讼—更新** 的结构化内容图谱驱动主题；
- 用 **区块主题（Block Theme）+ MU Plugin + 自定义关系与安全表单表** 来保证可维护、可扩展、可审计；
- 把 **Case Review** 做成一个受控、安全、渐进式的 intake flow，而不是普通 Contact Form；
- 实施 **`/en/` 与 `/zh/` 的系统化双语策略**，而不是页面级零散翻译。

从开发实施上看，最稳妥的架构是：

- 前台：WordPress Block Theme，负责模板、模式（patterns）、响应式布局与视觉系统；
- 核心逻辑：`mu-plugin` 负责 CPT、taxonomy、关系表、REST API、权限与 case review；
- 数据：内容对象进 WordPress 内容表；敏感 intake 数据落入独立安全表并做字段级加密；
- 管理：Gutenberg 模板锁定，确保编辑可改文字但不能破坏布局；
- 交付：先定数据模型，再做主题基础，再做模板与安全 intake，最后做多语言与 QA。
- 环境：当前阶段仅在本地 Docker dev 环境开发与验收；后续生产部署采用 AWS Lightsail 单机 + SSH 迁移（与 `glplawsuits.com-wp` 项目方式一致）。

## 代表性参考页与可借鉴的表达模式

本报告建议把下面三个站内页面作为 MedLaw 的三个“学习对象”，分别对应 **主力落地页**、**知识中心页**、**产品/伤害/诉讼页** 三类模板：

```text
https://ankinlaw.com/workers-compensation/
https://ankinlaw.com/mass-torts/mass-tort-knowledge-center/
https://ankinlaw.com/mass-torts/depo-provera-lawsuit/
```

`/workers-compensation/` 最值得借鉴的是它把“主力业务页”做成了**一页式知识中心**：顶部不是只有一句广告，而是问题切入 + 权利说明；随后立刻给出目录；再进入“为什么信任我们”“你需要知道什么”“可获得哪些权益”“下一步怎么做”“FAQ”“更多问题”等连续结构。这种页面非常适合改造成 MedLaw 的 `Topic` 或 `Topic Landing` 模板。它同时还展示了：表单不仅是 CTA，也是一块合规区域，下面要放隐私、联系同意、共享对象说明；页面中后段再补“Additional Questions”来兜住长尾搜索意图。citeturn2view0turn3view2turn4view1turn4view2turn5view0

`/mass-torts/mass-tort-knowledge-center/` 的价值在于它把“概念教育”做成了**问题目录驱动的知识中心**。目录不是抽象栏目，而是用户会搜索的自然问题：什么是 mass tort、和 class action 的区别、MDL 是什么、成本如何、一般多久、赔付机制如何。对 MedLaw 来说，这种模式非常适合 `Knowledge Hub` 或 `FAQ Hub`：它不是纯博客列表，而是结构化地回答“用户现在最需要知道什么”。citeturn3view1turn5view3

`/mass-torts/depo-provera-lawsuit/` 与 MedLaw 的目标最接近。它在第一页就完成了四件事：第一，用接触条件 + 诊断结果做入口筛选；第二，用“研究/症状/风险”把产品与伤害讲清楚；第三，用“Understanding the Lawsuit”把法律理论承接上；第四，再用 FAQ、证据要求、如何开始等模块完成转化闭环。这个结构非常适合作为 MedLaw 的 `Product` 模板底稿，尤其适合 GLP-1、Dupixent、Depo-Provera 一类页面。citeturn8view0turn9view0

这三页共同反映出的内容表达模式，可以提炼为下面这张“借鉴但不照搬”的写作矩阵。其依据均来自上面三类页面的实际组织方式。citeturn3view2turn5view3turn9view0

| 模式 | Ankin 页面中的表现 | MedLaw 应如何转译 | 不应照搬的地方 |
|---|---|---|---|
| 资格判定式开头 | 先写“如果你在某暴露后出现某诊断” | 改成更克制的“若在使用某产品后出现某类严重诊断，可提交资料进行个案评估” | 不要直接承诺赔偿、不要用恐慌式 urgency |
| 问题驱动标题 | `What Is...`、`How Long...`、`What to Do...` | 统一成“什么是…”“目前已报告了哪些问题？”“哪些情况可能需要评估？” | 不要只写抽象栏目名，例如“Research / Litigation” |
| 分步行动说明 | 工伤页和 Depo 页都告诉用户接下来做什么 | 改成“先就医—保留药物/病历—整理时间线—提交初评” | 不要像 call center 脚本一样反复敦促立即来电 |
| 研究/症状/法律三段式 | 产品页先风险与症状，再转法律理论 | 适合 MedLaw 的产品页与伤害页 | 不要把医学机制写成未经限定的因果断言 |
| FAQ 压缩解释 | 每问每答 60–140 字左右，直给结论 | 保留简洁，但加入“个案不同、需按资料评估”的谨慎边界 | 不要把 FAQ 写成夸张 CTA |
| 信任证明 | 经验、资源、成绩、团队 | MedLaw 应优先强调“医学理解、联邦诉讼经验、双语服务、结构化审阅” | 不要在 hero 大量堆“数百万赔偿”式证据 |
| 表单透明度 | 表单下方直接放 consent、privacy、communication language | MedLaw 也应把同意与免责声明做成表单内联区块 | 不要把同意文字藏在 modal 或页脚深处 |

基于这个矩阵，MedLaw 的内容开发不应从“我要写一篇关于某药的文章”开始，而应从固定的页面蓝图开始：**这页回答谁的问题、提供什么医学和法律边界、引导用户走到哪一步。** 每一页都建议沿用下面这个骨架：

1. 这页讨论的产品/问题是什么；
2. 目前已报告了哪些伤害、症状或诊断；
3. 目前研究和监管/标签/安全信息到了哪一步；
4. 目前诉讼或法律评估进展到了哪一步；
5. 哪些情况可能值得提交资料进行个案评估；
6. 个案评估通常需要哪些基础信息；
7. FAQ；
8. 保密评估入口。

这套骨架与 MedLaw brief 里对首页、专题、法律评估流程、更新与免责声明的要求是一致的。fileciteturn0file1

## 主题级 UI 布局系统规格

Ankin 的可取之处并不是“做了很多卡片”，而是它把长页面做成了**清晰、可扫读、目录化的文章界面**；而 MedLaw brief 又明确要求“clean / editorial / authority-oriented”，像法律出版物平台而不是传统 lead-gen 站。也因此，MedLaw 的主题级 UI 系统应该是 **article-first，cards-second**：正文和标题层级是核心，卡片只是辅助导航与聚合工具。citeturn2view0turn3view1turn9view0 fileciteturn0file1

建议采用以下主题基础规格。

| 设计层 | 建议规格 | 用途 |
|---|---|---|
| 容器宽度 | `--container-narrow: 720px` `--container-reading: 840px` `--container-content: 1120px` `--container-wide: 1280px` | 长文阅读、普通内容、首页大区块、全宽模块 |
| 栅格系统 | Desktop 12 栏 / Tablet 8 栏 / Mobile 4 栏；列间距 24 / 20 / 16 | 首页专题栅格、4 栏 authority grid、正文+侧栏布局 |
| 正文布局 | 桌面端 `8/4` 或 `7/5` 双栏；正文 max 760px；侧栏 280–320px | Topic/Product/Update 页面 |
| 间距令牌 | `4, 8, 12, 16, 24, 32, 48, 64, 80, 96, 128` | section padding、card spacing、vertical rhythm |
| 字体系统 | 标题建议自托管衬线体；正文/UI 建议自托管无衬线；避免远程 Google Fonts | 做出 editorial 质感并兼顾双语 |
| 字号刻度 | Display 56/64；H1 44/52；H2 34/42；H3 28/36；H4 22/30；Body-L 19/32；Body 17/29；Small 14/22 | 保持专业出版物节奏 |
| 色彩基底 | 背景偏白/暖白；正文深灰；边框浅灰；强调色低饱和蓝绿或深青；避免大面积警示红 | 权威、冷静、非广告感 |
| 圆角与阴影 | 圆角 8–12；阴影只用于微弱层次；主靠边框与留白 | 防止“模板卡片站”观感 |
| CTA 层级 | 每页最多 3 处高优先 CTA：Hero / 中段 Review Teaser / Footer Band | 控制营销密度 |

组件清单建议如下，这也是主题级 Layout System 最核心的“可复用库存”。

| 组件 | 用途 | 推荐页面 | Gutenberg 形态 | 锁定策略 |
|---|---|---|---|---|
| Header Shell | 品牌、主导航、语言切换 | 全站 | 模板部件 | 完全锁定 |
| Hero Editorial | 标题、摘要、双 CTA、可选 meta 行 | 首页 / Topic / Product / About | Pattern + 自定义字段绑定 | 外层锁定，文字可编辑 |
| Mission Intro | 两段式导语，解释页面目的 | 首页 / Topic | Pattern | 外层锁定，正文可编辑 |
| Topic Grid 3 栏 | 首页专题入口 | 首页 | Pattern | 卡片结构锁定，文案可编辑 |
| Authority Grid 4 栏 | “What We Review” 或能力说明 | 首页 / About | Pattern | 结构锁定，标题文案可编辑 |
| Article Layout | 正文、目录、侧栏、相关内容 | Topic / Product / Injury / Update | 模板 | 版式锁定 |
| Key Facts Strip | 关键信息摘要（产品、诊断、状态、更新时间） | Product / Litigation | 自定义区块 | 字段驱动 |
| FAQ Accordion | 长尾问题与结构化数据 | Topic / Product / Injury | 自定义区块 / Pattern | 问答项可编辑，结构锁定 |
| Update Card Rail | 最近研究、安全更新、相关文章 | 首页 / Topic / Product | Query Loop + Pattern | 卡片样式锁定 |
| Case Review Teaser | 不含表单的中段 review 提示 | 全站内容页 | Pattern | 文案可编辑 |
| Multi-step Case Review Form | 安全 intake 表单 | Case Review 页面 / 侧栏 | 自定义区块 | 完全由组件控制 |
| CTA Band | 页尾 CTA 区块 | 首页 / Topic / Product | Pattern | 结构锁定 |
| Related Content Rail | 相关产品、伤害、诉讼、FAQ | 内容页 | Query Loop | 仅 Query 参数可配 |
| Disclaimer Footer | 运营主体、免责声明、语言入口、隐私链接 | 全站 | 模板部件 | 完全锁定 |

在模板和 Gutenberg 维护策略上，建议执行下面这套规则：

- 用 **Block Theme + `theme.json`** 管设计令牌、排版、间距和全局样式；
- 用 **Patterns** 管常见 section：Hero、Topic Grid、Authority Grid、FAQ、CTA Band、Related Content、Updates Rail；
- 用 **Template Locking** 管结构：外层 `Group / Columns / Query` 全锁，只开放标题、摘要、按钮文字与链接；
- 用 **自定义区块** 管高风险或高结构组件：TOC、Key Facts、Case Review Form、FAQ schema；
- 重复性强的 CTA、免责声明、表单 consent 文案用 **synced patterns**；
- 首页、Topic、Product、Injury、About、Case Review 页面都使用固定模板，不允许编辑层自由拖拽布局。

其中最重要的一点是：**不要再把首页理解为“若干 section 里各放三四张 card”。** 首页要像一份法律/研究型出版物目录页：Hero 负责定位，Mission 负责可信度，Topic Grid 负责专题入口，Authority Grid 负责能力范围，Case Review Preview 负责说明流程，Updates 负责内容引擎，Closing CTA 只做轻转化。这个顺序与 MedLaw brief 的首页原始结构完全一致。fileciteturn0file1

下面给出两个线框 SVG 示意。它们不是视觉稿，而是为主题模板和 Gutenberg pattern 设计提供版式共识。

**首页线框示意**

<svg viewBox="0 0 900 560" width="100%" xmlns="http://www.w3.org/2000/svg">
  <rect x="0" y="0" width="900" height="560" fill="#fafafa" stroke="#d1d5db"/>
  <text x="40" y="36" font-size="22" fill="#111827">MedLaw 首页线框</text>

  <rect x="40" y="60" width="820" height="92" fill="#ffffff" stroke="#9ca3af"/>
  <text x="60" y="105" font-size="18" fill="#111827">Hero：Headline / Subheadline / Primary CTA / Secondary CTA</text>

  <rect x="40" y="170" width="820" height="64" fill="#ffffff" stroke="#9ca3af"/>
  <text x="60" y="208" font-size="16" fill="#111827">Mission / Intro：两段正文，解释站点定位</text>

  <rect x="40" y="258" width="250" height="110" fill="#ffffff" stroke="#9ca3af"/>
  <rect x="325" y="258" width="250" height="110" fill="#ffffff" stroke="#9ca3af"/>
  <rect x="610" y="258" width="250" height="110" fill="#ffffff" stroke="#9ca3af"/>
  <text x="60" y="248" font-size="16" fill="#111827">Topic Grid 3 栏</text>

  <rect x="40" y="400" width="185" height="92" fill="#ffffff" stroke="#9ca3af"/>
  <rect x="245" y="400" width="185" height="92" fill="#ffffff" stroke="#9ca3af"/>
  <rect x="450" y="400" width="185" height="92" fill="#ffffff" stroke="#9ca3af"/>
  <rect x="655" y="400" width="205" height="92" fill="#ffffff" stroke="#9ca3af"/>
  <text x="60" y="390" font-size="16" fill="#111827">Authority Grid 4 栏</text>

  <rect x="40" y="514" width="390" height="28" fill="#ffffff" stroke="#9ca3af"/>
  <rect x="470" y="514" width="390" height="28" fill="#ffffff" stroke="#9ca3af"/>
  <text x="60" y="533" font-size="14" fill="#111827">Recent Updates Rail</text>
  <text x="490" y="533" font-size="14" fill="#111827">Closing CTA / Footer</text>
</svg>

**专题 / 产品页线框示意**

<svg viewBox="0 0 900 620" width="100%" xmlns="http://www.w3.org/2000/svg">
  <rect x="0" y="0" width="900" height="620" fill="#fafafa" stroke="#d1d5db"/>
  <text x="40" y="36" font-size="22" fill="#111827">MedLaw Topic / Product 页面线框</text>

  <rect x="40" y="60" width="820" height="86" fill="#ffffff" stroke="#9ca3af"/>
  <text x="60" y="104" font-size="18" fill="#111827">Hero：Title / Summary / CTA</text>

  <rect x="40" y="165" width="520" height="380" fill="#ffffff" stroke="#9ca3af"/>
  <text x="60" y="192" font-size="16" fill="#111827">Main Article Column</text>
  <rect x="60" y="210" width="480" height="44" fill="#f9fafb" stroke="#d1d5db"/>
  <text x="74" y="237" font-size="14" fill="#111827">What happened</text>
  <rect x="60" y="270" width="480" height="44" fill="#f9fafb" stroke="#d1d5db"/>
  <text x="74" y="297" font-size="14" fill="#111827">Reported injuries / diagnoses</text>
  <rect x="60" y="330" width="480" height="44" fill="#f9fafb" stroke="#d1d5db"/>
  <text x="74" y="357" font-size="14" fill="#111827">Current litigation / legal review</text>
  <rect x="60" y="390" width="480" height="44" fill="#f9fafb" stroke="#d1d5db"/>
  <text x="74" y="417" font-size="14" fill="#111827">Who may qualify / records needed</text>
  <rect x="60" y="450" width="480" height="76" fill="#f9fafb" stroke="#d1d5db"/>
  <text x="74" y="490" font-size="14" fill="#111827">FAQ accordion</text>

  <rect x="590" y="165" width="270" height="160" fill="#ffffff" stroke="#9ca3af"/>
  <text x="610" y="194" font-size="16" fill="#111827">Sticky Side Rail</text>
  <text x="610" y="226" font-size="14" fill="#111827">Key Facts</text>
  <text x="610" y="250" font-size="14" fill="#111827">TOC</text>
  <text x="610" y="274" font-size="14" fill="#111827">Case Review Teaser</text>

  <rect x="590" y="346" width="270" height="199" fill="#ffffff" stroke="#9ca3af"/>
  <text x="610" y="376" font-size="16" fill="#111827">Secure Case Review Form</text>
  <text x="610" y="405" font-size="14" fill="#111827">Step 1 Product / Exposure</text>
  <text x="610" y="429" font-size="14" fill="#111827">Step 2 Injury / Timing</text>
  <text x="610" y="453" font-size="14" fill="#111827">Step 3 Contact / Consent</text>
  <text x="610" y="477" font-size="14" fill="#111827">Step 4 Confirmation</text>
</svg>

## WordPress 内容模型与接口设计

Ankin 页面的内链方式说明：这个站不是把内容孤立成一堆普通页面，而是在主力落地页、知识中心、单一诉讼页之间频繁交叉引用相关 practice areas、FAQ、知识中心入口和补充文章。因此，MedLaw 也不应该用“几十个独立 page”来搭站，而应建成一个可查询的内容图谱。再结合 MedLaw brief 里已明确出现的 `GLP-1`、`Dupixent`、`Depo-Provera`、`What We Review`、`Recent Updates` 等对象，最合理的数据模型是：`专题 Topic -> 产品 Product -> 伤害 Injury -> 诉讼 Litigation -> 更新 Update -> FAQ`。citeturn3view2turn3view1turn9view0 fileciteturn0file1

```mermaid
flowchart LR
  T[Topic] --> P[Product]
  T --> I[Injury]
  T --> L[Litigation]
  P --> I
  P --> L
  P --> U[Update]
  I --> U
  L --> U
  P --> F[FAQ]
  I --> F
  L --> F
  T --> F
  PR[Profile / Attorney] --> T
  PR --> P
```

建议采用下面这套 WordPress 数据模型。

| 对象 | 技术实现 | 关键字段 | 关联 taxonomy | 关键关系 | 主要模板 |
|---|---|---|---|---|---|
| `med_topic` | CPT | 标题、摘要、hero 文案、featured products、related injuries、review CTA | `med_topic_area` | 1:N 到 Product / Injury / Litigation / Update | `archive-med_topic.html` `single-med_topic.html` |
| `med_product` | CPT | 品牌名、通用名、产品类型、暴露条件、核心风险摘要、标签更新摘要 | `med_product_type` | N:N 到 Topic / Injury / Litigation / Update | `single-med_product.html` |
| `med_injury` | CPT | 诊断名、症状摘要、医学系统、常见检查、与法律评估关系 | `med_injury_system` `med_diagnosis_type` | N:N 到 Product / Topic / FAQ / Update | `single-med_injury.html` |
| `med_litigation` | CPT | 案件名、阶段、法院/程序、当前状态、关键信号 | `med_litigation_stage` `med_jurisdiction` | N:N 到 Product / Topic / Update | `single-med_litigation.html` |
| `med_update` | CPT | 更新类型、发布日期、摘要、来源说明、相关对象 | `med_update_type` | N:N 到 Topic / Product / Injury / Litigation | `archive-med_update.html` `single-med_update.html` |
| `med_faq` | CPT | 问题、答案、适用对象、排序 | `med_faq_group` | N:N 到 Topic / Product / Injury / Litigation | 通过组件渲染，不一定单独公开 |
| `med_profile` | CPT | 律师简介、资历、语言、执照、专业领域 | `med_language_capability` | 与 Topic / Product 建立推荐关系 | `single-med_profile.html` |
| `med_case_review` | **自定义安全表，不做 CPT** | intake 数据、状态、密文、审计信息 | 无 | 与 Product / Injury / Topic 做 route 关联 | 不公开模板，仅后台列表/详情 |

搭配使用的 taxonomy 建议如下：

- `med_topic_area`：例如 `GLP-1`、`Dupixent`、`Depo-Provera`
- `med_product_type`：drug / device / combination
- `med_injury_system`：neurology / ophthalmology / dermatology / endocrine 等
- `med_diagnosis_type`：vision loss / meningioma / CTCL 等
- `med_litigation_stage`：under review / filed / MDL / coordinated proceedings / settlement
- `med_jurisdiction`：federal / state / multi-district / unknown
- `med_update_type`：research / safety / labeling / court / firm analysis
- `med_faq_group`：review process / product / injury / litigation

关系实现上，建议**不要只靠 taxonomy 硬连**。Taxonomy 适合做筛选与 faceting，但 MedLaw 需要更像知识图谱的内容编排，因此应增加一个自定义关系表，例如：

```text
wp_medlaw_relations
- id
- from_type
- from_id
- to_type
- to_id
- relation_type
- sort_order
- note
- lang
```

这样可以支持：

- 一个 Product 关联多个 Injury，但主伤害排第一；
- 一个 Update 同时关联 Product、Injury、Litigation；
- 一个 FAQ 可以挂给多个对象；
- 一个 Topic 首页可自定义 featured products 与 featured updates 的先后顺序。

REST API 设计建议如下。公开读取接口全部只暴露发布态内容；安全写接口单独处理 case review。

| Method | Route | 用途 | 权限 |
|---|---|---|---|
| `GET` | `/wp-json/medlaw/v1/topics` | 专题列表 | 公开 |
| `GET` | `/wp-json/medlaw/v1/topics/{slug}` | 专题详情，附带 featured products / injuries / latest updates | 公开 |
| `GET` | `/wp-json/medlaw/v1/products` | 产品列表，可按 topic/filter | 公开 |
| `GET` | `/wp-json/medlaw/v1/products/{slug}` | 产品详情，附带 related injuries / litigation / FAQ | 公开 |
| `GET` | `/wp-json/medlaw/v1/injuries/{slug}` | 伤害详情 | 公开 |
| `GET` | `/wp-json/medlaw/v1/litigations/{slug}` | 诉讼详情 | 公开 |
| `GET` | `/wp-json/medlaw/v1/updates` | 更新流，用于首页与专题页自动聚合 | 公开 |
| `GET` | `/wp-json/medlaw/v1/faqs` | 按对象查询 FAQ | 公开 |
| `GET` | `/wp-json/medlaw/v1/search?s=` | 站内搜索结果 | 公开 |
| `POST` | `/wp-json/medlaw/v1/case-reviews` | 提交 case review | 公共写入，带限流/验证 |
| `POST` | `/wp-json/medlaw/v1/case-reviews/{id}/attachments` | 上传附件，走签名 URL | 公共写入，短时令牌 |
| `GET` | `/wp-json/medlaw/v1/admin/case-reviews/{id}` | 后台读取单条 intake | 仅有 capability 的后台用户 |
| `POST` | `/wp-json/medlaw/v1/admin/case-reviews/{id}/status` | 更新审查状态 | 受限 |

主题模板建议至少准备下面这批：

- `front-page.html`
- `home.html` 或 `page-home.html`
- `page-about.html`
- `page-case-review.html`
- `archive-med_topic.html`
- `single-med_topic.html`
- `single-med_product.html`
- `single-med_injury.html`
- `single-med_litigation.html`
- `archive-med_update.html`
- `single-med_update.html`

并用 pattern 组合它们：

- `hero-editorial`
- `topic-grid-three-up`
- `authority-grid-four-up`
- `article-with-rail`
- `faq-accordion`
- `update-rail`
- `case-review-teaser`
- `closing-cta-band`
- `footer-disclaimer-bilingual`

## 安全 Case Review 与双语实施

MedLaw brief 已经把“individualized case review”“confidential review”“免责声明”“运营主体”和双语作为核心要求；Ankin 的多个表单页也说明，真正转化型页面不会把 consent 隐藏起来，而是把 SMS/联系同意、privacy、co-counsel sharing 等信息直接放在表单下方。因此，MedLaw 的 Case Review 不能只是一个普通联系表单，而必须是一个**带法律边界与审计要求的 intake subsystem**。fileciteturn0file1 citeturn3view2turn8view0

```mermaid
flowchart TB
  U[Visitor] --> F[Case Review Form Block]
  F --> V[Validation + Rate Limit + Honeypot]
  V --> A[medlaw/v1/case-reviews]
  A --> N[Normalizer]
  N --> E[Field-level Encryption]
  E --> D[(wp_medlaw_case_reviews)]
  E --> S[(Encrypted attachment store)]
  A --> L[(wp_medlaw_case_review_audit)]
  A --> M[Notification service]
  M --> R[Review dashboard in wp-admin]
```

建议的 Case Review 流程如下：

- **Step 1：产品/暴露信息**  
  选择或搜索产品、使用时间范围、是否持续使用、是否有品牌/通用名。
- **Step 2：伤害/诊断信息**  
  选择伤害或诊断类别、首次出现时间、是否有影像/化验/住院。
- **Step 3：治疗与时间线**  
  是否已停药/停用、简要治疗经过、是否已有病历或处方记录。
- **Step 4：联系方式与同意**  
  姓名、邮箱、电话、州/地区、联系偏好、隐私与联系同意。
- **Step 5：确认页**  
  只返回 submission ID，不返回详细内容到电子邮件。

安全实现建议如下：

- **不要把 intake 数据存成 post / postmeta**；
- 建立 `wp_medlaw_case_reviews` 与 `wp_medlaw_case_review_audit` 自定义表；
- 姓名、邮箱、电话、时间线、自由文本描述做**字段级加密**；
- 加密建议使用 `libsodium`，每条记录独立 nonce，并带 key version；
- 主密钥不入库，放在环境变量或 KMS；
- 上传附件走临时签名 URL，落对象存储并开启服务端加密；
- 邮件通知里**不要包含敏感正文**，只发 submission ID 与后台链接；
- 所有后台打开、下载、状态变更写入审计日志；
- 后台 capability 单独定义，例如 `review_case_submissions`；
- 打开 2FA、登录保护、WAF、恶意机器人拦截与速率限制；
- thanks 页面 `noindex`，避免被索引；
- 若计划 SMS/电话跟进，同意项必须分开，不做预勾选。

需要特别强调的是：任何关于“律师—当事人特权”“提交即受特权保护”的文案都应由持牌律师最终确认。更稳妥的默认表述应是：

- 我们将根据隐私政策和适用职业伦理规则处理您提交的信息；
- 提交表单本身不当然形成律师—当事人关系；
- 是否接案与是否形成代理关系，将在进一步审阅后另行确认。

这与 MedLaw brief 中要求在页脚清楚写明“不构成法律意见，也不形成律师—当事人关系”的底线是一致的。fileciteturn0file1

双语方面，建议采用：

- 公开 URL：`/en/` 与 `/zh/`
- 主题与插件层面：所有字符串使用 i18n
- 内容层面：WPML 为首选；若追求更轻量可选 Polylang Pro
- 语言切换：Header 顶部 + Footer 常驻，不隐藏在 utility menu
- 内容发布：双语内容不做“自动直翻”即上线，而是进入审校流

Ankin 页脚里能看到额外的语言入口（`Polski`、`Español`），这说明语言入口应被当作全站级导航元素，而不是零散页面功能。但 MedLaw 需要的是**系统化双语内容模型**，不是只在页脚加几个语言链接。citeturn9view0

推荐的翻译工作流如下：

1. 英文原稿完成；
2. 法律与医学审阅通过；
3. 发起中文翻译任务；
4. 中文由双语法律编辑/律师审校；
5. 术语表与固定短语同步更新；
6. 双语版本一起发布，或明确标记某语言“待更新”。

术语管理建议单独建一个 `docs/content/glossary.md`，固定以下词的中英文写法：

- mass tort / MDL / coordinated proceedings
- case review / confidential review / legal review
- reported injuries / diagnoses / safety updates / labeling developments
- product / injury / litigation / research
- generic name / brand name / prescription history / treatment timeline

关于 URL slug，建议从一开始就保持一致策略。最稳妥的初期方案是：

- 英文站：英文 slug
- 中文站：在 `/zh/` 下仍使用英文 slug  
  例如：`/zh/products/depo-provera/`

这样更易维护、避免双语 slug 失配；后续如需要中文 SEO，可再给高优先页面单独配置本地化 slug。

## 分阶段开发、仓库落位与审计清单

MedLaw 最重要的开发顺序不是“先把首页画出来”，而是**先把内容对象和模板骨架定住**。因为一旦页面很多、语言很多、表单敏感，后补数据模型会非常痛苦。下面给出建议的分阶段任务表。

| 阶段 | 预计时长 | 负责人 | 交付物 | 验收标准 |
|---|---|---|---|---|
| 架构与内容蓝图冻结 | 3–5 天 | PM / 内容策略 / 律师 | 页面清单、CPT 设计、taxonomy 设计、tone guide、词汇表 | 所有页面类型与对象关系得到确认；tone 与 disclaimer 规则书面化 |
| 主题基础设施 | 4–6 天 | WP Theme Dev / UI | `theme.json`、容器、栅格、排版令牌、颜色与间距系统、Header/Footer | 桌面/平板/手机三端容器稳定；无“卡片乱飞”现象 |
| 核心模板与 Patterns | 5–8 天 | WP Theme Dev | Home、Topic、Product、Update、About、Case Review 模板；基础 patterns | 通过区块编辑器可替换内容但不能破坏布局；Pattern 可复用 |
| 内容核心插件 | 4–6 天 | WP Backend Dev | CPT、taxonomies、关系表、Query helpers、admin meta panels | 能在后台创建 Topic/Product/Injury/Litigation/Update/FAQ 并建立关系 |
| REST API 与前台数据绑定 | 3–5 天 | Backend Dev | `/medlaw/v1/*` 路由、缓存策略、前台 query adaptor | 首页与专题页可自动拉取 updates、related items |
| 安全 Case Review 子系统 | 6–9 天 | Backend Dev / Security | intake 表、加密、上传、审计、通知、后台 review screen | 敏感字段加密、附件不公开、通知不含 PHI、审计日志完整 |
| 双语与编辑工作流 | 4–6 天 | Content Ops / Dev | `/en/` `/zh/`、语言切换、翻译流程、术语表 | 双语模板一致；语言切换正确；固定法律文案完全同步 |
| QA、审计与上线 | 4–7 天 | QA / SEO / 律师复核 | 安全报告、无障碍测试、SEO 检查、tone 合规检查、发布清单、Lightsail SSH 迁移 runbook 与 smoke 脚本 | 关键页面通过安全、SEO、a11y、内容边界四类审计，且具备从本地到 Lightsail 的可执行迁移路径 |

如果由 1 名前端 + 1 名 WP 全栈 + 1 名内容/律师 reviewer 并行推进，比较现实的节奏是 **5–7 周**；如果是单开发者串行推进，则更接近 **7–9 周**。
在真实生产域名与 SSH 主机尚未提供前，`T-0902` 仅做本地发布演练与 smoke 验证，不执行真实线上切换。

仓库落位方面，当前对话里我无法直接读取你已连接的 GitHub 仓库目录，所以这里按**标准 WordPress**与**Bedrock**两种常见方式给出建议路径。你可以直接把这套结构映射进现有仓库。

**标准 WordPress 落位**

```text
wp-content/
  themes/
    medlaw/
      style.css
      functions.php
      theme.json
      templates/
        front-page.html
        page-about.html
        page-case-review.html
        archive-med_topic.html
        single-med_topic.html
        single-med_product.html
        single-med_injury.html
        single-med_litigation.html
        archive-med_update.html
        single-med_update.html
      parts/
        header.html
        footer.html
        site-shell.html
      patterns/
        hero-editorial.php
        intro-mission.php
        topic-grid-three-up.php
        authority-grid-four-up.php
        article-with-rail.php
        faq-accordion.php
        update-rail.php
        case-review-teaser.php
        closing-cta-band.php
      assets/
        css/
          tokens.css
          components.css
          editor.css
        js/
          faq.js
          toc.js
          case-review.js
        svg/
          home-wireframe.svg
          topic-wireframe.svg

  mu-plugins/
    medlaw-core/
      medlaw-core.php
      src/
        PostTypes.php
        Taxonomies.php
        Relationships.php
        AdminMeta.php
        Query.php
        Routes.php
        CaseReview/
          Migration.php
          Repository.php
          Encryption.php
          Uploads.php
          AuditLog.php
          Notifications.php
          Permissions.php
          Validation.php
      languages/

docs/
  architecture/
    ankin-derived-ia-notes.md
    medlaw-ui-layout-system.md
    medlaw-content-model.md
    medlaw-case-review-security.md
  content/
    tone-guide.md
    bilingual-glossary.md

tests/
  e2e/
    home.spec.ts
    topic.spec.ts
    product.spec.ts
    case-review.spec.ts
  php/
    api-routes-test.php
```

**如果仓库是 Bedrock**

```text
web/app/themes/medlaw/
web/app/mu-plugins/medlaw-core/
```

**本地开发基线（当前阶段）**

- 本地运行入口：Docker Compose（WordPress + MariaDB + WP-CLI）
- 本地验证 URL：`http://localhost:8098`
- 任务执行原则：所有开发、测试、QA 报告先在本地闭环
- 上线执行原则：仅在生产参数齐备后，按 Lightsail SSH 迁移脚本执行切换

建议的 GitHub 工作方式如下：

- 先开 `docs/` PR，把 IA、UI system、content model、security flow 先合并；
- 再开 `feat/theme-foundation`，只交主题令牌、基础模板与 patterns；
- 再开 `feat/content-model`，只交 CPT/taxonomy/relations/API；
- 再开 `feat/case-review-security`，隔离高风险 intake 逻辑；
- 再开 `feat/i18n-workflow`；
- 最后一轮做 `content-seeding` 与 `qa-launch`.

最后的 QA / 审计清单，建议至少覆盖四类。

**安全**

- 所有表单提交只走 HTTPS；
- `case_reviews` 表做字段级加密；
- 附件默认私有；
- 通知邮件不带敏感正文；
- 后台权限隔离、登录 2FA；
- 访问、导出、状态变更有审计日志；
- thanks 页、后台 review 页不被搜索引擎索引。

**无障碍**

- Hero、FAQ、表单、侧栏 TOC 全键盘可操作；
- Accordion 有正确 `aria-expanded`；
- 表单错误信息与 label 一一对应；
- 颜色对比通过；
- 中文/英文页面正确声明 `lang` 属性；
- 行高与段间距适合长文阅读。

**SEO**

- 主题页、产品页、伤害页、诉讼页、更新页都有唯一标题和摘要；
- 长页自动生成 TOC；
- FAQ 组件输出 FAQ schema；
- Update 页输出 Article schema；
- 中英版本互相设 `hreflang`；
- 首页 updates 为真实 query，不是纯手工硬编码；
- 相关内容 rail 覆盖 Topic/Product/Injury/Litigation 多方向内链。

**内容与语气合规**

- 不写“保证赔偿”“一定胜诉”“立即致富式”用语；
- 对因果关系使用“reported / may be associated / under review / current litigation concerns”等谨慎限定；
- CTA 不超过预定上限，不使用弹窗轰炸；
- 页脚与表单底部都保留“不构成法律意见/不形成律师—当事人关系”；
- 所有“保密”“特权”“联邦诉讼经验”“行业内部经验”等表述都由律师最终审校；
- 首页和专题页保持出版物风格，而不是 mass-tort 广告风。MedLaw brief 对这些禁区已经说得非常清楚。fileciteturn0file1

综合来看，Ankin 最值得学习的并不是它的喊话式营销，而是它把长页面做成了**可导航、可解释、可转化**的结构。MedLaw 应该在此基础上再往前走一步：把同样的骨架做得更像医学与法律交叉的专业出版平台，把 CTA 收敛，把医学表达做扎实，把内容对象真正结构化。这样做出来的主题系统，才既撑得起首页，也撑得起未来几十个产品、伤害、诉讼与更新页面。
