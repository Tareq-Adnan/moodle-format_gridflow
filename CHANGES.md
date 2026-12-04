# Changelog

## 1.0.1
- Fixed Privacy API provider (`\core_privacy\local\metadata\null_provider`).
- Updated Moodle version compatibility metadata (`requires` Moodle 4.4+, `supported` 4.4–5.3) with safe delegated-section guards.
- Rewrote section summaries via `file_rewrite_pluginfile_urls()` and `format_text()` and formatted section titles via `format_string()`.
- Enabled Course Index integration (`uses_course_index()`) and unified `get_view_url()` routing.
- Fixed course/admin default config propagation, `accordionheaderstyle` rendering, teacher discovery via `$CFG->coursecontact`, completion preloading, `mod_label` rendering, availability info display, and deleted-section prev/next navigation.
- Replaced hardcoded English UI strings and removed `mod_imscp` dependency.
- Upgraded Grid card activity toggle to a semantic accessible `<button>`, scoped CSS variables, fixed invalid CSS syntax, added RTL logical properties, and migrated AMD JS to ES6 (`grunt amd`, `eslint`, `stylelint`, `phpcs` clean).
- Added PHPUnit tests (`tests/format_gridflow_test.php`, `tests/privacy/provider_test.php`) and GitHub Actions CI workflow.

## 1.0.0
- Initial release with Grid/Card, Accordion/List, and Single Section view modes.
