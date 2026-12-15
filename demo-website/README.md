# Academic Demonstration Website

These optional WordPress components provide the public demonstration homepage, guided evaluation and protection controls for Torna Society Engine. The core application and synthetic academic data are in the repository root. The website components do not replace the application's financial workflows.

## Components and dependencies

- themes/torna-society-child is a block child theme of Twenty Twenty-Five. It includes the front page, User Guide template, local fonts and images.
- plugins/torna-guided-evaluation is the companion plugin. It integrates the homepage form with existing WordPress accounts.
- mu-plugins/torna-demo-protection.php blocks standard WordPress capability checks for plugin activation, deactivation and theme switching.
- wp-config-example.txt contains example definitions only. It contains no passwords, database settings or real account IDs.

The theme declares WordPress 6.7 or later and PHP 7.2 or later. Install Twenty Twenty-Five, the core Torna Society Engine plugin and a compatible MySQL or MariaDB WordPress database. Use HTTPS for guided authentication. The guided plugin requires eligible existing accounts and the corresponding Torna roles and capabilities. An Owner account also needs an active flat association.

## Installation and configuration

1. Back up the target installation and use a separate academic demonstration environment. Follow the root README for the core plugin and academic database. Never import the academic SQL into a production society database.
2. Install Twenty Twenty-Five. Copy the child theme directory to wp-content/themes/torna-society-child and activate it in Appearance → Themes.
3. Copy the guided plugin directory to wp-content/plugins/torna-guided-evaluation and activate Torna Guided Evaluation Access in Plugins.
4. Configure the existing evaluation accounts under Settings → Guided Evaluation. Add eligible users, set labels and order, and enable the desired entries. For an initial list, the example file shows optional server-side account ID mappings. Replace zero values only with verified IDs from your own installation. Do not add passwords to the theme, JavaScript or repository.
5. Set the front page as needed under Settings → Reading. Create a published page titled User Guide with the slug user-guide. The child theme supplies the page template. Check for Site Editor overrides if the templates do not appear.
6. Check the HTTPS homepage and User Guide. Administrator access requires a password. Eligible non-administrator entries use server-side automatic login. Conventional WordPress login remains available.
7. Install the MU file at wp-content/mu-plugins/torna-demo-protection.php using the hosting file manager or SFTP. After installation and configuration, add DISALLOW_FILE_MODS as shown in the example if appropriate for the demonstration.

Public automatic login allows visitors to use enabled non-administrator evaluation accounts. Use only synthetic academic records and disable the guided entries when evaluation ends. The MU plugin blocks standard capability checks independently of the active theme. It does not change stored Torna roles.

## Recovery

Use the hosting file manager or SFTP to remove the MU file if protection must be lifted. Remove the file-modification lock from the existing configuration only when authorized, then deactivate or replace the demonstration components as needed. Restore the matching backup if necessary. Keep existing accounts and financial records intact.
