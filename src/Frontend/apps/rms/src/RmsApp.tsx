import { useCallback, useState } from "react";
import type { RmsView } from "./auth/rms-fixtures";
import { PlaceholderPage } from "./components/PlaceholderPage";
import { RequirementOverviewPage } from "./components/RequirementOverviewPage";
import { SubjectRequirementsPage } from "./components/SubjectRequirementsPage";
import { VersionDetailsPage } from "./components/VersionDetailsPage";

interface AppState {
  view: RmsView;
  notice?: string;
  selectedVersionId?: number;
}

const initialState: AppState = {
  view: "overview"
};

export function RmsApp() {
  const [state, setState] = useState<AppState>(initialState);

  const goTo = useCallback((view: RmsView) => {
    setState((current) => ({
      ...current,
      view,
      notice: undefined,
      selectedVersionId: undefined
    }));
  }, []);

  const setNotice = useCallback((message: string | undefined) => {
    setState((current) => ({ ...current, notice: message }));
  }, []);

  const shared = {
    notice: state.notice,
    onHome: () => goTo("overview"),
    onNavigate: goTo
  };

  if (state.view === "editor") {
    return (
      <PlaceholderPage
        {...shared}
        activeMenu="development"
        pageTitle="Development Tool - Requirement Editor"
        title="Requirement Editor"
      />
    );
  }

  if (state.view === "admin") {
    return (
      <PlaceholderPage
        {...shared}
        activeMenu="myTools"
        pageTitle="My Tools - Admin Tool"
        title="Admin Tool"
      />
    );
  }

  if (state.view === "delta") {
    return (
      <PlaceholderPage
        {...shared}
        activeMenu="development"
        pageTitle="Development Tool - Delta Generator"
        title="Delta Generator"
      />
    );
  }

  if (state.view === "addVersion") {
    return (
      <PlaceholderPage
        {...shared}
        activeMenu="development"
        pageTitle="Development Tool - Add New Version"
        title="Add New Version"
      />
    );
  }

  if (state.view === "details" && state.selectedVersionId != null) {
    return (
      <VersionDetailsPage
        {...shared}
        onBackToList={() => goTo("overview")}
        onEditDetails={(versionId) =>
          setState((current) => ({
            ...current,
            view: "editDetails",
            selectedVersionId: versionId,
            notice: undefined
          }))
        }
        onViewRequirements={(versionId) =>
          setState((current) => ({
            ...current,
            view: "requirements",
            selectedVersionId: versionId,
            notice: undefined
          }))
        }
        versionId={state.selectedVersionId}
      />
    );
  }

  if (state.view === "editDetails") {
    return (
      <PlaceholderPage
        {...shared}
        activeMenu="development"
        pageTitle="Development Tool - Edit Version Details"
        title={
          state.selectedVersionId != null
            ? `Edit Version Details (#${state.selectedVersionId})`
            : "Edit Version Details"
        }
      />
    );
  }

  if (state.view === "requirements" && state.selectedVersionId != null) {
    return (
      <SubjectRequirementsPage
        {...shared}
        onBackToSubjectList={() => goTo("overview")}
        onNotice={setNotice}
        subjectName="GEN"
        versionId={state.selectedVersionId}
      />
    );
  }

  return (
    <RequirementOverviewPage
      {...shared}
      onNotice={setNotice}
      onOpenDetails={(versionId) =>
        setState((current) => ({
          ...current,
          view: "details",
          selectedVersionId: versionId,
          notice: undefined
        }))
      }
      onOpenRequirements={(versionId) =>
        setState((current) => ({
          ...current,
          view: "requirements",
          selectedVersionId: versionId,
          notice: undefined
        }))
      }
    />
  );
}
