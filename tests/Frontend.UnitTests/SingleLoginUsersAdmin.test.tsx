import { render, screen, waitFor, within } from "@testing-library/react";
import userEvent from "@testing-library/user-event";
import { describe, expect, it } from "vitest";
import { resetAdminUsersProvider } from "../../src/Frontend/apps/single-login/src/auth/admin-fixtures";
import { createDemoAuthProvider } from "../../src/Frontend/apps/single-login/src/auth/demo-auth-provider";
import { SingleLoginApp } from "../../src/Frontend/apps/single-login/src/SingleLoginApp";
import { trackSideEffects } from "./singleLoginTestUtils";

async function signInWithSso(user: ReturnType<typeof userEvent.setup>) {
  resetAdminUsersProvider();
  const provider = createDemoAuthProvider({ delayMs: 0, isDevelopment: true });
  render(<SingleLoginApp provider={provider} />);
  await user.click(screen.getByRole("button", { name: "Login with TELUS SSO" }));
  await screen.findByRole("button", { name: "Welcome" });
  return provider;
}

async function openUsers(user: ReturnType<typeof userEvent.setup>) {
  await signInWithSso(user);
  await user.click(screen.getByRole("button", { name: /^Users$/i }));
  await screen.findByRole("button", { name: /\+ Add New User/i });
}

describe("Single Login Users and User Sessions", () => {
  const sideEffects = trackSideEffects();

  it("opens Users from Admin Panel with filter and search controls", async () => {
    const user = userEvent.setup();
    await openUsers(user);

    expect(screen.getByText("Local")).toBeInTheDocument();
    expect(screen.getByText("Admin")).toBeInTheDocument();
    expect(screen.getAllByText("Administrators").length).toBeGreaterThan(0);
    expect(screen.getByText("Admin Access")).toBeInTheDocument();

    await user.selectOptions(screen.getByLabelText("Group"), "2");
    await user.click(screen.getByRole("button", { name: "Filter" }));
    await waitFor(() => {
      expect(
        screen.getByText(/Click on the "Add New User" button above/i)
      ).toBeInTheDocument();
    });

    sideEffects.expectNoExternalSideEffects();
  });

  it("opens New User form, generates password, and saves a user", async () => {
    const user = userEvent.setup();
    await openUsers(user);

    await user.click(screen.getByRole("button", { name: /\+ Add New User/i }));
    await screen.findByRole("button", { name: "Account Details" });
    expect(screen.getByText("New User")).toBeInTheDocument();
    expect(screen.getByText("Custom Permissions")).toBeInTheDocument();

    await user.type(screen.getByLabelText(/First Name/), "Casey");
    await user.type(screen.getByLabelText(/Last Name/), "Lee");
    await user.type(screen.getByLabelText(/Email Address/), "casey@example.com");
    await user.type(screen.getByLabelText(/User Name/), "casey");
    await user.click(screen.getByRole("button", { name: /Generate password/i }));
    expect(screen.getByLabelText(/Temporary Password/)).not.toHaveValue("");
    await user.selectOptions(screen.getByLabelText(/^Group/), "2");
    await user.click(screen.getByRole("button", { name: "Save" }));

    await waitFor(() => {
      expect(screen.getByRole("alert")).toHaveTextContent(/User "Casey Lee" saved/i);
    });
    expect(screen.getByText("Casey")).toBeInTheDocument();
    expect(screen.getByText("Lee")).toBeInTheDocument();
    sideEffects.expectNoExternalSideEffects();
  });

  it("opens Edit User with current information and linked tools tab", async () => {
    const user = userEvent.setup();
    await openUsers(user);

    const adminRow = screen.getByText("Local").closest("tr");
    expect(adminRow).not.toBeNull();
    await user.click(within(adminRow as HTMLElement).getByRole("button", { name: /Edit/i }));

    await screen.findByText("Current User Information");
    expect(screen.getByLabelText(/First Name/)).toHaveValue("Local");
    expect(screen.getByLabelText(/Last Name/)).toHaveValue("Admin");
    expect(screen.getByLabelText(/Email Address/)).toHaveValue("admin@localhost.local");
    expect(screen.getByLabelText(/User Name/)).toHaveAttribute("readonly");
    expect(screen.getByText(/Not locked out/i)).toBeInTheDocument();

    await user.click(screen.getByRole("button", { name: "Linked Tools" }));
    expect(
      screen.getByRole("button", { name: /Link all tools by Email Address/i })
    ).toBeInTheDocument();
    expect(
      within(screen.getByRole("main")).getByText("Chamber")
    ).toBeInTheDocument();

    await user.click(screen.getByRole("button", { name: "Account Details" }));
    await user.clear(screen.getByLabelText(/Role/));
    await user.type(screen.getByLabelText(/Role/), "super-admin");
    await user.click(screen.getByRole("button", { name: "Save" }));

    await waitFor(() => {
      expect(screen.getByRole("alert")).toHaveTextContent(/User "Local Admin" saved/i);
    });
    sideEffects.expectNoExternalSideEffects();
  });

  it("opens User Sessions with summary and detail tables", async () => {
    const user = userEvent.setup();
    await signInWithSso(user);

    await user.click(screen.getByRole("button", { name: /User Sessions/i }));

    await waitFor(() => {
      expect(screen.getByText(/Total number of sessions:/i)).toBeInTheDocument();
    });
    expect(screen.getByRole("columnheader", { name: "Tool Name" })).toBeInTheDocument();
    expect(screen.getByRole("columnheader", { name: "Session Count" })).toBeInTheDocument();
    expect(
      screen.getByRole("columnheader", { name: "Active Sessions (1 Hour)" })
    ).toBeInTheDocument();
    expect(screen.getAllByText("SINGLE LOGIN").length).toBeGreaterThan(0);
    expect(screen.getAllByText("Local Admin").length).toBeGreaterThan(0);
    expect(screen.getByRole("columnheader", { name: "Last Activity Time" })).toBeInTheDocument();

    sideEffects.expectNoExternalSideEffects();
  });
});
