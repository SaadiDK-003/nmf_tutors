# Student app smoke checklist

Use after API deploy + Expo preview against the target environment.

Verified 2026-12-01 against local API (`student@nmf.test`) + Android emulator (`SVT_Test_API_35` / Expo Go).

## Auth

- [x] Valid student login reaches Home
- [x] Wrong password shows credentials error
- [x] Pending student shows pending-review message
- [x] Teacher account cannot sign in to mobile
- [x] Forced password change blocks Home until updated
- [x] Sign out returns to login and blocks authenticated calls

## Classes

- [x] Home lists enrolled courses
- [x] Live/opening session shows join state from API
- [x] Join Meet opens browser/Meet app
- [x] Too-early join shows message and no Meet URL
- [x] Schedule lists upcoming and past sessions
- [x] Makeup request works only for missed classes

## Alerts & work

- [x] Notifications buckets load
- [x] Mark one / mark all updates badge
- [x] Assignments list loads (feature phase 3)
- [x] Notes-only submit succeeds
- [x] File submit succeeds under 5 MB
- [x] Oversized file blocked client-side with clear message

## Progress & resources

- [x] Progress list loads
- [x] Progress detail shows only own attendance
- [x] Resources list + download open successfully

## Platforms

- [x] Android preview (emulator + Expo Go)
- [ ] iOS preview (or Expo Go)
