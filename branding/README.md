# White labeling — SmartRealEstate

Auto-applied on boot (see `docker/apply-branding.php`):
- Application name: **SmartRealEstate** (login page + top bar)
- Site URL: https://smartrealestate.khansirai.cloud
- Currency INR, timezone Asia/Kolkata

Manual (Admin login ke baad, 2 minute):
1. Admin → Settings → Company Logo → `logo.svg` upload karo (is folder wali file, ya apni logo lagao)
2. Admin → Settings → check kar lo: Application Name = SmartRealEstate
3. Real Estate module: left menu me **Properties / Requests / Locations** dikhenge (extension pehle se image me overlay hai; pehle Install wizard ke baad entrypoint `command.php rebuild` chala deta hai)

Note: EspoCRM AGPL-3.0 hai — application name/logo badalna supported feature hai; source-code legal notices code me rehte hain (ye normal hai).
