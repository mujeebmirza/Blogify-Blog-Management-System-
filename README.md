# Blog Management System

A complete blog management system built with PHP, MySQL, and Bootstrap. This project demonstrates database design, implementation, and full-stack web development.

## Features

### 1. Database Design
- Complete ERD (Entity Relationship Diagram)
- Entities: Users, Posts, Categories, Comments
- Relationships: 1-1, 1-M
- Primary Keys, Foreign Keys, and Constraints

### 2. Database Implementation (MySQL)
- All tables with proper relationships
- Indexes for performance optimization

### 3. Backend (PHP)
- MySQL connection using PDO
- Dynamic SQL queries
- Authentication system (login/register)
- CRUD operations for all entities
- Role-based access control (admin, author, reader)

### 4. Frontend
- User-friendly Bootstrap interface
- Forms for data entry
- Tables for data display
- Responsive design

### 5. Key Functionalities
-  Login/Register system with authentication
-  Search & filtering functionality
-  Reports with aggregate functions (COUNT, SUM, AVG)
-  Dashboard with counts and statistics
-  Comments with auto-approval for admins and post authors
-  Post status workflow (Draft → Published → Archived, with restrictions for authors)
-  Image URL support for posts


## Project Structure


blog_system/
├── config/
│ └── db.php # Database connection
├── auth.php # Authentication functions
├── index.php # Home page (blog posts)
├── login.php # Login page
├── register.php # Registration page
├── dashboard.php # Role-based dashboard
├── posts.php # Posts management (with status transition rules)
├── categories.php # Categories management (admin only)
├── comments.php # Comments management (admin/author)
├── users.php # Users management (admin can delete, no role change)
├── search.php # Search functionality
├── post.php # Single post view (with auto-approve comments)
├── reports.php # Reports & analytics
├── blog_db.sql # Database schema (no sample data)
└── README.md # This file

## Installation (XAMPP)

### Step 1: Start XAMPP
1. Open XAMPP Control Panel
2. Start Apache and MySQL services

### Step 2: Create Database
1. Open phpMyAdmin (http://localhost/phpmyadmin)
2. Create a new database named `blog_db`
3. Click on the "Import" tab
4. Import the `blog_db.sql` file

### Step 3: Configure Project
1. Copy the `blog_system` folder to `C:\xampp\htdocs\`
2. Update database credentials in `config/db.php` if needed (default is XAMPP settings)

### Step 4: Run the Application
1. Open your browser
2. Navigate to: http://localhost/blog_system/

## Database Schema

### Tables
- **users**: User accounts with roles (admin, author, reader)
- **posts**: Blog posts with status (draft, published, archived) and image URL
- **categories**: Post categories
- **comments**: Post comments with approval status (pending/approved/rejected)
- **post_likes**: Many-to-many relationship for post likes

### Key SQL Features Used
- CREATE TABLE with constraints
- INSERT, UPDATE, DELETE
- SELECT with JOINs (INNER, LEFT)
- Subqueries
- Indexes
- Aggregate functions (COUNT, SUM, AVG, GROUP BY)

## Role-Based Permissions

| Action | Admin | Author | Reader |
|--------|-------|--------|--------|
| Read posts | All | Published + own drafts | Published only |
| Create posts | Yes | Yes | No |
| Edit posts | All | Own only | No |
| Delete posts | All | Own only | No |
| Manage categories | Yes | No | No |
| Manage users | Delete only | No | No |
| Approve comments | All | On own posts | No |
| Auto-approve own comments | Yes | On own posts | No |

## Post Status Workflow (for Authors)
- **Draft** → can become Draft or Published
- **Published** → can stay Published or become Archived
- **Archived** → can stay Archived or become Published
- **Admin** has no restrictions (can freely switch between all three statuses)

## License

This project is for educational purposes.