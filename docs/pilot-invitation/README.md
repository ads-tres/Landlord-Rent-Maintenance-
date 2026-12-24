# Pilot invitation

Two pictures (Amharic and English) for inviting pilot landlords on Telegram.

```
node docs/pilot-invitation/build.cjs <output folder> "<phone number>"
```

Needs Playwright with Chromium and the Inter and Noto Sans Ethiopic fonts. Without a phone number the picture
asks people to reply to the message. The offer (7 landlords, 8 weeks free) is in `build.cjs`; keep it the same
as `docs/LAUNCH.md`. The names and amounts in the app pictures are made up.
