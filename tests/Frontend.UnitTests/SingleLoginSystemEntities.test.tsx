import { render, screen, waitFor, within } from "@testing-library/react";
import userEvent from "@testing-library/user-event";
import { describe, expect, it } from "vitest";
import { createDemoAuthProvider } from "../../src/Frontend/apps/single-login/src/auth/demo-auth-provider";
import { resetSystemEntitiesProvider } from "../../src/Frontend/apps/single-login/src/auth/system-entities-fixtures";
import { SingleLoginApp } from "../../src/Frontend/apps/single-login/src/SingleLoginApp";
import { trackSideEffects } from "./singleLoginTestUtils";

async function openSystemTables(user: ReturnType<typeof userEvent.setup>) {
  resetSystemEntitiesProvider();
  const provider = createDemoAuthProvider({ delayMs: 0, isDevelopment: true });
  render(<SingleLoginApp provider={provider} />);
  await user.click(screen.getByRole("button", { name: "Login with TELUS SSO" }));
  await screen.findByRole("button", { name: "Welcome" });
  await user.click(screen.getByRole("button", { name: /System Tables/i }));
  await screen.findByRole("heading", { name: "System Information" });
}

describe("Single Login System Tables entity screens", () => {
  const sideEffects = trackSideEffects();

  it("opens Online Tools from System Tables and saves a new tool", async () => {
    const user = userEvent.setup();
    await openSystemTables(user);

    await user.click(screen.getByRole("button", { name: "Online Tools:" }));
    await screen.findByRole("button", { name: "+ Add New Online Tool" });
    expect(
      within(screen.getByRole("main")).getByText("Chamber")
    ).toBeInTheDocument();

    await user.click(screen.getByRole("button", { name: "+ Add New Online Tool" }));
    await screen.findByLabelText(/Name/);

    await user.type(screen.getByLabelText(/Name/), "Field Notes");
    await user.type(screen.getByLabelText(/Single Login URL/), "http://localhost/notes");
    await user.type(screen.getByLabelText(/Passcode/), "demo-pass");
    await user.selectOptions(screen.getByLabelText(/Enabled/), "1");
    await user.click(screen.getByRole("button", { name: "Save" }));

    await waitFor(() => {
      expect(screen.getByRole("alert")).toHaveTextContent(
        /Online tool "Field Notes" saved/i
      );
    });
    expect(screen.getByText("Field Notes")).toBeInTheDocument();
    sideEffects.expectNoExternalSideEffects();
  });

  it("opens Users Groups from System Tables and edits a group", async () => {
    const user = userEvent.setup();
    await openSystemTables(user);

    await user.click(screen.getByRole("button", { name: "Users Groups:" }));
    await screen.findByRole("button", { name: "+ Add New User Group" });
    expect(screen.getByText("Administrators")).toBeInTheDocument();

    const adminRow = screen.getByText("Administrators").closest("tr");
    expect(adminRow).not.toBeNull();
    await user.click(within(adminRow as HTMLElement).getByRole("button", { name: /Edit/i }));

    await screen.findByLabelText(/Group Name/);
    expect(screen.getByLabelText(/Group Name/)).toHaveValue("Administrators");
    expect(screen.getByLabelText(/Admin Access/)).toHaveValue("1");

    await user.clear(screen.getByLabelText(/Description/));
    await user.type(screen.getByLabelText(/Description/), "Primary admins");
    await user.click(screen.getByRole("button", { name: "Save" }));

    await waitFor(() => {
      expect(screen.getByRole("alert")).toHaveTextContent(
        /User group "Administrators" saved/i
      );
    });
    expect(screen.getByText("Primary admins")).toBeInTheDocument();
    sideEffects.expectNoExternalSideEffects();
  });

  it("opens Users from System Tables", async () => {
    const user = userEvent.setup();
    await openSystemTables(user);

    await user.click(screen.getByRole("button", { name: "Users:" }));
    await waitFor(() => {
      expect(
        screen.getByRole("button", { name: /\+ Add New User/i })
      ).toBeInTheDocument();
    });
    expect(screen.getByText("Local")).toBeInTheDocument();
    sideEffects.expectNoExternalSideEffects();
  });
});
