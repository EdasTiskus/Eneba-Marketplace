# Eneba Marketplace

An Eneba-style game-key marketplace, built for the Eneba Intern Assignment 2027.

- Live site: https://eneba-marketplace-indol.vercel.app
- API: https://eneba-marketplace-api-vpge.onrender.com
- Design and the reasons behind it: [docs/ARCHITECTURE.md](docs/ARCHITECTURE.md)

## Images

All game, DLC, gift card and banner images belong to their respective owners
and are used only for this non-commercial demo. Game covers and banner art are
loaded from Steam's CDN; DLC, gift card and Minecraft images are loaded from
eneba.com's image CDN. Nothing is copied into this repository: the database
only stores the image URLs (see `backend/database/seeders/ImageSeeder.php`).
If an image fails to load, the site shows a generated placeholder instead.
