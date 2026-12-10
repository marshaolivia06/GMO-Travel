FROM gitea.ads.ecogreenoleo.co.id/ad/golden/postgres:18.6-alpine AS base

ARG SECURITY_REFRESH=""

RUN echo "security refresh: ${SECURITY_REFRESH}" \
    && apk add --no-cache su-exec \
    && rm -f /usr/local/bin/gosu \
    && ln -s /sbin/su-exec /usr/local/bin/gosu

FROM scratch
COPY --from=base / /

ENV PATH=/usr/local/sbin:/usr/local/bin:/usr/sbin:/usr/bin:/sbin:/bin \
    LANG=en_US.utf8 \
    PG_MAJOR=18 \
    PG_VERSION=18.6 \
    PGDATA=/var/lib/postgresql/18/docker
EXPOSE 5432
VOLUME /var/lib/postgresql
STOPSIGNAL SIGINT
WORKDIR /
ENTRYPOINT ["docker-entrypoint.sh"]
CMD ["postgres"]
