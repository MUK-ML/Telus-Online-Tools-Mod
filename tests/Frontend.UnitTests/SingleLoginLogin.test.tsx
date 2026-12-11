import { render, screen, waitFor } from "@testing-library/react";
import userEvent from "@testing-library/user-event";
import { describe, expect, it, vi } from "vitest";
import { createDemoAuthProvider } from "../../src/Frontend/apps/single-login/src/auth/demo-auth-provider";
import {
  DEMO_CAPTCHA_FAIL_USERNAME,
  DEMO_PASSWORD,
  DEMO_SUCCESS_USERNAME
} from "../../src/Frontend/apps/single-login/src/auth/demo-fixtures";
import { SingleLoginApp } from "../../src/Frontend/apps/single-login/src/SingleLoginApp";
import { trackSideEffects } from "./singleLoginTestUtils";

describe("Single Login local login", () => {
  const sideEffects = trackSideEffects();

  it("rejects username and password outside legacy bounds without calling the provider", async () => {
    const user = userEvent.setup();
    const provider = createDemoAuthProvider({ delayMs: 0 });
    const loginSpy = vi.spyOn(provider, "login");

    render(<SingleLoginApp provider={provider} />);

    await user.type(screen.getByLabelText("Username"), "ab");
    await user.type(screen.getByLabelText("Password"), "x");
    await user.click(screen.getByRole("button", { name: "Login" }));

    expect(screen.getByRole("alert")).toHaveTextContent(/3-20 characters/);
    expect(loginSpy).not.toHaveBeenCalled();
    sideEffects.expectNoExternalSideEffects();
  });

  it("advances the success fixture to MFA and clears the password field", async () => {
    const user = userEvent.setup();
    const provider = createDemoAuthProvider({ delayMs: 0 });

    render(<SingleLoginApp provider={provider} />);

    const password = screen.getByLabelText("Password");
    await user.type(screen.getByLabelText("Username"), DEMO_SUCCESS_USERNAME);
    await user.type(password, DEMO_PASSWORD);
    await user.click(screen.getByRole("button", { name: "Login" }));

    await waitFor(() => {
      expect(
        screen.getByRole("heading", { name: "Two-factor Authentication" })
      ).toBeInTheDocument();
    });

    expect(password).toHaveValue("");
    sideEffects.expectNoExternalSideEffects();
  });

  it("shows a CAPTCHA failure fixture without opening MFA", async () => {
    const user = userEvent.setup();
    const provider = createDemoAuthProvider({ delayMs: 0 });

    render(<SingleLoginApp provider={provider} />);

    await user.type(screen.getByLabelText("Username"), DEMO_CAPTCHA_FAIL_USERNAME);
    await user.type(screen.getByLabelText("Password"), DEMO_PASSWORD);
    await user.click(screen.getByRole("button", { name: "Login" }));

    await waitFor(() => {
      expect(screen.getByRole("alert")).toHaveTextContent(/security check/i);
    });
    expect(
      screen.queryByRole("heading", { name: "Two-factor Authentication" })
    ).not.toBeInTheDocument();
    sideEffects.expectNoExternalSideEffects();
  });

  it("shows a generic credential failure for other valid inputs", async () => {
    const user = userEvent.setup();
    const provider = createDemoAuthProvider({ delayMs: 0 });

    render(<SingleLoginApp provider={provider} />);

    await user.type(screen.getByLabelText("Username"), "other.user");
    await user.type(screen.getByLabelText("Password"), DEMO_PASSWORD);
    await user.click(screen.getByRole("button", { name: "Login" }));

    await waitFor(() => {
      expect(screen.getByRole("alert")).toHaveTextContent(/Invalid username or password/i);
    });
    sideEffects.expectNoExternalSideEffects();
  });

  it("exposes accessible names and prevents duplicate submits while pending", async () => {
    const user = userEvent.setup();
    let resolveLogin!: (value: unknown) => void;
    const provider = createDemoAuthProvider({ delayMs: 0 });
    vi.spyOn(provider, "login").mockImplementation(
      () =>
        new Promise((resolve) => {
          resolveLogin = resolve;
        })
    );

    render(<SingleLoginApp provider={provider} />);

    expect(screen.queryByText(/Local demonstration/i)).not.toBeInTheDocument();
    expect(screen.getByLabelText("Username")).toBeInTheDocument();
    expect(screen.getByLabelText("Password")).toBeInTheDocument();
    expect(screen.getByRole("button", { name: "Login" })).toBeInTheDocument();
    expect(
      screen.getByRole("button", { name: "Login with TELUS SSO" })
    ).toBeInTheDocument();

    await user.type(screen.getByLabelText("Username"), DEMO_SUCCESS_USERNAME);
    await user.type(screen.getByLabelText("Password"), DEMO_PASSWORD);
    await user.click(screen.getByRole("button", { name: "Login" }));

    await waitFor(() => {
      expect(screen.getByRole("button", { name: "Signing in…" })).toBeDisabled();
    });

    await user.click(screen.getByRole("button", { name: "Signing in…" }));
    expect(provider.login).toHaveBeenCalledTimes(1);

    resolveLogin({
      kind: "credentialsFailed",
      message: "Invalid username or password. Please try again."
    });

    await waitFor(() => {
      expect(screen.getByRole("button", { name: "Login" })).toBeEnabled();
    });
    sideEffects.expectNoExternalSideEffects();
  });
});
