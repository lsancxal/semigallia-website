# Image caching

These headers are not applied to the production site. They can be added on the
host later, for the theme and upload directories only.

Static images keep a stable URL until the file itself changes. Theme logos use
a `ver` query based on the file modification time, so a replaced logo is not
served from an old browser cache. Uploaded photographs keep their original
file. WordPress gives each generated size its own filename, so a new variant
does not reuse an old address.

Recommended cache policy:

```
<FilesMatch "\.(avif|webp|png|jpe?g|gif|svg|ico)$">
    Header set Cache-Control "public, max-age=31536000"
</FilesMatch>
```

Do not mark the response `immutable` for a URL that can be replaced in place.
The original upload and `logo.png` stay at their current addresses. The sized
logo files and WordPress intermediates change filename or `ver` when they are
rebuilt.
