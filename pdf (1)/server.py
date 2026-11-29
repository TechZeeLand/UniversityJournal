#!/usr/bin/env python3
"""
PDF maker. GPL-3.0-or-later.

  GET  /health            -> 200 "ok"
  POST /render            -> application/pdf
       header  X-Token: <PDF_TOKEN>
       body    a complete, self-contained HTML document (CSS inline, pictures as data: URIs)
       query   ?title=<text>   optional PDF title

Self-contained means nothing is fetched from the network: any non-data: address in the HTML is refused.
An element written as <div data-qr="https://example.org/x"></div> is replaced by a QR code (SVG) before rendering.
"""
import hmac
import html as htmllib
import os
import re
import threading
from http.server import BaseHTTPRequestHandler, ThreadingHTTPServer
from urllib.parse import parse_qs, urlparse

import segno
from weasyprint import HTML, default_url_fetcher

TOKEN = os.environ.get("PDF_TOKEN", "")
MAX_BYTES = int(os.environ.get("MAX_BODY_MB", "120")) * 1024 * 1024
SLOTS = threading.BoundedSemaphore(int(os.environ.get("MAX_PARALLEL", "2")))

QR_RE = re.compile(r'<div([^>]*?)\sdata-qr="([^"]*)"([^>]*)>\s*</div>', re.S)


def make_qr(match):
    url = htmllib.unescape(match.group(2))[:500]
    try:
        svg = segno.make(url, error="m").svg_inline(scale=4, border=1, dark="#000000", light="#ffffff")
    except Exception:
        svg = ""
    return "<div%s%s>%s</div>" % (match.group(1), match.group(3), svg)


def only_data(url, *args, **kwargs):
    if url.startswith("data:"):
        return default_url_fetcher(url, *args, **kwargs)
    raise ValueError("this PDF maker only accepts self-contained HTML")


def render(html_text, title):
    html_text = QR_RE.sub(make_qr, html_text)
    doc = HTML(string=html_text, url_fetcher=only_data)
    return doc.write_pdf()


class Handler(BaseHTTPRequestHandler):
    server_version = "pdf-maker"

    def log_message(self, fmt, *args):
        pass

    def _send(self, code, body=b"", ctype="text/plain; charset=utf-8", extra=None):
        self.send_response(code)
        self.send_header("Content-Type", ctype)
        self.send_header("Content-Length", str(len(body)))
        for k, v in (extra or {}).items():
            self.send_header(k, v)
        self.end_headers()
        self.wfile.write(body)

    def do_GET(self):
        if urlparse(self.path).path == "/health":
            return self._send(200, b"ok")
        self._send(404, b"not found")

    def do_POST(self):
        url = urlparse(self.path)
        if url.path != "/render":
            return self._send(404, b"not found")
        sent = self.headers.get("X-Token", "")
        if not TOKEN or not hmac.compare_digest(sent.encode(), TOKEN.encode()):
            return self._send(403, b"bad token")
        try:
            length = int(self.headers.get("Content-Length", "0"))
        except ValueError:
            length = 0
        if length <= 0 or length > MAX_BYTES:
            return self._send(413, b"body missing or too large")
        body = self.rfile.read(length).decode("utf-8", "replace")
        title = (parse_qs(url.query).get("title") or [""])[0][:200]
        if not SLOTS.acquire(timeout=120):
            return self._send(503, b"busy")
        try:
            pdf = render(body, title)
        except Exception as exc:   # bad HTML should not kill the server
            return self._send(422, ("could not render: %s" % exc).encode("utf-8", "replace")[:500])
        finally:
            SLOTS.release()
        self._send(200, pdf, "application/pdf")


if __name__ == "__main__":
    if not TOKEN:
        print("PDF_TOKEN is empty: every render request will be refused", flush=True)
    ThreadingHTTPServer(("0.0.0.0", int(os.environ.get("PORT", "8080"))), Handler).serve_forever()
