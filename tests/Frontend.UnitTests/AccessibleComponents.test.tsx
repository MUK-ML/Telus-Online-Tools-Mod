import { render, screen } from "@testing-library/react";
import userEvent from "@testing-library/user-event";
import { describe, expect, it } from "vitest";
import { Button, TextField, ToolWorkspacePage } from "../../src/Frontend/packages/ui/src";

describe("shared accessible components", () => {
  it("renders a named tool page", () => {
    render(<ToolWorkspacePage title="RMS" />);

    expect(
      screen.getByRole("heading", { level: 1, name: "RMS" })
    ).toBeInTheDocument();
  });

  it("supports keyboard focus and announces field errors as text", async () => {
    const user = userEvent.setup();

    render(
      <>
        <Button>Continue</Button>
        <TextField
          error="Project name is required."
          id="project-name"
          label="Project name"
        />
      </>
    );

    const button = screen.getByRole("button", { name: "Continue" });
    await user.tab();

    expect(button).toHaveFocus();

    const field = screen.getByRole("textbox", { name: "Project name" });
    expect(field).toHaveAttribute("aria-invalid", "true");
    expect(field).toHaveAccessibleDescription("Project name is required.");
    expect(screen.getByRole("alert")).toHaveTextContent(
      "Project name is required."
    );
  });
});
