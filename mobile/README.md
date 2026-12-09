# NMF Tutors — Mobile app (Expo)

Multi-role Expo app (student / teacher / admin) talking to Laravel `/api/v1` with Sanctum bearer tokens.

## Git branch policy

Always do mobile work on a dedicated branch (never directly on `main`):

```bash
git checkout feature/mobile-multi-role
# or create: git checkout -b feature/mobile-multi-role
```

Keep web portal/site fixes on separate branches so mobile API/UI changes cannot surprise production web.

## Local run

1. Start Laravel API (from repo root):

```bash
php artisan serve --host=0.0.0.0 --port=8000
```

2. Configure the API URL for Expo:

```bash
cd mobile
cp .env.example .env
# Edit EXPO_PUBLIC_API_URL
# Android emulator: http://10.0.2.2:8000/api/v1
# iOS simulator:    http://127.0.0.1:8000/api/v1
# Physical device:  http://YOUR_LAN_IP:8000/api/v1
```

3. Start Expo:

```bash
npm start
```

Use Expo Go or a development build to preview.

## Preview build (EAS)

```bash
npm install -g eas-cli
eas login
eas build --profile preview --platform android
# or --platform ios
```

Set `EXPO_PUBLIC_API_URL` to your staging/live API (`https://nmftutors.com/api/v1`) for preview builds.

## Android push notifications (Firebase + EAS)

Push works on a **preview/production APK**, not reliably in Expo Go.

### Firebase Console (one-time)

1. Create project named **nmf-tutors** → Continue → (Analytics optional) → Create project.
2. Add an **Android** app:
   - Package name: **`com.nmftutors.app`**
   - App nickname: NMF Tutors (optional)
3. Download **`google-services.json`** and save it as:
   - `mobile/google-services.json`  
   (gitignored — do not commit; use `google-services.json.example` as a reminder)
4. Upload that file to EAS so cloud builds can see it:
   ```bash
   eas env:create --name GOOGLE_SERVICES_JSON --type file --value ./google-services.json \
     --visibility secret --environment preview --environment production --environment development --force
   ```
5. Project settings → **Service accounts** → Generate new private key (FCM V1 JSON). Keep this file private (outside the repo).

### EAS credentials

```bash
cd mobile
eas credentials
# Android → production/preview → Google Service Account / FCM V1
# Upload the Firebase service-account JSON from step 4
```

### Rebuild

After `google-services.json` is in place and FCM V1 is uploaded:

```bash
eas build --profile preview --platform android
```

Install the new APK, sign in, allow notifications. Class reminders and other database alerts will push to the device.

## Smoke checklist

- [ ] Student / teacher / admin login + wrong password / pending account messages
- [ ] Force-change password gate
- [ ] Role shells: student `(tabs)`, teacher `(teacher)`, admin `(admin)`
- [ ] Student: home join window, schedule, assignments, alerts
- [ ] Teacher: timetable, publish assignment, feedback, alerts
- [ ] Admin: users activate/deactivate, sessions list/create, application approvals
- [ ] Forgot password request
- [ ] Device token register + push (preview APK)
- [ ] Sign out clears session

## API surface

- `POST /api/v1/auth/login|logout|password|password/forgot|password/reset`
- `GET /api/v1/auth/me`
- Shared: `GET/POST notifications`, `POST|DELETE device-tokens`
- Student: `dashboard|schedule|sessions join|makeup|assignments|progress|resources`
- Teacher: `/api/v1/teacher/dashboard|schedule|sessions join|assignments…`
- Admin: `/api/v1/admin/dashboard|users|sessions|applications…`
