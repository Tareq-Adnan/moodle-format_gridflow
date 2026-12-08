# Changelog

## 1.0.0
- Initial public release of **Grid Flow** (`format_gridflow`) for Moodle 4.4–5.3.
- Dual course view modes:
  - **Grid / Card Layout:** Responsive multi-column section cards (`cardstyle-0/1/2`), row-spanning activity tray (`gf-row-tray`), summary previews, and single-section drill-down pages.
  - **Accordion / List Layout:** Clean collapsible section cards with aligned `22px` icon/number rails, borderless General list, per-user expansion persistence, and customizable header styles (`accstyle-0/1/2`).
- Open course header with overall completion progress, clickable section-segmented jump bar, and instructor info across both layouts.
- Full Moodle Course Index, delegated subsection (`mod_subsection`), `mod_label`, availability restriction, and reactive edit-mode compatibility.
- Site-wide admin defaults and per-course format configuration options.
- GDPR-compliant `\core_privacy\local\metadata\null_provider` and PHPUnit test coverage.
