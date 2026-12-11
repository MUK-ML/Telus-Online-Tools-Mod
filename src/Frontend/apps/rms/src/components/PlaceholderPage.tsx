import type { RmsView } from "../auth/rms-fixtures";
import { RmsChrome } from "./RmsChrome";
import styles from "./PlaceholderPage.module.css";

export interface PlaceholderPageProps {
  activeMenu?: "development" | "myTools";
  notice?: string;
  pageTitle: string;
  title: string;
  onHome: () => void;
  onNavigate: (view: RmsView) => void;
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
    <RmsChrome
      activeMenu={activeMenu}
      notice={notice}
      onHome={onHome}
      onNavigate={onNavigate}
      pageTitle={pageTitle}
    >
      <div className={styles.placeholder}>
        <h2>{title}</h2>
        <p>
          Prototype placeholder — legacy RMS screen structure reserved for later
          detail.
        </p>
      </div>
    </RmsChrome>
  );
}
