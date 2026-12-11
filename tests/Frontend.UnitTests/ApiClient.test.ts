import { describe, expect, it, vi } from "vitest";
import { ApiError, createApiClient } from "../../src/Frontend/packages/api-client/src/client";

describe("API client", () => {
  it("requests and returns JSON from the configured API", async () => {
    const fetchImplementation: typeof fetch = async (input, init) => {
      expect(input).toBe("https://api.example.test/v1/projects");
      expect(init?.headers).toBeInstanceOf(Headers);
      expect(new Headers(init?.headers).get("Accept")).toBe("application/json");
      return new Response(JSON.stringify({ id: 7 }), { status: 200 });
    };
    const client = createApiClient("https://api.example.test/v1/", fetchImplementation);

    await expect(client.get<{ id: number }>("/projects")).resolves.toEqual({
      id: 7
    });
  });

  it("keeps a request pending until the response is received", async () => {
    let resolveFetch!: (response: Response) => void;
    const pendingFetch = new Promise<Response>((resolve) => {
      resolveFetch = resolve;
    });
    const client = createApiClient("/api", () => pendingFetch);
    let settled = false;
    const request = client.get<{ status: string }>("/health").finally(() => {
      settled = true;
    });

    await Promise.resolve();
    expect(settled).toBe(false);

    resolveFetch(new Response(JSON.stringify({ status: "ready" }), { status: 200 }));
    await expect(request).resolves.toEqual({ status: "ready" });
    expect(settled).toBe(true);
  });

  it("serializes request bodies and surfaces HTTP failures", async () => {
    const fetchImplementation = vi
      .fn<typeof fetch>()
      .mockResolvedValueOnce(new Response(JSON.stringify({ id: 7 }), { status: 201 }))
      .mockResolvedValueOnce(new Response(null, { status: 503 }));
    const client = createApiClient("/api", fetchImplementation);

    await expect(
      client.post<{ id: number }, { name: string }>("projects", {
        name: "Example"
      })
    ).resolves.toEqual({ id: 7 });

    const request = fetchImplementation.mock.calls[0];
    expect(request[0]).toBe("/api/projects");
    expect(request[1]?.method).toBe("POST");
    expect(request[1]?.body).toBe(JSON.stringify({ name: "Example" }));
    expect(new Headers(request[1]?.headers).get("Content-Type")).toBe(
      "application/json"
    );

    await expect(client.get("projects")).rejects.toEqual(
      new ApiError(503, "API request failed (503)")
    );
  });
});
