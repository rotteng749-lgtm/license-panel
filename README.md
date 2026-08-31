# 🐙 License Endpoint Panel

**PHP + MySQL License Key Server + Custom Endpoint Admin Panel**

Built for InfinityFree (PHP 7.4+, MySQL 5.7, no SSH, no Composer).

© 2026 Panxcz & Freebuff. All rights reserved.

---

## ✨ Features

- 🔑 **License Key Management** — Generate, bulk generate, ban/unban, device binding
- 🌐 **Custom Endpoint Engine** — Create any JSON endpoint at runtime with placeholder rendering
- 🎮 **Game Presets** — Pre-seeded for MLBB, Free Fire, PUBG, CODM, Genshin, Blood Strike, Brawl Stars, Standoff 2, HOK, and more
- 🔐 **Device Binding** — Bind devices to licenses with limits
- ⭐ **Tier System** — Trial, Standard, VIP, Unlimited with feature flags
- 📊 **Admin Dashboard** — Stats, activity logs, quick actions
- 🔒 **Security** — CSRF, bcrypt, prepared statements, rate limiting, .htaccess protection

## 📁 File Structure

```
license-panel/
├── index.php                 # Login UI + auto-install redirect
├── login.php                 # Login POST handler
├── logout.php
├── dashboard.php             # Admin dashboard
├── users.php                 # User management
├── licenses.php              # License key management
├── endpoints.php             # Custom endpoint CRUD
├── games.php                 # Game presets management
├── logs.php                  # Activity logs
├── settings.php              # App settings
├── profile.php               # User profile / password change
├── config.php                # DB + app constants (htaccess protected)
├── api/
│   ├── index.php             # API router for custom endpoints
│   ├── connect.php           # POST license connect
│   ├── config.php            # GET config links
│   ├── device-report.php     # POST device report
│   ├── version.php           # GET version info
│   ├── health.php            # GET health check
│   ├── hook/                 # Hook tool endpoints
│   ├── game/                 # Game preset endpoints
│   ├── cheat/                # Cheat tool endpoints
│   └── v1/                   # Legacy v1 API
├── assets/css/               # Obsidian Dark theme
├── assets/js/                # Frontend JS
└── includes/                 # Shared PHP (db, functions, install, layout)
```

## 🚀 Quick Start (Local Testing)

```bash
# 1. Start MySQL (if not running)
sudo service mysql start

# 2. Create database
mysql -u root -e "CREATE DATABASE license_panel; CREATE USER 'license_user'@'localhost' IDENTIFIED BY 'pass123'; GRANT ALL ON license_panel.* TO 'license_user'@'localhost'; FLUSH PRIVILEGES;"

# 3. Edit config.php with your DB credentials

# 4. Start PHP server
php -S 0.0.0.0:8080

# 5. Visit http://localhost:8080
# Auto-install creates tables + admin user
```

## 🚀 Installation (InfinityFree)

1. Upload all files to your InfinityFree hosting
2. Edit `config.php` with your database credentials
3. Visit your site — auto-install creates tables + default admin
4. Login: `admin` / `admin123` (change immediately!)

## 🎮 Supported Games (Pre-seeded)

| Game | Package | Tools |
|------|---------|-------|
| Mobile Legends | com.mobile.legends | herz-kimmy, PRIMEBIT, nusantara |
| Free Fire | com.dts.freefireth | dimz, gg |
| Free Fire MAX | com.dts.freefiremax | dimz, gg |
| PUBG Mobile | com.tencent.ig | Various |
| Call of Duty Mobile | com.activision.callofduty.shooter | Various |
| Genshin Impact | com.miHoYo.GenshinImpact | Various |
| Blood Strike | com.nllbloodstrike | Various |
| Brawl Stars | com.supercell.brawlstars | Various |
| Standoff 2 | com.axlebolt.standoff2 | Various |
| Honor of Kings | com.tencent.tmgp.sgame | Various |

## 🔑 API Endpoints

| Endpoint | Method | Auth | Description |
|----------|--------|------|-------------|
| `/api/connect.php` | POST | Body | Universal license connect |
| `/api/config.php` | GET | None | Config links + version |
| `/api/device-report.php` | POST | Body | Register device |
| `/api/version.php` | GET | None | Version info |
| `/api/health.php` | GET | None | Health check |
| `/api/hook/connect.php` | POST | Body | Hook tool connect |
| `/api/v1/connect.php` | POST | Body | Legacy v1 connect |
| `/api/game/presets.php` | GET | None | Game presets |
| `/api/cheat/features.php` | GET | None | Tier features |
| `/api/custom/*` | Any | Configurable | Custom endpoints |

## 📝 License Key Format

```
XXXXX-XXXXX-XXXXX-XXXXX-XXXXX
(29 chars, no ambiguous O/0/I/1)
```

## 🛡️ Security

- Password hashing with bcrypt
- PDO prepared statements (no SQL injection)
- CSRF tokens on all forms
- Rate limiting on API
- .htaccess protects config.php and includes/
- Honeypot field for bot detection

---

**Developer:** Panxcz & Freebuff 🐙
