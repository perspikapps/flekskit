# Kontext Node runtime: runs `npx`-installable stdio MCP servers behind the
# Kontext bridge (Streamable HTTP on :8080, bearer-token protected).
#
# Build from modules/Kontext/docker:
#   docker build -f runtime-node/Dockerfile -t ghcr.io/perspikapps/kontext-runtime-node:latest .
FROM node:22-slim

ENV NODE_ENV=production \
    HOME=/home/kontext \
    NPM_CONFIG_CACHE=/home/kontext/.npm \
    NPM_CONFIG_UPDATE_NOTIFIER=false \
    KONTEXT_PORT=8080

RUN apt-get update \
    && apt-get install -y --no-install-recommends ca-certificates git tini \
    && rm -rf /var/lib/apt/lists/* \
    && usermod -l kontext -d /home/kontext -m node \
    && groupmod -n kontext node

WORKDIR /opt/kontext-bridge
COPY bridge/package.json ./
RUN npm install --omit=dev --no-audit --no-fund && npm cache clean --force
COPY bridge/kontext-bridge.mjs ./

USER 1000
WORKDIR /home/kontext
EXPOSE 8080
HEALTHCHECK --interval=30s --timeout=3s CMD node -e "fetch('http://127.0.0.1:'+(process.env.KONTEXT_PORT||8080)+'/healthz').then(r=>process.exit(r.ok?0:1)).catch(()=>process.exit(1))"
ENTRYPOINT ["/usr/bin/tini", "--"]
CMD ["node", "/opt/kontext-bridge/kontext-bridge.mjs"]
