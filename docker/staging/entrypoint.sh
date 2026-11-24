#!/bin/sh
# Staging entrypoint: put a mail relay where the production server has one,
# then hand over to Apache.
set -eu

MAIL_RELAY_HOST="${MAIL_RELAY_HOST:-mail}"
MAIL_RELAY_PORT="${MAIL_RELAY_PORT:-1025}"

# private/smtp_mailer.php talks SMTP to 127.0.0.1:25 — the server's own
# Postfix. Forwarding that port to Mailpit lets the unmodified mailer send,
# and guarantees no message ever leaves this machine.
socat TCP-LISTEN:25,fork,reuseaddr "TCP:${MAIL_RELAY_HOST}:${MAIL_RELAY_PORT}" &

exec "$@"
