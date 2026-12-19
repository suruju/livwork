# LivWork Project Status

Living status file for agents and developers. Read this first to understand what is already built, verified, and still pending.

- **Last updated:** 2026-12-19
- **Current status:** Phases 1-7 done, plus paid candidates locked onto the shortlist (remove button hidden, toggle endpoint blocked), host property row actions as color-coded icon buttons, an upgraded housing registration (accommodation category, optional weekly/daily pricing and itemized move-in estimate, occupancy/availability fields, grouped amenities, structured shared-living policies, owner-declared safety features, reservation & protection settings, photo preview/drag-drop/set-cover), submit-for-review with an admin housing queue (approve/reject/request-information/suspend/reactivate + submission history; existing published listings grandfathered), dedicated accommodation reservation requests with capacity-aware overlap prevention and a host confirm/decline lifecycle, Stage 3 protected reservations (pay-at-request protection deposit held on the platform, 72h host-confirm window with expiry refunds, student arrival confirmation, admin release of USD 150 to the owner with the remainder refunded), a prominent RESERVED badge on reserved homes, owner-requested cancellations (owner reason → admin review → seeker confirmation → full refund and badge removal; rejections notify the owner only with the admin note), bell+email cancellation notifications to owner and seeker, the Reserve card on the student inquiry page, production payment hardening (demo bypass closed, live/sandbox modes, PayPal/Fonepay webhooks, fail-closed refunds, real employer-unlock gateway checkout), review-integrity fixes (status guards, transactional transitions, edit audit), color-coded admin sidebar icon tiles, and CI, plus a queued email to the jobseeker when the admin clicks Notify on the appointment page (the synchronous bell notification still goes first), plus an admin notification when a candidate is shortlisted after the vacancy's meeting is already scheduled (database-only, instant header-bell entry), an admin Refunds section (Pending denied refunds / Refunded) mirroring Billing, employer scheduling emails carrying the candidate's email and WhatsApp number, host listing area/dimensions and Google Maps link fields, applicant free previews with shortlist/schedule parity, an orange shortlisted shortcut on the vacancies listing, full meeting-lifecycle notifications, account settings password change for all password accounts, custom staff roles with segment-based admin access, accommodation reserve deposit settings, adaptive housing photo gallery with lightbox, housing inquiry notifications and dashboard card link, housing inquiry chat (student-host message threads with sync bell deep links), plus registration, job-seeker profile fixes, employer candidate access, title/salary matching, admin user management, city autocomplete, the light emerald visual redesign, admin billing with collected-funds reporting and payment voiding, configurable free candidate previews with paid applicant records, tinted homepage and billing cards, employer candidate shortlisting with hidden job-seeker/applicant contact details, vacancy-level meeting requests handled by admins with per-candidate notifications, a jobseeker Pending appointments page with sandbox deposit payments (PayPal/Fonepay, demo approval when keys are absent), admin-configured deposit/refundable amounts, billing segments with admin-triggered refunds, an employer Scheduled tab with interview-status dropdowns, combined collected-vs-refunded line charts, the LivWork rebrand with login/security hardening, Google social login with admin Services settings and post-signup category onboarding, and mandatory email verification with disposable-email blocking for password registrations, appointment reminders at 2 days / 1 day / 2 hours before to admins, job seekers, and employers, employer-dashboard meeting badges, employer rescheduling of appointments with admin/job-seeker notifications, and a listing UI/UX redesign across employer and admin pages (icon cards; purple Meeting scheduled / amber Schedule requested badges; red Cancel meeting and orange View candidates actions), a SEEK-style guest-only public footer with Job Seeker / Employers / Shared Residence / About Us / Contact columns backed by new public About and Contact pages (working throttled contact form) and role-preselected registration links, an admin CMS backend for public pages (Pages CRUD with a TinyMCE rich-text editor, auto/manual slug, draft/published status, meta description, and HTMLPurifier-sanitized content served at `/pages/{slug}`), and jobseeker appointment rejection from Pending appointments (Reject icon action with optional reason, employer/admin notifications, Rejected state guarding schedule/payment), and a global header notification bell (unread count badge; dropdown of the latest 10 unread notifications with mark-as-read deep links per role, plus mark-all-read), and header profile photos for job seekers and shared residences (uploaded photo beside the header name in place of the initial letter, initial-letter fallback; shared residences gained profile-photo upload mirroring job seekers), explicit bcrypt pinning in `config/hashing.php`, a safe-scope HTML/Blade cleanup (single `<h1>` on auth pages, `aria-current` nav state, hint/error `aria-describedby` wiring, merged student/host photo partials, decorative gallery alts), and overload protection (friendly branded 429/503 wait pages with `Retry-After` countdown and a single auto-retry, admission-control middleware shedding excess concurrent requests with 503, a per-email login limiter, queued mail-bearing notifications and hardened match-refresh jobs, composite indexes for the notification bell and reminder scan, SQL-aggregated admin dashboard charts, and a static `public/503.html` Apache fallback), and employer↔jobseeker **interview chat** for scheduled candidates (Chat action on the employer Scheduled tab, the student's Pending appointments page, and a **Scheduled interviews** dashboard card/stat linking to a scheduled vacancy list; per-appointment message thread with instant database-bell notifications and deep links, blocked unless the appointment deposit is scheduled), and admin-user **support chat** (user Chat navigation to a per-user thread with the admin team; admins get a sidebar Chat inbox with unread badges and Job Seeker / Employer / Shared Residence category filter pills, view/manage segment gating, and a Message user action from account details; instant database-bell notifications with deep links both ways); next phase to be confirmed (automatic refund triggers, Facebook login, and 2FA pending; full rent escrow/automated owner payouts deferred).
- **Latest verification:** 527 tests passed, 2865 assertions; production build and Blade view cache passed.
- **Detailed history:** See [PROGRESS.md](PROGRESS.md).

## Phase Status

| Phase | Work | Status |
| --- | --- | --- |
| 1 | Foundation, authentication, roles, middleware, shared UI | Done |
| 2 | Student profiles, resumes, uploads, profile completeness, PDF export | Done |
| 3 | Employer companies, vacancies, publishing, public job board | Done |
| 4 | Student applications, employer review, shortlisting, resumes | Done |
| 5 | Student job matching, recommendations, queued refreshes | Done |
| 6 | Host profiles, property listings, photos, public housing board | Done |
| 7 | Housing inquiries, student withdrawal, host review and responses | Done |
| Post | Admin account oversight, soft suspension, shared-residence verification | Done |
| Post | Admin billing, vacancy payment ledger, and collected-funds chart | Done |
| Post | Admin payment voiding and restore on the billing ledger | Done |
| Post | Admin-configurable free candidate previews and paid applicant records | Done |
| Post | Tinted homepage and billing cards | Done |
| Post | Employer candidate shortlisting and hidden contact details | Done |
| Post | Vacancy meeting requests, admin appointment notifications, jobseeker Pending appointments, refunds, and Scheduled tab | Done |
| Post | LivWork rebrand and login/security hardening | Done |
| Post | Google social login with admin Services settings and role onboarding | Done |
| Post | Mandatory email verification and disposable-email blocking | Done |
| Post | Appointment reminders (2 days / 1 day / 2 hours) and employer-dashboard meeting badges | Done |
| Post | Employer appointment rescheduling with admin/job-seeker notifications | Done |
| Post | Listing UI/UX redesign — employer + admin icon cards | Done |
| Post | Public footer navigation, About and Contact pages with working contact form | Done |
| Post | Admin CMS pages backend with TinyMCE editor and sanitized public pages | Done |
| Post | Job Seeker Payments UI/UX redesign — status-tinted payment cards | Done |
| Post | Jobseeker appointment rejection from Pending appointments | Done |
| Post | Header notification bell with unread count and latest-10 dropdown | Done |
| Post | Header profile photos for job seekers and shared residences | Done |
| Post | Bcrypt password hashing pinned in `config/hashing.php` (was framework default) | Done |
| Post | HTML/Blade cleanup (safe scope) — headings, ARIA, hints, shared photo component | Done |
| Post | Overload protection — admission control, friendly 429/503 wait pages, per-email login limiter, queued mail notifications | Done |
| Post | Admin Refunds section — Pending (employer-denied) and Refunded deposit lists with refund actions | Done |
| Post | Employer scheduling notification with candidate email + WhatsApp number | Done |
| Post | Host listing area/dimensions + Google Maps link, multiple photos verified | Done |
| Post | Applicant free previews (admin-configured) with shortlist/schedule parity | Done |
| Post | Vacancies listing orange Shortlisted shortcut; duplicate right-hand buttons removed | Done |
| Post | Meeting-lifecycle notifications to related parties on every update | Done |
| Post | Account settings page with password change for all password accounts | Done |
| Post | Custom staff roles with segment-based (view/manage) admin access | Done |
| Post | Accommodation reserve deposit/refund settings in Admin → Settings | Done |
| Post | Adaptive housing photo gallery with lightbox (1/2/3/4/5+ layouts) | Done |
| Post | Housing inquiry notifications (host bell/email + lifecycle) and dashboard card link | Done |
| Post | Admin notification when shortlisting after a meeting is already scheduled (database-only bell entry) | Done |
| Post | Queued email to the jobseeker when the admin notifies from the appointment page (bell first, mail second) | Done |
| Post | Pay-and-schedule now notifies employer + admins instantly in the bell, with queued email (split from the single queued notification) | Done |
| Post | Paid candidates locked onto the shortlist — remove button hidden on the card, toggle endpoint 403 | Done |
| Post | Host properties row actions as color-coded icon buttons (View/Edit/Publish/Close/Delete) | Done |
| Post | Housing registration upgrade (category/pricing/occupancy/availability/rules/safety/reservation settings/photos) + admin review workflow with history | Done |
| Post | Accommodation reservation requests with capacity-aware overlap prevention (host confirm revalidated in a locked transaction) | Done |
| Post | Housing inquiry chat (student-host message threads, sync bell notifications) | Done |
| Post | Production payment hardening — demo bypass closed, live/sandbox mode, PayPal/Fonepay webhooks, fail-closed refunds, real employer-unlock gateway checkout | Done (live credentials/host provisioning still ops) |
| Post | Admin review integrity — server-side status guards, transactional transitions, host-edit audit, admin eligibility/completeness cards | Done |
| Post | Stage 3 protected reservations — pay-at-request held deposit, host-confirm expiry, arrival confirmation, admin USD 150 owner release + remainder refund, dispute freeze | Done (owner payout is a manual external transfer) |
| Post | RESERVED badge (board + detail) when confirmed reservations reach capacity; slimmed public detail sidebar | Done |
| Post | Owner-requested cancellation workflow (owner reason → admin review → seeker confirmation → full refund, badge removed; rejections notify owner only with admin note) + bell/email cancellation notifications to both parties | Done |
| Post | Reserve card also on the student housing-inquiry page (shared partial with the public detail page) | Done |
| Post | Color-coded admin sidebar icon tiles | Done |
| Post | Scheduled-candidate interview chat (employer ↔ jobseeker, scheduled appointments only) | Done |
| Post | Admin-user support chat with category-filtered admin inbox and user Chat navigation | Done |

## What Is Done

### Foundation and accounts

- Laravel 13, Fortify authentication, Blade, Tailwind CSS v4, Alpine.js.
- Self-registration options: Job Seeker, Employer, and Shared Residence.
- Roles: Admin, Employer, Job Seeker (internally `student`), and Shared Residence (internally `host`).
- Shared Residence registration creates a verified host account and routes to the host dashboard.
- Host access still uses the `is_host` and `host_verified_at` capability checks.
- Role middleware, verified-host middleware, route-specific dashboards.
- Shared Blade components, light emerald theme, English UI strings through `__()`.
- Brand renamed from LandReady to **LivWork** (config `livwork`, env `LIVWORK_*`); database names were intentionally left unchanged.
- Login brute-force protection: Fortify throttles logins to 5 attempts/minute per email+IP, 5/minute per email alone (regardless of source IP, closing rotating-IP credential stuffing), plus 20/minute per IP, and forgot/reset-password and registration endpoints are throttled to 5/minute per endpoint+email/IP (429 on excess, rendered as a friendly wait page — see Overload protection below). Passwords require 12+ characters with mixed case, letters, numbers, and symbols.
- Security headers on every web response (`nosniff`, `SAMEORIGIN`, referrer and permissions policies, HSTS over HTTPS). Production still needs HTTPS/`APP_DEBUG=false`, preferably Redis for session/cache/queue stores (local defaults are database-backed; see Overload protection below), and optionally 2FA/passkeys (deferred).
- Passwords are hashed with **bcrypt**, now pinned explicitly in `config/hashing.php` (`'driver' => 'bcrypt'`, rounds via `BCRYPT_ROUNDS` default 12, `rehash_on_login` on) instead of relying on the framework default with no app config file; `HASH_DRIVER=bcrypt` documented in `.env.example`. All writes go through `Hash::make()` (registration, reset, password update, social placeholder, seeder) plus the `password => hashed` cast on `User`. Guard tests (`PasswordHashingTest`, 4) assert the pinned driver and `$2y$` hashes at the configured cost (tests run at 4 rounds via `phpunit.xml` for speed) via registration, password update, and direct assignment. Existing `$2y$` hashes in the database needed no migration.
- Account settings page at `/account/settings` (linked from the account dropdown and mobile nav for every category) lets password accounts change their password (current password required; standard strength rules); Google sign-in accounts see an explanation instead and are rejected server-side by `UpdateUserPassword`.
- **Support chat with the admin team:** every signed-in job seeker, employer, and shared residence has a **Chat** link in the primary header nav (plus Chat with admin in the account dropdown and mobile workspace menu) opening `/messages` (`messages.index`), a single per-user thread with the admin team. `admin_conversations` stores one row per user (`last_message_at`, `admin_last_read_at`, `user_last_read_at`) and `admin_messages` stores `sender_id` + `body`; sending stores the message and sends synchronous database notifications (`AdminMessageReceivedNotification`, bell-only) to all admins with the `chat` segment (user send) or to the user (admin reply). `NotificationPresenter` deep-links admins to `/admin/chats/{conversation}` and users to `/messages`. Admins cannot use `/messages`; they are redirected to `/admin/chats` (or `/admin` without chat access).
- Email verification is mandatory for password accounts: registration sends a verification link, and until it is clicked the user can sign in but every protected page redirects to `/email/verify` (resend available, throttled 6/minute). Disposable/temporary mail domains (and their subdomains) are rejected at registration and on email change. Google accounts skip this because Google already verified the address with the provider. Accounts created before this change were marked verified by a one-time migration so nobody is locked out.
- A notification bell sits in the app header for every signed-in role (job seeker, employer, admin, shared residence; desktop beside the account menu, mobile beside the menu button): a rose count badge (99+ cap) opens an Alpine dropdown with the latest 10 unread notifications (message + relative time, newest first, "+N more" footer). Data comes from a view composer on `components.layouts.app` via `NotificationPresenter` (message + per-role deep link: job seeker → Pending appointments; admin → the meeting-request appointment page; employer → candidates, Scheduled tab for reminders/reschedules, scheduled and meeting-status notifications; host → the housing inquiry page for inquiry notifications). Clicking an item POSTs to `notifications.read`, marks it read, and redirects to its target; "Mark all as read" posts to `notifications.readAll`. Guests see no bell.
- The header account avatar shows the user’s uploaded profile photo next to their name (desktop account button + dropdown identity, and the mobile-nav identity row) in place of the initial letter; users without a photo keep the initial-letter tile. `User::profilePhotoUrl()` resolves job seekers (`StudentProfile.avatar_url`) and shared residences (`HostProfile.avatar_url`), null for other roles. Shared residences gained profile-photo upload mirroring job seekers (`host_profiles.avatar_path`, `POST/DELETE /host/profile/photo`, JPG/PNG/WebP max 5MB, card on the host profile page also used in the student-preview card); employers/admins keep the initial fallback.
- Overload protection for concurrent users: `AdmissionControl` middleware (prepended to the web group, `config/admission.php`, default max 100 in-flight requests) sheds excess load with a friendly branded 503 wait page + jittered `Retry-After` and a single auto-retry instead of letting the server collapse; rate-limited requests get the branded 429 wait page (both standalone views with no DB/layout queries, plus a static `public/503.html` Apache `ErrorDocument` fallback and far-future caching for hashed `/build/*` assets in `public/.htaccess`). Mail-bearing notifications are queued, match-refresh jobs are unique/rate-limited/backed-off, and generated-resume routes are throttled. Full detail in "Latest Update: HTML Cleanup and Overload Protection" below; production host provisioning (Redis stores, worker pool sizing, `queue:work` + `schedule:run`) is documented there and listed under Deferred.
- Blade/HTML cleanup (safe scope, no visual or copy changes): single `<h1>` per auth page, `aria-current="page"` on active nav/sidebar links, hint/error `aria-describedby` wiring in the shared form components, `role="status"` alerts (except danger), invalid menu/tab roles removed, student/host photo cards merged into `<x-profile-photo-card>`, billing chart reusing `<x-line-chart>`, decorative gallery alts + lazy-loading fixes, and dead `<x-modal>`/`@stack('scripts')` removal.

### Public pages and footer

- Guests on public pages (`/`, `/jobs`, `/jobs/{vacancy}`, `/housing`, `/housing/{property}`, `/about`, `/contact`) see an expanded SEEK-style footer (`x-site-footer` component) with a brand column plus Job Seeker, Employers, Shared Residence, About Us, and Contact link columns and a legal bottom bar; logged-in users (including Admin) keep the previous minimal footer in `x-layouts.app`, and the auth layout footer is unchanged.
- Footer account links preselect the registration role (`/register?role=student|employer|host`); invalid role values fall back to Job Seeker. The homepage "How it works" section is reachable at `/#how-it-works`.
- `/about` reuses the homepage mission/how-it-works content and audience cards with role-specific join CTAs.
- `/contact` has a working public form (`ContactController`, `StoreContactMessageRequest`, throttled 5/minute per IP via the `contact` limiter): validated name/email/subject/message is mailed (`ContactMessageMail`, reply-to set to the sender) to `LivWork_CONTACT_EMAIL` falling back to `MAIL_FROM_ADDRESS`. Local mail uses the `log` mailer; production needs SMTP (already deferred below).

### Student workflows

- Student profile builder, work experience, education, skills.
- Separate expected monthly salary and housing budget fields.
- Profile photo upload (JPG, PNG, or WebP up to 5MB), private resume upload, generated resume PDF.
- Generated resume PDF shows expected salary, not housing budget.
- Profile completeness scoring.
- Public job board and job detail pages.
- In-app job applications, duplicate protection, and withdrawal.
- Rule-based job matching and recommendations.
- Student dashboard with applications, matches, and housing inquiry summaries.
- Housing inquiries from public property pages and inquiry management at `/student/housing-inquiries`.
- Pending appointments page at `/student/appointments` listing employer meeting requests (new ones badge as Pending), each with View vacancy and a Schedule button that leads to date/time selection, deposit terms with an agreement checkbox, and PayPal/Fonepay sandbox payment. Appointment reminders (2 days / 1 day / 2 hours before) and employer reschedule notices appear in an "Appointment reminders" section at the top of this page. Each unpaid request also offers a **Reject** action (x-circle icon beside the calendar Schedule button): an inline panel confirms with an optional reason (max 500 chars), stores `rejected_at`/`rejection_reason` on the notification, marks it read, cancels any pending checkout, and notifies the employer + admins (`AppointmentRejectedNotification`, database + mail). Rejected rows are rose-tinted with a Rejected badge (date + reason); schedule/pay/demo completion are then blocked with a redirect, and already-paid appointments cannot be rejected.
- Scheduled bookings show a **Chat** action on the Pending appointments row (`/student/appointments/payments/{payment}/chat`) for a per-appointment message thread with the employer; replies bell-notify the employer. Access is limited to the owning jobseeker and scheduled appointment statuses (`Paid` / `RefundedPartial` / `Forfeited`), otherwise 404/403.
- Google sign-in/sign-up (when configured in admin Services) creates the account as a job seeker and forces a category choice on `/onboarding/role` before any dashboard is reachable.

### Employer workflows

- Employer company profile.
- Vacancy create, edit, publish, close, reopen, and delete.
- Public vacancy search and filters.
- Applicant review with student profile details.
- Applicant counts are visible per vacancy. A separate admin-configured number of applicants are shown as free previews (profile + cover letter + shortlisting); status changes and resume downloads still require the paid unlock, which reveals every applicant record.
- Application status updates and resume downloads.
- Qualified candidate counts per vacancy, an admin-configurable number of free preview candidates, a blurred locked list, and per-vacancy unlock for the full candidate list and applicant records (real PayPal/Fonepay checkout when configured; instant mock only in demo mode).
- Configurable candidate unlock pricing and free preview allotment in admin settings.
- Candidate shortlisting from the profile page (orange add, red remove), violet-highlighted shortlisted rows, a "Shortlisted" tab (`?tab=shortlisted`) to review only shortlisted candidates, and a "Scheduled" tab (`?tab=scheduled`) listing candidates who paid the appointment deposit with their scheduled date/time, no Match/Access columns, and a Pending/Hired/Denied status dropdown per candidate that saves on change with a "Record updated." toast (Hired keeps the deposit, shown as "Deposit kept"; Denied leaves it refundable for the admin). Employers can also reschedule an appointment to a later date/time from the Scheduled tab; the job seeker and admins are notified by email + in-app with the old → new times. Once a shortlisted candidate has paid the interview deposit, the employer can no longer remove them from the shortlist: the remove button on the Shortlist card is replaced by an explanatory note and the toggle endpoint returns 403.
- **Scheduled-candidate chat:** every scheduled candidate card on the Scheduled tab (`?tab=scheduled`) has a **Chat** action opening `/employer/appointments/{payment}/chat`, a per-appointment message thread (shared `x-appointment-chat` component) with the jobseeker; sending a message stores an `appointment_messages` row and immediately bell-notifies the jobseeker (`AppointmentMessageReceivedNotification`, database-only) deep-linking back to `/student/appointments/payments/{payment}/chat`. Chat is restricted server-side to appointments in the scheduled status set (`Paid` / `RefundedPartial` / `Forfeited`) on an owned, open vacancy (403 otherwise; foreign employer 404). The jobseeker sees the matching **Chat** action on their Pending appointments row for scheduled bookings and can reply (bell-notifies the employer, deep-linked to the employer chat page).
- Employer contact details stay hidden (except the scheduling notification below): candidate profiles, applicant pages, and employer-downloaded resumes never show jobseeker email or phone.
- When a jobseeker pays the deposit and sets the interview schedule, the employer (and admins) receive an in-app + email scheduling notification carrying the candidate's email and WhatsApp (mobile) number from their profile, so the employer can agree the interview contact medium.
- One violet "Schedule a meeting" card above Candidate access sends a single vacancy-level meeting request for all shortlisted candidates to the admin.
- Vacancies listing (`/employer/vacancies`) shows a distinct orange **Shortlisted** badge-button before the Candidates badge whenever any qualified candidate or applicant is shortlisted (links to the candidates Shortlisted tab); the duplicate right-hand Candidates/Applicants ghost buttons were removed (their left-side count badges remain).
- Employer dashboard with vacancy, applicant, and qualified-candidate summaries, including applicant badges per recent vacancy. Recent vacancies are icon vacancy cards (briefcase tile, map-pin location, status + amber Schedule requested / violet Meeting scheduled badges, qualified/applicant chips and calendar deadline in a divider row) matching the vacancies-page design.
- Vacancies page (`/employer/vacancies`) uses icon stat cards (Active/Drafts/Closed) and vacancy cards (briefcase tile, map-pin location, salary and deadline meta, qualified/applicant chips, Schedule requested / Meeting scheduled badges, icon actions for Candidates/Applicants/Edit/Publish/Close) matching the candidates listing design.

### Host and housing workflows

- Host profile editing, including profile-photo upload/removal (`/host/profile` photo card; header avatar shows the photo).
- Property create, edit, publish, close, and delete. The listings table actions are icon-only tinted buttons (sky View, violet Edit, emerald Submit for review / amber Close, rose Delete), each with a matching focus ring and `title`/`aria-label`.
- Enriched registration form (`host/properties`, shared create/edit partial): accommodation category (Alpine-conditional sharing fields), precise private address fields (public only when the owner opts in; coordinates stored, never rendered by default), optional weekly/daily rent + utility/internet/cleaning/other fees with an itemized move-in estimate (recurring/refundable/one-time kept separate; whole-unit integers, no floats), occupancy (available rooms, residents, sharing count, bathroom/kitchen/entrance arrangement, furnishing, bed type, storage), availability window + advance-booking settings, grouped amenity checkboxes (Bedroom/Kitchen/Bathroom/Laundry/Connectivity/Building/Location), structured shared-living policies (guests/smoking/pets/alcohol/cleaning/quiet hours) plus free-text rules, owner-declared safety/accessibility features, and Reservation & Protection settings (accepts reservations, advance period, cancellation policy, key collection, manager/emergency availability, recorded commitment agreement - no owner-selectable protected badge). Conditional validation: advance booking requires its period; accepting reservations requires cancellation policy + max advance reservation period + agreement (enforced at submit via completeness). Check-in/out/latest-arrival time-of-day fields are optional and currently hidden from the host form (kept for later use).
- Submission flow: draft → **Submit for review** (completeness-gated by `ListingCompleteness`: core fields + category + ≥1 photo + conditional reservation fields) → admin **Approve** (publishes), **Reject** (reason required), or **Request additional information** (`changes_requested`); hosts correct and resubmit. Published listings can be suspended/reactivated by admins. Existing published listings were grandfathered as published. Owners get a completeness checklist + missing-items list on the edit page and a draft **Preview** (`/host/properties/{property}/preview`, ownership-only). Every transition is recorded in `property_submission_histories`.
- **Accommodation reservations** (`accommodation_reservations`): on listings that accept reservations, students submit exact check-in/check-out dates (+ guests/message) from the public page **and from their housing-inquiry page** (shared `housing.partials.reserve-card`); the host confirms or declines (optional response note) from `/host/reservations`, and students track/cancel from `/student/accommodation-reservations` (pending anytime; confirmed only before check-in). Request-time validation enforces available-from/until, minimum/maximum stay (calendar months), guest cap, and the advance-booking horizon; duplicate overlapping pending/confirmed requests by the same student are rejected. **Overlap prevention:** only `confirmed` reservations consume inventory, capacity = `available_rooms` (default 1, adjacent checkout→check-in does not overlap); confirming revalidates inside a transaction holding the property row lock, so two overlapping confirmations cannot both pass. Each transition sends a synchronous database bell notification to the other party; **cancellations additionally send queued email companions to both parties**, and rejections in the owner-request workflow notify the owner only (bell + email, with the admin note). `Property::isProtectionEligible()` computes the platform badge (published + verified host + accepts reservations + agreement recorded) — shown publicly, never owner-assigned. Homes whose confirmed future reservations reach capacity show a prominent rose **RESERVED** badge on the board card and detail page (`Property::isReserved()`). **Protected reservations (Stage 3):** on eligible listings the student pays the protection deposit at request (PayPal/Fonepay + webhooks, platform-held in `accommodation_reservation_payments`; demo instant-held when no gateway is configured), the host must confirm within 72h or the request expires with a refund, the student confirms arrival (or reports a mismatch, freezing funds), and an admin releases USD 150 (configurable) to the owner with the remainder refunded. Owners can also request cancellation of a confirmed reservation with a reason; an admin reviews it, the seeker confirms in-system, and only then is the reservation cancelled (full refund) and the Reserved badge removed.
- **Housing inquiry chat** (`housing_inquiry_messages`): inquiry show pages (student + host) include an Alpine chat modal/thread with `POST .../messages` endpoints (`student.housing-inquiries.messages.store`, `host.inquiries.messages.store`) for back-and-forth text (2000 chars). New messages store a `HousingInquiryMessage` and send a sync database `HousingInquiryMessageReceivedNotification` to the other party (host/verified-host recipient for student send, student recipient for host send), deep-linked by `NotificationPresenter` to the inquiry show with `?chat=1` (modal auto-opens). Initial inquiry message is seeded on create and backfilled for legacy inquiries on show. No websocket/polling; header bell updates on next page load.
- Property photo upload and removal.
- Optional free-text **Area / dimensions** (e.g. “15 × 16 ft · 240 sq ft”) and pasted **Google Maps link** fields on the create/edit form; the public listing shows the area in Room details (and as a board-card badge) and a “View on Google Maps” button when a link is saved.
- Public housing board with search and filters.
- Public property detail pages with costs, amenities, rules, and host details, topped by an adaptive photo mosaic (1 full-width, 2 halves, 3 cover+stack, 4 with wide last thumb, 5+ with “+N more photos” overlay) and an Alpine lightbox with prev/next navigation.
- Housing inquiry submission, duplicate protection, and student withdrawal.
- Host inquiry review, status updates, and written responses.
- Inquiry lifecycle notifications: hosts are notified (bell + email) when a jobseeker sends an inquiry or withdraws one; jobseekers are notified when the host changes status or responds (actual changes only). The host dashboard Open inquiries card links to the received-inquiries page.
- Host dashboard with listing and inquiry summaries.

### Admin workflows

- User management directory at `/admin/users` with search, role, account-status, and shared-residence verification filters; summary tiles are icon stat cards (filter shortcuts) and accounts are icon cards (initials avatar, envelope email, role/status/shared-residence icon badges, calendar joined date, eye-icon View account; suspended accounts tinted rose).
- Role-specific account summaries for job seekers, employers, shared residents, and administrators.
- Account suspension with a required internal reason; suspended users are logged out and blocked from signing in.
- Account restore clears the suspension flag and reason.
- Admins can verify or unverify shared residences; unverifying keeps the host role and capability so it can be restored later.
- Administrator accounts are protected from suspension, restore, and shared-residence controls.
- **Chats** (`/admin/chats`, sidebar "Chats", new `chat` admin segment — existing staff roles default to no access, super admins keep full access; list/thread need view, replies and Message user need manage): user conversations are listed newest-message first with user name, category badge, email, latest-message preview, relative time, and a warning unread badge for user messages newer than `admin_last_read_at`; filter pills (All categories / Job Seeker / Employer / Shared Residence) show per-category conversation counts and preserve the filter while opening a thread. The thread page marks `admin_last_read_at`, shows the user's account summary + View user account link, and lets manage-level staff reply (view-only staff see a read-only notice). A **Start new chat** button opens `/admin/chats/create` (`admin.chats.create`, manage-gated), a name/email searchable list of non-admin users with **Start chat** (or **Open chat** when a conversation already exists); the admin accounts list also has a **Chat** button per non-admin card and the account details page has **Message user**.
- Meeting requests console at `/admin/meeting-requests` with status filters, icon-only schedule/decline/reopen/cancel actions, and a pending count on the dashboard and sidebar. Requests are listed as status-tinted cards (amber pending, emerald scheduled, muted declined) with a calendar tile, company/location meta, candidate count badge with initials chips, requested date and employer email in a divider row. Icon actions are color-coded: **View candidates** orange, **Cancel meeting** red (Decline also red).
- Appointment page per request (`/admin/meeting-requests/{meetingRequest}`) listing shortlisted candidates with a Notify button each; notified candidates become a disabled "Notified" (duplicates blocked), with All/Still pending/Notified filters and per-candidate badges. The page is reachable at any request status; declined requests cannot notify until reopened. Clicking Notify sends the jobseeker's synchronous in-app bell notification first, then a queued mail-only email (once per candidate) — see Latest Update below. Booked (paid) candidates show a Booked badge with a Refund action. Candidates who rejected their appointment request show a Rejected badge (danger) with a disabled Rejected action instead of Notified.
- **Services → Google Login** settings page (`/admin/services/google-login`): enable toggle, client ID, encrypted client secret, and redirect URI (or `GOOGLE_*` env fallbacks). When configured, login/registration pages show Continue with Google; new Google users are created as job seekers, must pick their category on the onboarding screen (host picks become verified hosts), and password accounts with the same email are never auto-linked.
- **Pages CMS** at `/admin/pages` (sidebar "Pages"): admins create/edit/delete public pages with title, slug (auto-generated from the title when blank; unique with reserved slugs blocked), rich-text content in a TinyMCE editor (lazy-loaded only on the admin form; the textarea remains the fallback), optional meta description, and Draft/Published status. Content is sanitized with HTMLPurifier on save and again on public output; published pages are served at `/pages/{slug}` (`pages.show`), drafts and unknown slugs return 404. Static `/about` and the `/contact` form are unchanged.
- Admin settings can update the jobseeker appointment deposit and refundable amount (defaults USD 100 / USD 65); new payments snapshot the configured amounts. The same pattern configures the **Accommodation reserve deposit** (total + refundable, defaults USD 100 / USD 65) reserved for the future accommodation booking flow.
- Billing has **Vacancy Payment** and **Job Seeker Payment** submenu entries under Billing in the admin sidebar (`/admin/billing?segment=...`). The jobseeker segment lists appointment deposits with candidate, vacancy, employer, scheduled/paid dates, gateway reference, payment status, and the employer's interview outcome (Pending/Hired/Denied badge), plus a Refund action (refundable portion, PayPal capture refund in sandbox) that only appears while the payment is paid and not hired — hired and already-refunded rows show no Refund button. Both segments have monthly line charts, and the admin dashboard overview shows one combined chart: total collected (vacancy + jobseeker payments) vs jobseeker refunds over the last 12 months. The jobseeker segment's payments list is status-tinted cards (violet Paid/refundable, emerald Hired/Deposit kept, sky Partially refunded, amber Payment pending, muted Cancelled) with a candidate initials avatar, payment + interview badges, briefcase vacancy / building employer / map-pin location / envelope email meta, a prominent Deposit amount with its refundable portion, a divider meta row (Appointment, Paid, Gateway, Reference), and a footer row with the refunded date (when applicable) and the Refund action; its filter button carries a funnel icon. No routes, forms, or labels changed.
- **Refunds** section in the admin sidebar (`/admin/refunds?segment=pending|refunded`): Pending lists employer-denied jobseekers whose refundable deposit is still held (with the Refund action); Refunded lists processed partial refunds.
- **Meeting-lifecycle notifications**: every meeting/appointment update notifies the related parties (employer meeting request → admins; admin schedule/decline/reopen → employer; jobseeker scheduling → employer + admins; interview-status changes → jobseeker + admins; deposit refunds → jobseeker), segment-filtered for restricted staff (see Role Management).
- **Shortlisting after a scheduled meeting**: when an employer adds a candidate/applicant to the shortlist and the vacancy already has a Scheduled meeting request, admins with the Meeting requests segment get a database-only `CandidateShortlistedNotification` in the header bell (no mail, not queued, so it appears immediately), deep-linking to the appointment page so the admin can Notify the new candidate. Shortlisting before any meeting request (or while one is Pending/Declined) and removals stay silent — see Latest Update below.
- **Housing review** (`/admin/properties`, sidebar "Housing listings", new `housing` admin segment — existing staff roles default to no access; super admins keep full access): status-filtered queue with counts (Pending review default), per-listing completeness, media review, host details, and submission history. Manage-level actions: approve/publish, reject with reason, request additional information, suspend, reactivate (view-only staff get 403 on mutations). Only `published` listings are public (existing `listed()` scope unchanged); pending/rejected/changes-requested/suspended listings 404 publicly.
- **Role Management** (`/admin/role-management/roles` + `/staff`, sidebar group): admins create/edit/delete custom staff roles with per-segment none/view/manage grants (Overview, Users, Chat, Billing, Refunds, Meeting requests, Pages, Google Login, Settings, Role Management), create staff users with an initial password, reassign roles, and suspend/restore staff. Staff keep `role=admin` plus `staff_role_id`; admins without one are full-access super admins. Enforcement is server-side via `EnsureAdminSegmentAccess` middleware; the sidebar/dashboard render only permitted segments.

## Latest Update: Admin–User Support Chat (2026-12-19)

- **Database/models:** `admin_conversations` (one row per user: unique `user_id`, nullable `last_message_at`, `admin_last_read_at`, `user_last_read_at`, index on `last_message_at`) and `admin_messages` (`admin_conversation_id` cascade, `sender_id` cascade, `body`, short index `admin_msgs_conversation_created_idx`); `AdminConversation` (`user()`, ordered `messages()`, `latestMessage()`) and `AdminMessage` (`conversation()`, `sender()`) models + factories. Migrations applied locally.
- **User chat:** `GET /messages` (`messages.index`, `ChatController::show`) and `POST /messages` (`messages.store`, `ChatController::store`); `StoreUserChatMessageRequest` allows non-admin roles and validates body 2–5000 chars. `GET /messages` shows/updates the user's `user_last_read_at` (conversation is created lazily on first send), and sending creates/reuses the conversation, stores the message, updates `last_message_at`/`user_last_read_at`, and notifies `User::adminsWithSegment('chat')` with `AdminMessageReceivedNotification`.
- **Admin inbox:** new `AdminSegment::Chat` (`chat`, label "Chat", default `/admin/chats`) automatically appears in role-management segment controls; routes under `admin.segment:chat,view` (`GET /admin/chats`, `GET /admin/chats/{conversation}`) and `admin.segment:chat,manage` (`GET /admin/chats/create`, `POST /admin/chats/{conversation}/messages`, `POST /admin/chats/users/{user}`). `Admin\ChatController::index` filters by valid user category (`student`/`employer`/`host`; invalid/`admin` falls back to all), excludes non-self-registration roles, shows per-category counts, and computes unread user messages against `admin_last_read_at`. Thread viewing updates `admin_last_read_at`; replies notify the user; `create()` renders `/admin/chats/create` with a searchable name/email list of non-admin accounts (paginated) showing Start chat for new conversations or Open chat for existing ones; `start()` opens/reuses a conversation. Start entry points: **Start new chat** on `/admin/chats`, **Chat** on each non-admin card in `/admin/users`, and **Message user** on `/admin/users/{user}`.
- **Notifications/deep links:** `AdminMessageReceivedNotification` (database-only) carries `admin_conversation_id` + `admin_message_id` with role-tailored copy ("sent a message to the admin team" for admins, "from the admin team replied to your message" for users). `NotificationPresenter` deep-links admins to the conversation (or `/admin` if chat access was removed) and users to `/messages`.
- **UI/navigation:** reusable `x-admin-chat-thread` component (bubbles + composer; `canReply` shows a view-only notice); admin sidebar **Chats** item and user dropdown/mobile links; non-admin header nav **Chat** + dropdown/mobile **Chat with admin** links; admin chat index has category filter pills with counts, unread badges, latest-message previews, and pagination; thread page shows user summary, back link preserving category, and View user account.
- **Tests:** new `AdminChatTest` (6 passed, 124 assertions) covers user send + segment-filtered admin notifications + bell/chat visibility, category filtering/counts/invalid fallback, admin thread read state + reply + user notification/deep link + unread reset, guest/non-admin/segment view vs manage gating + validation + admin redirects, Message user start/idempotency/reply/user notification, and Start new chat discovery/search/start/open states + admin-account exclusion + user-list Chat action + view-only create denial. Full suite 527 passed, 2865 assertions; Pint, `npm run build`, and Blade view cache passed.

## Latest Update: Iconized Admin Account Details (2026-12-19)

- Admin user detail page (`/admin/users/{user}`) field labels now use a reusable `x-detail-item` component: each title (Email, Joined, Company, Industry, Company size, Location, Website, Headline, Study level, Arrival date, Expected salary, Phone, Languages, Activity, Bio, etc.) sits beside a small color-coded icon chip inside a subtle bordered tile, replacing the dense uppercase label list. Activity counts and bio use matching visual treatment; `AdminUserManagementTest` 11 passed, 76 assertions; production build and Blade view cache passed.

## Latest Update: Scheduled-Candidate Interview Chat (2026-12-19)

- New `appointment_messages` table/model (`AppointmentMessage`) keyed by `appointment_payment_id` (`sender_id`, `body`, timestamps, short index `appt_msgs_payment_created_idx`; migration `2026_12_18_075203_create_appointment_messages_table` applied locally). `AppointmentPayment` gains `messages()`, `scheduledStatuses()` (`Paid` / `RefundedPartial` / `Forfeited`), `scopeScheduled()` and `isScheduled()`.
- **Employer:** Scheduled tab cards get a **Chat** button (`/employer/appointments/{payment}/chat`, `employer.appointments.chat`; `POST /employer/appointments/{payment}/messages`, `employer.appointments.messages.store`). `CandidateController::chat()/storeMessage()` gate on vacancy ownership (404), open vacancy (403), and scheduled payment status (403); messages notify the jobseeker via the database-only `AppointmentMessageReceivedNotification` (bell immediate, no queue).
- **Jobseeker:** scheduled rows on `/student/appointments` get a **Chat** button (`/student/appointments/payments/{payment}/chat`, `student.appointments.chat`; POST `.../messages`, `student.appointments.messages.store`). `AppointmentController::chat()/storeMessage()` gate on `payment.user_id === auth id` (404) and scheduled status (403); messages notify the employer company owner.
- `NotificationPresenter` deep-links the new notification for students (student chat page) and employers (employer chat page). Shared `x-appointment-chat` component renders the thread + form on both dedicated chat pages (`employer/appointments/chat`, `student/appointments/chat`); body validated 2–5000 chars. Validation requests: `Employer\StoreAppointmentMessageRequest` / `Student\StoreAppointmentMessageRequest`.
- **Student dashboard shortcut:** new emerald **Scheduled interviews** stat card (`$scheduledAppointmentCount`, counted from the student's `AppointmentPayment::scheduled()` rows) links to `/student/appointments/scheduled` (`student.appointments.scheduled`). The page paginates the signed-in student's scheduled vacancy posts (title, company, location, scheduled date, deposit paid date, Scheduled badge, View vacancy, Chat → the existing per-appointment chat); pending/cancelled rows and other students' appointments are excluded.
- Tests: new `AppointmentChatTest` (6 passed, 68 assertions) covers employer chat availability/notification + bell redirect, jobseeker reply + employer notification/redirect + appointments-page Chat link, dashboard Scheduled interviews card + scheduled list + chat link + pending exclusion + empty/other-student isolation, pending-payment 403 blocking for both sides (no scheduled-tab link, no rows), cross-employer/cross-student 404 + guest login redirect + empty-body validation, and continued access for hired/refunded scheduled states. Full suite 521 passed, 2741 assertions; Pint, production build, and Blade view cache passed.

## Latest Update: Color-Coded Admin Sidebar Icons (2026-12-15)

- Every admin console sidebar icon now sits in its own tinted tile (`bg-{tone}-100 / text-{tone}-700 / ring-{tone}-200`, the stat-card tile convention): Overview brand, Users sky, Billing emerald, Refunds rose, Meeting requests orange, Housing listings teal, Reservation payments cyan, Cancellation requests amber, Pages indigo, Google Login red, Settings slate, Role Management violet. Markup/styling only — segment visibility, active states, and labels unchanged. Verified via production build (new classes present in built CSS), Blade view cache, and the admin suites.

## Latest Update: Reserve Card on Student Inquiry Page (2026-12-15)

- The "Reserve this home" card now also appears on the student's housing-inquiry page (`/student/housing-inquiries/{inquiry}`), in the sidebar **above Home summary**, whenever the home is listed and accepts reservations. The card markup was extracted from `housing/show` into the shared `housing.partials.reserve-card` partial (identical behavior on both pages: existing-reservation summary, protected deposit form for eligible homes, free date-hold form otherwise); the inquiry controller passes the student's pending/confirmed reservation (with payment) plus the same pricing/gateway flags as the public detail page.

## Latest Update: Cancellation/Rejection Bell + Email Notifications (2026-12-15)

- Reservation cancellation notifications are now **bell + queued email to both parties**: seeker-confirmed and admin-override cancellations, student self-cancellations, and expiry-command cancellations send the synchronous database notification plus the mail-only queued companion (`AccommodationReservationCancellationMailNotification`, kind `cancelled`) to the property owner **and** the seeker (with the refund amount/reference when a deposit was refunded). Host decline remains bell-only to the seeker.
- **Rejections notify the owner only**: whether an admin rejects the owner's cancellation request or the seeker rejects the confirmation request, the owner receives bell + email (`rejected` kind) stating the rejected status and the **admin note** (new optional note field on the admin reject form; bell message includes the note too); the seeker receives nothing for an admin rejection. Tests cover cancelled-to-both, admin-rejection owner-only with note content, and seeker-rejection owner-only. Full suite 502 passed, 2602 assertions; Pint and Blade view cache passed.

## Latest Update: Owner-Requested Cancellation Workflow (2026-12-15)

- When a seeker tells the owner they can no longer come after a reservation is confirmed, the owner no longer cancels directly: on the host reservation page they submit a **cancellation request with a reason** (`pending_admin_review`; housing-segment admins are bell-notified, deep-linked to the new admin queue). The **Reserved badge stays** until the flow completes.
- **Admin queue** (`/admin/reservation-cancellations`, sidebar "Cancellation requests", housing view/manage): the admin reviews the reason and either rejects the request (reservation stays confirmed) or sends it to the seeker for confirmation (`pending_seeker_confirmation`, bell notification + banner on the seeker's reservation page showing the owner's reason). The seeker can **confirm** (reservation cancelled via `CancelAccommodationReservation` with a forced full protection refund — the seeker loses nothing for a cancellation they did not initiate — and the Reserved badge drops because confirmed count falls below capacity) or **reject** (request closed, reservation and badge remain). If the seeker already agreed out-of-band, the admin can complete the cancellation directly from the queue with an external-confirmation checkbox. Every step is audit-stamped on the reservation (`cancellation_*` columns, requester/reviewer FKs, seeker-confirmed timestamp).
- Direct student self-cancellation is unchanged (pending anytime; confirmed per cancellation policy). Tests: `PaymentProtectionTest` gains the full owner→admin→seeker flow asserting the badge persists while pending and disappears after confirmation with a full refund, the seeker-rejection path, and the pending-reservation 403. Full suite 499 passed, 2578 assertions; Pint and Blade view cache passed. Migration applied locally.

## Latest Update: Stage 3 — Protected Reservations with Held Deposit (2026-12-15)

- Eligible listings (`isProtectionEligible()`) now run a **paid protection flow** (toggle `LivWork_PROTECTED_RESERVATIONS`, default on): the student pays the admin-configured protection amount at request time (amount snapshot from `AccommodationReservePricing`; **host release default USD 150**, capped at the amount paid, remainder refunded to the student) via the hardened PayPal/Fonepay gateways — browser return and webhooks (`payments.webhooks.*`) complete idempotently into `held` (`CompleteAccommodationReservationPayment`, row-locked; host notified only once held). Demo mode (no gateway configured + demo allowed) records the held deposit instantly with a `DEMO-` reference. Real-gateway requests require the terms agreement server-side. Non-eligible listings that accept reservations keep the free date-hold flow with no payment row.
- **Lifecycle:** host confirms within the window (`LivWork_HOST_CONFIRM_WINDOW_HOURS`, default 72h) → payment `confirmed`; decline → full refund attempt (fail-closed, admin queue otherwise); hourly `accommodation-reservations:expire-pending` command cancels stale pendings and refunds. Student cancels: pending full refund; confirmed follows the listing `cancellation_policy` (flexible 100% / moderate 50% / strict 0% forfeited). After check-in the student confirms arrival ("home matches") or reports a mismatch (`disputed`, funds frozen) from their reservation page.
- **Admin release:** new **Reservation payments** queue (`/admin/accommodation-payments`, housing segment view/manage; sidebar link) — release pays the owner amount (external-payment confirmation required for real money; remainder auto-refunded via gateway where possible) and records `released_by`; full student refund available from the same queue (Fonepay requires external confirmation, fail-closed otherwise). Lifecycle bell notifications via `AccommodationReservationPaymentUpdatedNotification` (arrived/disputed/released/refunded, deep-linked by presenter payload). New `accommodation_reservation_payments` table (short explicit FK/index names for MySQL identifier limits), enum, model, factory; migration applied locally. Settings card gains the owner-release amount field.
- **UI:** the "Reserve this home" card is restored on the detail page — protected terms + gateway choice + agreement for eligible homes, the previous free form otherwise (existing-reservation summary unchanged); student reservation page shows the deposit card with resume-payment, arrive, and report-problem actions; host reservation page shows deposit status. Enquire/Location/About-host cards remain removed.
- **Still manual/ops:** the USD 150 owner payout itself is an external transfer confirmed by the admin (no automated payout rail); rent escrow, PayPal Payouts, and mail companions for reservation-payment notifications remain future work. Tests: `PaymentProtectionTest` (6) covers the full PayPal lifecycle (pay → hold → confirm → arrive → release with remainder refund + confirmation gate), demo decline refund, expiry refund, strict-policy forfeit, spoofed Fonepay return rejection, and the free non-eligible flow. Full suite 496 passed, 2543 assertions; Pint, production build, and Blade view cache passed.

## Latest Update: Reserved Badge + Slimmer Public Property Page (2026-12-15)

- A listing whose confirmed current/future reservations reach capacity (`Property::isReserved()`: confirmed count vs `available_rooms`, default 1; board/detail queries add it via `withCount`) now shows a prominent solid-rose uppercase **RESERVED** badge on the housing board card photo and on the detail page (gallery overlay + header badge row). Pending-only reservations do not trigger it.
- The public detail sidebar no longer shows the **Reserve this home**, **Enquire about this room**, **Location** (incl. Google Maps button), and **About your host** cards — only Monthly cost and Room details remain. The underlying reservation/inquiry endpoints are unchanged and still tested directly; guests simply no longer have entry points on the detail page.

## Latest Update: Production Payment Hardening + Integrity Fixes (2026-12-15)

- **Demo bypass closed:** demo approval now requires the payment's `gateway_mode === 'demo'` *and* `LivWork_ALLOW_DEMO_PAYMENTS` (default true; **must be false in production**). A sandbox/live pending payment can no longer be self-approved into Paid via the demo routes (`AppointmentController::ensureDemoPayment`). Gateway payments are stamped with `LivWork_PAYMENT_MODE` (`sandbox`|`live`, via `PaymentSettings`) instead of a hardcoded `'sandbox'`.
- **Fonepay fails closed:** `verifyReturn()`/`verifyPrn()` always confirm server-to-server via `FONEPAY_INQUIRY_URL` (status + PRN + amount/currency when returned); browser query params alone never mark a payment paid. PayPal/Fonepay HTTP calls gained connect/total timeouts; PayPal refunds send a deterministic `PayPal-Request-Id`.
- **Webhooks:** `POST /payments/webhooks/paypal` (signature verified via PayPal `verify-webhook-signature`, requires `PAYPAL_WEBHOOK_ID`) and `POST /payments/webhooks/fonepay` (inquiry-confirmed), CSRF-exempt + throttled 60/min. Completion is shared with the browser-return paths through the idempotent, row-locked `CompleteAppointmentPayment` action and `UnlockVacancyCandidates::completePaid()` — return + webhook races cannot double-notify or change `paid_at`.
- **Fail-closed refunds:** `RefundAppointmentPayment` no longer falls through to fake `DEMO-REFUND-` references for real payments. PayPal refunds run through the gateway (configured + capture required); real Fonepay refunds require an admin's explicit *external confirmation* (checkbox on Billing/Refunds forms, recorded as `FONEPAY-MANUAL-…`); otherwise nothing is updated. The refunding admin is stored (`appointment_payments.refunded_by`, migration applied). Billing void of a real unlock likewise refunds the PayPal capture first and fails closed otherwise.
- **Employer unlock is a real checkout:** with a gateway configured, `POST …/candidates/unlock` creates a **pending** `VacancyUnlock` (amount/currency snapshotted, new `gateway`/`gateway_mode`/`gateway_reference`/`capture_reference`/`refund_reference`/`prn` columns) and redirects to PayPal (generalized `createOrderFor`/`captureFor`) or Fonepay (`checkoutUrlFor`); the return route captures/verifies server-side before marking Paid (`unlock.return`/`unlock.cancel` routes). The instant mock remains only in demo mode (no gateway configured + demo allowed) with its existing demo flash message.
- **Integrity fixes:** `ReviewProperty` transitions are status-guarded server-side (approve/reject/request-changes only from `pending_review`, suspend only from `published`, reactivate only from `suspended` — direct PATCHes on drafts now fail with validation errors) and wrapped in transactions together with their history rows; `SubmitPropertyForReview` and host create+photos are transactional; host content edits write an `edited` submission-history row (actor recorded); the admin property detail gained Reservation & protection (eligibility via `isProtectionEligible()`, commitment date, cancellation policy), completeness, and availability cards. CI added (`.github/workflows/ci.yml`: MySQL service, Pint check, full suite, frontend build); `.env.example` documents `LivWork_PAYMENT_MODE`, `LivWork_ALLOW_DEMO_PAYMENTS=false` for production, `PAYPAL_WEBHOOK_ID`, and mandatory `FONEPAY_INQUIRY_URL`.
- **Still ops/host work before real launch:** live PayPal/Fonepay credentials + production URLs, real SMTP (+SPF/DKIM/DMARC), `queue:work` + `schedule:run` on the host, Redis-or-database decision, backups + restore drill, error monitoring. Stage 3 accommodation charging remains deferred (reserve settings still unconsumed).
- Tests: `PaymentSecurityTest` (6) covers demo-bypass closure (sandbox mode + demo-disabled), spoofed Fonepay return rejection, PayPal webhook completion + idempotency, PayPal unlock pending→capture, and fail-closed Fonepay refunds with audited confirmation; `AdminPropertyReviewTest` gains draft-approve guard + admin detail cards tests; `HostPropertyTest` asserts the `edited` audit row; the Fonepay sandbox test now fakes the inquiry endpoint. Full suite 488 passed, 2482 assertions; Pint, production build, and Blade view cache passed. Migrations applied locally (`add_gateway_fields_to_vacancy_unlocks_table`, `add_refunded_by_to_appointment_payments_table`).

## Latest Update: Housing Inquiry Chat + Reservation UX Fixes

- **Housing inquiry chat:** students and verified hosts can exchange messages on an inquiry. New `housing_inquiry_messages` table/model (`HousingInquiryMessage`) stores thread messages; the initial inquiry message is seeded on create and backfilled for legacy inquiries on show. Student/host show pages render an Alpine chat modal (`x-inquiry-chat-modal`, auto-opens on `?chat=1` or message validation error) with `POST /student/housing-inquiries/{inquiry}/messages` and `POST /host/inquiries/{inquiry}/messages`. Each message sends a synchronous database `HousingInquiryMessageReceivedNotification` to the other party and `NotificationPresenter` deep-links it to the inquiry show with `?chat=1`. No websocket/polling; the header bell updates on next page load.
- **Reservation form simplification:** host reservation check-in/check-out/latest-arrival time-of-day inputs are hidden from the property form and no longer required for save/submit (`SavePropertyRequest` + `ListingCompleteness`); existing stored values are kept and still render publicly only when present. `max_advance_reservation_months` / cancellation policy remain required when reservations are accepted.
- **Bug fix:** host reservation detail page used a nonexistent `StudentProfile::current_city` attribute; switched to `city`.
- Tests/verification: `HousingInquiryChatTest` (4 passed) plus existing housing inquiry/header suites (46 passed, 172 assertions) for chat; focused housing suites after form/reservation fixes (50 passed, 297 assertions) and `AccommodationReservationTest` (11 passed, 65 assertions) after the show-page fix; Pint clean on touched files.

## Latest Update: Stage 2 — Accommodation Reservations with Overlap Prevention

- New dedicated reservation flow (inquiries unchanged and still non-binding): students request exact dates on accepting listings (`POST /student/accommodation-reservations/{property}`); hosts confirm/decline from `/host/reservations` (dashboard pending-reservations stat + header link); students view/cancel from `/student/accommodation-reservations`. New `accommodation_reservations` table (property/student/user FKs, check-in/out dates, guests, message, host response, status, confirmed/cancelled stamps) + `AccommodationReservationStatus` enum + factory.
- `AccommodationAvailability` service owns capacity (available_rooms, default 1), `[check_in, check_out)` overlap counting (adjacent stays don't overlap), and the advance-booking horizon (max advance reservation months → advance-booking months → 12-month default). Request validation (`StoreAccommodationReservationRequest`) enforces available-from/until, min/max stay in calendar months, guest cap, horizon, current capacity, and same-student duplicate overlap. **Confirm revalidates under a property-row lock** (`ConfirmAccommodationReservation` transaction) so concurrent confirmations cannot double-book past capacity; validation failures redirect with `check_in` errors and leave the request pending. Editing a listing never touches existing reservations.
- Notifications are database-only and synchronous (bell-first pattern; request → host, confirm/decline → student, cancel → host), deep-linked by `NotificationPresenter` to the reservation pages. `Property::isProtectionEligible()` (published + verified host + accepts reservations + agreement timestamp) drives the public "Eligible for protected reservations" badge — computed by the platform, never stored or owner-assigned. **No payment in Stage 2:** the dormant accommodation-reserve pricing settings remain unconsumed; charging/refunds are Stage 3.
- Tests: new `AccommodationReservationTest` (11 passed, 65 assertions) covering request + host notification, date/guest/horizon validation, non-accepting (403) / draft (404) / guest (login) guards, capacity-1 confirm blocking + adjacent-stay allowance, capacity-2 double confirmation, full-at-request and duplicate rejection, decline flow, student cancellation rules (past confirmed stays locked), cross-owner 404s, eligibility badge on/off, and host pages/dashboard count. Full suite 476 passed, 2421 assertions; Pint, production build, and Blade view cache passed.

## Latest Update: Housing Registration Upgrade + Admin Review Workflow

- Additive migration (no deletions; existing rows backfilled with an accommodation category derived from property/room type): category, private address/postal/lat-long + `address_public` (default off), optional weekly/daily rent and utility/internet/cleaning/other fees (whole-unit ints), occupancy/availability/shared-living/safety/reservation-settings columns, review stamps (`submitted_at`, `reviewed_by/at`, `review_reason`), and a new `property_submission_histories` audit table. `PropertyStatus` gains `pending_review`, `changes_requested`, `rejected`, `suspended` (existing `draft/published/closed` values unchanged, so published listings stay listed).
- Host form gains the new sections above (see Host workflows), grouped amenities (validation cap 12 → 40 with the expanded config vocabulary), an Alpine itemized move-in estimate, photo previews + drag-and-drop, set-cover/reorder on the edit page, a cumulative photo cap (`livwork.property_photos.max_total`, default 12), a completeness checklist, owner preview, and submit/resubmit-for-review. The old self-publish endpoint is replaced by submit-for-review; admin approval publishes.
- Admin: new `housing` segment + `/admin/properties` queue/detail with approve/reject/request-information/suspend/reactivate and full submission history; public listing page shows category, optional pricing + itemized estimate, occupancy/arrangement rows, structured policies, owner-declared safety, and reservation/arrival details (precise address only when the owner opted in; coordinates never rendered). The booking/availability engine (overlap prevention, reservation lifecycle, protected-badge eligibility) is explicitly deferred — inquiries remain the only housing transaction flow, and no protected badge can be self-assigned.
- Tests: `HostPropertyTest` (23 passed, 147 assertions) covers submit-blocked-by-completeness, submit→approve→close, conditional reservation validation, set-cover + owner preview, and public rendering/privacy; new `AdminPropertyReviewTest` (6 passed, 51 assertions) covers approve/reject+resubmit/request-information/suspend+reactivate, history rows, and segment gating (billing-only and view-only staff). Full suite 465 passed, 2356 assertions; Pint, production build, and Blade view cache passed.

## Latest Update: Color-Coded Icon Actions on Host Properties

- The `/host/properties` listings table row actions are now icon-only tinted square buttons (same pattern as the admin meeting-requests actions), each with `title` + `aria-label` and a matching focus ring: **View** sky (eye, listed properties only), **Edit** violet (pencil), **Publish** emerald (up-arrow in circle) / **Close** amber (x in circle, status-dependent slot), **Delete** rose (trash, confirm dialog unchanged). Routes, methods, CSRF, and conditional rendering are unchanged — markup/styling only.
- Tests: `HostPropertyTest` (19 passed, 108 assertions) gains an icon-actions test covering all five labels across a published + draft listing. Full suite 455 passed, 2266 assertions; Pint, production build, and Blade view cache passed.

## Latest Update: Paid Candidates Locked Onto the Shortlist

- Once a shortlisted jobseeker has completed the interview deposit payment, the employer can no longer remove them from the shortlist. "Completed" uses the same statuses as the Scheduled tab (`Paid`, `Forfeited`/deposit kept, `RefundedPartial`); a pending or cancelled checkout does not lock.
- UI: on both Shortlist cards (qualified-candidate profile `employer/candidates/show` and applicant profile `employer/applications/show`), the red **Remove from shortlist** button is replaced by an info note ("…has paid the interview deposit and cannot be removed from the shortlist.") when locked. Both controllers pass `shortlistRemovalLocked` (`JobMatch::hasCompletedAppointmentPayment()`).
- Server-side: the shared `ToggleCandidateShortlist` action aborts 403 when removing a shortlisted candidate with a completed payment, so a direct POST cannot bypass the hidden button; `shortlisted_at` is unchanged. Adding to the shortlist and removing unpaid candidates are unaffected, as is the shortlist-after-scheduled-meeting admin notification (already add-only).
- Tests: `EmployerCandidateTest` (37 passed, 173 assertions) gains candidate-card/button + endpoint coverage; `ApplicantFreePreviewTest` (5 passed, 56 assertions) gains the applicant parity case. Full suite 454 passed, 2260 assertions; Pint, production build, and Blade view cache passed.

## Latest Update: Pay-and-Schedule Bell + Email to Employer and Admins (Bell First)

- Bug: when a jobseeker paid the deposit and scheduled the interview, neither the employer nor admins saw a bell notification and no email arrived. Root cause: `AppointmentScheduledNotification` was a **single queued** `database + mail` notification — with the local `database` queue connection and no `queue:work` running, the job (and with it both the bell row and the mail) never ran. The dev database held 4 stuck `AppointmentScheduledNotification` jobs; tests masked it because phpunit uses the sync queue.
- Fix, same split as the appointment-request notifications: `AppointmentScheduledNotification` is now synchronous **database-only** for new sends (bell entry instant for the employer company user + `adminsWithSegment('meeting_requests')`, no worker needed), and a new queued mail-only `AppointmentScheduledMailNotification` carries the previous `toMail()` content (candidate email + WhatsApp lines, per-recipient action URL: employer → Scheduled tab, admin → appointment page). `AppointmentController::markPaid()` sends bell first, mail second, to the same recipient set, covering demo approval and PayPal/Fonepay returns.
- `toMail()` deliberately remains on the database notification class: already-queued legacy jobs captured `['database', 'mail']` channels at dispatch, so retaining the method lets those 4 stuck jobs flush correctly (original bell + email) on the next `queue:work` instead of failing. New sends never use it.
- Tests: `StudentAppointmentTest` scheduling assertions split across both classes (13 passed, 71 assertions); `MeetingNotificationsTest` scheduling test now also asserts the mail notification to employer + admin, plus a new real-send test proving immediate bell rows for both recipients with only the mail queued (16 passed, 100 assertions); `OverloadHandlingTest` flips the scheduled-notification queued guard to its mail companion (9 passed, 53 assertions). Full suite 452 passed, 2248 assertions; Pint passed. No migration or frontend change.

## Latest Update: Queued Email When the Admin Notifies a Candidate (Bell First)

- The admin appointment page's **Notify** button (`MeetingRequestController::notifyCandidate`) previously sent only the synchronous database bell notification to the jobseeker — no email. It now sends both, in priority order:
  1. `MeetingAppointmentRequestedNotification` first, unchanged (database-only, not queued): the row must exist immediately for the header bell count, the duplicate-notify guard, and the student's Pending appointments page (`OverloadHandlingTest` still asserts it is **not** `ShouldQueue`).
  2. New `MeetingAppointmentRequestedMailNotification` second: queued, mail-only, subject "Appointment request", same role/company line, action button to `/student/appointments`. A slow/failing mail queue can never delay or break the bell entry.
- The duplicate guard returns before both sends, so bell + email fire exactly once per candidate. Locally the queued mail waits for `queue:work` and lands in `storage/logs/laravel.log` (log mailer); production still needs SMTP (deferred).
- Tests: `MeetingNotificationsTest` grows 12 → 15 tests (87 assertions): both channels with mail subject/action/via assertions, duplicate-notify once-only (real sends — the guard reads the DB row, so a notification fake cannot exercise it), and immediate bell row + queued mail push. `OverloadHandlingTest` gains the queued-mail-companion assertion. Full suite 451 passed, 2230 assertions; Pint passed. No migration or frontend change.

## Latest Update: Admin Notification When Shortlisting After a Scheduled Meeting

- Bug fix: shortlisting a jobseeker sent no notification at all, so nothing appeared in the admin header bell (admins were only notified when the employer later sent the vacancy meeting request). The toggle itself (`ToggleCandidateShortlist`) only flipped `job_matches.shortlisted_at`.
- New `CandidateShortlistedNotification` (**database-only, intentionally not queued** — same pattern as `MeetingAppointmentRequestedNotification`) so the bell entry exists immediately without depending on a queue worker. Payload carries `meeting_request_id`/`vacancy_id`/`student_profile_id`/`company_id`, so the existing admin presenter arm deep-links to the appointment page (`/admin/meeting-requests/{id}`) where the admin can Notify the newly shortlisted candidate.
- Dispatch lives in the shared `ToggleCandidateShortlist` action (covers both the qualified-candidate and applicant shortlist buttons): fires only when a candidate is **added** and the vacancy already has a **Scheduled** meeting request; recipients are `adminsWithSegment('meeting_requests')` only (no employer/jobseeker copy). No meeting request yet, or Pending/Declined, or a removal → silent (the meeting-request notification covers the pre-schedule case). The separate application-status dropdown (`applications.status` = shortlisted) is unchanged.
- Tests: `MeetingNotificationsTest` grows 7 → 12 tests (69 assertions): add-after-scheduled notifies admins once with payload + not-queued assertion and removal silence, no/Pending/Declined-request silence, real-send bell visibility, applicant parity, and segment filtering (super admin + meeting staff notified, billing-only staff not). Full suite 448 passed, 2211 assertions; Pint passed. No frontend/build change needed.

## Latest Update: Housing Inquiry Notifications and Dashboard Card Link

- Jobseekers sending a housing inquiry now notify the shared residence (host) owner: new `HousingInquiryReceivedNotification` (database + queued mail) fires on first submission only (duplicates stay silent), with move-in/stay/guests and the student's message in the mail; the header bell deep-links to the inquiry page (`NotificationPresenter` host arm).
- Inquiry lifecycle updates notify the other party the same way (`HousingInquiryStatusUpdatedNotification`): host status/response changes notify the jobseeker (actual changes only), and a jobseeker withdrawal notifies the host.
- Fixed the host dashboard **Open inquiries** stat card, which had no link: it now opens the received-inquiries page.
- Tests: bell visibility on the host dashboard after a real inquiry submission (duplicate suppressed), withdrawal → host, host update → student (change-only), and the dashboard card link. Full suite 443 passed, 2180 assertions; Pint, production build, and Blade view cache passed.

## Latest Update: Adaptive Housing Photo Gallery with Lightbox

- The public housing listing hero gallery was redesigned: the old grid left a half-empty row with exactly 2 photos. It is now an adaptive mosaic by photo count — 1 photo full-width hero, 2 photos as equal side-by-side halves, 3 photos as a large cover + two stacked, 4 photos as cover + two stacked thumbs + a wide last thumb spanning both right columns (no empty cell), 5+ as a cover + 2×2 grid with a “+N more photos” overlay cell beyond 5 — with hover zoom, a photo-count chip, and an Alpine lightbox (prev/next, counter, Esc/backdrop close) over all photos.
- Tests: `PublicPropertyBoardTest` (10 passed, 37 assertions) gains two-photo gallery, exactly-four spanning, and many-photo overlay coverage. Full suite 439 passed, 2165 assertions; Pint, production build, and Blade view cache passed.

## Latest Update: Accommodation Reserve Deposit Settings

- Admin → Settings gains an **Accommodation reserve deposit** card mirroring the Jobseeker appointment deposit card: total deposit amount plus refundable amount (defaults USD 100 / USD 65, non-refundable portion shown), saved via `PUT /admin/settings/accommodation-reserve` to new platform settings (`accommodation_reserve.amount_minor` / `.refundable_minor`, defaults from `livwork.accommodation_reserve` config + `LivWork_ACCOMMODATION_RESERVE_*` env), behind the existing Settings segment (view to open, manage to save). Backed by `AccommodationReservePricing` + `UpdateAccommodationReserveRequest` (refundable ≤ deposit, 2-dp decimals) for the future accommodation booking/reserve flow; no charge flow exists yet.
- Tests: `AdminCandidatePricingTest` (11 passed, 48 assertions) gains accommodation-reserve update (persisted minor amounts + settings-card visibility) and refundable-above-deposit validation tests. Full suite 436 passed, 2150 assertions; Pint, production build, and Blade view cache passed.

## Latest Update: Custom Staff Roles with Segment-Based Admin Access

- New **Role Management** section in the admin console (sidebar group with **Role Manage** and **Staff Manage** sub-menus, dashboard tool links to Role Manage) for admins: create/edit/delete staff roles on the Role Manage page, create staff users (admin-set initial password, verified immediately), reassign roles, and suspend/restore staff on the Staff Manage page. The legacy `/admin/role-management` URL redirects to Role Manage. Employer/jobseeker/shared-residence accounts and self-registration are untouched. (CMS editor fix: the TinyMCE-backed content textarea no longer carries a native `required` attribute — TinyMCE hides it, which can silently block form submission in browsers; required content is still enforced server-side in `SavePageRequest`, and the editor explicitly saves to the textarea on change.)
- Model: staff keep `users.role = 'admin'` and gain a nullable `staff_role_id` (`admin_roles`: name/slug/description/`segments` JSON). **Admins with no staff role are super admins with full access.** Segments mirror the sidebar — Overview, Users, Billing, Refunds, Meeting requests, Pages, Google Login, Settings, Role Management — each granted **none/view/manage** (View = read pages, Manage = mutations). Roles must grant at least one segment and cannot be deleted while assigned.
- Enforcement is server-side: `EnsureAdminSegmentAccess` middleware (`admin.segment:<segment>,<level>`) regroups every admin route by segment/level (403 below the required level, so view-only staff cannot void/refund/suspend/save). The sidebar hides inaccessible sections, the dashboard hides widgets for inaccessible segments, and staff without Overview are redirected to their first permitted segment. Guards: role managers cannot grant full access (only super admins can) or change their own role/suspend themselves.
- Admin bell/email notifications for the meeting lifecycle (submitted, scheduled, interview status, rejection, reschedule, reminders) now go only to admins whose role includes the Meeting requests segment (plus super admins) via the `adminsWithSegment` scope.
- Tests: `AdminRoleManagementTest` (8 passed, 51 assertions) covers role/staff creation, view-vs-manage enforcement, dashboard redirect + sidebar hiding, full-access and self-change guards, delete-in-use, staff lifecycle, empty-role validation, and segment-filtered meeting notifications. Full suite 433 passed, 2125 assertions; Pint, production build, and Blade view cache passed. Migrations applied locally.

## Latest Update: Account Settings Password Change for All Categories

- New shared **Account settings** page at `/account/settings` (`account.settings`, auth) reachable from the account dropdown and mobile nav for **every** signed-in category (job seeker, employer, shared residence, admin). It shows account details (name, email, role, sign-in method) and, for password accounts, a change-password form posting to Fortify's existing `PUT /user/password` (`user-password.update`): current password required, new password uses the standard 12+ mixed-case/number/symbol rules with confirmation, and success redirects back with a translated “Your password has been updated.” toast (custom `App\Responses\PasswordUpdateResponse` bound in `FortifyServiceProvider`, replacing Fortify's raw `password-updated` key).
- **Google accounts are excluded server-side, not just in the UI:** `User::hasGoogleAccount()` (Google `SocialAccount` row) drives both the settings page (info alert instead of the form) and a guard in `UpdateUserPassword` that rejects password changes for Google sign-in accounts, so direct `PUT /user/password` calls cannot set a LivWork password on them.
- `UpdateUserPassword` now validates into the default error bag (was Fortify's `updatePassword` bag, which no UI consumed) so the shared form components display errors correctly.
- Tests: `AccountSettingsTest` (5 passed, 68 assertions) covers password change for all four categories (student/employer/host/admin), sign-in with the new password, wrong-current/weak/mismatched rejection, Google-account page + server-side rejection, and guest redirect. Full suite 425 passed, 2074 assertions; Pint, production build, and Blade view cache passed.

## Latest Update: Meeting-Lifecycle Notifications to Related Parties

- Every meeting/appointment lifecycle update now notifies the related parties (in-app database + queued email unless noted), fixing the missing admin bell notification when an employer requests a meeting:
  - **Employer requests a meeting** (new or re-requested after decline) → all admins get `MeetingRequestSubmittedNotification` (bell deep-links to the admin appointment page). Repeat requests while pending do not re-notify.
  - **Admin schedules / declines / reopens** a meeting request, and the first candidate notification that marks it Scheduled → the employer gets `MeetingRequestStatusNotification` with the new status (transitions only; header-bell links go to the Scheduled tab when scheduled).
  - **Jobseeker pays and schedules** → employer **and admins** now get `AppointmentScheduledNotification` (admins added; admin mail links to the appointment page).
  - **Employer changes interview status** (Pending/Hired/Denied, only when the value actually changes) → jobseeker + admins get `InterviewStatusUpdatedNotification` with a recipient-tailored outcome message.
  - **Admin refunds a deposit** (Billing or Refunds section, via the shared `RefundAppointmentPayment` action) → jobseeker gets `AppointmentRefundedNotification` with amount and refund reference.
- Existing notifications (candidate appointment request, rejection, reschedule, reminders) are unchanged.
- Tests: `MeetingNotificationsTest` (7 passed, 38 assertions) covers admin notification on employer request (including a real-send header-bell integration check), admin status transitions to the employer, first-notify scheduled transition, interview-status change-only notifications, refund notification, and admins receiving scheduling notifications. Full suite 420 passed, 2006 assertions; Pint, production build, and Blade view cache passed.

## Latest Update: Vacancies Listing Shortlisted Shortcut and De-duplicated Actions

- The employer vacancies listing (`/employer/vacancies`) now shows a distinct **orange “N shortlisted”** badge-button immediately before the Candidates badge whenever any qualified candidate **or** applicant is shortlisted for that vacancy (new `shortlisted_job_matches_count` withCount; new orange badge variant). It links to the candidates Shortlisted tab.
- Root-cause fix for applicant-only vacancies: the candidates page hid all tabs behind the “No qualified candidates yet” empty state when the qualified count was 0, so a shortlisted applicant could not be viewed. The empty state now only renders when both qualified and shortlisted counts are 0, so the Shortlisted tab is reachable in that case.
- Removed the duplicate right-hand **Candidates** and **Applicants** ghost buttons from each vacancy card; navigation remains via the left-side count badges (plus the new shortlisted shortcut), leaving Edit and Publish/Close on the right.
- Tests: `EmployerCandidateTest` (36 passed, 168 assertions) gains orange-shortlisted ordering + link-count dedupe assertions and the applicant-only Shortlisted-tab reachability test. Full suite 413 passed, 1968 assertions; Pint, production build, and Blade view cache passed.

## Latest Update: Applicant Free Previews with Shortlist/Schedule Parity

- Applicants now have the same free-preview system as qualified candidates, with a **separate admin setting**: Admin → Settings has a “Free applicant previews” card (`PUT /admin/settings/applicant-free-preview`, default 1, max 50, stored as `applicant_unlock.free_preview_limit`; candidate limit unchanged).
- Preview selection mirrors candidates (`SelectVacancyPreviewApplicant` action; persisted `preview_applicant_profile_ids`/`preview_applicant_locked_at` on the vacancy, migration applied locally): applicants are ranked by JobMatch score (no-match last, then newest application), existing previews that still apply are preserved, and slots fill median-outward. Withdrawn applications are excluded; previews apply only while the vacancy is open.
- Applicants page: preview applicants render fully (with a “Free preview” badge), other applicants render as blurred locked rows; the unlock banner/form (same per-vacancy paid unlock) remains. At limit 0 the previous fully-locked card is unchanged (two existing tests updated to set the limit to 0 explicitly).
- Access parity with paid-only actions preserved: preview applicants can be viewed (profile + cover letter) and shortlisted, but application **status changes and resume downloads remain paid-unlock only** (403). Detail/shortlist access also runs preview selection first, and scheduled (deposit-paid) applicants stay viewable.
- **Shortlist/schedule parity for any applicant:** new `POST /employer/applications/{application}/shortlist` ensures a JobMatch row exists (score 0 for never-matched applicants) and toggles the same shortlist used by meeting requests — so shortlisted applicants join the vacancy meeting request, admin sends the Pending appointment, and the deposit payment/schedule flow is identical. Candidates-page Shortlisted/Scheduled tabs now include below-threshold shortlisted/scheduled applicants (profile links route to the applicant page for them), including interview-status dropdown and rescheduling.
- Tests: `ApplicantFreePreviewTest` (4 passed, 49 assertions) covers score-ranked previews with locked blurring, preview detail vs paid-only status/resume, the full non-qualified shortlist → meeting → admin notify → deposit → Scheduled-tab flow, and the independent admin setting. Full suite 411 passed, 1956 assertions; Pint, production build, and Blade view cache passed.

## Latest Update: Host Listing Area/Dimensions, Google Maps Link, and Multiple Photos

- New optional fields on the shared-residence (host) property create/edit form: free-text **Area / dimensions** (`properties.area_dimension`, max 80 chars — dimensions, area, or both in any unit, e.g. “15 × 16 ft · 240 sq ft”) in Room details, and a pasted **Google Maps link** (`properties.google_maps_url`, max 2048) in Location and cost. Migration `2026_12_13_092418_...` (applied locally).
- `google_maps_url` validates as an http(s) URL whose host is a Google Maps host (`maps.app.goo.gl`, `goo.gl`, or `google.*` incl. regional domains); other URLs are rejected with a hint message. Both fields flow through the existing `CreateProperty`/`UpdateProperty` actions via the model fillable list.
- Public listing (`/housing/{property}`) shows the area/dimensions in the Room details card (“Not listed” when blank) and, when a Maps link is saved, a Location card with the address line and a **View on Google Maps** button (new tab, `rel="noopener"`). The housing board card shows the area/dimensions as a badge when filled.
- **Multiple photos** already existed and were verified end-to-end (no change needed): create form accepts up to 8 photos per upload (JPG/PNG/WebP, 5 MB each), and the edit page Photos card adds/removes more in batches; the public page renders the full gallery. A new test covers creating a listing with two photos at once.
- Tests: `HostPropertyTest` (18 passed, 102 assertions) gains create-with-area/Maps-link/multiple-photos, non-Google/invalid URL rejection, and public-page display/no-button coverage. Full suite 407 passed, 1907 assertions; Pint, production build, and Blade view cache passed.

## Latest Update: Employer Scheduling Notification with Candidate Contact Details

- New `AppointmentScheduledNotification` (database + **queued mail**) sent to the employer (company owner) when a jobseeker completes payment and sets the interview schedule (`AppointmentController::markPaid()`, covering demo approval and PayPal/Fonepay returns). Previously no notification was sent at scheduling time — employers only saw the Scheduled tab/badge and later database reminders.
- The email and in-app message carry the candidate's **email** (account address) and **WhatsApp (mobile) number** (the profile `phone` field), with an explicit "not provided on the profile" fallback when no number is saved, so the employer can agree the contact medium for the interview. `candidate_email`/`candidate_phone` are also stored in the notification data. This is a deliberate, scoped exception to hidden contact details: candidate pages, applicant pages, and employer-downloaded resumes still never show email/phone.
- The header bell deep-links this notification to the employer's Scheduled tab (`NotificationPresenter`), and the mail action button goes there too. Reminders/reschedules behavior is unchanged (employers still get no reschedule copy).
- Tests: `StudentAppointmentTest` (13 passed, 67 assertions) gains scheduling-notification coverage for the employer recipient with email/WhatsApp in both database data and mail lines, plus the missing-number fallback; `HeaderNotificationsTest` (12 passed, 42 assertions) covers the Scheduled-tab redirect; `OverloadHandlingTest` asserts the new notification is queued. Full suite 403 passed, 1883 assertions; Pint, production build, and Blade view cache passed.

## Latest Update: Admin Refunds Section

- New **Refunds** navigation group in the admin sidebar (right after Billing, same group + indented sub-link pattern) with **Pending** and **Refunded** sub-menus, linking to `/admin/refunds?segment=pending|refunded` (`admin.refunds.index`, default Pending; amber active highlight for Pending, sky for Refunded).
- **Pending** lists jobseekers the employer denied after the interview whose refundable deposit portion is still held (`AppointmentPayment::pendingRefund()` scope: status `Paid` + `interview_status = denied`), ordered newest paid first, each card showing the refundable amount with a **Refund** action (`PATCH /admin/refunds/{payment}/refund`, `admin.refunds.refund`) using the same confirm prompt and gateway flow as Billing (PayPal capture refund in sandbox, Fonepay manual/demo reference).
- **Refunded** lists every deposit whose refundable portion has been returned (`refunded()` scope: status `RefundedPartial`), newest refund first, showing refunded date and refund reference, with no refund action.
- Both lists reuse the Billing jobseeker payment-card design (amber tint for Pending, sky for Refunded), candidate/company/vacancy/reference search, pagination, and stat cards for pending/refunded counts and refundable totals. Refunding from Pending moves the row to Refunded immediately.
- The gateway refund logic previously private to `BillingController` moved verbatim into the shared `App\Actions\Admin\RefundAppointmentPayment` action, now used by both the Billing refund route and the new Refunds route; existing Billing behavior, messages, and tests are unchanged.
- Feature tests (`AdminRefundTest`, 6) cover sidebar navigation visibility, Pending denied-only filtering (pending-interview, hired/forfeited, and already-refunded excluded), the Refunded list content, refund-from-Pending moving the row, non-admin 403s, and search filtering.

## Latest Update: HTML Cleanup and Overload Protection

- **HTML/Blade cleanup (safe scope, no visual/copy changes):** auth pages now have a single `<h1>` (aside headline demoted to `<p>`); invalid `role="tablist"` removed from candidates tabs; `aria-current="page"` added to active desktop/mobile primary nav and admin sidebar links; `role="menu"`/`menuitem` and `aria-haspopup="menu"` removed from the account dropdown and notification bell (no keyboard menu behavior exists — removing the roles is the honest fix); form hints are programmatically associated (`{id}-hint` + `aria-describedby`) in `x-input`/`x-select`/`x-textarea`/`x-city-autocomplete`; `x-alert` uses `role="status"` except `danger`; the identical student/host profile-photo partials merged into `<x-profile-photo-card>` (old partials deleted); unused `<x-modal>` component and dead `@stack('scripts')` removed; gallery/card decorative images use `alt=""` and missing `loading="lazy"` added; billing vacancy chart reuses `<x-line-chart>` (hand-rolled SVG deleted); `app.css` drops the compiled-views `@source` (built CSS shrank ~87kB → ~71kB) and guards smooth scroll behind `prefers-reduced-motion: no-preference`.
- **Friendly wait pages instead of crashes:** standalone `errors/429` and `errors/503` views (inline CSS, no layout/DB/session queries so they render when the app is unhealthy) show a branded "please wait N seconds" message with a countdown and a **single** auto-retry after `Retry-After` (no polling). A `TooManyRequestsException` render closure in `bootstrap/app.php` feeds the exception's `Retry-After` into the 429 page; JSON/API callers still get JSON. `public/503.html` + Apache `ErrorDocument 503` in `public/.htaccess` cover the case where PHP workers are saturated and Laravel never runs; the same `.htaccess` now sends far-future `Cache-Control` for hashed `/build/*` assets.
- **Admission control:** new `AdmissionControl` middleware (prepended to the web group) atomically counts in-flight requests in the cache (`config/admission.php`: `ADMISSION_ENABLED`, `ADMISSION_MAX_CONCURRENT` default 100, jittered 5–15s `Retry-After`, 120s counter TTL as a crash backstop; slots are released in `finally`). Over the limit it returns the 503 busy page (503 JSON for API/JSON callers); `/up` and static assets are exempt, and cache failures fail open. Size `ADMISSION_MAX_CONCURRENT` to roughly the PHP-FPM/Apache worker pool on the production host.
- **Limiter keying:** login now also has a per-email-only 5/min limit (`login-email|{email}`) alongside email+IP and per-IP limits, closing rotating-IP credential stuffing against one account.
- **Background work off the request:** mail-bearing notifications (`AppointmentReminder`, `AppointmentRescheduled`, `AppointmentRejected`) now `implement ShouldQueue` so SMTP no longer holds web workers; the database-only `MeetingAppointmentRequestedNotification` intentionally stays synchronous because the appointment flow (admin duplicate-notify guard, Pending appointments list) depends on its row existing immediately. Match-refresh jobs gained `ShouldBeUnique` per profile/vacancy, `tries=3`, `timeout=300`, backoff `[10, 60, 300]`, and a `RateLimited('job-matches')` middleware (30/min limiter in `AppServiceProvider`); generated-resume routes are throttled to 20/min.
- **Hot-path performance:** composite indexes `notifications(notifiable_type, notifiable_id, read_at, created_at)` and `appointment_payments(status, scheduled_for)` (migration `2026_12_12_104853_add_performance_indexes`, applied locally); admin dashboard user counts collapsed to one aggregate query and the 12-month chart now uses SQL `DATE_FORMAT` aggregation cached 60s (was loading every paid row into PHP); the header bell only runs its count query when the 10-item cap is hit; city autocomplete backs off 60s after a 429/503 instead of retrying per keystroke.
- **Production provisioning (apply on the deployment host):** prefer Redis for `SESSION_DRIVER`/`CACHE_STORE`/`QUEUE_CONNECTION` and `APP_MAINTENANCE_DRIVER=cache` so limiters/admission counters don't contend with app data on MariaDB (hint added in `.env.example`); run a queue worker (`php artisan queue:work` under Supervisor/systemd) and the scheduler (`* * * * * php artisan schedule:run`); size the PHP-FPM pool to the MariaDB connection budget and set `ADMISSION_MAX_CONCURRENT` near it; reconsider `trustProxies()` before placing the app behind a CDN/load balancer (limiters key on `$request->ip()`).
- Feature tests (`OverloadHandlingTest`, 9 / 50 assertions) cover the friendly 429 page + `Retry-After`, per-email throttling across IPs, admission 503 HTML/JSON + slot release + `/up` exemption, queued notifications, single-`<h1>` auth pages, `aria-current` nav state, and menu-role removal.

## Previous Update: Header Profile Photos

- The header account avatar now displays the uploaded profile photo next to the user’s name instead of the initial letter (desktop account button, account-dropdown identity, and the mobile-nav identity row); users without a photo keep the initial-letter tile exactly as before.
- New `User::profilePhotoUrl()` centralizes resolution: job seekers → `StudentProfile.avatar_url`, shared residences → `HostProfile.avatar_url`, all other roles → null (initial fallback).
- Shared residences previously had no photo at all, so host photo upload was added mirroring job seekers: `host_profiles.avatar_path` migration (run locally), `HostProfile.avatarUrl()` accessor, `UploadHostProfilePhoto` action (`host-avatars/{user_id}` on the public disk), `StoreHostProfilePhotoRequest` (verified host, JPG/PNG/WebP max 5MB) + `Host\ProfilePhotoController`, routes `POST/DELETE /host/profile/photo` (`host.profile.photo.store/destroy`), a Profile photo card on `/host/profile`, and the student-preview card now shows the photo when present.
- Feature tests (`HeaderProfilePhotoTest`, 6) cover jobseeker photo vs initial fallback in the header, employer initial fallback, host upload → stored file + header photo, host removal → fallback, and non-image rejection.

## Previous Update: Header Notification Bell

- New `x-notification-bell` component in the app header (all roles, desktop + mobile): bell icon with a rose unread-count badge (`99+` cap; aria-label announces the unread count), opening a dropdown of the **latest 10 unread** notifications (rose dot, message, relative time), an empty state ("No unread notifications"), a "+N more unread" footer when the count exceeds 10, and a **Mark all as read** action.
- Data is supplied by a view composer for `components.layouts.app` in `AppServiceProvider` (unread count + latest 10, ordered by `created_at`/`id` desc) shaped by `App\Services\Notifications\NotificationPresenter`, which also resolves each notification’s deep link per recipient role from its payload (job seeker → `/student/appointments`; admin → `/admin/meeting-requests/{id}`; employer → candidates page, Scheduled tab for reminders/reschedules, plain candidates for rejections; hosts → host dashboard). No queries in Blade.
- New `NotificationController` + routes `POST /notifications/{notification}/read` (`notifications.read`: own-notification 404 guard, marks read, redirects to the presenter URL) and `POST /notifications/read-all` (`notifications.readAll`: marks all unread read, back with status toast). Works for all four existing database notification types (requested, reminder, rescheduled, rejected); shared residences currently receive none, so they see the empty state.
- Feature tests (`HeaderNotificationsTest`, 11) cover guest hiding, student count/items, the latest-10 cap with staggered timestamps, single mark-read redirects per role (student/employer/admin + employer scheduled-tab reminder), mark-all-read, foreign-notification 404, the host empty state, and a regression guard that the mobile bell instance carries `md:hidden` in its merged class (duplicate `class` attributes previously made both bells render on desktop).

## Previous Update: Jobseeker Appointment Rejection

- New `PATCH /student/appointments/{notification}/reject` (`student.appointments.reject`, `AppointmentController@decline`) in the student route group: validates an optional `reason` (max 500), 404s for other students’ notifications, refuses already-paid appointments (“already scheduled”) and is idempotent for repeats (“already rejected”, no duplicate notifications).
- Rejection state lives on the appointment notification’s data (`rejected_at`, `rejection_reason`), is marked read (dropping the pending count), and cancels any pending (unpaid) checkout payment so demo/sandbox completion cannot resurrect it. `schedule`, `pay`, `demo`, `demoApprove`, and `paymentReturn` all guard rejected requests with a redirect to the index.
- Employer (company user) + all admins receive `AppointmentRejectedNotification` (database + mail, reply-to-ready candidate/role/company message with optional reason line; admin link → appointment page, employer link → candidates page). The jobseeker is not notified.
- Pending appointments UI: icon actions throughout (eye View vacancy, calendar-check Schedule/Scheduled, x-circle Reject/Rejected), an Alpine expandable reject panel under the row (rose icon tile, optional-reason textarea, Confirm rejection / Keep appointment actions), and rose-tinted Rejected rows showing badge, date, and reason. Header copy now mentions rejecting.
- Admin appointment page (`/admin/meeting-requests/{meetingRequest}`) shows a danger **Rejected** badge + disabled Rejected action for candidates who rejected (queried via `data->rejected_at`).
- Feature tests (`AppointmentRejectionTest`, 10) cover the reject UI, reason/no-reason flows, employer+admin notifications (not the jobseeker), validation, rejected-state rendering and schedule/pay guards, double-reject idempotency, paid-appointment refusal, pending-payment cancellation + demo-approve block, foreign-student 404, and the admin Rejected badge.

## Previous Update: Job Seeker Payments UI/UX Redesign

- The admin Job Seeker Payments segment (`/admin/billing?segment=jobseeker`) now uses status-tinted payment cards instead of the 8-column table, matching the meeting-requests/users card language: violet for Paid (refundable), emerald for Hired/Deposit kept, sky for Partially refunded, amber for Payment pending, muted for Cancelled.
- Each card: candidate initials avatar (tinted to match), name linked to the admin account page, payment-status + interview-status badges, briefcase vacancy title, building employer, map-pin city/country, and envelope email meta; a right-aligned Deposit block (`amountLabel()` with `:amount refundable` beneath); a divider meta row with labelled Appointment (scheduled date/time), Paid date, Gateway (PayPal/Fonepay + mode), and Reference (refund/gateway/PRN code chip); and a footer row with the refunded date (sky, when refunded) opposite the existing Refund button — still shown only while Paid and not Hired, with the same confirm prompt. The segment's Apply filters button gained a funnel icon.
- No functional changes: routes, forms, labels (`Refund USD …`, `Deposit kept`, `Pending`, …), and test-covered texts are preserved; only markup and styling changed in the jobseeker segment (Vacancy Payment segment untouched).

## Previous Update: Admin CMS Pages Backend with Rich-Text Editor

- New `pages` table (title, unique slug, long-text content, nullable meta description, indexed status) with a `Page` model (`PageStatus` enum: Draft/Published, `published()` scope), factory, and migration (already run locally).
- Admin CRUD at `/admin/pages` (`admin.pages.*`, `Route::resource` except show) behind the existing `auth` + `role:admin` group, linked from the admin sidebar; list page has All/Published/Draft stat shortcuts, title/slug search, status filter, status-tinted page cards, and view/edit/delete actions (View public page only for published pages).
- `SavePageRequest` (admin-only): title required; slug auto-generated from the title when blank, lowercased, `alpha_dash`, unique (ignoring the current page), and blocked for reserved slugs (about, contact, jobs, housing, admin, login, pages, etc.); content required (max 100000) and must not be empty after sanitizing; meta description optional; status via enum rule.
- Content field uses **TinyMCE 8** (npm `tinymce`, GPL self-hosted, `license_key: 'gpl'`) instead of a plain textarea: `resources/js/components/rich-editor.js` is dynamic-imported from `app.js` only when `[data-rich-editor]` exists, so the ~1.2MB editor chunk loads only on admin create/edit pages; a plain-textarea fallback remains. Toolbar: blocks/headings, bold/italic/underline/strikethrough, lists, link/image/table, blockquote/code, remove-format, word count. TinyMCE skins are copied to `public/tinymce/skins/` by `scripts/copy-tinymce-skins.mjs` (wired into `npm run build`) and loaded via absolute `skin_url`/`content_css` — when bundled, TinyMCE otherwise guesses its base URL from the current admin route and 404s on `/admin/pages//skins/...` (verified fixed headlessly: editor renders, skins return 200, no console errors). Loader failures are now logged via `console.error` instead of being swallowed.
- Sanitization via **mews/purifier** (HTMLPurifier) behind `App\Services\Pages\PageContentSanitizer`, applied on save in the admin controller and again on public output in the public controller; `config/purifier.php` (published) allows headings, lists, links, images, tables, blockquotes, code, etc. Public output renders inside a `.cms-content` styled block in `app.css`.
- Public pages: `GET /pages/{page:slug}` (`pages.show`) via the public `PageController`; only Published pages render (drafts/unknown slugs 404). Existing static `/about` and `/contact` (and their footer links) are unchanged.
- Feature tests cover guest redirect, non-admin 403, admin index/forms (editor attribute present), create with auto-slug + sanitized storage, update keeping the same slug, duplicate/reserved slug rejection, empty-content rejection, delete, published public rendering, draft/unknown 404, and output sanitization.

## Previous Update: Public Footer Navigation, About and Contact Pages

- New `x-site-footer` component (`id="site-footer"`): brand column (LR logo, tagline) plus five columns — Job Seeker (Browse jobs, Find housing, Create job seeker account, Log in), Employers (Create employer account, Log in), Shared Residence (Browse housing, List your property, Log in), About Us (About LivWork, How it works, Home), Contact (Contact us, support email mailto) — and a bottom bar with the copyright line.
- The expanded footer renders only for guests (`@guest` in `x-layouts.app`, which Admin also wraps); authenticated users keep the former minimal one-line footer, and the separate auth-layout footer is untouched.
- Added public `GET /about` (`about`) and `GET /contact` (`contact`) pages in the app layout, plus `POST /contact` (`contact.store`) handled by `ContactController@store` with a `StoreContactMessageRequest` form request (name/email required, subject optional, message max 5000) and a `contact` rate limiter (5/minute per IP) in `AppServiceProvider`.
- Submissions send a markdown `ContactMessageMail` (reply-to = sender) to `config('livwork.contact.email')` (`LivWork_CONTACT_EMAIL`, falling back to `MAIL_FROM_ADDRESS`); success redirects back with the existing `status` toast. No database table was added — mail-only.
- Registration now honours a validated `?role=` query value (student/employer/host) so footer join links preselect the right account type; `CreateNewUser` validation is unchanged.
- Added `id="how-it-works"` to the homepage section so the footer anchor resolves.
- Feature tests cover guest visibility on all public pages, authenticated hiding, About/Contact rendering, contact mail delivery/validation/rate limiting, and register role preselection.

## Previous Update: Listing UI/UX Redesign (Employer + Admin)

- **Candidates page:** the Scheduled tab is appointment cards (initials avatar, map-pin location, calendar tile with scheduled date/time and deposit-paid date, divider row with labelled interview-status dropdown and eye-icon View profile / refresh-icon Reschedule), with a two-row layout so nothing clips at laptop widths. The Qualified candidate list and Shortlisted tabs use matching candidate cards (initials avatar, map-pin location, bar-chart match-score tile with % and band badge, divider row with Locked/Applied/Not applied badge and eye-icon View profile), emerald/violet/brand tints for scheduled/shortlisted/free-preview candidates, and lock-icon blurred identities for locked rows.
- **Employer vacancies page** (`/employer/vacancies`): icon stat cards (Active/Drafts/Closed) and vacancy cards (briefcase tile, map-pin location, salary and deadline meta with icons, qualified/applicant chips, status + meeting badges, icon actions for Candidates/Applicants/Edit/Publish/Close). The controller loads the same meeting-badge existence flags as the dashboard.
- **Employer dashboard Recent vacancies:** compact vacancy cards (briefcase tile, map-pin location, status + meeting badges, qualified/applicant chips and calendar deadline in a divider row).
- **Admin users** (`/admin/users`): summary tiles became linked icon stat cards (tones + group/user/briefcase/home/no-symbol/shield-alert icons); the accounts table became account cards (initials avatar, envelope email, role icon badge per role, Active/Suspended icon badges, shield Verified/Unverified for shared residences or "Not applicable", calendar Joined date, eye-icon View account; suspended accounts tinted rose). Filters are unchanged apart from a funnel icon on Apply filters.
- **Admin meeting requests** (`/admin/meeting-requests`): the table became status-tinted cards (amber pending, emerald scheduled, muted declined) with a violet calendar tile, briefcase company + map-pin location meta, status badge with scheduled date, users-icon candidate count badge plus initials chips (first 5, then "+N more"), and clock requested date + envelope employer email in a divider row. Icon actions are color-coded: **View candidates** orange, **Cancel meeting** red (Decline is also red); schedule/reopen actions unchanged.
- **Meeting-stage badge colors standardized:** **Meeting scheduled** is purple (violet) on the employer dashboard, vacancies page, and candidates-page meeting card; **Schedule requested** is amber so the two stages stay distinct (previously emerald/violet).
- No functional changes in this redesign pass: routes, forms, labels, and test-covered texts are preserved; only markup and styling changed.

## Previous Update: Employer Appointment Rescheduling

- The Scheduled tab gained a Reschedule action per reschedulable appointment (see the Listing UI Redesign above for its current card layout): a "Move this appointment" panel with a date/time picker (minimum = current appointment + 1 minute, "Must be after …" hint, Cancel/Update actions).
- Server-side (`CandidateController::reschedule`, `PATCH .../candidates/{studentProfile}/reschedule`): the new date/time must be **after the currently scheduled appointment** and in the future; equal/earlier/past values are rejected with a `scheduled_for` validation error. Paid and deposit-kept (Hired/forfeited) appointments on owned, open vacancies can be rescheduled — the Reschedule button shows for every appointment in the Scheduled tab except refunded ones.
- On update, the appointment's reminder timestamps are cleared so the 2-day / 1-day / 2-hour reminders re-arm against the new time.
- An `AppointmentRescheduledNotification` (database + **email**) goes to the job seeker and every admin with old → new times and a per-recipient message/link (job seeker: appointments page; admin: appointment page). The job seeker also sees the notice in the reminders section on `/student/appointments`. The employer does not receive a copy.
- Feature tests cover successful later rescheduling (new time stored, reminders cleared, student + admin notified via database and mail, employer not notified), equal/earlier/past rejection, foreign-employer 404, Hired (forfeited) appointments rescheduling with the button visible, the job-seeker page notice, and the Scheduled-tab form.

## Previous Update: Appointment Reminders and Employer-Dashboard Meeting Badges

- New scheduled command `appointments:send-reminders` (registered in `routes/console.php`, runs every minute via the Laravel scheduler — production still needs the usual `schedule:run` cron entry) sends database reminders for paid appointments at exactly **2 days before, 1 day before, and 2 hours before** the job seeker's chosen `scheduled_for` time.
- Each reminder goes to all three parties — the job seeker, the employer (company owner), and every admin — via `AppointmentReminderNotification`, with the message tailored per recipient (candidate named for employer/admin, role + company for the job seeker). Sent stages are tracked in `reminder_two_days_at` / `reminder_one_day_at` / `reminder_two_hours_at` timestamps, so no reminder ever repeats.
- Late bookings (e.g. booked 12 hours ahead) get a single most-imminent reminder instead of a burst: all already-due stages are marked handled. Unpaid, past, refunded, and already Hired/Denied appointments are skipped.
- Job seekers see their reminders in an "Appointment reminders" section at the top of `/student/appointments`. Employers/admins receive the same notifications in-app alongside the existing Scheduled tab / admin appointment pages.
- The employer dashboard's Recent vacancies rows now show an amber **Schedule requested** badge (linking to the candidates page) when a meeting request exists for the vacancy, replaced by a purple (violet) **Meeting scheduled** badge (linking to the Scheduled tab) once a job seeker has paid and picked a date/time. Declined requests show no badge. The same violet Meeting scheduled badge is used on the vacancies page and the candidates-page meeting card.
- Feature tests cover all three reminder stages to all parties, idempotency, late-booking collapse, skip conditions, per-recipient message content, the job-seeker reminders section, and both dashboard badges (including declined-request hiding).

## Previous Update: Email Verification and Disposable-Email Blocking

- `User` now implements `MustVerifyEmail` and Fortify's `Features::emailVerification()` is enabled; new password registrations receive Laravel's signed verification link and start unverified.
- A new `EnsureEmailVerified` middleware (appended to the web stack, exempting the verification notice/verify/resend routes and logout) redirects unverified users to `/email/verify` before they can reach any dashboard or role page, so a real inbox must be proven before the system can be used. The notice page (`auth.verify-email`) shows the pending address, a resend button, and a logout option.
- Changing your email address (Fortify profile information) resets verification and mails a fresh link to the new address, as before — now actually enforced by the gate.
- A `NotDisposableEmail` validation rule rejects ~60 well-known temporary-mail domains (Mailinator, Guerrilla Mail, 10 Minute Mail, YOPmail, Temp Mail, Throwaway, and more), including subdomains and case variants, at registration and on email change. The verification link remains the primary genuine-inbox proof; the blocklist stops the common throwaway services up front.
- Existing accounts were grandfathered as verified by the `mark_existing_users_email_verified` migration (same precedent as the earlier `role_confirmed_at` backfill), so nobody is locked out; only accounts registered or email-changed after this update must verify. Google sign-ups are unaffected — they are created verified by the provider and still go through role onboarding.
- Local mail uses the `log` mailer, so verification links land in `storage/logs/laravel.log`; production needs real SMTP (`MAIL_*`) configured for these mails to arrive.
- Feature tests cover the registration mail, dashboard gating, login-while-unverified, the signed link flow, resend, disposable-domain rejection (including subdomain/uppercase), permanent-address acceptance, email-change rejection/reverification, and the grandfather migration.

## Previous Update: LivWork Rebrand, Security Hardening and Google Login

- Brand renamed from LandReady to **LivWork** everywhere user-facing (app name, layouts, auth/welcome pages, resume PDF references, docs); internal config moved to `config/livwork.php` with `LIVWORK_*` env keys. Database names (`landready`, `landready_test`) were intentionally left unchanged.
- Login brute-force protection strengthened: Fortify login throttled to 5 attempts/minute per email+IP plus 20/minute per IP (429 on excess, even with the correct password); forgot/reset-password and registration endpoints throttled to 5/minute per endpoint+email/IP via an `auth-forms` limiter attached to those Fortify routes.
- Passwords now require 12+ characters with mixed case, letters, numbers, and symbols (registration, reset, and password change). A `SecureHeaders` middleware adds `nosniff`, `X-Frame-Options: SAMEORIGIN`, referrer/permissions policies, and HSTS on HTTPS to every web response; `.env.example` now defaults `APP_DEBUG=false`.
- Google social login via Socialite, configured from **Admin → Services → Google Login** (`/admin/services/google-login`): enable toggle, client ID, encrypted client secret (never shown back), and redirect URI, with `GOOGLE_*` env fallbacks. “Continue with Google” buttons appear on login/registration only when configured.
- Google callback rules (new accounts only): returning linked users sign in directly (suspended accounts refused); a Google email matching an existing password account is blocked with a log-in-with-password message instead of auto-linking. New users are created as job seekers and gated by `EnsureRoleConfirmed` middleware to `/onboarding/role` (`users.role_confirmed_at`), where they pick Job Seeker/Employer/Shared Residence (hosts become verified, matching password registration) before reaching a dashboard.
- Feature tests cover login lockout, reset throttling, weak-password rejection, security headers, the LivWork brand, Google signup/onboarding, returning-user login, email-conflict and suspended blocks, and encrypted Google settings storage.

## Previous Update: Candidate Meeting Requests, Payments and Charts

- The candidates page shows one violet "Schedule a meeting" card in the right column, above Candidate access, with the note "Send request to admin to schedule a meeting with the shortlisted candidates."
- The card sends a single meeting request for the vacancy's shortlisted candidates; when none are shortlisted it first prompts to shortlist, and it shows requested/scheduled status once sent.
- Added a "Shortlisted" tab beside "All qualified" on the candidates page that lists only shortlisted candidates to review them; changing the shortlist happens on the candidate profile, where "Remove from shortlist" is a red button.
- Shortlisted rows keep a violet tint; scheduled (paid) rows use an emerald tint with their appointment date/time.
- Added a `meeting_requests` table with one row per vacancy (unique vacancy, company, requester, status, scheduled_at) plus a `MeetingRequest` model, `MeetingRequestStatus` enum, factory, and `RequestVacancyMeeting` action.
- Added `POST /employer/vacancies/{vacancy}/candidates/meeting` (`employer.vacancies.candidates.meeting`); requests require at least one shortlisted candidate and an open vacancy.
- Added an admin Meeting requests console at `/admin/meeting-requests` showing the employer, vacancy, shortlisted candidates, and status, with icon-only schedule/decline/reopen/cancel actions plus a pending count on the admin dashboard and a sidebar link.
- The schedule icon opens `/admin/meeting-requests/{meetingRequest}`, which lists the vacancy's shortlisted candidates with a Notify button on each; once notified, the button becomes a disabled "Notified" (duplicates are blocked), the request is marked scheduled, and the jobseeker sees it on their Pending appointments page. The appointment page stays reachable from scheduled and declined rows too, with All/Still pending/Notified filters so admins can see who still needs a notification; declined requests cannot notify until reopened.
- Jobseekers see appointment requests on a Pending appointments page (`/student/appointments`), linked from the student navigation and dashboard when new requests arrive. The row's **Schedule** button (replacing Mark as read) opens a payment page where the jobseeker picks the meeting date/time, sees the deposit breakdown (admin-configurable; defaults USD 100 total, 65 refundable if attended but not selected, 35 non-refundable, nothing refunded if hired), must tick the agreement checkbox to enable Pay, and pays via PayPal or Fonepay sandbox checkout. Without sandbox keys configured, a built-in demo approval screen simulates the gateway so the flow works locally; adding `PAYPAL_*`/`FONEPAY_*` sandbox keys switches to the real gateways with no code change. Paid appointments show a Scheduled badge/date, block duplicate payments, and appear as "Booked" on the admin appointment page.
- Admin Settings update the deposit and refundable amounts; Billing's sidebar submenu splits into **Vacancy Payment** and **Job Seeker Payment**, where admins refund the refundable portion (PayPal capture refund in sandbox) when a candidate is not selected. The employer owns the hired outcome via the Scheduled-tab dropdown (Hired keeps the deposit, shown as "Deposit kept"). Both billing segments and the admin dashboard overview have monthly line charts (dashboard: total collected vs refunded).
- The employer candidates page gained a **Scheduled** tab listing paid candidates (no Match/Access columns) with a Pending/Hired/Denied dropdown per candidate that saves on change and confirms with a "Record updated." toast.
- Added a violet button and badge variant; feature tests cover the card, shortlisted tab filtering, shortlist-first prompt, idempotency, closed/foreign/no-shortlist denials, admin review/schedule/decline/reopen, the appointment candidate page, candidate notifications, deposit settings, billing segments/refunds, scheduled interview status, and chart data.

## Previous Update: Candidate Shortlisting and Hidden Contact Details

- Employers can shortlist a qualified candidate from the candidate profile page with a toggleable "Short List Candidate" / "Remove from shortlist" button.
- Shortlisting works for free-preview candidates and paid-unlocked candidates, and is only available while the vacancy is open.
- Added a nullable `shortlisted_at` timestamp to `job_matches`; match refreshes preserve it because matches are upserted.
- The candidates list marks shortlisted profiles with a bookmark icon and "Shortlisted" label.
- The candidates page no longer renders the large inline free-preview candidate profile card; the free preview candidate appears only in the candidate list with its badge.
- The "Short List Candidate" button uses a new orange button variant.
- The candidate profile page no longer shows the job seeker's email or phone in either the free-preview or paid-unlocked state.
- Applicant detail pages and the applicant list no longer show the applicant's email or phone; the applicant list's Contact column was removed.
- The employer-downloaded generated resume PDF omits the student's email and phone, while the student's own resume download still includes them via a `showContact` flag.
- Added `POST /employer/vacancies/{vacancy}/candidates/{studentProfile}/shortlist` (`employer.vacancies.candidates.shortlist`).
- Feature tests cover shortlisting a preview candidate, the list indicator, toggling off, locked/non-qualified/closed/foreign-employer denial, and hidden contact details on candidate, applicant, and resume views.

## Previous Update: Tinted Homepage and Billing Cards

- Added solid light background tone variants to the shared card components: `brand`, `emerald`, `sky`, `amber`, and `violet`.
- The homepage hero feature tiles now use full light emerald, sky, and violet card backgrounds, with matching icon wrappers.
- The "How it works" stepper panel uses a light brand background.
- The three homepage cards ("Find work", "Find a room", and "Move with confidence") use full light emerald, sky, and violet backgrounds.
- Admin billing KPI cards now use emerald, sky, amber, and violet tints: collected funds, paid unlocks, this month, and current price.
- Card tones default to the original white panel style elsewhere, so other pages are unaffected unless a tone is explicitly set.
- Cleared Laravel caches, rebuilt frontend assets, and recompiled Blade views so the new styles appear immediately.

## Previous Update: Voiding Vacancy Payments

- Added a "Void payment" action to each paid row on `/admin/billing`; voiding sets the vacancy unlock to `cancelled`, removes it from collected-funds totals and the paid ledger, and revokes the employer's unlocked candidate and applicant access.
- Added a confirmation prompt and a "Mark as paid" restore action for voided rows.
- Added a status filter to the vacancy payments table: Paid (default), Voided, or All statuses.
- Voided rows show a "Voided" badge and retain their amount, paid date, and payment reference for audit.
- Added `PATCH /admin/billing/{unlock}/void` and `PATCH /admin/billing/{unlock}/restore` admin routes.
- Feature tests cover voiding, access revocation, the voided filter, restoring a payment, and non-admin denial.

## Previous Update: Configurable Free Previews and Paid Applicant Records

- Added `preview_student_profile_ids` (JSON) to vacancies to store the admin-configured number of free preview candidates; the legacy `preview_student_profile_id` remains populated as the first preview.
- Free previews are ordered by score, then profile id, and filled from the median outward while preserving previews that still qualify.
- The free preview count is an admin setting (`candidate_unlock.free_preview_limit`) with a default of 1 and a maximum of 50; setting it to 0 locks every qualified candidate.
- Admin > Settings has a dedicated "Free candidate previews" block with its own form, current-allotment summary, and `PUT /admin/settings/free-preview` endpoint, separate from unlock pricing.
- Applicant counts now appear on vacancy lists, the candidate page, dashboard cards, and the applicants header without revealing applicant details.
- Applicant profiles, status updates, generated resume, and uploaded resume downloads require a paid vacancy unlock; the applicants page shows a locked state with the count and an unlock call to action.
- Unlock now works when a vacancy has applications even if it has no qualified job matches.
- Paid applicant access persists after a vacancy is closed; candidate profile browsing still ends when the vacancy closes.
- Employer dashboard recent applications are limited to vacancies with a paid unlock, and recent vacancies show applicant count badges.
- Feature coverage includes preview limits, zero previews, preserving previews when the limit rises, locked applicant lists, applications-only unlock, and paid access after closing.

## Previous Update: Admin Billing and Collected Funds

- Added a dedicated admin billing page at `/admin/billing` with a link in the admin sidebar and the admin dashboard tools.
- The payment ledger lists every paid vacancy unlock with the vacancy, employer (linked to the account), amount, currency, paid date, and payment reference.
- Only `paid` unlocks are counted as collected funds; pending or cancelled rows are excluded from totals and the ledger.
- Added KPI cards for all-time collected funds in the platform currency, paid unlock count, current-month collections, and the current unlock price.
- Added a per-currency totals panel so payments in different currencies are never summed together.
- Added a dependency-free inline SVG line chart of collected funds by month for the last 12 months, zero-filled for months without payments.
- Chart values use the currently configured platform currency; mixed-currency payments are shown in the currency breakdown instead.
- Added search by company, vacancy title, or payment reference, plus a currency filter and pagination to the payment ledger.
- Added a reusable `paid()` scope to `VacancyUnlock`; no database migration was required because billing reads the existing `vacancy_unlocks` table.
- Feature tests cover access control, paid-only totals, grouped currency totals, 12-month zero-filled chart data, search, currency filtering, and paid-date ordering.

## Previous Update: Light Emerald Visual Redesign

- Replaced the dark UI with a light-only canvas, panel, line, and ink design system in `resources/css/app.css`.
- Added an emerald brand scale, soft card/popover/button shadows, light `color-scheme`, a subtle radial page background, and updated text selection colors.
- Refreshed shared components: buttons, cards, inputs, selects, textareas, badges, alerts, modals, tables, pagination hints, steppers, property cards, job match cards, empty states, profile completeness, and city autocomplete.
- Added a reusable `x-stat-card` dashboard KPI component with optional links, icons, and descriptions.
- Reworked the app shell with a white sticky header, emerald logo, primary navigation, grouped account menu, mobile workspace navigation, and light footer.
- Reworked auth pages into a light split-screen emerald brand panel plus clean white form area.
- Reworked the admin shell with a white sidebar and emerald active states.
- Redesigned the landing page, public job board, public housing board, job detail, and property detail pages with filter sidebars, feature cards, sticky sidebars, and emerald accents.
- Redesigned the student, employer, host, and admin dashboards around stat cards, action lists, and light data panels.
- Swept remaining role, profile, application, inquiry, vacancy, property, and admin views for dark-only text, translucent canvas panels, dark shadows, and low-contrast links.
- Preserved routes, copy, form field names, Alpine behavior, city autocomplete hooks, and existing tests.

## Previous Update: City Autocomplete

- Added admin-selectable city autocomplete at `/admin/settings` with Photon as the default and Google Places API (New) as an alternative.
- Photon remains free and keyless; the admin can override its base URL. Google requires a saved API key and a billing-enabled Google Cloud project.
- Added server-side `/location/autocomplete` and `/location/resolve` endpoints with input validation and a 60-request/minute throttle.
- Photon responses are cached for 10 minutes and deduplicated; provider failures return an empty list so manual city entry keeps working.
- Added city autocomplete to job-seeker current/preferred city, employer company, vacancy, host profile, property, and public job/housing filters.
- City fields that pair with a country field now fill the country after selection; public filters remain city-only.
- Google keys are encrypted at rest, never sent to the browser, preserved when the admin leaves the key field blank, and can be explicitly cleared.
- No coordinates, map widgets, place-ID columns, migrations, or new dependencies were added.
- Feature tests cover Photon normalization/deduplication, custom Photon URLs, provider failures, Google search/resolve, validation, rate limiting, admin access/updates, key encryption/clearing, and all city-field renderings.

## Previous Update: Admin User Management

- Added an admin user directory at `/admin/users` with search plus role, status, and shared-residence verification filters.
- Added summary cards for total accounts, job seekers, employers, shared residents, suspended accounts, and unverified shared residences.
- Added role-specific account detail pages with profile, company, vacancy, application, property, and inquiry summaries.
- Added soft suspension with a required reason and a restore action.
- Suspended users are blocked from logging in and are logged out of authenticated areas on their next request.
- Added admin shared-residence verification and revocation, including the ability for re-verification later.
- Added an admin-only suspension request, reusable suspension/restore/verification actions, and active-account middleware.
- Updated the admin dashboard, admin navigation, main navigation, and mobile navigation with user-management links.
- Admin account summaries do not expose private resume files or uploaded documents.
- Feature tests cover directory access and filters, non-admin denial, role summaries, suspension/restore, reason validation, suspended-session logout, suspended login denial, host verification/revocation, host-role requirements, and administrator protection.

## Previous Update: Employer Candidate Access and Matching Scores

- Employers now see qualified candidate counts on their vacancy list and dashboard.
- Qualified candidates use the existing match threshold of 40 or higher.
- The matcher now scores job-title similarity and normalized monthly salary as bonus components.
- Match weights: required skills 35, preferred skills 10, title 5, salary 5, study level 15, experience 15, location 10, availability 5.
- Salary is normalized to monthly; currency mismatches score 0, and a profile expectation below the vacancy range scores partial points.
- Each open vacancy shows one free representative candidate selected near the median/average of the qualified list.
- The preview is saved on the vacancy, so refreshing does not randomize it; it reselects only when that candidate no longer qualifies.
- Other qualified profiles appear as blurred locked rows without exposing candidate names; unlock reveals the full list.
- Employers can unlock the full qualified-candidate list for one vacancy through a mocked payment.
- Mock unlocks snapshot the configured price and currency, are idempotent, and stay scoped to that vacancy.
- Candidate access ends when the vacancy is closed or the deadline passes.
- Admins can set the default unlock price and currency at `/admin/settings`; existing unlocks keep their recorded amount.
- Resumes remain available only through applications, not candidate previews or unlocks.
- Feature tests cover qualified counts, average preview selection, blurred unpaid list, stable previews, unpaid access limits, ownership checks, idempotent unlock, per-vacancy scope, closed-vacancy denial, admin pricing, title/salary scoring, and validation.

## Previous Update: Expected Salary and Photo Upload

- Added separate `expected_salary_min`, `expected_salary_max`, and `expected_salary_currency` fields to student profiles.
- Student profile form now has clear “Expected salary” and “Housing budget” sections.
- Generated resume PDF now shows expected salary and no longer shows the housing budget.
- Existing job-seeker salary values were copied into the new salary fields for the local test account.
- Increased profile photo uploads from 2MB to 5MB.
- Verified a real multipart profile photo upload through the running local server; the file was saved to the public disk and served successfully.
- Added profile validation tests for salary ranges and a resume view test for salary output.

## Earlier Update: Registration Roles

- The registration page now offers Job Seeker, Employer, and Shared Residence.
- Job Seeker maps to the existing student role.
- Shared Residence maps to a new host role and creates a verified host account.
- Shared Residence users are redirected to `/host` after login.
- Registration and role-access tests cover all three options.

## Earlier Work: Phase 7

Phase 7 added student housing inquiries and host review workflows.

- `HousingInquiryStatus`: pending, reviewing, accepted, declined, withdrawn.
- `housing_inquiries` table with one inquiry per student profile per property.
- Pending inquiries can be withdrawn by students; declined/withdrawn inquiries are terminal.
- Hosts can mark inquiries as reviewing, accepted, or declined and add a response.
- Students see host responses and status changes immediately.
- Inquiry history remains available after a property is closed.
- Inquiry summaries added to student and host dashboards.
- Inquiry links added to account and mobile navigation.
- Feature tests cover submission, duplicates, validation, ownership, withdrawal, host review, dashboards, and access control.

## Verification Snapshot

| Check | Result |
| --- | --- |
| Focused admin refund tests | 6 passed, 45 assertions |
| Focused host property tests | 23 passed, 147 assertions |
| Focused public property board tests | 10 passed, 37 assertions |
| Focused applicant free preview tests | 4 passed, 49 assertions |
| Focused meeting notification tests | 16 passed, 100 assertions |
| Focused account settings tests | 5 passed, 68 assertions |
| Focused admin role management tests | 9 passed, 66 assertions |
| Focused header profile photo tests | 6 passed, 30 assertions |
| Focused bcrypt password hashing tests | 4 passed, 23 assertions |
| Focused overload handling tests | 9 passed, 53 assertions |
| Focused header notification tests | 12 passed, 42 assertions |
| Focused appointment rejection tests | 10 passed, 65 assertions |
| Focused admin page tests | 11 passed, 52 assertions |
| Focused public footer tests | 8 passed, 93 assertions |
| Focused employer-reschedule tests | 7 passed, 26 assertions |
| Focused appointment-reminder tests | 7 passed, 49 assertions |
| Focused email-verification tests | 16 passed, 70 assertions |
| Focused authentication/security tests | 12 passed, 58 assertions |
| Focused Google login tests | 9 passed, 51 assertions |
| Focused employer candidate tests | 37 passed, 173 assertions |
| Focused admin meeting request tests | 11 passed, 47 assertions |
| Focused student appointment tests | 13 passed, 71 assertions |
| Focused admin billing tests | 17 passed, 86 assertions |
| Focused admin pricing/settings tests | 11 passed, 48 assertions |
| Focused preview/applicant tests | 39 passed, 158 assertions |
| Focused city-autocomplete tests | 19 passed, 162 assertions |
| Focused admin user-management tests | 11 passed, 76 assertions |
| Focused authentication/role/admin pricing tests | 25 passed, 76 assertions |
| Focused public job board tests | 8 passed, 25 assertions |
| Focused admin property review tests | 6 passed, 51 assertions |
| Focused accommodation reservation tests | 11 passed, 65 assertions |
| Focused appointment chat tests | 6 passed, 68 assertions |
| Full PHPUnit suite | 521 passed, 2741 assertions |
| Pint | Passed |
| Blade view cache | Passed |
| Production frontend build | Passed |
| Application routes | 142 app routes (except-vendor), +3 Fortify verification routes (145 total) |

Last commands used:

```sh
composer require laravel/socialite --no-interaction
php artisan notifications:table --no-interaction
php artisan migrate --no-interaction
vendor/bin/pint <changed PHP files> --format agent
php artisan test --compact tests/Feature/AuthenticationTest.php tests/Feature/GoogleLoginTest.php tests/Feature/EmployerCandidateTest.php tests/Feature/AdminBillingTest.php tests/Feature/StudentAppointmentTest.php tests/Feature/EmailVerificationTest.php tests/Feature/AppointmentReminderTest.php tests/Feature/EmployerRescheduleTest.php
php artisan test --compact
npm run build
php artisan view:clear
php artisan view:cache
php artisan route:list --except-vendor
php artisan make:controller ContactController --no-interaction
php artisan make:request Contact/StoreContactMessageRequest --no-interaction
php artisan make:mail ContactMessageMail --markdown=emails.contact-message --no-interaction
php artisan make:test PublicFooterTest --phpunit --no-interaction
vendor/bin/pint app/Http/Controllers/ContactController.php app/Http/Requests/Contact/StoreContactMessageRequest.php app/Mail/ContactMessageMail.php app/Providers/AppServiceProvider.php config/livwork.php routes/web.php tests/Feature/PublicFooterTest.php --format agent
php artisan test --compact tests/Feature/PublicFooterTest.php
php artisan test --compact
composer require mews/purifier --no-interaction
npm install tinymce
node scripts/copy-tinymce-skins.mjs
php artisan vendor:publish --provider="Mews\Purifier\PurifierServiceProvider" --no-interaction
php artisan make:model Page --migration --factory --no-interaction
php artisan make:controller Admin/PageController --resource --no-interaction
php artisan make:controller PageController --no-interaction
php artisan make:request Admin/SavePageRequest --no-interaction
php artisan make:class Services/Pages/PageContentSanitizer --no-interaction
php artisan make:test AdminPageTest --phpunit --no-interaction
php artisan make:enum PageStatus --no-interaction
php artisan migrate --no-interaction
php artisan test --compact tests/Feature/AdminPageTest.php
php artisan test --compact
php artisan make:notification AppointmentRejectedNotification --no-interaction
php artisan make:test AppointmentRejectionTest --phpunit --no-interaction
vendor/bin/pint app/Http/Controllers/Student/AppointmentController.php app/Http/Controllers/Admin/MeetingRequestController.php app/Notifications/AppointmentRejectedNotification.php routes/student.php tests/Feature/AppointmentRejectionTest.php --format agent
php artisan test --compact tests/Feature/AppointmentRejectionTest.php tests/Feature/StudentAppointmentTest.php tests/Feature/AdminMeetingRequestTest.php tests/Feature/AppointmentReminderTest.php tests/Feature/EmployerRescheduleTest.php
php artisan test --compact
php artisan make:class Services/Notifications/NotificationPresenter --no-interaction
php artisan make:controller NotificationController --no-interaction
php artisan make:test HeaderNotificationsTest --phpunit --no-interaction
vendor/bin/pint app/Providers/AppServiceProvider.php app/Services/Notifications/NotificationPresenter.php app/Http/Controllers/NotificationController.php routes/web.php tests/Feature/HeaderNotificationsTest.php --format agent
php artisan test --compact tests/Feature/HeaderNotificationsTest.php
php artisan test --compact
php artisan make:migration add_avatar_path_to_host_profiles_table --table=host_profiles --no-interaction
php artisan make:class Actions/Host/UploadHostProfilePhoto --no-interaction
php artisan make:controller Host/ProfilePhotoController --no-interaction
php artisan make:request Host/StoreHostProfilePhotoRequest --no-interaction
php artisan make:test HeaderProfilePhotoTest --phpunit --no-interaction
php artisan migrate --no-interaction
vendor/bin/pint app/Models/User.php app/Models/HostProfile.php app/Actions/Host/UploadHostProfilePhoto.php app/Http/Controllers/Host/ProfilePhotoController.php app/Http/Requests/Host/StoreHostProfilePhotoRequest.php database/migrations/2026_12_11_140829_add_avatar_path_to_host_profiles_table.php tests/Feature/HeaderProfilePhotoTest.php --format agent
php artisan test --compact tests/Feature/HeaderProfilePhotoTest.php
php artisan test --compact
php artisan vendor:publish --tag=hashing --no-interaction (no publishable resources in Laravel 13; config/hashing.php created from the framework config with the driver pinned to bcrypt)
php artisan make:test PasswordHashingTest --phpunit --no-interaction
vendor/bin/pint config/hashing.php tests/Feature/PasswordHashingTest.php --format agent
php artisan test --compact tests/Feature/PasswordHashingTest.php tests/Feature/AuthenticationTest.php tests/Feature/EmailVerificationTest.php tests/Feature/GoogleLoginTest.php
php artisan test --compact
npm run build
php artisan view:clear
php artisan view:cache
php artisan make:middleware AdmissionControl --no-interaction
php artisan make:config admission --no-interaction
php artisan make:migration add_performance_indexes --no-interaction
php artisan migrate --no-interaction
php artisan make:test OverloadHandlingTest --phpunit --no-interaction
vendor/bin/pint app/Http/Middleware/AdmissionControl.php app/Notifications/AppointmentReminderNotification.php app/Notifications/AppointmentRescheduledNotification.php app/Notifications/AppointmentRejectedNotification.php app/Notifications/MeetingAppointmentRequestedNotification.php app/Jobs/RefreshStudentJobMatches.php app/Jobs/RefreshVacancyJobMatches.php app/Providers/AppServiceProvider.php app/Providers/FortifyServiceProvider.php app/Http/Controllers/Admin/DashboardController.php bootstrap/app.php config/admission.php database/migrations/2026_12_12_104853_add_performance_indexes.php tests/Feature/OverloadHandlingTest.php --format agent
php artisan test --compact tests/Feature/OverloadHandlingTest.php tests/Feature/StudentAppointmentTest.php tests/Feature/AppointmentRejectionTest.php tests/Feature/AdminMeetingRequestTest.php tests/Feature/AppointmentReminderTest.php tests/Feature/EmployerRescheduleTest.php
php artisan test --compact
npm run build
php artisan view:clear
php artisan view:cache
php artisan make:class Actions/Admin/RefundAppointmentPayment --no-interaction
php artisan make:controller Admin/RefundController --no-interaction
php artisan make:test AdminRefundTest --phpunit --no-interaction
vendor/bin/pint app/Actions/Admin/RefundAppointmentPayment.php app/Http/Controllers/Admin/RefundController.php app/Http/Controllers/Admin/BillingController.php app/Models/AppointmentPayment.php routes/admin.php tests/Feature/AdminRefundTest.php --format agent
php artisan test --compact tests/Feature/AdminRefundTest.php tests/Feature/AdminBillingTest.php
php artisan test --compact
npm run build
php artisan view:clear
php artisan view:cache
php artisan route:list --name=refunds --except-vendor
php artisan make:notification AppointmentScheduledNotification --no-interaction
vendor/bin/pint app/Notifications/AppointmentScheduledNotification.php app/Http/Controllers/Student/AppointmentController.php app/Services/Notifications/NotificationPresenter.php tests/Feature/StudentAppointmentTest.php tests/Feature/HeaderNotificationsTest.php tests/Feature/OverloadHandlingTest.php --format agent
php artisan test --compact tests/Feature/StudentAppointmentTest.php tests/Feature/HeaderNotificationsTest.php tests/Feature/OverloadHandlingTest.php tests/Feature/AppointmentRejectionTest.php
php artisan test --compact
npm run build
php artisan view:clear
php artisan view:cache
php artisan make:migration add_area_dimension_and_google_maps_url_to_properties_table --table=properties --no-interaction
php artisan migrate --no-interaction
vendor/bin/pint app/Models/Property.php app/Http/Requests/Host/SavePropertyRequest.php database/factories/PropertyFactory.php database/migrations/2026_12_13_092418_add_area_dimension_and_google_maps_url_to_properties_table.php tests/Feature/HostPropertyTest.php --format agent
php artisan test --compact tests/Feature/HostPropertyTest.php tests/Feature/StudentHousingInquiryTest.php tests/Feature/HostHousingInquiryTest.php
php artisan test --compact
npm run build
php artisan view:clear
php artisan view:cache
php artisan make:class Actions/Employer/SelectVacancyPreviewApplicant --no-interaction
php artisan make:migration add_preview_applicant_fields_to_vacancies_table --table=vacancies --no-interaction
php artisan migrate --no-interaction
php artisan make:test ApplicantFreePreviewTest --phpunit --no-interaction
vendor/bin/pint app/Actions/Employer/SelectVacancyPreviewApplicant.php app/Http/Controllers/Admin/SettingsController.php app/Http/Controllers/Employer/ApplicationController.php app/Http/Controllers/Employer/CandidateController.php app/Models/Vacancy.php app/Services/CandidateAccess/CandidateUnlockPricing.php tests/Feature/ApplicantFreePreviewTest.php tests/Feature/EmployerApplicationTest.php --format agent
php artisan test --compact tests/Feature/ApplicantFreePreviewTest.php tests/Feature/EmployerApplicationTest.php tests/Feature/EmployerCandidateTest.php
php artisan test --compact
npm run build
php artisan view:clear
php artisan view:cache
vendor/bin/pint app/Http/Controllers/Employer/VacancyController.php tests/Feature/EmployerCandidateTest.php --format agent
php artisan test --compact tests/Feature/EmployerCandidateTest.php tests/Feature/EmployerVacancyTest.php
php artisan test --compact
npm run build
php artisan view:clear
php artisan view:cache
php artisan make:notification MeetingRequestSubmittedNotification --no-interaction
php artisan make:notification MeetingRequestStatusNotification --no-interaction
php artisan make:notification InterviewStatusUpdatedNotification --no-interaction
php artisan make:notification AppointmentRefundedNotification --no-interaction
php artisan make:test MeetingNotificationsTest --phpunit --no-interaction
vendor/bin/pint app/Notifications/MeetingRequestSubmittedNotification.php app/Notifications/MeetingRequestStatusNotification.php app/Notifications/InterviewStatusUpdatedNotification.php app/Notifications/AppointmentRefundedNotification.php app/Notifications/AppointmentScheduledNotification.php app/Http/Controllers/Admin/MeetingRequestController.php app/Http/Controllers/Employer/CandidateController.php app/Http/Controllers/Student/AppointmentController.php app/Actions/Admin/RefundAppointmentPayment.php app/Services/Notifications/NotificationPresenter.php tests/Feature/MeetingNotificationsTest.php --format agent
php artisan test --compact tests/Feature/MeetingNotificationsTest.php
php artisan test --compact
npm run build
php artisan view:clear
php artisan view:cache
php artisan make:controller AccountSettingsController --invokable --no-interaction
php artisan make:class Responses/PasswordUpdateResponse --no-interaction
php artisan make:test AccountSettingsTest --phpunit --no-interaction
vendor/bin/pint app/Http/Controllers/AccountSettingsController.php app/Responses/PasswordUpdateResponse.php app/Providers/FortifyServiceProvider.php app/Actions/Fortify/UpdateUserPassword.php app/Models/User.php routes/web.php tests/Feature/AccountSettingsTest.php --format agent
php artisan test --compact tests/Feature/AccountSettingsTest.php tests/Feature/PasswordHashingTest.php tests/Feature/GoogleLoginTest.php tests/Feature/AuthenticationTest.php
php artisan test --compact
npm run build
php artisan view:clear
php artisan view:cache
php artisan make:enum AdminSegment --no-interaction
php artisan make:model AdminRole --migration --factory --no-interaction
php artisan make:migration add_staff_role_id_to_users_table --table=users --no-interaction
php artisan make:middleware EnsureAdminSegmentAccess --no-interaction
php artisan make:controller Admin/RoleManagementController --no-interaction
php artisan make:request Admin/SaveAdminRoleRequest --no-interaction
php artisan make:request Admin/CreateStaffUserRequest --no-interaction
php artisan make:test AdminRoleManagementTest --phpunit --no-interaction
php artisan migrate --no-interaction
vendor/bin/pint --dirty --format agent
php artisan test --compact tests/Feature/AdminRoleManagementTest.php
php artisan test --compact
npm run build
php artisan view:clear
php artisan view:cache
php artisan test --compact tests/Feature/AdminRoleManagementTest.php
php artisan test --compact
npm run build
php artisan view:clear
php artisan view:cache
php artisan make:class Services/Payments/AccommodationReservePricing --no-interaction
php artisan make:request Admin/UpdateAccommodationReserveRequest --no-interaction
vendor/bin/pint app/Services/Payments/AccommodationReservePricing.php app/Http/Requests/Admin/UpdateAccommodationReserveRequest.php app/Http/Controllers/Admin/SettingsController.php config/livwork.php tests/Feature/AdminCandidatePricingTest.php --format agent
php artisan test --compact tests/Feature/AdminCandidatePricingTest.php
php artisan test --compact
npm run build
php artisan view:clear
php artisan view:cache
vendor/bin/pint tests/Feature/PublicPropertyBoardTest.php --format agent
php artisan test --compact tests/Feature/PublicPropertyBoardTest.php tests/Feature/HostPropertyTest.php
php artisan test --compact
php artisan make:notification HousingInquiryReceivedNotification --no-interaction
php artisan make:notification HousingInquiryStatusUpdatedNotification --no-interaction
vendor/bin/pint app/Notifications/HousingInquiryReceivedNotification.php app/Notifications/HousingInquiryStatusUpdatedNotification.php app/Http/Controllers/Student/HousingInquiryController.php app/Http/Controllers/Host/HousingInquiryController.php app/Services/Notifications/NotificationPresenter.php tests/Feature/StudentHousingInquiryTest.php tests/Feature/HostHousingInquiryTest.php --format agent
php artisan test --compact tests/Feature/StudentHousingInquiryTest.php tests/Feature/HostHousingInquiryTest.php tests/Feature/HeaderNotificationsTest.php
php artisan test --compact
npm run build
php artisan view:clear
php artisan view:cache
php artisan make:notification CandidateShortlistedNotification --no-interaction
vendor/bin/pint app/Notifications/CandidateShortlistedNotification.php app/Actions/Employer/ToggleCandidateShortlist.php tests/Feature/MeetingNotificationsTest.php --format agent
php artisan test --compact tests/Feature/MeetingNotificationsTest.php
php artisan test --compact tests/Feature/EmployerCandidateTest.php tests/Feature/ApplicantFreePreviewTest.php tests/Feature/HeaderNotificationsTest.php tests/Feature/AdminRoleManagementTest.php tests/Feature/EmployerApplicationTest.php tests/Feature/AdminMeetingRequestTest.php
php artisan test --compact
php artisan make:notification MeetingAppointmentRequestedMailNotification --no-interaction
vendor/bin/pint app/Notifications/MeetingAppointmentRequestedMailNotification.php app/Http/Controllers/Admin/MeetingRequestController.php tests/Feature/MeetingNotificationsTest.php tests/Feature/OverloadHandlingTest.php --format agent
php artisan test --compact tests/Feature/MeetingNotificationsTest.php tests/Feature/AdminMeetingRequestTest.php tests/Feature/OverloadHandlingTest.php tests/Feature/HeaderNotificationsTest.php tests/Feature/StudentAppointmentTest.php
php artisan test --compact
php artisan make:notification AppointmentScheduledMailNotification --no-interaction
vendor/bin/pint app/Notifications/AppointmentScheduledNotification.php app/Notifications/AppointmentScheduledMailNotification.php app/Http/Controllers/Student/AppointmentController.php tests/Feature/StudentAppointmentTest.php tests/Feature/MeetingNotificationsTest.php tests/Feature/OverloadHandlingTest.php --format agent
php artisan test --compact tests/Feature/MeetingNotificationsTest.php tests/Feature/StudentAppointmentTest.php tests/Feature/OverloadHandlingTest.php tests/Feature/HeaderNotificationsTest.php
php artisan test --compact
vendor/bin/pint app/Models/JobMatch.php app/Actions/Employer/ToggleCandidateShortlist.php app/Http/Controllers/Employer/CandidateController.php app/Http/Controllers/Employer/ApplicationController.php tests/Feature/EmployerCandidateTest.php tests/Feature/ApplicantFreePreviewTest.php --format agent
php artisan test --compact tests/Feature/EmployerCandidateTest.php tests/Feature/ApplicantFreePreviewTest.php
npm run build
php artisan view:clear
php artisan view:cache
php artisan test --compact
vendor/bin/pint tests/Feature/HostPropertyTest.php --format agent
php artisan test --compact tests/Feature/HostPropertyTest.php
npm run build
php artisan view:clear
php artisan view:cache
php artisan test --compact
php artisan make:enum AccommodationCategory --no-interaction
php artisan make:enum FurnishingStatus --no-interaction
php artisan make:enum SpaceArrangement --no-interaction
php artisan make:enum CancellationPolicy --no-interaction
php artisan make:model PropertySubmissionHistory --migration --factory --no-interaction
php artisan make:migration add_housing_enrichment_fields_to_properties_table --table=properties --no-interaction
php artisan migrate --no-interaction
php artisan make:class Services/Housing/ListingCompleteness --no-interaction
php artisan make:class Actions/Host/SubmitPropertyForReview --no-interaction
php artisan make:class Actions/Host/SetPropertyCoverImage --no-interaction
php artisan make:class Actions/Admin/ReviewProperty --no-interaction
php artisan make:controller Admin/PropertyController --no-interaction
php artisan make:test AdminPropertyReviewTest --phpunit --no-interaction
vendor/bin/pint --dirty --format agent
php artisan test --compact tests/Feature/HostPropertyTest.php tests/Feature/AdminPropertyReviewTest.php
npm run build
php artisan view:clear
php artisan view:cache
php artisan test --compact
php artisan make:enum AccommodationReservationStatus --no-interaction
php artisan make:model AccommodationReservation --migration --factory --no-interaction
php artisan make:class Services/Housing/AccommodationAvailability --no-interaction
php artisan make:class Actions/Student/CreateAccommodationReservation --no-interaction
php artisan make:class Actions/Host/ConfirmAccommodationReservation --no-interaction
php artisan make:class Actions/Host/DeclineAccommodationReservation --no-interaction
php artisan make:class Actions/Student/CancelAccommodationReservation --no-interaction
php artisan make:request Student/StoreAccommodationReservationRequest --no-interaction
php artisan make:controller Student/AccommodationReservationController --no-interaction
php artisan make:controller Host/AccommodationReservationController --no-interaction
php artisan make:notification AccommodationReservationRequestedNotification --no-interaction
php artisan make:notification AccommodationReservationConfirmedNotification --no-interaction
php artisan make:notification AccommodationReservationDeclinedNotification --no-interaction
php artisan make:notification AccommodationReservationCancelledNotification --no-interaction
php artisan make:test AccommodationReservationTest --phpunit --no-interaction
php artisan migrate --no-interaction
vendor/bin/pint --dirty --format agent
php artisan test --compact tests/Feature/AccommodationReservationTest.php tests/Feature/HostPropertyTest.php tests/Feature/AdminPropertyReviewTest.php tests/Feature/PublicPropertyBoardTest.php tests/Feature/StudentHousingInquiryTest.php tests/Feature/HostHousingInquiryTest.php tests/Feature/HeaderNotificationsTest.php
npm run build
php artisan view:clear
php artisan view:cache
php artisan make:model AppointmentMessage --migration --factory --no-interaction
php artisan make:notification AppointmentMessageReceivedNotification --no-interaction
php artisan make:request Employer/StoreAppointmentMessageRequest --no-interaction
php artisan make:request Student/StoreAppointmentMessageRequest --no-interaction
php artisan make:test AppointmentChatTest --phpunit --no-interaction
php artisan migrate --no-interaction
vendor/bin/pint --dirty --format agent
php artisan test --compact tests/Feature/AppointmentChatTest.php
php artisan test --compact tests/Feature/AppointmentChatTest.php tests/Feature/EmployerCandidateTest.php tests/Feature/ApplicantFreePreviewTest.php tests/Feature/StudentAppointmentTest.php tests/Feature/EmployerRescheduleTest.php tests/Feature/HeaderNotificationsTest.php tests/Feature/OverloadHandlingTest.php
php artisan test --compact tests/Feature/AppointmentChatTest.php
npm run build
php artisan view:clear
php artisan view:cache
php artisan test --compact
```

## Not Yet Built / Deferred

- Production server provisioning for the overload protections (Redis session/cache/queue stores, PHP-FPM pool sizing vs. MariaDB connections, `ADMISSION_MAX_CONCURRENT` tuning, Supervisor/systemd `queue:work`, `schedule:run` cron) — implemented in app config/code and documented above, must be applied on the deployment host. Admission counts are approximate for hard-killed requests (counter TTL backstop).
- CMS rich-text image uploads and page revisions/history (the editor currently inserts images by URL only).
- Production SMTP configuration for verification/password mails and the public contact form (local dev uses the `log` mailer).
- Saved and shortlisted homes.
- Booking/lease agreements or rent payments (the Stage 3 protection-deposit flow is implemented: pay at request on eligible listings, platform-held, USD 150 owner release after confirmed arrival, remainder refunded — payout itself is a manual external transfer confirmed by an admin; full rent escrow and automated payouts remain future work). Inquiries remain non-binding.
- Employer candidate unlocks now run through real PayPal/Fonepay checkout when a gateway is configured (pending → server-side capture/inquiry → paid; webhooks confirm idempotently). The instant mock remains only when no gateway is configured and demo payments are allowed; live credentials/URLs are host provisioning.
- Automatic refund triggers from employer decisions; refunds are currently admin-triggered per payment (PayPal capture refunds run through the gateway in sandbox/live when configured; Fonepay refunds require an explicit admin external confirmation; demo refunds are bookkeeping references).
- A full notifications history page (the header bell shows only the latest 10 unread; older/read notifications are reachable only in context).
- Email reminders by mail (appointment reminders are in-app database notifications; mail needs production SMTP first).
- Mail companions for the remaining reservation notifications (requested / confirmed / declined / payment-updated are bell-only; cancellations and rejections already email), email companions for the interview chat notifications (bell-only), and an automated payout rail for the USD 150 owner release (currently an admin-confirmed external transfer).
- Billing exports and invoice generation for vacancy payments.
- Semantic or TF-IDF job matching.
- Map-based city selection, stored coordinates, or distance search (a pasted Google Maps link per housing listing is supported).
- Free-vs-Pro matching limits.
- Two-factor authentication and passkeys.
- Facebook social login (Google shipped first; Facebook needs Meta app review for email access).
- Admin role changes (custom staff roles with segment access shipped; changing a user's primary account category, account deletion, and destructive moderation actions are still not built).
- Next product phase: to be confirmed.

## Key Entry Points

| Area | Path |
| --- | --- |
| Public job board | `/jobs` |
| CMS public page | `/pages/{slug}` |
| Admin pages CMS | `/admin/pages` |
| About LivWork | `/about` |
| Contact | `/contact` |
| Public housing board | `/housing` |
| Student dashboard | `/student` |
| Student applications | `/student/applications` |
| Student pending appointments | `/student/appointments` |
| Student scheduled interviews | `/student/appointments/scheduled` |
| Student interview chat | `/student/appointments/payments/{payment}/chat` |
| Student interview chat messages | `POST /student/appointments/payments/{payment}/messages` |
| Reject a pending appointment | `PATCH /student/appointments/{notification}/reject` |
| Notification bell actions | `POST /notifications/{notification}/read`, `POST /notifications/read-all` |
| Social category onboarding | `/onboarding/role` |
| Account settings (password change) | `/account/settings` |
| Admin Role Management | `/admin/role-management/roles` |
| Admin Staff Management | `/admin/role-management/staff` |
| Student housing inquiries | `/student/housing-inquiries` |
| Employer dashboard | `/employer` |
| Employer vacancies | `/employer/vacancies` |
| Employer qualified candidates | `/employer/vacancies/{vacancy}/candidates` |
| Employer shortlisted candidates | `/employer/vacancies/{vacancy}/candidates?tab=shortlisted` |
| Employer scheduled candidates | `/employer/vacancies/{vacancy}/candidates?tab=scheduled` |
| Employer interview chat | `/employer/appointments/{payment}/chat` |
| Employer interview chat messages | `POST /employer/appointments/{payment}/messages` |
| Host dashboard | `/host` |
| Host profile (incl. photo) | `/host/profile` |
| Host profile photo upload/remove | `POST/DELETE /host/profile/photo` |
| Host properties | `/host/properties` |
| Host listing preview (owner-only) | `/host/properties/{property}/preview` |
| Host submit listing for review | `PATCH /host/properties/{property}/submit-review` |
| Payment webhooks (server-side confirmation) | `POST /payments/webhooks/paypal`, `POST /payments/webhooks/fonepay` |
| Employer unlock checkout return/cancel | `GET /employer/vacancies/{vacancy}/candidates/unlock/return/{gateway}` |
| Admin housing review queue | `/admin/properties` |
| Admin listing review | `/admin/properties/{property}` (approve/reject/request-changes/suspend/reactivate) |
| Student accommodation reservations | `/student/accommodation-reservations` |
| Student reservation arrive / report problem / cancellation confirm-reject | `POST /student/accommodation-reservations/{reservation}/arrive`, `…/mismatch`, `…/cancellation-confirm`, `…/cancellation-reject` |
| Host accommodation reservations | `/host/reservations` |
| Host request reservation cancellation (with reason) | `POST /host/reservations/{reservation}/cancellation-request` |
| Admin reservation payments (release/refund queue) | `/admin/accommodation-payments` |
| Admin cancellation requests (owner-requested cancellations) | `/admin/reservation-cancellations` |
| Host inquiries | `/host/inquiries` |
| Admin dashboard | `/admin` |
| Admin users | `/admin/users` |
| Admin billing | `/admin/billing` |
| Admin refunds (Pending) | `/admin/refunds?segment=pending` |
| Admin refunds (Refunded) | `/admin/refunds?segment=refunded` |
| Admin vacancy payments | `/admin/billing?segment=vacancy` |
| Admin job seeker payments | `/admin/billing?segment=jobseeker` |
| Admin meeting requests | `/admin/meeting-requests` |
| Admin Google Login settings | `/admin/services/google-login` |
| Admin appointment candidates | `/admin/meeting-requests/{meetingRequest}` |
| Admin settings | `/admin/settings` |
| Health check (exempt from admission control) | `/up` |
| Admission control settings | `config/admission.php` (`ADMISSION_*` env) |
| Busy / rate-limit wait pages | `resources/views/errors/429.blade.php`, `503.blade.php`; static fallback `public/503.html` |

## Update Instructions

After completing a phase or significant fix, update this file:

1. Change `Last updated`.
2. Update `Current status` and the phase table.
3. Add or revise the `Latest Work` section.
4. Refresh the verification snapshot with current test/build results.
5. Update deferred items and the next phase.
6. Keep detailed decisions and command history in `PROGRESS.md`.
