# **Progress Log: Employee Management System**

## **2026-12-09 (as of 10:33, Asia/Manila)**

### **Done**

* **Database:** installed MySQL Server; created database `employeemanagement` and app user `ems_user`  
* **Backend:** Laravel project connected to MySQL (`PDS-PDF-System\backend`)  
* **First route:** `GET /api/health`  
* **Users table:** added `role` (user, admin, super\_admin) and `is_active`; made `name` nullable  
* **Super Admin:** preset account created with a seeder  
* **Authentication:** `POST /api/login`, `GET /api/me`, `POST /api/logout` using Sanctum tokens  
* **Roles:** role middleware (`RoleCheck`) protecting `GET /api/admin/ping`  
* **Sign-up:** `POST /api/signup` and `POST /api/verify-email` with a 6-digit code (10 minutes, 5 attempts), stored in `pending_registrations`; returns a registration token valid for 1 day. Fixed a bug that let a code be reused  
* **Password reset:** `POST /api/forgot-password` and `POST /api/reset-password` (fields `new_password`, `new_password_confirmation`)  
* **Time zone:** app and database connection set to Asia/Manila (+08:00)  
* **Final steps (reported done):** remaining reset and login checks, token expiry of 8 hours, `.env` Super Admin password update  
* **PDS Page 1 tables:** `pds_records`, `family_members`, `educations` migrated, with models and relationships. Tinker test passed, including TIN encryption  
* **Registration:** `POST /api/register` (`RegistrationController`) turns a verified sign-up into a user account with PDS Page 1 in one transaction. Written by the user from a code shape. Postman tests passed: successful registration, token reuse rejected, login works, "N/A" rejected for surname  
* **Optional middle names:** father, mother and spouse middle names made optional; registration test passed  
* **Single repository:** moved to [https\://github.com/gabgonzales-ph/employee-ms](https://github.com/gabgonzales-ph/employee-ms) with `backend` and `frontend` folders, keeping history; pushed to `main`. Replaces `ems-backend`

Emails currently go to the Laravel log, not the City SMTP server.

## **API list**

Local base URL: `http://127.0.0.1:8000`. Send `Accept: application/json`. "Token" means a Sanctum Bearer token.

| Method | Endpoint | Access | Request fields | Success returns |
| ----- | ----- | ----- | ----- | ----- |
| GET | `/api/health` | Public | None | `status` |
| POST | `/api/signup` | Public, throttled | `email`, `password`, `password_confirmation` | Message; code is emailed |
| POST | `/api/verify-email` | Public, throttled | `email`, `code` | `registration_token` |
| POST | `/api/register` | Public, with registration token | `registration_token`, `terms_accepted`, PDS Page 1 fields, `father`, `mother`, optional `spouse`, `children`, `educations` | 201: message, `token`, `role` |
| POST | `/api/login` | Public, throttled | `email`, `password` | `token`, `role` |
| GET | `/api/me` | Token | None | `id`, `email`, `role` |
| POST | `/api/logout` | Token | None | Message |
| POST | `/api/forgot-password` | Public, throttled | `email` | Message |
| POST | `/api/reset-password` | Public, throttled | `email`, `code`, `new_password`, `new_password_confirmation` | Message |
| GET | `/api/admin/ping` | Token; admin or super\_admin | None | Message |

**Planned:** `GET /api/pds` (token) returns the logged-in user's PDS with family members and educations; 404 if the account has none.

### **Decisions (PDS tables)**

* PDS fields are nullable in the database so partial records can be saved; required fields are checked by validation  
* UMID, Pag-IBIG, PhilHealth, PhilSys and TIN numbers are encrypted (depends on `APP_KEY`)  
* `archive_reason` is stored separately from `status`, so a restored record keeps its previous status  
* Middle names are optional for everyone, including father, mother and spouse (decided December 9\)

### **To check**

* Super Admin password differs from the one shared in chat  
* `ems_user` password changed (an earlier one was shared in chat)  
* `employee-ms` repository set to Private; remove or archive `ems-backend` after confirming the files and history  
* `users` and PDS table columns match the ERD diagram  
* `APP_KEY` backed up securely  
* PDS Fields list in `ems.md` shows middle names as optional  
* Throttled routes without a prefix share one per-IP limit; confirm whether `/api/register` is throttled  
* InterServer: PHP version, MySQL or MariaDB, and Node.js support for Next.js

### **Next**

1. `GET /api/pds` for the logged-in user (`PdsController`, code shape given)  
2. Next.js frontend in `frontend`, connected to the API  
3. PDS pages 2 to 4 and verification, positions and appointments, archive, activity logs, user management, PDF export

## **Working agreements**

* Guided coding. For each step give: the terminal command, file location, whether the file is new or existing, where the code goes, what it does and why it is needed  
* Give the shape of each code block with detailed in-line comments, and include the correct code line structure in each comment, not the complete code  
* The user writes the rest, then it is reviewed with the correct code lines (table columns: Where, Problem, Correct line of code)  
* Test APIs with Postman  
* Keep the API list up to date when endpoints are added or changed

