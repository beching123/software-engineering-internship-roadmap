# Security

## Never commit secrets
Passwords, keys and codes belong in your private `.env` file (ignored by Git) or in your
host's environment-variable settings. `.env.example` must only ever contain placeholders.

## If a secret was committed by mistake
Deleting the file in a later commit is **not enough**: it stays in the Git history.
1. Change (rotate) the secret everywhere it was used: database password, `ADMIN_PASSWORD`,
   `ADMIN_REGISTRATION_CODE`, `APP_KEY` (new key: `php artisan key:generate`).
2. Only then clean the history if you want to (for example with `git filter-repo`).

## Reporting a problem
Open a private security advisory on the repository, or contact the maintainer directly.
Please do not post security problems in public issues.
