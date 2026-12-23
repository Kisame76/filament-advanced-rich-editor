FROM node:24-alpine

WORKDIR /app

COPY package.json package-lock.json ./
RUN npm ci --omit=dev && npm cache clean --force

COPY *.mjs ./

# Where the open documents wait while the server restarts. Made here, so that a volume put
# over it belongs to the user the server runs as.
RUN mkdir /data && chown node:node /data

ENV NODE_ENV=production HOST=0.0.0.0 PORT=1234 COLLABORATION_STORAGE=/data

USER node
EXPOSE 1234
VOLUME /data

HEALTHCHECK --interval=30s --timeout=3s --start-period=5s \
    CMD ["node", "-e", "fetch(`http://127.0.0.1:${process.env.PORT}`).then((r) => process.exit(r.ok ? 0 : 1), () => process.exit(1))"]

# Node itself rather than `npm start`, which would keep the signal that asks it to stop.
CMD ["node", "server.mjs"]
