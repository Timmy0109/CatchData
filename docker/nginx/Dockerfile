# ============================================================
# Nginx 1.25-alpine — 輕量靜態資源 + PHP-FPM 反向代理
# ============================================================
FROM nginx:1.25-alpine

# ── 時區 ──────────────────────────────────────────────────
ENV TZ=Asia/Taipei
RUN apk add --no-cache tzdata && \
    cp /usr/share/zoneinfo/$TZ /etc/localtime && \
    echo $TZ > /etc/timezone

# ── 移除預設設定（由 conf.d/ 取代）──────────────────────
RUN rm /etc/nginx/conf.d/default.conf

EXPOSE 80
CMD ["nginx", "-g", "daemon off;"]
