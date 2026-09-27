# Kontext Python runtime: runs `uvx`-installable stdio MCP servers behind the
# Kontext bridge (Streamable HTTP on :8080, bearer-token protected).
#
# Build from modules/Kontext/docker:
#   docker build -f runtime-python/Dockerfile -t ghcr.io/perspikapps/kontext-runtime-python:latest .
FROM node:22-slim AS bridge
WORKDIR /opt/kontext-bridge
COPY bridge/package.json ./
RUN npm install --omit=dev --no-audit --no-fund
COPY bridge/kontext-bridge.mjs ./

FROM python:3.12-slim

COPY --from=ghcr.io/astral-sh/uv:0.5 /uv /uvx /usr/local/bin/
COPY --from=bridge /usr/local/bin/node /usr/local/bin/node
COPY --from=bridge /opt/kontext-bridge /opt/kontext-bridge

ENV HOME=/home/kontext \
    UV_CACHE_DIR=/home/kontext/.cache/uv \
    UV_TOOL_DIR=/home/kontext/.local/uv-tools \
    UV_PYTHON_DOWNLOADS=never \
    PYTHONUNBUFFERED=1 \
    KONTEXT_PORT=8080

RUN apt-get update \
    && apt-get install -y --no-install-recommends ca-certificates git tini \
    && rm -rf /var/lib/apt/lists/* \
    && useradd --uid 1000 --create-home --home-dir /home/kontext kontext

USER 1000
WORKDIR /home/kontext
EXPOSE 8080
HEALTHCHECK --interval=30s --timeout=3s CMD node -e "fetch('http://127.0.0.1:'+(process.env.KONTEXT_PORT||8080)+'/healthz').then(r=>process.exit(r.ok?0:1)).catch(()=>process.exit(1))"
ENTRYPOINT ["/usr/bin/tini", "--"]
CMD ["node", "/opt/kontext-bridge/kontext-bridge.mjs"]
