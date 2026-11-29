# PDF maker

A small, independent service: **send it an HTML page, get a PDF back.** It runs in its own container (WeasyPrint, with Bengali, Arabic and Latin fonts), so the site stays light and the PDF maker can be updated, restarted or reused on its own.

```
POST /render?title=My+title      header  X-Token: <PDF_TOKEN>
body: a complete HTML document, CSS inline, pictures as data: URIs   ->  application/pdf
GET  /health                     ->  ok
```

- Nothing is fetched from the network (any non-`data:` address is refused), so it cannot be used to reach other servers.
- `<div data-qr="https://..."></div>` becomes a QR code.
- Page layout is plain CSS (`@page`, `page-break-*`, `columns`, `target-counter()` for page numbers in a table of contents).
- Settings: `PDF_TOKEN` (required), `MAX_PARALLEL` (default 2), `MAX_BODY_MB` (default 120), `PORT` (default 8080).
- Not published to the internet by `docker-compose.yml`: only the site container talks to it.

Try it from another container on the same network:
`curl -s -H "X-Token: $PDF_TOKEN" --data '<h1>Hello</h1>' http://pdf:8080/render -o hello.pdf`
