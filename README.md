# Ride Lab
A bike fitting and comparison web application.

Demo Account:
Username: demo_user
Password: password

# Features

# Body Measurements
Store and manage body measurements (height, inseam, arm span, shoulder width, weight)
Used for personalized bike fit recommendations

# My Bikes
Manage personal bike collection
Link bikes from reference database
Add custom nicknames, notes, and images

# Bike Comparison
Compare two bikes side-by-side
View geometry differences (stack, reach, angles, wheelbase, etc.)
Fit analysis based on user measurements

# Bike Rankings
Personalized bike rankings based on body measurements
Fit score calculation for each bike
Sorted by best fit score

# Tyre Pressure Calculator
Calculate optimal tyre pressure based on:
Rider weight
Tyre width
Terrain type (road, gravel, mountain)
Tyre brand
Returns front and rear pressure in PSI and bar

# WCAG Accessibility Compliance
# Semantic HTML
Proper use of heading hierarchy (h1-h6)
Semantic elements (nav, main, article)
Descriptive alt text for all images

# Form Accessibility
All form inputs have associated labels
Proper label-for attribute relationships
Required field indicators
Clear error messages

# Keyboard Navigation
All interactive elements are keyboard accessible
Logical tab order
Focus indicators visible

# GDPR Compliance
# Data Collection
Only necessary data is collected (username, email for registration)
Body measurements are optional and user-controlled
Clear purpose for data collection

# Data Security
Passwords are hashed using PHP password_hash() with secure defaults
All database queries use PDO prepared statements to prevent SQL injection
XSS protection using htmlspecialchars() on all output
CSRF tokens on all forms to prevent cross-site request forgery
Secure session management

# User Rights
Users can update their body measurements
Users can delete their measurements
Users can manage their bike collection (create, update, delete)
Clear logout functionality that destroys session data



