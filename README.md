# Task Manager — PHP/MySQL Source

This is the application code referenced throughout the DevOps report and deployment
guide — drop the contents of `src/` straight into wherever those instructions say
`>>> YOUR CODE HERE`.

## Files

| File | Purpose |
|---|---|
| `config.php` | Opens the DB connection and starts the session. Every other page requires this first. Reads `DB_HOST`/`DB_NAME`/`DB_USER`/`DB_PASS` from environment variables (set by Docker/Kubernetes), falling back to local defaults if unset. |
| `task_manager.sql` | Database schema — `users` and `tasks` tables. Import this first. |
| `index.php` | Sends you to `login.php` or the right dashboard depending on session state. |
| `register.php` | Registration form. Lets you pick "Manager" or "User" as the role. |
| `login.php` | Login form. Verifies the password against the bcrypt hash and redirects by role. |
| `logout.php` | Destroys the session. |
| `manager_dashboard.php` | The three-part manager tool: create a task and assign it, monitor/toggle every task's status, delete user accounts. |
| `user_dashboard.php` | Shows only the logged-in user's own tasks; lets them toggle status and add a remark. |
| `style.css` | Shared styling (green theme, matches the screenshots in the report). |

## How to set it up

1. **Create the database and import the schema** (see the deployment guide, Part 1 or
   Part 3, depending whether you're running natively or in Docker):
   ```bash
   mysql -u root -p task_manager < task_manager.sql
   ```
2. **Copy `src/*` to wherever your web server serves from** — `/var/www/html/` for
   native Apache, or the `src/` folder that the Dockerfile's `COPY ./src/` line picks up.
3. **Set the database environment variables** (or edit the fallback values directly in
   `config.php` if you're not using Docker/Kubernetes):
   - `DB_HOST` — e.g. `localhost`, or `db` when running under Docker Compose/Kubernetes
   - `DB_NAME` — `task_manager`
   - `DB_USER` — your MySQL username
   - `DB_PASS` — your MySQL password
4. **Open the app and register your first account.** There's no seeded login on
   purpose — go to `register.php`, select **Manager**, and create your own account.
   Register a second account as **User** so you have someone to assign tasks to.

## Security notes (matches Section 7 of the report)

- Passwords are hashed with `password_hash()` (bcrypt) — never stored or compared in
  plain text.
- All database queries use PDO prepared statements — no string-concatenated SQL, so
  the app isn't vulnerable to basic SQL injection.
- All user-supplied text is passed through `h()` (an `htmlspecialchars()` wrapper)
  before being echoed back into HTML, to prevent stored XSS from a task title or
  remark containing HTML/script tags.
- Session ID is regenerated on login (`session_regenerate_id()`) to prevent session
  fixation.
- What this app still does **not** do, consistent with the limitations your report
  already documents: no CSRF tokens on forms, no rate-limiting on login attempts, no
  automated tests. Worth flagging if you extend this further.
