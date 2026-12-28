# Installation and updates

Before uploading, restrict the site to your IP or enable server-level password protection until installation is complete. At Welcome, approve only your own browser using the empty file described in [shared hosting](SHARED-HOSTING.md). The installer checks this file on every step. Start with a new session if you previously used the old wizard. Clear stale configuration caches before deployment.

Use PHP 8.2+ with ctype, curl, DOM, fileinfo, filter, GD with PNG, hash, mbstring, OpenSSL, PCRE, PDO MySQL, session, tokenizer and XML. Enable uploads, allow at least 5 MB per file and 10 MB per POST. Disable PHP error display. Use MySQL 8 with InnoDB, utf8mb4 and privileges for migrations and ordinary CRUD on one empty database. Use a private network or local database.

For source deployments run `composer install --no-dev --optimize-autoloader`. Compiled assets are included. No .env is necessary. Optional production values are shown in .env.example. Replace APP_URL with your HTTPS origin. For local HTTP use php artisan serve on loopback, omit SESSION_SECURE_COOKIE or set it to false, and set a local APP_URL. A plain php -S server without the Laravel router may return 404 for robots.txt and sitemap.xml. The application creates a random key in storage/app/private/key if APP_KEY is absent. It encrypts database configuration into storage/app/private/installed and loads it in AppServiceProvider. Keep both files together. Avoid config caching and key regeneration. Sessions and cache use files.

Use a dedicated vhost, a valid TLS certificate, HTTPS redirects and a PHP worker with write access only to storage and bootstrap/cache. See [shared hosting](SHARED-HOSTING.md) for modes and wizard instructions. There is no scheduled task required. Expiry is checked when data is read.

## HTTPS and reverse proxies

Terminate TLS at the web server or a controlled reverse proxy and redirect all public HTTP requests there. Production issues Secure cookies by default except for direct loopback requests with a local hostname. Set SESSION_SECURE_COOKIE=true on production hosts to enforce Secure even on loopback. Direct HTTPS always uses Secure. The session cookie is HttpOnly and SameSite=Lax by default. Strict is available with SESSION_SAME_SITE=strict.

### Trusted reverse proxies

Leave `TRUSTED_PROXIES` empty when PHP sees the client directly. Otherwise list the exact trusted proxy addresses or IPv4/IPv6 CIDRs, separated by commas. Wildcards, /0 routes, hostnames and malformed entries are ignored. Only X-Forwarded-For and X-Forwarded-Proto are trusted from these peers. Restrict direct origin access and preserve the validated public Host. Login limits are 5 attempts per trimmed, lowercased email and client IP and 20 attempts per client IP each minute.

- **Nginx terminating HTTPS** — When Nginx proxies to a local HTTP backend over loopback, use `TRUSTED_PROXIES=127.0.0.1,::1`. Overwrite incoming forwarding headers using the following directives in the proxy location. With direct FastCGI and a correct client REMOTE_ADDR, leave the setting empty.
- **Cloudflare directly at the origin** — Restrict ingress to the [current Cloudflare IP ranges](https://www.cloudflare.com/ips/). Set the comma-separated IPv4 and IPv6 CIDRs from those lists as trusted peers and keep both lists synchronized. Use Full (strict) TLS.
- **Cloudflare → Nginx → application** — Follow [Cloudflare's visitor IP guide](https://developers.cloudflare.com/support/troubleshooting/restoring-visitor-ips/restoring-original-visitor-ips/) and the [Nginx real IP module](https://nginx.org/en/docs/http/ngx_http_realip_module.html). Configure `set_real_ip_from` for each current Cloudflare range and `real_ip_header CF-Connecting-IP;`. Forward the resolved client address as below and trust only the Nginx peers in Laravel.

```nginx
proxy_set_header Host $host;
proxy_set_header X-Forwarded-For $remote_addr;
proxy_set_header X-Forwarded-Proto $scheme;
```

Clear cached configuration after changes. Test from two client IPs and verify the session cookie is Secure.

## Production checklist

- Verify PHP extensions, InnoDB privileges, write permissions and available disk space. Disable debug output. Limit setup to the owner.
- Point the domain only at public. Test HTTPS redirects and confirm dotfiles, vendor, private files and logs are inaccessible.
- Finish all seven installer steps. If interrupted, see [manual recovery](SHARED-HOSTING.md#recovery). Confirm /install returns 404, then verify admin sign-in and logout.
- Review timezone, public URL, visibility settings, uploaded files and real pharmacy details. Test the sitemap, QR destination, inventory adjustments and expiry handling.
- Create and test a [full backup](SECURITY.md) on a separate private host before opening access. Confirm recovery access to the encryption key.

## Apache

Enable rewrite, point DocumentRoot at /srv/pharmacomply/public and include this in the TLS virtual host with PHP enabled.

```
<Directory /srv/pharmacomply/public>
    Options -Indexes +FollowSymLinks
    AllowOverride All
    Require all granted
</Directory>
```

## Nginx

Inside the TLS server block, adjust the PHP-FPM socket to match the server.

```
root /srv/pharmacomply/public;
index index.php;
client_max_body_size 10m;
location / { try_files $uri $uri/ /index.php?$query_string; }
location = /index.php {
    include fastcgi_params;
    fastcgi_param SCRIPT_FILENAME $document_root/index.php;
    fastcgi_param HTTPS on;
    fastcgi_pass unix:/run/php/php8.2-fpm.sock;
}
location ~ \.php { return 404; }
location ~ /\. { deny all; }
```

## Upgrade

Take full database and private filesystem backups, test restore on staging, stop writes and put a maintenance page in front of the application. Deploy the new release preserving storage, .env if present and host configuration. Clear stale compiled PHP views and bootstrap caches. Run `php artisan optimize:clear` then `php artisan migrate --force` from the project directory. Use a one-time cPanel cron job with the host's PHP CLI path if shell access is unavailable. Remove that job immediately. If CLI is prohibited, have the host run migrations or upgrade an isolated copy and transfer it back while writes are stopped. Check sign-in, stock, uploads, visibility and QR URLs before reopening. Roll back code and database together.
