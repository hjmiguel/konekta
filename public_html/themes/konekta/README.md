# Konekta theme

The active theme remains the Booking Core BC override; its panel name is Konekta. Assets are versioned by filemtime in the layout.

- konekta.css: brand palette, current Konekta styles, and CSS moved from panel settings.
- konekta.js: existing customizations and JavaScript moved from Body scripts.

For Hostinger, upload public/themes/konekta/css/ and public/themes/konekta/js/ to public_html/themes/konekta/ and upload themes/BC/Layout/app.blade.php plus themes/BC/ThemeProvider.php. Original panel values and before/after HTML snapshots are in storage/app/backup-konekta/2026-10-20/. Clear bootstrap/cache/*.php, storage/framework/views/*, and Laravel application cache. To revert, restore the backed-up assets, layout, and provider, then restore style_custom_css.css and body_scripts.html in Admin Settings.
