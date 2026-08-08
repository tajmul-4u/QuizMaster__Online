# QuizMaster - Local Setup Guide

## Requirements
- XAMPP (Apache + MySQL + PHP 7.4+)

## Steps

### 1. Copy the project
Copy the `quizmaster` folder into your XAMPP `htdocs` directory:
```
C:\xampp\htdocs\quizmaster\   (Windows)
/Applications/XAMPP/htdocs/quizmaster/   (Mac)
/opt/lampp/htdocs/quizmaster/   (Linux)
```

### 2. Start XAMPP
Open XAMPP Control Panel and start **Apache** and **MySQL**.

### 3. Create the database
Open your browser and go to: http://localhost/phpmyadmin

- Click **Import** in the top menu
- Choose `quizmaster/database/schema.sql` and click **Go**
- Then click **Import** again
- Choose `quizmaster/database/seed.sql` and click **Go**

Your database `quizMaster` is now ready with tables and sample data.

### 4. Open the app
Go to: http://localhost/quizmaster/index.php

 

## Database Configuration
If your MySQL credentials are different, edit `quizmaster/config/database.php`:
- DB_HOST: 127.0.0.1
- DB_NAME: quizMaster
- DB_USER: root
- DB_PASS: root123
