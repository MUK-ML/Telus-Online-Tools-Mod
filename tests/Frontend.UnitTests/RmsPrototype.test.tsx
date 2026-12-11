import { render, screen, waitFor } from "@testing-library/react";
import userEvent from "@testing-library/user-event";
import { describe, expect, it } from "vitest";
import { RmsApp } from "../../src/Frontend/apps/rms/src/RmsApp";

describe("RMS prototype", () => {
  it("shows Requirement Overview with legacy sample version row", async () => {
    const user = userEvent.setup();
    render(<RmsApp />);

    expect(screen.getByRole("button", { name: "RMS home" })).toBeInTheDocument();
    expect(
      screen.getByRole("heading", {
        name: "Development Tool - Requirement Overview"
      })
    ).toBeInTheDocument();

    await waitFor(() => {
      expect(screen.getByText("v1.0 Open")).toBeInTheDocument();
    });
    expect(screen.getByText("GEN")).toBeInTheDocument();
    expect(screen.getByRole("button", { name: "Delta Generator" })).toBeInTheDocument();
    expect(screen.getByRole("button", { name: "Add New Version" })).toBeInTheDocument();

    await user.click(screen.getByRole("button", { name: "View Requirements" }));
    expect(
      screen.getByRole("heading", {
        name: "Development Tool - Subject Requirements (GEN)"
      })
    ).toBeInTheDocument();
    expect(
      screen.getByRole("tab", { name: "Technical Requirements" })
    ).toHaveAttribute("aria-selected", "true");
    expect(screen.getByText(/GEN - Technical Requirements/i)).toBeInTheDocument();
    expect(screen.getByRole("columnheader", { name: "Spec ID" })).toBeInTheDocument();
    expect(
      screen.getByRole("button", { name: "Generate Spec" })
    ).toBeInTheDocument();
    expect(
      screen.getByRole("button", { name: "Back To Subject List" })
    ).toBeInTheDocument();
  });

  it("opens Requirement Editor from Development Tool menu", async () => {
    const user = userEvent.setup();
    render(<RmsApp />);

    await user.click(
      screen.getByRole("button", { name: "Development Tool menu" })
    );
    await user.click(
      screen.getByRole("menuitem", { name: "Requirement Editor" })
    );

    expect(
      screen.getByRole("heading", {
        name: "Development Tool - Requirement Editor"
      })
    ).toBeInTheDocument();
    expect(screen.getByText("Requirement Editor")).toBeInTheDocument();
  });

  it("opens Version Details from the Details button", async () => {
    const user = userEvent.setup();
    render(<RmsApp />);

    await waitFor(() => {
      expect(screen.getByRole("button", { name: "Details" })).toBeInTheDocument();
    });
    await user.click(screen.getByRole("button", { name: "Details" }));

    expect(
      screen.getByRole("heading", {
        name: "Development Tool - Version Details"
      })
    ).toBeInTheDocument();
    expect(screen.getByText("Version Name")).toBeInTheDocument();
    expect(screen.getByText("In-scope Subjects")).toBeInTheDocument();
    expect(screen.getByText("Local-dev open RMS version")).toBeInTheDocument();
    expect(screen.getByText("Open")).toBeInTheDocument();
    expect(
      screen.getByRole("button", { name: "Back to Version List" })
    ).toBeInTheDocument();
    expect(
      screen.getByRole("button", { name: "Edit Version Details" })
    ).toBeInTheDocument();

    await user.click(screen.getByRole("button", { name: "Back to Version List" }));
    expect(
      screen.getByRole("heading", {
        name: "Development Tool - Requirement Overview"
      })
    ).toBeInTheDocument();
  });
});
