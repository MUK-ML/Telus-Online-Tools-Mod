import type { TrpView } from "../auth/trp-fixtures";
import { TrpChrome } from "./TrpChrome";
import styles from "./PlaceholderPage.module.css";

export interface PlaceholderPageProps {
  activeMenu: "projectList" | "scoreProject" | "adminTool";
  notice?: string;
  pageTitle: string;
  title: string;
  onHome: () => void;
  onNavigate: (view: TrpView) => void;
}

export function PlaceholderPage({
  activeMenu,
  notice,
  pageTitle,
  title,
  onHome,
  onNavigate
}: PlaceholderPageProps) {
  return (
    <TrpChrome
      activeMenu={activeMenu}
      notice={notice}
      onHome={onHome}
      onNavigate={onNavigate}
      pageTitle={pageTitle}
    >
      <div className={styles.placeholder}>
        <h2>{title}</h2>
        <p>
          Prototype placeholder — legacy TRP screen structure reserved for later
          detail.
        </p>
      </div>
    </TrpChrome>
  );
}
