# **# Progress Log: Employee Management System**

# 

# **## 2026-12-09 (as of 16:20, Asia/Manila)**

# 

# **### Done**

# **- \*\*Database:\*\* installed MySQL Server; created database `employeemanagement` and app user `ems\_user`**

# **- \*\*Backend:\*\* Laravel project connected to MySQL (`PDS-PDF-System\\backend`)**

# **- \*\*First route:\*\* `GET /api/health`**

# **- \*\*Users table:\*\* added `role` (user, admin, super\_admin) and `is\_active`; made `name` nullable**

# **- \*\*Super Admin:\*\* preset account created with a seeder**

# **- \*\*Authentication:\*\* `POST /api/login`, `GET /api/me`, `POST /api/logout` using Sanctum tokens**

# **- \*\*Roles:\*\* role middleware (`RoleCheck`) protecting `GET /api/admin/ping`**

# **- \*\*Sign-up:\*\* `POST /api/signup` and `POST /api/verify-email` with a 6-digit code (10 minutes, 5 attempts), stored in `pending\_registrations`; returns a registration token valid for 1 day. Fixed a bug that let a code be reused**

# **- \*\*Password reset:\*\* `POST /api/forgot-password` and `POST /api/reset-password` (fields `new\_password`, `new\_password\_confirmation`)**

# **- \*\*Time zone:\*\* app and database connection set to Asia/Manila (+08:00)**

# **- \*\*Token expiry:\*\* confirmed `expiration` is 480 minutes (8 hours) in `config/sanctum.php`**

# **- \*\*PDS Page 1 tables:\*\* `pds\_records`, `family\_members`, `educations` migrated, with models and relationships. Tinker test passed, including TIN encryption**

# **- \*\*Registration:\*\* `POST /api/register` (`RegistrationController`) turns a verified sign-up into a user account with PDS Page 1 in one transaction. Written by the user from a code shape. Postman tests passed: successful registration, token reuse rejected, login works, "N/A" rejected for surname**

# **- \*\*Optional middle names:\*\* father, mother and spouse middle names made optional; registration test passed**

# **- \*\*Single repository:\*\* moved to https://github.com/gabgonzales-ph/employee-ms with `backend` and `frontend` folders, keeping history; pushed to `main`. Replaces `ems-backend`**

# **- \*\*Rate limiting:\*\* replaced the shared per-IP limit (`throttle:5,1`) with two named limiters in `AppServiceProvider`, written by the user. Postman tests passed**

# &#x20; **- `by-email`: 5 per minute per email and route, plus 30 per minute per IP and route**

# &#x20; **- `by-ip`: 20 per minute per IP and route**

# **- \*\*Frontend setup:\*\* Next.js app created in `frontend` (TypeScript, Tailwind, `src/` directory, App Router); shadcn/ui with Radix UI and the Lyra preset; Inter font; primary color navy `#003478`; `.env.local` holds `API\_URL` (server only, no `NEXT\_PUBLIC\_` prefix)**

# **- \*\*Authentication page UI (S1):\*\* `/auth` shows one card that switches between login and sign-up with a `mode` state; components `PasswordInput` (lock icon, show/hide eye) and `AuthCard`; seal at `public/seal.png`. Not yet connected to the API. Checked: both switches work, eye toggle works, narrow window looks right**

# **- \*\*Login proxy route:\*\* `POST /api/auth/login` in Next.js (`src/app/api/auth/login/route.ts`), written by the user. It forwards to Laravel `POST /api/login`, passes failures through unchanged (status and message), saves the token in an httpOnly cookie `ems\_token` (8 hours, `sameSite: lax`, `secure` in production only) and returns only `{ role }`. Postman tests passed: 200 with role only and no token in the body, HttpOnly cookie with the 8-hour expiry, 405 on GET, 429 over the limit**

# 

# **Emails currently go to the Laravel log, not the City SMTP server.**

# 

# **## API list**

# 

# **Local base URL: `http://127.0.0.1:8000`. Send `Accept: application/json`. "Token" means a Sanctum Bearer token, valid for 8 hours.**

# 

# **| Method | Endpoint | Access | Rate limit | Request fields | Success returns |**

# **|---|---|---|---|---|---|**

# **| GET | `/api/health` | Public | None | None | `status` |**

# **| POST | `/api/signup` | Public | `by-email` | `email`, `password`, `password\_confirmation` | Message; code is emailed |**

# **| POST | `/api/verify-email` | Public | `by-email` | `email`, `code` | `registration\_token` |**

# **| POST | `/api/register` | Public, with registration token | `by-ip` | `registration\_token`, `terms\_accepted`, PDS Page 1 fields, `father`, `mother`, optional `spouse`, `children`, `educations` | 201: message, `token`, `role` |**

# **| POST | `/api/login` | Public | `by-email` | `email`, `password` | `token`, `role` |**

# **| GET | `/api/me` | Token | None | None | `id`, `email`, `role` |**

# **| POST | `/api/logout` | Token | None | None | Message |**

# **| POST | `/api/forgot-password` | Public | `by-email` | `email` | Message |**

# **| POST | `/api/reset-password` | Public | `by-email` | `email`, `code`, `new\_password`, `new\_password\_confirmation` | Message |**

# **| GET | `/api/admin/ping` | Token; admin or super\_admin | None | None | Message |**

# 

# **Over the limit, the API returns 429 with a `Retry-After` header.**

# 

# **\*\*Planned:\*\* `GET /api/pds` (token) returns the logged-in user's PDS with family members and educations; 404 if the account has none.**

# 

# **### Frontend routes (Next.js proxy, `http://localhost:3000`)**

# 

# **The browser talks only to these routes. They call Laravel on the server and keep the Sanctum token in the httpOnly cookie `ems\_token`; the browser JavaScript never sees the token.**

# 

# **| Method | Route | Calls | Success returns |**

# **|---|---|---|---|**

# **| POST | `/api/auth/login` | Laravel `POST /api/login` | `{ role }`; sets `ems\_token` cookie |**

# 

# **\*\*Planned:\*\* signup, verify-email, register, forgot-password, reset-password and logout routes, plus a `/api/auth/me` route, following the same pattern.**

# 

# **### Decisions**

# **- PDS fields are nullable in the database so partial records can be saved; required fields are checked by validation**

# **- UMID, Pag-IBIG, PhilHealth, PhilSys and TIN numbers are encrypted (depends on `APP\_KEY`)**

# **- `archive\_reason` is stored separately from `status`, so a restored record keeps its previous status**

# **- Middle names are optional for everyone, including father, mother and spouse (decided December 9)**

# **- Auth routes are limited by email, not only by IP, because City staff may share one office IP**

# **- \*\*Token storage (decided December 9):\*\* the Next.js server acts as a proxy and keeps the Sanctum token in an httpOnly cookie. Chosen over Sanctum cookie mode (needs a shared domain and Laravel changes) and an in-memory Bearer token (logs the user out on refresh)**

# **- \*\*Authentication page:\*\* one card, defaults to login, switches to sign-up with a button and back; Forgot password and email verification (S3, S2) are planned as steps inside the same card**

# **- \*\*UI kit:\*\* shadcn/ui with Radix UI and the Lyra preset, Inter font, navy primary color**

# 

# **### To check**

# **- Super Admin password differs from the one shared in chat**

# **- `ems\_user` password changed (an earlier one was shared in chat)**

# **- `employee-ms` repository set to Private; remove or archive `ems-backend` after confirming the files and history**

# **- `users` and PDS table columns match the ERD diagram**

# **- `APP\_KEY` backed up securely**

# **- PDS Fields list in `ems.md` shows middle names as optional**

# **- Rate limiting changes committed and pushed**

# **- Frontend work committed and pushed; `.env.local` is not committed**

# 

# **### Security follow-ups (from the December 9 review)**

# **- \~\~Decide before the frontend: cookie login or Bearer token\~\~ Done: httpOnly cookie through the Next.js proxy (see Decisions)**

# **- Login does not revoke older tokens; decide whether to allow one device only**

# **- Production settings: `APP\_DEBUG=false`, HTTPS only (then the cookie `secure` flag turns on automatically), CORS limited to the frontend, real SMTP instead of the log**

# **- Optional: dummy password check when the email is unknown (timing), `Password::uncompromised()`, log failed admin logins**

# **- Signup reveals whether an email is registered (accepted for now)**

# **- InterServer: PHP version, MySQL or MariaDB, and Node.js support for Next.js (the proxy design needs Node.js on the server)**

# 

# **### Next**

# **1. Connect the login form in `AuthCard` to `POST /api/auth/login`, with error messages and redirect by role (user to dashboard, admin and super\_admin to Employees)**

# **2. Proxy routes and screens for sign-up, email verification (S2), forgot and reset password (S3), and logout**

# **3. `GET /api/pds` for the logged-in user (`PdsController`, code shape given)**

# **4. Registration pages (S4), then PDS pages 2 to 4 and verification, positions and appointments, archive, activity logs, user management, PDF export**

# 

# **## Working agreements**

# **- Guided coding. For each step give: the terminal command, file location, whether the file is new or existing, where the code goes, what it does and why it is needed**

# **- Give the shape of each code block with detailed in-line comments, and include the correct code line structure in each comment, not the complete code**

# **- Explain the concept behind every line in the chat, line by line, with the code shape (development plan, section 5)**

# **- The user writes the rest, then it is reviewed with the correct code lines (table columns: Where, Problem, Correct line of code)**

# **- Test APIs with Postman**

# **- Keep the API list up to date when endpoints are added or changed**

