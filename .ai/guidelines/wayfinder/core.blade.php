# Laravel Wayfinder

Use Wayfinder to generate TypeScript functions for Laravel routes. In this project the output lives under `resources/frontend`: import controller actions from `@/frontend/actions/...` (e.g. `@/frontend/actions/Modules/Operator/Http/Controllers/OperatorController`) and named routes from `@/frontend/routes/...`. Where the `wayfinder-development` skill says `@/actions` or `@/routes`, use these paths. Regenerate with `php artisan wayfinder:generate --path=resources/frontend --with-form` (the Vite plugin does it in dev).
