import { defineConfig } from "vite";
import laravel from "laravel-vite-plugin";
import tailwindcss from "@tailwindcss/vite";

export default defineConfig({
    plugins: [
        laravel({
            input: [
                "resources/css/app.css",
                "resources/js/app.js",
                "resources/css/filament/public/theme.css",
                "resources/css/filament/tenant/theme.css",
                "resources/css/filament/termin/theme.css",
                "resources/css/filament/client/theme.css",
            ],
            refresh: true,
        }),
        tailwindcss(),
    ],
});
