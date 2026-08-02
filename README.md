# MyATX Gallery

A customizable PHP and MySQL image gallery with secure accounts, albums, private collections, themes, plugins, and administration.

## Requirements

- PHP 8.2 or newer
- MySQL or MariaDB
- PHP `mysqli` and `fileinfo` extensions
- PHP `zip` extension for ZIP theme uploads
- A web server with write access to `uploads/` and `themes/`

## Installation

1. Upload the gallery files to your website using your hosting file manager or SFTP.
2. Create a MySQL database and a dedicated database user through your hosting control panel.
3. Import `database.sql` using phpMyAdmin or your host's database import tool.
4. Copy `config.sample.php` to `config.php`.
5. Enter your public gallery address, email sender, and database credentials in `config.php`.
6. Ensure the web-server account can write to `uploads/` and `themes/`.
7. Visit the gallery and create the first account. The first account becomes the administrator.

Keep `config.php` private because it contains database credentials. It is excluded by `.gitignore`.

## Features

- Secure registration, sign-in, logout, and email password resets
- Uniform photograph gallery with accessible descriptions
- Public and private albums
- Existing-photo album organizer
- Per-user themes and installable theme packages
- Downloadable annotated sample theme
- Hook-based plugin system
- Branding, logo, user, image, theme, and plugin administration
- Account freezing, banning, registration control, and content hiding
- Built-in Help guide

## Themes

Themes live in `themes/<theme-name>/` and contain `theme.json`, `theme.css`, and an optional `images/` folder. See `themes/README.md` and the annotated `themes/sample-theme/` starter.

## Plugins

Each plugin lives in `plugins/<plugin-name>/plugin.php`. Available hooks include `home_after_gallery`, `settings_after_themes`, and `image_uploaded`.

## Security

Use HTTPS, keep PHP updated, use a dedicated database account, and back up both the database and `uploads/` regularly.
