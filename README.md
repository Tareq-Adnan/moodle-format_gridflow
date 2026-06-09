# GridFlow Course Format

GridFlow is a modern, responsive, and visually engaging course format plugin for Moodle. It provides instructors and students with clear, structured layouts designed to enhance readability, track progress, and improve overall course navigation.

## Key Features

*   **Dual View Modes:**
    *   **Grid / Card Layout:** Displays course sections as structured cards with activity summaries, visual completion progress, and section toggle lists.
    *   **Accordion / List Layout:** Displays course sections in a clean, vertical accordion format with section expansion persistence using local storage.
*   **Progress Tracking:** Injects a visual overall progress completion bar in the course header and individual section progress indicators.
*   **Teacher Profiles:** Displays names and avatars of course instructors directly in the course header.
*   **Moodle 4.x/5.0 Delegated Section Support:** Full compatibility with subsections (`mod_subsection`) and modern delegated course components.
*   **Core Editing Integration:** Full support for Moodle's reactive state editing framework, including drag-and-drop, activity chooser, section renaming, and bulk course management actions.

## Requirements

*   Moodle 4.0 or later (fully compatible and optimized for Moodle 5.0).
*   PHP 8.0 or later.

## Installation

1. Clone or download this repository into your Moodle installation under the `course/format/` directory:
   ```bash
   git clone https://github.com/Tareq-Adnan/moodle-format_gridflow.git course/format/gridflow
   ```
2. Log in to your Moodle site as an administrator and navigate to **Site administration > Notifications**.
3. Follow the on-screen prompts to complete the database upgrade and install the plugin.

## Configuration

### Site Defaults
As a site administrator, you can configure default settings for new courses using GridFlow at **Site administration > Plugins > Course formats > GridFlow**:
*   **Default layout:** Choose between Grid/Card or Accordion/List.
*   **Default grid columns:** Select between 2, 3, or 4 columns.
*   **Default summary length:** Limit the character count of section summary descriptions on cards.
*   **Show progress bar by default:** Turn on/off overall completion progress indicators.
*   **Show teacher info by default:** Turn on/off instructor details.

### Course Settings
Course instructors can toggle these settings on a course-by-course basis by navigating to **Course settings > Course format**:
*   Select **GridFlow Course Formats** as the format.
*   Configure the layout, column grid, summary truncation lengths, and visibility settings for Section 0 (General section).

## License

This plugin is free software: you can redistribute it and/or modify it under the terms of the GNU General Public License as published by the Free Software Foundation, either version 3 of the License, or (at your option) any later version.

This plugin is distributed in the hope that it will be useful, but WITHOUT ANY WARRANTY; without even the implied warranty of MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the [GNU General Public License](http://www.gnu.org/licenses/) for more details.
