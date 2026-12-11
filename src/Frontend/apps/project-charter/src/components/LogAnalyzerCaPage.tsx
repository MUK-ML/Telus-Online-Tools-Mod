import { useState } from "react";
import { SAMPLE_CA_ROWS, type PcView } from "../auth/pc-fixtures";
import { PcChrome } from "./PcChrome";
import styles from "./PcShared.module.css";

export interface LogAnalyzerCaPageProps {
  notice?: string;
  onHome: () => void;
  onNavigate: (view: PcView) => void;
  onNotice?: (message: string | undefined) => void;
}

export function LogAnalyzerCaPage({
  notice,
  onHome,
  onNavigate,
  onNotice
}: LogAnalyzerCaPageProps) {
  const [uploadedName, setUploadedName] = useState("");
  const [rows, setRows] = useState(SAMPLE_CA_ROWS.slice(0, 0));

  return (
    <PcChrome
      activeMenu="logAnalyzer"
      breadcrumbs={[
        { label: "Home", onClick: onHome },
        { label: "Log Analyzer", onClick: () => onNavigate("logAnritsuCa") },
        { label: "Anritsu CA" }
      ]}
      notice={notice}
      onHome={onHome}
      onNavigate={onNavigate}
    >
      <div className={styles.alert}>
        <h2>Procedure to parse Anritsu Log for Carrier Aggregation</h2>
        <ol>
          <li>Upload an Anritsu Excel log exported as CSV.</li>
          <li>Review the Log Preview table for CA combinations and MIMO columns.</li>
          <li>
            If parsing fails, use Try Again after correcting the file format.
          </li>
        </ol>
      </div>

      <button
        className={styles.primaryButton}
        onClick={() => {
          setUploadedName("demo-anritsu-ca.csv");
          setRows(SAMPLE_CA_ROWS);
          onNotice?.("Demo CA log loaded into File Preview.");
        }}
        type="button"
      >
        ☁ Upload Excel Log
      </button>

      <h2 className={styles.previewTitle}>File Preview</h2>
      <p>Uploaded file: {uploadedName || "—"}</p>

      <div className={styles.tableWrap}>
        <table className={styles.table}>
          <thead>
            <tr>
              <th scope="col">Combo #</th>
              <th scope="col">CA Combination</th>
              <th scope="col">BCS</th>
              <th scope="col">Direction</th>
              <th scope="col">PCC</th>
              <th scope="col">MIMO 1</th>
              <th scope="col">MIMO 2</th>
              <th scope="col">MIMO 3</th>
              <th scope="col">MIMO 4</th>
              <th scope="col">MIMO 5</th>
              <th scope="col">Diff Fallback Support</th>
            </tr>
          </thead>
          <tbody>
            {rows.length === 0 ? (
              <tr>
                <td className={styles.empty} colSpan={11}>
                  No file uploaded
                </td>
              </tr>
            ) : (
              rows.map((row) => (
                <tr key={row.comboNumber}>
                  <td>{row.comboNumber}</td>
                  <td>{row.caCombination}</td>
                  <td>{row.bcs}</td>
                  <td>{row.direction}</td>
                  <td>{row.pcc}</td>
                  <td>{row.mimo1}</td>
                  <td>{row.mimo2}</td>
                  <td>{row.mimo3}</td>
                  <td>{row.mimo4}</td>
                  <td>{row.mimo5}</td>
                  <td>{row.diffFallbackSupport}</td>
                </tr>
              ))
            )}
          </tbody>
        </table>
      </div>
    </PcChrome>
  );
}
