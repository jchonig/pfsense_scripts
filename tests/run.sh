#!/bin/sh
# Apply the ntfy patch to pfSense CE source and test it against a local
# ntfy server, all in Docker containers.
set -eu

PFSENSE_REPO=https://github.com/pfsense/pfsense.git
PFSENSE_COMMIT=$(sed -n 's/^# pfSense commit: //p' patches/ntfy-notifications.diff)
PHP_IMAGE=php:8.3.14-cli-alpine
NTFY_IMAGE=binwiederhier/ntfy:v2.11.0

work=$(mktemp -d)
name=pfsense-ntfy-test-$$
cleanup() {
	docker rm -f "$name" >/dev/null 2>&1 || true
	docker network rm "$name" >/dev/null 2>&1 || true
	rm -rf "$work"
}
trap cleanup EXIT INT TERM

echo "# Fetching pfSense source at $PFSENSE_COMMIT"
git -C "$work" init -q src
git -C "$work/src" remote add origin "$PFSENSE_REPO"
git -C "$work/src" fetch -q --depth 1 --filter=blob:none origin "$PFSENSE_COMMIT"
git -C "$work/src" sparse-checkout set --no-cone \
	/src/etc/inc/ /src/usr/local/pfSense/include/www/ /src/usr/local/www/
git -C "$work/src" checkout -q FETCH_HEAD

echo "# Applying patch with path strip 2, as System Patches does"
(cd "$work/src/src" && patch -s -p2 --dry-run < "$OLDPWD/patches/ntfy-notifications.diff")
(cd "$work/src/src" && patch -s -p2 < "$OLDPWD/patches/ntfy-notifications.diff")

echo "# Linting patched files"
for f in etc/inc/notices.inc \
	usr/local/pfSense/include/www/system_advanced_notifications.inc \
	usr/local/www/system_advanced_notifications.php; do
	docker run --rm -v "$work/src/src:/src:ro" "$PHP_IMAGE" php -l "/src/$f"
done

echo "# Starting ntfy server"
docker network create "$name" >/dev/null
docker run -d --name "$name" --network "$name" \
	-e NTFY_AUTH_FILE=/tmp/auth.db -e NTFY_AUTH_DEFAULT_ACCESS=deny-all \
	-e NTFY_BASE_URL=http://ntfy "$NTFY_IMAGE" serve >/dev/null
i=0
until docker exec "$name" wget -q -O /dev/null http://localhost/v1/health; do
	i=$((i + 1))
	[ "$i" -lt 30 ] || { docker logs "$name"; exit 1; }
	sleep 1
done
docker exec -e NTFY_PASSWORD=test "$name" ntfy user add --role=admin admin >/dev/null
token=$(docker exec "$name" ntfy token add admin 2>&1 | sed -n 's/.*\(tk_[A-Za-z0-9]*\).*/\1/p')
[ -n "$token" ] || { echo "failed to create ntfy token"; exit 1; }

echo "# Running tests"
docker run --rm --network "$name" \
	-v "$work/src/src:/src:ro" -v "$PWD/tests:/tests:ro" \
	"$PHP_IMAGE" php /tests/ntfy_test.php /src http://"$name" "$token"
