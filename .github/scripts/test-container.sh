#!/bin/bash
# Runs the container as the free host would (512 MB, a small share of a
# processor, PostgreSQL) and checks that everything in it works.
set -euo pipefail

SITE=http://localhost:10000
TOKEN=$(openssl rand -hex 16)
check() { echo "ok: $1"; }
fail() { echo "FAILED: $1"; docker logs properly 2>&1 | tail -60; exit 1; }
status() { curl -s -o /dev/null -w '%{http_code}' "$@"; }
inside() { docker exec -e HOME=/tmp properly "$@"; }
ask() { inside php artisan tinker --execute="$1" | tail -1 | tr -d '[:space:]'; }
wait_for_site() {
    for _ in $(seq 90); do
        [ "$(status $SITE/up)" = 200 ] && return 0
        sleep 1
    done
    fail "the site did not start"
}

docker run -d --name properly --network host --memory 512m --memory-swap 512m --cpus 0.5 \
    -e APP_ENV=production -e APP_DEBUG=false -e APP_URL=$SITE \
    -e APP_KEY="base64:$(openssl rand -base64 32)" \
    -e LOG_CHANNEL=stderr -e LOG_LEVEL=warning \
    -e DB_CONNECTION=pgsql -e DB_URL="$DB_URL" \
    -e SESSION_DRIVER=database -e CACHE_STORE=database -e QUEUE_CONNECTION=database \
    -e PHOTO_DISK=public -e MAIL_MAILER=array \
    -e DEMO_DATA=true -e DAILY_TASK_TOKEN="$TOKEN" properly

started=$SECONDS
wait_for_site
check "started in $((SECONDS - started))s"

[ "$(inside id -u)" != 0 ] || fail "it runs as root"
check "not root"

for page in /buy /rent /login /privacy; do
    [ "$(status $SITE$page)" = 200 ] || fail "$page"
done
[ "$(status $SITE/nope)" = 404 ] || fail "an unknown page is not a 404"
[ "$(status $SITE/.env)" = 404 ] || fail ".env can be reached"
check "pages"

asset=$(curl -s $SITE/buy | grep -oE '/build/assets/app-[^"]+\.js' | head -1)
[ -n "$asset" ] || fail "no JavaScript on the page"
headers=$(curl -s -D - -o /dev/null -H 'Accept-Encoding: gzip' "$SITE$asset")
grep -qi 'cache-control:.*immutable' <<< "$headers" || fail "assets are not cached"
grep -qi 'content-encoding: gzip' <<< "$headers" || fail "assets are not compressed"
check "assets"

[ "$(inside php -r 'echo ini_get("upload_max_filesize"), ini_get("post_max_size"), ini_get("memory_limit");')" = 6M55M256M ] || fail "php.ini"
check "upload limits"

# A wrong token, no token, and then the real one. This is a real request, so it
# also shows that CSRF protection doesn't block it.
[ "$(status -X POST $SITE/tasks/daily)" = 404 ] || fail "daily task without a token"
[ "$(status -X POST -H "Authorization: Bearer wrong" $SITE/tasks/daily)" = 404 ] || fail "daily task with a wrong token"
[ "$(status -X POST -H "Authorization: Bearer $TOKEN" $SITE/tasks/daily)" = 202 ] || fail "daily task"
check "daily task link"

# The sample listings, and the worker resizing their photos.
for _ in $(seq 60); do
    resized=$(ask 'echo App\Models\ListingImage::whereNotNull("card_path")->count();')
    [[ "$resized" =~ ^[0-9]+$ ]] && [ "$resized" -ge 5 ] && break
    sleep 2
done
[ "${resized:-0}" -ge 5 ] || fail "photos are not resized (got: ${resized:-nothing})"
[ "$(ask 'echo App\Models\User::where("is_admin", true)->count();')" = 0 ] || fail "there is a demo admin"
[ "$(ask 'echo DB::table("failed_jobs")->count();')" = 0 ] || fail "a queued job failed"
photo=$(ask 'echo App\Models\ListingImage::whereNotNull("card_path")->first()->card_path;')
[ "$(status "$SITE/storage/$photo")" = 200 ] || fail "a resized photo can't be opened"
check "demo data and queue worker ($resized photos resized so far)"

# The largest photo allowed, while the worker is also busy.
inside php -d memory_limit=-1 -r '$i = imagecreatetruecolor(6000, 4000); imagejpeg($i, "/tmp/large.jpg");'
[ "$(ask 'App\Support\PhotoCleaner::clean("/tmp/large.jpg"); echo getimagesize("/tmp/large.jpg")[0];')" = 2560 ] || fail "a large photo"
check "24-megapixel photo"

docker stats --no-stream --format 'memory: {{.MemUsage}}' properly

before=$(ask 'echo App\Models\Listing::withoutGlobalScopes()->count();')
docker restart properly > /dev/null
started=$SECONDS
wait_for_site
sleep 10
[ "$(ask 'echo App\Models\Listing::withoutGlobalScopes()->count();')" = "$before" ] || fail "restarting changed the data"
check "restarted in $((SECONDS - started - 10))s, still $before listings"

[ "$(docker inspect -f '{{.State.OOMKilled}}' properly)" = false ] || fail "out of memory"
if docker logs properly 2>&1 | grep -E 'production\.(ERROR|CRITICAL|EMERGENCY)|PHP Fatal|Killed'; then fail "errors in the log"; fi
check "no errors in the log"
