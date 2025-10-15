# HSTU Online Academic Transcript Distribution System (PHP)

**Stack:** PHP 8+, MySQL, HTML5, CSS, JavaScript (Vanilla), PDO, Sessions

এই প্রজেক্টটি শিক্ষার্থী ও অ্যাডমিন—দুই রোলের জন্য তৈরি। শিক্ষার্থী লগইন করে Transcript Request করতে পারবে; অ্যাডমিন Pending রিকোয়েস্ট Approve/Reject/Issue করতে পারবে।

## Quick Start
1) `.env.php` কনফিগার করুন (ডাটাবেস তথ্য)।
2) MySQL-এ `database.sql` ইমপোর্ট করুন।
3) সার্ভারে `public/` ফোল্ডারটিকে ওয়েব-রুট হিসেবে সার্ভ করুন (Apache হলে `public/.htaccess` ব্যবহার করতে পারেন)।
4) প্রথমে একটি অ্যাডমিন ইউজার তৈরি করুন (database.sql-এ স্যাম্পল অ্যাডমিন ইউজার রয়েছে)।
5) ব্রাউজার: `http://localhost/` → লগইন/রেজিস্ট্রেশন → ড্যাশবোর্ড।

## Features
- Student registration + login (password_hash)
- Transcript request (program, session, copies, delivery method, address)
- Admin dashboard: pending/approved/rejected/issued স্ট্যাটাস
- Secure forms: CSRF token, prepared statements (PDO)
- Basic notification log (DB table) + future-ready mail() hook
- Clean UI + client-side validation

> নোট: Payment gateway এখানে Mock করা হয়েছে (`payment_status`, `payment_txn`)—প্রয়োজনে সহজে ইন্টিগ্রেট করা যাবে।

## Default Admin (from `database.sql`)
- **Email:** admin@hstu.edu
- **Password:** Admin@123

## Folder Structure
- `public/` → সব publicly accessible PHP পেজ
- `inc/`    → config, database, auth, csrf, utils
- `models/` → UserModel, RequestModel
- `actions/`→ form handlers (POST)
- `assets/` → CSS/JS

## Security Notes
- `password_hash()` + `password_verify()`
- CSRF token on all state-changing forms
- Session fixation prevention (regenerate id on login)
- Basic rate-limiting hook (placeholder) & input sanitization helper
