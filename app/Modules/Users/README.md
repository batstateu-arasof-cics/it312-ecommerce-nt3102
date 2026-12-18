# Users & Auth

> [!IMPORTANT]
> NT 3102 · Group 1 owns this module.

## Team — Group 1

| | |
|---|---|
| Group GitHub account | daryl023 |
| Group Leader | Butiong, Ervin Daryl R. |
| Members | Cabral, Samuel D.; Plata, Paul Asi; Mayari, Diana Lyn |

## Scope

Registration, login/logout, password reset, roles (customer/admin), profile, and saved addresses. Every other module depends on this one.

## Progress

Difficulty: Medium

> [!NOTE]
> Already done in the starter: do not rebuild these. Read this code first; your work builds on it.

- [x] Login, register, logout
- [x] admin middleware
- [x] addresses table and Address model
- [x] UserService::find() and currentUser()

### Your work: Must items (graded)

- [x] 1. Forgot password and reset password pages (table password_reset_tokens exists; mail goes to the log)
- [x] 2. Profile page: edit name, email and password
- [x] 3. Address book: list, add, edit, delete, set one default
- [x] 4. UserService::getDefaultAddress() (Orders team and Shipping team need this) + feature tests for login, register and addresses

### Your work: Stretch items (bonus, after all Musts)

- [ ] Email verification
- [ ] Admin user list with role change

## Interface provided — App\Contracts\UserServiceInterface

| Method | Parameters | Returns | Status |
|---|---|---|---|
| find | int $id | ?User | Done |
| currentUser | — | ?User | Done |
| getDefaultAddress | int $userId | ?Address | Done (default address, else the newest address, else null) |

## Events

Fires: none
Listens to: none

## Dependencies used

None.

## Database

| Table | Columns | Migration file |
|---|---|---|
| users (core) | id, name, email, password, role | database/migrations/0001_01_01_000000_create_users_table.php |
| password_reset_tokens (core) | email, token, created_at | database/migrations/0001_01_01_000000_create_users_table.php |
| addresses | user_id, recipient, phone, street, barangay, city, province, region, postal_code, is_default | database/migrations/2026_01_02_000100_create_addresses_table.php |

## Routes

| Method | URI | Controller@action | Middleware |
|---|---|---|---|
| GET/POST | /login | AuthController@showLogin / login | guest |
| GET/POST | /register | AuthController@showRegister / register | guest |
| POST | /logout | AuthController@logout | auth |
| GET/POST | /forgot-password | AuthController@showForgotPassword / sendResetLink | guest |
| GET | /reset-password/{token} | AuthController@showResetPassword | guest |
| POST | /reset-password | AuthController@resetPassword | guest |
| GET/PUT | /account | AccountController@edit / update | auth |
| GET/POST | /account/addresses | AddressController@index / store | auth |
| GET/PUT/DELETE | /account/addresses/{address} | AddressController@edit / update / destroy | auth |
| PATCH | /account/addresses/{address}/default | AddressController@setDefault | auth |

## Setup and testing

- Seeded accounts: admin@shop.test / password, customer@shop.test / password
- Manual test: register a new account, log out, log in again, open /admin as the customer (expect 403)
- Manual test (password reset): open /forgot-password, submit a registered email, copy the reset link from storage/logs/laravel.log, set a new password, log in with it
- Manual test (addresses): open /account/addresses, add two addresses, set the second as default, edit one, delete one
- Automated tests: `tests/Feature/Users/UsersAuthTest.php` (run with `php artisan test`)

## Changelog

| Date | Change | PR # | Author |
|---|---|---|---|
| — | Starter code from instructor | — | Instructor |
| 2026-12-18 | Added forgot/reset password, profile edit with password change, address book, getDefaultAddress(), and feature tests | <PR #> | Butiong, Ervin Daryl R. |
