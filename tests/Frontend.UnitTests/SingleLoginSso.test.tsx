import { render, screen, waitFor, within } from "@testing-library/react";
import userEvent from "@testing-library/user-event";
import { afterEach, describe, expect, it, vi } from "vitest";
import { createDemoAuthProvider } from "../../src/Frontend/apps/single-login/src/auth/demo-auth-provider";
import { SingleLoginApp } from "../../src/Frontend/apps/single-login/src/SingleLoginApp";
import { trackSideEffects } from "./singleLoginTestUtils";

function mockSearch(search: string) {
  vi.spyOn(window, "location", "get").mockReturnValue({
    ...window.location,
    search
  } as Location);
}

describe("Single Login TELUS SSO demo", () => {
  const sideEffects = trackSideEffects();

  afterEach(() => {
    vi.restoreAllMocks();
  });

  it("succeeds by default and lands on the welcome page without MFA", async () => {
    const user = userEvent.setup();
    mockSearch("");
    const provider = createDemoAuthProvider({ delayMs: 0, isDevelopment: true });

    render(<SingleLoginApp provider={provider} />);
    await user.click(screen.getByRole("button", { name: "Login with TELUS SSO" }));

    await waitFor(() => {
      expect(
        screen.getByRole("button", { name: "Welcome" })
      ).toBeInTheDocument();
    });
    expect(
      screen.getByRole("heading", { name: /Welcome, Local Admin/i })
    ).toBeInTheDocument();
    expect(screen.queryByText(/Local demonstration/i)).not.toBeInTheDocument();
    await user.click(screen.getByRole("button", { name: /Local Admin/i }));
    expect(
      screen.queryByRole("menuitem", { name: /Profile/i })
    ).not.toBeInTheDocument();
    expect(
      screen.queryByRole("heading", { name: "Two-factor Authentication" })
    ).not.toBeInTheDocument();
    expect(screen.getByRole("button", { name: "RMS" })).toBeInTheDocument();
    expect(screen.getByRole("button", { name: "Issue Tracker" })).toBeInTheDocument();
    sideEffects.expectNoExternalSideEffects();
  });

  it("shows failure for ?mockSso=failure", async () => {
    const user = userEvent.setup();
    mockSearch("?mockSso=failure");
    const provider = createDemoAuthProvider({ delayMs: 0, isDevelopment: true });

    render(<SingleLoginApp provider={provider} />);
    await user.click(screen.getByRole("button", { name: "Login with TELUS SSO" }));

    await waitFor(() => {
      expect(screen.getByRole("alert")).toHaveTextContent(/TELUS SSO/i);
    });
    expect(screen.getByRole("heading", { name: "Login" })).toBeInTheDocument();
    sideEffects.expectNoExternalSideEffects();
  });

  it("rejects an unrecognized mockSso override safely", async () => {
    const user = userEvent.setup();
    mockSearch("?mockSso=unexpected");
    const provider = createDemoAuthProvider({ delayMs: 0, isDevelopment: true });

    render(<SingleLoginApp provider={provider} />);
    await user.click(screen.getByRole("button", { name: "Login with TELUS SSO" }));

    await waitFor(() => {
      expect(screen.getByRole("alert")).toHaveTextContent(
        /Unable to complete TELUS SSO sign-in/i
      );
    });
    sideEffects.expectNoExternalSideEffects();
  });

  it("clears signed-in state when the user signs out", async () => {
    const user = userEvent.setup();
    mockSearch("");
    const provider = createDemoAuthProvider({ delayMs: 0, isDevelopment: true });

    render(<SingleLoginApp provider={provider} />);
    await user.click(screen.getByRole("button", { name: "Login with TELUS SSO" }));
    await screen.findByRole("button", { name: "Welcome" });

    const portalNav = screen.getByRole("navigation", { name: "Online Portal" });
    await user.click(
      within(portalNav).getByRole("button", { name: "Sign Out" })
    );
    expect(screen.getByRole("heading", { name: "Login" })).toBeInTheDocument();
    expect(provider.getIdentity()).toBeNull();
    sideEffects.expectNoExternalSideEffects();
  });
});
