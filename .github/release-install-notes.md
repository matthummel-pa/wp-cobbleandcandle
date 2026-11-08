## Installing

Download `cobbleandcandle.zip`. `cobbleandcandle.zip.sha256` is its checksum, if you want to check that a download or an upload arrived intact (`sha256sum -c cobbleandcandle.zip.sha256`).

`cobbleandcandle-demo-bar.zip` is the Demo Bar plugin (style and business-type switchers, "Get this theme"), for the theme shop demo site only. A live site uses `cobbleandcandle.zip` and never installs it. It has its own checksum, `cobbleandcandle-demo-bar.zip.sha256`.

| Your host | How to install |
| --- | --- |
| No special limits | WordPress → **Appearance → Themes → Add New → Upload Theme** |
| **413 Request Entity Too Large** when uploading | The web server refuses uploads over about 1 MB before WordPress sees them, and no PHP setting or `.htaccess` can change that. Put `cobbleandcandle.zip` in `wp-content/themes/` with the host's **File Manager** or **SFTP**, **Extract** it there, delete the zip, then activate under **Appearance → Themes**. |
| Upload stops at “Unpacking the package…” with **There has been a critical error** | PHP ran out of time (often 30 seconds) while WordPress copied the theme's roughly 4,500 files. Install the same way as for the 413 error: put `cobbleandcandle.zip` in `wp-content/themes/` with **File Manager** or **SFTP**, **Extract** it there, delete the zip, then activate. Or ask the host to raise `max_execution_time` to 120 seconds or more and upload again. |
| SSH access | `wp theme install /path/to/cobbleandcandle.zip --activate` |

After you activate the theme, **Cobble & Candle Core** installs itself the first time you open the dashboard, and the setup wizard opens. It installs the copy bundled inside the theme from the server, so upload limits do not affect it. If your host does not let WordPress do that, a notice offers an **Install & activate** button instead. WordPress downloads updates itself, server to server, so they are not affected either.

If you already run Cobble & Candle, update the Core plugin with the theme: a notice in wp-admin offers the update, and the new Theme Settings screens need it. Full steps are in the owner guide (Getting started).

---

