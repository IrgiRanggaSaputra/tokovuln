FROM node:20-slim

RUN apt-get update && apt-get install -y --no-install-recommends \
    chromium \
    fonts-liberation \
    ca-certificates \
    && rm -rf /var/lib/apt/lists/*

ENV PUPPETEER_SKIP_DOWNLOAD=true
ENV PUPPETEER_EXECUTABLE_PATH=/usr/bin/chromium

WORKDIR /bot

COPY package.json /bot/package.json
RUN npm install --omit=dev

COPY admin_bot.js /bot/admin_bot.js

CMD ["node", "admin_bot.js"]
