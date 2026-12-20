[Česky](../cz/OBRAZKY_APPSTORE.md) · [Development and release](DEVELOPMENT.md)

# Screenshots for the App Store

Suggested screenshots: the log viewer with filters and severity counts, the compact Dashboard widget, the daily statistics and notes, and global backup settings. Use the actual current application on a disposable instance with illustrative logs. Never publish real log messages, account names, IP addresses, request IDs, tokens, private paths or other sensitive information. Review every screenshot before uploading it.

Store approved PNG images in the public GitHub repository under `screenshot/` (for example 01.png, 02.png, 03.png). Verify their public raw HTTPS URLs anonymously, then add those exact URLs as optional `<screenshot>` metadata and link them in both READMEs. Images do not need to be distributed in the installation package. Do not declare invented URL targets or use another application's screenshots.

The current composite uses one shared, synthetic data set in all three views. The external image is declared at [screenshot/01.png](https://raw.githubusercontent.com/hacesoft/Hc_LogAnalizer/main/screenshot/01.png). Upload the separately delivered PNG to that exact repository path; confirm the public raw URL before submitting the App Store release. No screenshot is included in source or runtime archives.
