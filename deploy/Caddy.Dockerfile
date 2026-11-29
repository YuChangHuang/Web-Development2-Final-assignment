# Production web server: builds the Vue frontend, then serves it with Caddy.
# Caddy gets and renews the HTTPS certificate automatically.

FROM node:22-alpine AS spa
WORKDIR /src/frontend
COPY frontend/package.json frontend/package-lock.json ./
RUN npm ci --no-audit --no-fund
COPY frontend/ ./
COPY app/public /src/app/public
# vite.config.js writes the build into ../app/public
RUN npm run build

FROM caddy:2.8
COPY deploy/Caddyfile /etc/caddy/Caddyfile
COPY --from=spa /src/app/public /app/public
