import { resolve } from "node:path";
import react from "@vitejs/plugin-react";
import { defineConfig } from "vite";

export default defineConfig({
  plugins: [react()],
  build: {
    lib: {
      entry: resolve(process.cwd(), "src/single-spa-entry.ts"),
      formats: ["es"],
      fileName: "single-spa-entry"
    },
    rollupOptions: {
      external: ["react", "react-dom", "react-dom/client", "single-spa"]
    }
  }
});
