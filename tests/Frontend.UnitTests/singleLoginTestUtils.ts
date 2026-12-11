import { afterEach, beforeEach, expect, vi } from "vitest";

export function trackSideEffects() {
  const fetchMock = vi.fn();
  const xhrOpen = vi.fn();
  const storageSetItem = vi.spyOn(Storage.prototype, "setItem");

  beforeEach(() => {
    vi.stubGlobal("fetch", fetchMock);
    vi.stubGlobal(
      "XMLHttpRequest",
      vi.fn(function MockXHR(this: { open: typeof xhrOpen }) {
        this.open = xhrOpen;
      })
    );
  });

  afterEach(() => {
    fetchMock.mockClear();
    xhrOpen.mockClear();
    storageSetItem.mockClear();
    vi.unstubAllGlobals();
  });

  return {
    expectNoExternalSideEffects() {
      expect(fetchMock).not.toHaveBeenCalled();
      expect(xhrOpen).not.toHaveBeenCalled();
      expect(storageSetItem).not.toHaveBeenCalled();
    }
  };
}

export async function flushMockDelay(ms = 50) {
  await vi.advanceTimersByTimeAsync(ms);
}
