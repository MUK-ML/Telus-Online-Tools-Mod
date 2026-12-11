import { render, screen, waitFor } from "@testing-library/react";
import userEvent from "@testing-library/user-event";
import { describe, expect, it } from "vitest";
import { createDemoAuthProvider } from "../../src/Frontend/apps/single-login/src/auth/demo-auth-provider";
import { SingleLoginApp } from "../../src/Frontend/apps/single-login/src/SingleLoginApp";
import { trackSideEffects } from "./singleLoginTestUtils";

describe("Single Login System Tables", () => {
  const sideEffects = trackSideEffects();

  it("opens System Tables from Admin Panel and saves configuration locally", async () => {
    const user = userEvent.setup();
    const provider = createDemoAuthProvider({ delayMs: 0, isDevelopment: true });

    render(<SingleLoginApp provider={provider} />);
    await user.click(screen.getByRole("button", { name: "Login with TELUS SSO" }));
    await screen.findByRole("button", { name: "Welcome" });

    await user.click(screen.getByRole("button", { name: /System Tables/i }));

    await waitFor(() => {
      expect(
        screen.getByRole("heading", { name: "System Information" })
      ).toBeInTheDocument();
    });

    expect(screen.getByText("Online Tools:")).toBeInTheDocument();
    expect(screen.getByText("9")).toBeInTheDocument();
    expect(screen.getByText("Disabled")).toBeInTheDocument();
    expect(screen.getByLabelText("Application Version:")).toHaveValue(
      "local-1.0.0"
    );

    await user.click(screen.getByLabelText("reCAPTCHA Verification:"));
    await user.clear(screen.getByLabelText("Application Version:"));
    await user.type(screen.getByLabelText("Application Version:"), "local-1.0.1");
    await user.click(screen.getByRole("button", { name: "Save Settings" }));

    await waitFor(() => {
      expect(screen.getByRole("alert")).toHaveTextContent(/reCAPTCHA check enabled/i);
    });
    expect(screen.getByText("Enabled")).toBeInTheDocument();
    expect(screen.getByLabelText("Application Version:")).toHaveValue(
      "local-1.0.1"
    );
    sideEffects.expectNoExternalSideEffects();
  });
});
