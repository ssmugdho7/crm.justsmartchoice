# CRM UI/UX Guide — single source of truth

Every AI agent (Claude, Codex, …) must read this before changing any admin or client UI in this
Perfex CRM (CodeIgniter 3, PHP 8.3, jQuery 3.1.1, Bootstrap 3 + bootstrap-select, Tailwind `tw-`
utilities, green theme).

**Reference implementation (approved, live): the Superman module.**
Read it when in doubt; copy its patterns rather than inventing new ones.

| What | Where |
|---|---|
| Page views | `modules/superman/views/dashboard.php`, `settings/index.php`, `health.php`, `merge_fields.php` |
| Module sub-nav / modals | `modules/superman/views/partials/nav.php`, `partials/modals.php` |
| Styles (tokens + components) | `modules/superman/assets/css/superman.css` |
| Behaviour (search, tabs, bulk, copy, confirm) | `modules/superman/assets/js/superman.js` |
| Asset loading + cache-buster | `modules/superman/superman.php` (`SUPERMAN_ASSET_VERSION`) |

Every class name, hex value and file path in this guide was checked with grep against the repo.
If something here disagrees with the code, the code wins: fix this guide in the same change.

---

## 1. Principles

1. **Presentation-only unless asked.** A "restyle" or "UI fix" changes markup and CSS, not behaviour.
   Do not change controller logic, routes, form field `name`s, saved values, or AJAX endpoints
   unless the task asks for it.
2. **Keep every hook JS depends on.** Leave alone, or carry over exactly:
   - element `id`s and JS-hook classes (e.g. `superman-table-search`, `superman-check-all`,
     `superman-copy`, `superman-bank-toggle`, `_delete`), plus `data-*` attributes such as
     `data-sm-tab`, `data-sm-filter`, `data-sm-count`, `data-sm-empty`, `data-sm-selected`,
     `data-sm-bulk-delete`, `data-sm-confirm`, `data-toggle`/`data-target`/`data-dismiss`;
   - **CSRF**: forms go through `form_open()` / `form_close()`, which add the token. JS posts use
     the CSRF globals the page already exposes (Superman sets `window.SUPERMAN_CSRF_NAME` /
     `window.SUPERMAN_CSRF_HASH` in `superman_footer_assets()`; the core exposes `window.csrfData`);
   - **permission checks** in controllers and views (`has_permission(...)`, `is_admin()`,
     `staff_can(...)`). Never hide a check just to "clean up" a view;
   - **confirm dialogs** on destructive or irreversible actions (see §4.7).
3. **Scope all CSS under a module wrapper.** Superman scopes page CSS under `.superman-wrap` on
   `<div class="content superman-wrap sm-ui">`, and modal CSS under `.superman-modal`, because
   modals render outside the page wrapper. Never style bare `.btn`, `.table`, `.form-control` or
   `.modal` from a module stylesheet: module CSS loads on every admin page through `app_admin_head`.
4. **Prefer module hooks over editing core files.** Load assets with
   `hooks()->add_action('app_admin_head', …)` / `('app_admin_footer', …)` (see `superman.php`).
   Only edit `application/` or core `assets/` when the task needs it.
5. **Neutralise global CRM rules inside your wrapper.** These global rules will hit your module:

   | Global rule (where) | Effect | Neutralise inside the wrapper (as Superman does) |
   |---|---|---|
   | `.admin .table td a[href^="mailto:"]` (`superman.css`, "CRM-wide design controls" block) | Email links follow the configured email width; other cells retain their module layout | Use the module table styles for long values; no column position is treated as email |
   | `document.querySelectorAll('.btn').forEach(b=>b.style.backgroundImage='none')` (the `smart_choice_module_standard.js` shipped in many modules, e.g. `modules/feedbacks/assets/js/`) | Gradient buttons lose their gradient | Use a **solid `background-color`**. Never use gradients on buttons |
   | Component foreground colors | Each component owns text contrast in every state | Use semantic button variants and check contrast in default, hover and focus states; no substring-based color overrides |
   | `html,body{max-width:100%;overflow-x:hidden}` (`assets/css/sc-crm-391.css`) | Horizontal overflow is **clipped, not scrollable**: content is silently cut off | Design for no overflow; test as in §9 |
   | `.dataTables_filter input:focus{…border-color:#9ca3af!important}` and `#wrapper .dataTables_filter .fb-search-single` (`sc-crm-391.css`) | Search fields use a single neutral border | Follow it (§2.6); don't add your own glow |
   | `body.app.admin #wrapper .panel-footer, … .modal .modal-footer{background:#fff!important;…border-top:1px solid #dce5e2}` (`modules/toast_master/assets/css/staff-mobile.css`) | Footers are forced white | Override only inside your wrapper and only when needed (Superman uses `#f8fafc` footers) |

6. **One look across modules.** New screens use the anatomy in §3 and the components in §4. Don't
   introduce new colours, radii or shadow styles; reuse the tokens in §2.
7. **Small, reversible diffs.** Restyle one page at a time, keep the old ids/hooks, and verify it (§9).

---

## 2. Design tokens

Source: `.superman-wrap{--sm-*}` in `modules/superman/assets/css/superman.css`. In a new module, copy
this block under your own wrapper and prefix (for example `.mymod-wrap{--mm-text:…}`). Superman's
CSS loads on every admin page, but don't reuse `.superman-wrap` or `sm-*` classes in other modules:
that would make your screen depend on Superman being active.

### 2.1 Colours

| Token | Hex | Use |
|---|---|---|
| `--sm-text` | `#0f172a` | Headings, primary cell text |
| `--sm-body` | `#334155` | Body text |
| `--sm-muted` | `#64748b` | Descriptions, help, counts, table headers |
| (placeholder/icon) | `#94a3b8` | Search icon, lock icon, arrows, empty-state icon |
| `--sm-border` | `#e2e8f0` | Card, table and tab borders |
| (row divider) | `#f1f5f9` | Row dividers, nav track, neutral pill/count background |
| (subtle surface) | `#f8fafc` | Table header, row hover, card footer, modal footer |
| (input border) | `#d1d5db` | `.form-control` border |
| (default button border) | `#cbd5e1` | `.btn-default` border; DataTables search wrapper border |
| `--sm-border-green` | `#d1fae5` | Green-tinted borders (icon tile, copied state) |
| `--sm-green` | `#047857` | Primary buttons, active tab/nav, links, success text |
| (primary hover) | `#065f46` | `.btn-primary:hover`, success banner text |
| `--sm-green-600` | `#059669` | Focus outline, KPI top border |
| `--sm-green-50` | `#ecfdf5` | Success pill/banner background, active count |
| (success border) | `#a7f3d0` | Success pill/banner border |
| `--sm-red` | `#be123c` | Danger text |
| `--sm-red-50` | `#fff1f2` | Danger button/pill/banner background |
| (danger border) | `#fecdd3` | Danger button/pill/banner border |
| (info banner) | `#f0f9ff` bg / `#bae6fd` border / `#075985` text | Informational banner |
| CRM brand green | `#169179` | `--superman-primary`; sidebar icons use `var(--sc-menu-icon-color,#169179)` (`sc-crm-391.css`) |

Rules: green = primary/positive, red = destructive/error, slate = everything else. Don't use
Bootstrap's blue `btn-info`/`btn-primary` defaults inside a restyled module; the wrapper overrides them.

### 2.2 Type scale

| Role | Size / weight | Superman selector |
|---|---|---|
| Page title (h1) | 22px / 700, `letter-spacing:-.01em` (19px ≤767px) | `.sm-page-title h1` |
| Card title (h2) | 16px / 700 | `.sm-card-head h2` |
| Modal title | 16px / 700 | `.superman-modal .modal-title` |
| KPI number | 26px / 700, `tabular-nums` (22px ≤767px) | `.sm-kpi strong` |
| Body / description | 13–13.5px, `line-height:1.5` | `.sm-page-title p`, `.sm-card-head p` |
| Labels | 13px / 600, `#1e293b` | `.superman-wrap label` |
| Help text | 12px, `--sm-muted` | `.sm-help` |
| Eyebrow / table header / section subhead | 11.5–13px / 600–700, UPPERCASE, `letter-spacing:.04em` | `.sm-eyebrow`, `.sm-table thead th`, `.sm-subhead` |
| Pills, counts | 11.5px / 600 | `.sm-pill`, `.sm-tab-count` |

Always set `text-transform:none` on headings: the CRM theme uppercases some of them.
Use `font-variant-numeric:tabular-nums` for counts and numbers.

### 2.3 Spacing

4px base. Common values: gap 6–8px (buttons), 10–12px (toolbar, KPI grid), 16–18px (sections).
Card padding `16px 20px` (head) / `18px 20px` (body), reduced to `14px` left/right at ≤767px. Table
cells `11px 12px`, with `20px` on the first and last column so they line up with the card padding.

### 2.4 Radii

| Element | Radius |
|---|---|
| Cards, module nav track, modal content, page icon tile | `12px` (`--sm-radius`) |
| KPI tiles, banners, inner panels | `10px` |
| Buttons, inputs, chips | `8px` |
| Nav links | `9px` |
| Pills, counts, mobile tabs | `999px` |

### 2.5 Shadows

Keep them almost flat:
- Card: `box-shadow:0 1px 2px rgba(15,23,42,.04)`
- Active nav link: `0 1px 2px rgba(15,23,42,.08),0 0 0 1px var(--sm-border)`
- Modal: `0 20px 60px rgba(15,23,42,.2)`
- Buttons: `box-shadow:none`. **Never** add coloured glows or rings.

### 2.6 Focus (copy exactly)

```css
/* Inputs: one subtle border change, no glow (superman.css) */
.mymod-wrap .form-control{height:38px;border:1px solid #d1d5db;border-radius:8px;box-shadow:none}
.mymod-wrap .form-control:focus,
.mymod-wrap input[type=search].form-control:focus{outline:none!important;box-shadow:none!important;border-color:#9ca3af!important}

/* Buttons, tabs, nav links, toggles: visible keyboard ring only */
.mymod-wrap .btn:focus-visible,.mymod-wrap .mm-tab:focus-visible,.mymod-wrap .mm-nav-link:focus-visible{outline:2px solid #059669!important;outline-offset:2px}
```

Search boxes: **a single subtle grey border and no blue double glow** (user-approved, see the
Feedbacks/Questionnaire DataTables search in `modules/feedbacks/assets/css/smart_choice_module_standard.css`
and the global rules in `assets/css/sc-crm-391.css`):
- the wrapper owns the border (`#wrapper .dataTables_filter .fb-search-single{border:1px solid #cbd5e1}`);
- the nested input has `border:0;outline:none;box-shadow:none;background:transparent`;
- also cancel Tailwind rings: `--tw-ring-shadow:0 0 #0000!important;--tw-ring-offset-shadow:0 0 #0000!important`;
- the header search keeps `border:1px solid #dde6ec` in every state (`#header #top_search #search_input`).

### 2.7 Breakpoints and test viewports

| Test viewport | CSS breakpoint used | What changes (Superman) |
|---|---|---|
| **1440×900** desktop | `min-width:992px` | Sticky table headers in `.sm-scroll-y`; full layouts |
| 1199px and below | `max-width:1199px` | `.sm-layout` sidebar column stacks |
| 991px and below (tablet, test at **768**) | `max-width:991px` | Builder grid stacks |
| **390×844** phone | `max-width:767px` | Header/actions stack, nav becomes 2-col grid, tabs become pills, KPIs 2-col, **tables become cards** |

Use Bootstrap 3's breakpoints (767/991/1199) in CSS; test at 1440, 768 and 390.

Authenticated customer registers enhanced by `sc_admin_fixes/client_quality` retain
table semantics on phones instead of the legacy card conversion. Keep headers aligned
with their columns, use at least 88px per column, and scroll only the table viewport.
Smart Choice's persistent customer shortcuts must be visible through 991px, matching
the sidebar drawer breakpoint so tablet customers can open the full navigation.

---

## 3. Page anatomy

Top to bottom, every module page uses this order (from `modules/superman/views/dashboard.php`):

```
#wrapper > .content.<module>-wrap
  1. header.sm-page-head        icon tile + eyebrow? + h1 + description | primary actions (right)
  2. nav.sm-nav                 module sub-pages (pill tabs)          — only if the module has >1 page
  3. section.sm-kpis            3–5 stat tiles                         — optional
  4. .sm-tabs[role=tablist]     section tabs with counts               — optional
  5. .sm-card (one per section) head (h2 + help + actions) / toolbar / body / foot
```

### 3.1 Header

```php
<div id="wrapper">
  <div class="content superman-wrap sm-ui">
    <header class="sm-page-head">
      <div class="sm-page-title">
        <span class="sm-page-icon" aria-hidden="true"><i class="fa fa-bolt"></i></span>
        <div>
          <p class="sm-eyebrow"><a href="<?php echo admin_url('superman'); ?>"><?php echo _l('superman_menu_name'); ?></a></p><!-- sub-pages only -->
          <h1><?php echo _l('superman_menu_name'); ?></h1>
          <p><?php echo _l('superman_dashboard_subtitle'); ?></p>
        </div>
      </div>
      <div class="sm-page-actions">
        <button type="button" class="btn btn-default" …>Secondary</button>
        <button type="button" class="btn btn-primary" …><i class="fa fa-plus" aria-hidden="true"></i> Primary</button>
      </div>
    </header>
```

- One `h1` per page. The description is a single sentence about what the page is for.
- At most **one** `btn-primary` in the header, placed last (rightmost). Secondary actions use `btn-default`.

### 3.2 Module sub-nav

Use a partial (`views/partials/nav.php`). Mark the active page with `.active` **and** `aria-current="page"`:

```php
<nav class="superman-module-nav sm-nav" aria-label="<?php echo html_escape(_l('superman_menu_name')); ?>">
  <a href="…" class="superman-nav-btn sm-nav-link active" aria-current="page"><i class="fa fa-bolt" aria-hidden="true"></i><span>…</span></a>
</nav>
```

### 3.3 Stat tiles

`section.sm-kpis` with `aria-label`, using `grid-template-columns:repeat(auto-fit,minmax(170px,1fr))`.
Each `.sm-kpi` has a `.sm-kpi-label` (uppercase), a `strong` number and an optional `small` sub-line
or link. For on/off states use `strong.sm-kpi-status.is-on|is-off` with a `.sm-dot`. For warning tiles
add `.sm-kpi-alert` (red top border `#e11d48`).

### 3.4 Section tabs with counts

```php
<div class="sm-tabs" role="tablist" aria-label="…">
  <button type="button" role="tab" class="sm-tab active" id="superman-tab-btn-mappings"
          data-sm-tab="mappings" aria-controls="superman-tab-mappings" aria-selected="true">
    <i class="fa fa-random" aria-hidden="true"></i><span>Mappings</span><span class="sm-tab-count">12</span>
  </button>
</div>
<section class="sm-tab-panel active" id="superman-tab-mappings" role="tabpanel" aria-labelledby="superman-tab-btn-mappings">…</section>
```

Behaviour (`setupTabs()` in `superman.js`): panels are visible until JS adds `.sm-js` to the wrapper
(no-JS fallback); arrow keys, Home and End move between tabs; the active tab is restored from the URL
hash first, then from `sessionStorage`, so it survives post-redirect reloads.

### 3.5 Cards

```html
<div class="panel_s superman-panel sm-card">
  <div class="sm-card-head">
    <div><h2>Title</h2><p>One-line help.</p></div>
    <div class="sm-card-actions"><button class="btn btn-default btn-sm">…</button></div>
  </div>
  <div class="sm-toolbar">…search / filters / count…</div>   <!-- optional -->
  <div class="sm-card-body">…</div>                            <!-- or a table wrap -->
  <div class="sm-card-foot">…help left | actions right…</div>  <!-- optional, #f8fafc -->
</div>
```

Keep `panel_s` on cards: core CSS and JS still look for it, and Superman's search scopes its
filters with `closest('.panel_s')`.

---

## 4. Components

Snippets use Superman's class names. In a new module, rename the prefix (`sm-` → yours) and the
wrapper (`.superman-wrap` → yours) together.

### 4.1 Buttons

| Variant | Look | Use |
|---|---|---|
| `btn btn-primary` | solid `#047857`, white text; hover `#065f46` | The one main action per area |
| `btn btn-default` | white, `#cbd5e1` border; hover `#f8fafc` / `#94a3b8` | Secondary actions, Cancel |
| `btn btn-danger` | soft: `#fff1f2` bg, `#fecdd3` border, `#be123c` text | Delete/remove (always confirmed, §4.7) |
| sizes | default `min-height:38px`, `btn-sm` 32px, `btn-xs` 28px | `btn-sm` in card heads/toolbars, `btn-xs` in table rows |
| `sm-icon-btn` | `min-width:28px` square-ish | Icon-only buttons: **must** have `aria-label` and `title` |

```css
.mymod-wrap .btn{display:inline-flex;align-items:center;justify-content:center;gap:6px;border-radius:8px;font-weight:600;box-shadow:none;text-transform:none;white-space:nowrap}
.mymod-wrap .btn-primary{background-color:#047857!important;border:1px solid #047857!important;color:#fff!important}
.mymod-wrap .btn[disabled],.mymod-wrap .btn.disabled{opacity:.55;cursor:not-allowed}
```

- Solid colours only (`background-color`): the module normaliser strips `background-image` (§1.5).
- Icons: `<i class="fa fa-…" aria-hidden="true"></i>` followed by a visible text label.
- Every `<button>` gets an explicit `type="button"` or `type="submit"`.
- Exception kept on purpose: Superman's builder save (`.superman-flow-actions .superman-btn`) is red
  `#dc2626` (commit 92ace44c). Don't "fix" it.

### 4.2 Forms

```php
<?php echo form_open(admin_url('superman/settings_save'), ['id' => 'superman-settings-form']); ?>
<div class="sm-form-grid">                                       <!-- auto-fill, minmax(200px,1fr) -->
  <div class="form-group">
    <label for="sm_map_merge_tag"><?php echo _l('superman_merge_tag'); ?></label>
    <input name="merge_tag" id="sm_map_merge_tag" class="form-control"
           placeholder="{client_email}" aria-describedby="sm_map_merge_tag_help">
    <p class="sm-help" id="sm_map_merge_tag_help">…</p>
  </div>
</div>
<div class="sm-card-foot sm-save-bar">                            <!-- sticky bottom save -->
  <span class="sm-help">…</span>
  <button type="submit" class="btn btn-primary"><i class="fa fa-save" aria-hidden="true"></i> <?php echo _l('save'); ?></button>
</div>
<?php echo form_close(); ?>
```

Rules:
- **Linked labels**: every control has a `<label for>` matching its `id`. Selects without a visible
  label (filters) get an `aria-label`.
- **Help text** goes in `.sm-help` right under the field, linked with `aria-describedby`.
- **Defaults as placeholders**: when empty means "use the default", show the default as the
  `placeholder` and in the help ("Default: 54"). See `$smDimensions` in `settings/index.php`, which
  passes `'placeholder' => $smDefault` and keeps min/max in line with what the model enforces.
- **Grid**: `display:grid;grid-template-columns:repeat(auto-fill,minmax(200px,1fr))`. It stacks
  to one column on its own; inside Bootstrap rows in modals, use `col-sm-6` (modals force
  `col-*` to 100% at ≤767px).
- **Save at top and bottom** on long forms: a header button tied to the form with
  `form="superman-settings-form"`, plus the sticky `.sm-save-bar` footer.
- Group related fields with `fieldset.sm-fieldset > legend` (modals) or `.sm-subhead` (pages).
- Toggles: `<div class="checkbox checkbox-primary sm-toggle"><input type="checkbox" id="x" name="x"><label for="x">…</label></div>`.
- Selects: `class="selectpicker" data-width="100%"` (add `data-live-search="true"` for long lists).
- Prefer the core `render_input($name, $label, $value, $type, $attrs)` helper when it fits.

### 4.3 Search / filter bar with result count and no-results state

```php
<div class="sm-toolbar">
  <label class="sm-search">
    <i class="fa fa-search" aria-hidden="true"></i>
    <input type="search" class="form-control superman-table-search"
           placeholder="<?php echo html_escape(_l('superman_ui_search_mappings')); ?>"
           aria-label="<?php echo html_escape(_l('superman_ui_search_mappings')); ?>">
  </label>
  <select class="form-control sm-filter" data-sm-filter="status" aria-label="<?php echo html_escape(_l('superman_status')); ?>">
    <option value=""><?php echo _l('superman_ui_all_statuses'); ?></option> …
  </select>
  <span class="sm-count" data-sm-count aria-live="polite">12 shown</span>
</div>
…table rows carry data-sm-status="active" …
<div class="sm-empty" data-sm-empty hidden><i class="fa fa-search" aria-hidden="true"></i>
  <strong><?php echo _l('superman_ui_no_results'); ?></strong><span><?php echo _l('superman_ui_no_results_help'); ?></span></div>
```

Behaviour (`setupSearch()` in `superman.js`): client-side, case-insensitive match on row text; each
`select[data-sm-filter="key"]` matches the row's `data-sm-key`; the count reads `N shown` or
`visible / total shown`; with zero matches the table hides and `[data-sm-empty]` shows. Only render a
filter if it has more than one option (`count($smGroups) > 1`). For DataTables pages, use the single
border search wrapper (`.fb-search-single`, §2.6) instead of the default filter.

### 4.4 Tables

```php
<div class="superman-table-wrap">
  <table class="table superman-table sm-table">
    <thead><tr>
      <th class="sm-col-check"><input type="checkbox" class="superman-check-all" aria-label="<?php echo html_escape(_l('superman_ui_select_all')); ?>"></th>
      <th><?php echo _l('superman_source'); ?></th> …
      <th class="sm-col-actions"><span class="sr-only"><?php echo _l('options'); ?></span></th>
    </tr></thead>
    <tbody><tr data-sm-status="active">
      <td class="sm-col-check"><input type="checkbox" name="ids[]" form="superman-bulk-form" value="7" aria-label="…"></td>
      <td data-label="<?php echo html_escape(_l('superman_source')); ?>">
        <span class="sm-cell-main">Lead</span><span class="sm-cell-sub">Email</span></td>
      <td data-label="…"><code class="sm-code">{client_email}</code></td>
      <td data-label="…"><span class="sm-pill sm-pill-success">Active</span></td>
      <td class="sm-col-actions">…btn-xs buttons…</td>
    </tr></tbody>
  </table>
</div>
```

- **Full width** (`width:100%`) and `table-layout:auto`. **No horizontal scroll at 1440px**: merge
  related values into one cell (`sm-cell-main` + `sm-cell-sub`) rather than adding columns; let long
  values wrap (`overflow-wrap:anywhere`); undo the global 3rd-column truncation (§1.5).
- **Row actions are always visible**: right-aligned `.sm-col-actions` (`width:1%;white-space:nowrap`),
  `btn-xs`, never hover-only. The other accepted placement is under the title in the first cell (core
  DataTables `.row-options`, see `sc-crm-391.css`).
- Status uses pills (§4.9), and codes/tokens use `code.sm-code`.
- Header: `#f8fafc`, uppercase 11.5px muted. Row hover: `#f8fafc`. Locked rows show
  `fa-lock.sm-lock` with an `aria-label` instead of a checkbox.
- **Bulk actions are disabled until something is selected**: the bulk form lives in the card footer;
  row checkboxes join it via `form="superman-bulk-form"`. `syncBulk()` keeps the `N selected` label up
  to date and sets the bulk button's `disabled` and `title` ("Select rows first"). "Select all" only
  ticks **visible** (filtered) rows.

  ```php
  <?php echo form_open(admin_url('superman/bulk_delete_mappings'), ['id' => 'superman-bulk-form', 'class' => 'sm-card-foot sm-bulk-bar']); ?>
    <span class="sm-bulk-actions">
      <span class="sm-count" data-sm-selected aria-live="polite">0 selected</span>
      <button type="submit" class="btn btn-danger btn-sm" data-sm-bulk-delete disabled>…</button>
    </span>
  <?php echo form_close(); ?>
  ```
- **Mobile cards**: at ≤767px `.sm-table` drops `thead` and each `tr` becomes a card. Each `td[data-label]`
  shows its label from `content:attr(data-label)` in a 92px column; the checkbox sits top-right; actions
  wrap. **Every data cell therefore needs `data-label`.**
- Long lists: wrap in `.sm-scroll-y` (≥992px) for a scrollable body with sticky headers.

### 4.5 Empty states

```html
<div class="sm-empty"><i class="fa fa-random" aria-hidden="true"></i>
  <strong>No mappings yet</strong><span>One sentence on what goes here and why.</span>
  <button type="button" class="btn btn-primary btn-sm" data-toggle="modal" data-target="#supermanMappingModal">Add mapping</button></div>
```

Three kinds: **first-use** (icon + title + explanation + primary CTA), **no results** (`data-sm-empty
hidden`, search icon, no CTA), **inline** (`.sm-empty-inline` inside small lists).
Variants: `.sm-empty-compact`. Never leave an empty `<tbody>` or a blank card.

### 4.6 Modals

```php
<div class="modal fade superman-modal" id="supermanMappingModal" tabindex="-1" role="dialog" aria-labelledby="supermanMappingModalLabel">
  <div class="modal-dialog modal-lg" role="document"><div class="modal-content">
    <?php echo form_open(admin_url('superman/save_mapping')); ?>
    <div class="modal-header">
      <button type="button" class="close" data-dismiss="modal" aria-label="<?php echo html_escape(_l('close')); ?>"><span aria-hidden="true">&times;</span></button>
      <h4 class="modal-title" id="supermanMappingModalLabel">…</h4>
      <p class="sm-modal-sub">…</p>
    </div>
    <div class="modal-body"><fieldset class="sm-fieldset"><legend>…</legend><div class="row">…col-sm-6 form-group…</div></fieldset></div>
    <div class="modal-footer"><button type="button" class="btn btn-default" data-dismiss="modal"><?php echo _l('cancel'); ?></button>
      <button type="submit" class="btn btn-primary">…<?php echo _l('save'); ?></button></div>
    <?php echo form_close(); ?>
  </div></div>
</div>
```

- Keep modals in a partial, rendered **outside** the page wrapper, and scope their CSS with a modal class (`.superman-modal`).
- White header (override themed headers with `background:#fff!important`), `#f8fafc` footer, Cancel
  then the primary action on the right. `.modal-lg` capped at `max-width:760px`.
- `aria-labelledby` points at the title; the close button has an `aria-label`.

### 4.7 Destructive confirms (the CRM "type DELETE" pattern)

The CRM already enforces this globally. **Use it; don't build your own.**
- `assets/js/sc-delete-confirmation.js` (`window.SCDelete`, loaded by
  `application/helpers/sc_delete_confirmation_helper.php` on `app_admin_footer`/`app_customers_footer`)
  intercepts any link, button or form whose URL has a `delete|remove|destroy|purge|trash` segment, or
  that carries `._delete` / `[data-confirm-delete]`, `mass_delete`, or `action=delete…`. It opens a
  dialog where the user must type **DELETE** (`_l('sc_type_delete_to_confirm')`), then submits with
  `delete_confirmation=DELETE` (or the `X-CRM-Delete-Confirmation: DELETE` header for AJAX).
- The **server** guard (`sc_delete_confirmation_guard()`) rejects those requests without the
  confirmation, so a custom JS-only confirm on a delete route will fail.
- `modules/sc_admin_fixes/assets/js/common.js` provides `SCAF.confirm({title,message,typed:'DELETE',actionLabel})`,
  a two-stage dialog that shows the typed word in the selected language (`scaf_word_delete`:
  DELETE / ELIMINAR). It is used for `a._delete` when `SCDelete` is not present.

How to mark up a delete:
```php
<a href="<?php echo admin_url('superman/delete_token/'.$token['id']); ?>" class="btn btn-danger btn-xs _delete"
   title="<?php echo html_escape(_l('delete')); ?>" aria-label="<?php echo html_escape(_l('delete')); ?>"><i class="fa fa-trash" aria-hidden="true"></i></a>
```
For non-delete but irreversible actions (restore, overwrite), use a plain confirm through the form
attribute `data-sm-confirm="<?php echo html_escape(_l('superman_ui_restore_confirm')); ?>"` (handled
by `setupConfirmForms()`), or `SCAF.confirm({…})` with `typed:'CONFIRM'` if the action is risky.

### 4.8 Alerts and feedback

- **Inline, persistent** (page state): `.sm-banner` + `-success` / `-danger` / `-info`, with an icon:
  `<div class="sm-banner sm-banner-info"><i class="fa fa-info-circle" aria-hidden="true"></i><div>…</div></div>`.
- **Transient** (after an AJAX action): `alert_float('success'|'danger'|'warning'|'info', message)`.
  `sc_admin_fixes` routes it to `SCAF.toast`. Don't add new toast libraries.
- Server flashes: `set_alert('success', _l('…'))` before redirecting (core Perfex).

### 4.9 Badges / pills / counts

```html
<span class="sm-pill sm-pill-success">Active</span>   <!-- #ecfdf5 / #047857 / #a7f3d0 -->
<span class="sm-pill sm-pill-danger">Failed</span>    <!-- #fff1f2 / #be123c / #fecdd3 -->
<span class="sm-pill">Inactive</span>                 <!-- #f1f5f9 / #475569 / #e2e8f0 -->
<span class="sm-pill sm-pill-muted">Draft</span>
<span class="sm-tab-count">12</span>                  <!-- counts in tabs, accordions -->
```
Pills are `border-radius:999px`, 11.5px/600, `white-space:nowrap`. Use text, not colour alone.

### 4.10 Accordions

```php
<div class="superman-collapsible-bank is-open">
  <button type="button" class="superman-bank-toggle" aria-expanded="true" aria-controls="superman-bank-leads">
    <span><i class="fa fa-user" aria-hidden="true"></i> Leads</span>
    <span class="sm-bank-meta"><span class="sm-tab-count">8</span><i class="fa fa-chevron-down superman-bank-arrow" aria-hidden="true"></i></span>
  </button>
  <div class="superman-bank-body" id="superman-bank-leads">…</div>
</div>
```
The toggle is a real `<button>` that flips `aria-expanded` and `.is-open`, and the chevron rotates
180°. Open the first one or two by default; render closed bodies with `style="display:none;"`.

### 4.11 Copy button

```php
<span class="sm-code-row"><code class="sm-code">{token}</code>
  <button type="button" class="btn btn-default btn-xs superman-copy sm-icon-btn" data-copy="{token}"
          title="…" aria-label="…"><i class="fa fa-copy" aria-hidden="true"></i></button></span>
```
`copyText()` uses `navigator.clipboard.writeText` with a legacy fallback, briefly shows
"✓ Copied" and adds `.is-copied` (green), then restores the button.

### 4.12 Lists, check lists, chips

- `.sm-list` for key/value rows (`li` flex, `#f1f5f9` dividers).
- `.sm-check-list` with `.is-ok` / `.is-bad` + `.sm-check-icon` for health/status checks (`health.php`).
- Draggable chips must also work by keyboard: `tabindex="0" role="button"` plus Enter/Space handling
  (`.superman-field-chip`).

---

## 5. Mobile (390×844)

Global mobile chrome you must design around (`modules/toast_master/assets/css/staff-mobile.css`,
`assets/css/sc-crm-391.css`, ≤767px):
- a fixed **bottom staff nav** `.sc-staff-mobile-nav` (`min-height:64px` + `env(safe-area-inset-bottom)`, `z-index:1048`);
  the body gets `padding-bottom:calc(76px + env(safe-area-inset-bottom))`. Anything you fix or stick to
  the bottom (save bars, FABs, toasts) must sit **above** it: check that it isn't covered;
- a fixed header with the search field, and a sidebar that slides off-canvas;
- `html,body{overflow-x:hidden}`: overflow gets **clipped**, not scrolled.

Rules (Superman's `@media (max-width:767px)` block is the template):
1. **One column.** The page title takes full width; header actions stretch (`.sm-page-actions .btn{flex:1 1 0}`).
2. **Sub-nav** becomes a 2-column grid; **section tabs** become wrapping pills (no hidden overflow).
3. **KPI tiles** go 2 per row; an odd last tile spans both columns.
4. **Tables become cards** (§4.4). No horizontal scroll on phones, except core DataTables
   registers, which keep `.table-responsive{overflow-x:auto}` inside their own box.
5. **Toolbar**: search takes full width; filters share the next row (`flex:1 1 0`); count below.
6. **Touch targets ≥ 44px** high for primary navigation and full-width buttons (staff-mobile uses
   `height:44px` for header and drawer links). Row `btn-xs` buttons are acceptable only inside the card layout.
7. Card padding drops to 14px left/right; modals force `col-*` to full width.
8. Nothing important may be hover-only.
9. Long words, emails and tokens wrap (`overflow-wrap:anywhere`), never push the layout wider.

---

## 6. Accessibility

- Landmarks and headings: one `h1`, `h2` per card, `nav` with `aria-label`, `section` with `aria-label`
  for KPI groups.
- Every input has a label (`<label for>`, or `aria-label` for search/filter); help text is linked
  with `aria-describedby`.
- Decorative icons get `aria-hidden="true"`; icon-only buttons need `aria-label` + `title`; table
  action headers use `<span class="sr-only">`.
- Tabs: `role="tablist"/"tab"/"tabpanel"`, `aria-selected`, `aria-controls`, `aria-labelledby`, roving
  `tabIndex`, arrow/Home/End keys (`setupTabs()`).
- Accordions: `<button aria-expanded aria-controls>`. Active nav link: `aria-current="page"`.
- Live counts (`data-sm-count`, `data-sm-selected`) use `aria-live="polite"`.
- Keyboard focus is always visible (§2.6); never use `outline:none` on buttons or links without the
  `:focus-visible` replacement.
- Contrast: body text `#334155` / muted `#64748b` on white; don't put muted text on grey surfaces
  lighter than `#f8fafc`.
- State is never conveyed by colour alone (pills carry text; status dots sit next to a word).
- Respect `prefers-reduced-motion` (Superman disables transitions under it).
- Escape output: `html_escape()` for text/attributes in PHP; build JS strings through an `esc()` helper
  (Superman `esc()`, `SCTour.esc()`). Never put untranslated or unescaped user data into `innerHTML`.

---

## 7. i18n

- **No hard-coded UI text.** PHP: `_l('module_key')`. JS: pass strings from PHP as JSON, e.g.
  `<script>window.SUPERMAN_I18N = <?php echo json_encode($smI18n, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>;</script>`
  read through a `t(key)` helper with English fallbacks (`superman.js`).
- **Add every key to both files**, in the same change:
  - modules: `modules/<m>/language/english/<m>_lang.php` **and** `modules/<m>/language/spanish/<m>_lang.php`
    (registered with `register_language_files(MODULE, [MODULE])`);
  - core: `application/language/english/english_lang.php` **and** `application/language/spanish/spanish_lang.php`.
- Prefix keys with the module name (`superman_ui_…`, `scaf_…`). Reuse core keys (`save`, `cancel`,
  `delete`, `close`, `search`, `options`) instead of duplicating them.
- Spanish strings run ~20–30% longer: test buttons, tabs and pills with Spanish selected.
- Words users must type (confirmations) come from language keys too (`scaf_word_delete` → DELETE / ELIMINAR).
- Sentences containing values use `sprintf`-style placeholders, not string concatenation across keys.

---

## 8. Assets & cache-busting

- Load module assets through hooks with a version query, like `superman.php`:
  ```php
  define('SUPERMAN_ASSET_VERSION', '1.2.5-ui3');
  hooks()->add_action('app_admin_head', 'superman_head_assets');   // <link …superman.css?v=…>
  hooks()->add_action('app_admin_footer', 'superman_footer_assets'); // <script …superman.js?v=…>
  ```
  **Bump the version constant whenever the CSS or JS changes**, or use `filemtime()` as
  `toast_master.php` and `sc_delete_confirmation_helper.php` do.
- Core: `application/views/admin/includes/scripts.php` loads `assets/css/sc-crm-391.css?v=…` and
  `assets/js/sc-crm-391.js?v=…` with hand-maintained versions. Bump them when you edit those files.
- **`assets/js/main.js` ↔ `assets/js/main.min.js`**: `App_assets::core_file()` serves the `.min`
  file when the `use_minified_files` option is on (as it is live). Make **the same edit in both files**
  (recent commits, e.g. 5fb10f65, change both by the same lines). The URL also carries `&mtime=` (`assets_helper.php`).
- Don't add CDNs or new frameworks. Available: jQuery 3.1.1, Bootstrap 3 JS, bootstrap-select,
  Font Awesome (`fa fa-*`, plus `fa-solid` in newer modules), Tailwind `tw-` utilities from the core build.
- Keep module JS in an IIFE with no globals except a deliberate namespace (`window.SCAF`,
  `window.SCDelete`, `window.SCTour`).
- Never use `time()` as the version: the file is then downloaded again on every click, and the page waits for it.

### Pages that react at once

`smart_choice_fast_pages_helper.php` and `assets/js|css/sc-fast-pages.*` cover every page: a click shows a line at the
top, a menu click also the next page's name and shape, and the browser loads the likely next page while the pointer rests
on its link. `smartchoice_pages_ahead()` lists the pages it may load ahead. Add a page only when opening it changes
nothing (no read marks, no view counters, no files made).

---

## 9. Definition of done

A UI change is done only when all of these pass. Report each result honestly; say what you skipped.

1. **Syntax**: `php -l` on every changed PHP file; `node --check` on every changed JS file
   (including `main.min.js`).
2. **Language**: every new `_l()` key exists in both the EN and ES files (grep both).
3. **Cache-busters** bumped for every changed CSS/JS file (§8).
4. **Screenshots** in headless Chrome, with a logged-in staff session, at **1440×900** and **390×844**
   (add 768 for layout-heavy pages). Look at the page in each state: default, filtered, no results, empty,
   modal open.
5. **No new console errors** (compare against the page before your change).
6. **No horizontal scroll**: because `body` hides overflow-x, check for clipping rather than scrollbars:
   ```js
   document.documentElement.scrollWidth <= innerWidth &&
   [...document.querySelectorAll('#wrapper *')].filter(e => e.getBoundingClientRect().right > innerWidth + 1).length === 0
   ```
   (DataTables inside `.table-responsive` are the only accepted exception.)
7. **No data-changing clicks while verifying**: open modals, tabs, filters and dropdowns only. Never
   click Save, Delete, Restore, Import, Toggle or bulk actions on a real database.
8. Ids, `data-*` hooks, CSRF, permission checks and confirmations are unchanged (diff the markup).
9. Keyboard pass: Tab through the page; focus is visible; modals close with Esc.

---

## 10. Do / Don't, plus a restyle recipe

| Do | Don't |
|---|---|
| Scope CSS under `.<module>-wrap` / `.<module>-modal` | Style bare `.btn`, `.table`, `.modal` from a module |
| Solid `background-color` buttons | Gradients (they get stripped) or class names containing "gradient" |
| One neutral border on focus (`#9ca3af`), `:focus-visible` outline on buttons | Blue glows, double rings, `box-shadow` focus |
| One `btn-primary` per area, placed last | Several competing primaries |
| Row actions visible, `btn-xs`, right column | Hover-only actions, actions in a horizontal-scroll column |
| `data-label` on every cell; cards on mobile | Horizontal scroll at 1440 or on phones |
| Disabled bulk button until rows are selected | Bulk actions that run on nothing |
| `_delete` / delete-named routes → global type-DELETE dialog | Custom `confirm()` for deletes, or removing confirmations |
| Empty state + no-results state | Blank cards / empty tables |
| `_l()` + EN **and** ES keys | Hard-coded English, or EN only |
| Hooks (`app_admin_head/footer`) + bumped `?v=` | Editing core files for module styling; forgetting cache-busters |
| Edit `main.js` **and** `main.min.js` | Editing only one of them |
| Copy patterns from Superman | Inventing new colours, radii, shadows or components |

### Recipe: restyle an existing module

1. **Read first**: this guide, then the module's views, CSS, JS and main `<module>.php` (asset hooks,
   version constant). Note every `id`, `data-*`, JS-hook class, `form_open`, permission check and confirm.
2. **Wrap**: add `<module>-wrap` to the page's `.content` div, and a `<module>-modal` class to each modal.
3. **Tokens**: copy the `.superman-wrap{--sm-*}` block into the module CSS under your wrapper and prefix.
4. **Anatomy**: rebuild the top of each page as header → sub-nav (partial) → KPIs (optional) → tabs
   (optional) → cards (§3). Keep the existing ids on the elements you move.
5. **Components**: swap in toolbar/search, table, pills, empty states, modals and footers from §4,
   copying the matching CSS blocks from `superman.css` (renamed). Add `data-label` to every cell.
6. **Neutralise globals** inside your wrapper (3rd-column truncation, footer colours, gradients) (§1.5).
7. **Mobile**: copy and adapt Superman's `@media (max-width:767px)` block (§5).
8. **Strings**: move all new or changed text into `_l()` keys in EN + ES.
9. **Cache-bust**: bump the module's asset version (or switch it to `filemtime`).
10. **Verify** with the full §9 checklist, and report screenshots and check results.
11. Keep the diff presentation-only. If behaviour must change, stop and say so in your report.
