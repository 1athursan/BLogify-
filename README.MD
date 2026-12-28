# bLogify

A secure PHP & MySQL blogging platform.

## Features

- User Authentication
- Author Dashboard
- Subscriber Comments
- Category Management
- Image Upload
- CRUD Operations
- Secure Password Hashing
- Responsive UI

## Technologies

- PHP
- MySQL
- HTML
- CSS
- XAMPP

## Setup

1. Copy this folder into `C:\xampp\htdocs` and start Apache and MySQL.
2. In phpMyAdmin, create a database and import `schema.sql` into it. On an existing bLogify database, import it once too: it only adds what is missing.
3. Copy `.env.example` to `.env` and fill in your database details.
4. Open `http://localhost/<folder name>/`.

Register offers the subscriber and author roles only. To make an admin, register an account, then change its `role` to `admin` in phpMyAdmin.

Developed by:
Lathursan
245056F
ITM B24
(Web programming Take Home assignment)
