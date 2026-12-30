# Backend of a mobile app

An API with accounts, a token for each phone and expenses that only their owner sees, on Zion Light API Server.

## Run it

You need PHP 8.0 or later with `pdo_mysql`, Composer and a MySQL server.

```bash
composer install
cp sample.env .env          # then put your database account in it
php zlight create:db mobile_api
php zlight build:schema -n
php zlight shine:@3000
```

Run the tests with `php zlight test`. They use a database of their own.

The code is explained at https://docs.vilshub.net/zlas/examples/mobile-api/
