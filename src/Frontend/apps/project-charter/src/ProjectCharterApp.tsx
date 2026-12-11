import { useCallback, useState } from "react";
import type { PcView } from "./auth/pc-fixtures";
import { EditProjectPage } from "./components/EditProjectPage";
import { LogAnalyzerCaPage } from "./components/LogAnalyzerCaPage";
import { NewProjectPage } from "./components/NewProjectPage";
import { PlaceholderPage } from "./components/PlaceholderPage";
import { ProjectListPage } from "./components/ProjectListPage";
import { ScheduleOverviewPage } from "./components/ScheduleOverviewPage";
import { SearchDocumentsPage } from "./components/SearchDocumentsPage";
import { SearchProjectDataPage } from "./components/SearchProjectDataPage";

interface AppState {
  view: PcView;
  notice?: string;
  selectedProjectId?: number;
}

const initialState: AppState = {
  view: "projectList"
};

export function ProjectCharterApp() {
  const [state, setState] = useState<AppState>(initialState);

  const goTo = useCallback((view: PcView) => {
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

  if (state.view === "newProject") {
    return (
      <NewProjectPage
        {...shared}
        onSaved={(message) => {
          setState({
            view: "projectList",
            notice: message,
            selectedProjectId: undefined
          });
        }}
      />
    );
  }

  if (state.view === "editProject" && state.selectedProjectId != null) {
    return (
      <EditProjectPage
        {...shared}
        projectId={state.selectedProjectId}
        onSaved={(message, options) => {
          if (options?.stay) {
            setState((current) => ({
              ...current,
              notice: message
            }));
            return;
          }
          setState({
            view: "projectList",
            notice: message,
            selectedProjectId: undefined
          });
        }}
      />
    );
  }

  if (state.view === "scheduleOverview") {
    return <ScheduleOverviewPage {...shared} />;
  }

  if (state.view === "searchProjectData") {
    return <SearchProjectDataPage {...shared} onNotice={setNotice} />;
  }

  if (state.view === "searchTaTip") {
    return <SearchDocumentsPage mode="taTip" {...shared} />;
  }

  if (state.view === "searchLogs") {
    return <SearchDocumentsPage mode="logs" {...shared} />;
  }

  if (state.view === "logAnritsuCa") {
    return <LogAnalyzerCaPage {...shared} onNotice={setNotice} />;
  }

  if (state.view === "logLteBands") {
    return (
      <PlaceholderPage
        {...shared}
        activeMenu="logAnalyzer"
        breadcrumbs={[
          { label: "Home", onClick: shared.onHome },
          { label: "Log Analyzer", onClick: () => goTo("logAnritsuCa") },
          { label: "Anritsu LTE Bands" }
        ]}
        title="Anritsu - LTE Bands"
      />
    );
  }

  if (state.view === "logNrBands") {
    return (
      <PlaceholderPage
        {...shared}
        activeMenu="logAnalyzer"
        breadcrumbs={[
          { label: "Home", onClick: shared.onHome },
          { label: "Log Analyzer", onClick: () => goTo("logAnritsuCa") },
          { label: "Anritsu NR Bands" }
        ]}
        title="Anritsu - NR Bands"
      />
    );
  }

  if (state.view === "logEndcCombos") {
    return (
      <PlaceholderPage
        {...shared}
        activeMenu="logAnalyzer"
        breadcrumbs={[
          { label: "Home", onClick: shared.onHome },
          { label: "Log Analyzer", onClick: () => goTo("logAnritsuCa") },
          { label: "Anritsu EN DC Combos with MIMO" }
        ]}
        title="Anritsu - EN DC Combos with MIMO"
      />
    );
  }

  if (state.view === "logSaCombos") {
    return (
      <PlaceholderPage
        {...shared}
        activeMenu="logAnalyzer"
        breadcrumbs={[
          { label: "Home", onClick: shared.onHome },
          { label: "Log Analyzer", onClick: () => goTo("logAnritsuCa") },
          { label: "Anritsu SA Combos with MIMO" }
        ]}
        title="Anritsu - SA Combos with MIMO"
      />
    );
  }

  if (state.view === "management") {
    return (
      <PlaceholderPage
        {...shared}
        activeMenu="management"
        breadcrumbs={[
          { label: "Home", onClick: shared.onHome },
          { label: "Management" }
        ]}
        title="Work Order Management"
      />
    );
  }

  if (state.view === "asBuilt") {
    return (
      <PlaceholderPage
        {...shared}
        activeMenu="asBuilt"
        breadcrumbs={[
          { label: "Home", onClick: shared.onHome },
          { label: "As-Built Database" }
        ]}
        title="As-Built Database"
      />
    );
  }

  if (state.view === "adminPanel") {
    return (
      <PlaceholderPage
        {...shared}
        activeMenu="admin"
        breadcrumbs={[
          { label: "Home", onClick: shared.onHome },
          { label: "Admin Panel" }
        ]}
        title="Admin Panel"
      />
    );
  }

  return (
    <ProjectListPage
      {...shared}
      onNotice={setNotice}
      onEditProject={(projectId) =>
        setState({
          view: "editProject",
          selectedProjectId: projectId,
          notice: undefined
        })
      }
    />
  );
}
