# Agent rules (Perfex CRM: CodeIgniter 3, PHP 8.3, jQuery 3.1.1, Bootstrap 3)

**Before any UI/UX change, read and follow [`docs/UI_UX_GUIDE.md`](docs/UI_UX_GUIDE.md).** It is the single
source of truth for look, layout, components, mobile and verification. The Superman module (`modules/superman/`)
is the reference implementation.

Repo rules that always apply:
1. **Prefer module hooks over editing core files.** Load module CSS/JS with `hooks()->add_action('app_admin_head' | 'app_admin_footer', …)`
   (see `modules/superman/superman.php`); scope CSS under a module wrapper class.
2. **Add every new UI string in English and Spanish**: `_l('key')` plus the key in `language/english/…_lang.php` **and**
   `language/spanish/…_lang.php` (module or `application/language/`).
3. **Bump the asset `?v=` cache-buster** whenever a CSS/JS file changes (module version constant, `filemtime()`, or the
   hand-set versions in `application/views/admin/includes/scripts.php`).
4. **Live serves `assets/js/main.min.js`** (`use_minified_files`, `App_assets::core_file()`): make the same edit to
   `assets/js/main.js` and `assets/js/main.min.js`.
5. **Keep CSRF (`form_open()`), permission checks and delete confirmations intact.** Deletes go through the global
   type-DELETE guard (`assets/js/sc-delete-confirmation.js` + `application/helpers/sc_delete_confirmation_helper.php`).

Before calling a change done: `php -l` / `node --check` on every changed file, and for UI changes the checklist in §9 of the guide.
