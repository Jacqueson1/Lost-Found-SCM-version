# Lost & Found

A Laravel web application for publishing found-item listings and reviewing claims from people who believe an item belongs to them. Visitors can browse listings without an account. Registered users can submit listings and claims, while administrators manage listings and decide claims.

## Features

### Public item listings

- The home page redirects to the public item list.
- Visitors can browse paginated listings without signing in.
- Listings show the item name, description, location, status, and optional photo.
- Item detail pages are restricted to administrators.

### Accounts and roles

- Visitors can register with their name, email, optional phone number, and password.
- Registration signs the new account in and assigns it the `user` role. Registration never accepts or grants an administrator role.
- Login uses email and password. Login and registration submissions are rate limited.
- The application uses Spatie Laravel Permission for roles.
- The role seeder creates the `admin` and `user` roles.

### Item management

- Users with the `user` role can create listings with a name, description, location, and optional image.
- Items created by regular users always start with `unclaimed`; attempts to supply a status are rejected.
- Only administrators can view item details, edit or delete listings, and change item status.
- Uploaded photos are stored using Laravel's `public` filesystem disk.

### Item claims

- Signed-in users with the `user` role can claim unclaimed items they did not create.
- A phone number must be present on the claimant's profile before submitting a claim.
- The claim form requires an explanation and identifying details.
- Claim submissions start with `pending`. Users can track their submissions from **My claims**.
- Only one pending claim is allowed per item.
- Administrators review pending submissions from **Review claims**:
  - **Approve** records the reviewer and review time, and changes the item status to `claimed`.
  - **Decline** records the decision and leaves the item `unclaimed`.
- Claimants can see the status of their own submissions. Claim details and contact information are available to administrators for review.

### User profile

Signed-in users can update their own name, email address, and phone number from **Profile**. Changing the password is optional. When changing it, the user must provide their current password, a new password of at least eight characters, and a matching confirmation. Profile updates do not allow users to change their role.

## Roles and access

| Capability | Visitor | `user` role | `admin` role |
|---|---:|---:|---:|
| Browse item list | Yes | Yes | Yes |
| View item details | No | No | Yes |
| Create item listing | No | Yes | Yes |
| Edit or delete any item | No | No | Yes |
| Set item status | No | No | Yes |
| Submit a claim for another user's unclaimed item | No | Yes, with profile phone number | No |
| View own claim submissions | No | Yes | Yes |
| Review pending claims | No | No | Yes |
| Update own profile | No | Yes | Yes |

Authorization is enforced by Laravel policies and controller checks; hiding an action in a view is not the security boundary.

## Main pages

| URL | Access | Purpose |
|---|---|---|
| `/` | Public | Redirects to the item list |
| `/items` | Public | Browse found-item listings |
| `/register` | Guests | Create a regular user account |
| `/login` | Guests | Sign in |
| `/profile` | Signed-in users | Update name, email, phone, or password |
| `/claims` | Signed-in users | Review your submitted claims |
| `/items/{item}/claim` | Eligible signed-in users | Submit a claim for an item |
| `/admin/claims` | Administrators | Review pending claims |

The application does not currently provide public item-detail pages, public registration as an administrator, or an admin user-management interface.

## Requirements

- PHP 8.3 or later
- Composer
- Node.js and npm for compiling frontend assets
- A database supported by Laravel (for example, SQLite or MySQL)

The project is configured for Laravel 13 and uses Spatie Laravel Permission.

## Local setup

1. Install PHP and Composer dependencies:

   ```bash
   composer install
   ```

2. Create the local environment file and application key if they do not already exist:

   ```bash
   cp .env.example .env
   php artisan key:generate
   ```

   Configure the database connection in `.env`. For SQLite, create the database file if needed and set `DB_CONNECTION=sqlite` and `DB_DATABASE=/absolute/path/to/database/database.sqlite`.

3. Run migrations and seed the roles and development administrator:

   ```bash
   php artisan migrate
   php artisan db:seed --class=InitializeSeeder
   ```

   `InitializeSeeder` creates the `admin` and `user` roles and the development account below.

4. Install JavaScript dependencies, compile assets, and link public uploads:

   ```bash
   npm install
   npm run build
   php artisan storage:link
   ```

   `storage:link` is normally run once per local environment. It creates `public/storage` pointing to Laravel's public upload directory.

5. Start the development server:

   ```bash
   php artisan serve
   ```

   Open the URL printed by Artisan. Make sure `APP_URL` in `.env` matches the address used to access the app so generated links, including image URLs, use the right host.

### Development administrator account

The current development seeder creates:

- Email: `admin@example.com`
- Password: `password`

These are predictable local-development credentials. Change or remove them before deploying, and do not use them for a public or production environment.

New users can register at `/register`; they receive the `user` role and can never assign themselves `admin`. To grant administrator access, an existing administrator must assign the role through a trusted administrative process. This application does not yet include a user-management screen.

## Useful commands

```bash
# Start the local web server
php artisan serve

# Apply database migrations
php artisan migrate

# Seed the development roles and administrator
php artisan db:seed --class=InitializeSeeder

# Create the public storage symlink (once per environment)
php artisan storage:link

# Compile frontend assets
npm run build

# Run the test suite
php artisan test

# Format PHP code
vendor/bin/pint
```

Feature tests use an in-memory SQLite database. The PHP runtime used to run tests must have the SQLite PDO extension enabled.

## Data model overview

- **User**: name, unique email, optional phone number, password, and Spatie roles.
- **Item**: name, description, location, optional public-disk image path, `unclaimed`/`claimed` status, and the user who created it.
- **ItemClaim**: item, claimant, explanation, identifying details, `pending`/`approved`/`declined` status, optional reviewing administrator, and review timestamp.

Deleting an item or user cascades to associated item claims. A deleted reviewer is set to `null` on the claim record.

## Image uploads

Item images are optional and limited to 5 MB. They are stored under `storage/app/public/items` with generated filenames. The `public/storage` symbolic link makes them available to the browser. If an image URL returns 404, verify the link exists with:

```bash
php artisan storage:link
```

## Security notes

- Item-management, claim-submission, claim-review, and profile-update operations use authentication and role/policy checks.
- User-submitted item statuses and roles are not accepted from regular users.
- Claim review actions are available only to administrators.
- Passwords are hashed by Laravel's configured password cast.
- Keep `.env` private and configure strong production credentials, a production database, HTTPS, and an appropriate session configuration before deployment.
- The seeded development administrator password must be changed before deployment.

## License

This project uses the MIT-licensed Laravel framework. Refer to the repository's license file for this application's license.
