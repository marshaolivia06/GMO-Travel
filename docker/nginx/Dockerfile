FROM node:26-alpine AS assets
WORKDIR /build/frontend
COPY frontend/ ./
RUN --mount=type=cache,target=/root/.npm npm ci --no-audit --no-fund
ARG VITE_API_BASE_URL=/api
ENV VITE_API_BASE_URL=${VITE_API_BASE_URL}
RUN npm run build

FROM nginx:1.30-alpine
ARG SECURITY_REFRESH=""
RUN echo "security refresh: ${SECURITY_REFRESH}" && apk upgrade --no-cache
COPY docker/nginx/default.conf /etc/nginx/conf.d/default.conf
COPY docker/nginx/security-headers.conf /etc/nginx/security-headers.conf
COPY --from=assets /build/frontend/dist /var/www/html/public
EXPOSE 80
