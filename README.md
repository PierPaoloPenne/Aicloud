# CloudAI Catalogue

A small PHP + MySQL web app for browsing and comparing AI services from the major cloud providers (AWS, Azure, GCP, IBM, OpenAI). Built as a catalogue/comparison site with a public-facing browse/search/compare flow and an admin panel for managing the data behind it.

## Features

- Browse services with filters (category, provider, pricing model, free tier)
- Side-by-side provider comparison table
- Search across service name, description, and provider
- Service detail pages with related services
- Admin panel (login required) to add/edit/delete services, providers, and use cases
- CSRF tokens on every state-changing form, all queries via PDO prepared statements, passwords hashed with `password_hash()`

## Stack

- PHP 8 (no framework, just includes)
- MySQL / MariaDB (PDO)
- Vanilla JS + hand-written CSS, Font Awesome for icons

## Setup

1. Create a database and import the schema:
   ```bash
   mysql -u root -p -e "CREATE DATABASE aicloud_catalogue"
   mysql -u root -p aicloud_catalogue < database.sql
   ```
2. Edit `includes/config.php` with your DB credentials.
3. Point your web server's document root at the project folder (or run `php -S localhost:8000` from inside it).
4. Log into `/admin/login.php` with `admin` / `Admin@1234` (change this before deploying anywhere real).

## Project structure

```
├── index.php, catalogue.php, compare.php, search.php, service.php   (public pages)
├── includes/    config.php, auth.php, header.php, footer.php
├── admin/       dashboard, login/logout, CRUD for services/providers/use cases
├── css/style.css
├── js/main.js
└── database.sql
```

## Notes

- The `admin_users` table has one seeded account for demo purposes — swap the password hash before using this anywhere beyond a local/demo environment.
- No framework on purpose; the goal was to keep the PHP straightforward rather than pull in a stack for a project this size.
