# Termin.ba

A web platform for booking football venues in Sarajevo and finding players to join games.

## Project Description

Termin.ba is a web application that connects football players with sports venues and other players in Sarajevo. Users can discover venues, reserve time slots, organize games, join existing games, and review venues.

## Main Features

- Discover sports venues and view venue details.
- Register and log in securely.
- Authenticate users using JSON Web Tokens (JWT).
- Role-based authorization for administrators and regular users.
- Create and manage football games.
- Join existing games and prevent duplicate participation.
- Create, view, and cancel venue reservations.
- Submit and view venue reviews.
- View user profiles and personal activities.
- View weather information through an external weather API.
- Request logging and centralized error handling.
- REST API documented with OpenAPI/Swagger.

## Technologies

**Frontend**
- HTML5, CSS3, JavaScript
- Fetch API
- jQuery SPA routing (`jquery.spapp`)
- Hash-based navigation

**Backend**
- PHP
- FlightPHP 3.19.5
- Firebase PHP-JWT
- PDO
- DAO and Service architecture
- Middleware for authentication, authorization, and logging
- OpenAPI/Swagger

**Database**
- MySQL

**Development Tools**
- Visual Studio Code
- XAMPP
- DBeaver
- Git and GitHub
- Live Server

## Architecture

The application follows a layered architecture:

1. **Frontend:** HTML, CSS, and JavaScript views communicate with the backend through REST API requests.
2. **Routes:** FlightPHP handles incoming HTTP requests and responses.
3. **Middleware:** Authentication, authorization, request logging, and error handling.
4. **Services:** Business logic and validation.
5. **DAO:** Database operations using PDO and prepared statements.
6. **Database:** MySQL stores users, venues, games, reservations, participants, and reviews.

## Project Structure

```text
termin.ba/
├── backend/
│   ├── config/
│   ├── dao/
│   ├── logs/
│   ├── middleware/
│   ├── routes/
│   ├── services/
│   ├── index.php
│   └── composer.json
├── database/
│   └── termin.sql
├── docs/
│   ├── AI_LOG.md
│   ├── database-schema.md
│   └── ERD.png
├── frontend/
│   ├── css/
│   ├── js/
│   ├── static/
│   ├── views/
│   └── index.html
├── AGENTS.md
├── README.md
└── .gitignore
```

## Database

The MySQL database is named `termin_ba`.

Main entities:

- `users`
- `venues`
- `games`
- `reservations`
- `game_participants`
- `reviews`

The database schema uses primary keys, foreign keys, unique constraints, and validation constraints. Sample data is provided in `database/termin.sql`.

## Authentication and Authorization

The application uses JWT authentication.

- Users can register and log in.
- Passwords are stored using secure password hashing.
- Successful login returns a JWT.
- Protected API routes require an `Authorization: Bearer <token>` header.
- AuthMiddleware validates JWT tokens.
- RoleMiddleware controls access based on user roles.
- Administrators can manage protected entities.
- Regular users have restricted permissions.
- Resource ownership is checked for user-specific operations.

## Middleware and Logging

The backend includes:

- Authentication middleware.
- Role-based authorization middleware.
- Request logging middleware.
- Centralized error handling.

Logs are stored locally:

- `backend/logs/info.log`
- `backend/logs/error.log`

Sensitive information such as passwords, JWT tokens, and database credentials must not be logged or committed.

## External API

The application integrates an external weather service to display weather information related to venue locations.

The weather feature is accessible through the frontend.

## Local Setup

### 1. Requirements

Install:
- XAMPP with Apache and MySQL.
- PHP compatible with the project dependencies.
- Composer.
- Visual Studio Code with Live Server extension.

### 2. Clone the repository

```bash
git clone https://github.com/jasenkozlatarevic/termin.ba.git
cd termin.ba
```

### 3. Install backend dependencies

```bash
cd backend
composer install
```

### 4. Configure the database

Start Apache and MySQL through XAMPP.

Create the MySQL database `termin_ba` and import:

```text
database/termin.sql
```

### 5. Configure backend credentials

Copy:

```text
backend/config/config.example.php
```

to:

```text
backend/config/config.php
```

Update the local database credentials and JWT secret.

Never commit `backend/config/config.php` or actual log files.

### 6. Run the application

Place the project in:

```text
C:\xampp\htdocs\termin.ba
```

Start Apache and MySQL in XAMPP.

Open the frontend using Live Server:

```text
http://127.0.0.1:5500/frontend/index.html#home
```

Backend API base URL:

```text
http://localhost/termin.ba/backend
```

### 7. API Documentation

Swagger UI:

```text
http://localhost/termin.ba/backend/swagger
```

## Testing

The project includes tests and manual verification for:

- Database connectivity.
- DAO CRUD operations.
- User registration and login.
- JWT authentication.
- Protected API routes.
- Role-based authorization.
- Reservation ownership.
- Game participation.
- Venue reviews.
- Request and error logging.

PHP syntax can be checked using:

```bash
php -l backend/index.php
```

## AI Usage Documentation

AI assistance, prompts, implementation notes, and corrections are documented in:

```text
docs/AI_LOG.md
```

Project-specific development guidelines are documented in:

```text
AGENTS.md
```

## Current Project Status

Milestones 1–4 cover the frontend application, database implementation, backend REST API, authentication, authorization, middleware, logging, and frontend-backend integration.

The application is developed and tested locally using XAMPP.

## Repository

GitHub: https://github.com/jasenkozlatarevic/termin.ba
