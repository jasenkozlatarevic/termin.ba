# Termin.ba - Project Guidelines

## Project Overview

Termin.ba is a web platform for booking football and sports venues in Sarajevo and finding players to join games.

The main goal of the application is to allow users to:
- Discover sports venues and football fields
- View venue details and available time slots
- Book a football or sports venue
- Create a game and look for additional players
- Join existing games
- Review venues

## Technologies

- Frontend: HTML5, CSS3, JavaScript
- Backend: PHP with FlightPHP
- Database: MySQL
- API Documentation: OpenAPI / Swagger
- Authentication: JWT
- Database Access: PDO
- Development Environment: XAMPP
- Version Control: Git and GitHub

## Architecture

The application follows a layered architecture:

- Presentation Layer - frontend and FlightPHP routes
- Business Logic Layer - services
- Data Access Layer - DAO classes
- Database Layer - MySQL

The frontend communicates with the backend through REST API endpoints.

## Project Structure

```text
termin.ba/
├── backend/
│   ├── config/
│   ├── dao/
│   ├── logs/
│   ├── middleware/
│   ├── routes/
│   └── services/
├── docs/
├── frontend/
│   ├── css/
│   ├── js/
│   ├── static/
│   └── views/
├── .gitignore
├── AGENTS.md
└── README.md
```

## Naming Conventions

- Use lowercase names for folders.
- Use meaningful and descriptive names for files.
- Use camelCase for JavaScript variables and functions.
- Use PascalCase for PHP classes.
- Use clear and consistent names for database tables and columns.
- Use descriptive names for API endpoints and service methods.

## Development Guidelines

- Keep frontend and backend code separated.
- Business logic should be placed in service classes.
- Database operations should be handled through DAO classes.
- Routes should remain focused on handling HTTP requests and responses.
- Do not store passwords or secrets directly in the source code.
- Do not commit sensitive configuration files or log files.
- Keep the code organized and easy to maintain.
## Database and DAO Guidelines

- Use PDO for all database operations.
- Use prepared statements for queries that accept user-provided values.
- Reuse the `BaseDao` class for common CRUD operations.
- Each entity should have its own DAO class extending `BaseDao`.
- Keep database connection settings in a local configuration file.
- Use `backend/config/config.example.php` as the template for local database configuration.
- Never commit `backend/config/config.php` or other files containing credentials.
- Maintain primary keys, foreign keys, and appropriate database constraints.
- Keep the database schema and ERD documentation synchronized with the SQL implementation.
- Include representative sample data in the database export.
- Test database connectivity and CRUD operations before submitting a milestone.

## Documentation and Testing

- Keep `README.md` updated with project setup and execution instructions.
- Update `docs/AI_LOG.md` to document AI assistance, important prompts, and examples of AI mistakes or corrections.
- Keep documentation consistent with the actual implementation.
- Run PHP syntax checks and relevant database tests before submitting changes.
- Submit each milestone on its designated Git branch and follow the repository's pull request and review requirements.
## Authentication and Authorization Guidelines

- Use JWT for user authentication.
- Passwords must be securely hashed using PHP password hashing functions.
- JWT tokens must be sent from the frontend using the Authorization: Bearer header.
- Use AuthMiddleware to verify JWT tokens on all protected routes.
- Use RoleMiddleware for reusable role-based access control.
- Administrators can manage all entities, while regular users have restricted permissions.
- Always verify resource ownership when users access or modify their own resources.
- Return appropriate HTTP status codes, especially 401 for unauthenticated requests and 403 for unauthorized actions.

## Middleware and Logging Guidelines

- Keep middleware reusable and register it through FlightPHP.
- Use LoggingMiddleware to record incoming requests.
- Store informational logs in backend/logs/info.log.
- Store errors in backend/logs/error.log.
- Log relevant authentication events, rejected requests, and external API failures.
- Never log passwords, JWT tokens, database credentials, or other secrets.
- Error responses must not expose stack traces, SQL queries, or internal file paths.

## Frontend Integration Guidelines

- Connect frontend functionality to backend REST API endpoints using AJAX or fetch.
- Do not use hard-coded entity data when the data should come from the database.
- Send the JWT token with every authenticated API request.
- Redirect unauthenticated users to the login page when the backend returns HTTP 401.
- Display clear and user-friendly messages when the backend returns HTTP 403.
- Refresh displayed data after successful create, update, or delete operations.
- Reflect user roles in the interface while keeping backend authorization as the actual security boundary.
- Keep the external API feature accessible through the frontend.
