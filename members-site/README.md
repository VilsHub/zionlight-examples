# Members and a welcome email

A site with sign-up, sign-in and a page for members, on Zion Light Web. A queued job sends the welcome email: run `php zlight work`.

## Run it

You need PHP 8.0 or later with `pdo_mysql`, Composer and a MySQL server.

```bash
composer install
cp sample.env .env          # then put your database account in it
php zlight create:db members_site
php zlight build:schema -n
php zlight shine:@3000
```

Run the tests with `php zlight test`. They use a database of their own.

The code is explained at https://docs.vilshub.net/zlw/examples/members-site/
