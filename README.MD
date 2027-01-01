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
- Likes, Search and Undo for deleted posts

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

## Deploy to Vercel

The `Dockerfile` runs the site with Apache and PHP on Vercel's container runtime. There, sessions and uploaded images are stored in the database, because Vercel doesn't keep files.

1. Create an online MySQL database, for example a free TiDB Cloud Starter instance, and run `schema.sql` in it.
2. Import this repository in Vercel. `vercel.json` selects the Container preset.
3. Under Settings > Environment Variables, add `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASS`, and `DB_SSL` with the value `true`.
4. Redeploy.

## Fonts

Titles use Stick No Bills and the interface uses Yaldevi, both by Mooniak under the SIL Open Font License. The licences are in `fonts/`.

Developed by:
Lathursan
245056F
ITM B24
(Web programming Take Home assignment)
