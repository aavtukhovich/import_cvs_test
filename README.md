# Product Import Solution

## Installation
composer install

./vendor/bin/sail up -d 
./vendor/bin/sail artisan migrate 

## Usage
php artisan products:import stock.csv
php artisan products:import stock.csv --test

php artisan products:import stock_more.csv --test
php artisan products:import stock_more.csv --test

## Testing
php artisan test