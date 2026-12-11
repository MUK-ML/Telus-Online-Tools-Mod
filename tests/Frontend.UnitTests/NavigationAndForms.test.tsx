import { useState } from "react";
import { render, screen } from "@testing-library/react";
import userEvent from "@testing-library/user-event";
import { afterEach, describe, expect, it, vi } from "vitest";
import { resolveToolForPath, toolApplications } from "../../src/Frontend/apps/root-config/src/applications";
import { Button, TextField } from "../../src/Frontend/packages/ui/src";
import { requiredFieldError } from "../../src/Frontend/packages/forms/src/validation";
import { Shell } from "../../src/Frontend/apps/root-config/src/Shell";

afterEach(() => {
  vi.restoreAllMocks();
});

function RequiredFieldHarness() {
  const [value, setValue] = useState("");
  const [error, setError] = useState<string | null>(null);

  return (
    <form
      onSubmit={(event) => {
        event.preventDefault();
        setError(requiredFieldError(value, "Project name"));
      }}
    >
      <TextField
        error={error}
        id="project-name"
        label="Project name"
        onChange={(event) => setValue(event.currentTarget.value)}
      />
      <Button type="submit">Save project</Button>
    </form>
  );
}

describe("tool navigation and form validation", () => {
  it("registers the ten approved local tool prefixes", () => {
    expect(toolApplications.map(({ routePrefix }) => routePrefix)).toEqual([
      "/",
      "/rms/",
      "/trpms/",
      "/trp/",
      "/project-charter/",
      "/issue-tracker/",
      "/postlaunch/",
      "/inventory/",
      "/testline-inventory/",
      "/chamber/"
    ]);

    expect(resolveToolForPath("/")?.title).toBe("Single Login");
    expect(resolveToolForPath("/single-login/")?.title).toBe("Single Login");
    expect(resolveToolForPath("/rms/requests/42")?.title).toBe("RMS");
    expect(resolveToolForPath("/unknown/")).toBeUndefined();
  });

  it("renders tool links and visible required-field feedback", () => {
    vi.spyOn(window, "location", "get").mockReturnValue({
      ...window.location,
      pathname: "/trpms/"
    } as Location);

    render(
      <>
        <Shell />
        <TextField
          error={requiredFieldError("  ", "Project name")}
          id="project-name"
          label="Project name"
        />
      </>
    );

    expect(screen.getByRole("link", { name: "Single Login" })).toHaveAttribute(
      "href",
      "/"
    );
    expect(screen.getAllByRole("link")).toHaveLength(11);
    expect(screen.getByRole("alert")).toHaveTextContent(
      "Project name is required."
    );
  });

  it("submits a form by keyboard and clears the required error after correction", async () => {
    const user = userEvent.setup();
    render(<RequiredFieldHarness />);

    const field = screen.getByRole("textbox", { name: "Project name" });
    await user.type(field, "  ");
    await user.keyboard("{Enter}");

    expect(screen.getByRole("alert")).toHaveTextContent(
      "Project name is required."
    );

    await user.clear(field);
    await user.type(field, "Rollout");
    await user.keyboard("{Enter}");

    expect(screen.queryByRole("alert")).not.toBeInTheDocument();
  });
});
