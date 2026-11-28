# Know Your Place Parking - PHP + MySQL version

## 1. Run it (XAMPP, Windows or Mac)

1. Install **XAMPP** from apachefriends.org.
2. Open the **XAMPP Control Panel** and click **Start** next to **Apache** and **MySQL**. Both should turn green.
3. Unzip this project and copy the folder `know-your-place-php` into `C:\xampp\htdocs\`
   (Mac: `/Applications/XAMPP/htdocs/`).
4. In your browser open: **http://localhost/know-your-place-php/setup.php**
   You should see "Setup finished". This creates the database. You only need to do it once.
5. Open the website: **http://localhost/know-your-place-php/**

Demo company admin: name `uv_admin`, password `parking123`.
Users and new company admins use SIGN UP.

Open the folder in VS Code (File > Open Folder) to read and edit the files. After you edit a file, save it (Ctrl+S) and refresh the browser. There is nothing to restart.

## 2. How it works

```
Browser (index.html + css + js/app.js)
      |  fetch("api/login.php", {name, password})
      v
Apache runs the PHP file  --->  MySQL database (kypp)
      |
      v  answers with JSON  { "user": {...} }   or   { "error": "..." }
Browser (app.js) shows the next page or the error message
```

- **HTML, CSS, JavaScript** run in the visitor's browser. They are the pages you see.
- **PHP** runs only on the server. Visitors never see PHP code, only its answer.
- **MySQL** stores the data: users, establishments, and parking counts.

## 3. What each file does

| File | Job |
|---|---|
| `index.html`, `css/style.css`, `js/app.js` | The website you see (same design as your prototype) |
| `setup.php` | Run once: builds the database and creates the demo admin |
| `database/database.sql` | The tables: `establishments`, `users`, `parking_updates` |
| `api/helpers.php` | Shared code: database login, session start, `json_out()`, `fail()`, `current_user()` |
| `api/signup.php` | Creates an account (a company admin also creates their establishment) |
| `api/login.php` | Checks name + password, then remembers you in a session |
| `api/logout.php` | Forgets the session |
| `api/me.php` | Says who is logged in |
| `api/establishments.php` | Search (`?q=visayas`) or one establishment (`?id=1`) |
| `api/update.php` | SAVE UPDATE button: only that establishment's admin may use it |

## 4. PHP in 2 minutes (read these in the code)

```php
<?php                         // PHP code starts here
$name = "uv_admin";           // a variable always starts with $
echo "Hello " . $name;        // echo prints; a dot (.) joins text
$user = ['name' => 'juan'];   // an array: $user['name'] is "juan"
if ($role === 'admin') { }    // === means "exactly equal"
function fail($msg) { }       // your own reusable function
require __DIR__ . '/helpers.php';   // "paste that file in here"
$_POST, $_GET, $_SESSION      // built-in arrays: request data and logged-in memory
```

Three ideas used everywhere in `api/`:

1. **Prepared statements** (`$stmt = $pdo->prepare('... WHERE name = ?'); $stmt->execute([$name]);`).
   The `?` is filled in safely, so a visitor cannot sneak in SQL commands (SQL injection).
2. **Password hashing**: `password_hash()` stores a scrambled copy; `password_verify()` checks a typed password against it. The real password is never saved.
3. **Sessions**: after login, PHP stores `$_SESSION['user_id']` on the server and gives the browser a cookie. Each later request, `current_user()` reads it to know who you are.

## 5. Follow one click through the code: "SAVE UPDATE"

1. `js/app.js` sends `POST api/update.php` with `{id, available, occupied}`.
2. `update.php` calls `current_user()` (are you logged in?), checks `role === 'admin'`, and checks it is your own establishment.
3. `clean_int()` rejects negative or non-number values.
4. It runs `UPDATE establishments ...` and adds a row to `parking_updates`.
5. It answers with the new numbers as JSON, and the user's page shows them on its next 5-second refresh.

## 6. Look at the data in phpMyAdmin

Open **http://localhost/phpmyadmin**, click the `kypp` database on the left, then click a table such as `establishments` to see the rows.

## 7. Troubleshooting

| Problem | Fix |
|---|---|
| Browser downloads or shows raw PHP code | Open it through `http://localhost/...`, never by double-clicking the file |
| "Setup failed" | Start **MySQL** in XAMPP. If you set a MySQL password, put it in `DB_PASS` in `api/helpers.php` |
| Apache will not start (port 80 busy) | Close Skype or other web servers, or change Apache's port in XAMPP > Config |
| Page loads but login says "Cannot reach the server" | Check the folder is inside `htdocs` and the URL matches the folder name |
| "Server problem. Is MySQL running..." | Start MySQL and open `setup.php` once |

## 8. Before putting it online

Delete `setup.php`, change the demo admin's password, set a MySQL password, and use HTTPS.
