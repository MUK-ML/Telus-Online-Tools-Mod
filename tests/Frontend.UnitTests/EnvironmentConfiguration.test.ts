import { describe, expect, it } from "vitest";
import { readFrontendEnvironment } from "../../src/Frontend/packages/config/src/environment";

describe("frontend environment configuration", () => {
  it("does not invent an API endpoint when none is configured", () => {
    expect(readFrontendEnvironment({})).toEqual({ apiBaseUrl: null });
  });

  it("normalizes relative paths and accepts HTTP(S) endpoints", () => {
    expect(readFrontendEnvironment({ VITE_API_BASE_URL: "/api/v1/" })).toEqual({
      apiBaseUrl: "/api/v1"
    });
    expect(
      readFrontendEnvironment({
        VITE_API_BASE_URL: "https://api.example.test/v1/"
      })
    ).toEqual({ apiBaseUrl: "https://api.example.test/v1" });
  });

  it("rejects non-HTTP protocols and malformed absolute URLs", () => {
    expect(() =>
      readFrontendEnvironment({ VITE_API_BASE_URL: "javascript:alert(1)" })
    ).toThrow("must use HTTP or HTTPS");
    expect(() =>
      readFrontendEnvironment({ VITE_API_BASE_URL: "//api.example.test" })
    ).toThrow("must be an absolute HTTP(S) URL or a path");
    expect(() =>
      readFrontendEnvironment({ VITE_API_BASE_URL: "not a URL" })
    ).toThrow("must be an absolute HTTP(S) URL or a path");
  });
});
