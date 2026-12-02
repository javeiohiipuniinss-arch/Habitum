# Gamified Habit Tracker — Solo Leveling RPG Progression System

A full-stack web application built with **HTML5, CSS3, Vanilla JavaScript, PHP 8+, and MySQL** that transforms daily habits into an RPG progression and status-window system inspired by *Solo Leveling*.

---

## Key Features

- **Dark Fantasy RPG UI ("System Window")**: Obsidian/navy glassmorphism panels, glowing cyan/blue accents, rank badges (`E` through `S`), and responsive navigation for desktop, tablet, and mobile.
- **Authentication & Onboarding**: Secure registration (`password_hash()`) with RPG Class selection (`Warrior`, `Tank`, `Mage`, `Assassin`, `Healer`), session-based login (`password_verify()` + `session_regenerate_id(true)`), and automatic seeding of 4 default habits (`Sleep`, `Fitness`, `Food`, `Water`).
- **RPG Progression Engine**:
  - **XP Curve**: `XP Required = 100 × Current Level` with automatic multi-level-up processing.
  - **Hunter Ranks**: Automatic promotion across `E-Rank` (Lv 1–4), `D-Rank` (Lv 5–9), `C-Rank` (Lv 10–19), `B-Rank` (Lv 20–29), `A-Rank` (Lv 30–49), and `S-Rank` (Lv 50+).
- **Transactional Habit Completion**: Database transactions (`SELECT ... FOR UPDATE`) and unique constraints prevent duplicate daily/weekly XP rewards even under concurrent requests.
- **Local-Date Streak System**: Tracks consecutive calendar days using the user's local timezone, maintains `longest_streak`, resets `current_streak` when a full day is missed, and renders a 14-day streak history grid.
- **Daily Quests, Achievements, Titles & Realm Rankings**: Automatic daily quest sync, locked/unlocked badges & RPG titles, XP transaction ledger, and dynamic MySQL global leaderboard.

---

## Project Structure

```text
Habitum/
├── index.php                  # Landing portal
├── register.php               # Hunter registration + RPG class selection
├── login.php                  # Session login
├── logout.php                 # CSRF-protected logout
├── dashboard.php              # Main Status Window, XP bar, daily quests, telemetry
├── habits.php                 # Habit creation, editing, toggling, deletion, completion
├── quests.php                 # Daily quests board & recommended quest presets
├── leaderboard.php            # Global Realm Rankings & Top 3 podium
├── profile.php                # Hunter dossier, badges, titles, streak & XP history
├── achievements.php           # Locked/unlocked badges & titles vault
├── settings.php               # Username, email, class, avatar, password, logout
├── config/
│   └── database.php           # PDO MySQL connection
├── includes/
│   ├── auth.php               # Session management & CSRF protection
│   ├── functions.php          # XP/level/rank/streak/quest/achievement engine
│   ├── header.php             # Shared HTML5 head
│   ├── navbar.php             # Responsive sidebar & mobile topbar
│   └── footer.php             # Shared footer, toast & System modal
├── api/
│   ├── complete_habit.php     # Transactional habit completion endpoint
│   ├── add_habit.php          # Create custom habit
│   ├── edit_habit.php         # Edit or activate/deactivate habit
│   ├── delete_habit.php       # Delete habit
│   ├── update_profile.php     # Update profile or password
│   └── get_dashboard.php      # JSON dashboard state
├── assets/
│   ├── css/
│   │   ├── style.css
│   │   ├── dashboard.css
│   │   └── responsive.css
│   ├── js/
│   │   ├── main.js
│   │   ├── dashboard.js
│   │   └── habits.js
│   └── images/
│       ├── avatars/           # 6 built-in Hunter SVG avatars
│       └── classes/           # 5 RPG class SVG emblems
└── database/
    └── gamified_habit_tracker.sql
```

---

## Setup Instructions (XAMPP)

1. **Install & Start XAMPP**
   - Launch the **XAMPP Control Panel**.
   - Start **Apache** and **MySQL**.

2. **Place Project in `htdocs`**
   - Copy or move this project folder into your XAMPP web root, for example:
     `C:\xampp\htdocs\habitum\`

3. **Import the MySQL Database via phpMyAdmin**
   - Open `http://localhost/phpmyadmin` in your browser.
   - Click **Import** in the top navigation bar.
   - Choose `database/gamified_habit_tracker.sql` from this project.
   - Click **Go** / **Import** at the bottom.
   - Verify that database `gamified_habit_tracker` is created with all **11 InnoDB tables** (`classes`, `users`, `habits`, `habit_logs`, `user_streaks`, `badges`, `user_badges`, `titles`, `user_titles`, `xp_transactions`, `daily_quests`) plus seed rows for classes, badges, and titles.

4. **Configure Database Credentials (if needed)**
   - Open `config/database.php`.
   - Default XAMPP credentials are pre-configured:
     - Host: `127.0.0.1`
     - Port: `3306`
     - Database: `gamified_habit_tracker`
     - User: `root`
     - Password: `""` (empty)
   - Update `DB_USER` / `DB_PASS` if your MySQL server uses custom credentials.

5. **Launch the Application**
   - Visit `http://localhost/habitum/` in your browser.

---

## Testing Checklist (Multi-User Verification)

1. **Registration & Default Seeding**:
   - Register two separate accounts (`HunterAlpha` as Warrior, `HunterBeta` as Mage) on `register.php`.
   - Confirm each user is saved in `users` at `level = 1`, `total_xp = 0`, `rank = 'E'`, and receives the 4 default habits (`Sleep`, `Fitness`, `Food`, `Water`).
2. **Authentication & Route Protection**:
   - Attempt to open `dashboard.php` while logged out; verify redirect to `login.php`.
   - Log in as `HunterAlpha` and verify session persistence across pages.
3. **Quest Completion, XP, Level & Rank Progression**:
   - Complete quests on `dashboard.php` or `quests.php`.
   - Verify XP bar updates dynamically, `habit_logs` and `xp_transactions` record the completion, and clicking again on the same day is blocked (`409 Conflict`).
   - Create a custom high-XP habit (e.g. `250 XP`) in `habits.php` and complete it to verify multi-level-up progression (`Level 1 -> Level 2 -> Level 3`) and badge unlock (`First Step`).
4. **Streaks & Isolation**:
   - Confirm `user_streaks` sets `current_streak = 1` and `longest_streak = 1` on first daily completion, and does not increment twice on the same calendar day.
   - Log in as `HunterBeta` and confirm habits, streaks, and XP are completely isolated, and `leaderboard.php` orders `HunterAlpha` and `HunterBeta` dynamically by `total_xp`.
5. **Profile & Settings**:
   - Update avatar, class, username, and password in `profile.php` / `settings.php`, log out, and log back in with the new password to verify persistence.
