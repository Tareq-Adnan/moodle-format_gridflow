# Grid Flow

Grid Flow is a modern, responsive, and visually engaging course format plugin for Moodle. It provides instructors and students with clear, structured layouts designed to enhance readability, track progress, and improve overall course navigation.

## Key Features

*   **Dual View Modes:**
    *   **Grid / Card Layout:** Displays course sections as responsive multi-column cards with a row-spanning activity tray, summary previews, and single-section drill-down pages.
    *   **Accordion / List Layout:** Displays course sections in a clean, vertical accordion format with aligned icon/number rails and per-user section expansion persistence.
*   **Progress Tracking & Instructor Info:** Displays overall course completion progress, a clickable section-segmented jump bar, and course contacts in both Grid and Accordion headers.
*   **Moodle Course Index & Delegated Sections:** Full compatibility with Moodle's Course Index drawer, `mod_subsection`, `mod_label`, and availability restriction notices.
*   **Core Editing Integration:** Full support for Moodle's reactive state editing framework, including drag-and-drop, activity chooser, section renaming, and bulk course management actions.

## Requirements

*   Moodle 4.4 or later (tested through Moodle 5.2 / 5.3).
*   PHP 8.1 or later.

## Installation

1. Clone or download this repository into your Moodle installation under the `public/course/format/` (Moodle 5.1+) or `course/format/` (Moodle 4.4–5.0) directory:
   ```bash
   git clone https://github.com/Tareq-Adnan/moodle-format_gridflow.git course/format/gridflow
   ```
2. Log in to your Moodle site as an administrator and navigate to **Site administration > Notifications**.
3. Follow the on-screen prompts to complete the plugin installation/upgrade.

## Configuration

### Site Defaults
As a site administrator, configure default settings at **Site administration > Plugins > Course formats > Grid Flow**:
*   **Default course layout:** Choose between Grid / Card or Accordion / List.
*   **Default grid columns:** Select 2, 3, or 4 columns.
*   **Default summary truncate length:** Limit character count for summary previews.
*   **Show progress bar / teacher info / course contents heading by default.**
*   **Default accordion header style:** Default, Subtle Color, or Bold Background.

### Course Settings
Instructors can customize these per course under **Course settings > Course format**.

## Privacy

This plugin does not store any personal data in the Moodle database (`\core_privacy\local\metadata\null_provider`). Accordion section expand/collapse preferences are stored locally in the user's browser via `localStorage`.

## License

This plugin is free software: you can redistribute it and/or modify it under the terms of the GNU General Public License as published by the Free Software Foundation, either version 3 of the License, or (at your option) any later version. See [LICENSE](LICENSE) for details.
