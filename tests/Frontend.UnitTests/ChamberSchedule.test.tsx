import { render, screen, waitFor } from "@testing-library/react";
import userEvent from "@testing-library/user-event";
import { describe, expect, it } from "vitest";
import { resetChamberProvider } from "../../src/Frontend/apps/chamber/src/auth/chamber-fixtures";
import { ChamberApp } from "../../src/Frontend/apps/chamber/src/ChamberApp";

describe("Chamber Schedule prototype", () => {
  it("shows the schedule grid and bookings tabs", async () => {
    resetChamberProvider();
    const user = userEvent.setup();
    render(<ChamberApp />);

    expect(screen.getByRole("button", { name: "Chamber" })).toBeInTheDocument();
    expect(screen.getByText(/Wednesday/i)).toBeInTheDocument();
    expect(screen.getByText("Chamber 1")).toBeInTheDocument();
    expect(screen.getByText("(Bloor East RAN)")).toBeInTheDocument();
    expect(screen.getByText("Available")).toBeInTheDocument();
    expect(screen.getByText("No Bookings")).toBeInTheDocument();

    await user.click(screen.getByRole("button", { name: "Add New" }));
    expect(screen.getByLabelText(/Date/)).toBeInTheDocument();
    expect(
      screen.getByRole("button", { name: /Add Booking/i })
    ).toBeInTheDocument();

    await user.click(screen.getByRole("button", { name: "Past (30 days)" }));
    expect(screen.getByText("2026-11-05")).toBeInTheDocument();
    expect(screen.getAllByText("Confirmed").length).toBeGreaterThan(0);
  });

  it("opens admin bookings and edits a booking", async () => {
    resetChamberProvider();
    const user = userEvent.setup();
    render(<ChamberApp />);

    await user.click(screen.getByRole("button", { name: /Admin Panel/i }));
    await user.click(screen.getByRole("menuitem", { name: /^Bookings$/i }));
    await screen.findByText("2026-11-05");
    expect(screen.getByText("2 hr")).toBeInTheDocument();

    await user.click(screen.getByRole("button", { name: /Edit/i }));
    await screen.findByText("Booking Details");
    expect(screen.getByLabelText(/Tester/)).toHaveValue("Local Admin");
    expect(screen.getByText(/Past Comments/i)).toBeInTheDocument();

    await user.clear(screen.getByLabelText(/Admin Comment/));
    await user.type(screen.getByLabelText(/Admin Comment/), "Reviewed");
    await user.click(screen.getByRole("button", { name: "Save" }));

    await waitFor(() => {
      expect(screen.getByRole("alert")).toHaveTextContent(/Booking #1 saved/i);
    });
  });

  it("creates a user group from System Tables", async () => {
    resetChamberProvider();
    const user = userEvent.setup();
    render(<ChamberApp />);

    await user.click(screen.getByRole("button", { name: /Admin Panel/i }));
    await user.click(screen.getByRole("menuitem", { name: /User Group/i }));
    await screen.findByRole("button", { name: /\+ Add New User Group/i });
    expect(screen.getByText("Administrators")).toBeInTheDocument();

    await user.click(screen.getByRole("button", { name: /\+ Add New User Group/i }));
    await screen.findByLabelText(/User Group Name/);
    await user.type(screen.getByLabelText(/User Group Name/), "Contractors");
    await user.type(screen.getByLabelText(/Description/), "External testers");
    await user.selectOptions(screen.getByLabelText(/View All Bookings/), "1");
    await user.click(screen.getByRole("button", { name: "Save" }));

    await waitFor(() => {
      expect(screen.getByRole("alert")).toHaveTextContent(
        /User group "Contractors" saved/i
      );
    });
    expect(screen.getByText("Contractors")).toBeInTheDocument();
  });
});
