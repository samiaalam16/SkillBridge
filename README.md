1. Extract the Zip File and place the "skillbridge" folder into the "htdocs" folder of XAMPP (e.g., C:\xampp\htdocs\skillbridge).

02. Make sure there is only one folder by the name "skillbridge" after extraction.
    After extraction, there can be two folders, one inside another (skillbridge\skillbridge).
    Simply cut the inside "skillbridge" folder and paste it directly into the "htdocs" folder.

03. Open the XAMPP Control Panel and start Apache and MySQL.

04. Open phpMyAdmin (http://localhost/phpmyadmin) and import the SQL file located at "skillbridge/database/skillbridge.sql".
    (No need to create the database manually — skillbridge.sql automatically creates the "skillbridge" database with all tables, views, functions, procedures, triggers, and sample data.)

05. Visit the link in your browser:
    "http://localhost/skillbridge/"

06. Login Credentials (Unified login page for both Member and Admin roles):
    - Member Accounts:
        Username: samia     | Password: password
        Username: shrity    | Password: password
        Username: sidratul  | Password: password
        Username: nabil     | Password: password
    - Admin Account:
        Username: admin     | Password: password

07. Requirements & Configuration:
    - XAMPP (Apache + MySQL/MariaDB + PHP 8.x + phpMyAdmin).
    - Default database config in "skillbridge/config.php": host = localhost, dbname = skillbridge, user = root, password = "" (empty). Update config.php if your MySQL root user has a password.

08. What is Included in the ZIP File:
    - "skillbridge/" — Complete PHP & MySQL web application (member portal, admin panel in /admin, styles/scripts in /assets, shared layout in /includes).
    - "skillbridge/database/skillbridge.sql" — Database schema and sample seed data (17 tables, 4 views, 3 functions, 4 procedures, 4 triggers).
