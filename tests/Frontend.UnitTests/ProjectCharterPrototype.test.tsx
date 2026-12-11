import { render, screen, waitFor, within } from "@testing-library/react";
import userEvent from "@testing-library/user-event";
import { describe, expect, it } from "vitest";
import { resetPcProvider } from "../../src/Frontend/apps/project-charter/src/auth/pc-fixtures";
import { ProjectCharterApp } from "../../src/Frontend/apps/project-charter/src/ProjectCharterApp";

describe("Project Charter prototype", () => {
  it("shows Project List with demo project and filters", async () => {
    resetPcProvider();
    const user = userEvent.setup();
    render(<ProjectCharterApp />);

    expect(
      screen.getByRole("button", { name: "Project Charter home" })
    ).toBeInTheDocument();
    expect(await screen.findByText("Demo Project")).toBeInTheDocument();
    expect(screen.getAllByText("Demo OEM").length).toBeGreaterThan(0);
    expect(screen.getByRole("button", { name: /\+ Add New Project/i })).toBeInTheDocument();

    await user.selectOptions(screen.getByLabelText("Vendor"), "Acme Devices");
    await user.click(screen.getByRole("button", { name: "Filter" }));
    expect(screen.getByText("Alpha Handset")).toBeInTheDocument();
    expect(screen.queryByText("Demo Project")).not.toBeInTheDocument();
  });

  it("opens Schedule Overview tabs from Project Charter menu", async () => {
    resetPcProvider();
    const user = userEvent.setup();
    render(<ProjectCharterApp />);

    await user.click(screen.getByRole("button", { name: "Project Charter menu" }));
    await user.click(screen.getByRole("menuitem", { name: /Schedule Overview/i }));

    expect(screen.getByRole("button", { name: "In-Progress" })).toBeInTheDocument();
    expect(screen.getByText("Alpha Handset")).toBeInTheDocument();

    await user.click(screen.getByRole("button", { name: "Completed (Last 30 Days)" }));
    expect(screen.getByText("Demo Project")).toBeInTheDocument();
    expect(screen.getByText("LAUNCH TA Date")).toBeInTheDocument();
  });

  it("opens Search Project Data and Log Analyzer Anritsu CA", async () => {
    resetPcProvider();
    const user = userEvent.setup();
    render(<ProjectCharterApp />);

    await user.click(screen.getByRole("button", { name: "Search menu" }));
    await user.click(screen.getByRole("menuitem", { name: /Project Data/i }));
    expect(
      screen.getByText(/What project data would you like to search/i)
    ).toBeInTheDocument();

    await user.click(screen.getByRole("button", { name: "Log Analyzer menu" }));
    await user.click(screen.getByRole("menuitem", { name: /Anritsu - CA/i }));
    expect(
      screen.getByText(/Procedure to parse Anritsu Log/i)
    ).toBeInTheDocument();

    await user.click(screen.getByRole("button", { name: /Upload Excel Log/i }));
    await waitFor(() => {
      expect(screen.getByRole("alert")).toHaveTextContent(/Demo CA log loaded/i);
    });
    expect(screen.getByText("CA_2A-2A")).toBeInTheDocument();
  });

  it("opens Edit Project Summary from grid Edit", async () => {
    resetPcProvider();
    const user = userEvent.setup();
    render(<ProjectCharterApp />);

    const demoCell = await screen.findByText("Demo Project");
    const demoRow = demoCell.closest("tr");
    expect(demoRow).not.toBeNull();
    await user.click(within(demoRow as HTMLElement).getByRole("button", { name: /Edit/i }));

    expect(
      await screen.findByRole("button", { name: /Save and Exit/i })
    ).toBeInTheDocument();
    expect(screen.getByRole("button", { name: /Save Draft/i })).toBeInTheDocument();
    expect(
      screen.getByRole("button", { name: /Save and Continue/i })
    ).toBeInTheDocument();
    expect(screen.getByRole("button", { name: /Follow Up/i })).toBeInTheDocument();
    expect(screen.getByRole("button", { name: /Close Project/i })).toBeInTheDocument();
    expect(
      screen.getByRole("button", { name: /Legends For Audit Data/i })
    ).toBeInTheDocument();
    expect(screen.getByText(/Status:/i)).toBeInTheDocument();
    expect(screen.getByText("OPEN")).toBeInTheDocument();
    expect(screen.getByText("LAUNCH")).toBeInTheDocument();
    expect(screen.getByRole("tab", { name: "Summary" })).toHaveAttribute(
      "aria-selected",
      "true"
    );
    expect(screen.getByRole("tab", { name: "Device Specification" })).toBeInTheDocument();
    expect(screen.getByRole("tab", { name: "PC-V" })).toBeInTheDocument();
    expect(screen.getByLabelText("Model Number")).toHaveValue("Demo Model");
    expect(screen.getByLabelText("OEM Codename")).toHaveValue("Demo");
    expect(screen.getByLabelText("MSA Signed")).toHaveValue("NOT SIGNED");
    expect(
      screen.getByRole("heading", { name: "Stakeholders list" })
    ).toBeInTheDocument();
    expect(screen.getByLabelText("TELUS Brand Scope")).toBeChecked();
    expect(screen.getByLabelText("Koodo Brand Scope")).not.toBeChecked();
  });

  it("opens Add New Project Charter and saves a draft", async () => {
    resetPcProvider();
    const user = userEvent.setup();
    render(<ProjectCharterApp />);

    await user.click(screen.getByRole("button", { name: /\+ Add New Project/i }));

    expect(
      screen.getByRole("heading", { name: "Stakeholders list" })
    ).toBeInTheDocument();
    expect(screen.getByText("Summary")).toBeInTheDocument();
    expect(screen.getByLabelText("Model Number")).toBeInTheDocument();
    expect(screen.getByLabelText("TELUS Expected TA Date")).toBeInTheDocument();
    expect(screen.getByLabelText("Koodo Brand Scope")).toBeInTheDocument();

    await user.type(screen.getByLabelText("Model Number"), "PX-9000");
    await user.type(screen.getByLabelText("OEM Codename"), "Phoenix");
    await user.click(screen.getByRole("button", { name: /Save Draft/i }));

    await waitFor(() => {
      expect(screen.getByRole("alert")).toHaveTextContent(/Draft saved for "PX-9000"/i);
    });
    expect((await screen.findAllByText("PX-9000")).length).toBeGreaterThan(0);
  });
});
