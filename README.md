# Atlas Solution Finder

Internal Laravel application for consultants to translate a company need into solution approaches, specific products or services, tags, and one measurable KPI.

## Main workflow

1. Record a business problem found during a client discussion.
2. Connect one or more solution approaches to that problem.
3. Connect products, services, or partial-fit approaches to the solution.
4. Use tags to filter matching offers.
5. Save a consulting case with exactly one KPI.

## Run locally

```bash
php artisan migrate
php artisan test
php artisan serve
```

Open `http://127.0.0.1:8000`.

The catalogue is designed to start without required sample data. The **Testing examples** page provides two reference scenarios without inserting them into the database. To completely clear local example data during development, use `php artisan migrate:fresh` (this deletes local records).

## Database design

- Problems and solutions use a many-to-many relationship through `problem_solution`.
- Offers and solutions use a many-to-many relationship through `offer_solution`.
- Offers and tags use a many-to-many relationship through `offer_tag`.
- A consulting case stores one selected KPI.
- `DB_TABLE_PREFIX=consult_` gives all database tables a common prefix.

## Quality checks

`php artisan test` runs the feature tests and a unit test for KPI suggestions. Before delivery, manually check the main workflow in Firefox, Chrome, and Edge.
