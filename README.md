# PHP Airbnb Clone

A simple Airbnb-style rental platform built with **Laravel** as a Jobtrek training project (brief `JT_DEV_B52`).

Users can offer their own apartments for rent and book apartments offered by other users. Pages are rendered on the server with **Blade** templates; no frontend JavaScript framework is used.

## Features

- Registration, login and logout with first name, last name, email and password (authentication with Laravel Fortify).
- Apartments list with filters (my apartments, my bookings, location) and sorting (price, number of rooms).
- Create an apartment with photo upload, and edit or delete it (owner or admin).
- Apartment details page with availability status.
- Book an apartment when it is available, and cancel a future booking.
- "My bookings" page.
- Home page with the 3 most rented locations and 2 apartment suggestions per location.
- Profile page to edit first name, last name, email and password.
- Admin dashboard to list, delete and promote users.

## Wireframes

The wireframes of the application are stored in [`docs/wireframes`](docs/wireframes).

### Core screens

| Home | Apartments list |
| --- | --- |
| ![Home: top rented locations and suggestions](docs/wireframes/01-home.png) | ![Apartments list with filters and sorting](docs/wireframes/02-apartments-list.png) |
| **Apartment details** | **Booking** |
| ![Apartment details with availability](docs/wireframes/03-apartment-details.png) | ![Booking page with dates and total](docs/wireframes/04-booking.png) |

### Other screens

- [My bookings](docs/wireframes/05-my-bookings.png)
- [Apartment create / edit](docs/wireframes/06-apartment-form.png)
- [Delete apartment confirmation](docs/wireframes/07-delete-confirm.png)
- [404 not found](docs/wireframes/08-not-found.png)
- [Log in](docs/wireframes/09-login.png)
- [Register](docs/wireframes/10-register.png)
- [Profile](docs/wireframes/11-profile.png)
- [Admin: manage users](docs/wireframes/12-admin-users.png)

## Dependencies

### Required tools

| Tool | Version | Used for |
| --- | --- | --- |
| [PHP](https://www.php.net/) | 8.5+ with `pdo_pgsql` | Running the application |
| [Composer](https://getcomposer.org/) | 2+ | PHP dependencies |
| [Node.js](https://nodejs.org/) | 22+ | Building CSS and assets with Vite |
| [pnpm](https://pnpm.io/) | 10+ | Node dependencies |
| [Docker](https://www.docker.com/) with Docker Compose | recent | Running the PostgreSQL database |

### Main packages

| Package | Role |
| --- | --- |
| `laravel/framework` 13 | PHP framework |
| `laravel/fortify` | Authentication (register, login, profile and password update) |
| PostgreSQL 18 (Docker image `postgres:18-alpine`) | Database |
| `vite` + `laravel-vite-plugin` | Asset bundling |
| `tailwindcss` 4 | Styling |
| `laravel/pint` (PSR-12 preset) | Code formatter |
| `pestphp/pest` | Tests |

The full lists are in `composer.json` and `package.json`.

## Installation

1. Clone the repository and go into the folder:

   ```bash
   git clone git@github.com:WanderVafla/php-airbnb-clon.git
   cd php-airbnb-clon
   ```

2. Create your environment file:

   ```bash
   cp .env.example .env
   ```

   The database settings in `.env` (`DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`, `DB_PORT`) are also used by Docker Compose to create the database. If port `5432` is already used on your machine, set another port in both `DB_PORT` and `FORWARD_DB_PORT` (for example `5433`).

   Set `ADMIN_PASSWORD` (and optionally `ADMIN_EMAIL`) in `.env`. The seeder uses them to create the administrator account.

3. Start the PostgreSQL database:

   ```bash
   docker compose up -d
   ```

   Check that the container is `healthy` with `docker compose ps`.

   On the first start, Docker also creates the test database `airbnb_clone_test` (script `docker/pgsql/create-test-database.sql`). If your `pgsql-data` volume existed before this script was added, create it once by hand:

   ```bash
   docker compose exec pgsql sh -c 'psql -U "$POSTGRES_USER" -d "$POSTGRES_DB" -c "CREATE DATABASE airbnb_clone_test"'
   ```

4. Install the dependencies, generate the app key, run the migrations and build the assets:

   ```bash
   composer setup
   ```

   This runs `composer install`, `php artisan key:generate`, `php artisan migrate`, `pnpm install` and `pnpm run build`.

   Then make the uploaded apartment photos visible in the browser (it creates the link `public/storage` → `storage/app/public`):

   ```bash
   php artisan storage:link
   ```

   To fill the database with sample users, apartments and bookings, run:

   ```bash
   php artisan db:seed
   ```

5. Start the application:

   ```bash
   composer dev
   ```

   Then open <http://localhost:8000>.

   `composer dev` also loads [`.php/uploads.ini`](.php/uploads.ini), which raises the PHP upload limits to 5 MB per file and 55 MB per request (10 photos). If you start the server another way, or in production, set the same values for `upload_max_filesize` and `post_max_size`.

To stop the database, run `docker compose down`. The data stays in the Docker volume `pgsql-data`.

## Development

| Task | Command |
| --- | --- |
| Run the tests | `php artisan test` |
| Format the code (Pint, PSR-12) | `vendor/bin/pint` |
| Reset the database | `php artisan migrate:fresh` |
| Reset the database with sample data | `php artisan migrate:fresh --seed` |
| Show the latest rows of a table | `composer rows <table>` (add `-- --limit=50` for more than 20 rows) |
| List the photo folders of deleted apartments | `php artisan apartments:prune-photos --dry-run` |
| Delete the photo folders of deleted apartments | `php artisan apartments:prune-photos` |

### Scheduled tasks

`apartments:prune-photos` runs once a month through the Laravel scheduler. It only deletes a folder when no apartment has its id and all its files are older than 1 hour. In production, add this cron line so the scheduler runs:

```cron
* * * * * cd /path/to/php-airbnb-clone && php artisan schedule:run >> /dev/null 2>&1
```

To see the scheduled tasks, run `php artisan schedule:list`.
