import { render, screen, waitFor } from "@testing-library/react";
import userEvent from "@testing-library/user-event";
import { describe, expect, it } from "vitest";
import { createDemoAuthProvider } from "../../src/Frontend/apps/single-login/src/auth/demo-auth-provider";
import {
  DEMO_MFA_SUCCESS_CODE,
  DEMO_PASSWORD,
  DEMO_SUCCESS_USERNAME
} from "../../src/Frontend/apps/single-login/src/auth/demo-fixtures";
import { resetProfileProvider } from "../../src/Frontend/apps/single-login/src/auth/profile-fixtures";
import { SingleLoginApp } from "../../src/Frontend/apps/single-login/src/SingleLoginApp";
import { trackSideEffects } from "./singleLoginTestUtils";

async function enterCode(user: ReturnType<typeof userEvent.setup>, code: string) {
  const inputs = screen.getAllByLabelText(/Digit \d of 6/);
  for (let index = 0; index < code.length; index += 1) {
    await user.clear(inputs[index]);
    await user.type(inputs[index], code[index]);
  }
}

describe("Single Login Profile", () => {
  const sideEffects = trackSideEffects();

  it("opens Profile from the user menu and updates the password", async () => {
    resetProfileProvider();
    const user = userEvent.setup();
    const provider = createDemoAuthProvider({ delayMs: 0, isDevelopment: true });

    render(<SingleLoginApp provider={provider} />);
    await user.type(screen.getByLabelText("Username"), DEMO_SUCCESS_USERNAME);
    await user.type(screen.getByLabelText("Password"), DEMO_PASSWORD);
    await user.click(screen.getByRole("button", { name: "Login" }));
    await screen.findByRole("heading", { name: "Two-factor Authentication" });
    await enterCode(user, DEMO_MFA_SUCCESS_CODE);
    await user.click(screen.getByRole("button", { name: "Verify" }));
    await screen.findByRole("button", { name: "Welcome" });

    await user.click(screen.getByRole("button", { name: /Local Admin/i }));
    await user.click(screen.getByRole("menuitem", { name: /Profile/i }));

    await screen.findByRole("heading", {
      name: "Update your account information"
    });
    expect(screen.getByLabelText("Full Name")).toHaveValue("Local Admin");
    expect(screen.getByText("The password must:")).toBeInTheDocument();

    const nextPassword = "Xx9!mK2pQ#vL";
    await user.type(screen.getByLabelText("Current Password"), DEMO_PASSWORD);
    await user.type(screen.getByLabelText("New Password"), nextPassword);
    await user.tab();
    await user.type(screen.getByLabelText("Retype New Password"), nextPassword);

    expect(screen.getByRole("button", { name: /Generate password/i })).toBeInTheDocument();
    await user.click(screen.getByRole("button", { name: "Save Profile" }));
    await waitFor(() => {
      expect(screen.getByRole("alert")).toHaveTextContent(
        /account password has been updated/i
      );
    });

    sideEffects.expectNoExternalSideEffects();
  });
});
