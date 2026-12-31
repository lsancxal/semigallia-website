# Image caching

These headers are the local Apache policy in `docker/apache/favicon.conf`.
Production hosting needs the same static-file rules. They are not applied to
HTML, `wp-admin`, the REST API, or maintenance responses.

Static files under `wp-content` use:

```
Cache-Control: public, max-age=604800
```

The same files use this longer policy when the URL contains `ver=`:

```
Cache-Control: public, max-age=31536000, immutable
```

Hashed front-page stylesheets in `assets/css/build/`, such as
`critical-xxxxxxxxxxxx.css`, also use the long policy. The filename changes
when the source files change.

Theme assets add `ver` from the file modification time, so a replaced file is
not served from an old browser cache. Other static URLs, including media-library
files, revalidate after a week. Admin-updated photographs keep that shorter
lifetime because their upload URLs do not change when a file is replaced.

Do not mark a URL `immutable` unless that URL changes when the file changes.
The original upload and `logo.png` stay at their current addresses. The sized
logo files and WordPress intermediates change filename or `ver` when they are
rebuilt.

Standalone 503 responses stay `Cache-Control: private, no-store` and
`Vary: Cookie`.
