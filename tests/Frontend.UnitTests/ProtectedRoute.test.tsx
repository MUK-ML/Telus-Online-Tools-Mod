import { render, screen } from "@testing-library/react";
import { describe, expect, it } from "vitest";
import { ProtectedRoute } from "../../src/Frontend/packages/auth-client/src/ProtectedRoute";

describe("protected-route integration seam", () => {
  it("uses the caller-provided fallback until an adapter reports authenticated", () => {
    const { rerender } = render(
      <ProtectedRoute
        authenticationStatus={null}
        fallback={<p>Authentication is not configured.</p>}
      >
        <p>Protected content</p>
      </ProtectedRoute>
    );

    expect(screen.getByText("Authentication is not configured.")).toBeVisible();
    expect(screen.queryByText("Protected content")).not.toBeInTheDocument();

    rerender(
      <ProtectedRoute
        authenticationStatus={{ authenticated: true }}
        fallback={<p>Authentication is not configured.</p>}
      >
        <p>Protected content</p>
      </ProtectedRoute>
    );

    expect(screen.getByText("Protected content")).toBeVisible();
  });
});
