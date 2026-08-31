# 🌐 Deploy ke InfinityFree — Step by Step

## 📋 Yang Kamu Butuhkan

1. **Akun InfinityFree** — daftar gratis di [infinityfree.com](https://www.infinityfree.com)
2. **File Manager** atau **FTP Client** (FileZilla)
3. **Database** (bikin dari panel InfinityFree)
4. **Code panel** (download dari GitHub)

---

## 🔧 Step 1: Buat Akun + Hosting

1. Buka **https://www.infinityfree.com**
2. Klik **Sign Up** → isi email + password
3. Verifikasi email
4. Login → klik **Create Account**
5. Pilih **domain** (contoh: `license-panel.epizy.com`)
6. **Catat:**
   - Domain: `license-panel.epizy.com`
   - FTP Username: `epiz12345678`
   - FTP Password: (yang kamu buat)

---

## 🗄️ Step 2: Buat Database

1. Login ke InfinityFree → klik **MySQL Databases**
2. Isi:
   - Database Name: `mydb_license` (otomatis jadi `epiz123456_mydb_license`)
   - User Name: `epiz123456_mydb` (otomatis)
   - Password: (isi password yang kuat)
3. Klik **Create Database**
4. **Catat:**
   - DB Host: `sql123.epizy.com` (lihat di panel)
   - DB Name: `epiz123456_mydb_license`
   - DB User: `epiz123456_mydb`
   - DB Password: (yang kamu isi)

---

## 📁 Step 3: Upload Files

### Cara A: File Manager (Browser)
1. Login ke InfinityFree → klik **File Manager**
2. Buka folder `htdocs`
3. Upload semua file dari `license-panel/` ke situ
4. Pastikan struktur begini:
```
htdocs/
├── index.php
├── login.php
├── logout.php
├── dashboard.php
├── config.php
├── .htaccess
├── api/
│   ├── index.php
│   ├── connect.php
│   └── ...
├── includes/
│   ├── db.php
│   ├── functions.php
│   └── ...
├── assets/
│   ├── css/
│   └── js/
└── uploads/
    └── .htaccess
```

### Cara B: FTP (FileZilla)
1. Download **FileZilla** → install
2. Buka FileZilla → isi:
   - Host: `ftpupload.net`
   - Username: `epiz12345678` (dari panel)
   - Password: (password FTP)
   - Port: `21`
3. Klik **Quickconnect**
4. Di panel kiri: pilih semua file `license-panel/`
5. Di panel kanan: buka `htdocs/`
6. Drag semua file ke `htdocs/`

---

## ⚙️ Step 4: Edit config.php

Buka `config.php` → edit bagian database:

```php
<?php
/* ── Database ── */
define('DB_HOST', 'sql123.epizy.com');  // ← dari panel InfinityFree
define('DB_NAME', 'epiz123456_mydb_license');  // ← nama database
define('DB_USER', 'epiz123456_mydb');  // ← username database
define('DB_PASS', 'password_kamu');  // ← password database

/* ── App ── */
define('APP_NAME', '🐙 License Panel');
define('APP_VERSION', '1.0.0');
define('APP_URL', 'https://license-panel.epizy.com');  // ← domain kamu

/* ── Secret ── */
define('SECRET_KEY', 'GANTI_DENGAN_RANDOM_32_KARAKTER!');  // ← ganti!
```

### Generate SECRET_KEY:
```bash
# Jalankan di terminal:
php -r "echo bin2hex(random_bytes(16));"
```

---

## 🔄 Step 5: Auto-Install

1. Buka browser → `https://license-panel.epizy.com`
2. Auto-install akan jalan pertama kali
3. Akan muncul: **"✅ Installed successfully!"**
4. Login:
   - Username: `admin`
   - Password: `admin123`
5. **LANGSUNG GANTI PASSWORD!** di Profile

---

## ✅ Step 6: Verify

Cek semua work:

```bash
# Health check
curl https://license-panel.epizy.com/api/health.php

# Login test
curl -X POST https://license-panel.epizy.com/api/connect.php \
  -H "Content-Type: application/json" \
  -d '{"license":"TEST","device":"test"}'
```

---

## 🔒 Security Checklist

- [ ] Ganti admin password
- [ ] Ganti SECRET_KEY ke random string
- [ ] Ganti domain di config.php
- [ ] Hapus test files (test.php, test-integration.php, security-test.sh)
- [ ] Cek .htaccess working (config.php harus 403)
- [ ] Enable HTTPS (di panel InfinityFree → SSL)

---

## 🐛 Troubleshooting

### "Database connection failed"
- Cek DB_HOST, DB_NAME, DB_USER, DB_PASS di config.php
- Pastikan database sudah dibuat di panel

### "500 Internal Server Error"
- Cek error log di panel InfinityFree → Error Log
- Pastikan PHP 7.4 (InfinityFree default)

### "File not found"
- Pastikan file di `htdocs/` bukan di subfolder
- Cek `.htaccess` ada di `htdocs/`

### "Permission denied"
- Set permission: folders = 755, files = 644
- Di File Manager → kanan klik → Permissions

---

## 📝 Default Admin

| Field | Value |
|-------|-------|
| Username | `admin` |
| Password | `admin123` |
| Role | Admin |

**⚠️ WAJIB GANTI PASSWORD SETELAH LOGIN PERTAMA!**

---

*© 2026 Panxcz & Freebuff 🐙*
