import { useCallback, useState } from "react";
import type { TrpView } from "./auth/trp-fixtures";
import { AddProjectPage } from "./components/AddProjectPage";
import { PlaceholderPage } from "./components/PlaceholderPage";
import { ProjectDetailsPage } from "./components/ProjectDetailsPage";
import { ProjectListPage } from "./components/ProjectListPage";

interface AppState {
  view: TrpView;
  notice?: string;
  selectedProjectId?: number;
}

const initialState: AppState = {
  view: "projectList"
};

export function TrpApp() {
  const [state, setState] = useState<AppState>(initialState);

  const goTo = useCallback((view: TrpView) => {
    setState((current) => ({
      ...current,
      view,
      notice: undefined,
      selectedProjectId: undefined
    }));
  }, []);

  const setNotice = useCallback((message: string | undefined) => {
    setState((current) => ({ ...current, notice: message }));
  }, []);

  const shared = {
    notice: state.notice,
    onHome: () => goTo("projectList"),
    onNavigate: goTo
  };

  if (state.view === "scoreProject") {
    return (
      <ProjectListPage
        {...shared}
        activeMenu="scoreProject"
        onNotice={setNotice}
        onOpenDetails={(projectId) =>
          setState((current) => ({
            ...current,
            view: "projectDetails",
            selectedProjectId: projectId,
            notice: undefined
          }))
        }
        onOpenValidationProgress={(projectId) =>
          setState((current) => ({
            ...current,
            view: "validationProgress",
            selectedProjectId: projectId,
            notice: undefined
          }))
        }
        pageTitle="Results Statistics - SCORE Project"
        showAddButton
        onAddProject={() => goTo("addProject")}
      />
    );
  }

  if (state.view === "adminTool") {
    return (
      <PlaceholderPage
        {...shared}
        activeMenu="adminTool"
        pageTitle="Admin Tool"
        title="Admin Tool"
      />
    );
  }

  if (state.view === "addProject") {
    return (
      <AddProjectPage
        {...shared}
        onBackToList={() => goTo("projectList")}
        onCreated={(message) =>
          setState({
            view: "projectList",
            notice: message,
            selectedProjectId: undefined
          })
        }
      />
    );
  }

  if (state.view === "projectDetails" && state.selectedProjectId != null) {
    return (
      <ProjectDetailsPage
        {...shared}
        projectId={state.selectedProjectId}
        onBackToList={() => goTo("projectList")}
        onOpenValidationProgress={(projectId) =>
          setState((current) => ({
            ...current,
            view: "validationProgress",
            selectedProjectId: projectId,
            notice: undefined
          }))
        }
        onEditProject={(projectId) =>
          setState((current) => ({
            ...current,
            view: "editProject",
            selectedProjectId: projectId,
            notice: undefined
          }))
        }
      />
    );
  }

  if (state.view === "editProject") {
    return (
      <PlaceholderPage
        {...shared}
        activeMenu="projectList"
        pageTitle="Validation Projects - Edit Project"
        title={
          state.selectedProjectId != null
            ? `Edit Project (#${state.selectedProjectId})`
            : "Edit Project"
        }
      />
    );
  }

  if (state.view === "validationProgress") {
    return (
      <PlaceholderPage
        {...shared}
        activeMenu="projectList"
        pageTitle="Validation Projects - Validation Progress"
        title={
          state.selectedProjectId != null
            ? `Validation Progress (#${state.selectedProjectId})`
            : "Validation Progress"
        }
      />
    );
  }

  return (
    <ProjectListPage
      {...shared}
      onAddProject={() => goTo("addProject")}
      onNotice={setNotice}
      onOpenDetails={(projectId) =>
        setState((current) => ({
          ...current,
          view: "projectDetails",
          selectedProjectId: projectId,
          notice: undefined
        }))
      }
      onOpenValidationProgress={(projectId) =>
        setState((current) => ({
          ...current,
          view: "validationProgress",
          selectedProjectId: projectId,
          notice: undefined
        }))
      }
    />
  );
}
