# Ruang Orang Tua

Live entry: `/login?mode=parent` or `/orang-tua`.

Login uses the child's existing credentials and authentication safeguards. `portal_mode` is a presentation preference in the current session, not a separate guardian identity or authorization role. All reads use the authenticated user ID (and their mapped backend student ID); request parameters cannot select a child. Staff retain the admin destination. POST `/portal/mode` switches back to the student portal without changing identity; logout ends the shared session.

## Data sources

- Profile: existing authenticated student; raw backend CEFR or latest published report as fallback. Do not use `users.english_level` as evidence of an assessment: sync defaults it to A1.
- Reports: own published reports dated today or earlier. Letter grades remain letters, never percentages.
- Can-do: own latest report's observations and explicit `ok` markers.
- Learning plans: latest active plan.
- Sessions: own raw `report_card_app_lessonsession` records, explicit `completed` status up to today. The compatibility view infers completed status from dates, so it is deliberately not used here.
- Classroom attendance: own actual attendance rows. Missing records are not absences.
- Duration: explicit profile start, then existing enrollment start, then first recorded completed session (clearly labeled). Account creation is not enrollment.
- Practice catalog activity does not measure mastery; no progress is inferred from available questions or page visits.

## New nullable data, initially empty

`student_learning_profiles`: one row per Laravel `user_id`, optional `learning_started_on`, `cefr_level`, `assessed_on`, `vocabulary_estimate`, `vocabulary_assessed_on`, `summary`.

`student_skill_progress`: unique `(user_id, skill_key)`; keys `listening`, `speaking`, `reading`, `writing`, `grammar`, `vocabulary`. Optional `percentage` (0–100), `status` (`mastered` or `developing`), `assessed_on`, `note`. Display ignores percentages outside 0–100; NULL means unassessed; zero is a recorded score. Do not auto-convert grades, impose mastery thresholds, or seed sample rows.

These tables are ready for manually entered instructor assessments. This change does not add assessment editing to the Django admin or a student write endpoint. Existing reports and sessions continue to come from the existing panel. A future editor must validate ranges/CEFR/status, scope instructor access, and require appropriate assessment context.

## Verification and rollback

Feature tests cover both login modes, CAPTCHA, wrong credentials, staff routes, empty states, real zero, student isolation, actual session status, future report exclusion, and logout. The page sends private/no-store and noindex. UI checked at 390 and 1440 px using synthetic local data only.

Deploy only the new migration, controller, parent view, tests, and the two changed existing files (routes and login). Back up routes/login first. Refresh route/view caches. Rollback: restore routes/login, refresh caches; leave new nullable tables in place to preserve any future assessment data. No existing table or student data is rewritten by the migration.
