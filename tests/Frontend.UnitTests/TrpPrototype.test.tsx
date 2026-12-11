import { render, screen, waitFor } from "@testing-library/react";
import userEvent from "@testing-library/user-event";
import { describe, expect, it } from "vitest";
import { TrpApp } from "../../src/Frontend/apps/trp/src/TrpApp";

describe("TRP prototype", () => {
  it("shows Validation Projects list with filters and Local OEM group", async () => {
    const user = userEvent.setup();
    render(<TrpApp />);

    expect(screen.getByRole("button", { name: "TRP home" })).toBeInTheDocument();
    expect(
      screen.getByRole("heading", { name: "Validation Projects - Project List" })
    ).toBeInTheDocument();
    expect(screen.getByRole("button", { name: "Project List" })).toHaveAttribute(
      "aria-current",
      "page"
    );
    expect(screen.getByText("Show Cancelled Projects")).toBeInTheDocument();
    expect(screen.getByLabelText("Show Projects in:")).toHaveValue("1");
    expect(screen.getByRole("columnheader", { name: "Project Name" })).toBeInTheDocument();

    await waitFor(() => {
      expect(screen.getByText("Local OEM")).toBeInTheDocument();
    });
    expect(screen.getByRole("button", { name: "Details" })).toBeInTheDocument();
    expect(
      screen.getByRole("button", { name: "Validation Progress" })
    ).toBeInTheDocument();
    expect(screen.getByRole("button", { name: "Add Project" })).toBeInTheDocument();

    await user.click(screen.getByRole("button", { name: "Details" }));
    expect(
      screen.getByRole("heading", {
        name: "Validation Projects - Project List - Project Details"
      })
    ).toBeInTheDocument();
    await waitFor(() => {
      expect(screen.getByText("Local Dev Device")).toBeInTheDocument();
    });
    expect(screen.getByText("Local OEM")).toBeInTheDocument();
    expect(screen.getByText("Demo Model")).toBeInTheDocument();
    expect(screen.getByText("DM-1")).toBeInTheDocument();
    expect(screen.getByText("Tier 2")).toBeInTheDocument();
    expect(screen.getByText("Smartphone")).toBeInTheDocument();
    expect(screen.getByText("/local-dev")).toBeInTheDocument();
    expect(screen.getByText("Seed project for list screens")).toBeInTheDocument();
    expect(screen.getByText("Active")).toBeInTheDocument();
    expect(screen.getByRole("button", { name: "Phase Info" })).toBeInTheDocument();
    expect(
      screen.getByRole("button", { name: "Back to Project List" })
    ).toBeInTheDocument();
    expect(
      screen.getByRole("button", { name: "Validation Progress" })
    ).toBeInTheDocument();
    expect(
      screen.getByRole("button", { name: "Edit Project" })
    ).toBeInTheDocument();
    expect(
      screen.getByRole("button", { name: /Show change logs/i })
    ).toBeInTheDocument();
  });

  it("opens Add Project from the floating plus button", async () => {
    const user = userEvent.setup();
    render(<TrpApp />);

    await user.click(screen.getByRole("button", { name: "Add Project" }));
    expect(
      screen.getByRole("heading", {
        name: "Validation Projects - Project List - Add Project"
      })
    ).toBeInTheDocument();
    expect(screen.getByLabelText("Vendor")).toBeInTheDocument();
    expect(screen.getByLabelText("Project Name")).toBeInTheDocument();
    expect(screen.getByLabelText("Model Name")).toBeInTheDocument();
    expect(screen.getAllByText("TELUS").length).toBeGreaterThan(0);
    expect(screen.getAllByText("Koodo").length).toBeGreaterThan(0);
    expect(screen.getByLabelText("Primary Brand")).toBeInTheDocument();
    expect(screen.getByLabelText("Tier")).toBeInTheDocument();
    expect(screen.getByLabelText("Category")).toBeInTheDocument();
    expect(screen.getByLabelText("Start Phase")).toBeInTheDocument();
    expect(screen.getByLabelText("Device Lead")).toBeInTheDocument();
    expect(screen.getByLabelText("Project Folder")).toBeInTheDocument();
    expect(screen.getByLabelText("Details")).toBeInTheDocument();
    expect(
      screen.getByRole("button", { name: "Back to Project List" })
    ).toBeInTheDocument();
    expect(
      screen.getByRole("button", { name: "Create Project" })
    ).toBeInTheDocument();

    await user.selectOptions(screen.getByLabelText("Vendor"), "Local OEM");
    await user.type(screen.getByLabelText("Project Name"), "New Local Device");
    await user.click(screen.getByRole("button", { name: "Create Project" }));

    expect(
      screen.getByRole("heading", { name: "Validation Projects - Project List" })
    ).toBeInTheDocument();
    expect(screen.getByRole("alert")).toHaveTextContent(
      /Project "New Local Device" created/i
    );
  });

  it("opens SCORE Project results list from the top menu", async () => {
    const user = userEvent.setup();
    render(<TrpApp />);

    await user.click(screen.getByRole("button", { name: "SCORE Project" }));
    expect(
      screen.getByRole("heading", {
        level: 1,
        name: "Results Statistics - SCORE Project"
      })
    ).toBeInTheDocument();
    expect(screen.getByRole("button", { name: "SCORE Project" })).toHaveAttribute(
      "aria-current",
      "page"
    );
    await waitFor(() => {
      expect(screen.getByText("Local Dev Device")).toBeInTheDocument();
    });
    expect(screen.getByText("TELUS")).toBeInTheDocument();
    expect(screen.getByText("IOT []")).toBeInTheDocument();
    expect(screen.getByRole("button", { name: "Details" })).toBeInTheDocument();
  });
});
