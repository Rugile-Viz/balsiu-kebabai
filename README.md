# Balsių kebabai

A restaurant website with a public menu, optional online ordering for pickup, and an admin dashboard. Customers can browse the menu even when online ordering is paused.

This project was developed as an individual semester project for the Interactive Web Technologies course at Kaunas University of Technology (KTU).

## Features

### Customer website

- Browse menu categories, dishes, prices, and available options.
- Customize dishes and place an order for pickup when online ordering is enabled and the restaurant is open.
- Browse the menu on mobile devices or desktop.

### Staff and administration

- Manage incoming orders and update their status.
- Edit menu items and prices.
- Mark ingredients as unavailable and reflect the change in related menu options.
- Manage opening hours, online ordering settings, and staff access.

## Tech stack

- **Frontend:** HTML, CSS, JavaScript
- **Backend:** PHP
- **Database:** MariaDB
- **Local development:** XAMPP and Apache

## Run locally with XAMPP

1. Place the project folder in `C:\xampp\htdocs\balsiu-kebabai`.
2. Start **Apache** and **MySQL** in the XAMPP Control Panel.
3. Create a local database and import the project schema. Load sample menu data if it is provided separately.
4. Set the database name, username, and password in the project's local configuration.
5. Open [http://localhost/balsiu-kebabai/](http://localhost/balsiu-kebabai/).

## Testing

- Automated tests covered user roles, order submission, ordering modes, order status changes, system settings, and pickup.
- Browser checks covered menu browsing, the cart, and layouts at 320, 390, and 768 px.
- Lighthouse was used to evaluate the home and menu pages on mobile and desktop. After optimization, the mobile performance scores were **96** for the home page and **92** for the menu page.
