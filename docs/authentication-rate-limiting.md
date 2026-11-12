# Authentication rate limiting on FastComet

The recovered hosting backup uses the Laravel file cache. The active FastComet cache configuration, worker layout and client IP forwarding still need verification before deployment.

## Cache store

- The limiter uses `CACHE_LIMITER` when set and falls back to `CACHE_DRIVER`. The existing default is `file`. This setting also selects the store for Laravel's existing generic API limiter.
- On a single host, all PHP workers must have read and write access to the same private `storage/framework/cache/data` directory. The middleware takes a cache lock around each counter update because the Laravel 9 file store increments through a separate read and write. Confirm that file locking works on the filesystem used by PHP.
- For multiple hosts or isolated worker filesystems, use one shared Redis cache for counters and locks, with consistent application keys and cache prefixes across StyroQ instances. Verify Redis service and PHP client availability on the actual plan before choosing it. The `array` and `null` stores are unsuitable for production.
- After any configuration change, rebuild Laravel's configuration cache. With synthetic accounts on staging, send attempts across separate workers and verify the next attempt receives HTTP 429 with `Retry-After`. Confirm recovery mail is suppressed on the throttled request. A limiter store error returns HTTP 503 for the protected routes.

## Client IP

- The application uses Laravel's request IP. The source does not specify trusted proxy addresses. Validate which address PHP receives as `REMOTE_ADDR` on FastComet and whether a CDN or reverse proxy sits in front of it.
- If FastComet already restores the real client IP, use that server-provided address. Otherwise, configure only the verified forwarding proxy addresses and the headers they overwrite. Test that distinct clients receive distinct IP buckets and that a direct client cannot change its bucket by sending its own forwarding header.
- Verify both storefront locales and test representative customers sharing one IP. A proxy IP shared by all visitors would make the IP limits apply across those visitors.
