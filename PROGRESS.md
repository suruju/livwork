# LivWork Progress

## Phase 1: Foundation, Authentication, Roles, and Shared UI

Status: Complete

### What was built

- Scaffolded Laravel 13 with the Laravel installer skeleton.
- Installed and configured Laravel Fortify with custom Blade authentication views.
- Added Alpine.js for small UI interactions.
- Installed Laravel Boost and generated project guidelines, skills, and MCP configuration.
- Added `App\Enums\UserRole` with Admin, Employer, and Student roles (Host added after Phase 7).
- Added `role`, `is_host`, and `host_verified_at` to users.
- Added role middleware and verified-host middleware.
- Added role-specific dashboards:
  - `/admin`
  - `/employer`
  - `/student`
  - `/host`
- Added `/home` redirect based on the signed-in user's role.
- Added a custom dark Tailwind theme and reusable Blade components.
- Added an admin seeder driven by `LivWork_ADMIN_*` environment values.
- Added feature tests for authentication, role access, host access, and admin seeding.

### Authentication decisions

- Fortify is used as the auth backend with custom Blade views.
- Admin accounts are seeded, not self-registered.
- Self-registration supports Job Seeker (student), Employer, and Shared Residence (host). See the post-Phase 7 update.
- Host access requires the verified host capability (`is_host` + `host_verified_at`). Shared Residence registration creates a verified host account.
- Two-factor authentication and passkeys are disabled for Phase 1.

### Database decisions

- Application database: MySQL-compatible MariaDB via XAMPP (`10.4.32-MariaDB`).
- Local app database: `LivWork`.
- Test database: `LivWork_test`.
- PHPUnit runs against MySQL using a separate test database.
- SQLite is no longer used by the application or test suite.

### Frontend decisions

- Blade + Tailwind CSS v4 via Vite.
- Alpine.js is used only for small interactions such as menus and modals.
- Dark theme only.
- Tailwind tokens are defined in `resources/css/app.css` with `@theme`.
- No `tailwind.config.js`.
- Shared components live in `resources/views/components`.
- Shared layouts live in `resources/views/components/layouts`.

### Components created

- `x-button`
- `x-input`
- `x-select`
- `x-textarea`
- `x-card`
- `x-badge`
- `x-alert`
- `x-modal`
- `x-table`
- `x-pagination`
- `x-empty-state`
- `x-stepper`
- `x-layouts.app`
- `x-layouts.auth`
- `x-layouts.admin`

### Commands run

```sh
composer create-project laravel/laravel . "13.*" --prefer-dist --no-interaction
composer require laravel/fortify --no-interaction
composer require laravel/boost --dev --no-interaction
php artisan boost:install --guidelines --skills --mcp --no-interaction
php artisan fortify:install --no-interaction
npm install --ignore-scripts
npm install alpinejs --ignore-scripts
php artisan migrate:fresh --seed --no-interaction
npm run build
php artisan test --compact
vendor/bin/pint --format agent
```

### Verification

- `php artisan test --compact`: 22 tests passed, 51 assertions.
- `vendor/bin/pint --format agent`: passed.
- `npm run build`: passed.
- Local admin seeded from `.env` using `LivWork_ADMIN_EMAIL` and `LivWork_ADMIN_PASSWORD`.

### Notes

- The admin password is stored only in the local `.env`; do not commit it.
- Set `LivWork_ADMIN_PASSWORD` before seeding in any new environment.
- Use `vacancies` rather than `jobs` for job postings in Phase 3 to avoid colliding with Laravel's queue `jobs` table.
- Employer, Student, and Host dashboards are Phase 1 placeholders; their feature flows start in later phases.

### Next phase

Phase 2: student profile, resume builder, uploads, profile completeness, and resume PDF export.

## Phase 2: Student Profile, Resume Builder, Uploads, and PDF Export

Status: Complete

### What was built

- Added `App\Enums\StudyLevel` for language, foundation, bachelor, master, doctorate, and other study levels.
- Added student profile, work experience, education, and skill tables/models/factories.
- Added `User::studentProfile()` and `User::studentProfileOrCreate()`.
- Added a profile builder at `/student/profile`.
- Added work experience, education, and skill CRUD from the profile page.
- Added profile photo uploads using the public disk.
- Added uploaded resume storage using the private local disk.
- Added generated resume PDF downloads using DOMPDF.
- Added profile completeness scoring and a shared `x-profile-completeness` card.
- Added student dashboard profile strength and missing-profile-step guidance.
- Added Phase 2 student routes and navigation links.

### Database decisions

- `student_profiles` stores student-facing profile details, links, budget, currency, photo path, and resume path.
- `student_experiences` stores work experience entries with current-role dates.
- `student_educations` stores education entries with current-study dates.
- `student_skills` stores unique named skills per student profile.
- Profile photos use `storage/app/public/student-photos`.
- Uploaded resumes use `storage/app/private/student-resumes`.
- Generated resume PDFs are rendered on demand and are not persisted.

### Profile completeness

- Headline: 10%.
- Summary: 10%.
- Phone, nationality, city, and country: 10%.
- Arrival date and preferred city: 10%.
- Study level, institution, field of study, and graduation date: 15%.
- At least one education entry: 10%.
- At least one work experience entry: 10%.
- At least three skills: 15%.
- Profile photo: 5%.
- Uploaded resume: 5%.

### Commands run

```sh
composer require barryvdh/laravel-dompdf --no-interaction
php artisan migrate --no-interaction
php artisan route:list --path=student
php artisan view:cache
php artisan view:clear
php artisan test --compact tests/Feature/StudentProfileTest.php tests/Feature/StudentProfileCompletenessTest.php tests/Feature/StudentProfileAssetsTest.php tests/Feature/StudentProfileSectionsTest.php
php artisan test --compact
vendor/bin/pint --format agent
npm run build
php artisan storage:link --no-interaction
```

### Verification

- `php artisan test --compact`: 57 tests passed, 171 assertions.
- Focused Phase 2 test run before the final escaping test: 33 tests passed, 111 assertions.
- `php artisan test --compact tests/Feature/StudentProfileTest.php`: 8 tests passed, 29 assertions.
- `php artisan route:list --path=student`: 18 student routes.
- `php artisan view:cache`: passed.
- `vendor/bin/pint --format agent`: passed.
- `npm run build`: passed.
- `php artisan storage:link --no-interaction`: linked `public/storage` to `storage/app/public`.

### Notes

- DOMPDF was installed with user approval for server-generated resume PDFs.
- The generated PDF is the canonical resume export; an uploaded PDF is retained separately for students who already have one.
- Uploaded resumes are private and require an authenticated owner to download.
- Profile photos require the storage symlink in local and deployed environments.
- Student dashboard still shows placeholder matched roles and housing shortlists for future phases.

### Next phase

Phase 3: employer job vacancies, using the `vacancies` table name and matching-ready schema.

## Phase 3: Employer Companies and Job Vacancies

Status: Complete

### What was built

- Added one company profile per employer.
- Added employer company profile editing at `/employer/company`.
- Added employer vacancy management at `/employer/vacancies`.
- Added vacancy create, edit, publish, close/reopen, and delete flows.
- Added a public job board at `/jobs`.
- Added public vacancy detail pages at `/jobs/{vacancy}`.
- Added job board search by keyword and filters for city, employment type, and workplace type.
- Added external application links for employers that already have a careers page.
- Added vacancy status handling: draft, published, and closed.
- Added automatic unique vacancy slugs.
- Added vacancy salary display helpers.
- Updated employer dashboard with live vacancy counts and recent roles.
- Added employer/public navigation links and a student "Browse jobs" button.

### Database decisions

- `companies` stores one employer-owned company profile per user.
- `vacancies` belongs to a company and stores role details, location, salary, working pattern, deadline, positions, matching signals, status, and publication/closure timestamps.
- `vacancies` is the job posting table to avoid colliding with Laravel's queue `jobs` table.
- Matching-ready fields:
  - `required_skills`
  - `preferred_skills`
  - `min_study_level`
  - `experience_level`
  - `employment_type`
  - `workplace_type`
  - `hours_per_week`
  - `start_date`
  - `application_deadline`
- `required_skills` and `preferred_skills` are JSON arrays normalized from comma-separated form input.
- Public job board visibility is constrained by the `open` scope: published status and no passed deadline.
- Vacancy route keys use `slug` for stable public URLs.

### Commands run

```sh
php artisan make:enum EmploymentType
php artisan make:enum WorkplaceType
php artisan make:enum SalaryPeriod
php artisan make:enum ExperienceLevel
php artisan make:enum VacancyStatus
php artisan make:model Company -mf
php artisan make:model Vacancy -mf
php artisan make:controller Employer/CompanyController
php artisan make:controller Employer/VacancyController
php artisan make:controller JobBoardController
php artisan make:request Employer/SaveCompanyRequest
php artisan make:request Employer/SaveVacancyRequest
php artisan make:class Actions/Employer/CreateVacancy
php artisan make:class Actions/Employer/UpdateVacancy
php artisan make:class Actions/Employer/PublishVacancy
php artisan make:class Actions/Employer/CloseVacancy
php artisan make:test --phpunit EmployerCompanyTest
php artisan make:test --phpunit EmployerVacancyTest
php artisan make:test --phpunit PublicJobBoardTest
php artisan migrate --no-interaction
php artisan route:list --path=employer
php artisan route:list --path=jobs
php artisan view:cache
php artisan test --compact tests/Feature/EmployerCompanyTest.php tests/Feature/EmployerVacancyTest.php tests/Feature/PublicJobBoardTest.php
php artisan test --compact tests/Feature/EmployerVacancyTest.php
php artisan test --compact
vendor/bin/pint --format agent
npm run build
```

### Verification

- Focused Phase 3 test run: 22 tests passed, 72 assertions.
- `php artisan test --compact tests/Feature/EmployerVacancyTest.php`: 12 tests passed, 40 assertions.
- `php artisan test --compact`: 81 tests passed, 249 assertions.
- `php artisan route:list --path=employer`: 11 employer routes.
- `php artisan route:list --path=jobs`: 2 public job board routes.
- `php artisan view:cache`: passed.
- `vendor/bin/pint --format agent`: passed.
- `npm run build`: passed.

### Notes

- Vacancies are created as drafts first; employers publish them explicitly.
- Published vacancies with a passed application deadline are hidden from the public job board and return 404 on detail pages.
- In-app applications are not part of Phase 3. Employers can add an external application URL.
- The public job board is available to guests and authenticated users.
- Student job matching is still a later phase; the new matching fields are stored now so scoring can be added without another schema rewrite.

### Next phase

Phase 4: student applications to vacancies, employer applicant review, and shortlisting.

## Phase 4: Student Applications, Applicant Review, and Shortlisting

Status: Complete

### What was built

- Added `App\Enums\ApplicationStatus` with submitted, reviewed, shortlisted, rejected, and withdrawn states.
- Added an `Application` model, factory, migration, and relationships through vacancies, companies, and student profiles.
- Added student applications to open vacancies with an optional cover letter.
- Added student application list and detail pages at `/student/applications`.
- Added an apply form to public vacancy detail pages, with sign-in/register calls to action for guests.
- Added duplicate application protection and in-app withdrawal.
- Added employer applicant lists at `/employer/vacancies/{vacancy}/applicants`.
- Added employer applicant review pages with student profile, experience, education, and skills.
- Added employer status updates for reviewed, shortlisted, and rejected outcomes.
- Added employer downloads for generated resume PDFs and uploaded resumes.
- Added application counts and recent applicants to the student and employer dashboards.
- Added applicant counts and links to employer vacancy cards.
- Added student application navigation links.

### Database decisions

- `applications` belongs to one vacancy and one student profile.
- A unique `(vacancy_id, student_profile_id)` constraint allows only one application per student per vacancy.
- `status` is a string-backed enum column with submitted as the default.
- `cover_letter` is optional and limited to 4,000 characters.
- `status_updated_at` records the last status change.
- Applications are indexed by student profile and status, and by vacancy and status.
- Deleting a vacancy or student profile cascades to its applications.

### Workflow decisions

- In-app applications coexist with the optional external application URL from Phase 3.
- Students can apply only to open vacancies; draft, closed, and expired vacancies are rejected.
- Applying twice returns the existing application with a clear message.
- Employers can move applications between reviewed, shortlisted, and rejected.
- Students can withdraw until an application is rejected or withdrawn.
- Withdrawn applications are terminal and cannot be changed by employers.
- Applicant access is limited to the employer that owns the vacancy.
- Generated resume PDFs remain the canonical export; uploaded resumes are offered as a separate private download.

### Commands run

```sh
php artisan make:enum ApplicationStatus
php artisan make:model Application -mf
php artisan make:controller Student/ApplicationController
php artisan make:controller Employer/ApplicationController
php artisan make:request Student/StoreApplicationRequest
php artisan make:request Employer/UpdateApplicationStatusRequest
php artisan make:class Actions/Student/SubmitApplication
php artisan make:class Actions/Student/WithdrawApplication
php artisan make:class Actions/Employer/UpdateApplicationStatus
php artisan make:test --phpunit StudentApplicationTest
php artisan make:test --phpunit EmployerApplicationTest
php artisan migrate --no-interaction
php artisan route:list --path=applications
php artisan view:cache
php artisan test --compact tests/Feature/StudentApplicationTest.php tests/Feature/EmployerApplicationTest.php
php artisan test --compact
vendor/bin/pint --format agent
npm run build
php artisan view:clear
```

### Verification

- Focused Phase 4 test run: 28 tests passed, 80 assertions.
- `php artisan test --compact`: 109 tests passed, 329 assertions.
- `php artisan route:list --path=applications`: 8 application routes.
- `php artisan view:cache`: passed.
- `vendor/bin/pint --format agent`: passed.
- `npm run build`: passed.

### Notes

- The employer dashboard application count qualifies `applications.status` because its company-to-applications relationship joins vacancies and applications.
- Application status changes are immediate; email notifications and interview scheduling are later phases.
- Student applications are available from the student navigation and the public job detail page.
- Student job matching is still a later phase; applications are manually discovered through the public job board for now.

### Next phase

Phase 5: student job matching and recommendations.

## Phase 5: Student Job Matching and Recommendations

Status: Complete

### What was built

- Added a `job_matches` table for persisted student-to-vacancy match scores.
- Added the `JobMatch` model, factory, relationships, scopes, and score-band helpers.
- Added a matching contract, result value object, and rule-based matcher service.
- Added weighted matching for required skills, preferred skills, study level, experience, location, and availability.
- Added queued jobs to refresh matches when a student profile or vacancy changes.
- Added observers for student profiles, profile sections, and vacancies.
- Added `StudentProfile::hasMatchingSignals()` and `Vacancy::jobMatches()`.
- Added a student recommendations page at `/student/matches` with manual refresh.
- Added recommended roles to the student dashboard.
- Added match badges to the public job board.
- Added a match breakdown and missing-skills card to public vacancy detail pages.
- Added student match navigation links.
- Added feature tests for scoring, refresh jobs, observers, recommendations, dashboards, job board badges, and access control.

### Matching decisions

- The first matcher is rule-based behind `App\Services\Matching\Contracts\VacancyMatcher`; a semantic provider or TF-IDF fallback can be added later without changing jobs or UI.
- Score weights:
  - Required skills: 35.
  - Preferred skills: 10.
  - Title: 5.
  - Salary: 5.
  - Study level: 15.
  - Experience: 15.
  - Location: 10.
  - Availability: 5.
- Title scoring compares normalized vacancy and profile titles, then experience titles, using exact match, containment, and token overlap.
- Salary scoring normalizes vacancy pay to a monthly range; currency mismatches score 0 and expectations below the range score partial points.
- Skills are normalized to lowercase words and compared by equality plus containment for tokens of at least three characters.
- Study levels are ranked as Language 1, Foundation 2, Bachelor 3, Masters 4, Doctorate 5, and Other 0. A student one level below a requirement receives half of the study component.
- Experience thresholds are entry 0 months, mid 24 months, and senior 60 months. Partial experience receives a proportional score below the threshold.
- Location scoring: remote roles receive full points, same preferred/profile city receives full points, same country receives 6, and other locations receive 0.
- Availability scoring: a role starting on or after the arrival date receives full points, a role starting within 30 days before arrival receives 2, and earlier starts receive 0.
- Vacancies without listed preferred skills award the full preferred-skills component.
- Recommended roles are matches scoring at least 40 by default, configurable with `LivWork_MATCH_THRESHOLD` or `LivWork.matching.recommended_threshold`.
- The student dashboard shows up to 3 recommended roles via `LivWork.matching.dashboard_limit`.
- Match bands are Strong at 80+, Good at 60+, Possible at 40+, and Low below 40.

### Database decisions

- `job_matches` belongs to one student profile and one vacancy.
- A unique `(student_profile_id, vacancy_id)` constraint stores one current match per pair.
- `score` is an integer from 0 to 100.
- `breakdown` stores JSON components, matched skills, and missing skills.
- `calculated_at` records the latest scoring time.
- Deleting a student profile or vacancy cascades to its matches.
- Matches are refreshed through queued jobs in production and synchronously through the manual refresh action.

### Commands run

```sh
php artisan make:model JobMatch -mf
php artisan make:controller Student/MatchController
php artisan make:job RefreshStudentJobMatches
php artisan make:job RefreshVacancyJobMatches
php artisan make:observer StudentProfileObserver --model=StudentProfile
php artisan make:observer StudentProfileSectionObserver
php artisan make:observer VacancyObserver --model=Vacancy
php artisan make:class Services/Matching/Contracts/VacancyMatcher
php artisan make:class Services/Matching/MatchResult
php artisan make:class Services/Matching/RuleBasedVacancyMatcher
php artisan make:test --phpunit JobMatchingTest
php artisan migrate --no-interaction
php artisan route:list --path=matches
php artisan view:cache
php artisan test --compact tests/Feature/JobMatchingTest.php
php artisan test --compact
vendor/bin/pint --format agent
npm run build
```

### Verification

- Focused Phase 5 test run: 8 tests passed, 40 assertions.
- `php artisan test --compact`: 117 tests passed, 369 assertions.
- `php artisan route:list --path=matches`: 2 student match routes.
- `php artisan view:cache`: passed.
- `vendor/bin/pint --format agent`: passed.
- `npm run build`: passed.

### Notes

- Match scores are guidance only; employers still review applications manually.
- Profile and vacancy observers dispatch refresh jobs on saves, so local development needs a queue worker for background recalculation or students can use the manual refresh action.
- `RefreshStudentJobMatches` removes stored matches when a profile no longer has any matching signals.
- Semantic matching, TF-IDF fallback, and Free-vs-Pro match limits are intentionally deferred until subscriptions and richer matching data exist.
- Student applications remain available from the job board and student navigation.

### Next phase

Phase 6: host profiles and property listings for housing discovery.

## Phase 6: Host Profiles and Property Listings

Status: Complete

### What was built

- Added `host_profiles`, `properties`, and `property_images` tables with cascading ownership and public-board indexes.
- Added `PropertyType`, `RoomType`, and `PropertyStatus` enums with labels, options, and status badge variants.
- Added `HostProfile`, `Property`, and `PropertyImage` models, relationships, casts, route-key binding, search/listed scopes, and ownership helpers.
- Added `User::hostProfile()` and `User::hostProfileOrCreate()`.
- Added factories and published/closed states for host profiles, properties, and property images.
- Added host profile editing at `/host/profile`.
- Added host property management at `/host/properties`, including create, edit, publish, close, and delete.
- Added property photo upload and removal at `/host/properties/{property}/photos`.
- Added a public housing board at `/housing` with search, city, property type, room type, and maximum-rent filters.
- Added public housing detail pages at `/housing/{property}` with photos, costs, amenities, house rules, and host details.
- Added host dashboard listing counts, recent listings, and a host checklist.
- Added Housing and host listing navigation links, plus host profile/listing links in the account menu.
- Added Phase 6 feature tests for host profiles, host property management, photo uploads, ownership boundaries, public visibility, filters, and output escaping.

### Housing decisions

- Host profiles are one-to-one with users.
- Properties belong to a host profile; photos belong to a property.
- New properties start as drafts and only published properties appear on the public housing board.
- Properties use slugs for public route binding.
- Host routes require authentication plus verified-host access.
- Host ownership is enforced on every property, status, and photo action; cross-host access returns 404.
- Property photos use the public storage disk and are ordered by `sort_order` then `id`.
- Photo uploads are limited to 8 files at a time, 5 MB each, with JPG, PNG, or WebP formats.
- Amenity keys and labels live in `config/LivWork.property_amenities`.
- Currencies remain centralized in `config/LivWork.currencies`.
- Deleting a property removes its photo records and stored files.
- Housing inquiries, applications, and direct host contact are deferred to the next housing phase.

### Database decisions

- `host_profiles.user_id` is unique and cascades when the user is deleted.
- `properties.host_profile_id` cascades when the host profile is deleted.
- `property_images.property_id` cascades when the property is deleted.
- Properties index `status/published_at`, `city/property_type`, and `monthly_rent` for public discovery filters.
- Property images index `property_id/sort_order`.
- `languages` and `amenities` are stored as JSON arrays.
- Property dates use `available_from`, `published_at`, and `closed_at`.

### Commands run

```sh
php artisan make:enum PropertyType
php artisan make:enum RoomType
php artisan make:enum PropertyStatus
php artisan make:model HostProfile -mf
php artisan make:model Property -mf
php artisan make:model PropertyImage -mf
php artisan make:controller Host/ProfileController
php artisan make:controller Host/PropertyController
php artisan make:controller Host/PropertyImageController
php artisan make:controller PropertyBoardController
php artisan make:request Host/SaveHostProfileRequest
php artisan make:request Host/SavePropertyRequest
php artisan make:request Host/StorePropertyImageRequest
php artisan make:class Actions/Host/CreateProperty
php artisan make:class Actions/Host/UpdateProperty
php artisan make:class Actions/Host/PublishProperty
php artisan make:class Actions/Host/CloseProperty
php artisan make:class Actions/Host/UploadPropertyImages
php artisan make:class Actions/Host/DeleteProperty
php artisan make:test --phpunit HostPropertyTest
php artisan make:test --phpunit PublicPropertyBoardTest
php artisan make:test --phpunit HostProfileTest
php artisan migrate --no-interaction
php artisan route:list --except-vendor --path=host
php artisan route:list --except-vendor --path=housing
php artisan view:cache
php artisan test --compact tests/Feature/HostProfileTest.php tests/Feature/HostPropertyTest.php tests/Feature/PublicPropertyBoardTest.php
php artisan test --compact
vendor/bin/pint <phase-6-php-paths> --format agent
npm run build
php artisan view:clear
```

### Verification

- Focused Phase 6 test run: 25 tests passed, 115 assertions.
- `php artisan test --compact`: 142 tests passed, 484 assertions.
- `php artisan route:list --except-vendor --path=host`: 13 host routes.
- `php artisan route:list --except-vendor --path=housing`: 2 public housing routes.
- `php artisan view:cache`: passed.
- `vendor/bin/pint <phase-6-php-paths> --format agent`: passed.
- `npm run build`: passed.

### Notes

- Verified-host access is still a capability on top of the user's login role, not a separate role.
- Hosts see profile-completion prompts on the dashboard and listings page.
- Public housing search includes title, summary, description, city, area, and host name.
- Draft and closed properties are hidden from public detail routes with 404 responses.
- Property photo uploads are additive; hosts can remove individual photos from the edit screen.
- Student housing inquiries, saved/shortlisted homes, and host review workflows are the next housing phase.

### Next phase

Phase 7: student housing inquiries and host review workflows.

## Phase 7: Student Housing Inquiries and Host Review Workflows

Status: Complete

### What was built

- Added `App\Enums\HousingInquiryStatus` with pending, reviewing, accepted, declined, and withdrawn states.
- Added a `housing_inquiries` table, `HousingInquiry` model, factory, relationships, casts, and ownership helpers.
- Added student inquiry submission from public housing detail pages.
- Added duplicate inquiry protection with one inquiry per student profile per property.
- Added student inquiry list and detail pages at `/student/housing-inquiries`.
- Added student inquiry withdrawal.
- Added host inquiry review at `/host/inquiries` with status counts and recent inquiries.
- Added host inquiry detail pages with student profile details, inquiry message, property summary, status updates, and a written response.
- Added inquiry summaries and recent inquiries to the student and host dashboards.
- Added housing inquiry links to the account and mobile navigation.
- Added feature tests for submission, duplicate protection, published-only access, validation, ownership, withdrawal, host review, status updates, dashboard summaries, and access control.

### Inquiry decisions

- Inquiries can only be sent for published properties.
- A student can send one inquiry per property; duplicate submissions return the existing inquiry with a clear message.
- Students can withdraw pending, reviewing, or accepted inquiries.
- Hosts can move inquiries between reviewing, accepted, and declined.
- Withdrawn inquiries are terminal and cannot be changed by hosts.
- Host responses are stored with the inquiry and are immediately visible to the student.
- Host inquiry access is limited to properties owned by that host; cross-host access returns 404.
- Student inquiry access is limited to the student who submitted it; cross-student access returns 404.
- Inquiry history remains available after a property is closed or no longer public.
- The public housing page shows the inquiry form, an existing inquiry status, or login/register prompts depending on the visitor.

### Database decisions

- `housing_inquiries` belongs to one property and one student profile.
- A unique `(property_id, student_profile_id)` constraint allows one inquiry per student per property.
- `status` is a string-backed enum column with pending as the default.
- `message` is required and limited to 2,000 characters.
- `host_response` is optional and limited to 3,000 characters.
- `move_in_date`, `stay_months`, and `guests` capture the student's housing plans.
- Stay length must meet the property minimum stay, and guests cannot exceed the property maximum guests.
- `status_updated_at` records the last status change.
- Inquiries are indexed by student profile and status, and by property and status.
- Deleting a property or student profile cascades to its inquiries.

### Commands run

```sh
php artisan make:enum HousingInquiryStatus
php artisan make:model HousingInquiry -mf
php artisan make:controller Student/HousingInquiryController
php artisan make:controller Host/HousingInquiryController
php artisan make:request Student/StoreHousingInquiryRequest
php artisan make:request Host/UpdateHousingInquiryStatusRequest
php artisan make:class Actions/Student/SubmitHousingInquiry
php artisan make:class Actions/Student/WithdrawHousingInquiry
php artisan make:class Actions/Host/UpdateHousingInquiryStatus
php artisan make:test --phpunit StudentHousingInquiryTest
php artisan make:test --phpunit HostHousingInquiryTest
php artisan migrate --no-interaction
php artisan route:list --except-vendor
php artisan test --compact tests/Feature/StudentHousingInquiryTest.php tests/Feature/HostHousingInquiryTest.php
php artisan test --compact
vendor/bin/pint <phase-7-php-paths> --format agent
php artisan view:cache
npm run build
php artisan view:clear
```

### Verification

- Focused Phase 7 test run: 26 tests passed, 90 assertions.
- `php artisan test --compact`: 168 tests passed, 574 assertions.
- `php artisan route:list --except-vendor`: 67 routes total.
- Student housing inquiry routes: 4.
- Host inquiry routes: 3.
- `php artisan view:cache`: passed.
- `vendor/bin/pint <phase-7-php-paths> --format agent`: passed.
- `npm run build`: passed.
- `php artisan view:clear`: passed.

### Notes

- Housing inquiries are not booking contracts; hosts and students still agree details directly.
- Email notifications and unread inquiry badges are deferred.
- Saved and shortlisted homes remain future housing work.
- Student and host dashboards now include inquiry summaries, with host review links in the account menu.

### Next phase

To be confirmed.

## Post-Phase 7 Update: Registration Types

Status: Complete

### What changed

- Added `UserRole::Host` with dashboard routing to `/host`.
- Added registration labels: Job Seeker, Employer, and Shared Residence.
- Updated registration to accept all three self-registration options.
- Shared Residence registration creates a host account with `is_host` enabled and `host_verified_at` set.
- Updated `UserFactory` with a `host()` state.
- Updated authentication and role-access tests for registration labels, host creation, and host dashboard redirects.
- Updated `updated.md` with the current registration options and verification results.

### Verification

- Focused registration/role tests: 20 tests passed, 57 assertions.
- `php artisan test --compact`: 170 tests passed, 585 assertions.
- `vendor/bin/pint <modified-php-paths> --format agent`: passed.

### Next phase

To be confirmed.

## Post-Phase 7 Fix: Expected Salary and Photo Upload

Status: Complete

### What changed

- Added `expected_salary_min`, `expected_salary_max`, and `expected_salary_currency` to `student_profiles`.
- Kept the existing `budget_min`, `budget_max`, and `currency` fields for housing budget use.
- Added salary fields to profile validation, model fillable fields, casts, and the factory.
- Split the profile form into explicit “Expected salary” and “Housing budget” sections.
- Updated the generated resume PDF to show expected salary instead of housing budget.
- Copied the existing local job-seeker budget values into the new salary fields for the test account.
- Increased the profile photo upload limit from 2MB to 5MB and updated the UI hint.
- Verified a real multipart profile photo upload through the running local server, including public disk storage and a successful HTTP fetch of the generated URL.
- Added tests for salary validation and salary output in the resume view.

### Database decisions

- Expected salary is stored as unsigned integers with a three-character currency code.
- `expected_salary_currency` defaults to GBP.
- Housing budget and expected salary remain separate so hosts can still review affordability without seeing salary in the resume.

### Commands run

```sh
php artisan make:migration add_expected_salary_to_student_profiles_table --table=student_profiles --no-interaction
php artisan migrate --no-interaction
php artisan test --compact tests/Feature/StudentProfileTest.php tests/Feature/StudentProfileAssetsTest.php
php artisan test --compact
vendor/bin/pint <modified-php-paths> --format agent
php artisan view:cache
php artisan view:clear
```

### Verification

- Focused profile tests: 20 tests passed, 79 assertions.
- `php artisan test --compact`: 172 tests passed, 597 assertions.
- `vendor/bin/pint <modified-php-paths> --format agent`: passed.
- `php artisan view:cache`: passed.
- `php artisan view:clear`: passed.
- Real local photo upload returned a redirect back to the profile, persisted `avatar_path`, wrote the file to `storage/app/public/student-avatars`, and served the public URL with HTTP 200.

### Notes

- The user's existing photo field was empty, so they still need to upload a photo after this fix.
- The previous 2MB limit was the most likely cause of failed phone-photo uploads; 5MB is now supported.
- Resume PDFs no longer include housing budget details.

### Next phase

To be confirmed.

## Post-Phase 7 Feature: Employer Qualified Candidate Access

Status: Complete

### What changed

- Added qualified candidate counts to the employer vacancy list and recent vacancies on the employer dashboard.
- Added an employer candidate page for each vacancy at `/employer/vacancies/{vacancy}/candidates`.
- Added one free, stable representative full-profile preview candidate per vacancy, selected near the median of the qualified list.
- Added a mocked per-vacancy unlock that reveals all qualified candidates and their profiles.
- Added candidate profile detail pages with match breakdown and an application link when the candidate has applied.
- Added admin-configurable unlock pricing at `/admin/settings`.
- Added `VacancyUnlockStatus`, `VacancyUnlock`, `PlatformSetting`, pricing service, preview selection action, and unlock action.
- Added candidate refresh via the existing `RefreshVacancyJobMatches` job.
- Added focused feature tests for candidate access and admin pricing.

### Access and product decisions

- A qualified candidate is a profile with a `job_matches.score` of 40 or higher, reusing `LivWork.matching.recommended_threshold`.
- The vacancy preview is saved as `preview_student_profile_id` and `preview_locked_at`.
- The preview remains stable across page refreshes and reselects only if the locked candidate no longer qualifies.
- Unpaid employers see the representative preview profile plus blurred locked rows; other qualified profile URLs return 404.
- Unlock access is per vacancy. Paying for one vacancy does not unlock another.
- Candidate access is available only while the vacancy is open. Closed vacancies cannot be unlocked or have profiles viewed.
- Candidate access is limited to the employer that owns the vacancy; cross-employer access returns 404.
- Unlock actions are idempotent: a paid unlock returns the existing unlock and does not create a second record.
- Payments are mocked for now; no real gateway or card charge is involved.
- Resumes and cover letters remain available only through applications.

### Database decisions

- `vacancies` stores nullable `preview_student_profile_id` and `preview_locked_at`.
- `vacancy_unlocks` stores one record per vacancy with `company_id`, status, amount in minor units, currency, unique mock payment reference, and `paid_at`.
- `platform_settings` stores key-value settings. Current keys are `candidate_unlock.price_minor` and `candidate_unlock.currency`.
- Existing unlocks keep the price and currency recorded at payment time; later admin changes affect only new unlocks.
- `config/LivWork.php` provides the defaults: 2900 minor units (29.00), GBP, and a max price of 1000000 minor units.

### Commands run

```sh
php artisan migrate --no-interaction
php artisan route:list --path=employer/vacancies --except-vendor
php artisan route:list --path=admin --except-vendor
php artisan test --compact tests/Feature/EmployerCandidateTest.php tests/Feature/AdminCandidatePricingTest.php
php artisan test --compact
vendor/bin/pint --format agent
php artisan view:clear
php artisan view:cache
npm run build
```

### Verification

- Focused candidate/admin pricing tests: 16 tests passed, 74 assertions.
- `php artisan test --compact`: 188 tests passed, 671 assertions.
- `vendor/bin/pint --format agent`: passed.
- `php artisan view:clear` and `php artisan view:cache`: passed.
- `npm run build`: passed.
- `php artisan route:list --except-vendor`: 73 routes total.
- Employer candidate routes: 4.
- Admin settings routes: 2.

### Notes

- Real payment processing, receipts, refunds, and payment webhooks are deferred.
- The preview is intentionally one representative candidate per vacancy and not configurable in the UI yet.
- The candidate count and preview depend on `job_matches`; use the refresh button after vacancy or student profile changes.
- Local vacancy id `1` currently has two qualified matches after processing the matching queue.

### Next phase

To be confirmed.

## Post-Phase 7 Update: Title/Salary Matching and Blurred Candidate List

Status: Complete

### What changed

- Added job-title and salary components to the rule-based vacancy matcher.
- Rebalanced matcher weights to keep the total at 100.
- Added salary normalization to monthly values for annual, monthly, and hourly vacancy salaries.
- Changed free preview selection from the highest-scoring candidate to a median/average candidate.
- Unpaid employers now see a qualified candidate list with the preview candidate visible and other rows blurred and locked.
- Locked rows never render candidate names, profile links, or locations in the HTML.
- Unlock now reveals the complete qualified candidate list for that vacancy.
- Updated employer candidate index copy, sidebar, preview card, and unlock labels.
- Updated matching and employer candidate tests for the new scoring and list behavior.

### Matching decisions

- Weights: required skills 35, preferred skills 10, title 5, salary 5, study level 15, experience 15, location 10, availability 5.
- Title scoring uses exact title match, containment, then token overlap; profile headline and experience titles are compared.
- Salary scoring normalizes vacancy pay to a monthly range. Currency mismatches score 0; a profile expectation below the vacancy range scores partial points; overlap scores full points.
- Vacancies without salary data award the neutral salary component.
- Preview ordering uses score descending, then student profile id ascending; the median offset is selected, which gives an average candidate for larger lists and the lower-scoring candidate when there are exactly two.

### Verification

- Focused candidate/matching/admin pricing tests: 25 tests passed, 126 assertions.
- `php artisan test --compact`: 189 tests passed, 683 assertions.
- `vendor/bin/pint --format agent` on modified files: passed.
- `php artisan view:clear` and `php artisan view:cache`: passed.
- `npm run build`: passed.

### Commands run

```sh
php artisan test --compact tests/Feature/JobMatchingTest.php tests/Feature/EmployerCandidateTest.php
vendor/bin/pint --format agent app/Services/Matching/RuleBasedVacancyMatcher.php app/Actions/Employer/SelectVacancyPreviewCandidate.php app/Http/Controllers/Employer/CandidateController.php tests/Feature/JobMatchingTest.php tests/Feature/EmployerCandidateTest.php
php artisan view:clear
php artisan view:cache
php artisan test --compact
npm run build
```

### Next phase

To be confirmed.

## Post-Phase 7 Feature: Admin User Management

Status: Complete

### What changed

- Added an admin user directory at `/admin/users` with search, role, account-status, and shared-residence verification filters.
- Added summary cards for total accounts, job seekers, employers, shared residents, suspended accounts, and unverified shared residences.
- Added role-specific account detail pages for job seekers, employers, shared residents, and administrators.
- Added soft suspension with a required internal reason and a restore action.
- Added admin verification and revocation for shared-residence accounts.
- Added `suspended_at` and `suspension_reason` to users, with model helpers `isSuspended()` and `isActive()`.
- Added active-account middleware that logs suspended users out and redirects them to login.
- Added suspended-account checks to Fortify login.
- Added `SuspendUser`, `RestoreUser`, and `SetHostVerification` actions plus a dedicated suspension request.
- Updated the admin dashboard, admin layout, desktop dropdown, and mobile navigation with user-management links.

### Access and product decisions

- Admin scope is account oversight only: directory, role-specific summaries, suspension/restore, and shared-residence verification.
- Suspension is soft; accounts and their data are retained.
- Admin accounts cannot be suspended or have shared-residence controls applied.
- Admins cannot suspend themselves.
- A suspension reason is required and stored for administrator reference.
- Suspended accounts cannot sign in and are logged out on their next authenticated request.
- Shared-residence verification is an admin override; registration remains auto-verified.
- Unverifying clears `host_verified_at` but keeps `is_host` and the host role so the account can be verified again.
- Verifying or unverifying a non-host account returns 422.
- Role changes, account deletion, and destructive moderation actions are intentionally not included.
- Admin detail pages do not expose private resume files or uploaded documents.

### Verification

- Focused admin user-management tests: 11 tests passed, 76 assertions.
- Focused authentication/role/admin pricing tests: 25 tests passed, 76 assertions.
- `php artisan test --compact`: 200 tests passed, 759 assertions.
- `vendor/bin/pint --format agent` on modified files: passed.
- `php artisan view:clear` and `php artisan view:cache`: passed.
- `npm run build`: passed.
- `php artisan route:list --except-vendor`: 79 routes total.
- Admin user routes: 6.

### Commands run

```sh
php artisan migrate --no-interaction
php artisan route:list --path=admin/users --except-vendor
php artisan test --compact tests/Feature/AdminUserManagementTest.php
php artisan test --compact tests/Feature/RoleAccessTest.php tests/Feature/AuthenticationTest.php tests/Feature/AdminCandidatePricingTest.php
php artisan test --compact
vendor/bin/pint --format agent app/Models/User.php app/Models/HostProfile.php app/Http/Middleware/EnsureAccountIsActive.php bootstrap/app.php app/Providers/FortifyServiceProvider.php app/Actions/Admin app/Http/Requests/Admin app/Http/Controllers/Admin/UserController.php app/Http/Controllers/Admin/DashboardController.php database/migrations/2026_12_06_125136_add_suspension_fields_to_users_table.php database/factories/UserFactory.php routes/admin.php tests/Feature/AdminUserManagementTest.php
php artisan view:clear
php artisan view:cache
npm run build
```

### Notes

- Active sessions are invalidated on the suspended user's next authenticated request; there is no proactive cross-session session purge.
- Suspended login uses the standard invalid-credentials error, not a public suspension notice.
- Shared-residence registration still creates verified hosts; the unverified count is primarily for revoked or manually unverified accounts.

### Next phase

To be confirmed.

## Post-Phase 7 Feature: City Autocomplete

Status: Complete

### What changed

- Added an admin-swappable city autocomplete system used by every city field.
- Added `/location/autocomplete` and `/location/resolve` server-side JSON endpoints.
- Added a named `location-autocomplete` limiter at 60 requests per minute by authenticated user or guest IP.
- Added Photon as the default provider and Google Places API (New) as an admin-selectable alternative.
- Added an admin settings card at `/admin/settings` for provider, Photon base URL, and Google API key management.
- Added encrypted Google API key storage with blank-submit preservation and an explicit clear-key checkbox.
- Added a reusable `x-city-autocomplete` Blade component and Alpine behavior with debounced search, request cancellation, keyboard navigation, and manual-entry fallback.
- Replaced city inputs for job-seeker current/preferred city, employer company, vacancy, host profile, property, public job filter, and public housing filter.
- City fields paired with a country input fill the country after selection; public filters remain city-only.
- No coordinates, map widgets, place-ID columns, migrations, or new dependencies were added.

### Provider decisions

- Photon uses the admin-configured base URL plus `/api`, requests `layer=city` and `layer=locality`, and normalizes OSM `osm_type:osm_id` identifiers.
- Photon suggestions are cached for 10 minutes, deduplicated by identifier, and limited to 6 results by default.
- Photon HTTP failures, connection failures, invalid base URLs, and malformed responses return an empty list instead of erroring.
- Google uses Places API (New) autocomplete with `includedPrimaryTypes` for localities and resolves selected place IDs with the `addressComponents,displayName` field mask.
- Google results are not cached because billing and freshness are controlled by Google.
- Provider failures return an empty list so users can keep typing manually.
- Provider settings are read from the database per request, so admin changes apply immediately.
- Provider tests use `Http::fake`; no live external provider calls are made in the test suite.

### Verification

- Focused city-autocomplete tests: 19 passed, 162 assertions.
- `php artisan test --compact`: 219 passed, 921 assertions.
- `vendor/bin/pint --format agent` on modified PHP files: passed.
- `php artisan view:clear` and `php artisan view:cache`: passed.
- `npm run build`: passed.
- `php artisan route:list --except-vendor`: 82 routes total.
- New location routes verified: 2 public location endpoints plus 1 admin settings update route.

### Commands run

```sh
php artisan test --compact tests/Feature/CityAutocompleteUiTest.php
php artisan test --compact tests/Feature/AdminLocationAutocompleteSettingsTest.php
php artisan test --compact tests/Feature/LocationAutocompleteTest.php
vendor/bin/pint --format agent app/Enums/LocationAutocompleteProvider.php app/Services/Location app/Http/Controllers/LocationAutocompleteController.php app/Http/Requests/Admin/UpdateLocationAutocompleteSettingsRequest.php app/Http/Controllers/Admin/SettingsController.php app/Providers/AppServiceProvider.php routes/web.php routes/admin.php config/LivWork.php tests/Feature/LocationAutocompleteTest.php tests/Feature/AdminLocationAutocompleteSettingsTest.php tests/Feature/CityAutocompleteUiTest.php
php artisan view:clear
php artisan view:cache
php artisan test --compact
npm run build
php artisan route:list --path=location --except-vendor
php artisan route:list --except-vendor --json
```

### Notes

- The free public Photon instance is suitable for development and low-volume use but has no SLA.
- Google Places requires a billing-enabled Google Cloud project and a Places API (New) key.
- Google API keys are encrypted at rest and never exposed to the browser.
- A failed lookup does not block form submission; the city remains editable text.
- The frontend build reports the existing optional `fontaine` font-fallback warning; the build succeeds.

### Next phase

To be confirmed.

## Post-Phase 7 Redesign: Light Emerald Visual System

Status: Complete

### What changed

- Replaced the dark theme tokens in `resources/css/app.css` with a light canvas, panel, panel-strong, line, ink, and ink-muted palette.
- Added an emerald brand scale, card/popover/button shadow tokens, light `color-scheme`, radial page background, and light text selection.
- Refreshed all shared components: button, card, input, select, textarea, badge, alert, modal, table, pagination, stepper, property card, job match card, empty state, profile completeness, and city autocomplete.
- Added `resources/views/components/stat-card.blade.php` for dashboard KPI cards with optional links, icons, and descriptions.
- Rebuilt the app layout with a white sticky header, emerald logo mark, simplified primary navigation, grouped account menu, mobile workspace links, and light footer.
- Rebuilt the auth layout as a light split screen with an emerald brand panel and white form area.
- Updated the admin layout with a white sidebar, emerald active states, and light section headings.
- Redesigned the welcome page, job board, housing board, job detail, and property detail pages with light cards, filter sidebars, feature tiles, and sticky detail sidebars.
- Redesigned the student, employer, host, and admin dashboards around stat cards, action lists, and light data panels.
- Swept role, profile, application, inquiry, vacancy, property, and admin views for dark-only link colors, translucent canvas backgrounds, dark shadows, and low-contrast badges.
- Preserved all routes, copy, form field names, Alpine behavior, city autocomplete hooks, and existing tests.

### Design decisions

- Light-only theme; no dark-mode toggle or system-theme branching.
- Emerald is the primary action and active-navigation color; rose remains destructive and amber remains warning.
- Cards and panels use white or near-white surfaces with low-contrast borders and soft shadows instead of dark translucent surfaces.
- Branded gradient logo marks and badges keep contrast against the light canvas.
- Public boards use filter sidebars and compact result rows; detail pages use sticky sidebars for primary actions.
- Dashboards use a shared stat-card component so KPI styling stays consistent across roles.
- Existing `@theme` token names were retained so Blade components could be restyled without changing markup contracts.

### Verification

- `php artisan view:clear`: passed.
- `php artisan view:cache`: passed.
- `npm run build`: passed, including the existing optional `fontaine` fallback warning.
- `php artisan test --compact`: 219 tests passed, 921 assertions.
- `php artisan route:list --except-vendor --json`: 82 routes total.
- No PHP application files were changed, so Pint was not required for this redesign.
- `vendor/bin/pint --dirty --format agent` is unavailable because this workspace is not a Git repository.

### Commands run

```sh
php artisan view:clear
php artisan view:cache
npm run build
php artisan test --compact
php artisan route:list --except-vendor --json
```

### Notes

- The redesign intentionally preserves all existing business logic and route behavior.
- The new `x-stat-card` component uses a dynamic HTML tag for optional links; Blade view caching proved it compiles correctly.
- Logout, modal, and mobile menu behaviors remain Alpine-driven and unchanged.
- The modal backdrop still uses a dark translucent overlay for contrast against the light UI.

### Next phase

To be confirmed.

## Post-Phase 7: Admin Billing and Collected Funds

Status: Complete

### What was built

- Added an admin billing page at `/admin/billing`, linked from the admin sidebar and the admin dashboard tools card.
- The page reads the existing `vacancy_unlocks` table filtered to `status = paid`; no migration was required.
- Added a payment ledger table listing the vacancy, employer (linked to the admin user detail page), amount, currency, paid date, and payment reference.
- Added search by company name, vacancy title, or payment reference, plus a currency filter and pagination.
- Added KPI cards for all-time collected funds in the platform currency, paid unlock count, current-month collections, and the current unlock price.
- Added a per-currency totals panel so payments in different currencies are never combined.
- Added a dependency-free inline SVG line chart of collected funds by month for the last 12 months, zero-filled for months without payments.
- Added a `paid()` scope to `VacancyUnlock`.

### Design decisions

- Billing is a dedicated admin page rather than a dashboard section, keeping the overview focused.
- The chart is server-rendered SVG with Tailwind tokens; no chart library or new npm dependency was added.
- Totals are grouped by currency, and the monthly chart is scoped to the configured platform currency to avoid summing mixed currencies.
- The chart window is a rolling 12 months so recent trends stay visible without a range picker.
- Billing counts only paid unlocks as collected funds; pending and cancelled rows are excluded.

### New and changed files

- Added `app/Http/Controllers/Admin/BillingController.php`.
- Added `resources/views/admin/billing/index.blade.php`.
- Added `tests/Feature/AdminBillingTest.php`.
- Updated `app/Models/VacancyUnlock.php` with a `paid()` scope.
- Updated `routes/admin.php` with the billing route.
- Updated `resources/views/components/layouts/admin.blade.php` with the Billing nav item.
- Updated `resources/views/admin/dashboard.blade.php` with a billing tools link.

### Verification

- Focused billing tests: 8 passed, 39 assertions.
- Full PHPUnit suite: 228 passed, 963 assertions.
- Pint: passed on the changed PHP files.
- `php artisan view:cache`: passed.
- `npm run build`: passed, including the existing optional `fontaine` fallback warning.
- `php artisan route:list --except-vendor --json`: 83 routes total.

### Commands run

```sh
php artisan make:test --phpunit AdminBillingTest --no-interaction
vendor/bin/pint app/Models/VacancyUnlock.php app/Http/Controllers/Admin/BillingController.php routes/admin.php tests/Feature/AdminBillingTest.php --format agent
php artisan test --compact --filter=AdminBillingTest
php artisan view:cache
npm run build
php artisan test --compact
php artisan route:list --except-vendor --json
```

### Notes

- `vendor/bin/pint --dirty` remains unavailable because this workspace is not a Git repository; Pint was run on the changed files directly.
- Payments are still mocked by the employer unlock flow, so billing reflects recorded mock unlocks.
- Multi-currency payments are grouped in the currency breakdown; the line chart uses the platform currency only.

### Next phase

To be confirmed.

## Post-Phase 7: Configurable Free Previews and Paid Applicant Records

Status: Complete

### What changed

- Added nullable JSON `preview_student_profile_ids` to `vacancies` to store multiple free preview candidates; migration `2026_12_09_071502_add_preview_student_profile_ids_to_vacancies_table.php`.
- Kept `preview_student_profile_id` as the first preview for backward compatibility with existing code and tests.
- Added `Vacancy::hasPaidRecordAccess()` and `Vacancy::previewStudentProfileIds()`; the latter falls back to the legacy single preview id.
- Rewrote `SelectVacancyPreviewCandidate` to accept a free preview limit, preserve previews that still qualify, and fill remaining slots from the median outward.
- Added a `free_preview_limit` admin setting through `CandidateUnlockPricing`, defaulting to 1 and capped at 50 via `LivWork_FREE_PREVIEW_LIMIT` and `config/LivWork.php`.
- Added a dedicated "Free candidate previews" card on admin settings with its own form, current-allotment summary, validation request, controller action, and `PUT /admin/settings/free-preview` route, separate from price and currency.
- Applicant counts now appear on the employer vacancy index, dashboard recent vacancies, the candidate page sidebar, and the applicants page header.
- Applicant list details, applicant detail pages, status updates, generated resumes, and uploaded resumes now require a paid vacancy unlock.
- The applicants page shows a locked state with the applicant count and an unlock call to action while unpaid.
- Unlocking is now allowed when a vacancy has applications even without qualified job matches.
- Paid applicant access survives vacancy closure; candidate profile browsing still stops when the vacancy closes.
- Recent applications on the employer dashboard are limited to paid-unlocked vacancies, and recent vacancy cards show applicant count badges.

### Access and product decisions

- The free preview count is a platform-wide admin setting, not per vacancy.
- A free preview limit of 0 locks every qualified candidate and shows the unlock prompt immediately.
- Preview selection remains deterministic and stable: existing valid previews stay, then slots are filled from the ordered qualified list using centered median offsets.
- Unpaid employers see the preview profiles plus blurred locked rows; non-preview candidate URLs remain 404.
- Applicant counts are visible for free; applicant data is not.
- Candidate access still ends when a vacancy closes or the deadline passes; applicant records remain available to paid vacancies after closure so history is not lost.
- Payments remain mocked per vacancy; unlocking reveals both the full qualified list and the applicant records.

### Database decisions

- `vacancies.preview_student_profile_ids` is a nullable JSON array of student profile ids.
- `platform_settings` now also stores `candidate_unlock.free_preview_limit`.
- No candidate routes were added; the existing per-vacancy unlock route now also covers applications-only unlocks.
- Admin settings gained `PUT /admin/settings/free-preview` (`admin.settings.free-preview.update`) for the free preview limit.

### Verification

- Focused employer application/candidate/admin pricing tests: 39 passed, 158 assertions.
- Full PHPUnit suite: 238 passed, 1008 assertions.
- Pint: passed on the changed PHP files.
- `php artisan view:cache`: passed.
- `npm run build`: passed, including the existing optional `fontaine` fallback warning.

### Commands run

```sh
php artisan migrate --no-interaction
vendor/bin/pint app/Actions/Employer/UnlockVacancyCandidates.php app/Actions/Employer/SelectVacancyPreviewCandidate.php app/Http/Controllers/Admin/SettingsController.php app/Http/Controllers/Employer/ApplicationController.php app/Http/Controllers/Employer/CandidateController.php app/Http/Controllers/Employer/DashboardController.php app/Http/Requests/Admin/UpdateCandidateUnlockPricingRequest.php app/Models/Vacancy.php app/Services/CandidateAccess/CandidateUnlockPricing.php config/LivWork.php database/migrations/2026_12_09_071502_add_preview_student_profile_ids_to_vacancies_table.php --format agent
vendor/bin/pint tests/Feature/EmployerApplicationTest.php tests/Feature/EmployerCandidateTest.php tests/Feature/AdminCandidatePricingTest.php --format agent
php artisan test --compact tests/Feature/EmployerApplicationTest.php tests/Feature/EmployerCandidateTest.php tests/Feature/AdminCandidatePricingTest.php
php artisan view:clear
php artisan view:cache
php artisan route:list --path=admin/settings --except-vendor
npm run build
php artisan test --compact
```

### Notes

- `vendor/bin/pint --dirty` remains unavailable because this workspace is not a Git repository; Pint was run on explicit changed files.
- Existing preview tests still pass because the default free preview limit is 1.
- The dashboard recent-application list intentionally hides applications for unpaid vacancies instead of showing locked placeholder rows.

### Next phase

To be confirmed.

## Post-Phase 7: Admin Billing Payment Voiding

Status: Complete

### What changed

- Added a "Void payment" action to each paid row on the admin billing vacancy payments table.
- Voiding sets the `VacancyUnlock` status to `cancelled`, which removes it from paid totals and the paid ledger and revokes the employer's unlocked candidate and applicant access.
- Voided rows retain their amount, currency, paid date, and payment reference for audit.
- Added a "Mark as paid" restore action for voided rows.
- Added a status filter to the payments table: Paid (default), Voided, and All statuses.
- Voided rows show a "Voided" badge.
- Currency filter options now include currencies from both paid and voided unlocks.
- Added confirmation prompts before voiding or restoring a payment.

### Access and product decisions

- Voiding is a status change, not a hard delete, so financial history is retained.
- Only paid unlocks can be voided; only cancelled unlocks can be restored.
- Voided payments immediately stop counting as collected funds and are excluded from the monthly chart and currency totals.
- Voiding revokes employer access because all candidate and applicant access checks require a paid unlock.
- Restoring a payment re-enables access using the original recorded amount and currency.

### New routes and files

- Added `PATCH /admin/billing/{unlock}/void` (`admin.billing.void`).
- Added `PATCH /admin/billing/{unlock}/restore` (`admin.billing.restore`).
- Updated `app/Http/Controllers/Admin/BillingController.php` with the status filter and `void`/`restore` actions.
- Updated `resources/views/admin/billing/index.blade.php` with the filter, status badge, and action buttons.
- Extended `tests/Feature/AdminBillingTest.php`.

### Verification

- Focused billing tests: 12 passed, 57 assertions.
- Full PHPUnit suite: 242 passed, 1026 assertions.
- Pint: passed on the changed PHP files.
- `php artisan view:cache`: passed.
- `npm run build`: passed, including the existing optional `fontaine` fallback warning.

### Commands run

```sh
vendor/bin/pint app/Http/Controllers/Admin/BillingController.php routes/admin.php tests/Feature/AdminBillingTest.php --format agent
php artisan route:list --path=admin/billing --except-vendor
php artisan test --compact tests/Feature/AdminBillingTest.php
php artisan view:cache
php artisan test --compact
npm run build
```

### Notes

- There is no separate refund ledger or payment-gateway refund call; this is an internal status change against the mocked unlock payment.
- The paid date is retained when voiding so admins can still identify when the original payment was recorded.

### Next phase

To be confirmed.

## Post-Phase Update: Candidate Shortlisting and Hidden Contact Details

Status: Complete

### What was built

- Employers can shortlist qualified candidates from the employer candidate profile page.
- The profile page shows a toggleable "Short List Candidate" / "Remove from shortlist" button plus a shortlist status badge.
- Shortlisting is allowed for free-preview candidates and paid-unlocked candidates, only while the vacancy is open.
- The qualified candidates list marks shortlisted profiles with a bookmark icon and a "Shortlisted" label.
- Removed the large inline free-preview candidate profile card from the candidates page; the free preview candidate is shown only in the candidate list.
- The "Short List Candidate" button uses a new orange button variant.
- Removed email and phone from the employer candidate profile in both the free-preview and paid-unlocked states.
- Removed email and phone from the employer applicant detail page and removed the Contact column from the applicant list.
- The generated resume PDF hides the student's email and phone when downloaded by an employer, using a `showContact` flag; the student's own resume download keeps them.

### Database decisions

- Added a nullable `shortlisted_at` timestamp to `job_matches`.
- Reused the existing unique candidate-per-vacancy match row rather than introducing a separate shortlist table.
- `RefreshVacancyJobMatches` upserts matches, so shortlist timestamps survive routine refreshes; closing a vacancy still removes matches (and therefore its shortlist state).

### New routes and files

- Added `POST /employer/vacancies/{vacancy}/candidates/{studentProfile}/shortlist` (`employer.vacancies.candidates.shortlist`).
- Added `app/Actions/Employer/ToggleCandidateShortlist.php`.
- Updated `app/Models/JobMatch.php` with the `shortlisted_at` cast, a `shortlisted` scope, and an `isShortlisted()` helper.
- Updated `app/Http/Controllers/Employer/CandidateController.php` to pass shortlisted ids, pass the current shortlist state, and toggle it with ownership/open/qualified/access guards.
- Updated `app/Http/Controllers/Employer/ApplicationController.php` and `app/Http/Controllers/Student/ResumeController.php` to pass the resume `showContact` flag.
- Updated the candidate, applicant, and resume Blade views.
- Extended `tests/Feature/EmployerCandidateTest.php`, `tests/Feature/EmployerApplicationTest.php`, and `tests/Feature/StudentProfileAssetsTest.php`.

### Verification

- Focused candidate/applicant/shortlist tests: 53 passed, 205 assertions.
- Full PHPUnit suite: 252 passed, 1059 assertions.
- Pint: passed on the changed PHP files.
- `php artisan view:cache`: passed.
- `npm run build`: passed, including the existing optional `fontaine` fallback warning.
- Application routes: 87 total.

### Commands run

```sh
php artisan make:migration add_shortlisted_at_to_job_matches_table --table=job_matches --no-interaction
php artisan migrate --no-interaction
vendor/bin/pint app/Actions/Employer/ToggleCandidateShortlist.php app/Http/Controllers/Employer/CandidateController.php app/Http/Controllers/Employer/ApplicationController.php app/Http/Controllers/Student/ResumeController.php app/Models/JobMatch.php routes/employer.php database/migrations/2026_12_10_091350_add_shortlisted_at_to_job_matches_table.php tests/Feature/EmployerCandidateTest.php tests/Feature/EmployerApplicationTest.php tests/Feature/StudentProfileAssetsTest.php --format agent
php artisan test --compact tests/Feature/EmployerCandidateTest.php tests/Feature/EmployerApplicationTest.php tests/Feature/StudentProfileAssetsTest.php
php artisan test --compact
npm run build
php artisan view:cache
php artisan route:list --path=employer/vacancies --except-vendor
```

### Notes

- Shortlisting is a per-vacancy pipeline marker, not a contact reveal; email and phone stay hidden from employers everywhere.
- Applicant pages continue to allow status changes and resume downloads after a paid unlock, but no longer expose contact details.

### Next phase

To be confirmed.

## Post-Phase Feature: Candidate Meeting Requests

Status: Complete

### What was built

- The employer candidates page shows one violet "Schedule a meeting" card in the right column, above Candidate access, with the note "Send request to admin to schedule a meeting with the shortlisted candidates."
- The card requests a single meeting for the vacancy's shortlisted candidates; with none shortlisted it prompts to shortlist first, and it shows requested/scheduled status once sent.
- Added a "Shortlisted" tab beside "All qualified" that lists only shortlisted candidates to review them; the shortlist is changed on the candidate profile, where "Remove from shortlist" is a red button.
- Shortlisted rows keep a violet tint on both tabs.
- Added an admin Meeting requests console showing the employer, vacancy, current shortlisted candidates, and status, with icon-only schedule/decline/reopen/cancel actions.
- The schedule icon opens an appointment page for the request (`/admin/meeting-requests/{meetingRequest}`) listing the vacancy's shortlisted candidates; each has a Notify button that stores an in-app notification to the jobseeker and marks the request scheduled. Once notified, the button becomes a disabled "Notified" and repeat notifies are blocked. The page stays reachable from scheduled and declined rows, with All/Still pending/Notified filters and per-candidate Pending/Notified badges so admins can see who still needs a notification; declined requests cannot notify until reopened.
- Jobseekers see appointment requests on a Pending appointments page (`/student/appointments`), linked from the student navigation and surfaced with an alert on the student dashboard when new requests arrive. The row's Schedule button (replacing Mark as read) opens a payment page (`/student/appointments/{notification}/schedule`) where the jobseeker picks the meeting date/time, sees the deposit breakdown (admin-configurable, defaults USD 100 total / 65 refundable if attended but not selected / 35 non-refundable, nothing refunded if hired), must tick the agreement checkbox to enable Pay, and pays via PayPal or Fonepay sandbox checkout. With no sandbox keys configured, a built-in demo approval screen simulates the gateway; setting `PAYPAL_*`/`FONEPAY_*` env keys switches to the real gateways without code changes. Paid appointments are unique per meeting+candidate, show Scheduled on the list, and appear as Booked on the admin appointment page.
- Added a pending meeting-request count and link on the admin dashboard and admin sidebar.
- Admin Settings can update the jobseeker appointment deposit and refundable amounts (persisted in `platform_settings`, defaults USD 100 / USD 65); new payments snapshot the configured amounts.
- Billing now has Vacancy Payment and Job Seeker Payment submenu entries in the admin sidebar (no page tabs). Jobseeker rows show the employer's interview outcome badge (Pending/Hired/Denied) and expose Refund (refundable portion; PayPal capture refund in sandbox, manual/demo marked otherwise) only while paid and not hired — hired (deposit kept) and already-refunded rows show no Refund button; the admin Mark-hired action was removed because the employer's Scheduled-tab dropdown owns the outcome (Hired keeps the deposit, shown as "Deposit kept", Denied leaves it refundable). The amount column was removed from the jobseeker ledger. The same Refund guard applies on the admin appointment page for booked candidates. The jobseeker segment gained a monthly collected-vs-refunded line chart (new reusable `x-line-chart` component), and the admin dashboard overview shows a combined chart of total collected (vacancy + jobseeker payments) vs jobseeker refunds over the last 12 months.
- Employer candidates page gained a Scheduled tab (`?tab=scheduled`) listing candidates who paid the deposit (no Match/Access columns), with a Pending/Hired/Denied dropdown per candidate saved via `PATCH .../scheduled-status` and confirmed by an auto-dismissing "Record updated." toast (app layout flash messages now render as toasts).
- Brand renamed from LandReady to LivWork everywhere user-facing (`config/livwork.php`, `LIVWORK_*` env keys, app name, views, docs); database names intentionally unchanged.
- Google social login (Socialite): Admin → Services → Google Login page manages enable/client ID/encrypted secret/redirect URI (env fallbacks supported). New Google users are created as job seekers without auto-linking to password accounts, then forced through `/onboarding/role` (`EnsureRoleConfirmed` middleware, `users.role_confirmed_at`) to pick Job Seeker/Employer/Shared Residence (host becomes verified); returning linked users sign in directly and suspended accounts are refused.
- Auth hardening: login throttled to 5/min per email+IP and 20/min per IP, forgot/reset-password and registration endpoints throttled to 5/min, passwords require 12+ mixed-case letters/numbers/symbols, and a `SecureHeaders` middleware adds nosniff/SAMEORIGIN/referrer/permissions/HSTS-on-HTTPS headers.

### Database decisions

- New `meeting_requests` table: `vacancy_id` (unique), `company_id`, `requested_by`, `status`, `scheduled_at`, timestamps.
- One meeting request per vacancy; reopening a declined request reuses the row.
- Shortlisted candidates are derived from `job_matches.shortlisted_at` rather than snapshotted, so the admin sees the current shortlist.
- Status enum `MeetingRequestStatus` with `pending`, `scheduled`, and `declined` states.

### New routes and files

- Added `POST /employer/vacancies/{vacancy}/candidates/meeting` (`employer.vacancies.candidates.meeting`).
- Added `GET /admin/meeting-requests` (`admin.meeting-requests.index`) plus `PATCH .../{meetingRequest}/schedule|decline|reopen`.
- Added `GET /admin/meeting-requests/{meetingRequest}` (`admin.meeting-requests.show`) and `POST /admin/meeting-requests/{meetingRequest}/notify` (`admin.meeting-requests.notify`).
- Added `GET /student/appointments` (`student.appointments.index`), `GET /student/appointments/{notification}/schedule` (`student.appointments.schedule`), `POST /student/appointments/{notification}/pay` (`student.appointments.pay`), demo approval routes (`student.appointments.payments.demo`, `.demo.approve`), and gateway return/cancel routes (`student.appointments.payments.return`, `.cancel`).
- Added `PUT /admin/settings/appointment-deposit` (`admin.settings.appointment.update`) and the billing refund route (`admin.billing.appointments.refund`); the earlier forfeit endpoint was removed when the employer dropdown became the source of the hired outcome.
- Added the standard `notifications` table migration, `app/Notifications/MeetingAppointmentRequestedNotification.php` (database channel), `app/Http/Controllers/Student/AppointmentController.php`, and `resources/views/student/appointments/index.blade.php`.
- Added `appointment_payments` migration/model/factory, `AppointmentPaymentStatus` enum, `CreateAppointmentPayment` action, `PayPalGateway`/`FonepayGateway` services (sandbox when keys configured, demo approval otherwise), and `student/appointments/schedule.blade.php` + `demo.blade.php`; deposit amounts live in `config/LivWork.php` (`appointment`).
- Added `app/Enums/MeetingRequestStatus.php`, `app/Models/MeetingRequest.php`, `app/Actions/Employer/RequestVacancyMeeting.php`, `app/Http/Controllers/Admin/MeetingRequestController.php`, `database/factories/MeetingRequestFactory.php`, and the `create_meeting_requests_table` migration.
- Added `meetingRequests` relationships on `Vacancy` and `Company`.
- Updated `CandidateController@index` to add the `tab=shortlisted` filter, pass the single meeting request, and added vacancy-level `requestMeeting` with ownership/open/shortlist guards.
- Updated the candidates page (tabs and aside meeting card) and the list partial (removed the per-row meeting block; shortlist changes are done on the candidate profile).
- Added violet button and badge variants.
- Added `resources/views/admin/meeting-requests/index.blade.php` plus admin navigation and dashboard links.
- Added `tests/Feature/AdminMeetingRequestTest.php` and extended `tests/Feature/EmployerCandidateTest.php`.

### Verification

- Focused employer candidate tests: 34 passed, 156 assertions.
- Focused admin meeting request tests: 11 passed, 47 assertions.
- Focused student appointment tests: 11 passed, 56 assertions.
- Focused admin billing tests: 17 passed, 86 assertions.
- Focused admin pricing/settings tests: 9 passed, 38 assertions.
- Focused authentication/security tests: 12 passed, 58 assertions (login throttling, reset throttling, weak-password rejection, security headers, LivWork brand).
- Focused Google login tests: 9 passed, 51 assertions (Socialite-faked signup, onboarding, conflict/suspended blocks, encrypted settings).
- Full PHPUnit suite: 305 passed, 1328 assertions.
- Pint: passed on the changed PHP files.
- `php artisan view:cache`: passed.
- `npm run build`: passed, including the existing optional `fontaine` fallback warning (CSS `app-D50eJQQT.css`).

### Commands run

```sh
php artisan migrate:rollback --step=1 --no-interaction
php artisan migrate --no-interaction
php artisan notifications:table --no-interaction
php artisan migrate --no-interaction
vendor/bin/pint <changed PHP files> --format agent
php artisan test --compact tests/Feature/EmployerCandidateTest.php tests/Feature/AdminMeetingRequestTest.php tests/Feature/StudentAppointmentTest.php
php artisan test --compact
npm run build
php artisan view:clear
php artisan view:cache
```

### Revision

- The first build attached a meeting request to an individual shortlisted candidate. Reworked to a single vacancy-level request placed in the right column above Candidate access, with a Shortlisted tab for reviewing and updating the shortlist.

### Notes

- Meeting requests are a workflow handoff to admins; they do not reveal candidate contact details to employers.
- Requests are only available while the vacancy is open and at least one candidate is shortlisted.

### Next phase

To be confirmed.

## Post-Phase Update: Public Footer Navigation, About and Contact Pages

Added a SEEK-style multi-column footer for guests on public (no-login-required) pages, plus public About and Contact pages with a working contact form. No migration was needed.

### What changed

- New `resources/views/components/site-footer.blade.php` (`x-site-footer`): brand column plus Job Seeker, Employers, Shared Residence, About Us, and Contact columns and a legal bottom bar. Account links preselect the registration role via `?role=student|employer|host`.
- `x-layouts.app` renders the expanded footer only for guests (`@guest`); authenticated users (including Admin, which wraps the app layout) keep the previous minimal footer. The auth layout footer is unchanged.
- New public routes: `GET /about` (`about`), `GET /contact` (`contact`), `POST /contact` (`contact.store`, `throttle:contact`).
- `ContactController@store` validates via `StoreContactMessageRequest` (name/email required, subject optional, message max 5000), sends a markdown `ContactMessageMail` (reply-to = sender) to `config('livwork.contact.email')` (`LivWork_CONTACT_EMAIL`, falling back to `MAIL_FROM_ADDRESS`), and redirects back with the existing `status` toast. The `contact` rate limiter (5/minute per IP) lives in `AppServiceProvider` next to `location-autocomplete`.
- `resources/views/about.blade.php` reuses homepage mission/how-it-works content with role-specific join CTAs; the homepage section gained `id="how-it-works"` for the footer anchor.
- `resources/views/auth/register.blade.php` honours a validated `?role=` query value (invalid values fall back to Job Seeker); `CreateNewUser` validation is unchanged.
- `LivWork_CONTACT_EMAIL` added to `config/livwork.php` (`contact.email`) and `.env.example`.

### Verification

- Focused public footer tests: 8 passed, 93 assertions (guest visibility on `/`, job/housing index and detail pages; authenticated hiding; About/Contact rendering; contact mail delivery, validation, and rate limiting; register role preselection).
- Full PHPUnit suite: 343 passed, 1566 assertions.
- Pint passed on the changed PHP files.
- `npm run build` passed; `php artisan view:cache` passed (views cleared afterwards for local dev).
- Routes: 114 app routes (`--except-vendor`), +3 Fortify verification routes (117 total).

### Commands run

```sh
php artisan make:controller ContactController --no-interaction
php artisan make:request Contact/StoreContactMessageRequest --no-interaction
php artisan make:mail ContactMessageMail --markdown=emails.contact-message --no-interaction
php artisan make:test PublicFooterTest --phpunit --no-interaction
vendor/bin/pint <changed PHP files> --format agent
php artisan test --compact tests/Feature/PublicFooterTest.php
php artisan test --compact
npm run build
php artisan view:clear
php artisan view:cache
```

### Notes

- The contact form is mail-only (no database persistence); local delivery uses the `log` mailer until production SMTP is configured.
- No Privacy/Terms or social links were added, to avoid dead links.

### Next phase

To be confirmed.

## Post-Phase Update: Public Footer Navigation (continued), Admin CMS Pages Backend

### Admin CMS pages (TinyMCE + HTMLPurifier)

Added an admin backend for creating public pages (`/admin/pages`) with a TinyMCE rich-text editor for the page content/description, draft/published workflow, and HTMLPurifier sanitization; published pages are served at `/pages/{slug}`. Static `/about` and `/contact` are unchanged.

- Dependencies approved and installed: `mews/purifier` 3.4.4 (Composer, config published to `config/purifier.php` with an expanded default allowlist: headings, lists, links, images, tables, blockquotes, code, figures) and `tinymce` 8.11.1 (npm, GPL self-hosted build).
- `pages` migration/model/factory: title, unique slug, long-text content, nullable meta description, indexed status (`PageStatus` enum Draft/Published with `published()` scope); migration run locally.
- `Admin\PageController` resource (except show) in the existing `auth` + `role:admin` group (`admin.pages.*`), sidebar "Pages" link, index with stat shortcuts/search/status filter and view/edit/delete actions, create/edit sharing `admin/pages/_form.blade.php`.
- `SavePageRequest`: admin-only authorize; slug auto-generated from title when blank, lowercased, `alpha_dash`, unique ignoring the current page, reserved slugs blocked (about, contact, jobs, housing, admin, login, register, pages, student, employer, host, etc.); content required and non-empty after sanitizing; meta description optional; status enum.
- `PageContentSanitizer` service wraps HTMLPurifier; content is cleaned on save (admin controller) and again on public output (public controller). Scripts, event handlers, and unsafe markup are stripped.
- Editor: `resources/js/components/rich-editor.js` (TinyMCE classic, oxide skin, lists/link/image/table/code/wordcount plugins, LivWork-matched content styles) dynamic-imported from `app.js` only when `[data-rich-editor]` is present, so public pages never load it; the textarea remains a no-JS fallback. Public output uses a `.cms-content` component layer in `app.css`.
- Public route `GET /pages/{page:slug}` (`pages.show`) through the public `PageController`; only Published pages render, drafts/unknown slugs 404.

### Verification

- Focused admin page tests: 11 passed, 52 assertions. Focused public footer tests still pass.
- Full PHPUnit suite: 354 passed, 1618 assertions.
- Pint passed on changed PHP files (reformatted published `config/purifier.php`).
- `npm run build` passed (rich-editor code-split into its own ~1.2MB lazy chunk; existing fontaine/chunk-size warnings only).
- `php artisan view:cache` passed (views cleared afterwards).
- Routes: 121 app routes (`--except-vendor`), +3 Fortify verification routes (124 total).

### Commands run

```sh
composer require mews/purifier --no-interaction
npm install tinymce
php artisan vendor:publish --provider="Mews\Purifier\PurifierServiceProvider" --no-interaction
php artisan make:model Page --migration --factory --no-interaction
php artisan make:controller Admin/PageController --resource --no-interaction
php artisan make:controller PageController --no-interaction
php artisan make:request Admin/SavePageRequest --no-interaction
php artisan make:class Services/Pages/PageContentSanitizer --no-interaction
php artisan make:test AdminPageTest --phpunit --no-interaction
php artisan make:enum PageStatus --no-interaction
php artisan migrate --no-interaction
vendor/bin/pint <changed PHP files> --format agent
php artisan test --compact tests/Feature/AdminPageTest.php tests/Feature/PublicFooterTest.php
php artisan test --compact
npm run build
php artisan view:clear
php artisan view:cache
```

### Notes

- Editor images are inserted by URL only; uploads and page revisions remain deferred.
- Editor skin fix: when bundled by Vite, TinyMCE guessed its base URL from the admin route and requested `/admin/pages//skins/ui/oxide/skin.css` (404), so the editor never activated. `scripts/copy-tinymce-skins.mjs` now copies the oxide UI skin and default content skin into `public/tinymce/skins/` (wired into `npm run build`), and `rich-editor.js` loads them via absolute `skin_url`/`content_css` (the bundled `skin.min.css` import was removed). Verified end-to-end with headless Chrome over CDP: `.tox-tinymce` renders, skins return 200, and there are no console errors; `app.js` now logs editor loader failures instead of swallowing them.
- Footer links were not made dynamic; add Privacy/Terms footer entries when those CMS pages are published.

### Next phase

To be confirmed.

## Post-Phase Update: Job Seeker Payments UI/UX Redesign

Converted the admin Job Seeker Payments segment (`/admin/billing?segment=jobseeker`) from an 8-column table to status-tinted payment cards, matching the meeting-requests/users/properties card language. Markup/styling only — no routes, forms, labels, or behaviour changed (Vacancy Payment segment untouched).

- Card tints by payment status: violet Paid (refundable), emerald Forfeited/Hired (Deposit kept), sky RefundedPartial, amber Pending, muted Cancelled; avatar tile tinted to match.
- Card header: candidate initials avatar, linked candidate name, payment-status + interview-status badges, briefcase vacancy meta, building employer, map-pin location, envelope email; right-aligned Deposit block (`amountLabel()` + `:amount refundable`).
- Divider meta row: Appointment (`scheduled_for`), Paid (`paid_at`), Gateway (PayPal/Fonepay + mode), Reference (refund/gateway/PRN chip). Footer row: refunded date when present, opposite the unchanged Refund form/button (shown only while Paid and not Hired, same confirm text). Segment Apply filters button gained a funnel icon.
- Verification: `AdminBillingTest` + `AdminDashboardChartTest` 18 passed, 94 assertions; `npm run build` and Blade view cache passed.

## Post-Phase Update: Jobseeker Appointment Rejection

Added a Reject option for jobseekers on `/student/appointments` (`PATCH /student/appointments/{notification}/reject`, `student.appointments.reject`), with icon-enhanced UI.

- Rejection state is stored on the appointment notification’s data (`rejected_at`, `rejection_reason`); the notification is marked read, any pending checkout payment is cancelled, and paid appointments cannot be rejected. Repeating a rejection is idempotent (no duplicate notifications). Optional reason validated (max 500).
- Guards: `schedule`, `pay`, `demo`, `demoApprove`, and `paymentReturn` redirect rejected requests back to the index, so a rejected appointment can never be scheduled or paid.
- Employer (company user) + all admins are notified via `AppointmentRejectedNotification` (database + mail; admin → appointment page, employer → candidates page); the jobseeker is not notified.
- UI: icon actions (eye View vacancy, calendar-check Schedule/Scheduled, x-circle Reject/Rejected), Alpine expandable reject panel with optional-reason textarea and Confirm rejection / Keep appointment actions, rose-tinted Rejected rows (badge with x icon, date, reason). Admin appointment page shows a Rejected badge + disabled action for candidates who rejected.
- Verification: `AppointmentRejectionTest` 10 passed, 65 assertions; related suites (StudentAppointment, AdminMeetingRequest, AppointmentReminder, EmployerReschedule) 36 passed, 178 assertions; full suite 364 passed, 1683 assertions; Pint, production build, and Blade view cache passed. Routes: 122 app routes (+3 Fortify = 125).

## Post-Phase Update: Header Notification Bell

Added a global notification bell to the app header for all signed-in roles (job seeker, employer, admin, shared residence), so updates no longer require visiting every section.

- New `x-notification-bell` component (desktop beside the account menu, mobile beside the menu button): bell icon, rose unread-count badge (99+ cap, announced via aria-label), Alpine dropdown listing the latest 10 unread notifications (message + relative time, "+N more" footer, empty state), an item click that marks the notification read and redirects, and a Mark all as read action.
- Data via a view composer on `components.layouts.app` in `AppServiceProvider` (unread count + latest 10 ordered by `created_at`/`id` desc), shaped by `App\Services\Notifications\NotificationPresenter` (`messageFor`/`urlFor`): job seeker → Pending appointments; admin → meeting-request appointment page; employer → candidates (Scheduled tab for reminders/reschedules); host → host dashboard. No database queries in Blade.
- `NotificationController` + routes `POST /notifications/{notification}/read` (own-notification 404 guard, mark read, redirect to presenter URL) and `POST /notifications/read-all` (mark all read, back with status). Covers all four database notification types (requested, reminder, rescheduled, rejected); guests see no bell.
- Verification: `HeaderNotificationsTest` 11 passed, 40 assertions; full suite 375 passed, 1723 assertions; Pint, production build, and Blade view cache passed. Routes: 124 app routes (+3 Fortify = 127).
- Fix: the mobile bell instance showed on desktop because the component root had a hardcoded `class="relative"` before the attribute bag, producing a duplicate `class` attribute that browsers resolve in favor of the first — `md:hidden` was ignored. Moving `relative` into `$attributes->merge()` (single merged class) hides the mobile bell on desktop again; regression-asserted in `HeaderNotificationsTest`.

## Post-Phase Update: Header Profile Photos

The header account avatar (desktop account button + dropdown identity, mobile-nav identity row) now shows the user’s uploaded profile photo next to their name, replacing the initial letter; users without a photo keep the initial-letter tile.

- New `User::profilePhotoUrl()`: job seekers → `StudentProfile.avatar_url`, shared residences → `HostProfile.avatar_url`, otherwise null.
- Shared residences had no photo capability, so it was added mirroring job seekers: `host_profiles.avatar_path` migration (run locally), `HostProfile.avatarUrl()` accessor, `UploadHostProfilePhoto` action (`host-avatars/{user_id}`, public disk), `StoreHostProfilePhotoRequest` (verified host; JPG/PNG/WebP, max 5MB) + `Host\ProfilePhotoController`, routes `POST/DELETE /host/profile/photo`, a Profile photo card on `/host/profile`, and the student-preview card uses the photo when present. Employers/admins keep the initial fallback.
- Verification: `HeaderProfilePhotoTest` 6 passed, 30 assertions; full suite 381 passed, 1753 assertions; Pint, production build, and Blade view cache passed. Routes: 126 app routes (+3 Fortify = 129).

## Post-Phase Update: Admin Refunds Section

Added a **Refunds** group to the admin sidebar (mirroring Billing) with **Pending** and **Refunded** sub-menus at `/admin/refunds?segment=pending|refunded` (`admin.refunds.index`, default Pending).

- **Pending** lists employer-denied jobseekers whose refundable deposit is still held (`AppointmentPayment::pendingRefund()` scope: `Paid` + `interview_status = denied`); amber cards with a Refund action. **Refunded** lists `RefundedPartial` payments (sky cards, refunded date + reference, no action). Search, pagination, and pending/refunded count/amount stat cards included.
- Refund gateway logic extracted from `BillingController` into the shared `App\Actions\Admin\RefundAppointmentPayment` action; the new `PATCH /admin/refunds/{payment}/refund` (`admin.refunds.refund`) and the existing Billing refund route both use it with identical behavior/messages.
- Verification: `AdminRefundTest` 6 passed, 45 assertions; `AdminBillingTest` still passing; full suite 400 passed, 1869 assertions; Pint, production build, and Blade view cache passed. Routes: 128 app routes (+3 Fortify = 131).

## Post-Phase Update: Employer Scheduling Notification with Candidate Contact Details

When a jobseeker completes the deposit payment and sets the interview schedule, the employer (company owner) now receives an `AppointmentScheduledNotification` (database + queued mail) — previously no notification was sent at scheduling time.

- The email/in-app message includes the candidate's account email and WhatsApp (mobile) number from the profile `phone` field (with a "not provided" fallback), plus `candidate_email`/`candidate_phone` in the notification data, so the employer can agree the interview contact medium. Header-bell clicks and the mail button deep-link to the employer's Scheduled tab.
- Scoped exception to hidden contact details: this scheduling notification is the only employer-facing surface showing jobseeker email/phone; candidate/applicant pages and employer-downloaded resumes remain hidden.
- Verification: `StudentAppointmentTest` 13 passed, 67 assertions; `HeaderNotificationsTest` 12 passed, 42 assertions; full suite 403 passed, 1883 assertions; Pint, production build, and Blade view cache passed.

## Post-Phase Update: Host Listing Area/Dimensions, Google Maps Link, and Multiple Photos

Shared-residence (host) listings gained two optional fields on the create/edit form:

- **Area / dimensions** (`properties.area_dimension`, free text max 80): size/dimensions of the room, house, or apartment in any unit (e.g. “15 × 16 ft · 240 sq ft”), shown on the public listing Room details and as a housing-board card badge.
- **Google Maps link** (`properties.google_maps_url`, max 2048): host pastes their Google Maps share link; validated to http(s) Google hosts (`maps.app.goo.gl`, `goo.gl`, `google.*` incl. regional). The public page shows a Location card with a “View on Google Maps” button (new tab) when set.
- **Multiple photos** verified as already supported (create: up to 8 per upload; edit page Photos card adds/removes more batches) and now covered by a create-with-two-photos test.
- Verification: `HostPropertyTest` 18 passed, 102 assertions; full suite 407 passed, 1907 assertions; Pint, production build, and Blade view cache passed. Migration applied locally.

## Post-Phase Update: Applicant Free Previews with Shortlist/Schedule Parity

Applicants now mirror qualified candidates:

- **Separate admin setting** “Free applicant previews” (`applicant_unlock.free_preview_limit`, default 1, max 50) in Admin → Settings, independent of the candidate limit.
- **Persisted preview selection** (`SelectVacancyPreviewApplicant`, `preview_applicant_profile_ids` on the vacancy): ranked by JobMatch score (no match last), existing previews preserved, median-outward fill, withdrawn applications excluded, open vacancies only.
- **Access:** preview applicants are fully visible and shortlistable; application status changes and resume downloads remain paid-unlock only. Locked applicants render blurred with an unlock banner; limit 0 keeps the previous fully-locked card.
- **Schedule parity:** `POST /employer/applications/{application}/shortlist` ensures a JobMatch row and toggles the shared shortlist, so any applicant can join the vacancy meeting request → admin notify → deposit payment → Scheduled tab (with interview status + reschedule), even below the match threshold. Candidates-page Shortlisted/Scheduled tabs include them with profile links to the applicant page.
- Verification: `ApplicantFreePreviewTest` 4 passed, 49 assertions; full suite 411 passed, 1956 assertions; Pint, production build, and Blade view cache passed. Migration applied locally.

## Post-Phase Update: Vacancies Listing Shortlisted Shortcut and De-duplicated Actions

- Employer vacancies listing now shows an orange **“N shortlisted”** badge-button before the Candidates badge whenever any qualified candidate or applicant is shortlisted (new `shortlisted_job_matches_count`), linking to the candidates Shortlisted tab. The duplicate right-hand Candidates/Applicants ghost buttons were removed; left-side count badges remain the navigation, with Edit/Publish/Close on the right.
- Fixed the applicant-only dead end: the candidates page no longer hides its tabs behind “No qualified candidates yet” when shortlisted candidates exist (qualified count 0), so shortlisted applicants are viewable.
- Verification: `EmployerCandidateTest` 36 passed, 168 assertions; full suite 413 passed, 1968 assertions; Pint, production build, and Blade view cache passed.

## Post-Phase Update: Meeting-Lifecycle Notifications to Related Parties

Every meeting/appointment lifecycle update now notifies the related parties (database + queued mail):

- Employer meeting request (new/re-requested) → all admins (`MeetingRequestSubmittedNotification`; fixes the missing admin header-bell notification; repeats while pending do not re-notify).
- Admin schedule/decline/reopen and first-notify Scheduled transition → employer (`MeetingRequestStatusNotification`, transition-only).
- Jobseeker scheduling → employer **and admins** (`AppointmentScheduledNotification` widened to admins).
- Employer interview-status change (actual changes only) → jobseeker + admins (`InterviewStatusUpdatedNotification`, tailored messages).
- Admin deposit refund (shared `RefundAppointmentPayment` action) → jobseeker (`AppointmentRefundedNotification` with amount + reference).
- Verification: `MeetingNotificationsTest` 7 passed, 38 assertions; full suite 420 passed, 2006 assertions; Pint, production build, and Blade view cache passed.

## Post-Phase Update: Account Settings Password Change for All Categories

New shared Account settings page (`/account/settings`) linked from the account dropdown and mobile nav for every signed-in category (job seeker, employer, shared residence, admin):

- Password accounts get a change-password form posting to Fortify's existing `PUT /user/password` (current password required; 12+ mixed-case/number/symbol rules with confirmation; translated success toast via a custom `PasswordUpdateResponse` binding).
- Google accounts are excluded server-side in `UpdateUserPassword` (`User::hasGoogleAccount()`), not just hidden in the UI — direct password-update calls on Google accounts are rejected, and their settings page explains Google manages the password.
- Verification: `AccountSettingsTest` 5 passed, 68 assertions (all four categories change password and can sign in with it; wrong/weak/mismatched rejected; Google blocked; guests redirected); full suite 425 passed, 2074 assertions; Pint, production build, and Blade view cache passed.

## Post-Phase Update: Custom Staff Roles with Segment-Based Admin Access

Admins can now define custom staff roles under the new **Role Management** section (`/admin/role-management`) and assign them to staff accounts they create (admin-set initial password, verified immediately):

- Staff keep `role=admin` plus a nullable `staff_role_id` (`admin_roles` with per-segment `segments` JSON). No staff role = super admin with full access, so existing admins/tests are unaffected. Employer/jobseeker/shared-residence flows are untouched.
- Segments mirror the sidebar (Overview, Users, Billing, Refunds, Meeting requests, Pages, Google Login, Settings, Role Management), each **none/view/manage**. Enforcement is server-side via `EnsureAdminSegmentAccess` middleware regrouping every admin route; the sidebar and dashboard hide inaccessible sections/widgets, and staff without Overview land on their first permitted segment. Role managers can't grant full access or change their own role; roles in use can't be deleted.
- Meeting-lifecycle admin notifications are segment-filtered (`adminsWithSegment` scope) so restricted staff only receive bell/email for Meeting requests segment access.
<<<<<<< HEAD
- The section is split into two sub-menus for clarity: **Role Manage** (`/admin/role-management/roles`, role CRUD + segment levels; Create role card first, Staff roles below) and **Staff Manage** (`/admin/role-management/staff`, staff creation/assignment/suspension); the old `/admin/role-management` URL redirects to Role Manage. Related fix: the TinyMCE content textarea dropped its native `required` attribute (hidden controls can silently block submission); content remains required server-side.
- Verification: `AdminRoleManagementTest` 9 passed, 65 assertions; full suite 434 passed, 2139 assertions; Pint, production build, and Blade view cache passed. Migrations applied locally.
=======
- The section is split into two sub-menus for clarity: **Role Manage** (`/admin/role-management/roles`, role CRUD + segment levels; Create role card first, Staff roles below) and **Staff Manage** (`/admin/role-management/staff`, staff creation/assignment/suspension); the old `/admin/role-management` URL redirects to Role Manage.
- Verification: `AdminRoleManagementTest` 9 passed, 66 assertions; full suite 434 passed, 2140 assertions; Pint, production build, and Blade view cache passed. Migrations applied locally.

## Post-Phase Update: Accommodation Reserve Deposit Settings

Admin → Settings gained an **Accommodation reserve deposit** card mirroring the Jobseeker appointment deposit: total reserve amount + refundable amount (defaults USD 100/65), persisted as platform settings via `AccommodationReservePricing` (new `livwork.accommodation_reserve` config; `PUT /admin/settings/accommodation-reserve`, Settings segment manage-gated on save). No reservation charge flow consumes it yet — it configures the amounts for the future accommodation booking flow.
- Verification: `AdminCandidatePricingTest` 11 passed, 48 assertions; full suite 436 passed, 2150 assertions; Pint, production build, and Blade view cache passed.

## Post-Phase Update: Adaptive Housing Photo Gallery with Lightbox

The public housing listing hero was redesigned from a fixed grid (which broke visually with exactly 2 photos) into an adaptive mosaic by photo count: 1 full-width hero, 2 equal halves, 3 as cover + two stacked, 4 as cover + two stacked + a wide last thumb spanning both right columns, 5+ as cover + 2×2 grid with a “+N more photos” overlay beyond 5, plus a photo-count chip and an Alpine lightbox (prev/next, counter, Esc/backdrop close) covering all photos.
- Verification: `PublicPropertyBoardTest` 10 passed, 37 assertions; full suite 439 passed, 2165 assertions; Pint, production build, and Blade view cache passed.

## Post-Phase Update: Housing Inquiry Notifications and Dashboard Card Link

- New `HousingInquiryReceivedNotification` (database + queued mail) to the host on a jobseeker's first inquiry submission for their property (duplicates silent), deep-linked from the header bell to the inquiry page.
- `HousingInquiryStatusUpdatedNotification` covers the other lifecycle updates: host status/response changes notify the jobseeker (change-only), student withdrawals notify the host.
- Host dashboard **Open inquiries** stat card now links to the received-inquiries page (it previously had no href).
- Verification: inquiry notification assertions across `StudentHousingInquiryTest`/`HostHousingInquiryTest`; full suite 443 passed, 2180 assertions; Pint, production build, and Blade view cache passed.

## Post-Phase Update: Admin Notification When Shortlisting After a Scheduled Meeting

- Bug: shortlisting a jobseeker dispatched no notification, so the admin header bell stayed empty (admins were only notified by the later vacancy meeting request, `MeetingRequestSubmittedNotification`).
- New `CandidateShortlistedNotification`: database channel only, intentionally **not** `ShouldQueue` (mirrors `MeetingAppointmentRequestedNotification`) so the bell entry is immediate and worker-independent. Payload: message (`:company shortlisted :candidate for :role.`), `meeting_request_id`, `vacancy_id`, `student_profile_id`, `company_id`; the existing admin presenter arm deep-links to the appointment page.
- Dispatch moved into the shared `ToggleCandidateShortlist` action so both shortlist entry points (qualified candidate `CandidateController::toggleShortlist`, applicant `ApplicationController::toggleShortlist`) notify: only on **add** and only when the vacancy already has a **Scheduled** `MeetingRequest`; recipients `User::adminsWithSegment('meeting_requests')`. No request / Pending / Declined / removal → silent. The `applications.status` shortlisted dropdown path is unchanged.
- Tests: `MeetingNotificationsTest` 7 → 12 tests (69 assertions) covering add-after-scheduled (payload, not-queued, employer/jobseeker not notified, removal silent), no/Pending/Declined silence, real-send admin-bell visibility, applicant parity, and segment filtering. Candidate-path tests fake the queue because `VacancyObserver::saved` otherwise re-runs match refresh synchronously and recomputes the manually seeded match away (404 in `toggleShortlist`).
- Verification: full suite 448 passed, 2211 assertions; Pint passed; no frontend/build change (no Blade/CSS/JS touched), no migration.
- Commands: `php artisan make:notification CandidateShortlistedNotification --no-interaction`; `vendor/bin/pint app/Notifications/CandidateShortlistedNotification.php app/Actions/Employer/ToggleCandidateShortlist.php tests/Feature/MeetingNotificationsTest.php --format agent`; `php artisan test --compact tests/Feature/MeetingNotificationsTest.php` (12 passed); focused employer/admin suites (89 passed); `php artisan test --compact` (448 passed).

## Post-Phase Update: Queued Email When the Admin Notifies a Candidate (Bell First)

- The appointment-page Notify button (`MeetingRequestController::notifyCandidate`) sent only the synchronous database bell notification to the jobseeker; no email was sent. It now sends both in priority order: (1) `MeetingAppointmentRequestedNotification` unchanged — database-only, not queued, so the row exists immediately for the bell count, duplicate guard, and Pending appointments page; (2) new `MeetingAppointmentRequestedMailNotification` — queued, mail-only, subject "Appointment request", action to `/student/appointments`. The duplicate guard returns before both sends, so each fires once per candidate. Locally the mail waits for `queue:work` and lands in `storage/logs/laravel.log`; production SMTP remains deferred.
- Tests: `MeetingNotificationsTest` 12 → 15 (87 assertions): both channels incl. mail subject/action/`via` and queued assertions, duplicate-once via real sends (the guard reads the DB row, unlike `Notification::fake()`), immediate bell row + `SendQueuedNotifications` push; `OverloadHandlingTest` asserts the mail companion is queued while the bell notification stays synchronous.
- Verification: full suite 451 passed, 2230 assertions; Pint passed; no migration or frontend change. Commands: `php artisan make:notification MeetingAppointmentRequestedMailNotification --no-interaction`; Pint on the four changed PHP files; focused suites (60 passed); `php artisan test --compact` (451 passed).

## Post-Phase Update: Pay-and-Schedule Bell + Email to Employer and Admins (Bell First)

- Bug: paying + scheduling sent no visible notification to employer/admins and no email. `AppointmentScheduledNotification` was a single queued `database + mail` notification; locally (`database` queue, no worker) its jobs never ran — 4 stuck in the dev `jobs` table — while phpunit's sync queue masked the failure in tests.
- Fix (same split as the appointment-request notifications): `AppointmentScheduledNotification` is now synchronous database-only for new sends (instant bell for the employer company user + `adminsWithSegment('meeting_requests')` from `AppointmentController::markPaid()`, covering demo/PayPal/Fonepay), and new queued mail-only `AppointmentScheduledMailNotification` carries the former `toMail()` (candidate email/WhatsApp lines; action URL per recipient: employer Scheduled tab, admin appointment page). Bell sends first, mail second. `toMail()` stays on the database class so already-queued legacy jobs (captured database+mail channels) flush correctly on the next `queue:work`.
- Tests: `StudentAppointmentTest` (13 passed, 71 assertions) split across both classes; `MeetingNotificationsTest` (16 passed, 100 assertions) gains mail assertions for employer + admin and a real-send test proving immediate bell rows for both recipients with only mail queued; `OverloadHandlingTest` (9 passed, 53 assertions) flips the queued guard to the mail companion.
- Verification: full suite 452 passed, 2248 assertions; Pint passed; no migration or frontend change. Commands: `php artisan make:notification AppointmentScheduledMailNotification --no-interaction`; Pint on the six changed PHP files; focused suites (50 passed); `php artisan test --compact` (452 passed).

## Post-Phase Update: Paid Candidates Locked Onto the Shortlist

- Employers could previously remove a candidate from the shortlist even after the candidate paid the interview deposit. Removal is now locked once a completed payment exists (`Paid` / `Forfeited` / `RefundedPartial` — the Scheduled-tab set; pending/cancelled checkouts do not lock), via `JobMatch::hasCompletedAppointmentPayment()`.
- UI: both Shortlist cards (candidate profile and applicant profile) replace the red remove button with an info note when locked (`shortlistRemovalLocked` passed by `CandidateController::show` / `ApplicationController::show`). Server-side, the shared `ToggleCandidateShortlist` action aborts 403 on a removal attempt for a paid shortlisted candidate, so hiding the button is not the only defence. Add/remove-unpaid behaviour (incl. the add-after-scheduled-meeting admin bell notification) unchanged.
- Tests: `EmployerCandidateTest` (37 passed, 173 assertions) and `ApplicantFreePreviewTest` (5 passed, 56 assertions) each gain a paid-candidate/applicant case covering the hidden button, the explanatory note, the 403 endpoint, and unchanged `shortlisted_at`.
- Verification: full suite 454 passed, 2260 assertions; Pint, production build, and Blade view cache passed. Commands: Pint on the six changed PHP files; focused suites (42 passed); `npm run build`; `php artisan view:clear`/`view:cache`; `php artisan test --compact` (454 passed).

## Post-Phase Update: Color-Coded Icon Actions on Host Properties

- `/host/properties` row actions (previously text `x-button`s) are now icon-only tinted square buttons following the admin meeting-requests pattern (tinted border/bg/text, hover shift, matching focus ring, `title` + `aria-label`): View = sky eye (listed only), Edit = violet pencil, Publish = emerald up-arrow-in-circle, Close = amber x-in-circle (same status-dependent slot), Delete = rose trash with the existing confirm dialog. Routes, HTTP methods, CSRF, and conditional rendering unchanged — markup/styling only.
- Tests: `HostPropertyTest` (19 passed, 108 assertions) gains an icon-actions test asserting all five `aria-label`s across published + draft listings.
- Verification: full suite 455 passed, 2266 assertions; Pint, production build, and Blade view cache passed. Commands: Pint on the test file; `php artisan test --compact tests/Feature/HostPropertyTest.php` (19 passed); `npm run build`; `php artisan view:clear`/`view:cache`; `php artisan test --compact` (455 passed).

## Post-Phase Update: Housing Registration Upgrade + Admin Review Workflow

- Database (additive, reversible; existing rows backfilled with accommodation category from property/room type; published listings grandfathered): new `properties` columns for category, private address/postal/lat-long + `address_public` (default off), optional weekly/daily rent and utility/internet/cleaning/other fees (whole-unit ints), internet speed, occupancy (available rooms/residents/sharing count/arrangements/furnishing/bed/storage), availability window + advance booking, structured shared-living policies, owner-declared `safety_features` JSON, reservation & protection settings (+ recorded agreement timestamp; deliberately no protected-badge column), review stamps (`submitted_at`, `reviewed_by/at`, `review_reason`), and a new `property_submission_histories` audit table. `PropertyStatus` gains `pending_review`, `changes_requested`, `rejected`, `suspended`.
- Host form (`partials/form`, shared create/edit): category with Alpine-conditional sharing fields, private address fields, optional frequencies/fees with an itemized Alpine move-in estimate (recurring/refundable/one-time kept separate), grouped amenities (Bedroom/Kitchen/Bathroom/Laundry/Connectivity/Building/Location/House; validation cap 12 → 40), structured policies, safety declarations, reservation settings with commitment agreement, photo previews + drag-and-drop, set-cover/reorder, cumulative photo cap (`livwork.property_photos.max_total` = 12). Conditional validation (`requiredIf`): advance booking → period; accepts reservations → advance period + cancellation policy + check-in/out times; agreement timestamp merged in `SavePropertyRequest::prepareForValidation`.
- Submission: draft → submit-for-review gated by `ListingCompleteness` (core fields + category + ≥1 photo + conditional reservation fields) → admin approve (publishes) / reject (reason) / request-information (`changes_requested`), suspend/reactivate for live listings; host corrects and resubmits. Old self-publish route/action replaced (`PATCH submit-review`); every transition writes `property_submission_histories`. Owners get a completeness checklist on edit + an ownership-only public-style preview. Admin: new `housing` segment (existing staff default to none), sidebar link, `/admin/properties` queue with status counts + per-listing completeness, detail page with media review and history. Public pages show the new fields conditionally; precise address renders only when `address_public` — coordinates never render.
- Explicitly deferred (unchanged from plan): booking/availability engine with overlap prevention, reservation lifecycle, and platform-determined Protected Arrival eligibility; map picker (coordinates are stored fields); video walkthrough uploads; country selector list (city autocomplete + paired text country retained).
- Tests: `HostPropertyTest` 19 → 23 (147 assertions: submit-blocked-by-completeness, submit→approve→close replacing the old publish test, conditional reservation validation, set-cover + preview, public fields/privacy); new `AdminPropertyReviewTest` (6 passed, 51 assertions: queue/approve, reject+resubmit, request-information, suspend/reactivate, segment gating incl. view-only staff, non-admin 403). Full suite 465 passed, 2356 assertions; Pint, production build, Blade view cache passed; migrations applied locally. Commands: enum/model/migration/class/controller/test artisan generators listed in `updated.md`; `php artisan migrate --no-interaction`; Pint `--dirty`; focused housing suites (29 + 68 passed); `npm run build`; `php artisan test --compact` (465 passed).

## Post-Phase Update: Stage 2 — Accommodation Reservations with Overlap Prevention

- New dedicated reservation flow (inquiries unchanged): students submit exact check-in/check-out dates (+ guests/message) on published listings that accept reservations; hosts confirm/decline (optional response) from /host/reservations (status-filtered queue, dashboard pending stat + header link); students track and cancel from /student/accommodation-reservations (pending anytime; confirmed only before check-in). New accommodation_reservations table + AccommodationReservationStatus (pending/confirmed/declined/cancelled) + factory; migration applied locally (one index name shortened for MySQL 64-char limit after a partial first run).
- Overlap prevention: AccommodationAvailability counts confirmed reservations overlapping [check_in, check_out) (adjacent stays do not overlap) against capacity = available_rooms (default 1). Request validation enforces available-from/until, min/max stay in calendar months, guest cap, advance horizon (max advance reservation months, then advance-booking months, then 12-month default), current capacity, and same-student duplicate overlap. Confirming revalidates inside a transaction holding the property row lock (ConfirmAccommodationReservation), so concurrent confirmations cannot double-book past capacity; failures redirect with check_in errors and leave the request pending. Editing a listing never touches existing reservations.
- Notifications are synchronous database-only bell entries (request to host, confirmed/declined to student, cancelled to host; email companions deferred to Stage 3 with payment), deep-linked via NotificationPresenter to the reservation pages. Property::isProtectionEligible() computes the platform badge (published + verified host + accepts reservations + agreement recorded) shown publicly as Eligible for protected reservations — never stored or owner-assigned. No charge flow: dormant accommodation-reserve pricing settings remain unconsumed; reservations hold dates only.
- Tests: new AccommodationReservationTest (11 passed, 65 assertions): request + host notification, validation guards, non-accepting 403 / draft 404 / guest login, capacity-1 confirm blocking + adjacent allowance, capacity-2 double confirmation, full-at-request + duplicate rejection, decline, student cancellation rules, cross-owner 404s, eligibility badge, host pages + dashboard count. Full suite 476 passed, 2421 assertions; Pint, production build, Blade view cache passed. Commands: generators + migration listed in updated.md; Pint --dirty; focused housing suites (92 passed); npm run build; php artisan test --compact (476 passed).

## Post-Phase Update: Scheduled-Candidate Interview Chat

- New appointment-scoped chat between employer and scheduled jobseeker, keyed by `appointment_payment_id`. Migration `2026_12_18_075203_create_appointment_messages_table` adds `appointment_messages` (payment FK cascade, sender FK users cascade, body, timestamps, short index `appt_msgs_payment_created_idx`); new `AppointmentMessage` model + factory; `AppointmentPayment` gains `messages()`, `scheduledStatuses()` (`Paid` / `RefundedPartial` / `Forfeited` — the same set as the employer Scheduled tab), `scopeScheduled()` and `isScheduled()`.
- Employer: Scheduled tab candidate cards now show a **Chat** button linking to `/employer/appointments/{payment}/chat`; `CandidateController::chat()/storeMessage()` gate on vacancy ownership (404), open vacancy (403) and scheduled payment (403). Sending stores the message and sends the database-only `AppointmentMessageReceivedNotification` (immediate bell, not queued) to the student.
- Jobseeker: scheduled rows on `/student/appointments` show a **Chat** button linking to `/student/appointments/payments/{payment}/chat`; `AppointmentController::chat()/storeMessage()` gate on owning the payment (404) and scheduled status (403). Sending bell-notifies the employer company owner. `NotificationPresenter` deep-links the new notification for both roles to the respective chat pages.
- UI: shared `x-appointment-chat` component (thread + form) rendered on dedicated `employer/appointments/chat` and `student/appointments/chat` pages; form requests `Employer\StoreAppointmentMessageRequest` / `Student\StoreAppointmentMessageRequest` validate body 2–5000 chars. No email companion (bell-only), noted under Deferred.
- Tests: new `AppointmentChatTest` (5 passed, 55 assertions): employer chat link on scheduled tab + chat page + message creation + student bell/redirect; jobseeker reply + employer bell/redirect + Pending appointments Chat link; pending-payment 403s for both sides + no scheduled-tab link + zero rows; cross-employer/cross-student 404s, guest login redirect, empty-body validation; hired/refunded scheduled states keep access. Full suite 520 passed, 2728 assertions; Pint, production build, Blade view cache passed. Commands: model/notification/request/test generators, `php artisan migrate --no-interaction`, Pint `--dirty`, focused suites (91 passed), `npm run build`, `php artisan view:clear`/`view:cache`, `php artisan test --compact` (520 passed).
- Follow-up: student dashboard now has an emerald **Scheduled interviews** stat card (count of the student's `AppointmentPayment::scheduled()` rows) linking to new `/student/appointments/scheduled` (`student.appointments.scheduled`, `AppointmentController::scheduled`). The page paginates the student's scheduled vacancy posts with title/company/location/scheduled date/deposit paid/Scheduled badge plus View vacancy and Chat buttons; pending/cancelled rows and other students' appointments are excluded. Tests extended to 6 passed / 68 assertions in `AppointmentChatTest`; full suite 521 passed, 2741 assertions; Pint, production build, Blade view cache passed.
- Admin account details UI: added reusable `x-detail-item` component (`resources/views/components/detail-item.blade.php`) with tone-tinted icon chips and tile layout; updated `resources/views/admin/users/show.blade.php` so every field label (account metadata, job seeker profile, employer company, shared residence profile, bio) has a matching icon and activity counts render as badges. `AdminUserManagementTest` 11 passed, 76 assertions; production build and Blade view cache passed.

## Post-Phase Update: Admin–User Support Chat

- New per-user support chat between admins and platform users (job seekers, employers, shared residences): `admin_conversations` migration (unique `user_id`, nullable `last_message_at`/`admin_last_read_at`/`user_last_read_at`, `last_message_at` index) and `admin_messages` migration (`admin_conversation_id` cascade, `sender_id` cascade, `body`, short index `admin_msgs_conversation_created_idx`); `AdminConversation` (`user()`, ordered `messages()`, `latestMessage()`) and `AdminMessage` (`conversation()`, `sender()`) models + factories.
- **User side:** `/messages` (`messages.index` GET `ChatController::show`, `messages.store` POST `ChatController::store`, body validated 2–5000 via `Chat\StoreUserChatMessageRequest`). One conversation per user, created lazily on first send; page updates `user_last_read_at`; sending notifies all admins with chat access via database-only `AdminMessageReceivedNotification` (bell immediate). Users get a **Chat** link in the primary header nav plus **Chat with admin** in the account dropdown and mobile workspace menu. Admins hitting `/messages` redirect to `/admin/chats` (or `/admin` without chat access).
- **Admin side:** new `AdminSegment::Chat` (`chat`, label "Chat", default route `/admin/chats`) automatically appears in Role Management; `Admin\ChatController` index (`admin.segment:chat,view`) lists conversations newest first with latest-message preview, role badge, unread count (user messages newer than `admin_last_read_at`), category filter pills with counts (All, Job Seeker, Employer, Shared Residence; invalid/admin filter falls back to all), and pagination; show marks `admin_last_read_at` and shows user summary + View user account link. Replies (`admin.segment:chat,manage`) store an admin message and notify the user; view-only staff see a read-only notice. **Chats** added to the admin sidebar; **Message user** action added to the admin account details page (`POST /admin/chats/users/{user}` opens/reuses the conversation). `NotificationPresenter` deep-links admins to the conversation and users to `/messages`.
- **Tests/verification:** new `AdminChatTest` (5 passed, 101 assertions) covers user send + segment-filtered admin notifications + bell visibility, category filtering/counts/invalid fallback, admin read state/reply/user notification/deep link, guest/non-admin/segment view vs manage gating + validation + admin redirects, and Message user start/idempotency/reply. Full suite 526 passed, 2842 assertions; Pint passed on all touched PHP files; `php artisan view:clear`/`view:cache` and `npm run build` passed. Migrations applied locally.
- **Follow-up (start-chat discoverability):** added `/admin/chats/create` (`admin.chats.create`, chat-manage gated, static route registered before `{conversation}` with `whereNumber`) with a name/email search (15/page) excluding admin accounts, showing **Start chat** for new or **Open chat** for existing conversations; **Start new chat** button in the `/admin/chats` header (manage only); **Chat** button on each non-admin card in `/admin/users`; existing **Message user** on account details stays. `AdminChatTest` extended to 6 passed / 124 assertions (search, start/open states, admin exclusion, view-only 403 + hidden button, user-list Chat action); full suite 527 passed, 2865 assertions; Pint, production build, Blade cache passed.
