<?php

declare(strict_types=1);

/*
 * Only routes that belong to no module at all. Everything else is registered
 * by its own module through `Routes/` — see README.md ("Module system").
 *
 * `/` is not registered here: the Auth module owns it (redirects to the
 * dashboard, or to the login form when signed out).
 *
 * `/dashboard` is owned by the Dashboard module and is deliberately
 * permission-free: a user who holds no permissions at all must still have
 * somewhere to land after signing in. What the page *shows* is decided per
 * widget by the permissions the user holds.
 */
