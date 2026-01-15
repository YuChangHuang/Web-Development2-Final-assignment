# Ride Lab - PHP MVC Web Application

Ride Lab is a comprehensive bike fitting and comparison tool built with PHP MVC architecture. It helps cyclists find the perfect bike fit based on their body measurements and compare different bike geometries.

## Features

### Authentication & Security
- **User Registration & Login** - Secure user authentication with password hashing
- **Session Management** - PHP sessions for user authentication state
- **CSRF Protection** - CSRF tokens on all forms to prevent cross-site request forgery
- **XSS Protection** - Output escaping using `htmlspecialchars()` on all user-generated content
- **Password Hashing** - Uses PHP `password_hash()` with PASSWORD_DEFAULT algorithm

### Core Features

#### Body Measurements (CRUD)
- **Create/Read/Update/Delete** body measurements
- Stores: height, inseam, arm span, shoulder width
- Used for personalized bike fit recommendations

#### My Bikes (CRUD)
- **Create/Read/Update/Delete** user's bike collection
- Link bikes from the reference database
- Add custom nicknames and notes
- Track personal bike inventory

#### Bike Comparison
- Compare two bikes side-by-side
- View geometry differences (stack, reach, angles, etc.)
- Fit analysis based on user measurements
- Real-time updates via JavaScript fetch API

#### Bike Rankings
- Personalized bike rankings based on body measurements
- Fit score calculation for each bike
- Sorted by best fit score
- Real-time updates via JavaScript fetch API

#### Tyre Pressure Calculator
- Calculate optimal tyre pressure based on:
  - Rider weight (estimated from body measurements)
  - Tyre width
  - Terrain type (road, gravel, mountain)
- Returns front and rear pressure in PSI and bar
- Real-time updates via JavaScript fetch API

### API Endpoints

All API endpoints return JSON responses:

- `GET /api/bikes` - Get all bikes from database
- `GET /api/compare?bike1={id}&bike2={id}` - Compare two bikes
- `GET /api/ranking` - Get personalized bike rankings (requires authentication)
- `GET /api/tyre-pressure?tyre_width={mm}&terrain={type}&bike_id={id}` - Calculate tyre pressure (requires authentication)

### Technical Architecture

#### MVC Pattern
- **Models**: UserModel, BodyMeasurementModel, BikeModel, MyBikeModel
- **Views**: PHP templates with Bootstrap 5 styling
- **Controllers**: Handle HTTP requests and coordinate between Models and Views

#### Repository Pattern
- **Interfaces**: IUserRepository, IBodyMeasurementRepository, IBikeRepository, IMyBikeRepository
- **Implementations**: Concrete repository classes extending base Repository class
- **Data Access**: All database operations use PDO with prepared statements

#### Service Layer
- **Interfaces**: IUserService, IBodyMeasurementService, IBikeService, IMyBikeService
- **Business Logic**: Services handle validation, calculations, and coordinate repositories

#### Framework Components
- **Session Class**: Handles session management, flash messages, CSRF tokens, and authentication state
- **BaseController**: Provides common functionality (auth checks, CSRF validation, output escaping)
- **Router**: FastRoute for URL routing

## Database Schema

### Tables
- `users` - User accounts
- `body_measurements` - User body measurements
- `bikes` - Reference bike database with geometries
- `my_bikes` - User's personal bike collection

### Seed Data
- 12 bikes with complete geometry data
- Sample users (demo_user, test_user - password: "password")
- Sample body measurements and my_bikes entries

## Setup Instructions

1. **Start Docker containers:**
   ```bash
   docker compose up
   ```

2. **Install Composer dependencies:**
   ```bash
   docker compose run --rm php composer install
   ```

3. **Create database and load schema:**
   ```bash
   # Connect to MySQL container and run:
   mysql -u root -psecret123 < app/database/schema.sql
   mysql -u root -psecret123 < app/database/seed.sql
   ```

4. **Access the application:**
   - Main app: http://localhost/
   - PHPMyAdmin: http://localhost:8080 (user: root, password: secret123)

## Feature Mapping to Rubric Items

### Architecture & Design Patterns
- ✅ **MVC Pattern**: Clear separation of Models, Views, and Controllers
- ✅ **Repository Pattern**: Data access abstraction with interfaces
- ✅ **Service Layer**: Business logic separated from data access
- ✅ **Dependency Injection**: Services inject repositories, controllers inject services

### Routing
- ✅ **Central Router**: All routes defined in `app/public/index.php`
- ✅ **FastRoute Integration**: Using nikic/fast-route for URL routing
- ✅ **RESTful Routes**: Proper HTTP methods (GET, POST) for different operations
- ✅ **Dynamic Routes**: Parameterized routes (e.g., `/my-bikes/{id}/update`)

### Database & Security
- ✅ **PDO with Prepared Statements**: All queries use prepared statements to prevent SQL injection
- ✅ **Password Hashing**: `password_hash()` with secure defaults
- ✅ **CSRF Protection**: Tokens on all forms, validated server-side
- ✅ **XSS Protection**: `htmlspecialchars()` on all output
- ✅ **Session Security**: Secure session management

### CRUD Operations
- ✅ **Body Measurements CRUD**: Full Create, Read, Update, Delete operations
- ✅ **My Bikes CRUD**: Full Create, Read, Update, Delete operations
- ✅ **Form Validation**: Server-side validation with error messages
- ✅ **Flash Messages**: User feedback via session flash messages

### API & JavaScript
- ✅ **RESTful API Endpoints**: `/api/bikes`, `/api/compare`, `/api/ranking`, `/api/tyre-pressure`
- ✅ **JSON Responses**: All API endpoints return JSON
- ✅ **JavaScript Fetch**: `compare.js`, `ranking.js`, `tyre_pressure.js` use fetch API
- ✅ **Dynamic Updates**: Page sections update without full page refresh
- ✅ **Error Handling**: Proper error handling in JavaScript

### User Interface
- ✅ **Bootstrap 5 CDN**: Modern, responsive UI using Bootstrap 5
- ✅ **Responsive Design**: Mobile-friendly layout
- ✅ **Navigation**: Clear navigation menu with authentication state
- ✅ **Forms**: Properly styled forms with validation feedback
- ✅ **Tables**: Data displayed in responsive tables

### Code Quality
- ✅ **PSR-4 Autoloading**: Composer autoloading with proper namespaces
- ✅ **Type Hints**: PHP type hints on methods and properties
- ✅ **Error Handling**: Proper HTTP status codes and error messages
- ✅ **Code Organization**: Logical file structure and naming conventions

## File Structure

```
app/
├── database/
│   ├── schema.sql          # Database schema
│   └── seed.sql            # Seed data
├── public/
│   ├── index.php           # Main router
│   └── assets/
│       ├── css/
│       │   └── main.css
│       └── js/
│           ├── compare.js
│           ├── ranking.js
│           └── tyre_pressure.js
└── src/
    ├── Config.php          # Database configuration
    ├── Controllers/
    │   ├── BaseController.php
    │   ├── AuthController.php
    │   ├── BodyMeasurementController.php
    │   ├── MyBikeController.php
    │   ├── CompareController.php
    │   ├── RankingController.php
    │   ├── TyrePressureController.php
    │   └── Api/
    │       ├── BikeApiController.php
    │       ├── CompareApiController.php
    │       ├── RankingApiController.php
    │       └── TyrePressureApiController.php
    ├── Framework/
    │   ├── Repository.php
    │   └── Session.php
    ├── Models/
    │   ├── UserModel.php
    │   ├── BodyMeasurementModel.php
    │   ├── BikeModel.php
    │   └── MyBikeModel.php
    ├── Repositories/
    │   ├── IUserRepository.php
    │   ├── UserRepository.php
    │   ├── IBodyMeasurementRepository.php
    │   ├── BodyMeasurementRepository.php
    │   ├── IBikeRepository.php
    │   ├── BikeRepository.php
    │   ├── IMyBikeRepository.php
    │   └── MyBikeRepository.php
    ├── Services/
    │   ├── IUserService.php
    │   ├── UserService.php
    │   ├── IBodyMeasurementService.php
    │   ├── BodyMeasurementService.php
    │   ├── IBikeService.php
    │   ├── BikeService.php
    │   ├── IMyBikeService.php
    │   └── MyBikeService.php
    └── Views/
        ├── partials/
        │   ├── header.php
        │   └── footer.php
        ├── home.php
        ├── auth/
        │   ├── login.php
        │   └── register.php
        ├── body_measurements/
        │   ├── index.php
        │   └── form.php
        ├── my_bikes/
        │   ├── index.php
        │   └── form.php
        ├── compare.php
        ├── ranking.php
        └── tyre_pressure.php
```

## Testing the Application

1. **Register a new user** or login with:
   - Username: `demo_user`
   - Password: `password`

2. **Add body measurements** to enable personalized features

3. **Add bikes to "My Bikes"** from the reference database

4. **Compare bikes** to see geometry differences

5. **View rankings** to see which bikes fit you best

6. **Calculate tyre pressure** for different setups

## Security Features

- ✅ SQL Injection Prevention: PDO prepared statements
- ✅ XSS Prevention: Output escaping on all user data
- ✅ CSRF Protection: Tokens on all forms
- ✅ Password Security: Bcrypt hashing
- ✅ Session Security: Secure session management
- ✅ Authentication Required: Protected routes check authentication

## Technologies Used

- PHP 8+ with PDO
- MySQL/MariaDB
- FastRoute for routing
- Bootstrap 5 for UI
- Vanilla JavaScript with Fetch API
- Docker for development environment

## License

This project is for educational purposes.