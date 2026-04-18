# MedLaw 主题级 WordPress UI Layout System 深度研究报告

## 执行摘要

唯一外部参考页为 entity["organization","Ankin Law","Chicago law firm"] 的 workers’ compensation 页面。该页可见的结构非常明确：开篇 Hero、紧随其后的目录导航、信任证明与结果数字、内嵌咨询表单、步骤式说明、场景分组、FAQ 双层问答、知识中心交叉链接，以及带语言入口的重型页脚；换句话说，它不是“卡片站”，而是“长文型法律编辑页 + 转化入口”的复合版式。对 MedLaw 来说，最值得借鉴的是这种纵向信息节奏和结构密度，而不是它的高压营销语气、频繁的电话号召、结果金额压场和表单打断。由于单一允许来源并不公开精确色板、断点、主题或插件堆栈，本报告将这些视为未指明项，并据此为 MedLaw 提供一套更适合双语、编辑部风格、医学素养导向、非煽动语气、Gutenberg 模式化且模板锁定的主题级 UI Layout System。citeturn1view0turn2view0turn3view0

## 组件清单

参考页最重要的可复用结构是：Hero、目录导航、信任/资历段、内嵌表单、结果卡、专家提示、步骤式说明、FAQ、相关资源和重型页脚。MedLaw 需要保留这些“结构角色”，但把 CTA 压力降下来，把“赢多少钱”换成“你应了解什么、如何评估、如何提交保密信息”。citeturn1view0turn2view0turn3view0

| 组件名称 | 用途 | Props / 字段 | 响应式行为 | 无障碍备注 |
|---|---|---|---|---|
| Masthead 主导航 | 品牌、主导航、语言切换、入口 CTA | `logo`, `primaryNav[]`, `langSwitcher`, `contactLink`, `ctaLink` | ≥1024 使用 12 栏横向；<1024 折叠为抽屉菜单；语言切换放右上或抽屉底部 | 必须有 `skip-link`、键盘可开关菜单、`aria-expanded`、当前页 `aria-current` |
| Page Hero | 定位页面主题与双 CTA | `eyebrow`, `title`, `dek`, `primaryCTA`, `secondaryCTA`, `keyFacts[]` | 桌面 7/5 或 8/4；平板改 1 列；移动端 CTA 纵向堆叠 | 单页仅一个 `h1`；CTA 可聚焦；不要把关键信息仅放背景图 |
| Section TOC 目录导航 | 长页面锚点导航 | `title`, `anchors[]`, `sticky`, `maxDepth` | 桌面吸附侧栏或页内横条；移动端折叠成 `<details>` | 使用 `nav[aria-label="On this page"]`；滚动同步不能劫持焦点 |
| Editorial Lede 引言区 | 承接 Hero，给出“这页回答什么问题” | `lede`, `summaryBullets[]`, `note` | 宽度限制在正文 measure；移动端单列 | 段落宽度受控；列表使用真实 `<ul>` |
| Trust / Coverage Strip | 用 3-4 个短项建立可信度 | `items[]`（如双语、医学素养、诉讼跟踪、保密评估） | 桌面 4 列；平板 2 列；移动端 1 列 | 图标必须有 `aria-hidden`；文字不可只靠颜色区分 |
| Inline Case Review Teaser | 在正文中期引导评估，而不是直接强行表单 | `title`, `body`, `cta`, `disclaimerShort` | 桌面 2 列；移动端 1 列 | 明确说明非法律意见；按钮文案直白，不要“立即致电” |
| Metrics / Status Cards | 展示“状态型事实”，不做夸张战绩 | `label`, `value`, `context`, `updatedAt` | 桌面 3-4 列；移动端横向滚动或 1 列 | 数字卡必须有语义标题；避免只用颜色表达状态 |
| Credential / Note Callout | 参考页中多次出现的 Pro Tip；MedLaw 改为“医学法律说明” | `heading`, `body`, `author`, `role`, `portrait?` | 桌面左媒体右文案；移动端上下排 | 引文用 `<blockquote>`；作者信息作为正文补充而非图片文字 |
| Editorial Section | 主体长文内容单元 | `heading`, `body`, `subsections[]`, `quote?`, `list?` | 始终保持单列正文阅读宽度；可嵌入窄图/信息框 | 严格 `h2 > h3` 层级；不得跳级 |
| Step Timeline | 把复杂流程写成步骤 | `steps[]` each `{title, body}` | 桌面可两列交错；移动端单列 | 步骤号不能仅为视觉元素；建议 `<ol>` |
| Relationship List | 相关产品/伤害/诉讼/更新的交叉链接 | `heading`, `relationType`, `items[]`, `cta?` | 桌面 2-3 列；移动端 1 列 | 锚文本应描述目的地；不要只写 “Learn more” |
| FAQ Accordion | 承接搜索意图与用户疑问 | `items[] {q,a}`, `schema?`, `category?` | 桌面与移动端都用手风琴；默认全部折叠 | 使用按钮控制展开；`aria-controls`、`aria-expanded` 必须正确 |
| Update / Knowledge Cards | 最近更新、相关文章、知识中心入口 | `eyebrow`, `title`, `excerpt`, `date`, `link` | 桌面 3 列；平板 2 列；移动端 1 列 | 标题是主可点击对象；摘要截断需保持可读 |
| Closing CTA Band | 页面尾部唯一强 CTA 区 | `title`, `body`, `primaryCTA`, `secondaryCTA`, `note` | 桌面 2 列；移动端纵排 | 不要弹窗；保留联系方式的替代路径 |
| Footer Disclosure Stack | 运营主体、免责声明、隐私、语言、导航、联系 | `operator`, `disclaimer`, `contact`, `footerNav[]`, `langLinks[]` | 桌面 4 列；平板 2 列；移动端 1 列分组 | 语言切换需有 `lang`/`hreflang`；法律免责声明不可折叠隐藏 |

## 页面模板与线框

参考页的页面节奏不是“每一屏一个卡片模块”，而是“少量强入口 + 很长的解释主体 + 明确的锚点导航 + 后段 FAQ 与资源链接”。它同时展示了目录、步骤、结果证明、相关实践领域、知识中心和语言入口，说明 MedLaw 的模板要优先构建“阅读路径”，不是“营销拼贴”。citeturn1view0turn2view0turn3view0

```mermaid
flowchart LR
  Home[Homepage] --> Topic[Topic]
  Topic --> Product[Product]
  Topic --> Injury[Injury]
  Product --> Litigation[Litigation]
  Injury --> Litigation
  Topic --> Update[Update / Blog]
  Product --> CaseReview[Case Review]
  Injury --> CaseReview
  Home --> About[About]
  Home --> FAQ[FAQ]
```

| 模板 | 目标 | ASCII 线框 | 关键模式 / 区块 |
|---|---|---|---|
| Homepage | 做“内容入口 + 轻转化” | `Header → Hero → Mission → Topic x3 → What We Review x4 → Case Review Teaser → Recent Updates x3 → Closing CTA → Footer` | `home-hero`, `editorial-intro`, `topic-grid`, `review-pillars-grid`, `case-review-teaser`, `update-query`, `closing-cta`, `footer-disclosure` |
| Topic | 组织一个专题的总览 | `Header → Hero + Key Facts → TOC → Overview → Linked Products → Linked Injuries → Litigation Snapshot → Recent Updates → FAQ → CTA → Footer` | `topic-hero`, `section-nav`, `relationship-list`, `status-cards`, `faq-stack` |
| Product | 讲清产品是什么、有哪些已报告伤害、目前到什么阶段 | `Header → Hero + Product Facts → TOC → What It Is → Reported Injuries → Safety/Research Timeline → Litigation Status → Who May Qualify → Related Updates → FAQ → Closing CTA → Footer` | `key-facts`, `editorial-section`, `timeline`, `status-badges`, `relationship-list`, `faq-stack` |
| Injury | 从伤害视角组织信息 | `Header → Hero + Injury Snapshot → TOC → Clinical Overview → Related Products → How Review Works → Record Checklist → Related Litigation → FAQ → CTA → Footer` | `injury-hero`, `checklist`, `relationship-list`, `faq-stack` |
| Litigation | 用“案件进展页”替代营销页 | `Header → Hero + Status Badge → TOC → Case Overview → Key Dates Timeline → Orders / Filings Summary → Linked Products & Injuries → Process Expectations → FAQ → Closing CTA → Footer` | `litigation-status`, `timeline`, `document-link-list`, `faq-stack` |
| Update / Blog | 单篇更新页，偏出版物气质 | `Header → Article Hero → Meta → Summary Box → Body → Related Topic/Product/Injury → Next/Prev → Case Review Teaser → Footer` | `article-header`, `summary-box`, `post-content`, `relationship-list`, `case-review-teaser` |
| Case Review | 专门承接保密评估，不在所有页面强推完整表单 | `Header → Hero → Important Disclaimer → Secure Form → What to Prepare → Privacy / Privilege Note → FAQ → Contact Alternative → Footer` | `case-review-form`, `prep-checklist`, `disclosure-block`, `faq-stack` |
| About | 把背景、方法、资源写成可信度页面 | `Header → Hero → Founder Credentials → Approach Pillars → Medical-Legal Fluency → Partner Resources → Bilingual Access → CTA → Footer` | `about-hero`, `profile-callout`, `pillar-grid`, `closing-cta` |
| FAQ | 把高频问题从各页抽离为系统问答 | `Header → Hero → Category Tabs → Accordion Groups → Still Need Help CTA → Footer` | `faq-tabs`, `faq-stack`, `closing-cta` |
| Footer 模板部件 | 全站统一的法律与信任底座 | `Operator → Disclaimer → Footer Nav → Contact → Language Switch → Privacy / Terms` | `footer-disclosure`, `language-switcher`, `contact-stack` |

MedLaw 的 About 模板里，创始人资料区应突出 entity["people","Keke Feng","California attorney"] 的制药行业与联邦诉讼背景，但版式上仍应服从编辑型阅读路径，而非个人品牌海报式堆砌。

## 设计令牌与版式规则

参考页通过“长文 + 目录 + 结构化分段”获得信息密度，但由于这次仅允许研究单页公开内容，无法严谨确认其精确色板、断点或字体栈；因此以下令牌全部作为 MedLaw 的推荐默认值，目标是保留其编排强度，同时把视觉语气拉回“冷静、中性、权威、非广告化”。citeturn1view0turn2view0

| 令牌类别 | 推荐值 |
|---|---|
| `font-family-body` | `Inter, "Noto Sans TC", "Noto Sans SC", "PingFang TC", "Microsoft YaHei", sans-serif` |
| `font-family-ui` | 同 `body`，先不引入第二套品牌字，避免 EN/ZH 风格断裂 |
| `font-size-xs` | 12px |
| `font-size-sm` | 14px |
| `font-size-md` | 16px |
| `font-size-lg` | 18px |
| `font-size-xl` | 20px |
| `font-size-2xl` | 24px |
| `font-size-3xl` | 30px |
| `font-size-4xl` | 36px |
| `font-size-5xl` | 48px |
| `line-height-body` | 1.7 |
| `line-height-heading` | 1.15–1.25 |
| `space-1` ~ `space-10` | `4, 8, 12, 16, 24, 32, 48, 64, 96, 128px` |

| 颜色角色 | Hex | 用途 |
|---|---:|---|
| Ink | `#15212B` | 主文字、主标题 |
| Graphite | `#24323F` | 次级标题、按钮描边 |
| Slate | `#5E6B78` | 次级正文、元信息 |
| Line | `#D7DEE4` | 边框、分隔线 |
| Mist | `#EEF3F5` | 浅背景区、信息框 |
| Paper | `#F7F6F2` | 全站背景 |
| White | `#FFFFFF` | 反白文本区 |
| Accent | `#2F5B73` | 主按钮、链接、状态强调 |
| Accent Soft | `#DCE8EE` | 轻强调背景 |
| Teal Quiet | `#2E6F6A` | 次级状态强调，仅少量使用 |

| 按钮样式 | 规则 |
|---|---|
| Primary | `Accent` 实心，白字，圆角 999px，悬停加深为 `#264B5F`，不使用营销红 |
| Secondary | 透明底 + `Graphite` 描边，深色文字 |
| Tertiary | 文本链式按钮，带底部边线或下划线 |
| CTA 频率 | 首页 2 处强 CTA 足够；内容页 1 个中段 teaser + 1 个尾段 CTA；禁止弹窗 |

| 网格与容器 | 推荐值 |
|---|---|
| Mobile | 4 列，左右内边距 16px |
| Tablet | 8 列，左右内边距 24px |
| Desktop | 12 列，左右内边距 32px |
| `contentSize` | 720px |
| `readingMeasure` | 68ch 左右；中文正文控制在约 34–38 个全角字符的视觉宽度 |
| `wideSize` | 1120px |
| `fullWidth` | 1280px |
| Breakpoints | `480 / 768 / 1024 / 1280 / 1440` |

| 卡片规则 | 规则 |
|---|---|
| 使用范围 | 卡片只用于 Topic、Updates、Related Content、Status Summary；正文解释不进卡片 |
| 等高 | 同一行卡片必须等高，使用 `display:flex` + `flex-direction:column` |
| 标题截断 | 2 行以内，超出 `line-clamp: 2` |
| 摘要截断 | 4 行以内，超出 `line-clamp: 4` |
| CTA 对齐 | 永远贴底，不能随摘要长度漂移 |
| 元信息 | 一行内显示日期/分类，超出省略 |
| 升级规则 | 若内容超过约 90–120 词，不再做卡片，提升为 Editorial Section |
| 图片 | 非必要不加；若使用，主比率统一 16:9 或 4:3 |

## Gutenberg 模式与区块策略

参考页最强的地方不是单个视觉组件，而是可重复的“结构片段”：Hero、TOC、步骤、资格/场景列表、FAQ、相关资源和重型页脚。MedLaw 应把这些抽象为 Gutenberg Pattern 与少量 Dynamic Block，而不是继续靠自由拼装卡片页。这样才适合模板锁定、多语言和后期运营。citeturn1view0turn2view0turn3view0

| Pattern 名称 | 用途 | 主要字段 | Static / SSR |
|---|---|---|---|
| `medlaw/home-hero` | 首页 Hero | `eyebrow`, `title`, `dek`, `primaryCTA`, `secondaryCTA` | Static |
| `medlaw/editorial-intro` | Mission / Intro | `heading`, `body`, `summaryBullets[]` | Static |
| `medlaw/topic-grid` | 首页专题入口 | `sectionTitle`, `cards[]` | Static，卡片数据可人工维护或改由 Query Loop |
| `medlaw/review-pillars-grid` | What We Review / Why MedLaw | `items[]` | Static |
| `medlaw/case-review-teaser` | 中段轻转化 | `title`, `body`, `cta`, `note` | Static |
| `medlaw/editorial-section` | 长文标准段 | `heading`, `content`, `aside?` | Static |
| `medlaw/step-timeline` | 过程说明 | `steps[]` | Static |
| `medlaw/update-query` | 最近更新 | `title`, `queryArgs`, `cta` | 依赖动态 Query |
| `medlaw/faq-stack` | FAQ 区 | `items[]`, `schema`, `category` | Static 或 Dynamic |
| `medlaw/closing-cta` | 页尾 CTA | `title`, `body`, `primaryCTA`, `secondaryCTA` | Static |
| `medlaw/footer-disclosure` | 页脚合规模块 | `operator`, `disclaimer`, `links[]`, `langLinks[]` | Dynamic，读取站点选项 |

| 自定义区块 | 用途 | 字段 | SSR / Static |
|---|---|---|---|
| `medlaw/section-nav` | 从 H2/H3 自动生成目录 | `title`, `maxDepth`, `sticky` | SSR |
| `medlaw/key-facts` | 顶部事实摘要条 | `items[] {label, value}` | Static 或从 Meta 读取 |
| `medlaw/relationship-list` | 产品/伤害/诉讼/更新关联列表 | `relationKind`, `heading`, `limit`, `layout` | SSR |
| `medlaw/update-cards-query` | 过滤后的更新卡片 | `postType`, `taxonomy`, `count`, `lang` | SSR |
| `medlaw/case-review-form` | 安全表单前端 | `successMessage`, `privacyNote`, `sourceContext` | SSR |
| `medlaw/status-badge` | 诉讼/更新状态标签 | `label`, `state`, `updatedAt` | Static |
| `medlaw/disclosure-stack` | 法律免责声明 + 运营主体 | `operator`, `disclaimer`, `attorneyAdvertising` | SSR |
| `medlaw/language-switcher` | EN/ZH 切换 | `style`, `showCurrent` | SSR |

**模板锁定策略**

- `front-page.html`、`single-product.html`、`single-injury.html`、`single-litigation.html`、`page-case-review.html`、`page-about.html`、`page-faq.html` 使用**页面骨架锁定**：外层 `templateLock="all"`。
- 骨架内部允许编辑的只有 `post-content` 或指定的 `contentOnly` Group；普通作者只能改文案，不能改节奏、栅格和免责声明。
- Header、Footer、Case Review Teaser、Disclosure 使用**同步 Pattern**；更新全站时改一处即可。
- Editorial Body 区内部只开放：`paragraph`, `heading`, `list`, `quote`, `table`, `details`, `separator`, `image`。禁用任意列布局与任意 Spacers 滥用。
- 不创建任何 Popup Pattern；所有 CTA 都是页面内联。

## WordPress 实施方案

单从允许研究的参考页可以确认的是：它采用了定制化长文着陆页结构、有目录、内嵌咨询、FAQ、知识中心交叉链接和页脚语言入口；但无法严谨断定其底层主题、插件或 Page Builder 具体栈。因此，MedLaw 的实现不应去猜源站是不是某个构建器，而应直接走原生 Block Theme + mu-plugin 的可维护方案。参考页的结构很强，但同时也展示了过度 CTA 和营销表单打断，这两点要在 MedLaw 中有意识削弱。citeturn1view0turn2view0turn3view0

**推荐文件结构**

```text
wp-content/
  mu-plugins/
    medlaw-core/
      medlaw-core.php
      src/
        PostTypes/
          Topic.php
          Product.php
          Injury.php
          Litigation.php
          Update.php
          FaqItem.php
        Taxonomies/
          TopicArea.php
          ProductCategory.php
          InjurySystem.php
          LitigationStage.php
          UpdateType.php
        Relations/
          RelationRepository.php
          RelationTable.php
        Rest/
          CaseReviewController.php
          ReferenceDataController.php
        Storage/
          CaseReviewTable.php
          AuditLogTable.php
        Security/
          Encryptor.php
          RateLimiter.php
        Support/
          Language.php
          Schema.php
  themes/
    medlaw/
      style.css
      theme.json
      functions.php
      templates/
        front-page.html
        single-product.html
        single-injury.html
        single-litigation.html
        single-update.html
        page-case-review.html
        page-about.html
        page-faq.html
        archive-update.html
      template-parts/
        header.html
        footer.html
        hero.html
      patterns/
        home-hero.php
        editorial-intro.php
        topic-grid.php
        review-pillars-grid.php
        case-review-teaser.php
        faq-stack.php
        closing-cta.php
        footer-disclosure.php
      assets/
        css/app.css
        css/editor.css
        js/case-review.js
        js/toc.js
      inc/
        setup.php
        block-styles.php
        patterns.php
        blocks.php
        queries.php
```

**CPT / Taxonomy / Relations 设计**

- CPT：`topic`, `product`, `injury`, `litigation`, `update`, `faq_item`
- Taxonomy：`product_category`, `injury_system`, `litigation_stage`, `update_type`, `topic_area`
- 关系层不建议只靠 taxonomy 硬扛；请单独建 `wp_medlaw_relations`，以支持：
  - `topic -> product`
  - `topic -> injury`
  - `product -> injury`
  - `product -> litigation`
  - `litigation -> update`
  - `product/injury -> faq_item`
- Case Review 单独建表：`wp_medlaw_case_reviews`
- 审计日志单独建表：`wp_medlaw_case_review_events`

```mermaid
erDiagram
  TOPIC ||--o{ PRODUCT : includes
  TOPIC ||--o{ INJURY : tracks
  PRODUCT ||--o{ INJURY : linked_to
  PRODUCT ||--o{ LITIGATION : involved_in
  LITIGATION ||--o{ UPDATE : updated_by
  PRODUCT ||--o{ FAQ_ITEM : has
  INJURY ||--o{ FAQ_ITEM : has
  PRODUCT ||--o{ CASE_REVIEW : referenced_in
  INJURY ||--o{ CASE_REVIEW : referenced_in
  CASE_REVIEW ||--o{ AUDIT_LOG : creates
```

**Case Review REST 端点**

| Route | 方法 | 用途 | 备注 |
|---|---|---|---|
| `/wp-json/medlaw/v1/reference-data` | `GET` | 读取产品、伤害、专题选项，供表单下拉使用 | 按当前语言返回 |
| `/wp-json/medlaw/v1/case-review` | `POST` | 写入保密评估表单 | 个人字段加密后入库 |
| `/wp-json/medlaw/v1/case-review/upload-url` | `POST` | 后续如需病历上传，返回签名上传 URL | 建议二期再做，文件不落 `uploads` 公共目录 |

**安全与存储说明**

- 姓名、邮箱、电话、时间线、自由文本说明全部**加密后再写库**。
- 仅 `product_id`, `injury_ids`, `locale`, `source_page_id`, `consent_at` 等低敏字段保留明文。
- 加密密钥放环境变量，不放数据库，不放 Git。
- 表单提交成功只发“收到通知”，不要把用户病情内容通过 email 明文转发。
- 加入速率限制、蜜罐字段、可选的无侵扰挑战验证。
- 若未来上传病历，走对象存储签名 URL，做病毒扫描与到期策略，不进公开媒体库。
- 使用 entity["company","Cloudflare","web infrastructure provider"] 做 WAF / CDN 很合适，但与 UI 系统无强耦合。

**WPML / Polylang 集成策略**

- 内容语言只做 EN / ZH，两套内容人工维护，不做自动机翻。
- 采用目录式语言：`/en/...`、`/zh/...`。
- 页面模板、Pattern、Block 一套复用，文本通过翻译字符串和翻译后的 CPT 内容输出。
- 关系查询时先找当前语言实体；若当前语言没有翻译，可回退到 canonical 对象并提示内容语言。
- Footer 和 Header 都保留语言切换；参考页把多语言入口放在页脚，MedLaw 可同时放在主导航末端与页脚。citeturn3view0

**可直接粘贴的示例代码**

`theme.json` 令牌示例：

```json
{
  "$schema": "https://schemas.wp.org/trunk/theme.json",
  "version": 3,
  "settings": {
    "appearanceTools": true,
    "layout": {
      "contentSize": "720px",
      "wideSize": "1120px"
    },
    "color": {
      "palette": [
        { "slug": "ink", "name": "Ink", "color": "#15212B" },
        { "slug": "graphite", "name": "Graphite", "color": "#24323F" },
        { "slug": "slate", "name": "Slate", "color": "#5E6B78" },
        { "slug": "line", "name": "Line", "color": "#D7DEE4" },
        { "slug": "mist", "name": "Mist", "color": "#EEF3F5" },
        { "slug": "paper", "name": "Paper", "color": "#F7F6F2" },
        { "slug": "accent", "name": "Accent", "color": "#2F5B73" },
        { "slug": "accent-soft", "name": "Accent Soft", "color": "#DCE8EE" },
        { "slug": "white", "name": "White", "color": "#FFFFFF" }
      ]
    },
    "spacing": {
      "spacingSizes": [
        { "slug": "xs", "size": "8px", "name": "XS" },
        { "slug": "sm", "size": "16px", "name": "SM" },
        { "slug": "md", "size": "24px", "name": "MD" },
        { "slug": "lg", "size": "32px", "name": "LG" },
        { "slug": "xl", "size": "48px", "name": "XL" },
        { "slug": "xxl", "size": "64px", "name": "XXL" }
      ]
    },
    "typography": {
      "fluid": true,
      "fontFamilies": [
        {
          "slug": "body",
          "name": "Body",
          "fontFamily": "Inter, \"Noto Sans TC\", \"Noto Sans SC\", \"PingFang TC\", \"Microsoft YaHei\", sans-serif"
        }
      ],
      "fontSizes": [
        { "slug": "sm", "size": "14px", "name": "Small" },
        { "slug": "md", "size": "16px", "name": "Base" },
        { "slug": "lg", "size": "18px", "name": "Large" },
        { "slug": "xl", "size": "24px", "name": "XL" },
        { "slug": "xxl", "size": "36px", "name": "2XL" }
      ]
    }
  },
  "styles": {
    "color": {
      "background": "var:preset|color|paper",
      "text": "var:preset|color|ink"
    },
    "typography": {
      "fontFamily": "var:preset|font-family|body",
      "lineHeight": "1.7"
    },
    "elements": {
      "button": {
        "border": { "radius": "999px" },
        "spacing": {
          "padding": { "top": "12px", "right": "18px", "bottom": "12px", "left": "18px" }
        }
      }
    }
  }
}
```

注册一个 `Product` CPT 和一个 taxonomy：

```php
<?php
add_action('init', function () {
    register_post_type('product', [
        'labels' => [
            'name'          => __('Products', 'medlaw'),
            'singular_name' => __('Product', 'medlaw'),
        ],
        'public'       => true,
        'has_archive'  => true,
        'show_in_rest' => true,
        'menu_icon'    => 'dashicons-pressthis',
        'supports'     => ['title', 'editor', 'excerpt', 'thumbnail', 'revisions'],
        'rewrite'      => ['slug' => 'products'],
    ]);

    register_taxonomy('product_category', ['product'], [
        'labels' => [
            'name'          => __('Product Categories', 'medlaw'),
            'singular_name' => __('Product Category', 'medlaw'),
        ],
        'public'       => true,
        'hierarchical' => true,
        'show_in_rest' => true,
        'rewrite'      => ['slug' => 'product-category'],
    ]);
});
```

Case Review REST route，写入加密字段：

```php
<?php
add_action('rest_api_init', function () {
    register_rest_route('medlaw/v1', '/case-review', [
        'methods'             => WP_REST_Server::CREATABLE,
        'callback'            => 'medlaw_handle_case_review',
        'permission_callback' => '__return_true',
        'args' => [
            'name'       => ['required' => true, 'sanitize_callback' => 'sanitize_text_field'],
            'email'      => ['required' => true, 'sanitize_callback' => 'sanitize_email'],
            'phone'      => ['required' => false, 'sanitize_callback' => 'sanitize_text_field'],
            'product_id' => ['required' => true, 'validate_callback' => 'is_numeric'],
            'injury_ids' => ['required' => false],
            'timeline'   => ['required' => false],
            'consent'    => ['required' => true],
        ],
    ]);
});

function medlaw_encrypt_field(string $value): string {
    if ($value === '') {
        return '';
    }
    $key = base64_decode(getenv('MEDLAW_CASE_REVIEW_KEY'), true);
    $nonce = random_bytes(SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
    return base64_encode($nonce . sodium_crypto_secretbox($value, $nonce, $key));
}

function medlaw_handle_case_review(WP_REST_Request $request) {
    if (! $request->get_param('consent')) {
        return new WP_Error('consent_required', 'Consent is required.', ['status' => 400]);
    }

    global $wpdb;
    $table = $wpdb->prefix . 'medlaw_case_reviews';

    $ok = $wpdb->insert($table, [
        'name_enc'     => medlaw_encrypt_field((string) $request['name']),
        'email_enc'    => medlaw_encrypt_field((string) $request['email']),
        'phone_enc'    => medlaw_encrypt_field((string) $request['phone']),
        'product_id'   => (int) $request['product_id'],
        'injury_ids'   => wp_json_encode(array_map('intval', (array) $request['injury_ids'])),
        'timeline_enc' => medlaw_encrypt_field(wp_strip_all_tags((string) $request['timeline'])),
        'locale'       => determine_locale(),
        'consent_at'   => current_time('mysql', true),
        'created_at'   => current_time('mysql', true),
    ], ['%s', '%s', '%s', '%d', '%s', '%s', '%s', '%s', '%s']);

    if (! $ok) {
        return new WP_Error('db_insert_failed', 'Unable to store submission.', ['status' => 500]);
    }

    return new WP_REST_Response([
        'ok' => true,
        'id' => (int) $wpdb->insert_id,
    ], 201);
}
```

区块模式 JSON 清单示例。说明：这不是 WordPress 核心直接读取的格式，而是建议放在仓库里供构建脚本或注册器转换为 `register_block_pattern()`，便于团队维护：

```json
{
  "slug": "medlaw/home-topic-grid",
  "title": "Homepage Topic Grid",
  "description": "Editorial three-column topic cluster with restrained CTA",
  "categories": ["medlaw-home"],
  "keywords": ["topic", "cluster", "editorial"],
  "viewportWidth": 1280,
  "templateTypes": ["front-page"],
  "lock": "all",
  "content": "<!-- wp:group {\"layout\":{\"type\":\"constrained\"}} --><div class=\"wp-block-group\"><!-- wp:heading --><h2>Current Areas of Focus</h2><!-- /wp:heading --><!-- wp:columns {\"className\":\"is-style-medlaw-topic-grid\"} --><div class=\"wp-block-columns is-style-medlaw-topic-grid\"></div><!-- /wp:columns --></div><!-- /wp:group -->"
}
```

## 可访问性、SEO、性能清单与迁移说明

参考页之所以“看起来完整”，很大程度来自它把 TOC、FAQ、相关资源、知识中心和长段落放在统一的层级结构中，而不是把一切都做成碎片卡片。MedLaw 的迁移核心不是“多做几个更漂亮的卡片”，而是把现有卡片信息恢复成真正的阅读结构。citeturn1view0turn2view0turn3view0

**可访问性关键项**

- 保证每页仅一个 `h1`，Hero 下的目录从 `h2` 开始。
- TOC 必须是可聚焦导航，移动端不要做视觉假目录。
- FAQ 使用按钮控制展开，带 `aria-expanded` 和 `aria-controls`。
- 所有表单字段有显式 `<label>`、错误提示、帮助文本和必填提示。
- EN / ZH 切换时设置正确 `lang` 属性，避免读屏混淆。
- 点击热区至少 44×44px。
- 不用弹窗，不自动播放视频，不做滚动劫持动画。
- 颜色对比满足至少 WCAG AA；链接不能只靠颜色区分。

**SEO 关键项**

- 维持“长文 + 锚点 + FAQ + 交叉链接”的可索引结构。
- `Topic/Product/Injury/Litigation/Update` 都要有独立可索引 URL。
- Article 页面输出 `Article` schema；FAQ 页面才输出 `FAQPage`，不要全站滥用。
- Header 和 Footer 都保留稳定的站内导航；页面尾部总有 Related Links。
- `hreflang` 与 canonical 必须成对输出。
- 标题和摘要用内容词，不要塞满 CTA 口号。
- 每个 Product 与 Injury 页面至少链接到一个 Litigation 和两个 Update。

**性能关键项**

- 用 Block Theme，不用重型 Page Builder 叠加层。
- 关键 Query Block 走 SSR + transient 缓存。
- 图片和 iframe 延迟加载；如无必要，更新卡片不加缩略图。
- 全站字体最多 1 套家族、2 个字重文件。
- 尽量不用第三方前端库；TOC 和 FAQ 交互用极轻量原生 JS。
- 不做弹窗脚本，不挂过多追踪器。
- CSS 以模板分层，核心样式优先于可视化特效。

**把当前卡片页迁移成 Editorial Template 的方法**

| 当前问题 | 迁移动作 | 结果 |
|---|---|---|
| 首页是“卡片 + 卡片 + 卡片” | 拆成 `Hero / Mission / Topic Grid / Review Pillars / Updates / Closing CTA` 六个节奏点 | 首页从模板站变成内容入口页 |
| 一个卡片里塞 100+ 词说明 | 把长说明提升为 `Editorial Section`，卡片只保留入口职能 | 视觉减压，阅读更顺 |
| 每个模块都有 CTA | 收敛为中段 `Case Review Teaser` + 页尾 `Closing CTA` | 保持克制，不像 lead-gen |
| Topic / Product 页只是若干卡片列表 | 改为 `Hero + TOC + 长文主体 + Related Links + FAQ` | 更像出版物，也更利于 SEO |
| 手工维护 Related Links | 改为 `relationship-list` 动态区块按关系表输出 | 减少维护成本 |
| EN / ZH 用两套页面随意复制 | 用同一模板 + 翻译后的实体内容 + 语言切换 | 结构一致，便于维护 |
| 想用弹窗补转化 | 不做弹窗，把表单放专属 Case Review 页，正文只放 teaser | 符合 MedLaw 调性 |
| 目前 UI 只有卡片规则，没有正文规则 | 先定义 `readingMeasure`、heading scale、section spacing，再谈卡片 | 版式系统先于组件堆叠 |

**最短迁移路径**

1. 先落主题骨架和 token，不先修页面。
2. 把 Homepage、Product、Update 三个模板先做成锁定版。
3. 用 `topic-grid`、`editorial-section`、`faq-stack`、`case-review-teaser` 四个 Pattern 接管现有页面。
4. 新建 `Product / Injury / Litigation / Update` 四类 CPT。
5. 把旧页面中的卡片文本按“标题层级 + 正文 + FAQ + 相关链接”重排导入。
6. 最后再接 Case Review REST 与多语言。