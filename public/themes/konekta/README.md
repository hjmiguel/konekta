# Konekta theme

The active Booking Core BC override is presented as Konekta in the theme panel.

- CSS: public/themes/konekta/css/konekta.css
- JavaScript: public/themes/konekta/js/konekta.js
- Layout and asset versions: themes/BC/Layout/app.blade.php
- Theme label: themes/BC/ThemeProvider.php
- Theme activation guard: modules/Theme/Admin/ThemeController.php

Hostinger serves static files from a separate public_html directory. Upload the css/ and js/ asset folders to public_html/themes/konekta/css/ and public_html/themes/konekta/js/. Upload the BC layout/provider/controller changes with the application. Asset query versions use filemtime.

Backups of the original settings, temporary Head script, source assets, and before/after HTML snapshots are in storage/app/backup-konekta/2026-10-20/. Clear bootstrap/cache/*.php, storage/framework/views/*, and Laravel application cache after deployment.

To revert, restore the saved app.blade.php.before and ThemeProvider.php.before files, remove the administrator guard line from ThemeController.php, and restore style_custom_css.css and body_scripts.html through Admin Settings. The prior public themes/bc/konekta assets remain intact.
