#!/usr/bin/env python3
"""Find out how large a request a web server will accept, without uploading anything.

Why: "413 Request Entity Too Large" is the web server (usually nginx, whose default is 1 MB) refusing a request
before WordPress or PHP ever sees it. No PHP setting or .htaccess changes it, and a host rarely tells you the number.

How: nginx and most CDNs answer 413 the moment they read a Content-Length larger than their limit, before any body is
sent. So this sends only the headers, with a claimed length, and watches: an immediate 413 means "too big", a server that
simply waits for the body it was promised means "size accepted". Nothing is uploaded, nothing is logged in to, and each
probe is a few hundred bytes.

    python3 scripts/probe-upload-limit.py example.com
    python3 scripts/probe-upload-limit.py example.com /wp-admin/update.php

Git Bash on Windows rewrites an argument that starts with "/" into a Windows path; prefix the command with
MSYS_NO_PATHCONV=1 if you pass one.
"""
import http.client
import socket
import sys

MB = 1024 * 1024
LADDER = [MB // 2, 1 * MB, 2 * MB, 4 * MB, 8 * MB, 10 * MB, 16 * MB, 32 * MB, 64 * MB, 128 * MB, 512 * MB, 1024 * MB]


def probe(host, path, size, timeout=5):
    """Return (status, server header) for a request that only claims to carry `size` bytes."""
    conn = http.client.HTTPSConnection(host, timeout=timeout)
    try:
        conn.putrequest('POST', path, skip_accept_encoding=True)
        conn.putheader('Content-Length', str(size))
        conn.putheader('Content-Type', 'application/octet-stream')
        conn.putheader('User-Agent', 'upload-limit-probe/1 (headers only, no body)')
        conn.endheaders()
        response = conn.getresponse()
        return response.status, response.getheader('Server') or ''
    except socket.timeout:
        return 'accepted', ''  # waiting for the body it was promised
    except (OSError, http.client.HTTPException) as exc:
        return 'error: ' + type(exc).__name__, ''
    finally:
        conn.close()


def main(argv):
    if not argv:
        print(__doc__)
        return 2
    host, paths = argv[0], argv[1:] or ['/']
    for path in paths:
        print(f'--- POST https://{host}{path}')
        status, server = probe(host, path, 1)
        print(f'  baseline (1 byte): {status}   Server: {server or "-"}')
        if str(status).startswith('error'):
            print('  => cannot reach the host; check the name and your connection')
            return 1
        accepted, refused = 0, 0
        for size in LADDER:
            status, server = probe(host, path, size)
            print(f'  {size / MB:7.1f} MB -> {status}{"   (" + server + ")" if status == 413 and server else ""}')
            if status == 413:
                refused = size
                break
            accepted = size
        if refused and accepted:
            low, high = accepted, refused
            while high - low > MB // 4:
                middle = (low + high) // 2
                if probe(host, path, middle)[0] == 413:
                    high = middle
                else:
                    low = middle
            print(f'  => the limit is between {low / MB:.2f} MB and {high / MB:.2f} MB')
        elif refused:
            print(f'  => even {refused / MB:.1f} MB is refused: the limit is below that')
        else:
            print(f'  => nothing refused up to {accepted / MB:.0f} MB')
    return 0


if __name__ == '__main__':
    sys.exit(main(sys.argv[1:]))
