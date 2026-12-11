export interface FrontendEnvironment {
  apiBaseUrl: string | null;
}

export function readFrontendEnvironment(
  values: Record<string, string | undefined>
): FrontendEnvironment {
  const configuredApiBaseUrl = values.VITE_API_BASE_URL?.trim();

  if (!configuredApiBaseUrl) {
    return { apiBaseUrl: null };
  }

  if (
    configuredApiBaseUrl.startsWith("/") &&
    !configuredApiBaseUrl.startsWith("//")
  ) {
    return { apiBaseUrl: configuredApiBaseUrl.replace(/\/+$/, "") };
  }

  let parsedUrl: URL;
  try {
    parsedUrl = new URL(configuredApiBaseUrl);
  } catch {
    throw new Error("VITE_API_BASE_URL must be an absolute HTTP(S) URL or a path.");
  }

  if (parsedUrl.protocol !== "http:" && parsedUrl.protocol !== "https:") {
    throw new Error("VITE_API_BASE_URL must use HTTP or HTTPS.");
  }

  return { apiBaseUrl: parsedUrl.toString().replace(/\/+$/, "") };
}

export function getFrontendEnvironment(): FrontendEnvironment {
  return readFrontendEnvironment(import.meta.env);
}
