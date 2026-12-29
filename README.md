# Neo Care: Child Growth, Development and Nutrition Monitoring System

A web application for recording and monitoring a child's growth, development and nutrition. It is built with PHP and MySQL on a relational database and was developed as an individual project for the Database Management System Lab (CSE311L) course.

![Parent dashboard](screenshots/parent-dashboard.png)

## Features

**Parent**

- Manage child profiles
- Record growth, toilet logs, symptoms, vaccinations and milestones
- Sort records and filter milestones by age group
- Search nutrition plans and recipes by diet type
- Request, view and cancel consultations with a doctor

**Doctor**

- Approve, reject and complete consultation requests
- View the health records of assigned children

![Growth records](screenshots/growth-records.png)

## Technologies

PHP (PDO), MySQL / MariaDB, HTML, CSS and Bootstrap 5.

## Setup

Requires [XAMPP](https://www.apachefriends.org/) or another PHP and MariaDB environment.

1. Copy the `child_growth_db` folder into the XAMPP `htdocs` folder. Keep the folder name unchanged.
2. Start Apache and MySQL from the XAMPP control panel.
3. Open phpMyAdmin and import `database/child_growth_db.sql`.
4. If required, update the connection details in `child_growth_db/configuration/child_growth_db.php`.
5. Open `http://localhost/child_growth_db/modules/auth/register.php` and create an account.

The vaccination, milestone and nutrition pages display data from the `vaccination`, `milestone`, `nutrition_plan`, `recipe` and `rec_includes` tables, which must be populated separately.

## Database Design

The database consists of 18 tables covering users, children, health records, nutrition and consultations. The design process included an entity-relationship model, mapping to relations and normalization.

**Entity-relationship diagram**

![Entity-relationship diagram](docs/er-diagram.png)

**Relational schema**

![Relational schema after normalization](docs/relational-schema.png)
