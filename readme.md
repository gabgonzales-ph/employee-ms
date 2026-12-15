# Progress Log: Employee Management System

**Period:** 2026-12-09 to 2026-12-15 (updated December 15, 15:17, Asia/Manila)
**Repository:** [gabgonzales-ph/employee-ms](https://github.com/gabgonzales-ph/employee-ms) (`backend` and `frontend` folders)

## Contents

1. Status at a glance
2. Completed work
3. API list
4. Frontend routes
5. Decisions
6. Open items and checks
7. Security follow-ups
8. Next steps
9. Working agreements

---

## 1. Status at a glance

| Area | Status | Notes |
| ----- | ----- | ----- |
| Setup, authentication, registration | Done | Sanctum tokens, 6-digit email codes, rate limits |
| PDS tables and models | Done | Pages 1 to 4, all detail tables |
| PDS save, verification, activity logging | Done | Steps 3a to 3e and the Page 1 update |
| PDS PDF export (own PDS) | Done | Layout realigned to the Revised 2026 templates |
| Positions backend | Done | Postman tests passed |
| Appointments backend | Done | Postman tests passed |
| Admin employee management (8a to 8f) | Done | 42 Postman tests passed for 8a to 8e; 4 for 8f |
| Super Admin account management | Not started | See Next steps |
| Activity log endpoints | Not started | See Next steps |
| Position Description Form PDF export | Not started | See Next steps |
| Hardening and tests | Not started | See Security follow-ups |
| Frontend | Paused | Resumes after the backend is complete |

Emails currently go to the Laravel log, not the City SMTP server.

---

## 2. Completed work

### 2.1 Setup, authentication and registration

* Database: installed MySQL Server; created database `employeemanagement` and app user `ems_user`
* Backend: Laravel project connected to MySQL (`PDS-PDF-System\backend`)
* First route: `GET /api/health`
* Users table: added `role` (user, admin, super_admin) and `is_active`; made `name` nullable
* Super Admin: preset account created with a seeder
* Authentication: `POST /api/login`, `GET /api/me`, `POST /api/logout` using Sanctum tokens
* Roles: role middleware (`RoleCheck`) protecting `GET /api/admin/ping`
* Sign-up: `POST /api/signup` and `POST /api/verify-email` with a 6-digit code (10 minutes, 5 attempts), stored in `pending_registrations`; returns a registration token valid for 1 day. Fixed a bug that let a code be reused
* Password reset: `POST /api/forgot-password` and `POST /api/reset-password` (fields `new_password`, `new_password_confirmation`)
* Time zone: app and database connection set to Asia/Manila (+08:00)
* Token expiry: confirmed expiration is 480 minutes (8 hours) in `config/sanctum.php`
* PDS Page 1 tables: `pds_records`, `family_members`, `educations` migrated, with models and relationships. Tinker test passed, including TIN encryption
* Registration: `POST /api/register` (`RegistrationController`) turns a verified sign-up into a user account with PDS Page 1 in one transaction. Written by the user from a code shape. Postman tests passed: successful registration, token reuse rejected, login works, "N/A" rejected for surname
* Optional middle names: father, mother and spouse middle names made optional; registration test passed
* Single repository: moved to [https://github.com/gabgonzales-ph/employee-ms](https://github.com/gabgonzales-ph/employee-ms) with `backend` and `frontend` folders, keeping history; pushed to main. Replaces `ems-backend`
* Rate limiting: replaced the shared per-IP limit (`throttle:5,1`) with two named limiters in `AppServiceProvider`, written by the user. Postman tests passed
  * `by-email`: 5 per minute per email and route, plus 30 per minute per IP and route
  * `by-ip`: 20 per minute per IP and route

### 2.2 Frontend (paused)

* Setup: Next.js app created in `frontend` (TypeScript, Tailwind, App Router, no `src` folder: `app`, `components` and `lib` are at the root); shadcn/ui with Radix UI and the Lyra preset; Inter font; primary color navy `#003478`; `.env.local` holds `API_URL` (server only, no `NEXT_PUBLIC_` prefix)
* Authentication page UI (S1): `/auth` shows one card that switches between login and sign-up with a mode state; components `PasswordInput` (lock icon, show/hide eye) and `AuthCard` (default export); seal at `public/seal.webp`. Checked: both switches work, eye toggle works, narrow window looks right
* Login proxy route: `POST /api/auth/login` in Next.js (`app/api/auth/login/route.ts`), written by the user. It forwards to Laravel `POST /api/login`, passes failures through unchanged (status and message, plus the `Retry-After` header on 429), saves the token in an httpOnly cookie `ems_token` (8 hours, sameSite: lax, secure in production only) and returns only `{ role }`. If Laravel is unreachable or returns non-JSON, it returns 502 with `{ message }`. Postman tests passed: 200 with role only and no token in the body, HttpOnly cookie with the 8-hour expiry, 405 on GET, 429 over the limit
* Login form connected: `AuthCard` calls `/api/auth/login` with email and password state, a loading flag that disables the inputs and buttons, error messages (Laravel message, 429 countdown from `Retry-After`, server unreachable) and redirect by role (user to `/dashboard`; admin and super_admin to `/employees`). Code reviewed and fixed (sign-up submit wired to `handleSignup`, email icon added, inputs disabled while loading, 502 message key corrected). Sign-up shows a placeholder message and does not call the API yet. The user applied the fixes and confirmed the browser checks are done (December 9, 18:31)

### 2.3 Learning plan and documents

* Development plan section 5 added: explain the concept behind every line in the chat
* December 9, 19:31: development plan section 6 added (Docs Lookup Guide): every code shape now ends with a "Look up in the docs" table (part of the code, search term, Laravel or Next.js docs page and section, a question to answer), with no answers pasted; docs version must match the project (current Laravel, Next.js App Router)
* December 9, 19:43: development plan section 7 added (Keep the Project Documents Updated): any change to the project structure updates `claude/project structure` together with this log
* Project structure doc (December 9, 19:47): rewritten from the real folder trees of backend and frontend (made with `npx tree-node-cli -I "^node_modules|vendor|^storage|cache"`). The frontend has no `src` folder, so earlier `src/app/...` paths in this log were corrected to `app/...`. `database/database.sqlite` appears in the backend tree
* December 10, 09:00 to 10:20 (final format): development plan section 4 was revised four times and settled on short in-line comments with four one-line parts: Concept (docs term, page and section), Goal, Structure (a one-line syntax hint, not a sentence) and Why. Imports are written out. Sections 5 and 6 are folded into section 4. The working agreements below were simplified to match. The sample in the plan is the final `ActivityLog` model
* December 11: step 3 is split into 3a (NotNa rule), 3b (shared Page 1 rules), 3c (save each page), 3d (verification) and 3e (activity logging). See Next steps

### 2.4 PDS read endpoint and planning

* December 9, 20:36: `GET /api/pds` in the new `PdsController@show` (`app/Http/Controllers/PdsController.php`), with the route inside the `auth:sanctum` group in `routes/api.php`. Written by the user from a code shape and reviewed (added the `: JsonResponse` return type, fixed `response ()` spacing, and the 404 message was changed in the file after the first test, so it was retested). It uses `$request->user()->pdsRecord()->with(['familyMembers', 'educations'])->first()`; `User::pdsRecord()` is a hasOne that already existed. Returns the PDS with `family_members` and `educations`, or 404 with `{ message }` when the account has none (admins and Super Admins have no PDS). Postman tests passed (reported by the user): 200 for a registered user, 404 with the Super Admin token, 401 without a token, and an encrypted ID number returned as plain text
* Backend-first plan (December 10, 08:41): the frontend is paused until the backend is complete. Order agreed in Next steps
* ERD updated (December 10): the Database ERD in `ems.md` now has the table list and columns as text. `activity_logs` columns: id, actor_id (FK users), subject_user_id (FK users), action, entity_type, entity_id, old_values (JSON), new_values (JSON), created_at

### 2.5 Activity logs foundation (December 10, 14:06)

* `activity_logs` migration (`2026_12_10_084751_create_activity_logs_table.php`, batch 7) and the `ActivityLog` model (`app/Models/ActivityLog.php`), written by the user from code shapes and reviewed
* The model has the Fillable attribute with the 7 ERD columns, `UPDATED_AT = null`, array casts for `old_values` and `new_values`, actor and subject relations, a static `record()` helper (four required parameters, three optional) and model events that block update and delete
* The migration matches the ERD, with restrictOnDelete foreign keys, `created_at` filled by MySQL, and three indexes (subject_user_id + created_at, actor_id + created_at, entity_type + entity_id)
* Tinker tests passed (reported by the user): full and minimal `record()` calls, arrays read back from the JSON columns, `created_at` in Asia/Manila, actor and subject relations (subject is null when not given), `update()` and `delete()` throw, a missing actor is rejected by the foreign key, and id is ignored by mass assignment. Test rows were removed with SQL
* Two limits were confirmed: an update through the query builder skips the model events, and the `ems_user` MySQL login can delete rows. Both are covered by the permission follow-up in the security list
* Reviewed fixes: wrong Model import, a semicolon after the attributes, `actor_id` missing from the fillable list, a missing `subject()` relation, and `record()` mapping the actor to the wrong column

### 2.6 Step 2: remaining PDS tables (December 10, 14:23 to December 11, 09:08)

Seven tables, seven models and three new `pds_records` columns. Done in this order:

* Migrations (8): `eligibilities`, `work_experiences`, `trainings`, `voluntary_works`, `other_information`, `declarations`, `character_references`, and `add_missing_columns_to_pds_records_table` (adds `deleted_at`, `has_incomplete` default false, `terms_accepted_at`). Files `2026_12_10_141504` to `2026_12_10_141511`, generated and run with `php artisan migrate`. Each detail table has `pds_record_id` (`constrained()->cascadeOnDelete()`, same as `family_members`) and `timestamps()`. All PDS columns are nullable except `other_information.type` (enum skill, distinction, membership). `declarations` has a unique `pds_record_id` (one row per PDS), the 12 Yes/No answers and 8 detail columns made with foreach loops, and text columns for the three ID numbers
* Models (7), written by the user from code shapes and reviewed: `Eligibility`, `WorkExperience`, `Training`, `VoluntaryWork`, `OtherInformation`, `Declaration`, `CharacterReference`, each with Fillable and `pdsRecord()`. Casts: dates on the date columns; `is_government` boolean on `WorkExperience`; 12 Yes/No booleans, 2 dates and encrypted on `q40b_id_no`, `q40c_id_no` and `gov_id_no` on `Declaration`. Reviewed fixes: 'timestamps' wrongly in the Fillable list; incomplete and duplicated Fillable list and missing casts in `Declaration`; relation named `PdsRecord()` instead of `pdsRecord()`; missing `is_government` boolean cast
* `PdsRecord`: added `eligibilities()`, `workExperiences()`, `trainings()`, `voluntaryWorks()`, `otherInformation()`, `characterReferences()` (hasMany) and `declaration()` (hasOne); `has_incomplete` and `terms_accepted_at` in Fillable; casts for `has_incomplete` (boolean), `terms_accepted_at` and `deleted_at` (datetime). Fixed a typo `boolen` that made `GET /api/pds` return a 500 error
* `RegistrationController`: `terms_accepted_at` is now saved with `user->pdsRecord()->create(data + ['terms_accepted_at' => now()])`
* `PdsController@show`: the `with([...])` list now loads the seven new relations
* Postman tests (December 10, 14:47 to 14:53, reported by the user): a new user registered with 201; `GET /api/pds` returned `has_incomplete: false`, `terms_accepted_at` filled and the seven new keys (empty lists, declaration null)
* Tinker tests (December 10, 15:37, confirmed December 11, 09:08, reported by the user): all models create, read back and relate correctly. Date casts, `is_government` boolean, decimal strings and the Yes/No booleans read as expected (`q36` null when unanswered). `gov_id_no` and `q40b_id_no` are stored encrypted in MySQL and decrypt when read. A second Declaration for the same PDS is rejected (error 1062, unique index); a bad enum value and a missing PDS are rejected by MySQL; all seven relations load from `PdsRecord`. Test rows were removed with SQL

### 2.7 Steps 3a and 3b: shared N/A rule (December 11, 09:39 to 10:28)

The "N/A not allowed in required fields" check now lives in one rule class, and Page 1 registration uses it. Written by the user from code shapes and reviewed.

* `app/Rules/NotNa.php` (new, `php artisan make:rule NotNa`): a rule object implementing `ValidationRule`. It fails when a string value, after `trim()` and `strtoupper()`, is one of N/A, NA, N.A, N.A. or NONE (strict `in_array`). Non-string values pass untouched. Message: "The :attribute field cannot be N/A." Reviewed fix: N.A. (with the final dot) was missing from the list, so it passed; added
* `app/Support/PdsRules.php` (new, with the new `app/Support` folder): `PdsRules::page1()` returns the 25 Page 1 rules that use `NotNa` (surname, first_name, place_of_birth, civil_status_other, blood_type, mobile_no, dual_country, the four `res_` and four `perm_` address fields, father, mother and spouse surname, first_name and middle_name, and `children.*.full_name`). Every rule line matches the old inline rule. The other Page 1 rules stayed inline in the controller (decided December 11)
* `RegistrationController`: the `$notNA` regex (`not_regex`) and the 25 inline lines that used it were deleted; `...PdsRules::page1()` is spread into the `validate()` array, with `use App\Support\PdsRules;` added by the user. The new rule is stricter than the regex: it also rejects N.A, N.A. and none
* Tests (reported by the user, December 11, 10:28): Tinker checks of the rule and Postman checks of `POST /api/register` passed

### 2.8 Step 3c, parts 1 to 3: saved-page columns and rules for Pages 2 to 4 (December 14, 08:17 to 09:20)

* Migration `2026_12_14_081714_add_page_saved_columns_to_pds_records_table.php`: adds nullable timestamps `page2_saved_at`, `page3_saved_at` and `page4_saved_at` to `pds_records` (after `terms_accepted_at`, in that order); `down()` drops the three. Written by the user from a code shape and reviewed (style only: spaces before `)` and the layout of `dropColumn`). Run with `php artisan migrate`; the column list confirmed in Tinker (51 columns). `pds_records.verified_at` already existed (checked in Tinker), so it was not added
* `PdsRules::page2()`, `page3()` and `page4()` (`app/Support/PdsRules.php`): generated on the user's request. Pages 2 and 3: every list is nullable, so an empty page passes; an entry that is sent must have its required fields (`NotNa` on required text, `date_to` not before `date_from`, `before_or_equal:today` on exam and start dates, `is_government` boolean, `other_information.*.type` one of skill, distinction, membership). Page 4: declaration object with the 12 answers (q34a to q40c) required and boolean, each detail required only when its answer is true (`required_if:declaration.qXX,true`, max:255, `NotNa`), `q35b_date_filed` as a date, the government ID fields and `date_accomplished`, and `character_references` required with at least one entry, each with name, address and contact. The request shape for Page 4 is `{ declaration: {...}, character_references: [...] }`
* Tests (reported by the user, December 14): Tinker checks of `page2()`, `page3()` and `page4()` with `Validator::make(...)` passed and were verified by the user (empty page passes, N/A caught, date order, missing fields listed, `required_if` on Yes answers, at least one reference)

### 2.9 Step 3c, part 4: save Pages 2 to 4 (December 14, 09:20 to 10:40)

`PUT /api/pds/page/{page}` saves one page of the logged-in user's PDS.

* Route: inside the `auth:sanctum` group in `routes/api.php`, limited to pages 2, 3 and 4 with `->where('page', '[2-4]')` (a first attempt that passed an array crashed route compiling). Page 1 returned 404 until the Page 1 update
* `PdsController@savePage`: takes the PDS of the token's user (404 `{ message }` when none, such as admins), validates with `PdsRules::page2()`, `page3()` or `page4()`, then in one `DB::transaction` replaces the page's entries (old rows deleted, new rows created; the single declaration row uses `updateOrCreate`; character references are replaced) and sets `page{N}_saved_at`. Returns `{ message: "Page N saved." }`. Blank values stay null in the database
* Fixes made while testing: the three page columns added to `PdsRecord` `$fillable` and `casts()` (`page2_saved_at` stayed null until then); a typo in the controller import (`App\Suppport`); `PdsRules.php` on disk was missing `page4()` until replaced; the date casts in the detail models changed to `'date:Y-m-d'` because the plain date cast returned UTC timestamps one day early in the JSON (stored values were correct)
* Postman collection: `EMS-PDS-page-save.postman_collection.json` (18 requests with checks: logins, valid saves for pages 2 to 4, N/A and date-order rejections, replace with empty lists, second save of Page 4 updating the single declaration row, 422 saves changing nothing, page 1 and Super Admin 404, no token 401). Results reported by the user (December 14, 10:40): all passed; request 17 passed after a fresh Super Admin login (its token variable had been empty, which gave 401)

### 2.10 Step 3d: verification (December 14, 10:44 to 14:17)

An account is verified when the PDS pages are saved and valid (at this step, Page 1 counted as complete).

* `app/Support/PdsCompleteness.php` (new): `missing($pds)` runs `PdsRules::page2()`, `page3()` and `page4()` on the stored data (`loadMissing` + `toArray`, the same keys as the requests) and returns only the pages with problems: the failing keys, plus `pageN_saved_at` when a page was never saved. `sync($pds)` sets `verified_at` once nothing is missing (never cleared), sets `has_incomplete` for a verified account with a gap, writes both with `forceFill`, and returns `status($pds)`. `status($pds)` is read only: `{ verified, has_incomplete, missing }`. `isComplete($pds)` is a shortcut
* `PdsRules`: new constant `DECLARATION_DETAILS` (each of the 12 questions with its detail columns), used by `page4()` and by `savePage`
* `PdsRecord`: `has_incomplete` and the three `page*_saved_at` columns removed from `$fillable` (set by the server with `forceFill`); `terms_accepted_at` stays because registration uses `create()`
* `PdsController`: `savePage` now clears a question's detail columns when its answer is No, saves the page timestamp with `forceFill`, runs `PdsCompleteness::sync($pds)` inside the transaction and returns `{ message, verified, has_incomplete, missing }`; new `status()` method (404 `{ message: "No record existing." }` when there is no PDS, the same text as `show()`). Route `GET /api/pds/status` added in `routes/api.php`
* Tests (reported by the user, December 14): Tinker checks of `missing()` passed: PDS 6 gives `[]`, a null `page3_saved_at` gives `page3 => ['page3_saved_at']`, a 'none' position title gives `page2 => ['work_experiences.0.position_title']`, no references gives `page4 => ['character_references']`. Postman: `GET /api/pds/status` for PDS 6 returned `verified: false, missing: []` before any sync (it was completed before 3d existed), then `verified: true` with `verified_at = 2026-12-14 14:13:39` after a save; a newly registered user's status returned `verified: false` with page2, page3 and page4 each listing their `pageN_saved_at`, and page4 also listing `declaration`, `declaration.q34a` to `q40c`, the government ID keys and `character_references`. Not reported: the stale-details clearing check and the Tinker check that a verified account with a gap gets `has_incomplete` while `verified_at` stays

### 2.11 Step 3e: activity logging for PDS page saves (December 14, committed 14:50, tested 14:57)

* `app/Support/PdsLog.php` (new): `snapshot($pds, $page)` reloads one page's relations and drops id, `pds_record_id` and timestamps. `pageSaved()` writes `pds.page_saved` with the before and after data, writes nothing when a saved page did not change, removes `gov_id_no`, `q40b_id_no` and `q40c_id_no` from both, and lists the ones that changed in `changed_encrypted_fields`. `statusChanged()` writes `pds.verified` and `pds.incomplete_changed`
* `PdsController@savePage` calls `PdsLog` inside the save transaction, so a failed log also undoes the save
* Tests (Tinker output from the user, December 14, 14:57): snapshot without ids or timestamps; no log for an unchanged saved page; one log for a first save; a changed `gov_id_no` logged by field name only, without the value; `pds.verified` and `pds.incomplete_changed` written. Changes to `q40b_id_no` and `q40c_id_no` were not exercised (both empty in PDS 6). The developer accepted the remaining checks, including the end-to-end Postman save, as done (December 14, 14:58)

### 2.12 Page 1 update (December 14, confirmed 16:14, committed 16:15 as 04ec784)

* `PUT /api/pds/page/{page}` extended to pages 1 to 4 (no separate Page 1 endpoint)
* All Page 1 rules moved into `PdsRules::page1()`, shared by registration and editing; new constant `PdsRules::PAGE1_FIELDS`
* `PdsController`: new private `savePage1()` updates `pds_records`, keeps `users.name` in step, and replaces `family_members` and `educations`
* `PdsLog` covers Page 1; UMID, Pag-IBIG, PhilHealth, PhilSys and TIN values are left out and only the changed field names are logged
* `PdsCompleteness` checks Page 1; there is no `page1_saved_at`, because Page 1 counts as saved from registration
* Tests: the developer confirmed all tests done and valid, with the Postman collection `EMS-PDS-page1.postman_collection.json`
* No files or folders were added, so the project structure doc is unchanged

### 2.13 PDS PDF export (December 15)

Final state: **done** (December 15, 09:41). The developer applied the realigned layout and the removal of `date_accomplished`, and confirmed all verified and working. This closes the "not yet applied" and "awaiting check" notes below, and the "PDF export of the PDS" item under Next steps.

**First version (December 15)**

* Plan: `GET /api/pds/export` (token; own PDS only; not logged). Reuse the old system's `PDSFillerService` and four page traits unchanged in `app/Services/PDS/`, plus a new `PdsExportData.php` that maps the new tables to the old array keys; add `setasign/fpdf` and `setasign/fpdi`
* Blank rule (assistant's choice, to confirm): empty optional field prints N/A; empty required field or never-saved page is left blank
* Tested outside Laravel with stand-in templates and fonts: 4 pages produced, "ñ" preserved. The controller and route were not run
* Needed: the four blank templates in `storage/app/pdf/` and the Arial Narrow font definitions in `storage/app/fonts/` (both are git-ignored by default)
* To check against the real templates: `q35b_details` is not printed by the old filler; salary and salary grade are not printed; 34a and 34b share one details line; rows past the form's limits are dropped

**Layout realigned (December 15)**

* `GET /api/pds/export` ran on the developer's machine with the old coordinates (libraries `setasign/fpdf` 1.9 and `fpdi`; fonts made with FPDF `makefont` as `arialnarrow(b).json` and `.z`; templates `storage/app/pdf/pds_page_1.pdf` to `pds_page_4.pdf`). The old coordinates did not match the Revised 2026 templates
* New versions of the six files in `app/Services/PDS/` (`PDS.zip`): every field measured from the templates, text fitted inside each cell, sections VI and VII in the 2026 order, and salary, salary grade, 34a and 34b details, 35b details and "other" civil status now printed
* Row limits: 13 children, 7 eligibilities, 24 work entries, 17 trainings, 9 voluntary works, 7 per other-information list, 3 references
* Tested with blank pages recovered from the developer's export and a stand-in font; awaiting the developer's check in Laravel
* The notes above on the old filler's gaps are superseded
* Decided December 15: "Date Accomplished" is left blank on the exported PDF, to be filled in by hand (one line removed from `PDS_CSC_FILLER_P4.php`). Also decided December 15: remove `date_accomplished` from the system (rules, model, export mapping, and a new migration that drops the column). Code given, not yet applied; `ems.md` updated. After the migration is created, add its file name to `claude/project structure`
* Found December 15: on GitHub (commit 04ec784), `2026_12_14_081714_add_page_saved_columns_to_pds_records_table.php` contains a copy of `PdsRules` instead of the migration, so a fresh database would not get the `page*_saved_at` columns. Restore it

### 2.14 Positions backend (December 15; applied and all Postman tests passed, confirmed by the developer 13:44)

* `positions.zip`: migrations `2026_12_15_110000_create_position_tables` and `2026_12_15_110001_create_appointments_table`, seven models, `app/Support/PositionRules.php`, `PositionController`; Postman collection `EMS-positions.postman_collection.json`
* Endpoints (admin, super_admin): GET and POST `/api/admin/positions`; GET, PUT, DELETE `/api/admin/positions/{positionItem}`. Add to the API list once tested
* Assistant's choices: the appointments table is created now so "delete only if never appointed" can be enforced; an item listed as supervised on another form cannot be deleted; a title with no items left is removed; the stat card counts position items; at least one core competency and one duty
* Still to do: appoint, move and remove endpoints (done, see 2.15); Position Description Form PDF export

### 2.15 Appointments backend (December 15; applied and all Postman tests passed, confirmed by the developer 14:22)

* Small fix given 14:16: in `notify()`, use `User::find($pds->user_id)` so the response does not include the employee's `user` object. Confirm it was applied
* `appointments.zip`: `AppointmentController` only (the `appointments` table and model already exist); Postman collection `EMS-appointments.postman_collection.json`
* Endpoints: POST and GET `/api/admin/appointments`, DELETE `/api/admin/appointments/{id}` (admin, super_admin); GET `/api/appointment` (the employee's own current position with its form)
* Rules enforced: verified, non-archived employees only; one holder per item; a move needs `confirm_move: true` (otherwise 409 with `requires_confirmation`); locks and the database's unique columns guard against races; each change is logged (`appointment.created`, `.moved`, `.removed`, subject = the employee) and emailed (to the Laravel log for now; a mail failure does not undo the change)
* Archiving vacating the position: done December 15 (see 2.16)

### 2.16 Admin employee management, steps 8a to 8f (December 15)

**8a to 8e:** all 42 Postman tests passed, confirmed by the developer 14:58.

* 8a: `GET /api/admin/employees` (search, status, verified, archived, position_id, archive_reason; 20 per page; `total_employees` stat card counts non-archived records) and `GET /api/admin/employees/{pds}` (full record, account, current position and verification status). `PdsRecord::currentAppointment()` added. List rows carry no ID numbers. Written by the developer from a code shape
* 8b: `POST /api/admin/employees` creates the account and PDS Page 1 from a verified sign-up (the public `/api/signup` and `/api/verify-email` are reused; the employee types their own password). Terms are sent as `terms_accepted`. No login token is returned. Logged as `employee.created`
* 8c: `PUT /api/admin/employees/{pds}/page/{1-4}` saves a page for an employee; the log's actor is the admin; a partly encoded PDS stays unverified until all four pages pass
* 8d: `PATCH /api/admin/employees/{pds}` changes the account email or sets the status to retired or resigned
* 8e: `DELETE /api/admin/employees/{pds}` (archives with reason deleted), `POST /api/admin/employees/{pds}/restore`, `GET /api/admin/archive` (filters: search, status, archive_reason)
* Shared code (refactor, no behaviour change; user page save and self-registration retested): `app/Support/PdsPageSaver.php` (page rules and saving, used by `PdsController@savePage` and `EmployeeController@savePage`), `app/Support/PdsRegistrar.php` (`claim()` and `create()`, used by `RegistrationController` and `EmployeeController@store`), `app/Support/EmployeeArchive.php` (`archive()` and `restore()`), `PdsRules::registration()`. `PdsController@savePage1` was removed; the account name is now updated through `$pds->user`
* Archiving (retire, resign or delete) deactivates the account, deletes its tokens, ends the current appointment (logged as `appointment.removed`) and logs `employee.archived`. This closes the "archiving vacates the position" item. Restoring logs `employee.restored`
* Log actions added: `employee.created`, `employee.email_changed`, `employee.archived`, `employee.restored`
* Postman collection: `EMS-employees.postman_collection.json` (42 requests, all passed)
* New files: `EmployeeController.php`, `PdsPageSaver.php`, `PdsRegistrar.php`, `EmployeeArchive.php`. Add them to `claude/project structure`

**8f (December 15, 15:15; all 4 Postman tests passed, confirmed by the developer; collection `EMS-admin-pds-export.postman_collection.json`):**

* `GET /api/admin/employees/{pds}/export` (admin, super_admin) in `EmployeeController@export` returns the employee's PDS as an inline PDF, using the same `PdsExportData::make()` and `PDSFillerService` as `GET /api/pds/export`. It works on archived and unverified records, and is not logged (exports are not logged per `ems.md`). Route added in `routes/api.php`. No files or folders added, so the project structure doc is unchanged
* Tests: Postman GET with an admin token on an existing PDS id; expect 200 `application/pdf`, 404 for an unknown id, 403 with a user token, 401 without a token

**Not yet done:** Super Admin account management

---

## 3. API list

Local base URL: `http://127.0.0.1:8000`. Send `Accept: application/json`. "Token" means a Sanctum Bearer token, valid for 8 hours. Send it in the `Authorization: Bearer ...` header, not in the request body.

### Public and authentication

| Method | Endpoint | Access | Rate limit | Request fields | Success returns |
| ----- | ----- | ----- | ----- | ----- | ----- |
| GET | `/api/health` | Public | None | None | status |
| POST | `/api/signup` | Public | by-email | email, password, password_confirmation | Message; code is emailed |
| POST | `/api/verify-email` | Public | by-email | email, code | registration_token |
| POST | `/api/register` | Public, with registration token | by-ip | registration_token, terms_accepted, PDS Page 1 fields, father, mother, optional spouse, children, educations | 201: message, token, role; saves terms_accepted_at |
| POST | `/api/login` | Public | by-email | email, password | token, role |
| GET | `/api/me` | Token | None | None | id, email, role |
| POST | `/api/logout` | Token | None | None | Message |
| POST | `/api/forgot-password` | Public | by-email | email | Message |
| POST | `/api/reset-password` | Public | by-email | email, code, new_password, new_password_confirmation | Message |

### User (own PDS and position)

| Method | Endpoint | Access | Rate limit | Request fields | Success returns |
| ----- | ----- | ----- | ----- | ----- | ----- |
| GET | `/api/pds` | Token | None | None | The logged-in user's PDS record with family_members, educations, eligibilities, work_experiences, trainings, voluntary_works, other_information, character_references (lists) and declaration (one object, or null); includes page2_saved_at, page3_saved_at, page4_saved_at, verified_at and has_incomplete; dates as YYYY-MM-DD; 404 with message if the account has no PDS |
| GET | `/api/pds/status` | Token (a user with a PDS) | None | None | `{ verified, has_incomplete, missing }`; missing is `[]` when complete, otherwise an object keyed by page1 to page4 with the failing field keys (pageN_saved_at means the page was never saved); read only; 404 message if no PDS |
| PUT | `/api/pds/page/{page}` | Token (a user with a PDS); page is 1, 2, 3 or 4 | None | Page 1: all personal fields, father, mother, optional spouse, children, educations (optional fields left out become null). Page 2: eligibilities[], work_experiences[]. Page 3: voluntary_works[], trainings[], other_information[]. Page 4: declaration{} (12 answers, details, government ID, date_accomplished), character_references[] (at least 1). Lists may be empty on Pages 2 and 3; saving replaces the page's entries; on Page 4 a question's details are cleared when its answer is false | `{ message, verified, has_incomplete, missing }`; 422 with errors keyed by field (for example work_experiences.0.date_to); 404 for other page numbers or an account with no PDS |
| GET | `/api/pds/export` | Token (a user with a PDS) | None | None | The user's own PDS as a PDF; works before verification; not logged |
| GET | `/api/appointment` | Token (a user with a PDS) | None | None | `{ appointment }`: the current appointment with its item, position and Position Description Form, or null; 404 if no PDS |

### Admin and Super Admin

| Method | Endpoint | Access | Rate limit | Request fields | Success returns |
| ----- | ----- | ----- | ----- | ----- | ----- |
| GET | `/api/admin/ping` | Token; admin or super_admin | None | None | Message |
| GET | `/api/admin/appointments` | Token; admin or super_admin | None | Query: pds_record_id, position_item_id, current (0 or 1), page | Appointment history, newest first (paginated) |
| POST | `/api/admin/appointments` | Token; admin or super_admin | None | pds_record_id, position_item_id, confirm_move (optional) | 201: the appointment. 422 if the employee is unverified or archived, or already holds the item; 409 if the item has a holder, or the employee holds another position and confirm_move is missing (`requires_confirmation`, `current_item`) |
| DELETE | `/api/admin/appointments/{id}` | Token; admin or super_admin | None | None | Message; 409 if already ended |
| GET | `/api/admin/positions` | Token; admin or super_admin | None | Query: search, status (vacant, filled), page | `{ total_positions, items }` (paginated, 20 per page) |
| POST | `/api/admin/positions` | Token; admin or super_admin | None | title, item_number, form fields, supervised_position_item_ids[], competencies[] (at least 1 core), duties[] (total 100%) | 201: item with position and form |
| GET | `/api/admin/positions/{id}` | Token; admin or super_admin | None | None | Item with position, current holder and form |
| PUT, PATCH | `/api/admin/positions/{id}` | Token; admin or super_admin | None | Same as POST; replaces the whole form | Updated item |
| DELETE | `/api/admin/positions/{id}` | Token; admin or super_admin | None | None | Message; 409 if it has appointment history or is supervised on another form |
| GET | `/api/admin/employees` | Token; admin or super_admin | None | Query: search, status (active, retired, resigned), verified (0 or 1), archived (0 or 1), position_id, archive_reason, page | `{ total_employees, employees }` (paginated, 20 per page; rows have name, status, verified_at, has_incomplete, archived_at, user email, current appointment; no ID numbers); archived hidden unless archived=1 |
| GET | `/api/admin/employees/{id}` | Token; admin or super_admin | None | None | `{ pds, status }`: the full PDS with account email, current position and `{ verified, has_incomplete, missing }`; 404 if unknown |
| POST | `/api/admin/employees` | Token; admin or super_admin | None | registration_token (from `/api/signup` and `/api/verify-email`), terms_accepted, PDS Page 1 fields (same as `/api/register`) | 201: `{ pds, status }`; no login token; 422 for an invalid or reused token |
| PUT | `/api/admin/employees/{id}/page/{page}` | Token; admin or super_admin; page is 1 to 4 | None | Same fields as `PUT /api/pds/page/{page}` | `{ message, verified, has_incomplete, missing }`; 422 with errors; 409 if the record is archived; 404 for other page numbers |
| PATCH | `/api/admin/employees/{id}` | Token; admin or super_admin | None | email and/or status (retired or resigned); at least one | `{ pds, status }`; retired or resigned archives the record; 422 for a used email, a bad status or an empty body; 409 if archived |
| DELETE | `/api/admin/employees/{id}` | Token; admin or super_admin | None | None | Message; archives with reason deleted; 409 if already archived |
| POST | `/api/admin/employees/{id}/restore` | Token; admin or super_admin | None | None | `{ pds, status }`; status back to active, account reactivated, old appointment not restored; 409 if not archived |
| GET | `/api/admin/employees/{id}/export` | Token; admin or super_admin | None | None | The employee's PDS as an inline PDF (`application/pdf`); works for archived and unverified records; not logged; 404 if unknown |
| GET | `/api/admin/archive` | Token; admin or super_admin | None | Query: search, status, archive_reason (retired, resigned, deleted), page | `{ total_archived, employees }` (paginated, 20 per page) |

Over the limit, the API returns 429 with a `Retry-After` header.

**Minimum body for `POST /api/register`** (the required fields): registration_token, terms_accepted, surname, first_name, date_of_birth, place_of_birth, sex_at_birth, civil_status, height, weight, blood_type, citizenship, mobile_no, res_barangay, res_city, res_province, res_zip_code, perm_barangay, perm_city, perm_province, perm_zip_code, father.surname, father.first_name, mother.surname, mother.first_name. The registration token is single-use. Required text fields reject N/A, NA, N.A, N.A. and none in any letter case (the NotNa rule).

---

## 4. Frontend routes

Next.js proxy, `http://localhost:3000`. The browser talks only to these routes. They call Laravel on the server and keep the Sanctum token in the httpOnly cookie `ems_token`; the browser JavaScript never sees the token. Every error body uses the key `message`, the same as Laravel, so the form reads one key.

| Method | Route | Calls | Success returns |
| ----- | ----- | ----- | ----- |
| POST | `/api/auth/login` | Laravel `POST /api/login` | `{ role }`; sets ems_token cookie |

Planned (paused until the backend is complete): signup, verify-email, register, forgot-password, reset-password and logout routes, plus a `/api/auth/me` route and a `/api/auth/pds` route, following the same pattern. A page-save route for Pages 1 to 4 and a status route will follow the same pattern.

---

## 5. Decisions

### Data and storage

* PDS fields are nullable in the database so partial records can be saved; required fields are checked by validation
* UMID, Pag-IBIG, PhilHealth, PhilSys and TIN numbers are encrypted (depends on APP_KEY)
* Declarations encryption (December 10, my choice): `q40b_id_no`, `q40c_id_no` and `gov_id_no` use the encrypted cast and text columns (encrypted values are longer than VARCHAR(255) allows). The Yes/No answers and their details are not encrypted
* `archive_reason` is stored separately from `status`, so a restored record keeps its previous status
* `pds_records.deleted_at` (December 10): a plain nullable timestamp, not Laravel's SoftDeletes trait, because soft deletes would hide those rows from every query and the archive screens need them
* `terms_accepted_at` (December 10): set by the server in `RegistrationController` when the registration is saved; it is not a request field
* System-set columns (December 14): `has_incomplete`, `verified_at` and `page2_saved_at` to `page4_saved_at` are written only by the server with `forceFill`, and are not in `$fillable`
* Detail tables: `cascadeOnDelete()` on `pds_record_id`, the same as `family_members`. PDS rows are archived, not hard-deleted, so child rows are not removed by accident
* Blank optional fields (decided December 14): saved as null in the database; "N/A" is shown on screens and in the exported PDF (a DATE or DECIMAL column cannot hold the text "N/A"). This is how `ems.md`'s "blank non-required fields are marked N/A automatically" is met
* Date format in JSON (December 14): date columns use the `date:Y-m-d` cast, so the API returns 2019-03-17, not a UTC timestamp one day early
* Middle names are optional for everyone, including father, mother and spouse (decided December 9)

### Authentication and access

* Auth routes are limited by email, not only by IP, because City staff may share one office IP
* Token storage (decided December 9): the Next.js server acts as a proxy and keeps the Sanctum token in an httpOnly cookie. Chosen over Sanctum cookie mode (needs a shared domain and Laravel changes) and an in-memory Bearer token (logs the user out on refresh)
* PDS identity (December 9): `GET /api/pds` always reads the PDS of the token's user (`$request->user()`), never an ID from the URL or body, so a user cannot read another user's PDS. `PUT /api/pds/page/{page}` and `GET /api/pds/status` follow the same rule
* Admin account creation (decided December 15): reuses the public `/api/signup` and `/api/verify-email` so the employee types their own password and the code goes to their email; the admin then calls `POST /api/admin/employees` with the registration token
* Admin email change (decided December 15, my choice): an admin can change an employee's account email without a new verification code; the change is logged with the old and new email. Say so if a code should be required

### Validation and verification

* N/A rule as a rule class (December 11): the check lives in the validation layer (`NotNa`), not in migrations or models, because "required" depends on the request and the page, and "N/A" is valid data in optional columns. Rejected values: N/A, NA, N.A, N.A., none, any letter case, spaces around them ignored. Spaces inside (such as N / A) are not caught
* Shared rules (December 11, updated December 14): `page1()` first held only the Page 1 rules that use `NotNa`. The Page 1 update moved the remaining inline rules into it, so `page1()` to `page4()` hold the complete rules for their pages. `app/Support` is a folder chosen by the developer
* Page completion and verification (decided December 11): a page counts as complete only after the user saves it. Page 1 counts from registration. Saving Pages 2, 3 or 4 sets `page2_saved_at`, `page3_saved_at` or `page4_saved_at`. Saving a page with no entries (for example, no work history) counts. An account is verified only when all four pages are saved and every required field passes validation; skipping any page blocks verification, even if Pages 1 and 4 are complete. Verified accounts stay verified after later edits (`has_incomplete` flags missing required fields)
* How verification runs (December 14): `PdsCompleteness::sync()` runs inside the page-save transaction, so `verified_at` is set at the end of the save that completes the PDS. `GET /api/pds/status` only reads. A PDS that was already complete before 3d (such as test PDS 6) stays unverified until its next save or a sync call. Page 1 is part of the check since the Page 1 update
* Pages 2 to 4 rules (December 14, my choices): an empty list is valid; an entry that is sent must be complete; start and exam dates cannot be in the future (`before_or_equal:today`); saving a page replaces its entries (old rows deleted, new rows created in one transaction) instead of updating them one by one
* Missing-fields list shape (December 14): `missing` is `[]` when empty and an object keyed by page when not (PHP encodes an empty array as `[]`); the frontend should accept both. Keys are the validation keys, such as `work_experiences.0.position_title`

### Activity logs

* Activity logs (December 10): follow the ERD columns. `subject_user_id` is nullable (my choice; the ERD does not say) for events not about one person. Logs have no `updated_at`, are written only through `ActivityLog::record(...)`, and are read-only in code (model events block update and delete). The guard does not cover query builder updates or direct database access, so database permissions are added in production hardening. Never store the values of encrypted ID fields in `old_values` or `new_values`; log only that the field changed

### Archiving

* Employee archive (decided December 15): Retired and Resigned set `status` and archive the record; Delete keeps `status`, sets `deleted_at` and `archive_reason = deleted`. Restore sets `status` to active (a non-archived record is always active, so this is its previous status), clears `archived_at`, `archive_reason` and `deleted_at`, reactivates the account and does not restore the old appointment. Archived records are read only (409) until restored

### Frontend

* Authentication page: one card, defaults to login, switches to sign-up with a button and back; Forgot password and email verification (S3, S2) are planned as steps inside the same card
* UI kit: shadcn/ui with Radix UI and the Lyra preset, Inter font, navy primary color
* Error shape: proxy routes return errors as `{ message }`, matching Laravel. The `GET /api/pds` 404 follows the same shape

---

## 6. Open items and checks

### Urgent and open

* **URGENT:** `employee-ms` repository set to Private. It was still public on December 14, 14:54 (cloned without a login). Also remove or archive `ems-backend` after confirming the files and history. (Still listed as public on GitHub on December 15, 15:07)
* Found December 15: the migration `2026_12_14_081714_add_page_saved_columns_to_pds_records_table.php` on GitHub (commit 04ec784) contains a copy of `PdsRules`; restore it (see 2.13)
* Small fix given December 15, 14:16: use `User::find($pds->user_id)` in `notify()`; confirm it was applied (see 2.15)
* Add the new files to `claude/project structure`: `EmployeeController.php`, `PdsPageSaver.php`, `PdsRegistrar.php`, `EmployeeArchive.php`, and the migration that drops `date_accomplished` once created
* Super Admin password differs from the one shared in chat
* `ems_user` password changed (an earlier one was shared in chat)
* A Sanctum token and a registration token were pasted in chat on December 9, and a Super Admin token on December 14 (tokens last 8 hours; the registration token is single-use). Log out the pasted tokens (`POST /api/logout` with each token) if they are still valid, and do not paste tokens in chat
* APP_KEY backed up securely

### To confirm or decide

* Placeholder pages `app/dashboard/page.tsx` and `app/employees/page.tsx` are not in the December 9 frontend tree, so the login redirect will show a 404 until they are created (they will later be replaced by the real dashboards)
* `backend/database/database.sqlite` is a Laravel default file; the app uses MySQL, so it can probably be deleted (confirm nothing uses it, such as `phpunit.xml` or `.env`). `phpunit.xml` uses an in-memory SQLite database, not this file (checked December 14)
* Confirm `users.created_by` exists (the missing `pds_records` columns were added in step 2; `archive_reason` stays although the ERD does not list it)
* Add `page2_saved_at`, `page3_saved_at` and `page4_saved_at` to the `pds_records` row of the ERD in `ems.md`, and the page-saved rule and the "set in the page-save transaction" rule to its verification rules
* Check the declarations migration: the `_details` columns may be text, while `PdsRules::page4()` limits them to max:255. Raise the limit if the columns are text
* Not yet confirmed (3d): (a) `PUT /api/pds/page/4` with `q34a: false` and `q34a_details: "stale text"` returns 200 and `GET /api/pds` then shows `q34a_details` as null; (b) in Tinker, a verified PDS with its references removed in memory and `PdsCompleteness::sync($pds)` gives `has_incomplete => true` with `verified_at` unchanged, and a second `sync(PdsRecord::find(6))` clears the flag
* The missing list for a PDS with no declaration is long (every `declaration.qXX` key); the frontend can group by page and show "Page 4: not started" instead
* Run the Postman collection again after changes to Pages 2 to 4: its request 03 onward now also returns verified, has_incomplete and missing (the checks only test the status code and the data, so they still apply)
* PDS Fields list in `ems.md` shows middle names as optional
* Decide whether to hide internal fields from the PDS JSON (user_id, status, archived_at, archive_reason, and pds_record_id on every detail table) with `#[Hidden([...])]`, the same style as User
* Optional: `decimal:2` casts for `monthly_salary` on WorkExperience and `hours` on Training and VoluntaryWork (MySQL already returns them as strings such as "24.00")
* Confirm the exact enum spellings in RegistrationController (Male, Single, Filipino worked in the December 9 test)
* Run `npx tree-node-cli` in `backend` again to confirm the files added by hand (PdsController.php, ActivityLog.php, the seven step 2 models, NotNa.php, PdsRules.php, PdsCompleteness.php, PdsLog.php and the migrations)

### Test data (remove before go-live)

* PDS id 6 (user id 9) is a test registration with test Pages 2 to 4 data, now verified, and more test registrations were made on December 11 and 14, plus one employee created by the employees Postman collection on December 15 (surname Encoded)

### Done and confirmed

* Confirm `pds_records.verified_at` exists. **Done** December 14: it exists
* Open (N/A storage). **Decided** December 14: null in the database, "N/A" shown on screens and in the PDF
* Remove `has_incomplete` from the PdsRecord Fillable list. **Done** December 14 (3d)
* Rate limiting changes committed and pushed
* Frontend work committed and pushed; `.env.local` is not committed
* PdsController, the `/api/pds` route, the ActivityLog model and the activity logs migration committed and pushed. **Done:** in the repository (checked December 14)
* Step 2 committed and pushed: 7 models, 8 migrations, and the edits to PdsRecord, RegistrationController and PdsController. **Done:** in the repository (checked December 14)
* Step 3a and 3b committed and pushed: `NotNa.php`, `PdsRules.php` and the RegistrationController change. **Done:** in the repository (checked December 14)
* Step 3c committed and pushed: the page-saved migration, PdsRules pages 2 to 4, `PdsController@savePage`, the route, the PdsRecord change and the date casts in the detail models. **Done:** in the repository (checked December 14)
* Step 3d committed and pushed: `PdsCompleteness.php`, the PdsRules constant, the PdsRecord and PdsController changes and the `/api/pds/status` route. **Done:** in the repository (checked December 14)
* Step 3e committed and pushed. **Done:** `PdsLog.php` and the PdsController change (commit 2ceb77a)
* Page 1 update committed and pushed. **Done:** commit 04ec784 (December 14, 16:15)

### Style only

* Optional tidy in the activity logs migration: indent `up()` and `down()` inside the class, remove the duplicate `// Structure:` comment lines, and align the three index lines
* `ActivityLog.php`: `casts()` spacing and trailing comma, brace on its own line, no space in `record(` and `create(`
* `NotNa.php`, the page-saved migration, `PdsRecord.php`, `PdsController.php`, `routes/api.php` and the PdsRules file: single quotes in `$fail(...)` and `'deleted_at'`, method brace on its own line, trailing comma in the list, spacing inside `timestamp(...)` and `dropColumn(...)`, unused imports (HasMany and HasOne in PdsRecord, PdsCompleteness and Request in routes/api.php), and the leftover instruction comments and the unused verified_at comment block in the migration

---

## 7. Security follow-ups

From the December 9 review.

* Decide before the frontend: cookie login or Bearer token. **Done:** httpOnly cookie through the Next.js proxy (see Decisions)
* Login does not revoke older tokens; decide whether to allow one device only
* Production settings: `APP_DEBUG=false` (it is on now: error responses show file paths and stack traces), HTTPS only (then the cookie secure flag turns on automatically), CORS limited to the frontend, real SMTP instead of the log
* Restrict the `ems_user` database permissions so `activity_logs` cannot be updated or deleted. Confirmed on December 10: `ems_user` can currently delete rows with SQL, and the model guard is skipped by query builder updates
* Optional: dummy password check when the email is unknown (timing), `Password::uncompromised()`, log failed admin logins
* Signup reveals whether an email is registered (accepted for now)
* InterServer: PHP version, MySQL or MariaDB, and Node.js support for Next.js (the proxy design needs Node.js on the server)

---

## 8. Next steps

Backend first, agreed December 10.

1. **Activity logs foundation.** Done December 10 (see 2.5). Endpoints come in step 8
2. **Remaining PDS tables.** Done December 10 to 11 (see 2.6): the seven tables and models, the missing `pds_records` columns, and `GET /api/pds` loading them
3. **PDS update and verification** (split December 11): save pages 1 to 4 separately, reject "N/A" in required fields, missing-fields list, set `verified_at` when all four pages pass validation (kept after later edits), `has_incomplete` flag. Log each change with `ActivityLog::record(...)`. The detail tables (eligibilities, work experiences, trainings, voluntary works, other information, character references) are replaced or updated per page; declarations is one row per PDS
   * 3a: NotNa rule. Done December 11
   * 3b: shared Page 1 rules (`PdsRules::page1()`, used by registration). Done December 11
   * 3c: saved-page columns, rules for Pages 2 to 4, `PUT /api/pds/page/{2-4}`. Done December 14 (see 2.8, 2.9)
   * 3d: verification (PdsCompleteness, `sync()` in the page-save transaction, `GET /api/pds/status`). Done December 14 (see 2.10; two checks not yet reported, see Open items)
   * 3e: activity logging for page saves and status changes. Done December 14 (see 2.11)
   * Page 1 update. Done December 14 (see 2.12)
4. **PDF export of the PDS** (moved ahead of Positions on December 14): FPDF with FPDI. Done December 15 (see 2.13). The blank templates are in `storage/app/pdf/` on the developer's machine; they are not in the `pds-pdf-system` repository, whose code expects them there
5. **Positions:** positions, position_items, position_description_forms, supervised_positions, competencies, duties; item and form created in one transaction; duty percentages total 100; delete only if never appointed. Done December 15 (see 2.14)
6. **Appointments.** Done December 15 (see 2.15): appoint, move and remove for verified employees, history kept, logged and emailed (to the Laravel log)
7. **Admin employee management:** create a User account and encode the PDS (with email verification), edit, status, search and filter, stat counts, archive, delete and restore. Done December 15 (8a to 8e, see 2.16). 8f admin export of an employee's PDS. **Done** December 15 (see 2.16)
8. **Super Admin:** create, deactivate and reactivate Admin accounts; list all accounts
9. **Activity log endpoints:** the user's own logs and the admin audit view
10. **PDF export of the Position Description Form:** FPDF with FPDI
11. **Hardening and tests:** feature tests, token revocation decision, production settings, real SMTP, appointment and removal emails
12. **Frontend** (after the backend): sign-up proxy routes and the 6-digit code step, forgot and reset password, logout, `/api/auth/me`, `/api/auth/pds`, registration pages (S4), then the dashboards

---

## 9. Working agreements

* Generate the code blocks in chat. Make sure proper commenting for readability and understanding
* When the project structure changes (a file or folder is created, renamed, moved or deleted), update `claude/project structure` together with this log in the same step: the "Date updated" line, the folder tree, and what changed with the date and time
* Test APIs with Postman (a Postman collection file can be generated for an endpoint group)
* Keep the API list up to date when endpoints are added or changed
* Tinker tests: do not put `//` comments after a statement, because Tinker then prints nothing. Use `dump(...)`, run the setup lines first in the same session, and clean up test rows at the end
* Do not paste tokens or passwords in chat
* Local machine first (December 15): code is generated as files to apply on the developer's machine; the developer commits and pushes to GitHub himself