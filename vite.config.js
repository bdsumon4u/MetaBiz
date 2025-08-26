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
                "resources/css/filament/sentinel/theme.css",
                "resources/css/filament/tenant/theme.css",
            ],
            refresh: true,
        }),
        tailwindcss(),
    ],
});
