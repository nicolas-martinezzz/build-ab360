import { defineConfig } from "vitest/config";
import path from "path";

export default defineConfig({
  test: {
    environment: "happy-dom",
    globals: true,
    // scripts/ is covered too: the deploy and staging helpers decide which
    // files reach a webroot, and one of those rules keeps the admin login
    // bypass off the server.
    include: ["src/**/*.{test,spec}.{ts,tsx}", "scripts/**/*.{test,spec}.{mjs,ts}"],
    coverage: {
      provider: "v8",
      include: ["src/lib/diagnostic/**"],
      reporter: ["text", "lcov"],
    },
  },
  resolve: {
    alias: {
      "@": path.resolve(__dirname, "./src"),
    },
  },
});
