<?php
/**
 * Minimal PEAR System stub for Spreadsheet_Excel_Writer / OLE compatibility.
 * Only tmpdir() is used by the OLE PPS Root class.
 */

if (!class_exists('System')) {
    class System
    {
        /**
         * Return the system temporary directory.
         *
         * @return string
         */
        public function tmpdir()
        {
            return sys_get_temp_dir();
        }
    }
}
