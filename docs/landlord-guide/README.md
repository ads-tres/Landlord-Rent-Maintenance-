# Landlord guide (Amharic)

A 10-page PDF with phone-shaped pages, for sending to landlords on Telegram or printing.

```
node docs/landlord-guide/build.cjs <output folder> "<help phone number>"
```

Needs Playwright with Chromium and the Noto Sans Ethiopic font. The text and the marker positions are in
`build.cjs`; the pictures are 390x844 app screens with made-up tenants. When a screen changes, replace its
picture and check the markers. Without a phone number the last page has a blank line to fill in.
