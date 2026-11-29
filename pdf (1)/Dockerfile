# Independent PDF maker: HTML in, PDF out. Used by the University Journal for articles and magazines,
# (pydyf is pinned: WeasyPrint 62.3 fails with pydyf 0.11+ on pictures that use object-fit: "'super' object has no attribute 'transform'")
# but it knows nothing about the site and can serve any project (see pdf/README.md).
FROM python:3.12-slim-bookworm

RUN apt-get update \
 && apt-get install -y --no-install-recommends libpango-1.0-0 libpangoft2-1.0-0 libharfbuzz0b libharfbuzz-subset0 libfontconfig1 \
      fonts-noto-core fonts-liberation fonts-dejavu-core curl \
 && rm -rf /var/lib/apt/lists/* \
 && pip install --no-cache-dir weasyprint==62.3 pydyf==0.10.0 segno==1.6.1 \
 && useradd -r -u 10001 pdf

COPY server.py /app/server.py
USER pdf
WORKDIR /app
ENV PORT=8080
EXPOSE 8080
HEALTHCHECK --interval=30s --timeout=5s --start-period=20s --retries=3 CMD curl -fsS http://127.0.0.1:8080/health || exit 1
CMD ["python", "/app/server.py"]
