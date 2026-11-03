## Installing

Download `cobbleandcandle.zip`. `cobbleandcandle.zip.sha256` is its checksum, if you want to check that a download or an upload arrived intact (`sha256sum -c cobbleandcandle.zip.sha256`).

| Your host | How to install |
| --- | --- |
| No special limits | WordPress → **Appearance → Themes → Add New → Upload Theme** |
| **413 Request Entity Too Large** when uploading | The web server refuses uploads over about 1 MB before WordPress sees them, and no PHP setting or `.htaccess` can change that. Put `cobbleandcandle.zip` in `wp-content/themes/` with the host's **File Manager** or **SFTP**, **Extract** it there, delete the zip, then activate under **Appearance → Themes**. |
| SSH access | `wp theme install /path/to/cobbleandcandle.zip --activate` |

The first time, WordPress asks you to install **Cobble & Candle Core**. That button installs the copy bundled inside the theme from the server, so upload limits do not affect it. WordPress downloads updates itself, server to server, so they are not affected either.

If you already run Cobble & Candle, update the Core plugin with the theme: a notice in wp-admin offers the update. Full steps are in the owner guide (Getting started).

---

