# SocietyAI

SocietyAI is a comprehensive, AI-powered smart society management system built across 4 distinct phases, replacing outdated WhatsApp groups, phone calls, and manual registers with a unified platform for Residents, Security Guards, Society Admins, and Maintenance Workers.

## Core Architecture
- **Backend:** Laravel 11 (PHP 8.2+), MySQL 8, Sanctum API Auth.
- **Frontend:** React Native (Expo SDK 54), NativeWind (Tailwind CSS), Zustand, React Query.
- **AI Intelligence:** Gemini 1.5 Flash (for structured extraction, text processing, audio transcription, and context-aware chat).
- **Integrations:** Razorpay (Payments), Firebase Cloud Messaging (Push Notifications).

## Phases Completed

### Phase 1: Backend API & Foundation
- Database schemas for Users, Flats, Societies, Complaints, Visitors, Payments, Announcements, Events.
- Sanctum token-based authentication and role-based policies (Spatie Permission).
- Seeders mimicking realistic data for immediate testing.

### Phase 2: React Native Scaffold
- Multi-role routing tab navigators.
- Axios interceptors and global Zustand state management.
- Beautiful, intuitive UI components utilizing NativeWind.

### Phase 3: AI Intelligence Layer
- `AIService` interacting with Gemini 1.5 Flash.
- **Voice Complaints:** Residents speak their issues, AI parses the audio directly, categorizing the complaint and assigning priority.
- **Voice Visitor Log:** Security guards can simply say "Blinkit for Flat 204" to log entries.
- **RAG-lite Assistant:** AI Chatbot that accesses live society data (pending complaints, visitors at the gate, current dues) to answer questions accurately.

### Phase 4: Production Integrations & Final Polish
- **Razorpay Payments:** End-to-end payment creation, verification, receipt PDF generation (`barryvdh/laravel-dompdf`), and webhook fallbacks.
- **Firebase Push Notifications:** Live FCM token management and push notifications for announcements, visitor arrivals, and status changes.
- **SOS Escalation & Scheduled Tasks:** Emergency alerts that auto-escalate to all nearby residents if left unacknowledged, powered by Laravel Task Scheduling.

## Local Setup

### Backend (Laravel)
```bash
cd backend
composer install
cp .env.example .env
php artisan key:generate
# Add DB credentials, RAZORPAY_KEY, GEMINI_API_KEY, and Firebase credentials to .env
php artisan migrate --seed
php artisan serve
```
*Note: To run scheduled tasks locally, keep `php artisan schedule:work` running in a separate terminal.*

### Frontend (Expo)
```bash
cd mobile
npm install
npx expo start -c
```

**Test Credentials:**
- Admin: `admin@society.com` / `password`
- Resident: `resident@society.com` / `password`
- Security: `security@society.com` / `password`
- Worker: `worker@society.com` / `password`
