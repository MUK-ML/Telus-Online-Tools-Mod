import { fileURLToPath } from "node:url";
import react from "@vitejs/plugin-react";
import { defineConfig } from "vitest/config";

const repositoryRoot = fileURLToPath(new URL("../../", import.meta.url));
const resolveModule = (specifier: string) =>
  fileURLToPath(import.meta.resolve(specifier));
const resolvePackageDirectory = (specifier: string) =>
  fileURLToPath(new URL(".", import.meta.resolve(specifier)));

export default defineConfig({
  root: repositoryRoot,
  plugins: [react()],
  resolve: {
    alias: [
      {
        find: /^@testing-library\/jest-dom\/vitest$/,
        replacement: resolveModule("@testing-library/jest-dom/vitest")
      },
      {
        find: /^@testing-library\/react$/,
        replacement: resolveModule("@testing-library/react")
      },
      {
        find: /^@testing-library\/user-event$/,
        replacement: resolveModule("@testing-library/user-event")
      },
      {
        find: /^react-dom\/(.*)$/,
        replacement: `${resolvePackageDirectory("react-dom")}$1`
      },
      {
        find: /^react\/(.*)$/,
        replacement: `${resolvePackageDirectory("react")}$1`
      },
      {
        find: "react-dom",
        replacement: resolveModule("react-dom")
      },
      {
        find: "react",
        replacement: resolveModule("react")
      },
      {
        find: "vitest",
        replacement: resolveModule("vitest")
      }
    ]
  },
  test: {
    environment: "jsdom",
    include: ["tests/Frontend.UnitTests/**/*.{test,spec}.{ts,tsx}"],
    setupFiles: ["tests/Frontend.UnitTests/setup.ts"],
    restoreMocks: true,
    clearMocks: true
  }
});
