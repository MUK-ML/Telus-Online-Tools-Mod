export class ApiError extends Error {
  constructor(
    public readonly status: number,
    message: string
  ) {
    super(message);
    this.name = "ApiError";
  }
}

export interface ApiClient {
  get<TResponse>(path: string): Promise<TResponse>;
  post<TResponse, TBody>(path: string, body: TBody): Promise<TResponse>;
}

export function createApiClient(
  baseUrl: string,
  fetchImplementation: typeof fetch = fetch
): ApiClient {
  const normalizedBaseUrl = baseUrl.replace(/\/+$/, "");

  async function send<TResponse>(
    path: string,
    init?: RequestInit
  ): Promise<TResponse> {
    const headers = new Headers(init?.headers);
    if (!headers.has("Accept")) {
      headers.set("Accept", "application/json");
    }

    if (init?.body && !headers.has("Content-Type")) {
      headers.set("Content-Type", "application/json");
    }

    const response = await fetchImplementation(
      `${normalizedBaseUrl}/${path.replace(/^\/+/, "")}`,
      {
        ...init,
        headers
      }
    );

    if (!response.ok) {
      throw new ApiError(response.status, `API request failed (${response.status})`);
    }

    return (await response.json()) as TResponse;
  }

  return {
    get: <TResponse>(path: string) => send<TResponse>(path),
    post: <TResponse, TBody>(path: string, body: TBody) =>
      send<TResponse>(path, {
        method: "POST",
        body: JSON.stringify(body)
      })
  };
}
