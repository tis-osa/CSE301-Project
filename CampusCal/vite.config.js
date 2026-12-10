import react from "@vitejs/plugin-react";
import { defineConfig } from "vite";

// https://vite.dev/config/
export default defineConfig({
    plugins: [react()],
    // relative paths so the built site also works in a sub-folder (XAMPP htdocs)
    base: "./",
    server: {
        // while developing, /api goes to the PHP server (php -S 127.0.0.1:8000 -t ../api ...)
        proxy: { "/api": "http://127.0.0.1:8000" },
    },
});
