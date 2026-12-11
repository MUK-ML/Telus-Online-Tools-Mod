import { waitFor } from "@testing-library/react";
import { afterEach, describe, expect, it } from "vitest";
import * as entry from "../../src/Frontend/apps/single-login/src/single-spa-entry";

describe("Single Login mount lifecycle", () => {
  afterEach(async () => {
    try {
      await entry.unmount({});
    } catch {
      // Ignore when nothing was mounted.
    }

    document.body.innerHTML = "";
  });

  it("mounts into #tool-container and cleans up the React root on unmount", async () => {
    document.body.innerHTML = `<div id="tool-container"></div>`;

    await entry.bootstrap({});
    await entry.mount({});

    await waitFor(() => {
      expect(document.getElementById("tool-container")?.textContent).toMatch(
        /Login/
      );
    });

    await entry.unmount({});
    expect(document.getElementById("tool-container")?.childElementCount).toBe(0);
  });

  it("rejects mounting when #tool-container is missing", async () => {
    document.body.innerHTML = `<div id="other"></div>`;

    await expect(entry.mount({})).rejects.toThrow(/#tool-container/);
  });
});
