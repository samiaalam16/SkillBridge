SkillBridge – setup (XAMPP)
1. Start Apache and MySQL in XAMPP.
2. phpMyAdmin > Import > database/skillbridge.sql (recreates the skillbridge database with sample data).
   If you get error #1558 about mysql.proc, run:  sudo /Applications/XAMPP/xamppfiles/bin/mysql_upgrade -u root   then restart MySQL.
3. Copy this folder into your XAMPP htdocs folder and open http://localhost/skillbridge/
4. One login page for both roles. Member: samia / password (also shrity, sidratul, nabil). Admin: admin / password.
5. If your MySQL root has a password, edit config.php.
Database objects: 17 tables, 4 views, 3 functions, 4 procedures, 4 triggers.

What changed in v4 (admin panel)
- FIXED: the admin panel loaded no stylesheet (it looked for /admin/assets/style.css), so every admin page was unstyled. The "Admin dashboard" link and success messages were also broken. The sidebar now works on phones too.
- Restrictions: block a member from the entire app (they are signed out on their next click and see the reason + end date at login), or limit one feature: messaging, exchange requests, sessions, reviews, or hide them from search. Choose 1 hour, 24 hours, 3/7/30 days or permanent; timed ones lift themselves. Quick "Restrict"/"Unrestrict" buttons on the Users page, full controls on each member's page, and a Restrictions page listing everything in force plus history.
- Member reports: members can report a partner from Messages. Admin > Reports to resolve or dismiss, optionally restricting the member in the same step.
- Warnings and notices sent to a member's notifications; warning count on their file.
- Read any conversation and remove individual messages (Matches > view, or from a member's page).
- Reset a member's password (temporary password), edit their name/email/bio, export members to CSV.
- Broadcast & settings: send an announcement to all / teachers / inactive members, show a banner on every page, maintenance mode, open or close registration.
- Overview: "Needs attention" list, 14-day sign-up chart and a watch list of flagged members. Activity log can be filtered by area.
- Older databases are upgraded automatically on first load (new tables are created), so re-importing is optional — but re-importing database/skillbridge.sql gives a clean start.

What changed in v3
- Notification badges: Messages, Requests and Notifications show a count. Opening a conversation, the Requests or Matches page, or the Notifications page clears the matching badge.
- Roles: member (samia, shrity, sidratul, nabil / password) and administrator (admin / password). Same login page.
- Admin panel (/admin): overview, users, skills and categories, requests, matches, sessions, reviews, notifications, activity log.
- The admin_activity_logs table is now part of database/skillbridge.sql (13 tables, 4 views, 3 functions, 4 procedures, 4 triggers).
- Plainer layout, same colours.
