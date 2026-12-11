# Vitalize – Gymnastics Management System

Vitalize is a PHP-based Gymnastics Management System developed to simplify the administration and tracking of gymnastics programmes, gymnasts, enrolments, attendance and progress.

The application provides a centralised management interface where coaches and administrators can manage training programmes, maintain gymnast records, monitor attendance and keep track of participant progress.

This project demonstrates practical full-stack web development, server-side programming, data management and interactive user interface development.

## Features

### 1. Programme Management
- Create, view, edit and delete gymnastics programmes.
- Assign coaches to individual programmes.
- Store coach contact information.
- Specify programme duration in weeks.
- Categorise programmes by skill level:
  - Beginner
  - Intermediate
  - Advanced
- View the number of gymnasts enrolled in each programme.

### 2. Gymnast Management
- Register new gymnasts.
- Store first name, surname and age.
- Assign experience levels.
- Edit existing gymnast information.
- Remove gymnast records.

### 3. Enrolment Management
- Enrol gymnasts into available programmes.
- Prevent duplicate enrolments for the same gymnast and programme.
- Automatically record enrolment dates.
- Generate notifications when new enrolments are created.
- Send enrolment notifications to the assigned coach through email.

### 4. Attendance Tracking
- Select a programme and attendance date.
- Load the relevant gymnast roster.
- Mark gymnasts as present.
- Record progress notes.
- Save attendance records for individual training sessions.

### 5. Progress Tracking
- Monitor gymnast attendance against programme duration.
- Calculate attendance-based progress percentages.
- Display progress using visual progress bars.
- View each gymnast's associated programme.

### 6. Notification System
- Display notifications for new enrolments.
- Show notification counts.
- View notification messages and timestamps.
- Clear all notifications.

### 7. Data Validation
- Validate required programme and gymnast information.
- Check coach contact details for valid email addresses or phone numbers.
- Validate programme duration.
- Restrict gymnast ages to the specified range.
- Validate programme and experience skill levels.

## Technologies Used

| Technology | Purpose |
|---|---|
| PHP | Server-side programming and application logic |
| HTML5 | Application structure |
| CSS3 | Styling and layout |
| JavaScript | Interactive functionality |
| Tailwind CSS | Responsive interface styling |
| JSON | Data storage and management |
| Remix Icon | Interface icons |
| Google Fonts | Typography |

## Data Storage

Vitalize uses JSON-based file storage instead of a traditional MySQL database.

The application automatically creates its data directory and initial JSON files when required.

The following data files are managed by the application:

- `programs.json` – Gymnastics programme records.
- `gymnasts.json` – Gymnast information.
- `enrollments.json` – Programme enrolment records.
- `attendance.json` – Attendance and progress notes.
- `notifications.json` – Application notifications.

The application includes reusable JSON loading and saving functions, with file locking when saving data to help prevent simultaneous write conflicts.

## Technical Implementation

Some of the development concepts demonstrated in this project include:

- CRUD (Create, Read, Update and Delete) operations.
- PHP session management.
- Server-side form processing.
- Input validation.
- JSON data persistence.
- Reusable PHP functions.
- Array manipulation and filtering.
- Attendance calculations.
- Dynamic HTML rendering.
- JavaScript DOM manipulation.
- Notification handling.
- File handling and locking.

## Installation and Setup

### Requirements
- PHP 7.4 or later.
- A local PHP development environment or PHP-compatible web hosting.
- A modern web browser.
- Internet connection for externally hosted frontend libraries and fonts.

### Running Locally

1. Download or clone the repository.
2. Place the project folder inside your local web server directory.
3. Ensure PHP has permission to create and write to the `data` directory.
4. Start your local Apache/PHP server.
5. Open the application through your local server.

Example:

`http://localhost/vitalize/`

The application automatically generates the required JSON storage files when first launched.

## Project Purpose

Vitalize was developed as a practical web application to explore how programming can simplify administrative processes within a gymnastics environment.

The project focuses on managing structured information, automating repetitive administrative tasks and presenting data through an accessible interface.

It provided an opportunity to apply PHP programming, JavaScript, data handling, validation and frontend development concepts in a functional application.

## Future Improvements

Potential enhancements include:

- User authentication and role-based access.
- A dedicated database using MySQL.
- Advanced reporting and analytics.
- Improved attendance visualisations.
- More detailed gymnast performance tracking.
- Exportable attendance and programme reports.
- Enhanced security and data management.

## Developer

**Daiyaan September**

Aspiring Junior Software Developer | Junior Data Analyst

GitHub: [@Mrforgotten29](https://github.com/Mrforgotten29)

---

*Vitalize is a personal development project created to demonstrate practical application development and software engineering skills.*
