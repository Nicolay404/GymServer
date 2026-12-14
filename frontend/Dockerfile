# NODO CLIENTE: interfaz en Astro (renderiza las pantallas con datos de la API del SERVIDOR)
FROM node:22-alpine AS build
ENV ASTRO_TELEMETRY_DISABLED=1
WORKDIR /app
COPY package.json package-lock.json ./
RUN npm ci --no-audit --no-fund
COPY . .
RUN npm run build && npm prune --omit=dev

FROM node:22-alpine
RUN apk add --no-cache tzdata
WORKDIR /app
COPY --from=build /app/node_modules ./node_modules
COPY --from=build /app/dist ./dist
COPY --from=build /app/package.json ./
ENV NODE_ENV=production HOST=0.0.0.0 PORT=4321 ASSETS_DIR=/app/dist/client
USER node
EXPOSE 4321
CMD ["node", "./dist/server/entry.mjs"]
