import { act, render, screen, waitFor } from "@testing-library/react";
import userEvent from "@testing-library/user-event";
import { describe, expect, it, vi } from "vitest";
import { createDemoAuthProvider } from "../../src/Frontend/apps/single-login/src/auth/demo-auth-provider";
import {
  DEMO_MFA_EXPIRED_CODE,
  DEMO_MFA_SUCCESS_CODE,
  DEMO_PASSWORD,
  DEMO_SUCCESS_USERNAME,
  MFA_CODE_TTL_MS,
  MFA_PRE_AUTH_TTL_MS,
  MFA_RESEND_COOLDOWN_MS
} from "../../src/Frontend/apps/single-login/src/auth/demo-fixtures";
import { SingleLoginApp } from "../../src/Frontend/apps/single-login/src/SingleLoginApp";
import { trackSideEffects } from "./singleLoginTestUtils";

async function reachMfa(
  user: ReturnType<typeof userEvent.setup>,
  provider = createDemoAuthProvider({ delayMs: 0 }),
  now?: () => number
) {
  render(<SingleLoginApp now={now} provider={provider} />);
  await user.type(screen.getByLabelText("Username"), DEMO_SUCCESS_USERNAME);
  await user.type(screen.getByLabelText("Password"), DEMO_PASSWORD);
  await user.click(screen.getByRole("button", { name: "Login" }));
  await screen.findByRole("heading", { name: "Two-factor Authentication" });
  return provider;
}

async function enterCode(user: ReturnType<typeof userEvent.setup>, code: string) {
  const inputs = screen.getAllByLabelText(/Digit \d of 6/);
  for (let index = 0; index < code.length; index += 1) {
    await user.clear(inputs[index]);
    await user.type(inputs[index], code[index]);
  }
}

describe("Single Login MFA and landing", () => {
  const sideEffects = trackSideEffects();

  it("verifies a successful MFA code and shows the Online Portal welcome page", async () => {
    const user = userEvent.setup();
    await reachMfa(user);

    expect(screen.queryByText(/Local demonstration/i)).not.toBeInTheDocument();
    await enterCode(user, DEMO_MFA_SUCCESS_CODE);
    await user.click(screen.getByRole("button", { name: "Verify" }));

    await waitFor(() => {
      expect(screen.getByRole("button", { name: "Welcome" })).toBeInTheDocument();
    });
    expect(
      screen.getByRole("heading", { name: /Welcome, Local Admin/i })
    ).toBeInTheDocument();
    expect(screen.getByRole("button", { name: "RMS" })).toBeInTheDocument();
    expect(screen.getByRole("button", { name: /Local Admin/ })).toBeInTheDocument();
    expect(screen.getByRole("button", { name: "Issue Tracker" })).toBeInTheDocument();
    expect(screen.getByRole("button", { name: "System Tables" })).toBeInTheDocument();
    expect(screen.getByText("Online Portal local-1.0.0")).toBeInTheDocument();

    await user.click(screen.getByRole("button", { name: "Issue Tracker" }));
    await waitFor(() => {
      expect(
        screen.getByRole("button", { name: "Issue Tracker home" })
      ).toBeInTheDocument();
    });
    expect(screen.getByRole("button", { name: "View Issues" })).toBeInTheDocument();
    expect(screen.getByRole("button", { name: "Welcome" })).toBeInTheDocument();
    sideEffects.expectNoExternalSideEffects();
  });

  it("shows invalid MFA feedback on the MFA view", async () => {
    const user = userEvent.setup();
    await reachMfa(user);

    await enterCode(user, "111111");
    await user.click(screen.getByRole("button", { name: "Verify" }));

    await waitFor(() => {
      expect(screen.getByRole("alert")).toHaveTextContent(/invalid/i);
    });
    expect(
      screen.getByRole("heading", { name: "Two-factor Authentication" })
    ).toBeInTheDocument();
    sideEffects.expectNoExternalSideEffects();
  });

  it("shows expired MFA feedback on the MFA view for the expired fixture", async () => {
    const user = userEvent.setup();
    await reachMfa(user);

    await enterCode(user, DEMO_MFA_EXPIRED_CODE);
    await user.click(screen.getByRole("button", { name: "Verify" }));

    await waitFor(() => {
      expect(screen.getByRole("alert")).toHaveTextContent(/expired/i);
    });
    expect(
      screen.getByRole("heading", { name: "Two-factor Authentication" })
    ).toBeInTheDocument();
    sideEffects.expectNoExternalSideEffects();
  });

  it("returns to login after five failed verification attempts", async () => {
    const user = userEvent.setup();
    await reachMfa(user);

    for (let attempt = 0; attempt < 5; attempt += 1) {
      await enterCode(user, "999999");
      await user.click(screen.getByRole("button", { name: "Verify" }));
      if (attempt < 4) {
        await waitFor(() => {
          expect(screen.getByRole("alert")).toHaveTextContent(/invalid/i);
        });
      }
    }

    await waitFor(() => {
      expect(screen.getByRole("heading", { name: "Login" })).toBeInTheDocument();
    });
    expect(screen.getByRole("alert")).toHaveTextContent(/Too many invalid attempts/i);
    sideEffects.expectNoExternalSideEffects();
  });

  it("supports complete-code paste into the MFA inputs", async () => {
    const user = userEvent.setup();
    await reachMfa(user);

    const first = screen.getByLabelText("Digit 1 of 6");
    first.focus();
    expect(first).toHaveFocus();

    await user.paste(DEMO_MFA_SUCCESS_CODE);
    expect(screen.getByRole("button", { name: "Verify" })).toBeEnabled();
    sideEffects.expectNoExternalSideEffects();
  });

  it("enforces resend cooldown, limit, and separate code/pre-auth expiry", async () => {
    vi.useFakeTimers({ shouldAdvanceTime: true });
    const user = userEvent.setup({ advanceTimers: vi.advanceTimersByTime });
    let current = 1_000_000;
    const provider = createDemoAuthProvider({
      delayMs: 0,
      now: () => current
    });

    try {
      await reachMfa(user, provider, () => current);
      const originalPreAuthExpiresAt = provider.getChallenge()?.preAuthExpiresAt;

      await user.click(screen.getByRole("button", { name: "Resend code" }));
      await waitFor(() => {
        expect(screen.getByTestId("mfa-resend-success")).toHaveTextContent(
          /Your new 2FA code has been sent/i
        );
      });
      expect(provider.getChallenge()?.status).toBe("pending");
      expect(provider.getChallenge()?.codeExpiresAt).toBe(current + MFA_CODE_TTL_MS);
      expect(provider.getChallenge()?.preAuthExpiresAt).toBe(originalPreAuthExpiresAt);
      expect(screen.getByRole("button", { name: /Resend code/ })).toBeDisabled();

      for (let count = 0; count < 2; count += 1) {
        current += MFA_RESEND_COOLDOWN_MS;
        await act(async () => {
          await vi.advanceTimersByTimeAsync(MFA_RESEND_COOLDOWN_MS);
        });
        await user.click(screen.getByRole("button", { name: "Resend code" }));
      }

      await waitFor(() => {
        expect(
          screen.getByRole("button", { name: "Resend limit reached" })
        ).toBeDisabled();
      });

      // Pre-auth expiry returns to login; resends do not extend this window.
      // (Natural code and pre-auth TTLs start equal; code-expired-on-MFA is
      // covered by the 000000 fixture test above.)
      current = 1_000_000 + MFA_PRE_AUTH_TTL_MS;
      expect(provider.getChallenge()?.status).toBe("preAuthExpired");

      await enterCode(user, DEMO_MFA_SUCCESS_CODE);
      await user.click(screen.getByRole("button", { name: "Verify" }));
      await waitFor(() => {
        expect(screen.getByRole("heading", { name: "Login" })).toBeInTheDocument();
      });
      sideEffects.expectNoExternalSideEffects();
    } finally {
      vi.useRealTimers();
    }
  });
});
