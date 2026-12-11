# Music App Backend

Music App is a Laravel 12 backend for a music streaming application. It provides user authentication, track and album management, public catalog endpoints, password recovery, social login, translations, file storage, and a Livewire admin dashboard.

## Features

- Sanctum-based registration, login, logout, profile, password, and session management
- Firebase and legacy/social authentication support
- OTP email verification and password recovery
- Public tracks, new releases, radio, genres, search, and album APIs
- Track and album uploads with Supabase S3-compatible storage
- Admin dashboard for users, genres, tracks, albums, settings, languages, and translations
- SQLite by default, with PostgreSQL and MySQL support through Laravel

## Tech Stack

- PHP 8.2+
- Laravel 12
- Laravel Sanctum
- Livewire 4
- Pest/PHPUnit
- Vite 7 and Tailwind CSS 4
- Supabase S3 storage
- Firebase Authentication
- Resend/SMTP email

## Requirements

- PHP 8.2 or newer
- Composer
- Node.js and npm
- SQLite, PostgreSQL, or MySQL
- Supabase S3 credentials for music and image storage
- Firebase credentials for social authentication
- An SMTP or supported mail service for OTP emails

## Local Setup

1. Install dependencies and prepare the environment:

```powershell
composer setup
```

The setup script installs Composer dependencies, creates `.env` if it does not exist, generates `APP_KEY`, runs migrations, installs npm dependencies, and builds frontend assets.

For a manual setup:

```powershell
composer install
npm install
Copy-Item .env.example .env
php artisan key:generate
php artisan migrate
npm run build
```

2. Configure the required services in `.env`.

3. Start the application and its development services:

```powershell
composer run dev
```

The development command starts the Laravel server, queue listener, and Vite server.

You can also run the Laravel server alone:

```powershell
php artisan serve
```

## Environment Configuration

At minimum, configure the application and database:

```dotenv
APP_NAME="Music App"
APP_ENV=local
APP_KEY=
APP_DEBUG=true
APP_URL=http://localhost

DB_CONNECTION=sqlite
```

For production, set `APP_URL` in the deployment environment to the public HTTPS
origin (for example, `https://musiccore-api.onrender.com`). The app trusts the
forwarded protocol from its Render proxy so generated asset and Livewire URLs
remain HTTPS.

For PostgreSQL:

```dotenv
DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=musiccore
DB_USERNAME=postgres
DB_PASSWORD=
```

### Mail

```dotenv
MAIL_MAILER=smtp
MAIL_HOST=smtp.example.com
MAIL_PORT=465
MAIL_ENCRYPTION=ssl
MAIL_USERNAME=
MAIL_PASSWORD=
MAIL_FROM_ADDRESS=
MAIL_FROM_NAME="Music App"
```

### Supabase Storage

```dotenv
SUPABASE_S3_ACCESS_KEY_ID=
SUPABASE_S3_SECRET_ACCESS_KEY=
SUPABASE_S3_REGION=
SUPABASE_S3_ENDPOINT=https://your-project-ref.storage.supabase.co/storage/v1/s3
SUPABASE_PUBLIC_URL=https://your-project-ref.supabase.co
SUPABASE_SIGNED_URL_MINUTES=10080
```

The application uses Supabase buckets named `music` and `images`.

### Firebase Authentication

Provide either a service-account file or inline credentials:

```dotenv
FIREBASE_PROJECT_ID=
FIREBASE_CREDENTIALS=/absolute/path/to/firebase-service-account.json

# Alternative inline configuration
FIREBASE_CREDENTIALS_JSON=
FIREBASE_CLIENT_EMAIL=
FIREBASE_PRIVATE_KEY=
FIREBASE_API_KEY=
```

### Admin Dashboard

Set dedicated credentials instead of using the development defaults:

```dotenv
ADMIN_USERNAME=admin
ADMIN_PASSWORD=change-this-password
```

The admin dashboard is available at `/admin/login`.

## API

The API is served under `/api`. Public examples include:

- `POST /api/register`
- `POST /api/login`
- `POST /api/social-login`
- `POST /api/forgot-password`
- `POST /api/verify-code`
- `POST /api/reset-password`
- `GET /api/genres`
- `GET /api/tracks/public`
- `GET /api/tracks/new-releases`
- `GET /api/tracks/radio`
- `GET /api/albums/public`
- `GET /api/albums/new-releases`
- `GET /api/search`

Authenticated endpoints require a Sanctum bearer token and are grouped behind `auth:sanctum` middleware. These include profile, security, track, and album operations.

Use `/up` for the application health check.

## Admin and Web Routes

- `/` - Application login page
- `/about` - About page
- `/storage/{path}` - Legacy storage redirect
- `/admin/login` - Admin login
- `/admin` - Admin dashboard

## Database

Run migrations:

```powershell
php artisan migrate
```

Reset and seed the database:

```powershell
php artisan migrate:fresh --seed
```

## Testing

Run the full test suite:

```powershell
php artisan test
```

Or run with Composer:

```powershell
composer test
```

Pest and PHPUnit tests are located in `tests/`.

## Docker

Build the image:

```powershell
docker build -t musiccore-backend .
```

Run it with the required environment variables:

```powershell
docker run --rm -p 10000:10000 --env-file .env -e PORT=10000 musiccore-backend
```

The container uses PHP 8.3 CLI, builds the frontend assets, installs production Composer dependencies, and serves Laravel on port `10000` by default.
The startup command does not clear the application cache on each restart.
When using the database cache store, manually running `php artisan cache:clear`
requires the database cache table and a database user with delete permissions;
alternatively, configure a writable file cache store.

## Project Structure

```text
app/
  Http/Controllers/  API and admin controllers
  Livewire/Pages/    Livewire authentication pages
  Mail/              OTP and application mail
  Models/            Eloquent models
  Services/          Firebase and application services
  Support/           Supabase storage support
config/              Laravel configuration
database/migrations/ Database migrations
resources/views/     Blade and Livewire views
routes/api.php       API endpoints
routes/web.php       Web and admin endpoints
tests/               Pest/PHPUnit tests
```

## License

This project is licensed under the MIT License.
"# musiccore-api" 
