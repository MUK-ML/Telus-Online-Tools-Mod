import { render, screen, waitFor } from "@testing-library/react";
import userEvent from "@testing-library/user-event";
import { describe, expect, it } from "vitest";
import { resetItProvider } from "../../src/Frontend/apps/issue-tracker/src/auth/it-fixtures";
import { IssueTrackerApp } from "../../src/Frontend/apps/issue-tracker/src/IssueTrackerApp";

describe("Issue Tracker prototype", () => {
  it("shows View Issues with sample open issue and toolbar filters", async () => {
    resetItProvider();
    const user = userEvent.setup();
    render(<IssueTrackerApp />);

    expect(
      screen.getByRole("button", { name: "Issue Tracker home" })
    ).toBeInTheDocument();
    expect(
      await screen.findByText("Sample open issue for local-dev")
    ).toBeInTheDocument();
    expect(screen.getAllByText("Open").length).toBeGreaterThan(0);
    expect(screen.getByText("2026-11-05")).toBeInTheDocument();
    expect(screen.getByText("33")).toBeInTheDocument();
    expect(screen.getByText(/Headers Legend/i)).toBeInTheDocument();

    await user.selectOptions(screen.getByLabelText("Filter"), "Closed Issues");
    expect(screen.getByText("VoLTE registration failure in band 66")).toBeInTheDocument();
    expect(
      screen.queryByText("Sample open issue for local-dev")
    ).not.toBeInTheDocument();
  });

  it("searches issues and opens Add an Issue form", async () => {
    resetItProvider();
    const user = userEvent.setup();
    render(<IssueTrackerApp />);

    await screen.findByText("Sample open issue for local-dev");
    await user.type(
      screen.getByLabelText("Issue number(s) / Keywords"),
      "SIM APN"
    );
    await user.click(screen.getByRole("button", { name: "Search" }));

    await waitFor(() => {
      expect(screen.getByRole("alert")).toHaveTextContent(/Search applied/i);
    });
    expect(
      screen.getByText("SIM APN provisioning mismatch on Koodo brand")
    ).toBeInTheDocument();
    expect(
      screen.queryByText("Sample open issue for local-dev")
    ).not.toBeInTheDocument();

    await user.click(screen.getByRole("button", { name: "Add Issue" }));
    expect(
      screen.getByRole("heading", { name: "Add an Issue" })
    ).toBeInTheDocument();
    expect(
      screen.getByText("Select project from dropdown")
    ).toBeInTheDocument();
    expect(screen.getByLabelText("Issue Brief")).toBeInTheDocument();
    expect(screen.getByLabelText("Internal Use Only")).toBeInTheDocument();
    expect(screen.getByRole("tab", { name: "Submission" })).toHaveAttribute(
      "aria-selected",
      "true"
    );
  });

  it("creates an issue from Add an Issue and returns to the list", async () => {
    resetItProvider();
    const user = userEvent.setup();
    render(<IssueTrackerApp />);

    await user.click(screen.getByRole("button", { name: "Add Issue" }));
    await user.type(screen.getByLabelText("Issue Brief"), "New RF lab defect");
    await user.selectOptions(screen.getByLabelText("Category"), "General");
    await user.selectOptions(screen.getByLabelText("Functional Area"), "RF");
    await user.selectOptions(
      screen.getByLabelText("Found in Phase"),
      "Lab Validation"
    );
    await user.click(screen.getByRole("button", { name: "Add Timestamp" }));
    expect(screen.getByLabelText("Detailed Description")).toHaveValue(
      "Local Admin [2026-12-08 19:21]: "
    );

    await user.click(screen.getAllByRole("button", { name: "Save & Exit" })[0]);

    await waitFor(() => {
      expect(screen.getByRole("alert")).toHaveTextContent(/Issue #5 created/i);
    });
    expect(await screen.findByText("New RF lab defect")).toBeInTheDocument();
  });

  it("exports and deletes an issue with mock notices", async () => {
    resetItProvider();
    const user = userEvent.setup();
    render(<IssueTrackerApp />);

    await screen.findByText("Sample open issue for local-dev");
    await user.click(screen.getByRole("button", { name: /Export to Excel/i }));
    await waitFor(() => {
      expect(screen.getByRole("alert")).toHaveTextContent(/Export to Excel prepared/i);
    });

    await user.click(screen.getByRole("button", { name: "Delete issue 1" }));
    await waitFor(() => {
      expect(screen.getByRole("alert")).toHaveTextContent(/Issue #1 marked deleted/i);
    });
    expect(
      screen.queryByText("Sample open issue for local-dev")
    ).not.toBeInTheDocument();
  });

  it("opens Edit Issue when clicking issue number 1", async () => {
    resetItProvider();
    const user = userEvent.setup();
    render(<IssueTrackerApp />);

    await screen.findByText("Sample open issue for local-dev");
    await user.click(screen.getByRole("button", { name: "Open issue 1" }));

    expect(
      await screen.findByRole("heading", {
        name: /Edit Issue number 1 :: Sample open issue for local-dev/i
      })
    ).toBeInTheDocument();
    expect(screen.getByRole("alert")).toHaveTextContent(
      /The Issue is locked\. It belongs to a different category\./i
    );
    expect(
      screen.getByRole("heading", { name: /Project: Demo Device Program/i })
    ).toBeInTheDocument();
    expect(screen.getByRole("tab", { name: "Submission" })).toHaveAttribute(
      "aria-selected",
      "true"
    );
    expect(screen.getByText("Lab Validation")).toBeInTheDocument();
    expect(screen.getByText("RF")).toBeInTheDocument();

    await user.click(screen.getByRole("tab", { name: "History" }));
    expect(screen.getByText("Issue created")).toBeInTheDocument();

    await user.click(screen.getByRole("button", { name: "Back to View Issues" }));
    expect(
      await screen.findByRole("button", { name: "Open issue 1" })
    ).toBeInTheDocument();
  });

  it("opens Users list and adds a new user", async () => {
    resetItProvider();
    const user = userEvent.setup();
    render(<IssueTrackerApp />);

    await user.click(screen.getByRole("button", { name: "Users" }));
    expect(await screen.findByText("local.admin")).toBeInTheDocument();
    expect(screen.getAllByText(/Local Admin/).length).toBeGreaterThan(0);

    await user.click(screen.getByRole("button", { name: /Add new user/i }));
    expect(
      screen.getByRole("heading", { name: /Users list :: Add user/i })
    ).toBeInTheDocument();

    await user.selectOptions(screen.getByLabelText(/Group/i), "1");
    await user.type(screen.getByLabelText(/First name/i), "Jane");
    await user.type(screen.getByLabelText(/Last name/i), "Doe");
    await user.type(screen.getByLabelText(/Email/i), "jane.doe@telus.com");
    await user.click(screen.getByRole("button", { name: "Save" }));

    await waitFor(() => {
      expect(screen.getByRole("alert")).toHaveTextContent(
        /User Jane Doe \(jane.doe\) has been saved/i
      );
    });
    expect(await screen.findByText("jane.doe")).toBeInTheDocument();
  });

  it("opens Groups list and adds a new group", async () => {
    resetItProvider();
    const user = userEvent.setup();
    render(<IssueTrackerApp />);

    await user.click(screen.getByRole("button", { name: "Groups" }));
    expect(await screen.findByText("Administrators")).toBeInTheDocument();
    expect(screen.getByText("View Module Access")).toBeInTheDocument();

    await user.click(screen.getByRole("button", { name: /Add new group/i }));
    expect(
      screen.getByRole("heading", { name: /Groups list :: Add Group/i })
    ).toBeInTheDocument();

    await user.type(screen.getByLabelText(/Group Name/i), "Lab Engineers");
    await user.selectOptions(screen.getByLabelText(/Categories/i), ["General"]);
    await user.click(screen.getByRole("tab", { name: "Modules Permissions" }));
    await user.click(screen.getByLabelText("Select module Add Issue"));
    await user.click(screen.getByLabelText("Select module Users"));
    await user.click(screen.getByRole("button", { name: "Save" }));

    await waitFor(() => {
      expect(screen.getByRole("alert")).toHaveTextContent(
        /Group Lab Engineers saved/i
      );
    });
    expect(await screen.findByText("Lab Engineers")).toBeInTheDocument();
  });
});
