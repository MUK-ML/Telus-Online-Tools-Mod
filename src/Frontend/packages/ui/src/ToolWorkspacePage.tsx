import styles from "./ToolWorkspacePage.module.css";

export interface ToolWorkspacePageProps {
  title: string;
}

export function ToolWorkspacePage({ title }: ToolWorkspacePageProps) {
  return (
    <section aria-labelledby="workspace-title" className={styles.workspace}>
      <p className={styles.eyebrow}>Online Tools</p>
      <h1 id="workspace-title">{title}</h1>
      <p>
        This application workspace is ready. Feature behavior and legacy UI
        parity will be added through its approved feature specification.
      </p>
    </section>
  );
}
