<?php
/**
 * Minimal PEAR stub for Spreadsheet_Excel_Writer / OLE compatibility.
 * Provides only what the legacy Excel library actually calls.
 */

if (!class_exists('PEAR')) {
    class PEAR
    {
        /**
         * Return a PEAR_Error instance (used by library code as an error sentinel).
         *
         * @param string $message
         * @return PEAR_Error
         */
        public function raiseError($message)
        {
            return new PEAR_Error($message);
        }

        /**
         * Check whether a value is a PEAR_Error.
         *
         * @param mixed $data
         * @return bool
         */
        public static function isError($data)
        {
            return ($data instanceof PEAR_Error);
        }
    }
}

if (!class_exists('PEAR_Error')) {
    class PEAR_Error
    {
        /** @var string */
        protected $message;

        public function __construct($message = '')
        {
            $this->message = $message;
        }

        public function getMessage()
        {
            return $this->message;
        }
    }
}
