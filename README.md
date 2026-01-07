# LearnHub - Professional E-Learning Platform

A complete, production-ready e-learning platform built with **Symfony 6**, **Doctrine ORM**, and **MySQL**. Features a modern design, comprehensive course management, and separate interfaces for students, teachers, and administrators.

## 🎯 Features

### 👨‍🎓 For Students
- Browse and search courses by category and level
- Enroll in courses
- Track learning progress
- Take quizzes with instant auto-correction
- Download PDF certificates upon course completion
- Comment and rate courses
- Responsive, modern dashboard

### 👨‍🏫 For Teachers  
- Create and manage courses
- Organize content using sections and lessons
- Support for multiple lesson types (Video, PDF, Text)
- Create quizzes with multiple-choice questions
- Monitor student progress and quiz performance
- Requires admin approval to start teaching

### 🎛️ For Administrators (No Login Required)
- Access dashboard directly at `/admin/dashboard`
- View platform statistics
- Approve teachers and courses
- Manage users (activate/deactivate)
- Feature courses
- Send broadcast notifications to all users or specific roles
- Full platform control

## 🛠️ Tech Stack

- **Framework:** Symfony 6.4
- **Database:** MySQL 8.0
- **ORM:** Doctrine
- **Templating:** Twig
- **PDF Generation:** DomPDF
- **Security:** Symfony Security with CSRF protection
- **Authentication:** Form login with password hashing

## 📦 Installation

### Prerequisites
- PHP 8.1 or higher
- Composer
- MySQL 8.0 or MariaDB
- Laragon (recommended) or any PHP/MySQL environment

### Setup Steps

1. **Navigate to project directory:**
   ```bash
   cd "c:\laragon\www\Learning Platform"
   ```

2. **Install dependencies (if not already done):**
   ```bash
   composer install
   ```

3. **Configure database in `.env` file:**
   The database is already configured for Laragon:
   ```
   DATABASE_URL="mysql://root@127.0.0.1:3306/learning_platform?serverVersion=8.0.32&charset=utf8mb4"
   ```

4. **Create database (already done):**
   ```bash
   php bin/console doctrine:database:create
   ```

5. **Run migrations (already done):**
   ```bash
   php bin/console doctrine:schema:update --force
   ```

6. **Load sample data:**
   ```bash
   php bin/console doctrine:fixtures:load
   ```

7. **Create upload directories:**
   ```bash
   mkdir public\uploads
   mkdir public\uploads\courses
   mkdir public\uploads\lessons
   ```

8. **Start Symfony server:**
   ```bash
   symfony server:start
   ```
   Or use Laragon's Apache server.

9. **Access the application:**
   - Homepage: `http://localhost:8000` or `http://learning-platform.test` (if using Laragon)
   - Admin Dashboard: `http://localhost:8000/admin/dashboard` (No login required!)

## 👤 Sample Users

After loading fixtures, you can use these accounts:

### Students
- **Email:** student@example.com  
  **Password:** password

- **Email:** student2@example.com  
  **Password:** password

### Teachers
- **Email:** teacher@example.com  
  **Password:** password  
  *(Approved and can create courses)*

- **Email:** teacher2@example.com  
  **Password:** password  
  *(Pending approval)*

## 🗂️ Project Structure

```
src/
├── Controller/
│   ├── Admin/AdminController.php
│   ├── Teacher/TeacherController.php
│   ├── Student/StudentController.php
│   ├── SecurityController.php
│   └── HomeController.php
├── Entity/
│   ├── User.php
│   ├── Course.php
│   ├── Section.php
│   ├── Lesson.php
│   ├── Quiz.php
│   ├── Question.php
│   ├── Answer.php
│   ├── Enrollment.php
│   ├── Progress.php
│   ├── Certificate.php
│   ├── Notification.php
│   ├── Comment.php
│   ├── Rating.php
│   ├── Category.php
│   └── Level.php
├── Repository/
└── DataFixtures/

templates/
├── admin/
│   ├── dashboard.html.twig
│   └── users.html.twig
├── teacher/
│   ├── dashboard.html.twig
│   └── pending_approval.html.twig
├── student/
│   └── dashboard.html.twig
├── security/
│   ├── login.html.twig
│   ├── register_student.html.twig
│   └── register_teacher.html.twig
├── home/
│   └── index.html.twig
└── base.html.twig
```

## 🔐 Security

- Role-based access control (ROLE_TEACHER, ROLE_STUDENT)
- Admin routes are **PUBLIC** (no authentication required) - intentional design
- Password hashing using Symfony's auto algorithm
- CSRF protection on all forms
- File upload validation
- Teacher approval workflow

## 🎨 Design

- Modern, professional UI with gradient effects
- Fully responsive (mobile, tablet, desktop)
- Card-based layout
- Professional color scheme
- Smooth animations and transitions
- Accessibility-friendly

## 📚 Database Schema

The platform includes 15 database tables:
- **user** - Teachers and students
- **course** - Course information
- **category** - Course categories
- **level** - Difficulty levels
- **section** - Course sections
- **lesson** - Individual lessons (video/PDF/text)
- **enrollment** - Student enrollments
- **progress** - Lesson completion tracking
- **quiz** - Course quizzes
- **question** - Quiz questions
- **answer** - Question answers
- **quiz_attempt** - Student quiz submissions
- **certificate** - Completion certificates
- **notification** - System notifications
- **comment** - Course comments
- **rating** - Course ratings

## 🚀 Key Routes

### Public
- `/` - Homepage
- `/login` - Login page
- `/register/student` - Student registration
- `/register/teacher` - Teacher registration

### Admin (No Auth Required)
- `/admin/dashboard` - Admin dashboard
- `/admin/users` - User management
- `/admin/courses` - Course management
- `/admin/broadcast` - Send notifications

### Teacher (Requires ROLE_TEACHER)
- `/teacher/dashboard` - Teacher dashboard
- `/teacher/courses/new` - Create course
- `/teacher/courses/{id}/edit` - Edit course

### Student (Requires ROLE_STUDENT)
- `/student/dashboard` - Student dashboard
- `/student/courses/browse` - Browse courses
- `/student/courses/{id}/enroll` - Enroll in course
- `/student/lessons/{id}` - View lesson

## 📝 Additional Features

- Multi-type lesson support (Video URLs, PDF uploads, Text content)
- Quiz system with instant grading
- Progress tracking per lesson
- Automatic certificate generation upon course completion
- Course rating and review system
- Notification system
- File upload with validation
- Course approval workflow
- Teacher approval workflow

## 🙏 Credits

Built with love using Symfony 6, following clean architecture principles and best practices.

---

**© 2026 LearnHub - All Rights Reserved**
