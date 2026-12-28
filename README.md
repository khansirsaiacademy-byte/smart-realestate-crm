# SmartRealEstate CRM — EspoCRM + Real Estate extension (Coolify)

- EspoCRM **10.1.10** (PHP 8.4) + official **ext-real-estate 1.8.7** (AGPL-3.0)
- Domain: `https://smartrealestate.khansirai.cloud`
- Stack: Apache PHP-FPM-in-one image + MariaDB 11 (Docker Compose, Coolify-ready)

## Coolify deployment steps
1. DNS pehle: `smartrealestate.khansirai.cloud` ka **A record → Coolify server public IP** banao (bina iske Let's Encrypt cert nahi banega).
2. Coolify → New Resource → Docker Compose → is repo/zip ko select karo, compose file auto-detect hoga.
3. Environment (Coolify env vars): `DB_PASSWORD`, `DB_ROOT_PASSWORD` strong rakho (`.env.example` dekho). `APP_DOMAIN=smartrealestate.khansirai.cloud` default hai.
4. App service (`app`) pe domain set karo: `https://smartrealestate.khansirai.cloud` (port 80). Deploy.
5. Browser me domain kholo → EspoCRM installer wizard: DB host `db`, port `3306`, db/user/password wohi jo env me diye. Admin user banao.
6. Pehle restart/rebuild ke baad Real Estate module active hoga (Properties, Requests, Locations, matching). White-label auto hai: app name SmartRealEstate, INR, Asia/Kolkata. Logo ke liye Admin → Settings → Company Logo → `branding/logo.svg`.

## Local test (Docker machine par)
```bash
cp .env.example .env   # passwords badlo
docker compose up -d --build
open http://localhost:8080
```
