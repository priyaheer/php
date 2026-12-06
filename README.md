# Nava: Google sign-in and user administration

A Laravel 12 application with Firebase Google sign-in for regular users and a separate, session-based administrator login. The server verifies Firebase ID tokens using Kreait's Firebase Admin SDK before creating a Laravel session.

## Requirements

- PHP 8.2 or later with Laravel's required PHP extensions
- PDO MySQL for the application and PDO SQLite for the in-memory test suite
- Composer
- Node.js 20 or later and npm
- MySQL 8 or a compatible MySQL server
- A Firebase project with Google Authentication enabled

## Local setup

1. Install PHP dependencies. If `.env` does not already exist, create it from the example and generate an application key:

   ```sh
   composer install
   cp .env.example .env
   php artisan key:generate
   ```

   The Laravel scaffold creates `.env` automatically; keep its existing `APP_KEY` rather than replacing it.

2. Set the MySQL database name, user, and password in `.env`. Create that database in MySQL.

3. Configure Firebase as described below. No administrator password needs to be stored in `.env`.

4. Create the database tables, then create the initial administrator interactively:

   ```sh
   php artisan migrate
   php artisan admin:create
   ```

   The command asks for a name, email, optional username, and password (entered without echo). Passwords must be at least 12 characters and are stored as Laravel hashes. The normal `db:seed` command does not create an admin account.

5. Install and build the frontend:

   ```sh
   npm install
   npm run build
   ```

6. Start Laravel locally:

   ```sh
   php artisan serve
   ```

Visit `http://127.0.0.1:8000/login`. Admins sign in at `/admin/login`.

## Firebase setup

1. In the [Firebase console](https://console.firebase.google.com/), create a project.
2. Register a Web app in the project and copy its public web configuration values into `.env`:

   ```dotenv
   VITE_FIREBASE_API_KEY=...
   VITE_FIREBASE_AUTH_DOMAIN=your-project.firebaseapp.com
   VITE_FIREBASE_PROJECT_ID=your-project
   VITE_FIREBASE_STORAGE_BUCKET=your-project.firebasestorage.app
   VITE_FIREBASE_MESSAGING_SENDER_ID=...
   VITE_FIREBASE_APP_ID=1:your-sender-id:web:your-web-app-id
   VITE_FIREBASE_MEASUREMENT_ID=...
   ```

   These values identify the Firebase web app and are intentionally used by the browser SDK. They are not server credentials.
   The App ID must be copied in full and include the final web app identifier after `:web:`. The Firebase login page reports an incomplete App ID rather than attempting sign-in with one.

3. In **Authentication → Sign-in method**, enable **Google**. Set the support email and save.
4. In **Authentication → Settings → Authorized domains**, add `localhost` for local development and the production domain before deployment.
5. In **Project settings → Service accounts**, create a Firebase Admin SDK private key. Store its JSON file outside the public web root and outside version control. Set its absolute path in `.env`:

   ```dotenv
   FIREBASE_CREDENTIALS=/secure/path/to/firebase-service-account.json
   ```

   Do not commit this file or expose its contents in JavaScript. The backend uses it to verify the ID token's signature, issuer, audience, expiration, and revocation status. Google sign-in and verified email claims are required.
6. Rebuild frontend assets after changing any `VITE_` values:

   ```sh
   npm run build
   ```

## Administrator setup

There is no public admin registration route. Run `php artisan admin:create` in a trusted terminal after the database is migrated. Enter the password at the hidden prompt; it is not stored in `.env`. An admin can then sign in with the configured email or username at `/admin/login`.

## Routes

| Route | Purpose |
| --- | --- |
| `GET /login` | Google sign-in page |
| `POST /auth/firebase` | Verify Firebase ID token and create a Laravel user session |
| `GET /home` | Authenticated regular-user homepage |
| `POST /logout` | End the regular-user session |
| `GET /admin/login` | Separate administrator login |
| `POST /admin/login` | Throttled administrator credential verification |
| `GET /admin/dashboard` | Protected user directory, search, and pagination |
| `POST /admin/logout` | End the administrator session |

Regular users and admins use separate Laravel session guards. Database reads for the dashboard happen server-side and require the admin guard. Login POSTs are CSRF-protected, Firebase sign-in is throttled, and admin login is limited to five attempts per minute per login/IP pair.

## Production notes

- Serve the app only over HTTPS; set `APP_DEBUG=false` and `SESSION_SECURE_COOKIE=true`.
- Keep `.env` and the Firebase service account JSON private and outside the web root. Limit service-account access to the application process.
- Configure the production URL and Firebase authorized domain before deployment.
- Use a least-privilege MySQL account, strong unique admin credentials, and regular dependency/security updates.

## Tests and checks

```sh
php artisan test
vendor/bin/pint --test
npm run build
```
# php
